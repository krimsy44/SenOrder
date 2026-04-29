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
$requests = [];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                requests.*,
                clients.first_name,
                clients.last_name,
                clients.company_name
            FROM requests
            INNER JOIN clients ON clients.id = requests.client_id
            ORDER BY requests.created_at DESC';
    $requests = $pdo->query($sql)->fetchAll();
} else {
    $dbError = 'Connexion à la base de données impossible. Importe d abord database/schema.sql et vérifie les identifiants MySQL.';
}

render_dashboard_header('Gestion des demandes', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Demandes clients</h2>
            <p class="text-muted mb-0">Premier maillon du flux métier avant devis et commandes.</p>
        </div>
        <a href="<?= e(base_url('admin/request_form.php')) ?>" class="btn btn-dark btn-rounded">Nouvelle demande</a>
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
    <?php elseif ($requests === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucune demande pour le moment</h3>
            <p class="text-muted mb-3">Crée une première demande pour préparer ensuite les devis et les commandes.</p>
            <a href="<?= e(base_url('admin/request_form.php')) ?>" class="btn btn-dark btn-rounded">Créer la première demande</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Client</th>
                    <th>Produit</th>
                    <th>Quantité</th>
                    <th>Destination</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($requests as $request): ?>
                    <tr>
                        <td><?= e($request['request_number']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e(trim($request['first_name'] . ' ' . $request['last_name'])) ?></div>
                            <div class="small text-muted"><?= e($request['company_name'] ?: 'Sans entreprise') ?></div>
                        </td>
                        <td><?= e($request['product_name']) ?></td>
                        <td><?= e((string) $request['quantity']) ?></td>
                        <td><?= e(trim(($request['destination_city'] ?: '') . ' ' . $request['destination_country'])) ?></td>
                        <td><?= e(ucfirst((string) $request['status'])) ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a href="<?= e(base_url('admin/request_form.php?id=' . $request['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                <a href="<?= e(base_url('admin/quote_form.php?request_id=' . $request['id'])) ?>" class="btn btn-sm btn-outline-success btn-rounded">Devis</a>
                                <a href="<?= e(base_url('admin/document_form.php?request_id=' . $request['id'])) ?>" class="btn btn-sm btn-outline-dark btn-rounded">Document</a>
                                <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                    <form method="post" action="<?= e(base_url('actions/request_delete.php')) ?>" onsubmit="return confirm('Supprimer cette demande ?');">
                                        <input type="hidden" name="id" value="<?= e((string) $request['id']) ?>">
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
