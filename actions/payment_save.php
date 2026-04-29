<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/payments.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/payments.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$orderId = (int) ($_POST['order_id'] ?? 0);
$data = [
    'payment_reference' => strtoupper(trim((string) ($_POST['payment_reference'] ?? ''))),
    'payment_type' => trim((string) ($_POST['payment_type'] ?? 'client_deposit')),
    'payment_method' => trim((string) ($_POST['payment_method'] ?? 'bank_transfer')),
    'amount' => (float) ($_POST['amount'] ?? 0),
    'currency_code' => strtoupper(trim((string) ($_POST['currency_code'] ?? 'USD'))),
    'payment_date' => trim((string) ($_POST['payment_date'] ?? '')),
    'status' => trim((string) ($_POST['status'] ?? 'confirmed')),
    'notes' => trim((string) ($_POST['notes'] ?? '')),
];

if ($data['payment_reference'] === '' || $orderId <= 0 || $data['amount'] < 0 || $data['payment_date'] === '') {
    set_flash('danger', 'Veuillez remplir tous les champs obligatoires du paiement.');
    redirect_to($id > 0 ? 'admin/payment_form.php?id=' . $id : 'admin/payment_form.php');
}

if (!in_array($data['payment_type'], ['client_deposit', 'client_balance', 'supplier_payment', 'logistics_fee', 'commission', 'refund'], true)) {
    $data['payment_type'] = 'client_deposit';
}

if (!in_array($data['payment_method'], ['cash', 'bank_transfer', 'mobile_money', 'card', 'other'], true)) {
    $data['payment_method'] = 'bank_transfer';
}

if (!in_array($data['currency_code'], ['USD', 'EUR', 'CNY', 'XOF'], true)) {
    $data['currency_code'] = 'USD';
}

if (!in_array($data['status'], ['pending', 'confirmed', 'cancelled'], true)) {
    $data['status'] = 'confirmed';
}

$orderStatement = $pdo->prepare('SELECT id, client_id, paid_total FROM orders WHERE id = :id LIMIT 1');
$orderStatement->execute(['id' => $orderId]);
$order = $orderStatement->fetch();
if (!$order) {
    set_flash('danger', 'La commande selectionnee est invalide.');
    redirect_to($id > 0 ? 'admin/payment_form.php?id=' . $id : 'admin/payment_form.php');
}

$duplicateSql = 'SELECT id FROM payments WHERE payment_reference = :payment_reference';
$duplicateParams = ['payment_reference' => $data['payment_reference']];
if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}
$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);
if ($duplicateStatement->fetch()) {
    set_flash('danger', 'La reference de paiement existe deja.');
    redirect_to($id > 0 ? 'admin/payment_form.php?id=' . $id : 'admin/payment_form.php');
}

try {
    $pdo->beginTransaction();

    if ($id > 0) {
        $currentStatement = $pdo->prepare('SELECT amount, status FROM payments WHERE id = :id LIMIT 1');
        $currentStatement->execute(['id' => $id]);
        $currentPayment = $currentStatement->fetch();
        if (!$currentPayment) {
            throw new RuntimeException('Paiement introuvable.');
        }

        $statement = $pdo->prepare(
            'UPDATE payments
             SET order_id = :order_id,
                 client_id = :client_id,
                 payment_reference = :payment_reference,
                 payment_type = :payment_type,
                 payment_method = :payment_method,
                 amount = :amount,
                 currency_code = :currency_code,
                 payment_date = :payment_date,
                 status = :status,
                 notes = :notes,
                 recorded_by = :recorded_by
             WHERE id = :id'
        );
        $statement->execute($data + [
            'order_id' => $orderId,
            'client_id' => $order['client_id'],
            'recorded_by' => auth_user()['id'] ?? null,
            'id' => $id,
        ]);
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO payments (
                order_id,
                client_id,
                payment_reference,
                payment_type,
                payment_method,
                amount,
                currency_code,
                payment_date,
                status,
                notes,
                recorded_by
            ) VALUES (
                :order_id,
                :client_id,
                :payment_reference,
                :payment_type,
                :payment_method,
                :amount,
                :currency_code,
                :payment_date,
                :status,
                :notes,
                :recorded_by
            )'
        );
        $statement->execute($data + [
            'order_id' => $orderId,
            'client_id' => $order['client_id'],
            'recorded_by' => auth_user()['id'] ?? null,
        ]);
    }

    $paidTotalStatement = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = :order_id AND status = 'confirmed'");
    $paidTotalStatement->execute(['order_id' => $orderId]);
    $paidTotal = (float) $paidTotalStatement->fetchColumn();

    $updateOrder = $pdo->prepare('UPDATE orders SET paid_total = :paid_total WHERE id = :id');
    $updateOrder->execute([
        'paid_total' => $paidTotal,
        'id' => $orderId,
    ]);

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', 'Impossible d enregistrer le paiement: ' . $exception->getMessage());
    redirect_to($id > 0 ? 'admin/payment_form.php?id=' . $id : 'admin/payment_form.php');
}

set_flash('success', $id > 0 ? 'Le paiement a ete modifie avec succes.' : 'Le paiement a ete ajoute avec succes.');
redirect_to('admin/payments.php');
