<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion à la base de données impossible.');
    redirect_to('admin/quotes.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/quotes.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'Devis invalide.');
    redirect_to('admin/quotes.php');
}

$usageStatement = $pdo->prepare('SELECT COUNT(*) FROM orders WHERE quote_id = :id');
$usageStatement->execute(['id' => $id]);
if ((int) $usageStatement->fetchColumn() > 0) {
    set_flash('danger', 'Suppression refusée : ce devis est déjà converti en commande.');
    redirect_to('admin/quotes.php');
}

$statement = $pdo->prepare('DELETE FROM quotes WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'Le devis a été supprimé avec succès.');
redirect_to('admin/quotes.php');
