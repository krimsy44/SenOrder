<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/app.php';

require_guest();

$contactEmail = ADMIN_CONTACT_EMAIL;
$contactPhone = ADMIN_CONTACT_PHONE;
$contactWhatsapp = ADMIN_CONTACT_WHATSAPP;
$whatsappLink = 'https://wa.me/' . $contactWhatsapp;
$flash = get_flash();
$productShowcase = [
    [
        'slug' => 'home',
        'category' => 'Maison',
        'title' => 'Électroménager & cuisine',
        'summary' => 'Mixeurs, bouilloires, batteries de cuisine, rangements et petits appareils du quotidien.',
        'meta' => 'Import régulier',
    ],
    [
        'slug' => 'fashion',
        'category' => 'Mode',
        'title' => 'Vêtements, sacs et accessoires',
        'summary' => 'Pièces tendance, sacs, chaussures, bijoux fantaisie et articles pour boutiques retail.',
        'meta' => 'Série détail ou gros',
    ],
    [
        'slug' => 'business',
        'category' => 'Business',
        'title' => 'Fournitures et emballages',
        'summary' => 'Packaging, sachets, cartons, étiquettes, impressions et supports pour votre activité.',
        'meta' => 'Personnalisation possible',
    ],
    [
        'slug' => 'tech',
        'category' => 'Tech',
        'title' => 'Accessoires électroniques',
        'summary' => 'Écouteurs, chargeurs, coques, petits gadgets et équipements connectés.',
        'meta' => 'Sélection fournisseurs',
    ],
    [
        'slug' => 'deco',
        'category' => 'Déco',
        'title' => 'Décoration & ameublement léger',
        'summary' => 'Luminaires, objets déco, textiles de maison et articles visuels pour espaces de vente.',
        'meta' => 'Contrôle qualité inclus',
    ],
    [
        'slug' => 'pro',
        'category' => 'Pro',
        'title' => 'Matériels pour commerces',
        'summary' => 'Équipements simples pour salons, restaurants, boutiques et activités.',
        'meta' => 'Commande sur besoin',
    ],
];

render_header('Accueil', 'public');
?>

<section class="hero-section py-5 py-lg-6">
    <div class="container py-5">
        <div class="row align-items-center g-4">
            <div class="col-lg-8">
                <span class="section-badge mb-4">Votre partenaire sourcing Chine - Afrique</span>
                <h1 class="display-5 fw-bold mb-4">Importez depuis la Chine avec plus de rapidité, plus de clarté et plus de confiance.</h1>
                <p class="lead text-muted mb-4">
                    SenOrder accompagne les entreprises et commerçants africains dans la recherche de fournisseurs fiables,
                    la gestion des achats, le suivi logistique et la livraison finale. Nous mettons l'accent sur la transparence,
                    la réactivité et la sécurisation de chaque commande.
                </p>
                <div class="d-flex flex-wrap gap-3">
                    <a href="#contact" class="btn btn-dark btn-lg btn-rounded">Demander un devis</a>
                    <a href="<?= e(base_url('login.php')) ?>" class="btn btn-outline-dark btn-lg btn-rounded">Suivre ma commande</a>
                </div>
                <div class="hero-logo-card mt-4">
                    <img src="<?= e(base_url('assets/images/logoSenOrder.png')) ?>" alt="<?= e(APP_NAME) ?>" class="hero-logo-image">
                </div>
            </div>
        </div>
    </div>
</section>

