<?php

declare(strict_types=1);

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function demo_accounts(): array
{
    return [
        'admin@senorder.test' => [
            'id' => 1,
            'first_name' => 'Admin',
            'last_name' => 'SenOrder',
            'email' => 'admin@senorder.test',
            'role' => 'admin',
            'password' => 'admin123',
        ],
        'staff@senorder.test' => [
            'id' => 2,
            'first_name' => 'Equipe',
            'last_name' => 'Interne',
            'email' => 'staff@senorder.test',
            'role' => 'staff',
            'password' => 'staff123',
        ],
        'client@senorder.test' => [
            'id' => 3,
            'first_name' => 'Client',
            'last_name' => 'Demo',
            'email' => 'client@senorder.test',
            'role' => 'client',
            'password' => 'client123',
        ],
    ];
}

function auth_user(): ?array
{
    return $_SESSION['auth_user'] ?? null;
}

function is_logged_in(): bool
{
    return auth_user() !== null;
}

function login_user(array $user): void
{
    $_SESSION['auth_user'] = [
        'id' => $user['id'] ?? null,
        'first_name' => $user['first_name'] ?? '',
        'last_name' => $user['last_name'] ?? '',
        'email' => $user['email'] ?? '',
        'role' => $user['role'] ?? 'client',
    ];
}

function internal_role_codes(): array
{
    return [
        'admin',
        'staff',
        'staff_clients',
        'staff_suppliers',
        'staff_quotes',
        'staff_orders',
        'staff_payments',
        'staff_logistics',
        'staff_documents',
    ];
}

function role_display_name(string $role): string
{
    return match ($role) {
        'admin' => 'Administrateur',
        'staff' => 'Équipe interne',
        'staff_clients' => 'Gestion clients',
        'staff_suppliers' => 'Gestion fournisseurs',
        'staff_quotes' => 'Gestion devis',
        'staff_orders' => 'Gestion commandes',
        'staff_payments' => 'Gestion paiements',
        'staff_logistics' => 'Gestion logistique',
        'staff_documents' => 'Gestion documents',
        'client' => 'Client',
        'supplier' => 'Fournisseur',
        default => ucfirst(str_replace('_', ' ', $role)),
    };
}

function module_for_path(string $path): ?string
{
    $path = trim(str_replace('\\', '/', $path), '/');
    $file = basename($path);

    return match ($file) {
        'dashboard.php' => 'dashboard',
        'clients.php', 'client_form.php', 'client_save.php' => 'clients',
        'requests.php', 'request_form.php', 'request_save.php' => 'clients',
        'suppliers.php', 'supplier_form.php', 'supplier_save.php' => 'suppliers',
        'quotes.php', 'quote_form.php', 'quote_save.php', 'quote_convert.php' => 'quotes',
        'orders.php', 'order_form.php', 'order_save.php' => 'orders',
        'payments.php', 'payment_form.php', 'payment_save.php' => 'payments',
        'shipments.php', 'shipment_form.php', 'shipment_save.php' => 'logistics',
        'documents.php', 'document_form.php', 'document_save.php' => 'documents',
        'reports.php' => 'reports',
        'messages.php', 'message_read.php', 'message_reply.php' => 'messages',
        'users.php', 'user_form.php', 'user_save.php' => 'users',
        default => null,
    };
}

function can_access_module(string $module, ?string $role = null): bool
{
    $role ??= auth_user()['role'] ?? '';

    if ($role === 'admin') {
        return true;
    }

    if ($role === 'staff') {
        return $module !== 'users';
    }

    if ($module === 'dashboard') {
        return in_array($role, internal_role_codes(), true);
    }

    return match ($role) {
        'staff_clients' => $module === 'clients',
        'staff_suppliers' => $module === 'suppliers',
        'staff_quotes' => $module === 'quotes',
        'staff_orders' => $module === 'orders',
        'staff_payments' => $module === 'payments',
        'staff_logistics' => $module === 'logistics',
        'staff_documents' => $module === 'documents',
        default => false,
    };
}

