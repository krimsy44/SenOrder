<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/orders.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$quoteId = $_POST['quote_id'] !== '' ? (int) $_POST['quote_id'] : null;
$clientId = (int) ($_POST['client_id'] ?? 0);
$assignedTo = $_POST['assigned_to'] !== '' ? (int) $_POST['assigned_to'] : null;
$expectedDeliveryDate = trim((string) ($_POST['expected_delivery_date'] ?? ''));

$orderData = [
    'order_number' => strtoupper(trim((string) ($_POST['order_number'] ?? ''))),
    'client_id' => $clientId,
    'assigned_to' => $assignedTo,
    'currency_code' => strtoupper(trim((string) ($_POST['currency_code'] ?? 'USD'))),
    'purchase_total' => (float) ($_POST['purchase_total'] ?? 0),
    'service_fee_total' => (float) ($_POST['service_fee_total'] ?? 0),
    'logistics_fee_total' => (float) ($_POST['logistics_fee_total'] ?? 0),
    'final_total' => (float) ($_POST['final_total'] ?? 0),
    'paid_total' => (float) ($_POST['paid_total'] ?? 0),
    'margin_total' => (float) ($_POST['margin_total'] ?? 0),
    'status' => trim((string) ($_POST['status'] ?? 'request_received')),
    'expected_delivery_date' => $expectedDeliveryDate !== '' ? $expectedDeliveryDate : null,
    'notes' => trim((string) ($_POST['notes'] ?? '')),
];

$rawItems = $_POST['items'] ?? [];
$items = [];
foreach ($rawItems as $key => $item) {
    $productName = trim((string) ($item['product_name'] ?? ''));
    $quantity = (int) ($item['quantity'] ?? 0);

    if ($productName === '' && $quantity <= 0) {
        continue;
    }

    $items[(string) $key] = [
        'product_name' => $productName,
        'product_description' => trim((string) ($item['product_description'] ?? '')),
        'quantity' => $quantity,
        'unit' => trim((string) ($item['unit'] ?? 'pcs')),
        'supplier_product_link' => trim((string) ($item['supplier_product_link'] ?? '')),
        'unit_purchase_price' => (float) ($item['unit_purchase_price'] ?? 0),
        'unit_client_price' => (float) ($item['unit_client_price'] ?? 0),
        'moq' => ($item['moq'] ?? '') !== '' ? (int) $item['moq'] : null,
        'lead_time_days' => ($item['lead_time_days'] ?? '') !== '' ? (int) $item['lead_time_days'] : null,
        'notes' => trim((string) ($item['notes'] ?? '')),
    ];
}

$rawSupplierQuotes = $_POST['supplier_quotes'] ?? [];
$supplierQuotes = [];
foreach ($rawSupplierQuotes as $quote) {
    $supplierId = ($quote['supplier_id'] ?? '') !== '' ? (int) $quote['supplier_id'] : null;
    if ($supplierId === null) {
        continue;
    }

    $supplierQuotes[] = [
        'supplier_id' => $supplierId,
        'item_key' => (string) ($quote['item_key'] ?? '0'),
        'quoted_unit_price' => (float) ($quote['quoted_unit_price'] ?? 0),
        'minimum_quantity' => ($quote['minimum_quantity'] ?? '') !== '' ? (int) $quote['minimum_quantity'] : null,
        'production_time_days' => ($quote['production_time_days'] ?? '') !== '' ? (int) $quote['production_time_days'] : null,
        'is_selected' => isset($quote['is_selected']) ? (int) $quote['is_selected'] : 1,
        'negotiation_notes' => trim((string) ($quote['negotiation_notes'] ?? '')),
        'last_negotiation_date' => trim((string) ($quote['last_negotiation_date'] ?? '')) ?: null,
    ];
}

if ($orderData['order_number'] === '' || $orderData['client_id'] <= 0 || $items === []) {
    set_flash('danger', 'Veuillez remplir les champs obligatoires de la commande et ajouter au moins un produit.');
    redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
}

foreach ($items as $item) {
    if ($item['product_name'] === '' || $item['quantity'] <= 0) {
        set_flash('danger', 'Chaque ligne produit doit contenir un nom et une quantite valide.');
        redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
    }
}

