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
$documents = [];
$warning = null;

if ($client === null) {
    $warning = 'Aucun profil client relié à ce compte.';
} elseif ($pdo instanceof PDO) {
    $statement = $pdo->prepare(
        'SELECT documents.*, orders.order_number, shipments.shipment_number
         FROM documents
         LEFT JOIN orders ON orders.id = documents.order_id
         LEFT JOIN shipments ON shipments.id = documents.shipment_id
         WHERE documents.client_id = :client_id
            OR documents.order_id IN (SELECT id FROM orders WHERE client_id = :client_id)
         ORDER BY documents.created_at DESC'
    );
    $statement->execute(['client_id' => $client['id']]);
    $documents = $statement->fetchAll();
}

render_dashboard_header('Mes documents', $links);
?>

<?php if ($warning !== null): ?>
    <div class="alert alert-warning mb-4"><?= e($warning) ?></div>
<?php endif; ?>

<div class="panel-card">
    <h2 class="h5 fw-bold mb-3">Documents disponibles</h2>

    <?php if ($documents === []): ?>
        <p class="text-muted mb-0">Aucun document disponible pour ce compte client.</p>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Liaison</th>
                    <th>Accès</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($documents as $document): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($document['title']) ?></div>
                            <div class="small text-muted"><?= e((string) $document['created_at']) ?></div>
                        </td>
                        <td><?= e(ucwords(str_replace('_', ' ', (string) $document['document_type']))) ?></td>
                        <td><?= e($document['order_number'] ?: ($document['shipment_number'] ?: 'Liaison générale')) ?></td>
                        <td><a href="<?= e(upload_url($document['file_path'])) ?>" target="_blank" rel="noopener noreferrer">Ouvrir</a></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
