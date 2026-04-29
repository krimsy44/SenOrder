<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

require_guest();

$flashMessage = null;
$flashType = 'success';
$form = [
    'first_name' => '',
    'last_name' => '',
    'company_name' => '',
    'email' => '',
    'phone' => '',
    'country' => 'S&eacute;n&eacute;gal',
    'city' => '',
    'address' => '',
];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $form = [
        'first_name' => trim((string) ($_POST['first_name'] ?? '')),
        'last_name' => trim((string) ($_POST['last_name'] ?? '')),
        'company_name' => trim((string) ($_POST['company_name'] ?? '')),
        'email' => trim((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'country' => trim((string) ($_POST['country'] ?? '')),
        'city' => trim((string) ($_POST['city'] ?? '')),
        'address' => trim((string) ($_POST['address'] ?? '')),
    ];

    $result = register_client_account($_POST);
    $flashMessage = $result['message'];
    $flashType = $result['success'] ? 'success' : 'danger';

    if ($result['success']) {
        redirect_to('client/dashboard.php');
    }
}

render_header('Inscription client', 'public');
?>

<section class="py-5 login-shell d-flex align-items-center">
    <div class="container py-4">
        <div class="row justify-content-center align-items-center g-4">
            <div class="col-lg-5">
                <div class="login-brand-panel">
                    <img src="<?= e(base_url('assets/images/logoSenOrder.png')) ?>" alt="<?= e(APP_NAME) ?>" class="login-brand-logo">
                    <span class="section-badge mb-3">Compte client</span>
                    <h2 class="h2 fw-bold mb-3">Cr&eacute;ez votre espace client SenOrder.</h2>
                    <p class="mb-0 text-muted">
                        Inscrivez votre entreprise pour suivre vos commandes, vos paiements
                        et vos documents depuis une interface centralis&eacute;e.
                    </p>
                </div>
            </div>
            <div class="col-lg-6">
                <div class="panel-card login-card">
                    <div class="text-center mb-4">
                        <span class="section-badge mb-3">Inscription</span>
                        <h1 class="h3 fw-bold">Cr&eacute;er un compte client</h1>
                    </div>

                    <?php if ($flashMessage !== null): ?>
                        <div class="alert alert-<?= e($flashType) ?>" role="alert">
                            <?= $flashMessage ?>
                        </div>
                    <?php endif; ?>

                    <form method="post" class="row g-3">
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="text" id="first_name" name="first_name" class="form-control login-input" value="<?= e($form['first_name']) ?>" required>
                                <label class="form-label" for="first_name">Pr&eacute;nom</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="text" id="last_name" name="last_name" class="form-control login-input" value="<?= e($form['last_name']) ?>" required>
                                <label class="form-label" for="last_name">Nom</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="text" id="company_name" name="company_name" class="form-control login-input" value="<?= e($form['company_name']) ?>">
                                <label class="form-label" for="company_name">Entreprise</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="email" id="email" name="email" class="form-control login-input" value="<?= e($form['email']) ?>" required>
                                <label class="form-label" for="email">Adresse email</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="text" id="phone" name="phone" class="form-control login-input" value="<?= e($form['phone']) ?>" required>
                                <label class="form-label" for="phone">T&eacute;l&eacute;phone</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="text" id="country" name="country" class="form-control login-input" value="<?= e($form['country']) ?>" required>
                                <label class="form-label" for="country">Pays</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="text" id="city" name="city" class="form-control login-input" value="<?= e($form['city']) ?>">
                                <label class="form-label" for="city">Ville</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <textarea id="address" name="address" class="form-control login-input" rows="3"><?= e($form['address']) ?></textarea>
                                <label class="form-label" for="address">Adresse</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="password" id="password" name="password" class="form-control login-input" required>
                                <label class="form-label" for="password">Mot de passe</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline login-outline" data-mdb-input-init>
                                <input type="password" id="password_confirm" name="password_confirm" class="form-control login-input" required>
                                <label class="form-label" for="password_confirm">Confirmer le mot de passe</label>
                            </div>
                        </div>
                        <div class="col-12 d-grid">
                            <button type="submit" class="btn btn-dark btn-rounded login-submit-btn">Cr&eacute;er mon compte</button>
                        </div>
                    </form>

                    <hr class="my-4">

                    <div class="small text-muted">
                        Vous avez d&eacute;j&agrave; un compte ?
                        <a href="<?= e(base_url('login.php')) ?>" class="text-decoration-none fw-semibold">Connectez-vous ici</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