function can_access_admin_path(string $path, ?string $role = null): bool
{
    $module = module_for_path($path);

    return $module !== null && can_access_module($module, $role);
}

function logout_user(): void
{
    unset($_SESSION['auth_user']);
}

function attempt_login(string $email, string $password): bool
{
    $email = strtolower(trim($email));
    $pdo = db();

    if ($pdo instanceof PDO) {
        $sql = 'SELECT users.id, users.first_name, users.last_name, users.email, users.password_hash, roles.code AS role
                FROM users
                INNER JOIN roles ON roles.id = users.role_id
                WHERE users.email = :email AND users.status = :status
                LIMIT 1';

        $statement = $pdo->prepare($sql);
        $statement->execute([
            'email' => $email,
            'status' => 'active',
        ]);

        $user = $statement->fetch();

        if ($user && password_verify($password, (string) $user['password_hash'])) {
            login_user($user);
            return true;
        }
    }

    $accounts = demo_accounts();
    if (isset($accounts[$email]) && $accounts[$email]['password'] === $password) {
        login_user($accounts[$email]);
        return true;
    }

    return false;
}

function require_login(array $roles = []): void
{
    $user = auth_user();

    if ($user === null) {
        redirect_to('login.php');
    }

    $role = (string) ($user['role'] ?? '');

    if ($roles !== [] && !in_array($role, $roles, true)) {
        if (in_array('staff', $roles, true) && can_access_admin_path(current_path(), $role)) {
            return;
        }

        redirect_to(match ($user['role']) {
            'admin', 'staff', 'staff_clients', 'staff_suppliers', 'staff_quotes', 'staff_orders', 'staff_payments', 'staff_logistics', 'staff_documents' => 'admin/dashboard.php',
            'client' => 'client/dashboard.php',
            default => 'login.php',
        });
    }
}

function require_guest(): void
{
    $user = auth_user();

    if ($user !== null) {
        redirect_to(dashboard_path_for_role((string) ($user['role'] ?? '')));
    }
}

function dashboard_path_for_role(string $role): string
{
    return match ($role) {
        'admin', 'staff', 'staff_clients', 'staff_suppliers', 'staff_quotes', 'staff_orders', 'staff_payments', 'staff_logistics', 'staff_documents' => 'admin/dashboard.php',
        'client' => 'client/dashboard.php',
        default => 'login.php',
    };
}

function current_client_profile(): ?array
{
    static $resolved = false;
    static $client = null;

    if ($resolved) {
        return $client;
    }

    $resolved = true;
    $user = auth_user();

    if (($user['role'] ?? null) !== 'client') {
        return null;
    }

    $pdo = db();
    if (!$pdo instanceof PDO) {
        return null;
    }

    $statement = $pdo->prepare('SELECT * FROM clients WHERE email = :email LIMIT 1');
    $statement->execute([
        'email' => strtolower((string) ($user['email'] ?? '')),
    ]);
    $client = $statement->fetch();

    if ($client) {
        return $client;
    }

    if (($user['email'] ?? '') === 'client@senorder.test') {
        $client = $pdo->query('SELECT * FROM clients ORDER BY id ASC LIMIT 1')->fetch() ?: null;
    }

    return $client;
}

function next_client_code(PDO $pdo): string
{
    $lastCode = (string) $pdo->query('SELECT client_code FROM clients ORDER BY id DESC LIMIT 1')->fetchColumn();

    if (preg_match('/(\d+)$/', $lastCode, $matches) === 1) {
        return 'CLI-' . str_pad((string) ((int) $matches[1] + 1), 3, '0', STR_PAD_LEFT);
    }

    return 'CLI-001';
}

