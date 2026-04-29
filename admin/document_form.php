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
];

$pdo = db();
$flash = get_flash();
$errors = [];
$orders = [];
$requests = [];
$shipments = [];
$clients = [];
$suppliers = [];
$document = [
    'id' => null,
    'order_id' => '',
    'request_id' => '',
    'shipment_id' => '',
    'client_id' => '',
    'supplier_id' => '',
    'document_type' => 'other',
    'title' => '',
    'file_name' => '',
    'file_path' => '',
    'mime_type' => '',
    'file_size' => '',
    'description' => '',
];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord le sch&eacute;ma SQL puis v&eacute;rifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $orders = $pdo->query('SELECT id, order_number FROM orders ORDER BY created_at DESC')->fetchAll();
    $requests = $pdo->query('SELECT id, request_number FROM requests ORDER BY created_at DESC')->fetchAll();
    $shipments = $pdo->query('SELECT id, shipment_number FROM shipments ORDER BY created_at DESC')->fetchAll();
    $clients = $pdo->query('SELECT id, first_name, last_name FROM clients ORDER BY first_name ASC, last_name ASC')->fetchAll();
    $suppliers = $pdo->query('SELECT id, supplier_code, name FROM suppliers ORDER BY name ASC')->fetchAll();
}

$documentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$prefillOrderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
$prefillShipmentId = isset($_GET['shipment_id']) ? (int) $_GET['shipment_id'] : 0;
$prefillRequestId = isset($_GET['request_id']) ? (int) $_GET['request_id'] : 0;

if ($pdo instanceof PDO && $documentId > 0) {
    $statement = $pdo->prepare('SELECT * FROM documents WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $documentId]);
    $record = $statement->fetch();

    if ($record) {
        $document = $record;
        $isEdit = true;
    } else {
        $errors[] = 'Le document demand&eacute; est introuvable.';
    }
}

if (!$isEdit) {
    if ($prefillOrderId > 0) {
        $document['order_id'] = (string) $prefillOrderId;
    }
    if ($prefillShipmentId > 0) {
        $document['shipment_id'] = (string) $prefillShipmentId;
    }
    if ($prefillRequestId > 0) {
        $document['request_id'] = (string) $prefillRequestId;
    }
}

render_dashboard_header($isEdit ? 'Modifier un document' : 'Nouveau document', $links);
?>

<?php if ($flash !== null): ?>
    <div class="alert alert-<?= e($flash['type']) ?> mb-4" role="alert">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <?= e(implode(' ', $errors)) ?>
    </div>
<?php endif; ?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise &agrave; jour du document' : 'D&eacute;p&ocirc;t d un document' ?></h2>
            <p class="text-muted mb-0">Associe le document &agrave; une commande, une demande, une exp&eacute;dition, un client ou un fournisseur.</p>
        </div>
        <a href="<?= e(base_url('admin/documents.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour &agrave; la liste</a>
    </div>

    <?php if ($isEdit && $document['file_path'] !== ''): ?>
        <div class="alert alert-info">
            Fichier actuel :
            <a href="<?= e(upload_url($document['file_path'])) ?>" target="_blank" rel="noopener noreferrer"><?= e($document['file_name']) ?></a>
        </div>
    <?php endif; ?>

    <form method="post" action="<?= e(base_url('actions/document_save.php')) ?>" enctype="multipart/form-data" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $document['id']) ?>">

        <div class="col-md-4">
            <select name="document_type" class="form-select" aria-label="Type document">
                <option value="quote" <?= $document['document_type'] === 'quote' ? 'selected' : '' ?>>Devis</option>
                <option value="supplier_invoice" <?= $document['document_type'] === 'supplier_invoice' ? 'selected' : '' ?>>Facture fournisseur</option>
                <option value="customer_invoice" <?= $document['document_type'] === 'customer_invoice' ? 'selected' : '' ?>>Facture client</option>
                <option value="payment_receipt" <?= $document['document_type'] === 'payment_receipt' ? 'selected' : '' ?>>Recu paiement</option>
                <option value="quality_photo" <?= $document['document_type'] === 'quality_photo' ? 'selected' : '' ?>>Photo qualite</option>
                <option value="quality_video" <?= $document['document_type'] === 'quality_video' ? 'selected' : '' ?>>Video qualite</option>
                <option value="shipping_note" <?= $document['document_type'] === 'shipping_note' ? 'selected' : '' ?>>Bordereau expedition</option>
                <option value="customs_document" <?= $document['document_type'] === 'customs_document' ? 'selected' : '' ?>>Document douanier</option>
                <option value="other" <?= $document['document_type'] === 'other' ? 'selected' : '' ?>>Autre</option>
            </select>
        </div>

        <div class="col-md-8">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="title" name="title" class="form-control" value="<?= e((string) $document['title']) ?>" required>
                <label class="form-label" for="title">Titre</label>
            </div>
        </div>

        <div class="col-md-6">
            <select name="order_id" class="form-select" aria-label="Commande associee">
                <option value="">Aucune commande</option>
                <?php foreach ($orders as $order): ?>
                    <option value="<?= e((string) $order['id']) ?>" <?= (string) $document['order_id'] === (string) $order['id'] ? 'selected' : '' ?>><?= e($order['order_number']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-6">
            <select name="request_id" class="form-select" aria-label="Demande associee">
                <option value="">Aucune demande</option>
                <?php foreach ($requests as $request): ?>
                    <option value="<?= e((string) $request['id']) ?>" <?= (string) $document['request_id'] === (string) $request['id'] ? 'selected' : '' ?>><?= e($request['request_number']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="shipment_id" class="form-select" aria-label="Expedition associee">
                <option value="">Aucune expedition</option>
                <?php foreach ($shipments as $shipment): ?>
                    <option value="<?= e((string) $shipment['id']) ?>" <?= (string) $document['shipment_id'] === (string) $shipment['id'] ? 'selected' : '' ?>><?= e($shipment['shipment_number']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="client_id" class="form-select" aria-label="Client associe">
                <option value="">Aucun client</option>
                <?php foreach ($clients as $client): ?>
                    <option value="<?= e((string) $client['id']) ?>" <?= (string) $document['client_id'] === (string) $client['id'] ? 'selected' : '' ?>><?= e(trim($client['first_name'] . ' ' . $client['last_name'])) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <select name="supplier_id" class="form-select" aria-label="Fournisseur associe">
                <option value="">Aucun fournisseur</option>
                <?php foreach ($suppliers as $supplier): ?>
                    <option value="<?= e((string) $supplier['id']) ?>" <?= (string) $document['supplier_id'] === (string) $supplier['id'] ? 'selected' : '' ?>><?= e($supplier['supplier_code'] . ' - ' . $supplier['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-12">
            <label class="form-label" for="document_file">Fichier <?= $isEdit ? '(laisser vide pour conserver le fichier actuel)' : '' ?></label>
            <input type="file" id="document_file" name="document_file" class="form-control" <?= $isEdit ? '' : 'required' ?>>
        </div>

        <div class="col-12">
            <div class="form-outline" data-mdb-input-init>
                <textarea id="description" name="description" class="form-control" rows="4"><?= e((string) $document['description']) ?></textarea>
                <label class="form-label" for="description">Description</label>
            </div>
        </div>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/documents.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
