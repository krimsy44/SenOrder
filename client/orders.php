<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['client']);

$links = [
    ['label' => 'Tableau de bord', 'path' => 'client/dashboard.php'],
    ['label' => 'Mes devis', 'path' => 'client/quotes.php'],
    ['label' => 'Mes commandes', 'path' => 'client/orders.php'],
    ['label' => 'Mes paiements', 'path' => 'client/payments.php'],
    ['label' => 'Mes documents', 'path' => 'client/documents.php'],
];

$client = current_client_profile();
$pdo = db();
$orders = [];
$warning = null;

if ($client === null) {
    $warning = 'Aucun profil client relié à ce compte.';
} elseif ($pdo instanceof PDO) {
    $statement = $pdo->prepare(
        'SELECT
            orders.*,
            order_items.product_name,
            shipments.shipment_number,
            shipments.status AS shipment_status,
            shipments.estimated_arrival_date
         FROM orders
         LEFT JOIN order_items ON order_items.order_id = orders.id
         LEFT JOIN shipments ON shipments.order_id = orders.id
         WHERE orders.client_id = :client_id
         GROUP BY orders.id
         ORDER BY orders.created_at DESC'
    );
    $statement->execute(['client_id' => $client['id']]);
    $orders = $statement->fetchAll();
}

render_dashboard_header('Mes commandes', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4"><?= e($warning) ?></div>
<?php endif; ?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Historique des commandes</h2>
            <p class="text-muted mb-0">Suivi des statuts, montants et soldes restants par dossier.</p>
        </div>
    </div>

    <?php if ($orders === []): ?>
        <p class="text-muted mb-0">Aucune commande trouvée pour ce compte client.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Produit</th>
                    <th>Statut</th>
                    <th>Expédition</th>
                    <th>Reste à payer</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($orders as $order): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($order['order_number']) ?></div>
                            <div class="small text-muted"><?= e((string) $order['created_at']) ?></div>
                        </td>
                        <td><?= e($order['product_name'] ?: 'Produit non renseigné') ?></td>
                        <td><?= e(ucwords(str_replace('_', ' ', (string) $order['status']))) ?></td>
                        <td>
                            <div><?= e($order['shipment_number'] ?: 'Aucune expédition') ?></div>
                            <div class="small text-muted"><?= e($order['estimated_arrival_date'] ?: ($order['shipment_status'] ? ucwords(str_replace('_', ' ', (string) $order['shipment_status'])) : 'Suivi à venir')) ?></div>
                        </td>
                        <td><?= e(format_currency(max(0, (float) $order['final_total'] - (float) $order['paid_total']), $order['currency_code'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
