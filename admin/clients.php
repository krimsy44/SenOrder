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
$clients = [];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                clients.*,
                COUNT(DISTINCT requests.id) AS request_count,
                COUNT(DISTINCT orders.id) AS order_count
            FROM clients
            LEFT JOIN requests ON requests.client_id = clients.id
            LEFT JOIN orders ON orders.client_id = clients.id
            GROUP BY clients.id
            ORDER BY clients.created_at DESC';
    $clients = $pdo->query($sql)->fetchAll();
} else {
    $dbError = 'Connexion à la base de données impossible. Importe d abord database/schema.sql et vérifie les identifiants MySQL.';
}

render_dashboard_header('Gestion des clients', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Fiches clients</h2>
        </div>
        <a href="<?= e(base_url('admin/client_form.php')) ?>" class="btn btn-dark btn-rounded">Nouveau client</a>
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
    <?php elseif ($clients === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucun client pour le moment</h3>
            <p class="text-muted mb-3">Commence par créer ta première fiche client pour alimenter les demandes et commandes.</p>
            <a href="<?= e(base_url('admin/client_form.php')) ?>" class="btn btn-dark btn-rounded">Créer le premier client</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Code</th>
                    <th>Client</th>
                    <th>Contact</th>
                    <th>Pays</th>
                    <th>Demandes</th>
                    <th>Commandes</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($clients as $client): ?>
                    <tr>
                        <td><?= e($client['client_code']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e(trim(($client['first_name'] ?? '') . ' ' . ($client['last_name'] ?? ''))) ?></div>
                            <div class="small text-muted"><?= e($client['company_name'] ?: 'Sans entreprise') ?></div>
                        </td>
                        <td>
                            <div><?= e($client['email']) ?></div>
                            <div class="small text-muted"><?= e($client['phone']) ?></div>
                        </td>
                        <td><?= e($client['country']) ?></td>
                        <td><?= e((string) $client['request_count']) ?></td>
                        <td><?= e((string) $client['order_count']) ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a href="<?= e(base_url('admin/client_form.php?id=' . $client['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                    <form method="post" action="<?= e(base_url('actions/client_delete.php')) ?>" onsubmit="return confirm('Supprimer ce client ?');">
                                        <input type="hidden" name="id" value="<?= e((string) $client['id']) ?>">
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
