<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion à la base de données impossible.');
    redirect_to('admin/quotes.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/quotes.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$data = [
    'quote_number' => strtoupper(trim((string) ($_POST['quote_number'] ?? ''))),
    'request_id' => (int) ($_POST['request_id'] ?? 0),
    'unit_price' => (float) ($_POST['unit_price'] ?? 0),
    'service_fee' => (float) ($_POST['service_fee'] ?? 0),
    'logistics_fee' => (float) ($_POST['logistics_fee'] ?? 0),
    'total_amount' => (float) ($_POST['total_amount'] ?? 0),
    'currency_code' => strtoupper(trim((string) ($_POST['currency_code'] ?? 'USD'))),
    'validity_date' => trim((string) ($_POST['validity_date'] ?? '')),
    'status' => trim((string) ($_POST['status'] ?? 'draft')),
    'notes' => trim((string) ($_POST['notes'] ?? '')),
];

if ($data['quote_number'] === '' || $data['request_id'] <= 0) {
    set_flash('danger', 'Veuillez remplir tous les champs obligatoires du devis.');
    redirect_to($id > 0 ? 'admin/quote_form.php?id=' . $id : 'admin/quote_form.php');
}

if (!in_array($data['status'], ['draft', 'sent', 'accepted', 'rejected', 'expired'], true)) {
    $data['status'] = 'draft';
}

if (!in_array($data['currency_code'], ['USD', 'EUR', 'CNY', 'XOF'], true)) {
    $data['currency_code'] = 'USD';
}

if ($data['validity_date'] === '') {
    $data['validity_date'] = null;
}

$requestStatement = $pdo->prepare('SELECT id FROM requests WHERE id = :id LIMIT 1');
$requestStatement->execute(['id' => $data['request_id']]);
if (!$requestStatement->fetch()) {
    set_flash('danger', 'La demande sélectionnée est invalide.');
    redirect_to($id > 0 ? 'admin/quote_form.php?id=' . $id : 'admin/quote_form.php');
}

$duplicateSql = 'SELECT id FROM quotes WHERE quote_number = :quote_number';
$duplicateParams = ['quote_number' => $data['quote_number']];
if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}
$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);
if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Le numéro de devis existe déjà.');
    redirect_to($id > 0 ? 'admin/quote_form.php?id=' . $id : 'admin/quote_form.php');
}

if ($id > 0) {
    $statement = $pdo->prepare(
        'UPDATE quotes
         SET quote_number = :quote_number,
             request_id = :request_id,
             unit_price = :unit_price,
             service_fee = :service_fee,
             logistics_fee = :logistics_fee,
             total_amount = :total_amount,
             currency_code = :currency_code,
             validity_date = :validity_date,
             status = :status,
             notes = :notes
         WHERE id = :id'
    );
    $statement->execute($data + ['id' => $id]);

    set_flash('success', 'Le devis a été modifié avec succès.');
    redirect_to('admin/quotes.php');
}

$statement = $pdo->prepare(
    'INSERT INTO quotes (
        quote_number,
        request_id,
        prepared_by,
        unit_price,
        service_fee,
        logistics_fee,
        total_amount,
        currency_code,
        validity_date,
        status,
        notes
    ) VALUES (
        :quote_number,
        :request_id,
        :prepared_by,
        :unit_price,
        :service_fee,
        :logistics_fee,
        :total_amount,
        :currency_code,
        :validity_date,
        :status,
        :notes
    )'
);
$statement->execute($data + [
    'prepared_by' => auth_user()['id'] ?? null,
]);

set_flash('success', 'Le devis a été ajouté avec succès.');
redirect_to('admin/quotes.php');
