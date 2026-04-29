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
$requests = [];
$quote = [
    'id' => null,
    'quote_number' => '',
    'request_id' => '',
    'unit_price' => '0.00',
    'service_fee' => '0.00',
    'logistics_fee' => '0.00',
    'total_amount' => '0.00',
    'currency_code' => 'USD',
    'validity_date' => '',
    'status' => 'draft',
    'notes' => '',
];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion à la base de données impossible. Importe d’abord le schéma SQL puis vérifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $requests = $pdo->query(
        'SELECT requests.id, requests.request_number, requests.product_name, requests.quantity, clients.first_name, clients.last_name
         FROM requests
         INNER JOIN clients ON clients.id = requests.client_id
         ORDER BY requests.created_at DESC'
    )->fetchAll();

    if ($requests === []) {
        $errors[] = 'Ajoute d’abord une demande avant de créer un devis.';
    }
}

$quoteId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$prefillRequestId = isset($_GET['request_id']) ? (int) $_GET['request_id'] : 0;

if ($pdo instanceof PDO && $quoteId > 0) {
    $statement = $pdo->prepare('SELECT * FROM quotes WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $quoteId]);
    $record = $statement->fetch();

    if ($record) {
        $quote = $record;
        $isEdit = true;
    } else {
        $errors[] = 'Le devis demandé est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastNumber = (string) $pdo->query('SELECT quote_number FROM quotes ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastNumber, $matches) === 1) {
        $quote['quote_number'] = 'DEV-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($quote['quote_number'] === '') {
        $quote['quote_number'] = 'DEV-001';
    }

    if ($prefillRequestId > 0) {
        $quote['request_id'] = (string) $prefillRequestId;
    } elseif ($requests !== []) {
        $quote['request_id'] = (string) $requests[0]['id'];
    }
}

render_dashboard_header($isEdit ? 'Modifier un devis' : 'Nouveau devis', $links);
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
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise à jour du devis' : 'Création d’un devis' ?></h2>
        </div>
        <a href="<?= e(base_url('admin/quotes.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour à la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/quote_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $quote['id']) ?>">

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="quote_number" name="quote_number" class="form-control" value="<?= e((string) $quote['quote_number']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                <label class="form-label" for="quote_number">Numéro devis</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="request_id" class="form-select" aria-label="Demande" required>
                <option value="">Choisir une demande</option>
                <?php foreach ($requests as $request): ?>
                    <option value="<?= e((string) $request['id']) ?>" <?= (string) $quote['request_id'] === (string) $request['id'] ? 'selected' : '' ?>>
                        <?= e($request['request_number'] . ' - ' . $request['product_name'] . ' - ' . trim($request['first_name'] . ' ' . $request['last_name'])) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="status" class="form-select" aria-label="Statut">
                <option value="draft" <?= $quote['status'] === 'draft' ? 'selected' : '' ?>>Brouillon</option>
                <option value="sent" <?= $quote['status'] === 'sent' ? 'selected' : '' ?>>Envoyé</option>
                <option value="accepted" <?= $quote['status'] === 'accepted' ? 'selected' : '' ?>>Accepté</option>
                <option value="rejected" <?= $quote['status'] === 'rejected' ? 'selected' : '' ?>>Rejeté</option>
                <option value="expired" <?= $quote['status'] === 'expired' ? 'selected' : '' ?>>Expiré</option>
            </select>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="unit_price" name="unit_price" class="form-control" value="<?= e((string) $quote['unit_price']) ?>" required>
                <label class="form-label" for="unit_price">Prix produit</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="service_fee" name="service_fee" class="form-control" value="<?= e((string) $quote['service_fee']) ?>" required>
                <label class="form-label" for="service_fee">Frais de service</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="logistics_fee" name="logistics_fee" class="form-control" value="<?= e((string) $quote['logistics_fee']) ?>" required>
                <label class="form-label" for="logistics_fee">Frais logistiques</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="total_amount" name="total_amount" class="form-control" value="<?= e((string) $quote['total_amount']) ?>" required>
                <label class="form-label" for="total_amount">Montant total</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="currency_code" class="form-select" aria-label="Devise">
                <option value="USD" <?= $quote['currency_code'] === 'USD' ? 'selected' : '' ?>>USD</option>
                <option value="EUR" <?= $quote['currency_code'] === 'EUR' ? 'selected' : '' ?>>EUR</option>
                <option value="CNY" <?= $quote['currency_code'] === 'CNY' ? 'selected' : '' ?>>CNY</option>
                <option value="XOF" <?= $quote['currency_code'] === 'XOF' ? 'selected' : '' ?>>XOF</option>
            </select>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="date" id="validity_date" name="validity_date" class="form-control" value="<?= e((string) $quote['validity_date']) ?>">
                <label class="form-label" for="validity_date">Date de validité</label>
            </div>
        </div>

        <div class="col-md-4 d-flex align-items-center">
            <?php if ($isEdit && in_array($quote['status'], ['sent', 'accepted'], true)): ?>
                <form method="post" action="<?= e(base_url('actions/quote_convert.php')) ?>">
                    <input type="hidden" name="id" value="<?= e((string) $quote['id']) ?>">
                    <button type="submit" class="btn btn-outline-success btn-rounded">Convertir en commande</button>
                </form>
            <?php endif; ?>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="notes" name="notes" class="form-control" rows="4"><?= e((string) $quote['notes']) ?></textarea>
                <label class="form-label" for="notes">Notes</label>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/quotes.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
