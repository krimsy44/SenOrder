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
$documents = [];
$dbError = null;

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                documents.*,
                orders.order_number,
                requests.request_number,
                shipments.shipment_number,
                clients.first_name,
                clients.last_name,
                suppliers.name AS supplier_name
            FROM documents
            LEFT JOIN orders ON orders.id = documents.order_id
            LEFT JOIN requests ON requests.id = documents.request_id
            LEFT JOIN shipments ON shipments.id = documents.shipment_id
            LEFT JOIN clients ON clients.id = documents.client_id
            LEFT JOIN suppliers ON suppliers.id = documents.supplier_id
            ORDER BY documents.created_at DESC';
    $documents = $pdo->query($sql)->fetchAll();
} else {
    $dbError = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord database/schema.sql et v&eacute;rifie les identifiants MySQL.';
}

render_dashboard_header('Gestion des documents', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Documents et preuves</h2>
            <p class="text-muted mb-0">Centralisation des factures, recus, photos, videos et pieces logistiques.</p>
        </div>
        <a href="<?= e(base_url('admin/document_form.php')) ?>" class="btn btn-dark btn-rounded">Nouveau document</a>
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
    <?php elseif ($documents === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucun document pour le moment</h3>
            <p class="text-muted mb-3">Ajoute une facture, un recu, une photo de controle qualite ou un bordereau.</p>
            <a href="<?= e(base_url('admin/document_form.php')) ?>" class="btn btn-dark btn-rounded">Creer le premier document</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Titre</th>
                    <th>Type</th>
                    <th>Liaison</th>
                    <th>Fichier</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($documents as $document): ?>
                    <tr>
                        <td>
                            <div class="fw-semibold"><?= e($document['title']) ?></div>
                            <div class="small text-muted">
                                <?= e($document['description'] ?: 'Sans description') ?>
                            </div>
                        </td>
                        <td><?= e(ucwords(str_replace('_', ' ', (string) $document['document_type']))) ?></td>
                        <td>
                            <?php
                            $bindings = [];
                            if ($document['order_number']) {
                                $bindings[] = 'Cmd ' . $document['order_number'];
                            }
                            if ($document['request_number']) {
                                $bindings[] = 'Dem ' . $document['request_number'];
                            }
                            if ($document['shipment_number']) {
                                $bindings[] = 'Exp ' . $document['shipment_number'];
                            }
                            if ($document['first_name'] || $document['last_name']) {
                                $bindings[] = 'Cli ' . trim(($document['first_name'] ?? '') . ' ' . ($document['last_name'] ?? ''));
                            }
                            if ($document['supplier_name']) {
                                $bindings[] = 'Four ' . $document['supplier_name'];
                            }
                            ?>
                            <?= e($bindings !== [] ? implode(' | ', $bindings) : 'Aucune liaison') ?>
                        </td>
                        <td>
                            <a href="<?= e(upload_url($document['file_path'])) ?>" target="_blank" rel="noopener noreferrer">
                                <?= e($document['file_name']) ?>
                            </a>
                            <div class="small text-muted"><?= e($document['mime_type'] ?: 'Type inconnu') ?></div>
                        </td>
                        <td><?= e((string) $document['created_at']) ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2">
                                <a href="<?= e(base_url('admin/document_form.php?id=' . $document['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                    <form method="post" action="<?= e(base_url('actions/document_delete.php')) ?>" onsubmit="return confirm('Supprimer ce document ?');">
                                        <input type="hidden" name="id" value="<?= e((string) $document['id']) ?>">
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
</div>

<?php render_dashboard_footer(); ?>
