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
    ['label' => 'Utilisateurs', 'path' => 'admin/users.php'],
];

$pdo = db();
$flash = get_flash();
$quotes = [];
$dbError = null;
$statusLabels = [
    'draft' => 'Brouillon',
    'sent' => 'Envoyé',
    'accepted' => 'Accepté',
    'rejected' => 'Rejeté',
    'expired' => 'Expiré',
];

if ($pdo instanceof PDO) {
    $sql = 'SELECT
                quotes.*,
                requests.request_number,
                requests.product_name,
                requests.quantity,
                clients.first_name,
                clients.last_name,
                clients.company_name,
                orders.id AS linked_order_id,
                orders.order_number
            FROM quotes
            INNER JOIN requests ON requests.id = quotes.request_id
            INNER JOIN clients ON clients.id = requests.client_id
            LEFT JOIN orders ON orders.quote_id = quotes.id
            ORDER BY quotes.created_at DESC';
    $quotes = $pdo->query($sql)->fetchAll();
} else {
    $dbError = 'Connexion à la base de données impossible. Importe d’abord database/schema.sql et vérifie les identifiants MySQL.';
}

render_dashboard_header('Gestion des devis', $links);
?>

<div class="panel-card">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-3 mb-4">
        <div>
            <h2 class="h5 fw-bold mb-1">Devis clients</h2>
        </div>
        <a href="<?= e(base_url('admin/quote_form.php')) ?>" class="btn btn-dark btn-rounded">Nouveau devis</a>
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
    <?php elseif ($quotes === []): ?>
        <div class="border rounded-4 p-4 bg-light">
            <h3 class="h6 fw-bold">Aucun devis pour le moment</h3>
            <p class="text-muted mb-3">Crée un premier devis à partir d’une demande existante.</p>
            <a href="<?= e(base_url('admin/quote_form.php')) ?>" class="btn btn-dark btn-rounded">Créer le premier devis</a>
        </div>
    <?php else: ?>
        <div class="table-responsive">
            <table class="table align-middle mb-0">
                <thead>
                <tr>
                    <th>Numéro</th>
                    <th>Demande</th>
                    <th>Client</th>
                    <th>Total</th>
                    <th>Statut</th>
                    <th class="text-end">Actions</th>
                </tr>
                </thead>
                <tbody>
                <?php foreach ($quotes as $quote): ?>
                    <tr>
                        <td><?= e($quote['quote_number']) ?></td>
                        <td>
                            <div class="fw-semibold"><?= e($quote['request_number']) ?></div>
                            <div class="small text-muted"><?= e($quote['product_name']) ?> x<?= e((string) $quote['quantity']) ?></div>
                        </td>
                        <td>
                            <div class="fw-semibold"><?= e(trim($quote['first_name'] . ' ' . $quote['last_name'])) ?></div>
                            <div class="small text-muted"><?= e($quote['company_name'] ?: 'Sans entreprise') ?></div>
                        </td>
                        <td><?= e(format_currency((float) $quote['total_amount'], $quote['currency_code'])) ?></td>
                        <td><?= e($statusLabels[(string) $quote['status']] ?? ucfirst((string) $quote['status'])) ?></td>
                        <td class="text-end">
                            <div class="d-inline-flex gap-2 flex-wrap justify-content-end">
                                <a href="<?= e(base_url('admin/quote_form.php?id=' . $quote['id'])) ?>" class="btn btn-sm btn-outline-primary btn-rounded">Modifier</a>
                                <?php if ($quote['linked_order_id'] === null && in_array($quote['status'], ['sent', 'accepted'], true)): ?>
                                    <form method="post" action="<?= e(base_url('actions/quote_convert.php')) ?>">
                                        <input type="hidden" name="id" value="<?= e((string) $quote['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-success btn-rounded">Convertir</button>
                                    </form>
                                <?php endif; ?>
                                <?php if ((auth_user()['role'] ?? '') === 'admin'): ?>
                                    <form method="post" action="<?= e(base_url('actions/quote_delete.php')) ?>" onsubmit="return confirm('Supprimer ce devis ?');">
                                        <input type="hidden" name="id" value="<?= e((string) $quote['id']) ?>">
                                        <button type="submit" class="btn btn-sm btn-outline-danger btn-rounded">Supprimer</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</div>

<?php render_dashboard_footer(); ?>