function register_client_account(array $payload): array
{
    $pdo = db();
    if (!$pdo instanceof PDO) {
        return [
            'success' => false,
            'message' => 'Connexion &agrave; la base de donn&eacute;es impossible. L inscription client n est disponible qu avec MySQL actif.',
        ];
    }

    $firstName = trim((string) ($payload['first_name'] ?? ''));
    $lastName = trim((string) ($payload['last_name'] ?? ''));
    $companyName = trim((string) ($payload['company_name'] ?? ''));
    $email = strtolower(trim((string) ($payload['email'] ?? '')));
    $phone = trim((string) ($payload['phone'] ?? ''));
    $country = trim((string) ($payload['country'] ?? ''));
    $city = trim((string) ($payload['city'] ?? ''));
    $address = trim((string) ($payload['address'] ?? ''));
    $password = (string) ($payload['password'] ?? '');
    $passwordConfirm = (string) ($payload['password_confirm'] ?? '');

    if ($firstName === '' || $lastName === '' || $email === '' || $phone === '' || $country === '' || $password === '') {
        return [
            'success' => false,
            'message' => 'Merci de renseigner les champs obligatoires du formulaire.',
        ];
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return [
            'success' => false,
            'message' => 'L adresse email renseign&eacute;e n est pas valide.',
        ];
    }

    if (strlen($password) < 6) {
        return [
            'success' => false,
            'message' => 'Le mot de passe doit contenir au moins 6 caract&egrave;res.',
        ];
    }

    if ($password !== $passwordConfirm) {
        return [
            'success' => false,
            'message' => 'La confirmation du mot de passe ne correspond pas.',
        ];
    }

    $emailCheck = $pdo->prepare('SELECT COUNT(*) FROM users WHERE email = :email');
    $emailCheck->execute(['email' => $email]);
    if ((int) $emailCheck->fetchColumn() > 0) {
        return [
            'success' => false,
            'message' => 'Un compte existe d&eacute;j&agrave; avec cette adresse email.',
        ];
    }

    $clientEmailCheck = $pdo->prepare('SELECT COUNT(*) FROM clients WHERE email = :email');
    $clientEmailCheck->execute(['email' => $email]);
    if ((int) $clientEmailCheck->fetchColumn() > 0) {
        return [
            'success' => false,
            'message' => 'Un profil client existe d&eacute;j&agrave; avec cette adresse email.',
        ];
    }

    $roleIdStatement = $pdo->prepare("SELECT id FROM roles WHERE code = 'client' LIMIT 1");
    $roleIdStatement->execute();
    $roleId = $roleIdStatement->fetchColumn();

    if (!$roleId) {
        return [
            'success' => false,
            'message' => 'Le r&ocirc;le client est introuvable dans la base.',
        ];
    }

    $passwordHash = password_hash($password, PASSWORD_DEFAULT);

    try {
        $pdo->beginTransaction();

        $userStatement = $pdo->prepare(
            'INSERT INTO users (role_id, first_name, last_name, email, phone, password_hash, status)
             VALUES (:role_id, :first_name, :last_name, :email, :phone, :password_hash, :status)'
        );
        $userStatement->execute([
            'role_id' => $roleId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'password_hash' => $passwordHash,
            'status' => 'active',
        ]);

        $userId = (int) $pdo->lastInsertId();

        $clientStatement = $pdo->prepare(
            'INSERT INTO clients (client_code, company_name, first_name, last_name, email, phone, country, city, address, preferred_language, notes, created_by)
             VALUES (:client_code, :company_name, :first_name, :last_name, :email, :phone, :country, :city, :address, :preferred_language, :notes, :created_by)'
        );
        $clientStatement->execute([
            'client_code' => next_client_code($pdo),
            'company_name' => $companyName !== '' ? $companyName : null,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'phone' => $phone,
            'country' => $country,
            'city' => $city !== '' ? $city : null,
            'address' => $address !== '' ? $address : null,
            'preferred_language' => 'fr',
            'notes' => 'Compte client cr&eacute;&eacute; depuis le formulaire d inscription.',
            'created_by' => $userId,
        ]);

        $pdo->commit();

        login_user([
            'id' => $userId,
            'first_name' => $firstName,
            'last_name' => $lastName,
            'email' => $email,
            'role' => 'client',
        ]);

        return [
            'success' => true,
            'message' => 'Votre compte client a bien &eacute;t&eacute; cr&eacute;&eacute;.',
        ];
    } catch (Throwable $exception) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }

        return [
            'success' => false,
            'message' => 'Impossible de finaliser l inscription pour le moment.',
        ];
    }
}
