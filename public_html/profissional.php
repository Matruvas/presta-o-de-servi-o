<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/public_data.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$professional = null;
$services = [];
$photos = [];
$reviews = [];

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare(
        "SELECT p.*, COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
         FROM professionals p
         INNER JOIN users public_user ON public_user.id = p.user_id
             AND public_user.status = 'active' AND public_user.role = 'professional'
         LEFT JOIN professional_categories pc ON pc.professional_id = p.id
         LEFT JOIN categories c ON c.id = pc.category_id
         WHERE p.slug = :slug
           AND p.status = 'approved'
           AND p.is_available = 1
         GROUP BY p.id"
    );
    $statement->execute(['slug' => $slug]);
    $professional = $statement->fetch();

    if (is_array($professional)) {
        $professionalId = (int) $professional['id'];

        $servicesStatement = $database->prepare(
            "SELECT title, description, price_from, price_unit, billing_type
             FROM services
             WHERE professional_id = :professional_id AND status = 'active'
             ORDER BY title ASC"
        );
        $servicesStatement->execute(['professional_id' => $professionalId]);
        $services = $servicesStatement->fetchAll();

        $photosStatement = $database->prepare(
            "SELECT file_path, alt_text
             FROM professional_photos
             WHERE professional_id = :professional_id
             ORDER BY sort_order ASC, id ASC"
        );
        $photosStatement->execute(['professional_id' => $professionalId]);
        $photos = $photosStatement->fetchAll();

        $reviewsStatement = $database->prepare(
            "SELECT r.rating, r.comment, r.created_at, u.name
             FROM reviews r
             INNER JOIN users u ON u.id = r.user_id
             WHERE r.professional_id = :professional_id AND r.status = 'approved'
             ORDER BY r.created_at DESC
             LIMIT 20"
        );
        $reviewsStatement->execute(['professional_id' => $professionalId]);
        $reviews = $reviewsStatement->fetchAll();
    }
} catch (Throwable $exception) {
    error_log('[profissional] ' . $exception->getMessage());
}

$pageTitle = is_array($professional)
    ? (string) $professional['professional_name'] . ' | ' . $appConfig['name']
    : 'Perfil não encontrado | ' . $appConfig['name'];

