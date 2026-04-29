<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/documents.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/documents.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'Document invalide.');
    redirect_to('admin/documents.php');
}

$statement = $pdo->prepare('SELECT file_path FROM documents WHERE id = :id LIMIT 1');
$statement->execute(['id' => $id]);
$document = $statement->fetch();
if (!$document) {
    set_flash('danger', 'Document introuvable.');
    redirect_to('admin/documents.php');
}

$deleteStatement = $pdo->prepare('DELETE FROM documents WHERE id = :id');
$deleteStatement->execute(['id' => $id]);

if (!empty($document['file_path'])) {
    $filePath = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $document['file_path']);
    if (is_file($filePath)) {
        @unlink($filePath);
    }
}

set_flash('success', 'Le document a ete supprime avec succes.');
redirect_to('admin/documents.php');
