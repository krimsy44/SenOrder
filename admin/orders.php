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
$orders = [];
$stats = [
    'sourcing_in_progress' => 0,
    'quality_control' => 0,
    'delivered' => 0,
];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                orders.*,
                clients.first_name,
                clients.last_name,
                clients.company_name,
                quotes.quote_number,
                COUNT(DISTINCT order_items.id) AS item_count,
                COUNT(DISTINCT supplier_quotes.id) AS supplier_count,
                GROUP_CONCAT(DISTINCT order_items.product_name ORDER BY order_items.id SEPARATOR ", ") AS product_names,
                GROUP_CONCAT(DISTINCT suppliers.name ORDER BY suppliers.name SEPARATOR ", ") AS supplier_names
            FROM orders
            INNER JOIN clients ON clients.id = orders.client_id
            LEFT JOIN quotes ON quotes.id = orders.quote_id
            LEFT JOIN order_items ON order_items.order_id = orders.id
            LEFT JOIN order_supplier_quotes AS supplier_quotes ON supplier_quotes.order_id = orders.id
            LEFT JOIN suppliers ON suppliers.id = supplier_quotes.supplier_id
            GROUP BY orders.id
            ORDER BY orders.created_at DESC';
    $orders = $pdo->query($sql)->fetchAll();

    $statRows = $pdo->query('SELECT status, COUNT(*) AS total FROM orders GROUP BY status')->fetchAll();
    foreach ($statRows as $row) {
        if (isset($stats[$row['status']])) {
            $stats[$row['status']] = (int) $row['total'];
        }
    }
} else {
    $dbError = 'Connexion à la base de données impossible. Importe d abord database/schema.sql et vérifie les identifiants MySQL.';
}

render_dashboard_header('Suivi des commandes', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Pipeline des commandes</h2>
        </div>
        <div class="d-flex gap-2 flex-wrap">
            <a href="<?= e(base_url('admin/order_form.php')) ?>" class="btn btn-dark btn-rounded">Nouvelle commande</a>
        </div>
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
            <div class="col-md-4"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['sourcing_in_progress']) ?></strong><br><span class="text-muted small">Sourcing en cours</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['quality_control']) ?></strong><br><span class="text-muted small">Contrôle qualité</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['delivered']) ?></strong><br><span class="text-muted small">Livrées</span></div></div>
        </div>

        <?php if ($orders === []): ?>
            <div class="border rounded-4 p-4 bg-light">
                <h3 class="h6 fw-bold">Aucune commande pour le moment</h3>
                <p class="text-muted mb-3">Tu peux créer une commande directement ou convertir un devis envoyé/accepté.</p>
                <a href="<?= e(base_url('admin/order_form.php')) ?>" class="btn btn-dark btn-rounded">Créer la première commande</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Numéro</th>
                        <th>Client</th>
                        <th>Produit</th>
                        <th>Fournisseur</th>
                        <th>Statut</th>
                        <th>Montant final</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($orders as $order): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($order['order_number']) ?></div>
                                <div class="small text-muted"><?= e($order['quote_number'] ? 'Depuis ' . $order['quote_number'] : 'Sans devis') ?></div>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e(trim($order['first_name'] . ' ' . $order['last_name'])) ?></div>
                                <div class="small text-muted"><?= e($order['company_name'] ?: 'Sans entreprise') ?></div>
                            </td>
                            <td>
                                <div><?= e($order['product_names'] ?: 'Sans ligne produit') ?></div>
                                <div class="small text-muted"><?= e((string) $order['item_count']) ?> ligne(s)</div>
                            </td>
                            <td>
                                <div><?= e($order['supplier_names'] ?: 'Aucun fournisseur') ?></div>
                                <div class="small text-muted"><?= e((string) $order['supplier_count']) ?> fournisseur(s)</div>
                            </td>
                            <td><?= e(ucwords(str_replace('_', ' ', (string) $order['status']))) ?></td>
                            <td><?= e(format_currency((float) $order['final_total'], $order['currency_code'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                                    <a href="<?= e(base_url('admin/order_form.php?id=' . $order['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                    <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                        <form method="post" action="<?= e(base_url('actions/order_delete.php')) ?>" onsubmit="return confirm('Supprimer cette commande ?');">
                                            <input type="hidden" name="id" value="<?= e((string) $order['id']) ?>">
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
