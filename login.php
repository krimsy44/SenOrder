<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

require_guest();

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($email === '' || $password === '') {
        $errors[] = 'Veuillez renseigner votre email et votre mot de passe.';
    } elseif (!attempt_login($email, $password)) {
        $errors[] = 'Identifiants invalides. Utilise les comptes de d&eacute;mo ou connecte la base de donn&eacute;es.';
    } else {
        redirect_to(dashboard_path_for_role(auth_user()['role']));
    }
}

render_header('Connexion', 'public');
?>

<section class="py-5 login-shell d-flex align-items-center">
    <div class="container py-4">
        <div class="row justify-content-center align-items-center g-4">
            <div class="col-lg-5">
                <div class="login-brand-panel">
                    <img src="<?= e(base_url('assets/images/logoSenOrder.png')) ?>" alt="<?= e(APP_NAME) ?>" class="login-brand-logo">
                    <span class="section-badge mb-3">Sourcing & Logistics</span>
                    <h2 class="h2 fw-bold mb-3">Une connexion rapide &agrave; votre espace SenOrder.</h2>
                    <p class="mb-0 text-muted">
                        Suivez vos commandes, vos paiements et vos documents dans une interface
                        harmonis&eacute;e avec l'identit&eacute; visuelle de votre entreprise.
                    </p>
                </div>
            </div>
            <div class="col-lg-5">
                <div class="panel-card login-card">
                    <div class="text-center mb-4">
                        <span class="section-badge mb-3">Espace s&eacute;curis&eacute;</span>
                        <h1 class="h3 fw-bold">Connexion &agrave; SenOrder</h1>
                    </div>

                    <?php if ($errors !== []): ?>
                        <div class="alert alert-danger" role="alert">
                            <?= e(implode(' ', $errors)) ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="row g-3">
                        <div class="col-12">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="email" id="email" name="email" class="form-control login-input" required>
                                <label class="form-label" for="email">Adresse email</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="password" id="password" name="password" class="form-control login-input" required>
                                <label class="form-label" for="password">Mot de passe</label>
                            </div>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-dark btn-rounded login-submit-btn">Se connecter</button>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="small text-muted mb-3">Comptes de d&eacute;mo rapides :</div>
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-sm btn-rounded login-demo-btn login-demo-admin" data-demo-fill data-email="admin@senorder.test" data-password="admin123">Admin</button>
                        <button type="button" class="btn btn-sm btn-rounded login-demo-btn login-demo-client" data-demo-fill data-email="client@senorder.test" data-password="client123">Client</button>
                    </div>

                    <hr class="my-4">

                    <div class="small text-muted">
                        Nouveau client ?
                        <a href="<?= e(base_url('register.php')) ?>" class="text-decoration-none fw-semibold">Cr&eacute;er un compte client</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
