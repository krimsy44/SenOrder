<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin']);

$links = [
    ['label' => 'Tableau de bord', 'path' => 'admin/dashboard.php'],
    ['label' => 'Clients', 'path' => 'admin/clients.php'],
    ['label' => 'Fournisseurs', 'path' => 'admin/suppliers.php'],
    ['label' => 'Devis', 'path' => 'admin/quotes.php'],
    ['label' => 'Commandes', 'path' => 'admin/orders.php'],
    ['label' => 'Paiements', 'path' => 'admin/payments.php'],
    ['label' => 'Logistique', 'path' => 'admin/shipments.php'],
    ['label' => 'Documents', 'path' => 'admin/documents.php'],
    ['label' => 'Utilisateurs', 'path' => 'admin/users.php'],
];

$internalRoleCodes = internal_role_codes();
$rolePlaceholders = implode(',', array_fill(0, count($internalRoleCodes), '?'));

$pdo = db();
$flash = get_flash();
$errors = [];
$roles = [];
$userForm = [
    'id' => null,
    'role_id' => '',
    'first_name' => '',
    'last_name' => '',
    'email' => '',
    'phone' => '',
    'status' => 'active',
];
$isEdit = false;

if (!$pdo instanceof PDO) {
    $errors[] = 'Connexion à la base de données impossible. Vérifie includes/config.php.';
}

if ($pdo instanceof PDO) {
    $statement = $pdo->prepare(
        "SELECT id, name, code
         FROM roles
         WHERE code IN ($rolePlaceholders)
         ORDER BY FIELD(code, $rolePlaceholders)"
    );
    $statement->execute([...$internalRoleCodes, ...$internalRoleCodes]);
    $roles = $statement->fetchAll();

    if ($roles !== []) {
        $userForm['role_id'] = (string) $roles[0]['id'];
    }
}

$userId = isset($_GET['id']) ? (int) $_GET['id'] : 0;

if ($pdo instanceof PDO && $userId > 0) {
    $statement = $pdo->prepare(
        "SELECT users.id, users.role_id, users.first_name, users.last_name, users.email, users.phone, users.status
         FROM users
         INNER JOIN roles ON roles.id = users.role_id
         WHERE users.id = ? AND roles.code IN ($rolePlaceholders)
         LIMIT 1"
    );
    $statement->execute([$userId, ...$internalRoleCodes]);
    $record = $statement->fetch();

    if ($record) {
        $userForm = $record;
        $isEdit = true;
    } else {
        $errors[] = 'L’utilisateur demandé est introuvable.';
    }
}

render_dashboard_header($isEdit ? 'Modifier un utilisateur' : 'Nouvel utilisateur', $links);
?>

<?php if ($flash !== null): ?>
    <div class="alert alert-<?= e($flash['type']) ?> mb-4" role="alert">
        <?= e($flash['message']) ?>
    </div>
<?php endif; ?>

<?php if ($errors !== []): ?>
    <div class="alert alert-danger mb-4" role="alert">
        <?= e(implode(' ', $errors)) ?>
    </div>
<?php endif; ?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1"><?= $isEdit ? 'Mise à jour du compte utilisateur' : 'Création d’un utilisateur interne' ?></h2>
            <p class="text-muted mb-0">Choisis une fonction précise pour limiter les menus et les pages accessibles.</p>
        </div>
        <a href="<?= e(base_url('admin/users.php')) ?>" class="btn btn-outline-dark btn-rounded">Retour à la liste</a>
    </div>

    <form method="post" action="<?= e(base_url('actions/user_save.php')) ?>" class="row g-4">
        <input type="hidden" name="id" value="<?= e((string) $userForm['id']) ?>">

        <div class="col-md-4">
            <select name="role_id" class="form-select" aria-label="Fonction" required>
                <option value="">Choisir une fonction</option>
                <?php foreach ($roles as $role): ?>
                    <option value="<?= e((string) $role['id']) ?>" <?= (string) $userForm['role_id'] === (string) $role['id'] ? 'selected' : '' ?>>
                        <?= e($role['name']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="first_name" name="first_name" class="form-control" value="<?= e((string) $userForm['first_name']) ?>" required>
                <label class="form-label" for="first_name">Prénom</label>
            </div>
        </div>

        <div class="col-md-4">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="last_name" name="last_name" class="form-control" value="<?= e((string) $userForm['last_name']) ?>" required>
                <label class="form-label" for="last_name">Nom</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="email" id="email" name="email" class="form-control" value="<?= e((string) $userForm['email']) ?>" required>
                <label class="form-label" for="email">Email</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="text" id="phone" name="phone" class="form-control" value="<?= e((string) $userForm['phone']) ?>">
                <label class="form-label" for="phone">Téléphone</label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="password" id="password" name="password" class="form-control" <?= $isEdit ? '' : 'required' ?>>
                <label class="form-label" for="password"><?= $isEdit ? 'Nouveau mot de passe' : 'Mot de passe' ?></label>
            </div>
        </div>

        <div class="col-md-6">
            <div class="form-outline" data-mdb-input-init>
                <input type="password" id="password_confirm" name="password_confirm" class="form-control" <?= $isEdit ? '' : 'required' ?>>
                <label class="form-label" for="password_confirm"><?= $isEdit ? 'Confirmer le nouveau mot de passe' : 'Confirmer le mot de passe' ?></label>
            </div>
        </div>

        <div class="col-md-4">
            <select name="status" class="form-select" aria-label="Statut">
                <option value="active" <?= $userForm['status'] === 'active' ? 'selected' : '' ?>>Actif</option>
                <option value="inactive" <?= $userForm['status'] === 'inactive' ? 'selected' : '' ?>>Inactif</option>
                <option value="suspended" <?= $userForm['status'] === 'suspended' ? 'selected' : '' ?>>Suspendu</option>
            </select>
        </div>

        <?php if ($isEdit): ?>
            <div class="col-12">
                <div class="small text-muted">Laisse les champs mot de passe vides si tu ne veux pas le modifier.</div>
            </div>
        <?php endif; ?>

        <div class="col-12 d-flex flex-wrap gap-2">
            <button type="submit" class="btn btn-dark btn-rounded">Enregistrer</button>
            <a href="<?= e(base_url('admin/users.php')) ?>" class="btn btn-outline-secondary btn-rounded">Annuler</a>
        </div>
    </form>
</div>

<?php render_dashboard_footer(); ?>
