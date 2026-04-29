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
$request = [
    'id' => null,
    'request_number' => '',
    'client_id' => '',
    'product_name' => '',
    'product_description' => '',
    'quantity' => 1,
    'specifications' => '',
    'estimated_budget' => '',
    'desired_deadline' => '',
    'destination_country' => '',
    'destination_city' => '',
    'status' => 'received',
    'source_channel' => 'web',
];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord le sch&eacute;ma SQL puis v&eacute;rifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $clients = $pdo->query('SELECT id, first_name, last_name, company_name FROM clients ORDER BY first_name ASC, last_name ASC')->fetchAll();
    if ($clients === []) {
        $errors[] = 'Ajoute d abord au moins un client avant de cr&eacute;er une demande.';
    }
}

$requestId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($pdo instanceof PDO && $requestId > 0) {
    $statement = $pdo->prepare('SELECT * FROM requests WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $requestId]);
    $record = $statement->fetch();

    if ($record) {
        $request = $record;
        $isEdit = true;
    } else {
        $errors[] = 'La demande demand&eacute;e est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastNumber = (string) $pdo->query('SELECT request_number FROM requests ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastNumber, $matches) === 1) {
        $request['request_number'] = 'REQ-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($request['request_number'] === '') {
        $request['request_number'] = 'REQ-001';
    }

    if ($request['client_id'] === '' && $clients !== []) {
        $request['client_id'] = (string) $clients[0]['id'];
    }
}

render_dashboard_header($isEdit ? 'Modifier une demande' : 'Nouvelle demande', $links);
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
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise &agrave; jour de la demande' : 'Cr&eacute;ation d une demande client' ?></h2>
            <p class="text-muted mb-0">Chaque demande pourra ensuite &eacute;voluer en devis, puis en commande.</p>
        </div>
        <a href="<?= e(base_url('admin/requests.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour &agrave; la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/request_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="request_number" name="request_number" class="form-control" value="<?= e((string) $request['request_number']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                <label class="form-label" for="request_number">Num&eacute;ro demande</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="client_id" class="form-select" aria-label="Client" required>
                <option value="">Choisir un client</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= e((string) $client['id']) ?>" <?= (string) $request['client_id'] === (string) $client['id'] ? 'selected' : '' ?>>
                        <?= e(trim($client['first_name'] . ' ' . $client['last_name']) . ($client['company_name'] ? ' - ' . $client['company_name'] : '')) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="status" class="form-select" aria-label="Statut">
                <option value="received" <?= $request['status'] === 'received' ? 'selected' : '' ?>>Recue</option>
                <option value="quoted" <?= $request['status'] === 'quoted' ? 'selected' : '' ?>>En devis</option>
                <option value="validated" <?= $request['status'] === 'validated' ? 'selected' : '' ?>>Validee</option>
                <option value="cancelled" <?= $request['status'] === 'cancelled' ? 'selected' : '' ?>>Annulee</option>
            </select>
        </div>

        <div class="col-md-8">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="product_name" name="product_name" class="form-control" value="<?= e((string) $request['product_name']) ?>" required>
                <label class="form-label" for="product_name">Produit</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="1" id="quantity" name="quantity" class="form-control" value="<?= e((string) $request['quantity']) ?>" required>
                <label class="form-label" for="quantity">Quantit&eacute;</label>
            </div>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="product_description" name="product_description" class="form-control" rows="4" required><?= e((string) $request['product_description']) ?></textarea>
                <label class="form-label" for="product_description">Description produit</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="specifications" name="specifications" class="form-control" rows="3"><?= e((string) $request['specifications']) ?></textarea>
                <label class="form-label" for="specifications">Caract&eacute;ristiques / sp&eacute;cifications</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" step="0.01" id="estimated_budget" name="estimated_budget" class="form-control" value="<?= e((string) $request['estimated_budget']) ?>">
                <label class="form-label" for="estimated_budget">Budget estimatif</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="date" id="desired_deadline" name="desired_deadline" class="form-control" value="<?= e((string) $request['desired_deadline']) ?>">
                <label class="form-label" for="desired_deadline">D&eacute;lai souhait&eacute;</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="destination_country" name="destination_country" class="form-control" value="<?= e((string) $request['destination_country']) ?>" required>
                <label class="form-label" for="destination_country">Pays destination</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="destination_city" name="destination_city" class="form-control" value="<?= e((string) $request['destination_city']) ?>">
                <label class="form-label" for="destination_city">Ville destination</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="source_channel" class="form-select" aria-label="Canal source">
                <option value="web" <?= $request['source_channel'] === 'web' ? 'selected' : '' ?>>Web</option>
                <option value="admin" <?= $request['source_channel'] === 'admin' ? 'selected' : '' ?>>Admin</option>
                <option value="whatsapp" <?= $request['source_channel'] === 'whatsapp' ? 'selected' : '' ?>>WhatsApp</option>
                <option value="wechat" <?= $request['source_channel'] === 'wechat' ? 'selected' : '' ?>>WeChat</option>
                <option value="other" <?= $request['source_channel'] === 'other' ? 'selected' : '' ?>>Autre</option>
            </select>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/requests.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
