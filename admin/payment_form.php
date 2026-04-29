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
$orders = [];
$payment = [
    'id' => null,
    'order_id' => '',
    'client_id' => '',
    'payment_reference' => '',
    'payment_type' => 'client_deposit',
    'payment_method' => 'bank_transfer',
    'amount' => '0.00',
    'currency_code' => 'USD',
    'payment_date' => date('Y-m-d'),
    'status' => 'confirmed',
    'notes' => '',
];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord le sch&eacute;ma SQL puis v&eacute;rifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $orders = $pdo->query(
        'SELECT orders.id, orders.order_number, orders.client_id, clients.first_name, clients.last_name
         FROM orders
         INNER JOIN clients ON clients.id = orders.client_id
         ORDER BY orders.created_at DESC'
    )->fetchAll();

    if ($orders === []) {
        $errors[] = 'Ajoute d abord une commande avant de cr&eacute;er un paiement.';
    }
}

$paymentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$prefillOrderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if ($pdo instanceof PDO && $paymentId > 0) {
    $statement = $pdo->prepare('SELECT * FROM payments WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $paymentId]);
    $record = $statement->fetch();

    if ($record) {
        $payment = $record;
        $isEdit = true;
    } else {
        $errors[] = 'Le paiement demand&eacute; est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastReference = (string) $pdo->query('SELECT payment_reference FROM payments ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastReference, $matches) === 1) {
        $payment['payment_reference'] = 'PAY-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($payment['payment_reference'] === '') {
        $payment['payment_reference'] = 'PAY-001';
    }

    if ($prefillOrderId > 0) {
        foreach ($orders as $order) {
            if ((int) $order['id'] === $prefillOrderId) {
                $payment['order_id'] = (string) $order['id'];
                $payment['client_id'] = (string) $order['client_id'];
                break;
            }
        }
    } elseif ($orders !== []) {
        $payment['order_id'] = (string) $orders[0]['id'];
        $payment['client_id'] = (string) $orders[0]['client_id'];
    }
}

render_dashboard_header($isEdit ? 'Modifier un paiement' : 'Nouveau paiement', $links);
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
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise &agrave; jour du paiement' : 'Enregistrement d un paiement' ?></h2>
            <p class="text-muted mb-0">Les paiements sont reli&eacute;s aux commandes et &agrave; leurs clients pour le suivi des soldes.</p>
        </div>
        <a href="<?= e(base_url('admin/payments.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour &agrave; la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/payment_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $payment['id']) ?>">

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="payment_reference" name="payment_reference" class="form-control" value="<?= e((string) $payment['payment_reference']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                <label class="form-label" for="payment_reference">R&eacute;f&eacute;rence paiement</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="order_id" class="form-select" aria-label="Commande" required>
                <option value="">Choisir une commande</option>
                <?php foreach ($orders as $order): ?>
                    <option value="<?= e((string) $order['id']) ?>" <?= (string) $payment['order_id'] === (string) $order['id'] ? 'selected' : '' ?>>
                        <?= e($order['order_number'] . ' - ' . trim($order['first_name'] . ' ' . $order['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="payment_type" class="form-select" aria-label="Type paiement">
                <option value="client_deposit" <?= $payment['payment_type'] === 'client_deposit' ? 'selected' : '' ?>>Acompte client</option>
                <option value="client_balance" <?= $payment['payment_type'] === 'client_balance' ? 'selected' : '' ?>>Solde client</option>
                <option value="supplier_payment" <?= $payment['payment_type'] === 'supplier_payment' ? 'selected' : '' ?>>Paiement fournisseur</option>
                <option value="logistics_fee" <?= $payment['payment_type'] === 'logistics_fee' ? 'selected' : '' ?>>Frais logistiques</option>
                <option value="commission" <?= $payment['payment_type'] === 'commission' ? 'selected' : '' ?>>Commission</option>
                <option value="refund" <?= $payment['payment_type'] === 'refund' ? 'selected' : '' ?>>Remboursement</option>
            </select>
        </div>

        <div class="col-md-3">
            <select name="payment_method" class="form-select" aria-label="Methode paiement">
                <option value="cash" <?= $payment['payment_method'] === 'cash' ? 'selected' : '' ?>>Cash</option>
                <option value="bank_transfer" <?= $payment['payment_method'] === 'bank_transfer' ? 'selected' : '' ?>>Virement</option>
                <option value="mobile_money" <?= $payment['payment_method'] === 'mobile_money' ? 'selected' : '' ?>>Mobile money</option>
                <option value="card" <?= $payment['payment_method'] === 'card' ? 'selected' : '' ?>>Carte</option>
                <option value="other" <?= $payment['payment_method'] === 'other' ? 'selected' : '' ?>>Autre</option>
            </select>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="amount" name="amount" class="form-control" value="<?= e((string) $payment['amount']) ?>" required>
                <label class="form-label" for="amount">Montant</label>
            </div>
        </div>

        <div class="col-md-2">
            <select name="currency_code" class="form-select" aria-label="Devise">
                <option value="USD" <?= $payment['currency_code'] === 'USD' ? 'selected' : '' ?>>USD</option>
                <option value="EUR" <?= $payment['currency_code'] === 'EUR' ? 'selected' : '' ?>>EUR</option>
                <option value="CNY" <?= $payment['currency_code'] === 'CNY' ? 'selected' : '' ?>>CNY</option>
                <option value="XOF" <?= $payment['currency_code'] === 'XOF' ? 'selected' : '' ?>>XOF</option>
            </select>
        </div>

        <div class="col-md-2">
            <div class="form-outline" data-mdb-input-init>
                <input type="date" id="payment_date" name="payment_date" class="form-control" value="<?= e((string) $payment['payment_date']) ?>" required>
                <label class="form-label" for="payment_date">Date</label>
            </div>
        </div>

        <div class="col-md-2">
            <select name="status" class="form-select" aria-label="Statut paiement">
                <option value="pending" <?= $payment['status'] === 'pending' ? 'selected' : '' ?>>En attente</option>
                <option value="confirmed" <?= $payment['status'] === 'confirmed' ? 'selected' : '' ?>>Confirme</option>
                <option value="cancelled" <?= $payment['status'] === 'cancelled' ? 'selected' : '' ?>>Annule</option>
            </select>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="notes" name="notes" class="form-control" rows="4"><?= e((string) $payment['notes']) ?></textarea>
                <label class="form-label" for="notes">Notes</label>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/payments.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
