<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/documents.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/documents.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
$allowedTypes = [
    'quote',
    'supplier_invoice',
    'customer_invoice',
    'payment_receipt',
    'quality_photo',
    'quality_video',
    'shipping_note',
    'customs_document',
    'other',
];

$data = [
    'order_id' => $_POST['order_id'] !== '' ? (int) $_POST['order_id'] : null,
    'request_id' => $_POST['request_id'] !== '' ? (int) $_POST['request_id'] : null,
    'shipment_id' => $_POST['shipment_id'] !== '' ? (int) $_POST['shipment_id'] : null,
    'client_id' => $_POST['client_id'] !== '' ? (int) $_POST['client_id'] : null,
    'supplier_id' => $_POST['supplier_id'] !== '' ? (int) $_POST['supplier_id'] : null,
    'document_type' => trim((string) ($_POST['document_type'] ?? 'other')),
    'title' => trim((string) ($_POST['title'] ?? '')),
    'description' => trim((string) ($_POST['description'] ?? '')),
];

if ($data['title'] === '') {
    set_flash('danger', 'Le titre du document est obligatoire.');
    redirect_to($id > 0 ? 'admin/document_form.php?id=' . $id : 'admin/document_form.php');
}

if (!in_array($data['document_type'], $allowedTypes, true)) {
    $data['document_type'] = 'other';
}

