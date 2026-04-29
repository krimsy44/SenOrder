<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$links = [
    ['label' => 'Tableau de bord', 'path' => 'admin/dashboard.php'],
    ['label' => 'Clients', 'path' => 'admin/clients.php'],
    ['label' => 'Fournisseurs', 'path' => 'admin/suppliers.php'],
    ['label' => 'Devis', 'path' => 'admin/quotes.php'],
    ['label' => 'Commandes', 'path' => 'admin/orders.php'],
    ['label' => 'Paiements', 'path' => 'admin/payments.php'],
    ['label' => 'Logistique', 'path' => 'admin/shipments.php'],
    ['label' => 'Documents', 'path' => 'admin/documents.php'],
];

$pdo = db();
$flash = get_flash();
$errors = [];
$clients = [];
$quotes = [];
$users = [];
$suppliers = [];
$order = [
    'id' => null,
    'order_number' => '',
    'request_id' => '',
    'quote_id' => '',
    'client_id' => '',
    'assigned_to' => '',
    'currency_code' => 'USD',
    'purchase_total' => '0.00',
    'service_fee_total' => '0.00',
    'logistics_fee_total' => '0.00',
    'final_total' => '0.00',
    'paid_total' => '0.00',
    'margin_total' => '0.00',
    'status' => 'request_received',
    'expected_delivery_date' => '',
    'notes' => '',
];
$items = [[
    'product_name' => '',
    'product_description' => '',
    'quantity' => 1,
    'unit' => 'pcs',
    'supplier_product_link' => '',
    'unit_purchase_price' => '0.00',
    'unit_client_price' => '0.00',
    'moq' => '',
    'lead_time_days' => '',
    'notes' => '',
]];
$supplierQuotes = [[
    'supplier_id' => '',
    'item_key' => '0',
    'quoted_unit_price' => '0.00',
    'minimum_quantity' => '',
    'production_time_days' => '',
    'is_selected' => '1',
    'negotiation_notes' => '',
    'last_negotiation_date' => '',
]];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion à la base de données impossible. Importe d abord le schéma SQL puis vérifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $clients = $pdo->query('SELECT id, first_name, last_name, company_name FROM clients ORDER BY first_name ASC, last_name ASC')->fetchAll();
    $quotes = $pdo->query(
        'SELECT quotes.id, quotes.quote_number, requests.request_number, clients.first_name, clients.last_name
         FROM quotes
         INNER JOIN requests ON requests.id = quotes.request_id
         INNER JOIN clients ON clients.id = requests.client_id
         ORDER BY quotes.created_at DESC'
    )->fetchAll();
    $users = $pdo->query(
        "SELECT users.id, users.first_name, users.last_name, roles.code AS role
         FROM users
         INNER JOIN roles ON roles.id = users.role_id
         WHERE users.status = 'active' AND roles.code IN ('admin', 'staff')
         ORDER BY users.first_name ASC, users.last_name ASC"
    )->fetchAll();
    $suppliers = $pdo->query('SELECT id, supplier_code, name FROM suppliers ORDER BY name ASC')->fetchAll();
}

$orderId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$quotePrefillId = isset($_GET['quote_id']) ? (int) $_GET['quote_id'] : 0;