<section id="services" class="py-5 bg-white">
    <div class="container py-4">
        <div class="row mb-4">
            <div class="col-lg-8">
                <span class="section-badge mb-3">Nos services</span>
                <h2 class="fw-bold">Des solutions concrètes pour simplifier vos achats en Chine.</h2>
                <p class="text-muted mb-0">
                    SenOrder propose un accompagnement complet pour aider les entreprises et commerçants
                    à acheter en Chine avec plus de sécurité, de rapidité et de visibilité sur chaque étape.
                </p>
            </div>
        </div>

        <div class="row g-4">
            <div class="col-md-6 col-xl-3">
                <div class="panel-card h-100">
                    <div class="feature-icon mb-3">01</div>
                    <h5>Sourcing produits</h5>
                    <p class="text-muted mb-0">
                        Recherche de fournisseurs adaptés à vos besoins sur le marché local chinois,
                        WeChat et 1688.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="panel-card h-100">
                    <div class="feature-icon mb-3">02</div>
                    <h5>Negociation achats</h5>
                    <p class="text-muted mb-0">
                        Comparaison des offres, vérification des conditions et optimisation des prix
                        pour sécuriser vos commandes.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="panel-card h-100">
                    <div class="feature-icon mb-3">03</div>
                    <h5>Suivi logistique</h5>
                    <p class="text-muted mb-0">
                        Coordination des expéditions, regroupement des colis et suivi jusqu'à
                        l'arrivée dans votre pays.
                    </p>
                </div>
            </div>

            <div class="col-md-6 col-xl-3">
                <div class="panel-card h-100">
                    <div class="feature-icon mb-3">04</div>
                    <h5>Accompagnement client</h5>
                    <p class="text-muted mb-0">
                        Communication claire, transparence sur les étapes et assistance continue
                        jusqu'à la livraison finale.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="products" class="py-5">
    <div class="container py-4">
        <div class="row g-4 align-items-end mb-4">
            <div class="col-lg-8">
                <span class="section-badge mb-3">Produits</span>
                <h2 class="fw-bold">Un aperçu des produits que nous pouvons sourcer pour vous.</h2>
                <p class="text-muted mb-0">
                    Le visiteur peut parcourir quelques familles de produits courantes avant de contacter
                    l'administration pour demander un prix, une recherche fournisseur ou un devis personnalisé.
                </p>
            </div>
            <div class="col-lg-4 d-flex justify-content-lg-end">
                <a href="#contact" class="btn btn-dark btn-rounded">Contacter l'administration</a>
            </div>
        </div>

        <div class="row g-4">
            <?php foreach ($productShowcase as $product): ?>
                <div class="col-md-6 col-xl-4">
                    <article class="product-preview-card h-100">
                        <div class="product-preview-media<?= in_array(($product['slug'] ?? ''), ['home', 'fashion', 'business', 'tech', 'deco', 'pro'], true) ? ' product-preview-media-gallery' : '' ?>">
                            <span class="product-preview-tag"><?= e($product['category']) ?></span>
                            <?php if (($product['slug'] ?? '') === 'home'): ?>
                                <div class="product-preview-gallery" aria-hidden="true">
                                    <img src="<?= e(base_url('assets/images/product-home-1.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-home-2.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-home-3.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-home-4.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                </div>
                            <?php endif; ?>
                            <?php if (($product['slug'] ?? '') === 'fashion'): ?>
                                <div class="product-preview-gallery" aria-hidden="true">
                                    <img src="<?= e(base_url('assets/images/product-fashion-1.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-fashion-2.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-fashion-3.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-fashion-4.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                </div>
                            <?php endif; ?>
                            <?php if (($product['slug'] ?? '') === 'business'): ?>
                                <div class="product-preview-gallery" aria-hidden="true">
                                    <img src="<?= e(base_url('assets/images/product-business-1.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-business-2.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-business-3.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-business-4.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                </div>
                            <?php endif; ?>
                            <?php if (($product['slug'] ?? '') === 'tech'): ?>
                                <div class="product-preview-gallery" aria-hidden="true">
                                    <img src="<?= e(base_url('assets/images/product-tech-1.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-tech-2.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-tech-3.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-tech-4.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                </div>
                            <?php endif; ?>
                            <?php if (($product['slug'] ?? '') === 'deco'): ?>
                                <div class="product-preview-gallery" aria-hidden="true">
                                    <img src="<?= e(base_url('assets/images/product-deco-1.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-deco-2.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-deco-3.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-deco-4.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                </div>
                            <?php endif; ?>
                            <?php if (($product['slug'] ?? '') === 'pro'): ?>
                                <div class="product-preview-gallery" aria-hidden="true">
                                    <img src="<?= e(base_url('assets/images/product-pro-1.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-pro-2.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-pro-3.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                    <img src="<?= e(base_url('assets/images/product-pro-4.jpeg')) ?>" alt="" class="product-preview-gallery-image">
                                </div>
                            <?php endif; ?>
                        </div>
                        <div class="product-preview-body">
                            <h3 class="h5 fw-bold mb-2"><?= e($product['title']) ?></h3>
                            <p class="text-muted mb-3"><?= e($product['summary']) ?></p>
                            <div class="product-preview-meta"><?= e($product['meta']) ?></div>
                        </div>
                    </article>
                </div>
            <?php endforeach; ?>
        </div>
    </div>
</section>

