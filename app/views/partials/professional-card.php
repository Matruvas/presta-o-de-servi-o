<?php
$photoPath = publicProfessionalPhoto($professional['profile_photo'] ?? null);
$professionalName = (string) ($professional['professional_name'] ?? '');
$professionalSlug = (string) ($professional['slug'] ?? '');
$categoryNames = (string) ($professional['category_names'] ?? '');
$location = trim(implode(', ', array_filter([
    $professional['neighborhood'] ?? null,
    $professional['city'] ?? null,
])));
$rating = number_format((float) ($professional['average_rating'] ?? 0), 1, ',', '.');
$reviewCount = (int) ($professional['review_count'] ?? 0);
$description = isset($professional['description']) ? normalizePublicText((string) $professional['description'], 130) : '';
$whatsappUrl = isset($professional['whatsapp'])
    ? publicWhatsAppUrl((string) $professional['whatsapp'], $professionalName, (string) ($appConfig['name'] ?? 'Prestadores Locais'))
    : null;
?>
<article class="professional-card">
    <a href="<?= htmlspecialchars(appUrl('/profissional.php?slug=' . urlencode($professionalSlug)), ENT_QUOTES, 'UTF-8') ?>" aria-label="Ver perfil de <?= htmlspecialchars($professionalName, ENT_QUOTES, 'UTF-8') ?>">
        <div class="professional-card-cover">
            <?php if ($photoPath !== null): ?>
                <img src="<?= htmlspecialchars($photoPath, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars($professionalName, ENT_QUOTES, 'UTF-8') ?>" loading="lazy">
            <?php else: ?>
                <?= iconSvg('tools') ?>
            <?php endif; ?>
        </div>
        <div class="professional-card-body">
            <div class="professional-card-heading">
                <h3><?= htmlspecialchars($professionalName, ENT_QUOTES, 'UTF-8') ?></h3>
                <span class="rating-badge"><?= iconSvg('star') ?> <?= htmlspecialchars($rating, ENT_QUOTES, 'UTF-8') ?></span>
            </div>
            <?php if ($categoryNames !== ''): ?>
                <p class="professional-card-category"><?= htmlspecialchars($categoryNames, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <?php if ($description !== ''): ?>
                <p class="professional-card-description"><?= htmlspecialchars($description, ENT_QUOTES, 'UTF-8') ?></p>
            <?php endif; ?>
            <div class="professional-meta">
                <?php if ($location !== ''): ?>
                    <span><?= iconSvg('map-pin') ?> <?= htmlspecialchars($location, ENT_QUOTES, 'UTF-8') ?></span>
                <?php endif; ?>
                <span><?= $reviewCount === 1 ? '1 avaliação' : $reviewCount . ' avaliações' ?></span>
            </div>
            <?php if ($whatsappUrl !== null): ?>
                <a class="card-whatsapp" href="<?= htmlspecialchars($whatsappUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer"><?= iconSvg('whatsapp') ?> WhatsApp</a>
            <?php endif; ?>
        </div>
    </a>
</article>
