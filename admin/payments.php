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
$payments = [];
$stats = ['pending' => 0, 'confirmed' => 0, 'cancelled' => 0, 'amount' => 0.0];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                payments.*,
                orders.order_number,
                clients.first_name,
                clients.last_name,
                clients.company_name
            FROM payments
            INNER JOIN orders ON orders.id = payments.order_id
            INNER JOIN clients ON clients.id = payments.client_id
            ORDER BY payments.payment_date DESC, payments.created_at DESC';
    $payments = $pdo->query($sql)->fetchAll();

    $statRows = $pdo->query('SELECT status, COUNT(*) AS total, COALESCE(SUM(amount), 0) AS amount_total FROM payments GROUP BY status')->fetchAll();
    foreach ($statRows as $row) {
        if (isset($stats[$row['status']])) {
            $stats[$row['status']] = (int) $row['total'];
        }
        $stats['amount'] += (float) $row['amount_total'];
    }
} else {
    $dbError = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord database/schema.sql et v&eacute;rifie les identifiants MySQL.';
}

render_dashboard_header('Gestion des paiements', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Flux financiers</h2>
            <p class="text-muted mb-0">Suivi des acomptes, soldes, paiements fournisseurs et autres flux li&eacute;s aux commandes.</p>
        </div>
        <a href="<?= e(base_url('admin/payment_form.php')) ?>" class="btn btn-dark btn-rounded">Nouveau paiement</a>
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
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['pending']) ?></strong><br><span class="text-muted small">En attente</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['confirmed']) ?></strong><br><span class="text-muted small">Confirmes</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e((string) $stats['cancelled']) ?></strong><br><span class="text-muted small">Annules</span></div></div>
            <div class="col-md-3"><div class="border rounded-4 p-3 bg-light"><strong><?= e(format_currency($stats['amount'])) ?></strong><br><span class="text-muted small">Volume total</span></div></div>
        </div>

        <?php if ($payments === []): ?>
            <div class="border rounded-4 p-4 bg-light">
                <h3 class="h6 fw-bold">Aucun paiement pour le moment</h3>
                <p class="text-muted mb-3">Enregistre un premier paiement a partir d une commande existante.</p>
                <a href="<?= e(base_url('admin/payment_form.php')) ?>" class="btn btn-dark btn-rounded">Creer le premier paiement</a>
            </div>
        <?php else: ?>
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead>
                    <tr>
                        <th>Reference</th>
                        <th>Commande</th>
                        <th>Client</th>
                        <th>Type</th>
                        <th>Montant</th>
                        <th>Statut</th>
                        <th class="text-end">Actions</th>
                    </tr>
                    </thead>
                    <tbody>
                    <?php foreach ($payments as $payment): ?>
                        <tr>
                            <td>
                                <div class="fw-semibold"><?= e($payment['payment_reference']) ?></div>
                                <div class="small text-muted"><?= e($payment['payment_date']) ?></div>
                            </td>
                            <td><?= e($payment['order_number']) ?></td>
                            <td>
                                <div class="fw-semibold"><?= e(trim($payment['first_name'] . ' ' . $payment['last_name'])) ?></div>
                                <div class="small text-muted"><?= e($payment['company_name'] ?: 'Sans entreprise') ?></div>
                            </td>
                            <td><?= e(ucwords(str_replace('_', ' ', (string) $payment['payment_type']))) ?></td>
                            <td><?= e(format_currency((float) $payment['amount'], $payment['currency_code'])) ?></td>
                            <td><?= e(ucfirst((string) $payment['status'])) ?></td>
                            <td class="text-end">
                                <div class="d-inline-flex gap-2">
                                    <a href="<?= e(base_url('admin/payment_form.php?id=' . $payment['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                    <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                        <form method="post" action="<?= e(base_url('actions/payment_delete.php')) ?>" onsubmit="return confirm('Supprimer ce paiement ?');">
                                            <input type="hidden" name="id" value="<?= e((string) $payment['id']) ?>">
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
