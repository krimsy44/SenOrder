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
$stats = [
    'clients_total' => 0,
    'active_orders' => 0,
    'pending_payments' => 0,
    'margin_total' => 0.0,
];
$recentOrders = [];
$priorities = [];
$warning = null;

if ($pdo instanceof PDO) {
    $stats['clients_total'] = (int) $pdo->query('SELECT COUNT(*) FROM clients')->fetchColumn();
    $stats['active_orders'] = (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status NOT IN ('delivered', 'closed', 'cancelled')")->fetchColumn();
    $stats['pending_payments'] = (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
    $stats['margin_total'] = (float) $pdo->query('SELECT COALESCE(SUM(margin_total), 0) FROM orders')->fetchColumn();

    $recentStatement = $pdo->query(
        'SELECT
            orders.order_number,
            orders.status,
            orders.final_total,
            orders.currency_code,
            clients.first_name,
            clients.last_name
         FROM orders
         INNER JOIN clients ON clients.id = orders.client_id
         ORDER BY orders.created_at DESC
         LIMIT 5'
    );
    $recentOrders = $recentStatement->fetchAll();

    $priorities = [
        [
            'title' => 'Relancer paiements en attente',
            'details' => (int) $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn() . ' paiement(s) &agrave; confirmer.',
        ],
        [
            'title' => 'Commandes en sourcing',
            'details' => (int) $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'sourcing_in_progress'")->fetchColumn() . ' commande(s) en sourcing actif.',
        ],
        [
            'title' => 'Exp&eacute;ditions en transit',
            'details' => (int) $pdo->query("SELECT COUNT(*) FROM shipments WHERE status = 'in_transit'")->fetchColumn() . ' exp&eacute;dition(s) en cours de transport.',
        ],
    ];
} else {
    $warning = 'Connexion &agrave; la base de donn&eacute;es impossible. Le tableau de bord affiche seulement la structure.';
}

render_dashboard_header('Tableau de bord administrateur', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4"><?= $warning ?></div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Clients</div>
            <div class="metric-value"><?= e((string) $stats['clients_total']) ?></div>
            <div class="small text-muted">Fiches clients enregistr&eacute;es</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Commandes actives</div>
            <div class="metric-value"><?= e((string) $stats['active_orders']) ?></div>
            <div class="small text-muted">Suivies actuellement par l'&eacute;quipe</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Paiements en attente</div>
            <div class="metric-value"><?= e((string) $stats['pending_payments']) ?></div>
            <div class="small text-muted">Relances ou validations &agrave; faire</div>
        </div>
    </div>
    <div class="col-md-6 col-xl-3">
        <div class="stat-card h-100">
            <div class="text-muted small">Marge cumul&eacute;e</div>
            <div class="metric-value"><?= e(format_currency($stats['margin_total'])) ?></div>
            <div class="small text-muted">Calcul &agrave; partir des commandes</div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-xl-8">
        <div class="panel-card h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">Commandes r&eacute;centes</h2>
                <a href="<?= e(base_url('admin/orders.php')) ?>" class="btn btn-sm btn-outline-dark btn-rounded">Voir tout</a>
            </div>

            <?php if ($recentOrders === []): ?>
                <p class="text-muted mb-0">Aucune commande r&eacute;cente pour le moment.</p>
            <?php else: ?>
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead>
                        <tr>
                            <th>Commande</th>
                            <th>Client</th>
                            <th>Statut</th>
                            <th>Montant</th>
                        </tr>
                        </thead>
                        <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <tr>
                                <td><?= e($order['order_number']) ?></td>
                                <td><?= e(trim($order['first_name'] . ' ' . $order['last_name'])) ?></td>
                                <td><?= e(ucwords(str_replace('_', ' ', (string) $order['status']))) ?></td>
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
            <h2 class="h5 fw-bold mb-3">Priorit&eacute;s du jour</h2>
            <div class="d-flex flex-column gap-3">
                <?php if ($priorities === []): ?>
                    <div class="border rounded-4 p-3 bg-light">
                        <div class="fw-semibold">Aucune alerte prioritaire</div>
                        <div class="small text-muted">Les prochaines actions appara&icirc;tront ici.</div>
                    </div>
                <?php else: ?>
                    <?php foreach ($priorities as $priority): ?>
                        <div class="border rounded-4 p-3 bg-light">
                            <div class="fw-semibold"><?= $priority['title'] ?></div>
                            <div class="small text-muted"><?= $priority['details'] ?></div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php render_dashboard_footer(); ?>
