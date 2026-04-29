<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

$pdo = db();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    redirect_to('index.php#contact');
}

if (!$pdo instanceof PDO) {
    set_flash('danger', 'Connexion a la base de donnees impossible. Merci de reessayer plus tard.');
    redirect_to('index.php#contact');
}

ensure_contact_messages_table($pdo);

$data = [
    'visitor_name' => trim((string) ($_POST['name'] ?? '')),
    'visitor_phone' => trim((string) ($_POST['phone'] ?? '')),
    'visitor_email' => strtolower(trim((string) ($_POST['email'] ?? ''))),
    'preferred_channel' => trim((string) ($_POST['channel'] ?? 'email')),
    'subject' => trim((string) ($_POST['subject'] ?? '')),
    'message' => trim((string) ($_POST['message'] ?? '')),
    'ip_address' => substr((string) ($_SERVER['REMOTE_ADDR'] ?? ''), 0, 45),
    'user_agent' => substr((string) ($_SERVER['HTTP_USER_AGENT'] ?? ''), 0, 255),
];

if (
    $data['visitor_name'] === '' ||
    $data['visitor_email'] === '' ||
    $data['subject'] === '' ||
    $data['message'] === '' ||
    !filter_var($data['visitor_email'], FILTER_VALIDATE_EMAIL)
) {
    set_flash('danger', 'Merci de renseigner un nom, un email valide, un objet et un message.');
    redirect_to('index.php#contact');
}

if (!in_array($data['preferred_channel'], ['email', 'whatsapp'], true)) {
    $data['preferred_channel'] = 'email';
}

if ($data['visitor_phone'] === '') {
    $data['visitor_phone'] = null;
}

if ($data['ip_address'] === '') {
    $data['ip_address'] = null;
}

if ($data['user_agent'] === '') {
    $data['user_agent'] = null;
}

$statement = $pdo->prepare(
    'INSERT INTO contact_messages (
        visitor_name,
        visitor_phone,
        visitor_email,
        preferred_channel,
        subject,
        message,
        ip_address,
        user_agent
    ) VALUES (
        :visitor_name,
        :visitor_phone,
        :visitor_email,
        :preferred_channel,
        :subject,
        :message,
        :ip_address,
        :user_agent
    )'
);
$statement->execute($data);

set_flash('success', 'Votre message a bien ete envoye a l administration.');
redirect_to('index.php#contact');
