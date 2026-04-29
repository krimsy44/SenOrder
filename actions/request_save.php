<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/requests.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/requests.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$data = [
    'request_number' => strtoupper(trim((string) ($_POST['request_number'] ?? ''))),
    'client_id' => (int) ($_POST['client_id'] ?? 0),
    'product_name' => trim((string) ($_POST['product_name'] ?? '')),
    'product_description' => trim((string) ($_POST['product_description'] ?? '')),
    'quantity' => (int) ($_POST['quantity'] ?? 0),
    'specifications' => trim((string) ($_POST['specifications'] ?? '')),
    'estimated_budget' => $_POST['estimated_budget'] !== '' ? (float) $_POST['estimated_budget'] : null,
    'desired_deadline' => trim((string) ($_POST['desired_deadline'] ?? '')),
    'destination_country' => trim((string) ($_POST['destination_country'] ?? '')),
    'destination_city' => trim((string) ($_POST['destination_city'] ?? '')),
    'status' => trim((string) ($_POST['status'] ?? 'received')),
    'source_channel' => trim((string) ($_POST['source_channel'] ?? 'web')),
];

if (
    $data['request_number'] === '' ||
    $data['client_id'] <= 0 ||
    $data['product_name'] === '' ||
    $data['product_description'] === '' ||
    $data['quantity'] <= 0 ||
    $data['destination_country'] === ''
) {
    set_flash('danger', 'Veuillez remplir tous les champs obligatoires.');
    redirect_to($id > 0 ? 'admin/request_form.php?id=' . $id : 'admin/request_form.php');
}

if (!in_array($data['status'], ['received', 'quoted', 'validated', 'cancelled'], true)) {
    $data['status'] = 'received';
}

if (!in_array($data['source_channel'], ['web', 'admin', 'whatsapp', 'wechat', 'other'], true)) {
    $data['source_channel'] = 'web';
}

if ($data['desired_deadline'] === '') {
    $data['desired_deadline'] = null;
}

$clientStatement = $pdo->prepare('SELECT id FROM clients WHERE id = :id LIMIT 1');
$clientStatement->execute(['id' => $data['client_id']]);
if (!$clientStatement->fetch()) {
    set_flash('danger', 'Le client selectionne est invalide.');
    redirect_to($id > 0 ? 'admin/request_form.php?id=' . $id : 'admin/request_form.php');
}

$duplicateSql = 'SELECT id FROM requests WHERE request_number = :request_number';
$duplicateParams = ['request_number' => $data['request_number']];

if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}

$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);
if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Le numero de demande existe deja.');
    redirect_to($id > 0 ? 'admin/request_form.php?id=' . $id : 'admin/request_form.php');
}

if ($id > 0) {
    $statement = $pdo->prepare(
        'UPDATE requests
         SET request_number = :request_number,
             client_id = :client_id,
             product_name = :product_name,
             product_description = :product_description,
             quantity = :quantity,
             specifications = :specifications,
             estimated_budget = :estimated_budget,
             desired_deadline = :desired_deadline,
             destination_country = :destination_country,
             destination_city = :destination_city,
             status = :status,
             source_channel = :source_channel
         WHERE id = :id'
    );
    $statement->execute($data + ['id' => $id]);

    set_flash('success', 'La demande a ete modifiee avec succes.');
    redirect_to('admin/requests.php');
}

$statement = $pdo->prepare(
    'INSERT INTO requests (
        request_number,
        client_id,
        created_by,
        product_name,
        product_description,
        quantity,
        specifications,
        estimated_budget,
        desired_deadline,
        destination_country,
        destination_city,
        status,
        source_channel
    ) VALUES (
        :request_number,
        :client_id,
        :created_by,
        :product_name,
        :product_description,
        :quantity,
        :specifications,
        :estimated_budget,
        :desired_deadline,
        :destination_country,
        :destination_city,
        :status,
        :source_channel
    )'
);
$statement->execute($data + [
    'created_by' => auth_user()['id'] ?? null,
]);

set_flash('success', 'La demande a ete ajoutee avec succes.');
redirect_to('admin/requests.php');
