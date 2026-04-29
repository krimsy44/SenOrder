<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/suppliers.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/suppliers.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$data = [
    'supplier_code' => strtoupper(trim((string) ($_POST['supplier_code'] ?? ''))),
    'supplier_type_id' => (int) ($_POST['supplier_type_id'] ?? 0),
    'name' => trim((string) ($_POST['name'] ?? '')),
    'contact_name' => trim((string) ($_POST['contact_name'] ?? '')),
    'phone' => trim((string) ($_POST['phone'] ?? '')),
    'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
    'wechat_number' => trim((string) ($_POST['wechat_number'] ?? '')),
    'platform_link' => trim((string) ($_POST['platform_link'] ?? '')),
    'city' => trim((string) ($_POST['city'] ?? '')),
    'province' => trim((string) ($_POST['province'] ?? '')),
    'country' => trim((string) ($_POST['country'] ?? '')),
    'product_categories' => trim((string) ($_POST['product_categories'] ?? '')),
    'trust_level' => trim((string) ($_POST['trust_level'] ?? 'medium')),
    'usual_lead_time_days' => $_POST['usual_lead_time_days'] !== '' ? (int) $_POST['usual_lead_time_days'] : null,
    'payment_terms' => trim((string) ($_POST['payment_terms'] ?? '')),
    'internal_notes' => trim((string) ($_POST['internal_notes'] ?? '')),
    'last_negotiation_date' => trim((string) ($_POST['last_negotiation_date'] ?? '')),
];

if ($data['supplier_code'] === '' || $data['supplier_type_id'] <= 0 || $data['name'] === '' || $data['country'] === '') {
    set_flash('danger', 'Veuillez remplir tous les champs obligatoires.');
    redirect_to($id > 0 ? 'admin/supplier_form.php?id=' . $id : 'admin/supplier_form.php');
}

if ($data['email'] !== '' && !filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    set_flash('danger', 'Adresse email invalide.');
    redirect_to($id > 0 ? 'admin/supplier_form.php?id=' . $id : 'admin/supplier_form.php');
}

if ($data['platform_link'] !== '' && !filter_var($data['platform_link'], FILTER_VALIDATE_URL)) {
    set_flash('danger', 'Lien plateforme invalide.');
    redirect_to($id > 0 ? 'admin/supplier_form.php?id=' . $id : 'admin/supplier_form.php');
}

if (!in_array($data['trust_level'], ['low', 'medium', 'high'], true)) {
    $data['trust_level'] = 'medium';
}

if ($data['last_negotiation_date'] === '') {
    $data['last_negotiation_date'] = null;
}

$typeStatement = $pdo->prepare('SELECT id FROM supplier_types WHERE id = :id LIMIT 1');
$typeStatement->execute(['id' => $data['supplier_type_id']]);

if (!$typeStatement->fetch()) {
    set_flash('danger', 'Le type de fournisseur selectionne est invalide.');
    redirect_to($id > 0 ? 'admin/supplier_form.php?id=' . $id : 'admin/supplier_form.php');
}

$duplicateSql = 'SELECT id FROM suppliers WHERE supplier_code = :supplier_code';
$duplicateParams = ['supplier_code' => $data['supplier_code']];

if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $duplicateParams['id'] = $id;
}

$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($duplicateParams);

if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Le code fournisseur existe deja.');
    redirect_to($id > 0 ? 'admin/supplier_form.php?id=' . $id : 'admin/supplier_form.php');
}

if ($id > 0) {
    $statement = $pdo->prepare(
        'UPDATE suppliers
         SET supplier_code = :supplier_code,
             supplier_type_id = :supplier_type_id,
             name = :name,
             contact_name = :contact_name,
             phone = :phone,
             email = :email,
             wechat_number = :wechat_number,
             platform_link = :platform_link,
             city = :city,
             province = :province,
             country = :country,
             product_categories = :product_categories,
             trust_level = :trust_level,
             usual_lead_time_days = :usual_lead_time_days,
             payment_terms = :payment_terms,
             internal_notes = :internal_notes,
             last_negotiation_date = :last_negotiation_date
         WHERE id = :id'
    );
    $statement->execute($data + ['id' => $id]);

    set_flash('success', 'Le fournisseur a ete modifie avec succes.');
    redirect_to('admin/suppliers.php');
}

$statement = $pdo->prepare(
    'INSERT INTO suppliers (
        supplier_code,
        supplier_type_id,
        name,
        contact_name,
        phone,
        email,
        wechat_number,
        platform_link,
        city,
        province,
        country,
        product_categories,
        trust_level,
        usual_lead_time_days,
        payment_terms,
        internal_notes,
        last_negotiation_date,
        created_by
    ) VALUES (
        :supplier_code,
        :supplier_type_id,
        :name,
        :contact_name,
        :phone,
        :email,
        :wechat_number,
        :platform_link,
        :city,
        :province,
        :country,
        :product_categories,
        :trust_level,
        :usual_lead_time_days,
        :payment_terms,
        :internal_notes,
        :last_negotiation_date,
        :created_by
    )'
);

$statement->execute($data + [
    'created_by' => auth_user()['id'] ?? null,
]);

set_flash('success', 'Le fournisseur a ete ajoute avec succes.');
redirect_to('admin/suppliers.php');
