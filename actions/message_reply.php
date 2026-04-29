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

ensure_contact_messages_table($pdo);

$id = (int) ($_POST['id'] ?? 0);
$reply = trim((string) ($_POST['reply_text'] ?? ''));

if ($id <= 0 || $reply === '') {
    set_flash('danger', 'Merci de saisir une réponse valide.');
    redirect_to('admin/messages.php');
}

$statement = $pdo->prepare('SELECT * FROM contact_messages WHERE id = :id LIMIT 1');
$statement->execute(['id' => $id]);
$message = $statement->fetch();

if (!$message) {
    set_flash('danger', 'Message introuvable.');
    redirect_to('admin/messages.php');
}

$update = $pdo->prepare(
    'UPDATE contact_messages
     SET reply_text = :reply_text,
         replied_by = :replied_by,
         replied_at = NOW(),
         is_read = 1
     WHERE id = :id'
);
$update->execute([
    'reply_text' => $reply,
    'replied_by' => auth_user()['id'] ?? null,
    'id' => $id,
]);

$subject = 'Re: ' . (string) $message['subject'];
$body = $reply . "\n\n---\nMessage initial de " . (string) $message['visitor_name'] . ":\n" . (string) $message['message'];
$headers = [
    'From: ' . ADMIN_CONTACT_EMAIL,
    'Reply-To: ' . ADMIN_CONTACT_EMAIL,
    'Content-Type: text/plain; charset=UTF-8',
];
$emailSent = @mail((string) $message['visitor_email'], $subject, $body, implode("\r\n", $headers));

if ($emailSent) {
    set_flash('success', 'La réponse a été enregistrée et envoyée au visiteur.');
} else {
    set_flash('warning', 'La réponse a été enregistrée. Configure l’envoi email du serveur pour l’envoyer automatiquement.');
}

redirect_to('admin/messages.php');
