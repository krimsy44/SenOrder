<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/requests.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/requests.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    set_flash('danger', 'Demande invalide.');
    redirect_to('admin/requests.php');
}

$usageStatement = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM quotes WHERE request_id = :id) AS quote_count,
        (SELECT COUNT(*) FROM orders WHERE request_id = :id) AS order_count,
        (SELECT COUNT(*) FROM documents WHERE request_id = :id) AS document_count'
);
$usageStatement->execute(['id' => $id]);
$usage = $usageStatement->fetch() ?: ['quote_count' => 0, 'order_count' => 0, 'document_count' => 0];

if ((int) $usage['quote_count'] > 0 || (int) $usage['order_count'] > 0 || (int) $usage['document_count'] > 0) {
    set_flash('danger', 'Suppression refusee: cette demande est deja liee a des devis, commandes ou documents.');
    redirect_to('admin/requests.php');
}

$statement = $pdo->prepare('DELETE FROM requests WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'La demande a ete supprimee avec succes.');
redirect_to('admin/requests.php');
