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

$statusLabels = [
    'draft' => 'Brouillon',
    'sent' => 'Envoyé',
    'accepted' => 'Accepté',
    'rejected' => 'Rejeté',
    'expired' => 'Expiré',
];

$client = current_client_profile();
$pdo = db();
$quotes = [];
$warning = null;

if ($client === null) {
    $warning = 'Aucun profil client relié à ce compte.';
} elseif ($pdo instanceof PDO) {
    $statement = $pdo->prepare(
        'SELECT
            quotes.*,
            requests.request_number,
            requests.product_name,
            requests.quantity
         FROM quotes
         INNER JOIN requests ON requests.id = quotes.request_id
         WHERE requests.client_id = :client_id
         ORDER BY quotes.created_at DESC'
    );
    $statement->execute(['client_id' => $client['id']]);
    $quotes = $statement->fetchAll();
}

render_dashboard_header('Mes devis', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4"><?= e($warning) ?></div>
<?php endif; ?>

<div class="panel-card">
    <h2 class="h5 fw-bold mb-3">Devis disponibles</h2>

    <?php if ($quotes === []): ?>
        <p class="text-muted mb-0">Aucun devis disponible pour ce compte client.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Demande</th>
                    <th>Produit</th>
                    <th>Total</th>
                    <th>Validité</th>
                    <th>Statut</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($quotes as $quote): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($quote['quote_number']) ?></div>
                            <div class="small text-muted"><?= e((string) $quote['created_at']) ?></div>
                        </td>
                        <td><?= e($quote['request_number']) ?></td>
                        <td><?= e($quote['product_name'] . ' x' . $quote['quantity']) ?></td>
                        <td><?= e(format_currency((float) $quote['total_amount'], $quote['currency_code'])) ?></td>
                        <td><?= e($quote['validity_date'] ?: 'Non définie') ?></td>
                        <td><?= e($statusLabels[(string) $quote['status']] ?? ucfirst((string) $quote['status'])) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
