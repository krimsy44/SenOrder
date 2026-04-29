<?php

declare(strict_types=1);

function render_header(string $title, string $section = 'public'): void
{
    $user = auth_user();
    $sectionClass = $section === 'public' ? 'public-shell' : 'app-shell';
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/8.2.0/mdb.min.css" rel="stylesheet">
        <link href="<?= e(base_url('assets/css/app.css?v=' . filemtime(__DIR__ . '/../assets/css/app.css'))) ?>" rel="stylesheet">
    </head>
    <body class="<?= e($sectionClass) ?>">
    <nav class="navbar navbar-expand-lg navbar-light bg-white shadow-0 border-bottom">
        <div class="container py-2">
            <a class="navbar-brand fw-bold brand-mark" href="<?= e(base_url()) ?>">
                <span class="brand-lockup">
                    <img src="<?= e(base_url('assets/images/logoSenOrder.png')) ?>" alt="<?= e(APP_NAME) ?>" class="brand-logo">
                    <span><?= e(APP_NAME) ?></span>
                </span>
            </a>
            <button class="navbar-toggler" type="button" data-mdb-target="#mainNav" aria-controls="mainNav" aria-expanded="false" aria-label="Afficher le menu">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="mainNav">
                <ul class="navbar-nav ms-auto mb-2 mb-lg-0 gap-lg-2">
                    <li class="nav-item"><a class="nav-link<?= is_active_nav('index.php') || current_path() === '' ? ' active' : '' ?>" href="<?= e(base_url()) ?>">Accueil</a></li>
                    <li class="nav-item"><a class="nav-link" href="#services">Services</a></li>
                    <li class="nav-item"><a class="nav-link" href="#about">A propos</a></li>
                    <li class="nav-item"><a class="nav-link" href="#contact">Contact</a></li>
                    <li class="nav-item"><a class="btn btn-dark btn-rounded ms-lg-2" href="<?= e(base_url('login.php')) ?>">Connexion</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <?php
}

function render_footer(): void
{
    ?>
    <footer class="border-top bg-white">
        <div class="container py-4 d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2">
            <div>
                <strong><?= e(APP_NAME) ?></strong>
                <div class="text-muted small">Plateforme de gestion sourcing et importation Chine - Afrique.</div>
            </div>
        </div>
    </footer>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/8.2.0/mdb.umd.min.js"></script>
    <script src="<?= e(base_url('assets/js/app.js?v=' . filemtime(__DIR__ . '/../assets/js/app.js'))) ?>"></script>
    </body>
    </html>
    <?php
}

function render_dashboard_header(string $title, array $links): void
{
    $user = auth_user();
    $hasMessagesLink = false;

    foreach ($links as $link) {
        if (($link['path'] ?? '') === 'admin/messages.php') {
            $hasMessagesLink = true;
            break;
        }
    }

    if (!$hasMessagesLink) {
        $messagesLink = ['label' => 'Messages', 'path' => 'admin/messages.php'];
        $usersIndex = array_search('admin/users.php', array_column($links, 'path'), true);

        if ($usersIndex === false) {
            $links[] = $messagesLink;
        } else {
            array_splice($links, $usersIndex, 0, [$messagesLink]);
        }
    }

    $hasReportsLink = false;

    foreach ($links as $link) {
        if (($link['path'] ?? '') === 'admin/reports.php') {
            $hasReportsLink = true;
            break;
        }
    }

    if (!$hasReportsLink) {
        $reportsLink = ['label' => 'Rapports', 'path' => 'admin/reports.php'];
        $messagesIndex = array_search('admin/messages.php', array_column($links, 'path'), true);

        if ($messagesIndex === false) {
            $links[] = $reportsLink;
        } else {
            array_splice($links, $messagesIndex, 0, [$reportsLink]);
        }
    }
    ?>
    <!DOCTYPE html>
    <html lang="fr">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title><?= e($title) ?> | <?= e(APP_NAME) ?></title>
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&display=swap" rel="stylesheet">
        <link href="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/8.2.0/mdb.min.css" rel="stylesheet">
        <link href="<?= e(base_url('assets/css/app.css?v=' . filemtime(__DIR__ . '/../assets/css/app.css'))) ?>" rel="stylesheet">
    </head>
    <body class="dashboard-shell">
    <div class="dashboard-layout">
        <aside class="dashboard-sidebar">
            <div>
                <div class="brand-mark text-white mb-4"><?= e(APP_NAME) ?></div>
                <div class="dashboard-brand-mark mb-4">
                    <img src="<?= e(base_url('assets/images/logoSenOrder.png')) ?>" alt="<?= e(APP_NAME) ?>" class="dashboard-brand-logo">
                </div>
                <div class="small text-white-50 mb-4">Espace <?= e(role_display_name((string) ($user['role'] ?? ''))) ?></div>
                <nav class="nav flex-column gap-2">
                    <?php foreach ($links as $link): ?>
                        <?php if (str_starts_with((string) ($link['path'] ?? ''), 'admin/') && !can_access_admin_path((string) ($link['path'] ?? ''), (string) ($user['role'] ?? ''))): ?>
                            <?php continue; ?>
                        <?php endif; ?>
                        <a class="dashboard-link<?= is_active_nav($link['path']) ? ' active' : '' ?>" href="<?= e(base_url($link['path'])) ?>">
                            <?= e($link['label']) ?>
                        </a>
                    <?php endforeach; ?>
                </nav>
            </div>
            <div class="small text-white-50">
                Connect&eacute; en tant que<br>
                <strong class="text-white"><?= e(($user['first_name'] ?? '') . ' ' . ($user['last_name'] ?? '')) ?></strong>
                <div class="mt-3">
                    <a class="btn btn-outline-light btn-sm btn-rounded" href="<?= e(base_url('logout.php')) ?>">D&eacute;connexion</a>
                </div>
            </div>
        </aside>
        <main class="dashboard-content">
            <div class="container-fluid py-4">
                <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                    <div>
                        <h1 class="h3 fw-bold mb-1"><?= e($title) ?></h1>
                    </div>
                </div>
    <?php
}

function render_dashboard_footer(): void
{
    ?>
            </div>
        </main>
    </div>
    <script src="https://cdnjs.cloudflare.com/ajax/libs/mdb-ui-kit/8.2.0/mdb.umd.min.js"></script>
    <script src="<?= e(base_url('assets/js/app.js?v=' . filemtime(__DIR__ . '/../assets/js/app.js'))) ?>"></script>
    </body>
    </html>
    <?php
}
