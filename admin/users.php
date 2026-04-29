<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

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

$internalRoleCodes = internal_role_codes();
$rolePlaceholders = implode(',', array_fill(0, count($internalRoleCodes), '?'));
$functionSummaries = [
    'Gestion clients' => 'Clients et demandes',
    'Gestion fournisseurs' => 'Fournisseurs',
    'Gestion devis' => 'Devis uniquement',
    'Gestion commandes' => 'Commandes uniquement',
    'Gestion paiements' => 'Paiements uniquement',
    'Gestion logistique' => 'Expéditions et suivi',
    'Gestion documents' => 'Documents uniquement',
];

$pdo = db();
$flash = get_flash();
$users = [];
$dbError = null;

if ($pdo instanceof PDO) {
    $statement = $pdo->prepare(
        "SELECT
            users.id,
            users.first_name,
            users.last_name,
            users.email,
            users.phone,
            users.status,
            users.created_at,
            roles.name AS role_name,
            roles.code AS role_code
         FROM users
         INNER JOIN roles ON roles.id = users.role_id
         WHERE roles.code IN ($rolePlaceholders)
         ORDER BY users.created_at DESC"
    );
    $statement->execute($internalRoleCodes);
    $users = $statement->fetchAll();
} else {
    $dbError = 'Connexion à la base de données impossible. Vérifie la configuration MySQL.';
}

render_dashboard_header('Gestion des utilisateurs', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Utilisateurs internes</h2>
        </div>
        <a href="<?= e(base_url('admin/user_form.php')) ?>" class="btn btn-dark btn-rounded">Nouvel utilisateur</a>
    </div>

    <div class="row g-3 mb-4">
        <?php foreach ($functionSummaries as $functionName => $summary): ?>
            <div class="col-md-6 col-xl-3">
                <div class="border rounded-4 p-3 bg-light h-100">
                    <div class="fw-semibold"><?= e($functionName) ?></div>
                    <div class="small text-muted"><?= e($summary) ?></div>
                </div>
            </div>
        <?php endforeach; ?>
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
    <?php elseif ($users === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucun utilisateur interne pour le moment</h3>
            <p class="text-muted mb-3">Crée un premier compte pour ton assistante ou ton équipe.</p>
            <a href="<?= e(base_url('admin/user_form.php')) ?>" class="btn btn-dark btn-rounded">Créer le premier utilisateur</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Utilisateur</th>
                    <th>Contact</th>
                    <th>Fonction</th>
                    <th>Statut</th>
                    <th>Créé le</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($users as $user): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e(trim($user['first_name'] . ' ' . $user['last_name'])) ?></div>
                        </td>
                        <td>
                            <div><?= e($user['email']) ?></div>
                            <div class="small text-muted"><?= e($user['phone'] ?: 'Téléphone non renseigné') ?></div>
                        </td>
                        <td><?= e($user['role_name']) ?></td>
                        <td><?= e(ucfirst((string) $user['status'])) ?></td>
                        <td><?= e(date('d/m/Y', strtotime((string) $user['created_at']))) ?></td>
                        <td class="text-end">
                            <a href="<?= e(base_url('admin/user_form.php?id=' . $user['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