$allowedStatuses = [
    'request_received',
    'quote_sent',
    'deposit_received',
    'sourcing_in_progress',
    'supplier_order_validated',
    'production_preparation',
    'received_in_china_warehouse',
    'quality_control',
    'packages_grouped',
    'shipping_in_progress',
    'arrived_in_destination_country',
    'delivered',
    'closed',
    'cancelled',
];
if (!in_array($orderData['status'], $allowedStatuses, true)) {
    $orderData['status'] = 'request_received';
}

if (!in_array($orderData['currency_code'], ['USD', 'EUR', 'CNY', 'XOF'], true)) {
    $orderData['currency_code'] = 'USD';
}

$clientStatement = $pdo->prepare('SELECT id FROM clients WHERE id = :id LIMIT 1');
$clientStatement->execute(['id' => $orderData['client_id']]);
if (!$clientStatement->fetch()) {
    set_flash('danger', 'Le client selectionne est invalide.');
    redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
}

$requestId = null;
if ($quoteId !== null) {
    $quoteStatement = $pdo->prepare('SELECT request_id FROM quotes WHERE id = :id LIMIT 1');
    $quoteStatement->execute(['id' => $quoteId]);
    $requestId = $quoteStatement->fetchColumn();
    if ($requestId === false) {
        set_flash('danger', 'Le devis selectionne est invalide.');
        redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
    }
    $requestId = (int) $requestId;
}

$duplicateSql = 'SELECT id FROM orders WHERE order_number = :order_number';
$duplicateParams = ['order_number' => $orderData['order_number']];
if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}
$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);
if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Le numero de commande existe deja.');
    redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
}

if ($quoteId !== null) {
    $linkedOrderSql = 'SELECT id FROM orders WHERE quote_id = :quote_id';
    $linkedParams = ['quote_id' => $quoteId];
    if ($id > 0) {
        $linkedOrderSql .= ' AND id != :id';
        $linkedParams['id'] = $id;
    }
    $linkedOrderStatement = $pdo->prepare($linkedOrderSql);
    $linkedOrderStatement->execute($linkedParams);
    if ($linkedOrderStatement->fetch()) {
        set_flash('danger', 'Ce devis est deja lie a une autre commande.');
        redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
    }
}

$computedPurchaseTotal = 0.0;
foreach ($items as $item) {
    $computedPurchaseTotal += $item['quantity'] * $item['unit_purchase_price'];
}