<section id="about" class="py-5">
    <div class="container py-4">
        <div class="row g-4 align-items-center mb-4">
            <div class="col-lg-5">
                <span class="section-badge mb-3">À propos</span>
                <h2 class="fw-bold">Une entreprise née du besoin de simplifier le sourcing Chine - Afrique.</h2>
                <p class="text-muted mb-0">
                    SenOrder est née de la volonté d'offrir aux entreprises africaines une solution plus claire,
                    plus fiable et plus professionnelle pour acheter en Chine sans perdre d'informations entre
                    messages, fichiers et suivis dispersés.
                </p>
            </div>

            <div class="col-lg-7">
                <img src="<?= e(base_url('assets/images/about-delivery-support.webp')) ?>" alt="Equipe préparant des colis pour une livraison depuis la Chine" class="about-image">
            </div>
        </div>

        <div class="row g-4 align-items-start">
            <div class="col-12">
                <div class="row g-3">
                    <div class="col-md-6">
                        <div class="panel-card h-100">
                            <div class="process-step">
                                <h6 class="fw-semibold">Notre histoire</h6>
                                <p class="text-muted mb-0">
                                    L'entreprise s'est développée autour de l'expérience pratique du sourcing,
                                    des achats fournisseurs et du suivi logistique entre la Chine et l'Afrique.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="panel-card h-100">
                            <div class="process-step">
                                <h6 class="fw-semibold">Notre mission</h6>
                                <p class="text-muted mb-0">
                                    Aider nos clients à importer plus facilement grâce à un accompagnement
                                    structuré, transparent et efficace à chaque étape de la commande.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="panel-card h-100">
                            <div class="process-step">
                                <h6 class="fw-semibold">Nos valeurs</h6>
                                <p class="text-muted mb-0">
                                    Fiabilité, rapidité, transparence et sens du service sont au cœur
                                    de notre manière de travailler avec chaque client et chaque fournisseur.
                                </p>
                            </div>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="panel-card h-100">
                            <div class="process-step">
                                <h6 class="fw-semibold">L'équipe derrière</h6>
                                <p class="text-muted mb-0">
                                    Une équipe engagée qui coordonne le sourcing, la négociation, le contrôle
                                    et le suivi logistique pour garantir une exécution sérieuse et rassurante.
                                </p>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section id="contact" class="py-5 bg-white">
    <div class="container py-4">
        <div class="row g-4 align-items-start">
            <div class="col-lg-5">
                <span class="section-badge mb-3">Contact</span>
                <h2 class="fw-bold">Contacter l'administration rapidement.</h2>
                <p class="text-muted mb-4">
                    Depuis la page d'accueil, un visiteur peut joindre l'administration directement
                    par email ou par WhatsApp pour demander un devis, poser une question ou lancer une commande.
                </p>
                <div class="d-flex flex-column gap-3">
                    <div class="contact-card">
                        <div class="text-muted small">Email administration</div>
                        <a class="fw-semibold text-dark text-decoration-none" href="mailto:<?= e($contactEmail) ?>"><?= e($contactEmail) ?></a>
                    </div>
                    <div class="contact-card">
                        <div class="text-muted small">Téléphone / WhatsApp</div>
                        <a class="fw-semibold text-dark text-decoration-none" href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener noreferrer"><?= e($contactPhone) ?></a>
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        <a href="mailto:<?= e($contactEmail) ?>" class="btn btn-dark btn-rounded">Envoyer un email</a>
                        <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-rounded">
                            <img src="<?= e(base_url('assets/images/whatsapp-logo.svg')) ?>" alt="" class="btn-icon">
                            Contacter sur WhatsApp
                        </a>
                    </div>
                </div>
            </div>
            <div class="col-lg-7">
                <div class="panel-card">
                    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
                        <div>
                            <h3 class="h5 fw-bold mb-1">Envoyer un message</h3>
                            <p class="text-muted mb-0">Choisis le canal de contact puis envoie ton message à l'administration.</p>
                        </div>
                    </div>

                    <?php if ($flash !== null): ?>
                        <div class="alert alert-<?= e($flash['type']) ?> mb-4" role="alert">
                            <?= e($flash['message']) ?>
                        </div>
                    <?php endif; ?>

                    <form class="row g-3" method="post" action="<?= e(base_url('actions/contact_message_save.php')) ?>">
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="text" id="contact_name" name="name" class="form-control" required>
                                <label class="form-label" for="contact_name">Nom complet</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="text" id="contact_phone" name="phone" class="form-control">
                                <label class="form-label" for="contact_phone">Téléphone / WhatsApp</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="email" id="contact_email" name="email" class="form-control" required>
                                <label class="form-label" for="contact_email">Email</label>
                            </div>
                        </div>
                        <div class="col-md-6">
                            <select name="channel" class="form-select" aria-label="Canal contact">
                                <option value="email">Reponse par email</option>
                                <option value="whatsapp">Reponse par WhatsApp</option>
                            </select>
                        </div>
                        <div class="col-12">
                            <div class="form-outline" data-mdb-input-init>
                                <input type="text" id="contact_subject" name="subject" class="form-control" required>
                                <label class="form-label" for="contact_subject">Objet</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <div class="form-outline" data-mdb-input-init>
                                <textarea id="contact_message" name="message" class="form-control" rows="5" required></textarea>
                                <label class="form-label" for="contact_message">Message</label>
                            </div>
                        </div>
                        <div class="col-12 d-flex flex-wrap gap-2">
                            <button type="submit" class="btn btn-dark btn-rounded">Envoyer le message</button>
                            <a href="<?= e($whatsappLink) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-outline-success btn-rounded">
                                <img src="<?= e(base_url('assets/images/whatsapp-logo.svg')) ?>" alt="" class="btn-icon">
                                Ouvrir WhatsApp
                            </a>
                        </div>
                        <div class="col-12">
                            <div class="small text-muted" data-contact-help>
                                Le message sera enregistr&eacute; dans l'espace administration.
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</section>

<?php render_footer(); ?>