if ($pdo instanceof PDO && $orderId > 0) {
    $statement = $pdo->prepare('SELECT * FROM orders WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $orderId]);
    $record = $statement->fetch();

    if ($record) {
        $order = $record;
        $isEdit = true;

        $itemStatement = $pdo->prepare('SELECT * FROM order_items WHERE order_id = :order_id ORDER BY id ASC');
        $itemStatement->execute(['order_id' => $orderId]);
        $loadedItems = $itemStatement->fetchAll();
        if ($loadedItems !== []) {
            $items = array_values($loadedItems);
        }

        $itemKeyById = [];
        foreach ($items as $index => $item) {
            if (isset($item['id'])) {
                $itemKeyById[(int) $item['id']] = (string) $index;
            }
        }

        $supplierStatement = $pdo->prepare('SELECT * FROM order_supplier_quotes WHERE order_id = :order_id ORDER BY id ASC');
        $supplierStatement->execute(['order_id' => $orderId]);
        $loadedSupplierQuotes = $supplierStatement->fetchAll();
        if ($loadedSupplierQuotes !== []) {
            $supplierQuotes = [];
            foreach ($loadedSupplierQuotes as $quote) {
                $quote['item_key'] = isset($itemKeyById[(int) ($quote['order_item_id'] ?? 0)]) ? $itemKeyById[(int) $quote['order_item_id']] : '0';
                $supplierQuotes[] = $quote;
            }
        }
    } else {
        $errors[] = 'La commande demandée est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastNumber = (string) $pdo->query('SELECT order_number FROM orders ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastNumber, $matches) === 1) {
        $order['order_number'] = 'CMD-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($order['order_number'] === '') {
        $order['order_number'] = 'CMD-001';
    }

    if ($quotePrefillId > 0) {
        $quoteStatement = $pdo->prepare(
            'SELECT quotes.*, requests.client_id, requests.id AS request_id, requests.product_name, requests.product_description, requests.quantity
             FROM quotes
             INNER JOIN requests ON requests.id = quotes.request_id
             WHERE quotes.id = :id
             LIMIT 1'
        );
        $quoteStatement->execute(['id' => $quotePrefillId]);
        $sourceQuote = $quoteStatement->fetch();

        if ($sourceQuote) {
            $order['quote_id'] = (string) $sourceQuote['id'];
            $order['request_id'] = (string) $sourceQuote['request_id'];
            $order['client_id'] = (string) $sourceQuote['client_id'];
            $order['currency_code'] = $sourceQuote['currency_code'];
            $order['service_fee_total'] = $sourceQuote['service_fee'];
            $order['logistics_fee_total'] = $sourceQuote['logistics_fee'];
            $order['final_total'] = $sourceQuote['total_amount'];
            $items = [[
                'product_name' => $sourceQuote['product_name'],
                'product_description' => $sourceQuote['product_description'],
                'quantity' => $sourceQuote['quantity'],
                'unit' => 'pcs',
                'supplier_product_link' => '',
                'unit_purchase_price' => '0.00',
                'unit_client_price' => $sourceQuote['unit_price'],
                'moq' => '',
                'lead_time_days' => '',
                'notes' => '',
            ]];
        }
    }

    if ($order['client_id'] === '' && $clients !== []) {
        $order['client_id'] = (string) $clients[0]['id'];
    }
}

render_dashboard_header($isEdit ? 'Modifier une commande' : 'Nouvelle commande', $links);
?>

<?php if ($flash !== null): ?>
    <div class="alert alert-<?= e($flash['type']) ?> mb-4" role="alert">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <?= e(implode(' ', $errors)) ?>
    </div>