require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="section">
    <div class="container">
        <?php if (!is_array($professional)): ?>
            <div class="empty-state">
                <div class="empty-state-inner">
                    <span class="empty-state-icon"><?= iconSvg('user') ?></span>
                    <h1 class="section-heading">Perfil não encontrado</h1>
                    <p>Este profissional pode não estar publicado ou o endereço pode estar incorreto.</p>
                    <a class="button button-primary" href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Encontrar profissionais</a>
                </div>
            </div>
        <?php else: ?>
                <?php
                $photoPath = publicProfessionalPhoto($professional['profile_photo'] ?? null);
                $locationParts = array_filter([
                    $professional['neighborhood'] ?? null,
                    $professional['city'] ?? null,
                    $professional['state'] ?? null,
                ]);
                $location = implode(', ', $locationParts);
                $whatsappUrl = publicWhatsAppUrl(
                    $professional['whatsapp'] ?? null,
                    (string) $professional['professional_name'],
                    (string) $appConfig['name']
                );
                $rating = number_format((float) ($professional['average_rating'] ?? 0), 1, ',', '.');
                $reviewCount = (int) ($professional['review_count'] ?? 0);
                ?>
                <div class="profile-layout">
                    <div class="profile-main">
                        <section class="profile-hero">
                            <div class="profile-avatar">
                                <?php if ($photoPath !== null): ?>
                                    <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php else: ?>
                                    <?= iconSvg('user') ?>
                                <?php endif; ?>
                            </div>
                            <div>
                                <p class="eyebrow">Profissional aprovado</p>
                                <h1><?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                                <?php if (!empty($professional['category_names'])): ?>
                                    <p class="profile-categories"><?= htmlspecialchars((string) $professional['category_names'], ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                                <?php if ($location !== ''): ?>
                                    <p class="profile-location"><?= iconSvg('map-pin') ?> <?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?></p>
                                <?php endif; ?>
                            </div>
                        </section>

                        <?php if (!empty($professional['description'])): ?>
                            <section class="profile-section">
                                <h2>Sobre</h2>
                                <p><?= nl2br(htmlspecialchars((string) $professional['description'], ENT_QUOTES, 'UTF-8')) ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($professional['regions_served'])): ?>
                            <section class="profile-section">
                                <h2>Regiões atendidas</h2>
                                <p><?= htmlspecialchars((string) $professional['regions_served'], ENT_QUOTES, 'UTF-8') ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($professional['specialties'])): ?>
                            <section class="profile-section">
                                <h2>Especialidades</h2>
                                <p><?= nl2br(htmlspecialchars((string) $professional['specialties'], ENT_QUOTES, 'UTF-8')) ?></p>
                            </section>
                        <?php endif; ?>

                        <?php if (!empty($professional['business_hours'])): ?>
                            <section class="profile-section">
                                <h2>Horários de atendimento</h2>
                                <p><?= nl2br(htmlspecialchars((string) $professional['business_hours'], ENT_QUOTES, 'UTF-8')) ?></p>
                            </section>
                        <?php endif; ?>

                        <section class="profile-section">
                            <h2>Serviços</h2>
                            <?php if ($services === []): ?>
                                <p class="profile-muted">Nenhum serviço ativo publicado.</p>
                            <?php else: ?>
                                <div class="service-list">
                                    <?php foreach ($services as $service): ?>
                                        <article class="service-item">
                                            <div>
                                                <h3><?= htmlspecialchars((string) $service['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                                                <?php if (!empty($service['description'])): ?>
                                                    <p><?= htmlspecialchars(normalizePublicText((string) $service['description'], 220), ENT_QUOTES, 'UTF-8') ?></p>
                                                <?php endif; ?>
                                            </div>
                                            <?php
                                            $billingLabels = ['quote' => 'A combinar', 'fixed' => 'Preço fixo', 'hourly' => 'Por hora', 'daily' => 'Por diária', 'visit' => 'Por visita'];
                                            $billingLabel = $billingLabels[$service['billing_type'] ?? 'quote'] ?? 'A combinar';
                                            ?>
                                            <strong><?php if ($service['price_from'] !== null): ?>A partir de R$ <?= number_format((float) $service['price_from'], 2, ',', '.') ?> · <?php endif; ?><?= htmlspecialchars($billingLabel, ENT_QUOTES, 'UTF-8') ?><?= !empty($service['price_unit']) ? ' · ' . htmlspecialchars((string) $service['price_unit'], ENT_QUOTES, 'UTF-8') : '' ?></strong>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>

                        <?php if ($professional['contact_email_public'] && filter_var((string) ($professional['contact_email'] ?? ''), FILTER_VALIDATE_EMAIL)): ?>
                            <section class="profile-section">
                                <h2>E-mail de contato</h2>
                                <p><a href="mailto:<?= htmlspecialchars((string) $professional['contact_email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $professional['contact_email'], ENT_QUOTES, 'UTF-8') ?></a></p>
                            </section>
                        <?php endif; ?>

                        <?php if ($photos !== []): ?>
                            <section class="profile-section">
                                <h2>Portfólio</h2>
                                <div class="profile-gallery">
                                    <?php foreach ($photos as $photo): ?>
                                        <?php $photoPath = publicProfessionalPhoto($photo['file_path']); ?>
                                        <?php if ($photoPath !== null): ?>
                                            <figure>
                                                <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) ($photo['alt_text'] ?: $professional['professional_name']), ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
                                            </figure>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </div>
                            </section>
                        <?php endif; ?>

                        <section class="profile-section">
                            <h2>Avaliações</h2>
                            <?php if ($reviews === []): ?>
                                <p class="profile-muted">Ainda não há avaliações aprovadas para este profissional.</p>
                            <?php else: ?>
                                <div class="review-list">
                                    <?php foreach ($reviews as $review): ?>
                                        <article class="review-item">
                                            <div class="review-heading">
                                                <strong><?= htmlspecialchars((string) $review['name'], ENT_QUOTES, 'UTF-8') ?></strong>
                                                <span><?= str_repeat('★', (int) $review['rating']) ?><small>/5</small></span>
                                            </div>
                                            <?php if (!empty($review['comment'])): ?>
                                                <p><?= nl2br(htmlspecialchars((string) $review['comment'], ENT_QUOTES, 'UTF-8')) ?></p>
                                            <?php endif; ?>
                                            <time datetime="<?= htmlspecialchars((string) $review['created_at'], ENT_QUOTES, 'UTF-8') ?>"><?= date('d/m/Y', strtotime((string) $review['created_at'])) ?></time>
                                        </article>
                                    <?php endforeach; ?>
                                </div>
                            <?php endif; ?>
                        </section>
                    </div>

                    <aside class="profile-sidebar">
                        <div class="profile-rating">
                            <?= iconSvg('star') ?>
                            <strong><?= htmlspecialchars($rating, ENT_QUOTES, 'UTF-8') ?></strong>
                            <span><?= $reviewCount === 1 ? '1 avaliação' : $reviewCount . ' avaliações' ?></span>
                        </div>
                        <?php if ($whatsappUrl !== null): ?>
                            <a class="button button-primary profile-whatsapp" href="<?= htmlspecialchars($whatsappUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= iconSvg('whatsapp') ?> Conversar no WhatsApp</a>
                        <?php endif; ?>
                        <?php if ($professional['is_available'] === 1 || $professional['is_available'] === '1'): ?>
                            <p class="availability"><span></span> Disponível para novos contatos</p>
                        <?php endif; ?>
                    </aside>
                </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