try {
    $pdo->beginTransaction();

    if ($id > 0) {
        $statement = $pdo->prepare(
            'UPDATE orders
             SET order_number = :order_number,
                 request_id = :request_id,
                 quote_id = :quote_id,
                 client_id = :client_id,
                 assigned_to = :assigned_to,
                 currency_code = :currency_code,
                 purchase_total = :purchase_total,
                 service_fee_total = :service_fee_total,
                 logistics_fee_total = :logistics_fee_total,
                 final_total = :final_total,
                 paid_total = :paid_total,
                 margin_total = :margin_total,
                 status = :status,
                 expected_delivery_date = :expected_delivery_date,
                 notes = :notes
             WHERE id = :id'
        );
        $statement->execute($orderData + [
            'request_id' => $requestId,
            'quote_id' => $quoteId,
            'purchase_total' => $computedPurchaseTotal,
            'id' => $id,
        ]);
        $orderId = $id;
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO orders (
                order_number,
                request_id,
                quote_id,
                client_id,
                assigned_to,
                currency_code,
                purchase_total,
                service_fee_total,
                logistics_fee_total,
                final_total,
                paid_total,
                margin_total,
                status,
                expected_delivery_date,
                notes
            ) VALUES (
                :order_number,
                :request_id,
                :quote_id,
                :client_id,
                :assigned_to,
                :currency_code,
                :purchase_total,
                :service_fee_total,
                :logistics_fee_total,
                :final_total,
                :paid_total,
                :margin_total,
                :status,
                :expected_delivery_date,
                :notes
            )'
        );
        $statement->execute($orderData + [
            'request_id' => $requestId,
            'quote_id' => $quoteId,
            'purchase_total' => $computedPurchaseTotal,
        ]);
        $orderId = (int) $pdo->lastInsertId();
    }

    $pdo->prepare('DELETE FROM order_supplier_quotes WHERE order_id = :order_id')->execute(['order_id' => $orderId]);
    $pdo->prepare('DELETE FROM order_items WHERE order_id = :order_id')->execute(['order_id' => $orderId]);

    $insertItem = $pdo->prepare(
        'INSERT INTO order_items (
            order_id,
            product_name,
            product_description,
            quantity,
            unit,
            supplier_product_link,
            unit_purchase_price,
            unit_client_price,
            moq,
            lead_time_days,
            line_total_purchase,
            line_total_client,
            notes
        ) VALUES (
            :order_id,
            :product_name,
            :product_description,
            :quantity,
            :unit,
            :supplier_product_link,
            :unit_purchase_price,
            :unit_client_price,
            :moq,
            :lead_time_days,
            :line_total_purchase,
            :line_total_client,
            :notes
        )'
    );

    $itemIdMap = [];
    foreach ($items as $itemKey => $item) {
        $lineTotalPurchase = $item['quantity'] * $item['unit_purchase_price'];
        $lineTotalClient = $item['quantity'] * $item['unit_client_price'];

        $insertItem->execute($item + [
            'order_id' => $orderId,
            'line_total_purchase' => $lineTotalPurchase,
            'line_total_client' => $lineTotalClient,
        ]);
        $itemIdMap[(string) $itemKey] = (int) $pdo->lastInsertId();
    }

    if ($supplierQuotes !== []) {
        $insertSupplierQuote = $pdo->prepare(
            'INSERT INTO order_supplier_quotes (
                order_id,
                order_item_id,
                supplier_id,
                quoted_unit_price,
                minimum_quantity,
                production_time_days,
                is_selected,
                negotiation_notes,
                last_negotiation_date
            ) VALUES (
                :order_id,
                :order_item_id,
                :supplier_id,
                :quoted_unit_price,
                :minimum_quantity,
                :production_time_days,
                :is_selected,
                :negotiation_notes,
                :last_negotiation_date
            )'
        );

        foreach ($supplierQuotes as $supplierQuote) {
            if (!isset($itemIdMap[$supplierQuote['item_key']])) {
                throw new RuntimeException('Un fournisseur est rattache a une ligne produit inexistante.');
            }

            $supplierCheck = $pdo->prepare('SELECT id FROM suppliers WHERE id = :id LIMIT 1');
            $supplierCheck->execute(['id' => $supplierQuote['supplier_id']]);
            if (!$supplierCheck->fetch()) {
                throw new RuntimeException('Le fournisseur selectionne est invalide.');
            }

            $insertSupplierQuote->execute([
                'order_id' => $orderId,
                'order_item_id' => $itemIdMap[$supplierQuote['item_key']],
                'supplier_id' => $supplierQuote['supplier_id'],
                'quoted_unit_price' => $supplierQuote['quoted_unit_price'],
                'minimum_quantity' => $supplierQuote['minimum_quantity'],
                'production_time_days' => $supplierQuote['production_time_days'],
                'is_selected' => $supplierQuote['is_selected'] === 1 ? 1 : 0,
                'negotiation_notes' => $supplierQuote['negotiation_notes'],
                'last_negotiation_date' => $supplierQuote['last_negotiation_date'],
            ]);
        }
    }

    if ($quoteId !== null) {
        $quoteStatus = in_array($orderData['status'], ['request_received', 'quote_sent'], true) ? 'sent' : 'accepted';
        $statement = $pdo->prepare('UPDATE quotes SET status = :status WHERE id = :id');
        $statement->execute([
            'status' => $quoteStatus,
            'id' => $quoteId,
        ]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', 'Impossible d enregistrer la commande: ' . $exception->getMessage());
    redirect_to($id > 0 ? 'admin/order_form.php?id=' . $id : 'admin/order_form.php');
}

set_flash('success', $id > 0 ? 'La commande a ete modifiee avec succes.' : 'La commande a ete ajoutee avec succes.');
redirect_to('admin/orders.php');
