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
$supplier = [
    'id' => null,
    'supplier_code' => '',
    'supplier_type_id' => '',
    'name' => '',
    'contact_name' => '',
    'phone' => '',
    'email' => '',
    'wechat_number' => '',
    'platform_link' => '',
    'city' => '',
    'province' => '',
    'country' => 'China',
    'product_categories' => '',
    'trust_level' => 'medium',
    'usual_lead_time_days' => '',
    'payment_terms' => '',
    'internal_notes' => '',
    'last_negotiation_date' => '',
];
$supplierTypes = [];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord le sch&eacute;ma SQL puis v&eacute;rifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $supplierTypes = $pdo->query('SELECT id, name FROM supplier_types ORDER BY name ASC')->fetchAll();
}

$supplierId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($pdo instanceof PDO && $supplierId > 0) {
    $statement = $pdo->prepare('SELECT * FROM suppliers WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $supplierId]);
    $record = $statement->fetch();

    if ($record) {
        $supplier = $record;
        $isEdit = true;
    } else {
        $errors[] = 'Le fournisseur demande est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastCode = (string) $pdo->query('SELECT supplier_code FROM suppliers ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastCode, $matches) === 1) {
        $supplier['supplier_code'] = 'SUP-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($supplier['supplier_code'] === '') {
        $supplier['supplier_code'] = 'SUP-001';
    }

    if ($supplier['supplier_type_id'] === '' && $supplierTypes !== []) {
        $supplier['supplier_type_id'] = (string) $supplierTypes[0]['id'];
    }
}

render_dashboard_header($isEdit ? 'Modifier un fournisseur' : 'Nouveau fournisseur', $links);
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
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise &agrave; jour de la fiche fournisseur' : 'Cr&eacute;ation d une fiche fournisseur' ?></h2>
            <p class="text-muted mb-0">Gestion des fournisseurs locaux, WeChat, 1688 et autres plateformes.</p>
        </div>
        <a href="<?= e(base_url('admin/suppliers.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour &agrave; la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/supplier_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $supplier['id']) ?>">

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="supplier_code" name="supplier_code" class="form-control" value="<?= e((string) $supplier['supplier_code']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                <label class="form-label" for="supplier_code">Code fournisseur</label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="supplier_type_id" class="form-select" aria-label="Type fournisseur" required>
                <option value="">Choisir un type</option>
                <?php foreach ($supplierTypes as $type): ?>
                    <option value="<?= e((string) $type['id']) ?>" <?= (string) $supplier['supplier_type_id'] === (string) $type['id'] ? 'selected' : '' ?>>
                        <?= e($type['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="trust_level" class="form-select" aria-label="Niveau de confiance">
                <option value="low" <?= $supplier['trust_level'] === 'low' ? 'selected' : '' ?>>Faible</option>
                <option value="medium" <?= $supplier['trust_level'] === 'medium' ? 'selected' : '' ?>>Moyen</option>
                <option value="high" <?= $supplier['trust_level'] === 'high' ? 'selected' : '' ?>>Eleve</option>
            </select>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="name" name="name" class="form-control" value="<?= e((string) $supplier['name']) ?>" required>
                <label class="form-label" for="name">Nom du fournisseur</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="contact_name" name="contact_name" class="form-control" value="<?= e((string) $supplier['contact_name']) ?>">
                <label class="form-label" for="contact_name">Personne de contact</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e((string) $supplier['phone']) ?>">
                <label class="form-label" for="phone">T&eacute;l&eacute;phone</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="email" id="email" name="email" class="form-control" value="<?= e((string) $supplier['email']) ?>">
                <label class="form-label" for="email">Email</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="wechat_number" name="wechat_number" class="form-control" value="<?= e((string) $supplier['wechat_number']) ?>">
                <label class="form-label" for="wechat_number">Num&eacute;ro WeChat</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="url" id="platform_link" name="platform_link" class="form-control" value="<?= e((string) $supplier['platform_link']) ?>">
                <label class="form-label" for="platform_link">Lien 1688 ou plateforme</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="city" name="city" class="form-control" value="<?= e((string) $supplier['city']) ?>">
                <label class="form-label" for="city">Ville</label>
            </div>
        </div>

        <div class="col-md-3">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="province" name="province" class="form-control" value="<?= e((string) $supplier['province']) ?>">
                <label class="form-label" for="province">Province</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="country" name="country" class="form-control" value="<?= e((string) $supplier['country']) ?>" required>
                <label class="form-label" for="country">Pays</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="number" min="0" id="usual_lead_time_days" name="usual_lead_time_days" class="form-control" value="<?= e((string) $supplier['usual_lead_time_days']) ?>">
                <label class="form-label" for="usual_lead_time_days">D&eacute;lai habituel (jours)</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="date" id="last_negotiation_date" name="last_negotiation_date" class="form-control" value="<?= e((string) $supplier['last_negotiation_date']) ?>">
                <label class="form-label" for="last_negotiation_date">Derni&egrave;re n&eacute;gociation</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="product_categories" name="product_categories" class="form-control" rows="3"><?= e((string) $supplier['product_categories']) ?></textarea>
                <label class="form-label" for="product_categories">Cat&eacute;gories de produits</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="payment_terms" name="payment_terms" class="form-control" rows="3"><?= e((string) $supplier['payment_terms']) ?></textarea>
                <label class="form-label" for="payment_terms">Conditions de paiement</label>
            </div>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="internal_notes" name="internal_notes" class="form-control" rows="4"><?= e((string) $supplier['internal_notes']) ?></textarea>
                <label class="form-label" for="internal_notes">Notes internes</label>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/suppliers.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
