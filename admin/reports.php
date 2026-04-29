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
    ['label' => 'Rapports', 'path' => 'admin/reports.php'],
    ['label' => 'Messages', 'path' => 'admin/messages.php'],
    ['label' => 'Utilisateurs', 'path' => 'admin/users.php'],
];

$pdo = db();
$warning = null;
$stats = [
    'clients' => 0,
    'requests' => 0,
    'quotes' => 0,
    'orders' => 0,
    'payments_pending' => 0,
    'shipments_in_transit' => 0,
    'messages_unread' => 0,
    'turnover' => 0.0,
    'paid_total' => 0.0,
    'margin_total' => 0.0,
];
$orderStatuses = [];
$recentPayments = [];

if ($pdo instanceof PDO) {
    ensure_contact_messages_table($pdo);

    $stats['clients'] = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    $stats['requests'] = (int) $pdo->query('SELECT COUNT(*) FROM requests')->fetchColumn();
    $stats['quotes'] = (int) $pdo->query('SELECT COUNT(*) FROM quotes')->fetchColumn();
    $stats['orders'] = (int) $pdo->query('SELECT COUNT(*) FROM orders')->fetchColumn();
    $stats['payments_pending'] = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
    $stats['shipments_in_transit'] = (int) $pdo->query("SELECT COUNT(*) FROM shipments WHERE status = 'in_transit'")->fetchColumn();
    $stats['messages_unread'] = (int) $pdo->query('SELECT COUNT(*) FROM contact_messages WHERE is_read = 0')->fetchColumn();
    $stats['turnover'] = (float) $pdo->query('SELECT COALESCE(SUM(final_total), 0) FROM orders')->fetchColumn();
    $stats['paid_total'] = (float) $pdo->query('SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = "confirmed"')->fetchColumn();
    $stats['margin_total'] = (float) $pdo->query('SELECT COALESCE(SUM(margin_total), 0) FROM orders')->fetchColumn();

    $orderStatuses = $pdo->query(
        'SELECT status, COUNT(*) AS total
         FROM orders
         GROUP BY status
         ORDER BY total DESC'
    )->fetchAll();

    $recentPayments = $pdo->query(
        'SELECT payments.payment_reference, payments.amount, payments.status, payments.payment_date,
                orders.order_number, clients.first_name, clients.last_name
         FROM payments
         INNER JOIN orders ON orders.id = payments.order_id
         INNER JOIN clients ON clients.id = orders.client_id
         ORDER BY payments.created_at DESC
         LIMIT 6'
    )->fetchAll();
} else {
    $warning = 'Connexion à la base de données impossible. Le rapport ne peut pas être chargé.';
}

render_dashboard_header('Rapports', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4" role="alert">
        <?= e($warning) ?>
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Clients</div>
            <div class="metric-value"><?= e((string) $stats['clients']) ?></div>
            <div class="small text-muted">Fiches enregistrées</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Demandes</div>
            <div class="metric-value"><?= e((string) $stats['requests']) ?></div>
            <div class="small text-muted">Demandes clients reçues</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Devis</div>
            <div class="metric-value"><?= e((string) $stats['quotes']) ?></div>
            <div class="small text-muted">Devis préparés</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Commandes</div>
            <div class="metric-value"><?= e((string) $stats['orders']) ?></div>
            <div class="small text-muted">Commandes créées</div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Chiffre d’affaires</div>
            <div class="metric-value"><?= e(format_currency($stats['turnover'], 'XOF')) ?></div>
            <div class="small text-muted">Total des commandes</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Paiements confirmés</div>
            <div class="metric-value"><?= e(format_currency($stats['paid_total'], 'XOF')) ?></div>
            <div class="small text-muted">Somme encaissée</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Marge cumulée</div>
            <div class="metric-value"><?= e(format_currency($stats['margin_total'], 'XOF')) ?></div>
            <div class="small text-muted">Marge sur commandes</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Messages non lus</div>
            <div class="metric-value"><?= e((string) $stats['messages_unread']) ?></div>
            <div class="small text-muted">À traiter par l’administration</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-5">
        <div class="panel-card h-100">
            <h2 class="h5 fw-bold mb-3">Statut des commandes</h2>
            <?php if ($orderStatuses === []): ?>
                <p class="text-muted mb-0">Aucune commande à analyser pour le moment.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Statut</th>
                            <th class="text-end">Total</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($orderStatuses as $status): ?>
                            <tr>
                                <td><?= e(ucwords(str_replace('_', ' ', (string) $status['status']))) ?></td>
                                <td class="text-end"><?= e((string) $status['total']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="col-xl-7">
        <div class="panel-card h-100">
            <h2 class="h5 fw-bold mb-3">Paiements récents</h2>
            <?php if ($recentPayments === []): ?>
                <p class="text-muted mb-0">Aucun paiement récent pour le moment.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Référence</th>
                            <th>Commande</th>
                            <th>Client</th>
                            <th>Montant</th>
                            <th>Statut</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentPayments as $payment): ?>
                            <tr>
                                <td><?= e($payment['payment_reference']) ?></td>
                                <td><?= e($payment['order_number']) ?></td>
                                <td><?= e(trim($payment['first_name'] . ' ' . $payment['last_name'])) ?></td>
                                <td><?= e(format_currency((float) $payment['amount'], 'XOF')) ?></td>
                                <td><?= e(ucfirst((string) $payment['status'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php render_dashboard_footer(); ?>
