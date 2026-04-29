<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/clients.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/clients.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$data = [
    'client_code' => strtoupper(trim((string) ($_POST['client_code'] ?? ''))),
    'company_name' => trim((string) ($_POST['company_name'] ?? '')),
    'first_name' => trim((string) ($_POST['first_name'] ?? '')),
    'last_name' => trim((string) ($_POST['last_name'] ?? '')),
    'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
    'phone' => trim((string) ($_POST['phone'] ?? '')),
    'country' => trim((string) ($_POST['country'] ?? '')),
    'city' => trim((string) ($_POST['city'] ?? '')),
    'address' => trim((string) ($_POST['address'] ?? '')),
    'preferred_language' => trim((string) ($_POST['preferred_language'] ?? 'fr')),
    'notes' => trim((string) ($_POST['notes'] ?? '')),
];

$requiredFields = ['client_code', 'first_name', 'last_name', 'email', 'phone', 'country'];
foreach ($requiredFields as $field) {
    if ($data[$field] === '') {
        set_flash('danger', 'Veuillez remplir tous les champs obligatoires.');
        redirect_to($id > 0 ? 'admin/client_form.php?id=' . $id : 'admin/client_form.php');
    }
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    set_flash('danger', 'Adresse email invalide.');
    redirect_to($id > 0 ? 'admin/client_form.php?id=' . $id : 'admin/client_form.php');
}

if (!in_array($data['preferred_language'], ['fr', 'en'], true)) {
    $data['preferred_language'] = 'fr';
}

$duplicateSql = 'SELECT id FROM clients WHERE (client_code = :client_code OR email = :email)';
$duplicateParams = [
    'client_code' => $data['client_code'],
    'email' => $data['email'],
];

if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}

$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);

if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Le code client ou l email existe deja.');
    redirect_to($id > 0 ? 'admin/client_form.php?id=' . $id : 'admin/client_form.php');
}

if ($id > 0) {
    $sql = 'UPDATE clients
            SET client_code = :client_code,
                company_name = :company_name,
                first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone,
                country = :country,
                city = :city,
                address = :address,
                preferred_language = :preferred_language,
                notes = :notes
            WHERE id = :id';

    $statement = $pdo->prepare($sql);
    $statement->execute($data + ['id' => $id]);

    set_flash('success', 'Le client a ete modifie avec succes.');
    redirect_to('admin/clients.php');
}

$statement = $pdo->prepare(
    'INSERT INTO clients (
        client_code,
        company_name,
        first_name,
        last_name,
        email,
        phone,
        country,
        city,
        address,
        preferred_language,
        notes,
        created_by
    ) VALUES (
        :client_code,
        :company_name,
        :first_name,
        :last_name,
        :email,
        :phone,
        :country,
        :city,
        :address,
        :preferred_language,
        :notes,
        :created_by
    )'
);

$statement->execute($data + [
    'created_by' => auth_user()['id'] ?? null,
]);

set_flash('success', 'Le client a ete ajoute avec succes.');
redirect_to('admin/clients.php');
