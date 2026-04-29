<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/orders.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/orders.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'Commande invalide.');
    redirect_to('admin/orders.php');
}

$usageStatement = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM payments WHERE order_id = :id) AS payment_count,
        (SELECT COUNT(*) FROM shipments WHERE order_id = :id) AS shipment_count,
        (SELECT COUNT(*) FROM documents WHERE order_id = :id) AS document_count'
);
$usageStatement->execute(['id' => $id]);
$usage = $usageStatement->fetch() ?: ['payment_count' => 0, 'shipment_count' => 0, 'document_count' => 0];

if ((int) $usage['payment_count'] > 0 || (int) $usage['shipment_count'] > 0 || (int) $usage['document_count'] > 0) {
    set_flash('danger', 'Suppression refusee: cette commande est deja liee a des paiements, expeditions ou documents.');
    redirect_to('admin/orders.php');
}

$statement = $pdo->prepare('DELETE FROM orders WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'La commande a ete supprimee avec succes.');
redirect_to('admin/orders.php');
