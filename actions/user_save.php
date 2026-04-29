<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion à la base de données impossible.');
    redirect_to('admin/users.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/users.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$data = [
    'role_id' => (int) ($_POST['role_id'] ?? 0),
    'first_name' => trim((string) ($_POST['first_name'] ?? '')),
    'last_name' => trim((string) ($_POST['last_name'] ?? '')),
    'email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
    'phone' => trim((string) ($_POST['phone'] ?? '')),
    'status' => trim((string) ($_POST['status'] ?? 'active')),
];
$password = (string) ($_POST['password'] ?? '');
$passwordConfirm = (string) ($_POST['password_confirm'] ?? '');

if ($data['role_id'] <= 0 || $data['first_name'] === '' || $data['last_name'] === '' || $data['email'] === '') {
    set_flash('danger', 'Merci de remplir les champs obligatoires.');
    redirect_to($id > 0 ? 'admin/user_form.php?id=' . $id : 'admin/user_form.php');
}

if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
    set_flash('danger', 'Adresse email invalide.');
    redirect_to($id > 0 ? 'admin/user_form.php?id=' . $id : 'admin/user_form.php');
}

if (!in_array($data['status'], ['active', 'inactive', 'suspended'], true)) {
    $data['status'] = 'active';
}

$roleStatement = $pdo->prepare("SELECT id, code FROM roles WHERE id = :id AND code IN ('admin', 'staff', 'staff_clients', 'staff_suppliers', 'staff_quotes', 'staff_orders', 'staff_payments', 'staff_logistics', 'staff_documents') LIMIT 1");
$roleStatement->execute(['id' => $data['role_id']]);
$role = $roleStatement->fetch();

if (!$role) {
    set_flash('danger', 'Le rôle sélectionné est invalide.');
    redirect_to($id > 0 ? 'admin/user_form.php?id=' . $id : 'admin/user_form.php');
}

if ($id === 0 && strlen($password) < 6) {
    set_flash('danger', 'Le mot de passe doit contenir au moins 6 caractères.');
    redirect_to('admin/user_form.php');
}

if ($password !== '' || $passwordConfirm !== '') {
    if (strlen($password) < 6) {
        set_flash('danger', 'Le mot de passe doit contenir au moins 6 caractères.');
        redirect_to($id > 0 ? 'admin/user_form.php?id=' . $id : 'admin/user_form.php');
    }

    if ($password !== $passwordConfirm) {
        set_flash('danger', 'La confirmation du mot de passe ne correspond pas.');
        redirect_to($id > 0 ? 'admin/user_form.php?id=' . $id : 'admin/user_form.php');
    }
}

$duplicateSql = 'SELECT id FROM users WHERE email = :email';
$params = ['email' => $data['email']];
if ($id > 0) {
    $duplicateSql .= ' AND id != :id';
    $params['id'] = $id;
}

$duplicateStatement = $pdo->prepare($duplicateSql);
$duplicateStatement->execute($params);
if ($duplicateStatement->fetch()) {
    set_flash('danger', 'Un utilisateur existe déjà avec cette adresse email.');
    redirect_to($id > 0 ? 'admin/user_form.php?id=' . $id : 'admin/user_form.php');
}

$currentUserId = (int) (auth_user()['id'] ?? 0);
if ($id > 0 && $currentUserId === $id) {
    if ($data['status'] !== 'active') {
        set_flash('danger', 'Tu ne peux pas désactiver ton propre compte depuis ce formulaire.');
        redirect_to('admin/user_form.php?id=' . $id);
    }

    if (($role['code'] ?? '') !== 'admin') {
        set_flash('danger', 'Tu ne peux pas retirer ton propre rôle administrateur ici.');
        redirect_to('admin/user_form.php?id=' . $id);
    }
}

if ($id > 0) {
    $sql = 'UPDATE users
            SET role_id = :role_id,
                first_name = :first_name,
                last_name = :last_name,
                email = :email,
                phone = :phone,
                status = :status';

    $payload = $data;

    if ($password !== '') {
        $sql .= ', password_hash = :password_hash';
        $payload['password_hash'] = password_hash($password, PASSWORD_DEFAULT);
    }

    $sql .= ' WHERE id = :id';
    $payload['id'] = $id;

    $statement = $pdo->prepare($sql);
    $statement->execute($payload);

    set_flash('success', 'L’utilisateur a été modifié avec succès.');
    redirect_to('admin/users.php');
}

$statement = $pdo->prepare(
    'INSERT INTO users (role_id, first_name, last_name, email, phone, password_hash, status)
     VALUES (:role_id, :first_name, :last_name, :email, :phone, :password_hash, :status)'
);

$statement->execute($data + [
    'password_hash' => password_hash($password, PASSWORD_DEFAULT),
]);

set_flash('success', 'Le nouvel utilisateur a été ajouté avec succès.');
redirect_to('admin/users.php');
