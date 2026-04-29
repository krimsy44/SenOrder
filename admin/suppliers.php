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
    ['label' => 'Utilisateurs', 'path' => 'admin/users.php'],
];

$pdo = db();
$flash = get_flash();
$suppliers = [];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                suppliers.*,
                supplier_types.name AS supplier_type_name
            FROM suppliers
            INNER JOIN supplier_types ON supplier_types.id = suppliers.supplier_type_id
            ORDER BY suppliers.created_at DESC';
    $suppliers = $pdo->query($sql)->fetchAll();
} else {
    $dbError = 'Connexion à la base de données impossible. Importe d abord database/schema.sql et vérifie les identifiants MySQL.';
}

render_dashboard_header('Gestion des fournisseurs', $links);
?>

<div class="panel-card h-100">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Base fournisseurs</h2>
        </div>
        <a href="<?= e(base_url('admin/supplier_form.php')) ?>" class="btn btn-dark btn-rounded">Ajouter un fournisseur</a>
    </div>

    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?> mb-4" role="alert">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
        <div class="alert alert-warning mb-0" role="alert">
            <?= e($dbError) ?>
        </div>
    <?php elseif ($suppliers === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucun fournisseur pour le moment</h3>
            <p class="text-muted mb-3">Ajoute les fournisseurs locaux, WeChat et 1688 pour préparer le sourcing.</p>
            <a href="<?= e(base_url('admin/supplier_form.php')) ?>" class="btn btn-dark btn-rounded">Créer le premier fournisseur</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Nom</th>
                    <th>Type</th>
                    <th>Contact</th>
                    <th>Confiance</th>
                    <th>Délai</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($suppliers as $supplier): ?>
                    <tr>
                        <td><?= e($supplier['supplier_code']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($supplier['name']) ?></div>
                            <div class="small text-muted"><?= e($supplier['city'] ?: ($supplier['country'] ?: 'Sans localisation')) ?></div>
                        </td>
                        <td><?= e($supplier['supplier_type_name']) ?></td>
                        <td>
                            <div><?= e($supplier['contact_name'] ?: 'Contact non renseigné') ?></div>
                            <div class="small text-muted"><?= e($supplier['phone'] ?: ($supplier['wechat_number'] ?: 'Aucun canal')) ?></div>
                        </td>
                        <td><?= e(ucfirst((string) $supplier['trust_level'])) ?></td>
                        <td><?= e($supplier['usual_lead_time_days'] !== null ? $supplier['usual_lead_time_days'] . ' j' : 'N/A') ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a href="<?= e(base_url('admin/supplier_form.php?id=' . $supplier['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                    <form method="post" action="<?= e(base_url('actions/supplier_delete.php')) ?>" onsubmit="return confirm('Supprimer ce fournisseur ?');">
                                        <input type="hidden" name="id" value="<?= e((string) $supplier['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-rounded">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