<?php endif; ?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1"><?= e($isEdit ? 'Mise à jour de la commande' : 'Création d une commande') ?></h2>
        </div>
        <a href="<?= e(base_url('admin/orders.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour à la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/order_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $order['id']) ?>">

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="order_number" name="order_number" class="form-control" value="<?= e((string) $order['order_number']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                <label class="form-label" for="order_number">Numéro commande</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="quote_id" class="form-select" aria-label="Devis associe">
                <option value="">Aucun devis</option>
                <?php foreach ($quotes as $quote): ?>
                    <option value="<?= e((string) $quote['id']) ?>" <?= (string) $order['quote_id'] === (string) $quote['id'] ? 'selected' : '' ?>>
                        <?= e($quote['quote_number'] . ' - ' . $quote['request_number'] . ' - ' . trim($quote['first_name'] . ' ' . $quote['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="client_id" class="form-select" aria-label="Client" required>
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= e((string) $client['id']) ?>" <?= (string) $order['client_id'] === (string) $client['id'] ? 'selected' : '' ?>>
                        <?= e(trim($client['first_name'] . ' ' . $client['last_name']) . ($client['company_name'] ? ' - ' . $client['company_name'] : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="purchase_total" name="purchase_total" class="form-control" value="<?= e((string) $order['purchase_total']) ?>" required>
                <label class="form-label" for="purchase_total">Total achat</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="service_fee_total" name="service_fee_total" class="form-control" value="<?= e((string) $order['service_fee_total']) ?>" required>
                <label class="form-label" for="service_fee_total">Frais service</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="logistics_fee_total" name="logistics_fee_total" class="form-control" value="<?= e((string) $order['logistics_fee_total']) ?>" required>
                <label class="form-label" for="logistics_fee_total">Frais logistiques</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="final_total" name="final_total" class="form-control" value="<?= e((string) $order['final_total']) ?>" required>
                <label class="form-label" for="final_total">Montant final</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="paid_total" name="paid_total" class="form-control" value="<?= e((string) $order['paid_total']) ?>" required>
                <label class="form-label" for="paid_total">Montant paye</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="margin_total" name="margin_total" class="form-control" value="<?= e((string) $order['margin_total']) ?>" required>
                <label class="form-label" for="margin_total">Marge</label>
            </div>
        </div>

        <div class="col-md-3">
            <select name="currency_code" class="form-select" aria-label="Devise">
                <option value="USD" <?= $order['currency_code'] === 'USD' ? 'selected' : '' ?>>USD</option>
                <option value="EUR" <?= $order['currency_code'] === 'EUR' ? 'selected' : '' ?>>EUR</option>
                <option value="CNY" <?= $order['currency_code'] === 'CNY' ? 'selected' : '' ?>>CNY</option>
                <option value="XOF" <?= $order['currency_code'] === 'XOF' ? 'selected' : '' ?>>XOF</option>
            </select>
        </div>

        <div class="col-md-4">
            <select name="assigned_to" class="form-select" aria-label="Attribué à">
                <option value="">Aucune affectation</option>
                <?php foreach ($users as $user): ?>
                    <option value="<?= e((string) $user['id']) ?>" <?= (string) $order['assigned_to'] === (string) $user['id'] ? 'selected' : '' ?>>
                        <?= e(trim($user['first_name'] . ' ' . $user['last_name']) . ' - ' . strtoupper($user['role'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="status" class="form-select" aria-label="Statut commande">
                <option value="request_received" <?= $order['status'] === 'request_received' ? 'selected' : '' ?>>Demande reçue</option>
                <option value="quote_sent" <?= $order['status'] === 'quote_sent' ? 'selected' : '' ?>>Devis envoyé</option>
                <option value="deposit_received" <?= $order['status'] === 'deposit_received' ? 'selected' : '' ?>>Acompte reçu</option>
                <option value="sourcing_in_progress" <?= $order['status'] === 'sourcing_in_progress' ? 'selected' : '' ?>>Sourcing en cours</option>
                <option value="supplier_order_validated" <?= $order['status'] === 'supplier_order_validated' ? 'selected' : '' ?>>Commande fournisseur validée</option>
                <option value="production_preparation" <?= $order['status'] === 'production_preparation' ? 'selected' : '' ?>>Production / préparation</option>
                <option value="received_in_china_warehouse" <?= $order['status'] === 'received_in_china_warehouse' ? 'selected' : '' ?>>Entrepôt Chine</option>
                <option value="quality_control" <?= $order['status'] === 'quality_control' ? 'selected' : '' ?>>Contrôle qualité</option>
                <option value="packages_grouped" <?= $order['status'] === 'packages_grouped' ? 'selected' : '' ?>>Colis regroupés</option>
                <option value="arrived_in_destination_country" <?= $order['status'] === 'arrived_in_destination_country' ? 'selected' : '' ?>>Arrivée au pays</option>
                <option value="delivered" <?= $order['status'] === 'delivered' ? 'selected' : '' ?>>Livrée</option>
                <option value="closed" <?= $order['status'] === 'closed' ? 'selected' : '' ?>>Clôturée</option>
                <option value="cancelled" <?= $order['status'] === 'cancelled' ? 'selected' : '' ?>>Annulée</option>
            </select>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="date" id="expected_delivery_date" name="expected_delivery_date" class="form-control" value="<?= e((string) $order['expected_delivery_date']) ?>">
                <label class="form-label" for="expected_delivery_date">Livraison estimée</label>
            </div>
        </div>

        <div class="col-12"><hr></div>
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h3 class="h6 fw-bold mb-0">Lignes produits</h3>
            <button type="button" class="btn btn-outline-dark btn-sm btn-rounded" data-add-order-item>Ajouter une ligne produit</button>
        </div>

        <div class="col-12 d-flex flex-column gap-4" id="order-items-container">
            <?php foreach ($items as $index => $item): ?>
                <div class="border rounded-4 p-3 order-item-block" data-order-item-row data-item-key="<?= e((string) $index) ?>">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="fw-semibold">Produit <span data-item-label><?= e((string) ($index + 1)) ?></span></div>
                        <button type="button" class="btn btn-outline-danger btn-sm btn-rounded" data-remove-order-item <?= count($items) === 1 ? 'disabled' : '' ?>>Retirer</button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="text" name="items[<?= e((string) $index) ?>][product_name]" class="form-control" value="<?= e((string) $item['product_name']) ?>" required>
                                <label class="form-label">Produit</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="1" name="items[<?= e((string) $index) ?>][quantity]" class="form-control" value="<?= e((string) $item['quantity']) ?>" required>
                                <label class="form-label">Quantité</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="text" name="items[<?= e((string) $index) ?>][unit]" class="form-control" value="<?= e((string) $item['unit']) ?>" required>
                                <label class="form-label">Unité</label>
                            </div>
                        </div>
                        <div class="col-md-2">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" name="items[<?= e((string) $index) ?>][moq]" class="form-control" value="<?= e((string) $item['moq']) ?>">
                                <label class="form-label">MOQ</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-outline" data-mdb-input-init>
                                <textarea name="items[<?= e((string) $index) ?>][product_description]" class="form-control" rows="3"><?= e((string) $item['product_description']) ?></textarea>
                                <label class="form-label">Description produit</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="url" name="items[<?= e((string) $index) ?>][supplier_product_link]" class="form-control" value="<?= e((string) $item['supplier_product_link']) ?>">
                                <label class="form-label">Lien produit</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" step="0.01" name="items[<?= e((string) $index) ?>][unit_purchase_price]" class="form-control" value="<?= e((string) $item['unit_purchase_price']) ?>" required>
                                <label class="form-label">Prix achat unitaire</label>
                            </div>
                        </div>
                        <div class="col-md-4">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" step="0.01" name="items[<?= e((string) $index) ?>][unit_client_price]" class="form-control" value="<?= e((string) $item['unit_client_price']) ?>" required>
                                <label class="form-label">Prix client unitaire</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <textarea name="items[<?= e((string) $index) ?>][notes]" class="form-control" rows="3"><?= e((string) $item['notes']) ?></textarea>
                                <label class="form-label">Notes ligne produit</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" name="items[<?= e((string) $index) ?>][lead_time_days]" class="form-control" value="<?= e((string) $item['lead_time_days']) ?>">
                                <label class="form-label">Délai production (jours)</label>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="col-12"><hr></div>
        <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
            <h3 class="h6 fw-bold mb-0">Fournisseurs rattachés</h3>
            <button type="button" class="btn btn-outline-dark btn-sm btn-rounded" data-add-supplier-quote>Ajouter un fournisseur</button>
        </div>

        <div class="col-12 d-flex flex-column gap-4" id="supplier-quotes-container">
            <?php foreach ($supplierQuotes as $index => $supplierQuote): ?>
                <div class="border rounded-4 p-3 supplier-quote-block" data-supplier-quote-row>
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div class="fw-semibold">Fournisseur <span data-supplier-label><?= e((string) ($index + 1)) ?></span></div>
                        <button type="button" class="btn btn-outline-danger btn-sm btn-rounded" data-remove-supplier-quote <?= count($supplierQuotes) === 1 ? 'disabled' : '' ?>>Retirer</button>
                    </div>
                    <div class="row g-3">
                        <div class="col-md-4">
                            <select name="supplier_quotes[<?= e((string) $index) ?>][supplier_id]" class="form-select">
                                <option value="">Aucun fournisseur</option>
                                <?php foreach ($suppliers as $supplier): ?>
                                    <option value="<?= e((string) $supplier['id']) ?>" <?= (string) $supplierQuote['supplier_id'] === (string) $supplier['id'] ? 'selected' : '' ?>>
                                        <?= e($supplier['supplier_code'] . ' - ' . $supplier['name']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-3">
                            <select name="supplier_quotes[<?= e((string) $index) ?>][item_key]" class="form-select" data-item-association>
                                <?php foreach ($items as $itemIndex => $itemOption): ?>
                                    <option value="<?= e((string) $itemIndex) ?>" <?= (string) $supplierQuote['item_key'] === (string) $itemIndex ? 'selected' : '' ?>>
                                        <?= e('Produit ' . ($itemIndex + 1) . ' - ' . ($itemOption['product_name'] ?: 'Sans nom')) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-md-2">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" step="0.01" name="supplier_quotes[<?= e((string) $index) ?>][quoted_unit_price]" class="form-control" value="<?= e((string) $supplierQuote['quoted_unit_price']) ?>">
                                <label class="form-label">Prix quote</label>
                            </div>
                        </div>
                        <div class="col-md-1">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" name="supplier_quotes[<?= e((string) $index) ?>][minimum_quantity]" class="form-control" value="<?= e((string) $supplierQuote['minimum_quantity']) ?>">
                                <label class="form-label">Min</label>
                            </div>
                        </div>
                        <div class="col-md-1">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="number" min="0" name="supplier_quotes[<?= e((string) $index) ?>][production_time_days]" class="form-control" value="<?= e((string) $supplierQuote['production_time_days']) ?>">
                                <label class="form-label">Prod</label>
                            </div>
                        </div>
                        <div class="col-md-1">
                            <select name="supplier_quotes[<?= e((string) $index) ?>][is_selected]" class="form-select">
                                <option value="1" <?= (string) $supplierQuote['is_selected'] === '1' ? 'selected' : '' ?>>Oui</option>
                                <option value="0" <?= (string) $supplierQuote['is_selected'] === '0' ? 'selected' : '' ?>>Non</option>
                            </select>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <textarea name="supplier_quotes[<?= e((string) $index) ?>][negotiation_notes]" class="form-control" rows="3"><?= e((string) $supplierQuote['negotiation_notes']) ?></textarea>
                                <label class="form-label">Notes négociation</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="date" name="supplier_quotes[<?= e((string) $index) ?>][last_negotiation_date]" class="form-control" value="<?= e((string) $supplierQuote['last_negotiation_date']) ?>">
                                <label class="form-label">Dernière négociation</label>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="notes" name="notes" class="form-control" rows="4"><?= e((string) $order['notes']) ?></textarea>
                <label class="form-label" for="notes">Notes commande</label>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/orders.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<template id="order-item-template">
    <div class="border rounded-4 p-3 order-item-block" data-order-item-row data-item-key="__INDEX__">
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="fw-semibold">Produit <span data-item-label>__LABEL__</span></div>
            <button type="button" class="btn btn-outline-danger btn-sm btn-rounded" data-remove-order-item>Retirer</button>
        </div>
        <div class="row g-3">
            <div class="col-md-6">
                <div class="form-outline" data-mdb-input-init>
                    <input type="text" name="items[__INDEX__][product_name]" class="form-control" required>
                    <label class="form-label">Produit</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="1" name="items[__INDEX__][quantity]" class="form-control" value="1" required>
                    <label class="form-label">Quantité</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-outline" data-mdb-input-init>
                    <input type="text" name="items[__INDEX__][unit]" class="form-control" value="pcs" required>
                    <label class="form-label">Unité</label>
                </div>
            </div>
            <div class="col-md-2">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" name="items[__INDEX__][moq]" class="form-control">
                    <label class="form-label">MOQ</label>
                </div>
            </div>
            <div class="col-12">
                <div class="form-outline" data-mdb-input-init>
                    <textarea name="items[__INDEX__][product_description]" class="form-control" rows="3"></textarea>
                    <label class="form-label">Description produit</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-outline" data-mdb-input-init>
                    <input type="url" name="items[__INDEX__][supplier_product_link]" class="form-control">
                    <label class="form-label">Lien produit</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" step="0.01" name="items[__INDEX__][unit_purchase_price]" class="form-control" value="0.00" required>
                    <label class="form-label">Prix achat unitaire</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" step="0.01" name="items[__INDEX__][unit_client_price]" class="form-control" value="0.00" required>
                    <label class="form-label">Prix client unitaire</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-outline" data-mdb-input-init>
                    <textarea name="items[__INDEX__][notes]" class="form-control" rows="3"></textarea>
                    <label class="form-label">Notes ligne produit</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" name="items[__INDEX__][lead_time_days]" class="form-control">
                    <label class="form-label">Délai production (jours)</label>
                </div>
            </div>
        </div>
    </div>
</template>

<template id="supplier-quote-template">
    <div class="border rounded-4 p-3 supplier-quote-block" data-supplier-quote-row>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="fw-semibold">Fournisseur <span data-supplier-label>__LABEL__</span></div>
            <button type="button" class="btn btn-outline-danger btn-sm btn-rounded" data-remove-supplier-quote>Retirer</button>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <select name="supplier_quotes[__INDEX__][supplier_id]" class="form-select">
                    <option value="">Aucun fournisseur</option>
                    <?php foreach ($suppliers as $supplier): ?>
                        <option value="<?= e((string) $supplier['id']) ?>"><?= e($supplier['supplier_code'] . ' - ' . $supplier['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select name="supplier_quotes[__INDEX__][item_key]" class="form-select" data-item-association></select>
            </div>
            <div class="col-md-2">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" step="0.01" name="supplier_quotes[__INDEX__][quoted_unit_price]" class="form-control" value="0.00">
                    <label class="form-label">Prix quote</label>
                </div>
            </div>
            <div class="col-md-1">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" name="supplier_quotes[__INDEX__][minimum_quantity]" class="form-control">
                    <label class="form-label">Min</label>
                </div>
            </div>
            <div class="col-md-1">
                <div class="form-outline" data-mdb-input-init>
                    <input type="number" min="0" name="supplier_quotes[__INDEX__][production_time_days]" class="form-control">
                    <label class="form-label">Prod</label>
                </div>
            </div>
            <div class="col-md-1">
                <select name="supplier_quotes[__INDEX__][is_selected]" class="form-select">
                    <option value="1">Oui</option>
                    <option value="0">Non</option>
                </select>
            </div>
            <div class="col-md-6">
                <div class="form-outline" data-mdb-input-init>
                    <textarea name="supplier_quotes[__INDEX__][negotiation_notes]" class="form-control" rows="3"></textarea>
                    <label class="form-label">Notes négociation</label>
                </div>
            </div>
            <div class="col-md-6">
                <div class="form-outline" data-mdb-input-init>
                    <input type="date" name="supplier_quotes[__INDEX__][last_negotiation_date]" class="form-control">
                    <label class="form-label">Dernière négociation</label>
                </div>
            </div>
        </div>
    </div>
</template>

<?php render_dashboard_footer(); ?>
