<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/suppliers.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/suppliers.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;

if ($id <= 0) {
    set_flash('danger', 'Fournisseur invalide.');
    redirect_to('admin/suppliers.php');
}

$usageStatement = $pdo->prepare(
    'SELECT
        (SELECT COUNT(*) FROM order_supplier_quotes WHERE supplier_id = :id) AS quote_count,
        (SELECT COUNT(*) FROM documents WHERE supplier_id = :id) AS document_count'
);
$usageStatement->execute(['id' => $id]);
$usage = $usageStatement->fetch() ?: ['quote_count' => 0, 'document_count' => 0];

if ((int) $usage['quote_count'] > 0 || (int) $usage['document_count'] > 0) {
    set_flash('danger', 'Suppression refusee: ce fournisseur est deja lie a des devis fournisseurs ou documents.');
    redirect_to('admin/suppliers.php');
}

$statement = $pdo->prepare('DELETE FROM suppliers WHERE id = :id');
$statement->execute(['id' => $id]);

set_flash('success', 'Le fournisseur a ete supprime avec succes.');
redirect_to('admin/suppliers.php');
