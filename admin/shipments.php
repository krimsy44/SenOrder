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
$shipments = [];
$stats = ['warehouse_received' => 0, 'in_transit' => 0, 'arrived' => 0, 'delivered' => 0];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                shipments.*,
                orders.order_number,
                clients.first_name,
                clients.last_name
            FROM shipments
            INNER JOIN orders ON orders.id = shipments.order_id
            INNER JOIN clients ON clients.id = orders.client_id
            ORDER BY shipments.created_at DESC';
    $shipments = $pdo->query($sql)->fetchAll();

    $statRows = $pdo->query('SELECT status, COUNT(*) AS total FROM shipments GROUP BY status')->fetchAll();
    foreach ($statRows as $row) {
        if (isset($stats[$row['status']])) {
            $stats[$row['status']] = (int) $row['total'];
        }
    }
} else {
    $dbError = 'Connexion à la base de données impossible. Importe d abord database/schema.sql et vérifie les identifiants MySQL.';
}

render_dashboard_header('Gestion logistique', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Expéditions et suivi</h2>
            <p class="text-muted mb-0">Suivi des colis, du transport et de l'historique logistique jusqu'à la livraison.</p>
        </div>
        <a href="<?= e(base_url('admin/shipment_form.php')) ?>" class="btn btn-dark btn-rounded">Nouvelle expédition</a>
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
    <?php else: ?>
        <div class="row g-3 mb-4">
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['warehouse_received']) ?></strong><br><span class="text-muted small">Entrepôt</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['in_transit']) ?></strong><br><span class="text-muted small">En transit</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['arrived']) ?></strong><br><span class="text-muted small">Arrivées</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['delivered']) ?></strong><br><span class="text-muted small">Livrées</span></div></div>
        </div>

        <?php if ($shipments === []): ?>
            <div class="border rounded-4 p-4 bg-light">
                <h3 class="h6 fw-bold">Aucune expédition pour le moment</h3>
                <p class="text-muted mb-3">Ajoute une expédition pour suivre une commande jusqu'à sa livraison.</p>
                <a href="<?= e(base_url('admin/shipment_form.php')) ?>" class="btn btn-dark btn-rounded">Créer la première expédition</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Transport</th>
                        <th>Destination</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($shipments as $shipment): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($shipment['shipment_number']) ?></div>
                                <div class="small text-muted"><?= e($shipment['departure_date'] ?: 'Date non renseignée') ?></div>
                            </td>
                            <td><?= e($shipment['order_number']) ?></td>
                            <td><?= e(trim($shipment['first_name'] . ' ' . $shipment['last_name'])) ?></td>
                            <td><?= e(ucfirst((string) $shipment['transport_type'])) ?></td>
                            <td><?= e(trim(($shipment['destination_city'] ?: '') . ' ' . $shipment['destination_country'])) ?></td>
                            <td><?= e(ucwords(str_replace('_', ' ', (string) $shipment['status']))) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                                    <a href="<?= e(base_url('admin/document_form.php?shipment_id=' . $shipment['id'])) ?>" class="btn btn-sm btn-outline-secondary btn-rounded">Document</a>
                                    <a href="<?= e(base_url('admin/shipment_form.php?id=' . $shipment['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                    <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                        <form method="post" action="<?= e(base_url('actions/shipment_delete.php')) ?>" onsubmit="return confirm('Supprimer cette expédition ?');">
                                            <input type="hidden" name="id" value="<?= e((string) $shipment['id']) ?>">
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
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
