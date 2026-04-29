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
$stats = [
    'active_orders' => 0,
    'quotes_total' => 0,
    'remaining_total' => 0.0,
    'recent_documents' => 0,
];
$orders = [];
$documents = [];
$warning = null;

if ($client === null) {
    $warning = 'Aucun profil client relié à ce compte. Crée un client avec le même email que le compte connecté pour voir les données.';
} elseif ($pdo instanceof PDO) {
    $orderSql = 'SELECT
                    orders.*,
                    shipments.status AS shipment_status,
                    shipments.estimated_arrival_date
                 FROM orders
                 LEFT JOIN shipments ON shipments.order_id = orders.id
                 WHERE orders.client_id = :client_id
                 GROUP BY orders.id
                 ORDER BY orders.created_at DESC';
    $statement = $pdo->prepare($orderSql);
    $statement->execute(['client_id' => $client['id']]);
    $orders = $statement->fetchAll();

    foreach ($orders as $order) {
        if (!in_array($order['status'], ['delivered', 'closed', 'cancelled'], true)) {
            $stats['active_orders']++;
        }
        $stats['remaining_total'] += max(0, (float) $order['final_total'] - (float) $order['paid_total']);
    }

    $quoteStatement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM quotes
         INNER JOIN requests ON requests.id = quotes.request_id
         WHERE requests.client_id = :client_id'
    );
    $quoteStatement->execute(['client_id' => $client['id']]);
    $stats['quotes_total'] = (int) $quoteStatement->fetchColumn();

    $documentStatement = $pdo->prepare(
        'SELECT * FROM documents
         WHERE client_id = :client_id OR order_id IN (SELECT id FROM orders WHERE client_id = :client_id)
         ORDER BY created_at DESC
         LIMIT 3'
    );
    $documentStatement->execute(['client_id' => $client['id']]);
    $documents = $documentStatement->fetchAll();
    $stats['recent_documents'] = count($documents);
}

render_dashboard_header('Espace client', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4"><?= e($warning) ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Commandes en cours</div>
            <div class="metric-value"><?= e((string) $stats['active_orders']) ?></div>
            <div class="small text-muted"><?= e($client ? 'Profil : ' . trim($client['first_name'] . ' ' . $client['last_name']) : 'Profil non relié') ?></div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Devis</div>
            <div class="metric-value"><?= e((string) $stats['quotes_total']) ?></div>
            <div class="small text-muted">Devis associés à vos demandes</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Paiement restant</div>
            <div class="metric-value"><?= e(format_currency($stats['remaining_total'])) ?></div>
            <div class="small text-muted">Somme des soldes de vos commandes</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Documents récents</div>
            <div class="metric-value"><?= e((string) $stats['recent_documents']) ?></div>
            <div class="small text-muted">Factures, reçus et preuves disponibles</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="panel-card h-100">
            <h2 class="h5 fw-bold mb-3">Suivi de vos commandes</h2>
            <?php if ($orders === []): ?>
                <p class="text-muted mb-0">Aucune commande disponible pour ce compte client.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Statut</th>
                            <th>Prochaine étape</th>
                            <th>Montant</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach (array_slice($orders, 0, 5) as $order): ?>
                            <tr>
                                <td><?= e($order['order_number']) ?></td>
                                <td><?= e(ucwords(str_replace('_', ' ', (string) $order['status']))) ?></td>
                                <td>
                                    <?= e($order['estimated_arrival_date'] ? 'Arrivée estimée ' . $order['estimated_arrival_date'] : (($order['shipment_status'] ?? null) ? ucwords(str_replace('_', ' ', (string) $order['shipment_status'])) : 'Suivi à venir')) ?>
                                </td>
                                <td><?= e(format_currency((float) $order['final_total'], $order['currency_code'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel-card h-100">
            <h2 class="h5 fw-bold mb-3">Documents disponibles</h2>
            <?php if ($documents === []): ?>
                <p class="text-muted mb-0">Aucun document disponible pour le moment.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($documents as $document): ?>
                        <div class="border rounded-4 p-3 bg-light">
                            <div class="fw-semibold"><?= e($document['title']) ?></div>
                            <div class="small text-muted"><?= e(ucwords(str_replace('_', ' ', (string) $document['document_type']))) ?></div>
                            <div class="small mt-2">
                                <a href="<?= e(upload_url($document['file_path'])) ?>" target="_blank" rel="noopener noreferrer">Ouvrir le document</a>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php render_dashboard_footer(); ?>
