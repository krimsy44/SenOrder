<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/clients.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/clients.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    set_flash('danger', 'Client invalide.');
    redirect_to('admin/clients.php');
}

$usageStatement = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM requests WHERE client_id = :id) AS request_count,
        (SELECT COUNT(*) FROM orders WHERE client_id = :id) AS order_count'
);
$usageStatement->execute(['id' => $id]);
$usage = $usageStatement->fetch() ?: ['request_count' => 0, 'order_count' => 0];

if ((int) $usage['request_count'] > 0 || (int) $usage['order_count'] > 0) {
    set_flash('danger', 'Suppression refusee: ce client est deja lie a des demandes ou commandes.');
    redirect_to('admin/clients.php');
}

$statement = $pdo->prepare('DELETE FROM clients WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'Le client a ete supprime avec succes.');
redirect_to('admin/clients.php');
