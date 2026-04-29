<?php

declare(strict_types=1);

function base_url(string $path = ''): string
{
    $path = ltrim($path, '/');

    return rtrim(APP_URL, '/') . ($path !== '' ? '/' . $path : '');
}

function redirect_to(string $path): void
{
    header('Location: ' . base_url($path));
    exit;
}

function e(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function format_currency(float $amount, string $currency = 'USD'): string
{
    return number_format($amount, 2, ',', ' ') . ' ' . $currency;
}

function current_path(): string
{
    $uri = $_SERVER['REQUEST_URI'] ?? '';
    $path = parse_url($uri, PHP_URL_PATH) ?: '';

    return trim(str_replace('/SenOrder/', '', $path), '/');
}

function is_active_nav(string $path): bool
{
    return current_path() === trim($path, '/');
}

function set_flash(string $type, string $message): void
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }

    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);

    return $flash;
}

function upload_url(string $path): string
{
    return rtrim(APP_URL, '/') . '/' . ltrim(str_replace('\\', '/', $path), '/');
}

function slugify_filename(string $name): string
{
    $name = strtolower(trim($name));
    $name = preg_replace('/[^a-z0-9]+/', '-', $name) ?? '';
    $name = trim($name, '-');

    return $name !== '' ? $name : 'file';
}

function ensure_contact_messages_table(PDO $pdo): void
{
    $pdo->exec(
        "CREATE TABLE IF NOT EXISTS contact_messages (
            id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            visitor_name VARCHAR(150) NOT NULL,
            visitor_phone VARCHAR(30) NULL,
            visitor_email VARCHAR(150) NOT NULL,
            preferred_channel ENUM('email', 'whatsapp') NOT NULL DEFAULT 'email',
            subject VARCHAR(180) NOT NULL,
            message TEXT NOT NULL,
            ip_address VARCHAR(45) NULL,
            user_agent VARCHAR(255) NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            reply_text TEXT NULL,
            replied_by INT UNSIGNED NULL,
            replied_at DATETIME NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
    );

    $columns = [
        'reply_text' => 'TEXT NULL',
        'replied_by' => 'INT UNSIGNED NULL',
        'replied_at' => 'DATETIME NULL',
    ];

    $statement = $pdo->prepare(
        'SELECT COUNT(*)
         FROM INFORMATION_SCHEMA.COLUMNS
         WHERE TABLE_SCHEMA = :schema_name
           AND TABLE_NAME = :table_name
           AND COLUMN_NAME = :column_name'
    );

    foreach ($columns as $name => $definition) {
        $statement->execute([
            'schema_name' => DB_NAME,
            'table_name' => 'contact_messages',
            'column_name' => $name,
        ]);

        if ((int) $statement->fetchColumn() === 0) {
            $pdo->exec('ALTER TABLE contact_messages ADD COLUMN ' . $name . ' ' . $definition);
        }
    }
}
