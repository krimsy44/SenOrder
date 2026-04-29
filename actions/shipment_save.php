<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/shipments.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/shipments.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$orderId = (int) ($_POST['order_id'] ?? 0);
$data = [
    'shipment_number' => strtoupper(trim((string) ($_POST['shipment_number'] ?? ''))),
    'transport_type' => trim((string) ($_POST['transport_type'] ?? 'air')),
    'package_count' => (int) ($_POST['package_count'] ?? 1),
    'total_weight_kg' => $_POST['total_weight_kg'] !== '' ? (float) $_POST['total_weight_kg'] : null,
    'total_volume_cbm' => $_POST['total_volume_cbm'] !== '' ? (float) $_POST['total_volume_cbm'] : null,
    'departure_city' => trim((string) ($_POST['departure_city'] ?? '')),
    'destination_country' => trim((string) ($_POST['destination_country'] ?? '')),
    'destination_city' => trim((string) ($_POST['destination_city'] ?? '')),
    'forwarder_name' => trim((string) ($_POST['forwarder_name'] ?? '')),
    'departure_date' => trim((string) ($_POST['departure_date'] ?? '')),
    'estimated_arrival_date' => trim((string) ($_POST['estimated_arrival_date'] ?? '')),
    'actual_arrival_date' => trim((string) ($_POST['actual_arrival_date'] ?? '')),
    'status' => trim((string) ($_POST['status'] ?? 'warehouse_received')),
    'notes' => trim((string) ($_POST['notes'] ?? '')),
];

$rawTrackingEvents = $_POST['tracking_events'] ?? [];
$trackingEvents = [];
foreach ($rawTrackingEvents as $event) {
    $trackingStatus = trim((string) ($event['tracking_status'] ?? ''));
    $eventDate = trim((string) ($event['event_date'] ?? ''));
    $trackingDetails = trim((string) ($event['tracking_details'] ?? ''));

    if ($trackingStatus === '' && $eventDate === '' && $trackingDetails === '') {
        continue;
    }

    $trackingEvents[] = [
        'tracking_status' => $trackingStatus !== '' ? $trackingStatus : ucwords(str_replace('_', ' ', $data['status'])),
        'tracking_details' => $trackingDetails,
        'event_date' => $eventDate !== '' ? str_replace('T', ' ', $eventDate) . ':00' : date('Y-m-d H:i:s'),
    ];
}

if ($trackingEvents === []) {
    $trackingEvents[] = [
        'tracking_status' => ucwords(str_replace('_', ' ', $data['status'])),
        'tracking_details' => $data['notes'] !== '' ? $data['notes'] : 'Creation ou mise a jour de l expedition.',
        'event_date' => date('Y-m-d H:i:s'),
    ];
}

if ($data['shipment_number'] === '' || $orderId <= 0 || $data['package_count'] <= 0 || $data['destination_country'] === '') {
    set_flash('danger', 'Veuillez remplir les champs obligatoires de l expedition.');
    redirect_to($id > 0 ? 'admin/shipment_form.php?id=' . $id : 'admin/shipment_form.php');
}

if (!in_array($data['transport_type'], ['air', 'sea', 'road', 'rail', 'mixed'], true)) {
    $data['transport_type'] = 'air';
}

if (!in_array($data['status'], ['warehouse_received', 'quality_check', 'grouped', 'in_transit', 'arrived', 'out_for_delivery', 'delivered'], true)) {
    $data['status'] = 'warehouse_received';
}

foreach (['departure_date', 'estimated_arrival_date', 'actual_arrival_date'] as $field) {
    if ($data[$field] === '') {
        $data[$field] = null;
    }
}

$orderStatement = $pdo->prepare('SELECT id FROM orders WHERE id = :id LIMIT 1');
$orderStatement->execute(['id' => $orderId]);
if (!$orderStatement->fetch()) {
    set_flash('danger', 'La commande selectionnee est invalide.');
    redirect_to($id > 0 ? 'admin/shipment_form.php?id=' . $id : 'admin/shipment_form.php');
}

$duplicateSql = 'SELECT id FROM shipments WHERE shipment_number = :shipment_number';
$duplicateParams = ['shipment_number' => $data['shipment_number']];
if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}
$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);
if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Le numero d expedition existe deja.');
    redirect_to($id > 0 ? 'admin/shipment_form.php?id=' . $id : 'admin/shipment_form.php');
}

try {
    $pdo->beginTransaction();

    if ($id > 0) {
        $statement = $pdo->prepare(
            'UPDATE shipments
             SET order_id = :order_id,
                 shipment_number = :shipment_number,
                 transport_type = :transport_type,
                 package_count = :package_count,
                 total_weight_kg = :total_weight_kg,
                 total_volume_cbm = :total_volume_cbm,
                 departure_city = :departure_city,
                 destination_country = :destination_country,
                 destination_city = :destination_city,
                 forwarder_name = :forwarder_name,
                 departure_date = :departure_date,
                 estimated_arrival_date = :estimated_arrival_date,
                 actual_arrival_date = :actual_arrival_date,
                 status = :status,
                 notes = :notes
             WHERE id = :id'
        );
        $statement->execute($data + [
            'order_id' => $orderId,
            'id' => $id,
        ]);
        $shipmentId = $id;
    } else {
        $statement = $pdo->prepare(
            'INSERT INTO shipments (
                order_id,
                shipment_number,
                transport_type,
                package_count,
                total_weight_kg,
                total_volume_cbm,
                departure_city,
                destination_country,
                destination_city,
                forwarder_name,
                departure_date,
                estimated_arrival_date,
                actual_arrival_date,
                status,
                notes
            ) VALUES (
                :order_id,
                :shipment_number,
                :transport_type,
                :package_count,
                :total_weight_kg,
                :total_volume_cbm,
                :departure_city,
                :destination_country,
                :destination_city,
                :forwarder_name,
                :departure_date,
                :estimated_arrival_date,
                :actual_arrival_date,
                :status,
                :notes
            )'
        );
        $statement->execute($data + ['order_id' => $orderId]);
        $shipmentId = (int) $pdo->lastInsertId();
    }

    $pdo->prepare('DELETE FROM shipment_tracking WHERE shipment_id = :shipment_id')->execute(['shipment_id' => $shipmentId]);

    $trackingStatement = $pdo->prepare(
        'INSERT INTO shipment_tracking (
            shipment_id,
            tracking_status,
            tracking_details,
            event_date,
            created_by
        ) VALUES (
            :shipment_id,
            :tracking_status,
            :tracking_details,
            :event_date,
            :created_by
        )'
    );

    foreach ($trackingEvents as $event) {
        $trackingStatement->execute([
            'shipment_id' => $shipmentId,
            'tracking_status' => $event['tracking_status'],
            'tracking_details' => $event['tracking_details'],
            'event_date' => $event['event_date'],
            'created_by' => auth_user()['id'] ?? null,
        ]);
    }

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', 'Impossible d enregistrer l expedition: ' . $exception->getMessage());
    redirect_to($id > 0 ? 'admin/shipment_form.php?id=' . $id : 'admin/shipment_form.php');
}

set_flash('success', $id > 0 ? 'L expedition a ete modifiee avec succes.' : 'L expedition a ete ajoutee avec succes.');
redirect_to('admin/shipments.php');
