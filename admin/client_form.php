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
$client = [
    'id' => null,
    'client_code' => '',
    'company_name' => '',
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'country' => '',
    'city' => '',
    'address' => '',
    'preferred_language' => 'fr',
    'notes' => '',
];

$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord le sch&eacute;ma SQL puis v&eacute;rifie includes/config.php.';
}

$clientId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($pdo instanceof PDO && $clientId > 0) {
    $statement = $pdo->prepare('SELECT * FROM clients WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $clientId]);
    $record = $statement->fetch();

    if ($record) {
        $client = $record;
        $isEdit = true;
    } else {
        $errors[] = 'Le client demande est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastCode = (string) $pdo->query('SELECT client_code FROM clients ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastCode, $matches) === 1) {
        $client['client_code'] = 'CLI-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($client['client_code'] === '') {
        $client['client_code'] = 'CLI-001';
    }
}

render_dashboard_header($isEdit ? 'Modifier un client' : 'Nouveau client', $links);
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
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise &agrave; jour de la fiche client' : 'Cr&eacute;ation d une fiche client' ?></h2>
        </div>
        <a href="<?= e(base_url('admin/clients.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour &agrave; la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/client_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $client['id']) ?>">

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="client_code" name="client_code" class="form-control" value="<?= e((string) $client['client_code']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                <label class="form-label" for="client_code">Code client</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="company_name" name="company_name" class="form-control" value="<?= e((string) $client['company_name']) ?>">
                <label class="form-label" for="company_name">Entreprise</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="preferred_language" class="form-select" aria-label="Langue preferee">
                <option value="fr" <?= $client['preferred_language'] === 'fr' ? 'selected' : '' ?>>Fran&ccedil;ais</option>
                <option value="en" <?= $client['preferred_language'] === 'en' ? 'selected' : '' ?>>Anglais</option>
            </select>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="first_name" name="first_name" class="form-control" value="<?= e((string) $client['first_name']) ?>" required>
                <label class="form-label" for="first_name">Prenom</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="last_name" name="last_name" class="form-control" value="<?= e((string) $client['last_name']) ?>" required>
                <label class="form-label" for="last_name">Nom</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="email" id="email" name="email" class="form-control" value="<?= e((string) $client['email']) ?>" required>
                <label class="form-label" for="email">Email</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e((string) $client['phone']) ?>" required>
                <label class="form-label" for="phone">T&eacute;l&eacute;phone</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="country" name="country" class="form-control" value="<?= e((string) $client['country']) ?>" required>
                <label class="form-label" for="country">Pays</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="city" name="city" class="form-control" value="<?= e((string) $client['city']) ?>">
                <label class="form-label" for="city">Ville</label>
            </div>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="address" name="address" class="form-control" rows="3"><?= e((string) $client['address']) ?></textarea>
                <label class="form-label" for="address">Adresse</label>
            </div>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="notes" name="notes" class="form-control" rows="4"><?= e((string) $client['notes']) ?></textarea>
                <label class="form-label" for="notes">Notes internes</label>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/clients.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
