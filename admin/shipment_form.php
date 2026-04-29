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
$trackingEvents = [[
    'tracking_status' => '',
    'tracking_details' => '',
    'event_date' => date('Y-m-d\TH:i'),
]];
$shipment = [
    'id' => null,
    'order_id' => '',
    'shipment_number' => '',
    'transport_type' => 'air',
    'package_count' => 1,
    'total_weight_kg' => '',
    'total_volume_cbm' => '',
    'departure_city' => '',
    'destination_country' => '',
    'destination_city' => '',
    'forwarder_name' => '',
    'departure_date' => '',
    'estimated_arrival_date' => '',
    'actual_arrival_date' => '',
    'status' => 'warehouse_received',
    'notes' => '',
];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion &agrave; la base de donn&eacute;es impossible. Importe d abord le sch&eacute;ma SQL puis v&eacute;rifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $orders = $pdo->query(
        'SELECT orders.id, orders.order_number, clients.first_name, clients.last_name
         FROM orders
         INNER JOIN clients ON clients.id = orders.client_id
         ORDER BY orders.created_at DESC'
    )->fetchAll();

    if ($orders === []) {
        $errors[] = 'Ajoute d abord une commande avant de cr&eacute;er une exp&eacute;dition.';
    }
}

$shipmentId = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$prefillOrderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;

