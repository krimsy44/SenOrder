<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion à la base de données impossible.');
    redirect_to('admin/messages.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/messages.php');
}

$id = (int) ($_POST['id'] ?? 0);

if ($id <= 0) {
    set_flash('danger', 'Message invalide.');
    redirect_to('admin/messages.php');
}

ensure_contact_messages_table($pdo);

$statement = $pdo->prepare('UPDATE contact_messages SET is_read = 1 WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'Le message a été marqué comme lu.');
redirect_to('admin/messages.php');
