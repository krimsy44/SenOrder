<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$pdo = db();

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible.');
    redirect_to('admin/payments.php');
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('admin/payments.php');
}

$id = isset($_POST['id']) ? (int) $_POST['id'] : 0;
if ($id <= 0) {
    set_flash('danger', 'Paiement invalide.');
    redirect_to('admin/payments.php');
}

$paymentStatement = $pdo->prepare('SELECT order_id FROM payments WHERE id = :id LIMIT 1');
$paymentStatement->execute(['id' => $id]);
$orderId = $paymentStatement->fetchColumn();
if ($orderId === false) {
    set_flash('danger', 'Paiement introuvable.');
    redirect_to('admin/payments.php');
}

try {
    $pdo->beginTransaction();

    $deleteStatement = $pdo->prepare('DELETE FROM payments WHERE id = :id');
    $deleteStatement->execute(['id' => $id]);

    $paidTotalStatement = $pdo->prepare("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE order_id = :order_id AND status = 'confirmed'");
    $paidTotalStatement->execute(['order_id' => $orderId]);
    $paidTotal = (float) $paidTotalStatement->fetchColumn();

    $updateOrder = $pdo->prepare('UPDATE orders SET paid_total = :paid_total WHERE id = :id');
    $updateOrder->execute([
        'paid_total' => $paidTotal,
        'id' => $orderId,
    ]);

    $pdo->commit();
} catch (Throwable $exception) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }

    set_flash('danger', 'Impossible de supprimer le paiement: ' . $exception->getMessage());
    redirect_to('admin/payments.php');
}

set_flash('success', 'Le paiement a ete supprime avec succes.');
redirect_to('admin/payments.php');
