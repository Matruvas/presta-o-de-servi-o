<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/helpers/public_data.php';
$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$errors = [];
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou.';
    } else {
        $reviewId = max(0, (int) ($_POST['review_id'] ?? 0));
        $action = (string) ($_POST['action'] ?? '');
        if ($reviewId === 0 || !in_array($action, ['approve', 'reject'], true)) {
            $errors['_form'] = 'Operação inválida.';
        } else {
            $status = $action === 'approve' ? 'approved' : 'rejected';
            $database->prepare(
                'UPDATE reviews SET status = :status, moderated_by = :admin_id, moderated_at = UTC_TIMESTAMP(), updated_at = UTC_TIMESTAMP()
                 WHERE id = :review_id'
            )->execute(['status' => $status, 'admin_id' => $currentUser['id'], 'review_id' => $reviewId]);
            $database->prepare(
                "UPDATE professionals p
                 SET average_rating = COALESCE((SELECT AVG(r.rating) FROM reviews r WHERE r.professional_id = p.id AND r.status = 'approved'), 0),
                     review_count = (SELECT COUNT(*) FROM reviews r WHERE r.professional_id = p.id AND r.status = 'approved')
                 WHERE p.id = (SELECT professional_id FROM reviews WHERE id = :review_id)"
            )->execute(['review_id' => $reviewId]);
            setFlashMessage('success', 'Avaliação moderada.');
            redirectTo('/admin/avaliacoes.php');
        }
    }
}
$reviews = $database->query(
    "SELECT r.id, r.rating, r.comment, r.status, r.created_at, p.professional_name, u.name AS reviewer_name
     FROM reviews r INNER JOIN professionals p ON p.id = r.professional_id
     INNER JOIN users u ON u.id = r.user_id
     ORDER BY r.created_at DESC"
)->fetchAll();
$pageTitle = 'Avaliações | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page"><div class="container panel-layout">
    <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
    <section class="panel-content"><div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Avaliações</h1></div></div>
    <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if ($reviews === []): ?><div class="empty-state"><div class="empty-state-inner"><h2>Nenhuma avaliação</h2></div></div><?php else: ?><div class="admin-table">
        <?php foreach ($reviews as $review): ?>
            <article class="admin-row"><div><h2><?= htmlspecialchars((string) $review['professional_name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars((string) $review['reviewer_name'], ENT_QUOTES, 'UTF-8') ?> — <?= (int) $review['rating'] ?>/5</p><?php if (!empty($review['comment'])): ?><small><?= htmlspecialchars(normalizePublicText((string) $review['comment'], 220), ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?></div><span class="status-badge"><?= htmlspecialchars((string) $review['status'], ENT_QUOTES, 'UTF-8') ?></span><div class="row-actions"><?php if ($review['status'] !== 'approved'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>"><button class="button button-primary" type="submit">Aprovar</button></form><?php endif; ?><?php if ($review['status'] !== 'rejected'): ?><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="reject"><input type="hidden" name="review_id" value="<?= (int) $review['id'] ?>"><button class="button button-danger" type="submit">Rejeitar</button></form><?php endif; ?></div></article>
        <?php endforeach; ?>
    </div><?php endif; ?>
    </section>
</div></main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
