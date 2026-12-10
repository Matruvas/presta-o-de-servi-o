<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional'], true);

require_once __DIR__ . '/../../app/helpers/icons.php';

$database = getDatabaseConnection();
$professionalStatement = $database->prepare(
    'SELECT id, average_rating, review_count FROM professionals WHERE user_id = :user_id'
);
$professionalStatement->execute(['user_id' => $currentUser['id']]);
$professional = $professionalStatement->fetch();
$reviews = [];

if (is_array($professional)) {
    $reviewsStatement = $database->prepare(
        "SELECT r.rating, r.comment, r.status, r.created_at, u.name
         FROM reviews r
         INNER JOIN users u ON u.id = r.user_id
         WHERE r.professional_id = :professional_id
         ORDER BY r.created_at DESC"
    );
    $reviewsStatement->execute(['professional_id' => $professional['id']]);
    $reviews = $reviewsStatement->fetchAll();
}

$pageTitle = 'Avaliações | ' . $appConfig['name'];
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <?php require __DIR__ . '/../../app/views/partials/panel-nav.php'; ?>
        <section class="panel-content">
            <div class="section-header"><div><p class="eyebrow">Profissional</p><h1 class="section-heading">Avaliações recebidas</h1></div></div>
            <?php if (is_array($professional)): ?>
                <div class="panel-rating-summary">
                    <?= iconSvg('star') ?>
                    <strong><?= number_format((float) $professional['average_rating'], 1, ',', '.') ?></strong>
                    <span><?= (int) $professional['review_count'] === 1 ? '1 avaliação aprovada' : (int) $professional['review_count'] . ' avaliações aprovadas' ?></span>
                </div>
            <?php endif; ?>
            <?php if ($reviews === []): ?>
                <div class="empty-state"><div class="empty-state-inner"><span class="empty-state-icon"><?= iconSvg('star') ?></span><h2>Nenhuma avaliação recebida</h2><p>Novas avaliações aprovadas aparecerão aqui.</p></div></div>
            <?php else: ?>
                <div class="review-list">
                    <?php foreach ($reviews as $review): ?>
                        <article class="review-item">
                            <div class="review-heading">
                                <strong><?= htmlspecialchars((string) $review['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                <span><?= str_repeat('★', (int) $review['rating']) ?><small>/5</small></span>
                            </div>
                            <?php if (!empty($review['comment'])): ?><p><?= nl2br(htmlspecialchars((string) $review['comment'], ENT_QUOTES, 'UTF-8')) ?></p><?php endif; ?>
                            <time datetime="<?= htmlspecialchars((string) $review['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m/Y', strtotime((string) $review['created_at'])) ?></time>
                        </article>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