if ($pdo instanceof PDO && $shipmentId > 0) {
    $statement = $pdo->prepare('SELECT * FROM shipments WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $shipmentId]);
    $record = $statement->fetch();

    if ($record) {
        $shipment = $record;
        $isEdit = true;

        $trackingStatement = $pdo->prepare('SELECT * FROM shipment_tracking WHERE shipment_id = :id ORDER BY event_date DESC');
        $trackingStatement->execute(['id' => $shipmentId]);
        $loadedTrackingEvents = $trackingStatement->fetchAll();
        if ($loadedTrackingEvents !== []) {
            $trackingEvents = array_map(static function (array $event): array {
                $event['event_date'] = $event['event_date'] ? date('Y-m-d\TH:i', strtotime((string) $event['event_date'])) : '';
                return $event;
            }, $loadedTrackingEvents);
        }
    } else {
        $errors[] = 'L exp&eacute;dition demand&eacute;e est introuvable.';
    }
}

if ($pdo instanceof PDO && !$isEdit) {
    $lastNumber = (string) $pdo->query('SELECT shipment_number FROM shipments ORDER BY id DESC LIMIT 1')->fetchColumn();
    if (preg_match('/(\d+)$/', $lastNumber, $matches) === 1) {
        $shipment['shipment_number'] = 'EXP-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    } elseif ($shipment['shipment_number'] === '') {
        $shipment['shipment_number'] = 'EXP-001';
    }

    if ($prefillOrderId > 0) {
        $shipment['order_id'] = (string) $prefillOrderId;
    } elseif ($orders !== []) {
        $shipment['order_id'] = (string) $orders[0]['id'];
    }

    $trackingEvents[0]['tracking_status'] = ucwords(str_replace('_', ' ', $shipment['status']));
}

render_dashboard_header($isEdit ? 'Modifier une expédition' : 'Nouvelle expédition', $links);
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

<div class="row g-4">
    <div class="col-xl-8">
        <div class="panel-card h-100">
            <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                <div>
                    <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise &agrave; jour de l exp&eacute;dition' : 'Cr&eacute;ation d une exp&eacute;dition' ?></h2>
                    <p class="text-muted mb-0">Le module logistique suit le transport, les dates et l &eacute;tat de livraison.</p>
                </div>
                <a href="<?= e(base_url('admin/shipments.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour &agrave; la liste</a>
            </div>

            <form method="post" action="<?= e(base_url('actions/shipment_save.php')) ?>" class="row g-4">
                <input type="hidden" name="id" value="<?= e((string) $shipment['id']) ?>">

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="text" id="shipment_number" name="shipment_number" class="form-control" value="<?= e((string) $shipment['shipment_number']) ?>" <?= $isEdit ? 'readonly' : '' ?> required>
                        <label class="form-label" for="shipment_number">Num&eacute;ro exp&eacute;dition</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <select name="order_id" class="form-select" aria-label="Commande" required>
                        <option value="">Choisir une commande</option>
                        <?php foreach ($orders as $order): ?>
                            <option value="<?= e((string) $order['id']) ?>" <?= (string) $shipment['order_id'] === (string) $order['id'] ? 'selected' : '' ?>>
                                <?= e($order['order_number'] . ' - ' . trim($order['first_name'] . ' ' . $order['last_name'])) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>

                <div class="col-md-4">
                    <select name="transport_type" class="form-select" aria-label="Type transport">
                        <option value="air" <?= $shipment['transport_type'] === 'air' ? 'selected' : '' ?>>Air</option>
                        <option value="sea" <?= $shipment['transport_type'] === 'sea' ? 'selected' : '' ?>>Mer</option>
                        <option value="road" <?= $shipment['transport_type'] === 'road' ? 'selected' : '' ?>>Route</option>
                        <option value="rail" <?= $shipment['transport_type'] === 'rail' ? 'selected' : '' ?>>Rail</option>
                        <option value="mixed" <?= $shipment['transport_type'] === 'mixed' ? 'selected' : '' ?>>Mixte</option>
                    </select>
                </div>

                <div class="col-md-3">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="number" min="1" id="package_count" name="package_count" class="form-control" value="<?= e((string) $shipment['package_count']) ?>" required>
                        <label class="form-label" for="package_count">Nombre colis</label>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="number" min="0" step="0.01" id="total_weight_kg" name="total_weight_kg" class="form-control" value="<?= e((string) $shipment['total_weight_kg']) ?>">
                        <label class="form-label" for="total_weight_kg">Poids kg</label>
                    </div>
                </div>

                <div class="col-md-3">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="number" min="0" step="0.001" id="total_volume_cbm" name="total_volume_cbm" class="form-control" value="<?= e((string) $shipment['total_volume_cbm']) ?>">
                        <label class="form-label" for="total_volume_cbm">Volume cbm</label>
                    </div>
                </div>

                <div class="col-md-3">
                    <select name="status" class="form-select" aria-label="Statut expedition">
                        <option value="warehouse_received" <?= $shipment['status'] === 'warehouse_received' ? 'selected' : '' ?>>Entrepot recu</option>
                        <option value="quality_check" <?= $shipment['status'] === 'quality_check' ? 'selected' : '' ?>>Controle qualite</option>
                        <option value="grouped" <?= $shipment['status'] === 'grouped' ? 'selected' : '' ?>>Regroupe</option>
                        <option value="in_transit" <?= $shipment['status'] === 'in_transit' ? 'selected' : '' ?>>En transit</option>
                        <option value="arrived" <?= $shipment['status'] === 'arrived' ? 'selected' : '' ?>>Arrive</option>
                        <option value="out_for_delivery" <?= $shipment['status'] === 'out_for_delivery' ? 'selected' : '' ?>>En livraison</option>
                        <option value="delivered" <?= $shipment['status'] === 'delivered' ? 'selected' : '' ?>>Livre</option>
                    </select>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="text" id="departure_city" name="departure_city" class="form-control" value="<?= e((string) $shipment['departure_city']) ?>">
                        <label class="form-label" for="departure_city">Ville depart</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="text" id="destination_country" name="destination_country" class="form-control" value="<?= e((string) $shipment['destination_country']) ?>" required>
                        <label class="form-label" for="destination_country">Pays destination</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="text" id="destination_city" name="destination_city" class="form-control" value="<?= e((string) $shipment['destination_city']) ?>">
                        <label class="form-label" for="destination_city">Ville destination</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="text" id="forwarder_name" name="forwarder_name" class="form-control" value="<?= e((string) $shipment['forwarder_name']) ?>">
                        <label class="form-label" for="forwarder_name">Transitaire</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="date" id="departure_date" name="departure_date" class="form-control" value="<?= e((string) $shipment['departure_date']) ?>">
                        <label class="form-label" for="departure_date">Date depart</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="date" id="estimated_arrival_date" name="estimated_arrival_date" class="form-control" value="<?= e((string) $shipment['estimated_arrival_date']) ?>">
                        <label class="form-label" for="estimated_arrival_date">Arrivee estimee</label>
                    </div>
                </div>

                <div class="col-md-4">
                    <div class="form-outline" data-mdb-input-init>
                        <input type="date" id="actual_arrival_date" name="actual_arrival_date" class="form-control" value="<?= e((string) $shipment['actual_arrival_date']) ?>">
                        <label class="form-label" for="actual_arrival_date">Arrivee reelle</label>
                    </div>
                </div>

                <div class="col-12">
                    <div class="form-outline" data-mdb-input-init>
                        <textarea id="notes" name="notes" class="form-control" rows="4"><?= e((string) $shipment['notes']) ?></textarea>
                        <label class="form-label" for="notes">Notes logistiques</label>
                    </div>
                </div>

                <div class="col-12"><hr></div>
                <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-3">
                    <h3 class="h6 fw-bold mb-0">Evenements de tracking</h3>
                    <button type="button" class="btn btn-outline-dark btn-sm btn-rounded" data-add-tracking-event>Ajouter un evenement</button>
                </div>

                <div class="col-12 d-flex flex-column gap-3" id="tracking-events-container">
                    <?php foreach ($trackingEvents as $index => $event): ?>
                        <div class="border rounded-4 p-3 tracking-event-row" data-tracking-event-row>
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <div class="fw-semibold">Evenement <span data-tracking-label><?= e((string) ($index + 1)) ?></span></div>
                                <button type="button" class="btn btn-outline-danger btn-sm btn-rounded" data-remove-tracking-event <?= count($trackingEvents) === 1 ? 'disabled' : '' ?>>Retirer</button>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-4">
                                    <div class="form-outline" data-mdb-input-init>
                                        <input type="text" name="tracking_events[<?= e((string) $index) ?>][tracking_status]" class="form-control" value="<?= e((string) $event['tracking_status']) ?>">
                                        <label class="form-label">Statut tracking</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-outline" data-mdb-input-init>
                                        <input type="datetime-local" name="tracking_events[<?= e((string) $index) ?>][event_date]" class="form-control" value="<?= e((string) $event['event_date']) ?>">
                                        <label class="form-label">Date evenement</label>
                                    </div>
                                </div>
                                <div class="col-md-4">
                                    <div class="form-outline" data-mdb-input-init>
                                        <input type="text" name="tracking_events[<?= e((string) $index) ?>][tracking_details]" class="form-control" value="<?= e((string) ($event['tracking_details'] ?? '')) ?>">
                                        <label class="form-label">Details rapides</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <div class="col-12 d-flex flex-wrap gap-2">
                    <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
                    <a href="<?= e(base_url('admin/shipments.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
                </div>
            </form>
        </div>
    </div>

    <div class="col-xl-4">
        <div class="panel-card h-100">
            <h2 class="h5 fw-bold mb-3">Lecture rapide du suivi</h2>
            <?php if ($trackingEvents === []): ?>
                <p class="text-muted mb-0">Aucun evenement de suivi enregistre pour le moment.</p>
            <?php else: ?>
                <div class="d-flex flex-column gap-3">
                    <?php foreach ($trackingEvents as $event): ?>
                        <div class="border rounded-4 p-3 bg-light">
                            <div class="fw-semibold"><?= e($event['tracking_status'] ?: 'Statut non renseigne') ?></div>
                            <div class="small text-muted"><?= e(($event['event_date'] ?? '') !== '' ? str_replace('T', ' ', (string) $event['event_date']) : 'Date non renseignee') ?></div>
                            <div class="small mt-2"><?= e($event['tracking_details'] ?? 'Sans details') ?></div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<template id="tracking-event-template">
    <div class="border rounded-4 p-3 tracking-event-row" data-tracking-event-row>
        <div class="d-flex justify-content-between align-items-center mb-3">
            <div class="fw-semibold">Evenement <span data-tracking-label>__LABEL__</span></div>
            <button type="button" class="btn btn-outline-danger btn-sm btn-rounded" data-remove-tracking-event>Retirer</button>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <div class="form-outline" data-mdb-input-init>
                    <input type="text" name="tracking_events[__INDEX__][tracking_status]" class="form-control">
                    <label class="form-label">Statut tracking</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-outline" data-mdb-input-init>
                    <input type="datetime-local" name="tracking_events[__INDEX__][event_date]" class="form-control">
                    <label class="form-label">Date evenement</label>
                </div>
            </div>
            <div class="col-md-4">
                <div class="form-outline" data-mdb-input-init>
                    <input type="text" name="tracking_events[__INDEX__][tracking_details]" class="form-control">
                    <label class="form-label">Details rapides</label>
                </div>
            </div>
        </div>
    </div>
</template>

<?php render_dashboard_footer(); ?>
