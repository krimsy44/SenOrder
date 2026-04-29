<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/shipments.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/shipments.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'Expedition invalide.');
    redirect_to('admin/shipments.php');
}

$usageStatement = $pdo->prepare('SELECT COUNT(*) FROM documents WHERE shipment_id = :id');
$usageStatement->execute(['id' => $id]);
if ((int) $usageStatement->fetchColumn() > 0) {
    set_flash('danger', 'Suppression refusee: cette expedition est deja liee a des documents.');
    redirect_to('admin/shipments.php');
}

$statement = $pdo->prepare('DELETE FROM shipments WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'L expedition a ete supprimee avec succes.');
redirect_to('admin/shipments.php');