$fileInfo = $_FILES['document_file'] ?? null;
$hasNewUpload = $fileInfo !== null && ($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE;

$currentDocument = null;
if ($id > 0) {
    $statement = $pdo->prepare('SELECT * FROM documents WHERE id = :id LIMIT 1');
    $statement->execute(['id' => $id]);
    $currentDocument = $statement->fetch();
    if (!$currentDocument) {
        set_flash('danger', 'Document introuvable.');
        redirect_to('admin/documents.php');
    }
}

if (!$hasNewUpload && $currentDocument === null) {
    set_flash('danger', 'Veuillez choisir un fichier a televerser.');
    redirect_to('admin/document_form.php');
}

$newFilePath = null;
$newFileName = null;
$newMimeType = null;
$newFileSize = null;

if ($hasNewUpload) {
    if (($fileInfo['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK) {
        set_flash('danger', 'Le televersement du fichier a echoue.');
        redirect_to($id > 0 ? 'admin/document_form.php?id=' . $id : 'admin/document_form.php');
    }

    $extension = strtolower(pathinfo((string) $fileInfo['name'], PATHINFO_EXTENSION));
    $safeName = slugify_filename(pathinfo((string) $fileInfo['name'], PATHINFO_FILENAME));
    $finalName = date('YmdHis') . '-' . $safeName . ($extension !== '' ? '.' . $extension : '');

    $documentsDir = UPLOAD_DIR . '/documents';
    if (!is_dir($documentsDir) && !@mkdir($documentsDir, 0777, true) && !is_dir($documentsDir)) {
        set_flash('danger', 'Impossible de creer le dossier de televersement.');
        redirect_to($id > 0 ? 'admin/document_form.php?id=' . $id : 'admin/document_form.php');
    }

    $destination = $documentsDir . '/' . $finalName;
    if (!move_uploaded_file((string) $fileInfo['tmp_name'], $destination)) {
        set_flash('danger', 'Impossible d enregistrer le fichier televerse.');
        redirect_to($id > 0 ? 'admin/document_form.php?id=' . $id : 'admin/document_form.php');
    }

    $newFilePath = 'uploads/documents/' . $finalName;
    $newFileName = $finalName;
    $newMimeType = mime_content_type($destination) ?: (($fileInfo['type'] ?? '') !== '' ? (string) $fileInfo['type'] : null);
    $newFileSize = filesize($destination) ?: null;
}

foreach (['order_id' => 'orders', 'request_id' => 'requests', 'shipment_id' => 'shipments', 'client_id' => 'clients', 'supplier_id' => 'suppliers'] as $field => $table) {
    if ($data[$field] !== null) {
        $statement = $pdo->prepare("SELECT id FROM {$table} WHERE id = :id LIMIT 1");
        $statement->execute(['id' => $data[$field]]);
        if (!$statement->fetch()) {
            if ($hasNewUpload && $newFilePath !== null) {
                @unlink(UPLOAD_DIR . '/' . str_replace('uploads/', '', $newFilePath));
            }
            set_flash('danger', 'Une des liaisons du document est invalide.');
            redirect_to($id > 0 ? 'admin/document_form.php?id=' . $id : 'admin/document_form.php');
        }
    }
}

try {
    if ($id > 0) {
        $statement = $pdo->prepare(
            'UPDATE documents
             SET order_id = :order_id,
                 request_id = :request_id,
                 shipment_id = :shipment_id,
                 client_id = :client_id,
                 supplier_id = :supplier_id,
                 uploaded_by = :uploaded_by,
                 document_type = :document_type,
                 title = :title,
                 file_name = :file_name,
                 file_path = :file_path,
                 mime_type = :mime_type,
                 file_size = :file_size,
                 description = :description
             WHERE id = :id'
        );
        $statement->execute([
            'order_id' => $data['order_id'],
            'request_id' => $data['request_id'],
            'shipment_id' => $data['shipment_id'],
            'client_id' => $data['client_id'],
            'supplier_id' => $data['supplier_id'],
            'uploaded_by' => auth_user()['id'] ?? null,
            'document_type' => $data['document_type'],
            'title' => $data['title'],
            'file_name' => $hasNewUpload ? $newFileName : $currentDocument['file_name'],
            'file_path' => $hasNewUpload ? $newFilePath : $currentDocument['file_path'],
            'mime_type' => $hasNewUpload ? $newMimeType : $currentDocument['mime_type'],
            'file_size' => $hasNewUpload ? $newFileSize : $currentDocument['file_size'],
            'description' => $data['description'],
            'id' => $id,
        ]);

        if ($hasNewUpload && !empty($currentDocument['file_path'])) {
            $oldPath = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $currentDocument['file_path']);
            if (is_file($oldPath)) {
                @unlink($oldPath);
            }
        }

        set_flash('success', 'Le document a ete modifie avec succes.');
        redirect_to('admin/documents.php');
    }

    $statement = $pdo->prepare(
        'INSERT INTO documents (
            order_id,
            request_id,
            shipment_id,
            client_id,
            supplier_id,
            uploaded_by,
            document_type,
            title,
            file_name,
            file_path,
            mime_type,
            file_size,
            description
        ) VALUES (
            :order_id,
            :request_id,
            :shipment_id,
            :client_id,
            :supplier_id,
            :uploaded_by,
            :document_type,
            :title,
            :file_name,
            :file_path,
            :mime_type,
            :file_size,
            :description
        )'
    );
    $statement->execute([
        'order_id' => $data['order_id'],
        'request_id' => $data['request_id'],
        'shipment_id' => $data['shipment_id'],
        'client_id' => $data['client_id'],
        'supplier_id' => $data['supplier_id'],
        'uploaded_by' => auth_user()['id'] ?? null,
        'document_type' => $data['document_type'],
        'title' => $data['title'],
        'file_name' => $newFileName,
        'file_path' => $newFilePath,
        'mime_type' => $newMimeType,
        'file_size' => $newFileSize,
        'description' => $data['description'],
    ]);
} catch (Throwable $exception) {
    if ($hasNewUpload && $newFilePath !== null) {
        $savedPath = __DIR__ . '/../' . str_replace('/', DIRECTORY_SEPARATOR, $newFilePath);
        if (is_file($savedPath)) {
            @unlink($savedPath);
        }
    }

    set_flash('danger', 'Impossible d enregistrer le document: ' . $exception->getMessage());
    redirect_to($id > 0 ? 'admin/document_form.php?id=' . $id : 'admin/document_form.php');
}

set_flash('success', 'Le document a ete ajoute avec succes.');
redirect_to('admin/documents.php');
