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
$payments = [];
$warning = null;

if ($client === null) {
    $warning = 'Aucun profil client relié à ce compte.';
} elseif ($pdo instanceof PDO) {
    $statement = $pdo->prepare(
        'SELECT payments.*, orders.order_number
         FROM payments
         INNER JOIN orders ON orders.id = payments.order_id
         WHERE payments.client_id = :client_id
         ORDER BY payments.payment_date DESC, payments.created_at DESC'
    );
    $statement->execute(['client_id' => $client['id']]);
    $payments = $statement->fetchAll();
}

render_dashboard_header('Mes paiements', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4"><?= e($warning) ?></div>
<?php endif; ?>

<div class="panel-card">
    <h2 class="h5 fw-bold mb-3">Historique des paiements</h2>

    <?php if ($payments === []): ?>
        <p class="text-muted mb-0">Aucun paiement disponible pour ce compte client.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Référence</th>
                    <th>Commande</th>
                    <th>Type</th>
                    <th>Montant</th>
                    <th>Statut</th>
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
                        <td><?= e(ucwords(str_replace('_', ' ', (string) $payment['payment_type']))) ?></td>
                        <td><?= e(format_currency((float) $payment['amount'], $payment['currency_code'])) ?></td>
                        <td><?= e(ucfirst((string) $payment['status'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
