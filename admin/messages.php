<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/app.php';

require_login(['admin', 'staff']);

$links = [
    ['label' => 'Tableau de bord', 'path' => 'admin/dashboard.php'],
    ['label' => 'Clients', 'path' => 'admin/clients.php'],
    ['label' => 'Fournisseurs', 'path' => 'admin/suppliers.php'],
    ['label' => 'Devis', 'path' => 'admin/quotes.php'],
    ['label' => 'Commandes', 'path' => 'admin/orders.php'],
    ['label' => 'Paiements', 'path' => 'admin/payments.php'],
    ['label' => 'Logistique', 'path' => 'admin/shipments.php'],
    ['label' => 'Documents', 'path' => 'admin/documents.php'],
    ['label' => 'Messages', 'path' => 'admin/messages.php'],
    ['label' => 'Utilisateurs', 'path' => 'admin/users.php'],
];

$pdo = db();
$flash = get_flash();
$messages = [];
$dbError = null;

if ($pdo instanceof PDO) {
    ensure_contact_messages_table($pdo);
    $messages = $pdo->query('SELECT * FROM contact_messages ORDER BY created_at DESC')->fetchAll();
} else {
    $dbError = 'Connexion à la base de données impossible. Les messages ne peuvent pas être chargés.';
}

render_dashboard_header('Messages visiteurs', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Messages reçus depuis le site</h2>
        </div>
    </div>

    <?php if ($flash !== null): ?>
        <div class="alert alert-<?= e($flash['type']) ?> mb-4" role="alert">
            <?= e($flash['message']) ?>
        </div>
    <?php endif; ?>

    <?php if ($dbError !== null): ?>
        <div class="alert alert-warning mb-0" role="alert">
            <?= e($dbError) ?>
        </div>
    <?php elseif ($messages === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucun message pour le moment</h3>
            <p class="text-muted mb-0">Les prochains messages du formulaire de contact seront listés ici.</p>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Visiteur</th>
                    <th>Contact</th>
                    <th>Objet</th>
                    <th>Message</th>
                    <th>Réponse</th>
                    <th>Date</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($messages as $message): ?>
                    <tr class="<?= (int) $message['is_read'] === 0 ? 'table-light' : '' ?>">
                        <td>
                            <div class="fw-semibold"><?= e($message['visitor_name']) ?></div>
                            <div class="small text-muted"><?= e($message['preferred_channel'] === 'whatsapp' ? 'WhatsApp préféré' : 'Email préféré') ?></div>
                        </td>
                        <td>
                            <a class="text-dark text-decoration-none" href="mailto:<?= e($message['visitor_email']) ?>"><?= e($message['visitor_email']) ?></a>
                            <div class="small text-muted"><?= e($message['visitor_phone'] ?: 'Téléphone non renseigné') ?></div>
                        </td>
                        <td><?= e($message['subject']) ?></td>
                        <td style="min-width: 260px; max-width: 460px;">
                            <?= nl2br(e($message['message'])) ?>
                        </td>
                        <td style="min-width: 320px;">
                            <?php if (!empty($message['reply_text'])): ?>
                                <div class="border rounded-4 p-3 bg-light mb-2">
                                    <div class="small text-muted mb-1">
                                        Répondu le <?= e(date('d/m/Y H:i', strtotime((string) $message['replied_at']))) ?>
                                    </div>
                                    <div><?= nl2br(e($message['reply_text'])) ?></div>
                                </div>
                            <?php endif; ?>
                            <form method="post" action="<?= e(base_url('actions/message_reply.php')) ?>" class="d-flex flex-column gap-2">
                                <input type="hidden" name="id" value="<?= e((string) $message['id']) ?>">
                                <textarea name="reply_text" class="form-control" rows="3" required placeholder="Écrire une réponse au visiteur"><?= e((string) ($message['reply_text'] ?? '')) ?></textarea>
                                <div>
                                    <button type="submit" class="btn btn-sm btn-dark btn-rounded">Envoyer la réponse</button>
                                </div>
                            </form>
                        </td>
                        <td><?= e(date('d/m/Y H:i', strtotime((string) $message['created_at']))) ?></td>
                        <td class="text-end">
                            <?php if (!empty($message['reply_text'])): ?>
                                <span class="badge badge-primary rounded-pill">Répondu</span>
                            <?php elseif ((int) $message['is_read'] === 0): ?>
                                <div class="d-inline-flex flex-column gap-2 align-items-end">
                                    <span class="badge badge-warning rounded-pill">Nouveau</span>
                                    <form method="post" action="<?= e(base_url('actions/message_read.php')) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $message['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-dark btn-rounded">Marquer lu</button>
                                    </form>
                                </div>
                            <?php else: ?>
                                <span class="badge badge-success rounded-pill">Lu</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
