<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';

$appName = (string) ($appConfig['name'] ?? 'Prestadores Locais');
$databaseAvailable = false;
$categories = [];
$featuredProfessionals = [];
$topProfessionals = [];
$settings = [];
$databaseError = false;

$categoryFallback = [
    ['name' => 'Eletricistas', 'slug' => 'eletricistas', 'icon' => 'bolt'],
    ['name' => 'Encanadores', 'slug' => 'encanadores', 'icon' => 'pipe'],
    ['name' => 'Pedreiros', 'slug' => 'pedreiros', 'icon' => 'building'],
    ['name' => 'Diaristas', 'slug' => 'diaristas', 'icon' => 'sparkles'],
    ['name' => 'Técnicos de informática', 'slug' => 'tecnicos-de-informatica', 'icon' => 'computer'],
    ['name' => 'Montadores de móveis', 'slug' => 'montadores-de-moveis', 'icon' => 'tools'],
    ['name' => 'Pintores', 'slug' => 'pintores', 'icon' => 'paint'],
    ['name' => 'Jardineiros', 'slug' => 'jardineiros', 'icon' => 'leaf'],
    ['name' => 'Mecânicos', 'slug' => 'mecanicos', 'icon' => 'car'],
    ['name' => 'Serviços de frete', 'slug' => 'servicos-de-frete', 'icon' => 'truck'],
    ['name' => 'Chaveiros', 'slug' => 'chaveiros', 'icon' => 'key'],
    ['name' => 'Técnicos de ar-condicionado', 'slug' => 'tecnicos-de-ar-condicionado', 'icon' => 'snowflake'],
];

try {
    $database = getDatabaseConnection();
    $databaseAvailable = true;

    $settingsRows = $database->query(
        "SELECT setting_key, setting_value FROM settings WHERE is_public = 1"
    )->fetchAll();

    foreach ($settingsRows as $setting) {
        $settings[$setting['setting_key']] = $setting['setting_value'];
    }

    $categories = $database->query(
        "SELECT id, name, slug, icon FROM categories
         WHERE status = 'active'
         ORDER BY sort_order ASC, name ASC"
    )->fetchAll();

    $featuredProfessionals = $database->query(
        "SELECT p.id, p.professional_name, p.slug, p.neighborhood, p.city,
                p.profile_photo, p.average_rating, p.review_count,
                COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
         FROM professionals p
         INNER JOIN users public_user ON public_user.id = p.user_id
             AND public_user.status = 'active' AND public_user.role = 'professional'
         LEFT JOIN professional_categories pc ON pc.professional_id = p.id
         LEFT JOIN categories c ON c.id = pc.category_id
         WHERE p.status = 'approved' AND p.is_available = 1
         GROUP BY p.id
         ORDER BY p.is_featured DESC, p.average_rating DESC, p.review_count DESC, p.professional_name ASC
         LIMIT 3"
    )->fetchAll();

    $topProfessionals = $database->query(
        "SELECT p.id, p.professional_name, p.slug, p.neighborhood, p.city,
                p.profile_photo, p.average_rating, p.review_count,
                COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
         FROM professionals p
         INNER JOIN users public_user ON public_user.id = p.user_id
             AND public_user.status = 'active' AND public_user.role = 'professional'
         LEFT JOIN professional_categories pc ON pc.professional_id = p.id
         LEFT JOIN categories c ON c.id = pc.category_id
         WHERE p.status = 'approved' AND p.is_available = 1
         GROUP BY p.id
         HAVING p.review_count > 0
         ORDER BY p.average_rating DESC, p.review_count DESC, p.professional_name ASC
         LIMIT 3"
    )->fetchAll();
} catch (Throwable $exception) {
    $databaseError = true;
    error_log('[homepage] Banco indisponível: ' . $exception->getMessage());
}

if (!$databaseAvailable) {
    $categories = $categoryFallback;
    $appName = $settings['site_name'] ?? $appName;
}

$pageTitle = $appName . ' | Encontre profissionais locais';
$pageDescription = $settings['site_description'] ?? 'Encontre profissionais locais confiáveis e solicite um orçamento.';

require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>

<main>
    <section class="hero" aria-labelledby="hero-title">
        <div class="container hero-grid">
            <div class="hero-copy">
                <p class="eyebrow"><span class="eyebrow-dot"></span> Serviços locais perto de você</p>
                <h1 id="hero-title">Encontre o profissional certo para <span>cada necessidade.</span></h1>
                <p class="hero-lead">Pesquise serviços, compare perfis aprovados e converse diretamente pelo WhatsApp.</p>

                <form class="search-panel" action="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>" method="get" role="search" data-professional-search>
                    <label class="search-field">
                        <span class="sr-only">O que você procura?</span>
                        <?= iconSvg('search') ?>
                        <input type="search" name="q" placeholder="O que você precisa?" autocomplete="off">
                    </label>
                    <label class="search-field search-field-location">
                        <span class="sr-only">Bairro</span>
                        <?= iconSvg('map-pin') ?>
                        <input type="text" name="bairro" placeholder="Seu bairro" autocomplete="address-level3">
                    </label>
                    <button class="search-submit" type="submit" aria-label="Pesquisar profissionais">
                        <?= iconSvg('arrow-right') ?>
                    </button>
                </form>

                <div class="hero-proof">
                    <span class="proof-icon"><?= iconSvg('shield') ?></span>
                    <span><strong>Perfis em avaliação</strong><br>Informações verificadas pela administração</span>
                </div>
            </div>

            <div class="hero-visual" aria-hidden="true">
                <div class="hero-visual-card hero-visual-main">
                    <div class="visual-illustration"><?= iconSvg('tools', 'icon') ?></div>
                </div>
                <div class="hero-status-card">
                    <span class="status-avatar"><?= iconSvg('check') ?></span>
                    <span class="status-copy">
                        <strong>Profissionais locais</strong>
                        <span>Prontos para atendimento</span>
                    </span>
                </div>
                <div class="hero-rating-card">
                    <?= iconSvg('star') ?>
                    <strong>Experiência confiável</strong>
                </div>
            </div>
        </div>
    </section>

    <section class="section" id="categorias" aria-labelledby="categories-title">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 id="categories-title">Explore por categoria</h2>
                    <p>Encontre rapidamente o tipo de serviço que você precisa.</p>
                </div>
                <a class="section-link" href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Ver todos <?= iconSvg('arrow-right') ?></a>
            </div>

            <div class="category-grid">
                <?php foreach ($categories as $category): ?>
                    <?php
                    $categoryName = (string) $category['name'];
                    $categorySlug = (string) $category['slug'];
                    $iconName = (string) ($category['icon'] ?: 'tools');
                    ?>
                    <a class="category-card" href="<?= htmlspecialchars(appUrl('/categoria.php?slug=' . urlencode($categorySlug)), ENT_QUOTES, 'UTF-8') ?>" aria-label="Ver <?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?>">
                        <span class="category-icon"><?= iconSvg($iconName) ?></span>
                        <strong><?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?></strong>
                    </a>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <section class="section section-alt" aria-labelledby="featured-title">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 id="featured-title">Profissionais em destaque</h2>
                    <p>Perfis aprovados pela plataforma e disponíveis para atendimento.</p>
                </div>
                <a class="section-link" href="<?= htmlspecialchars(appUrl('/profissionais.php?destaque=1'), ENT_QUOTES, 'UTF-8') ?>">Ver perfil em destaque <?= iconSvg('arrow-right') ?></a>
            </div>

            <div class="professional-grid">
                <?php if ($featuredProfessionals === []): ?>
                    <div class="empty-state">
                        <div class="empty-state-inner">
                            <span class="empty-state-icon"><?= iconSvg('user') ?></span>
                            <h3>Nenhum profissional publicado ainda</h3>
                            <p>Os primeiros perfis aprovados aparecerão nesta área automaticamente.</p>
                            <a class="button button-primary" href="<?= htmlspecialchars(appUrl('/cadastro.php?tipo=profissional'), ENT_QUOTES, 'UTF-8') ?>">Cadastrar profissional</a>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($featuredProfessionals as $professional): ?>
                        <?php require __DIR__ . '/../app/views/partials/professional-card.php'; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="section" aria-labelledby="rated-title">
        <div class="container">
            <div class="section-header">
                <div>
                    <h2 id="rated-title">Mais bem avaliados</h2>
                    <p>Classificados pelas avaliações aprovadas dos moradores.</p>
                </div>
                <a class="section-link" href="<?= htmlspecialchars(appUrl('/profissionais.php?ordem=avaliacao'), ENT_QUOTES, 'UTF-8') ?>">Ordenar por avaliação <?= iconSvg('arrow-right') ?></a>
            </div>

            <div class="professional-grid">
                <?php if ($topProfessionals === []): ?>
                    <div class="empty-state">
                        <div class="empty-state-inner">
                            <span class="empty-state-icon"><?= iconSvg('star') ?></span>
                            <h3>Ainda não há avaliações aprovadas</h3>
                            <p>A classificação será preenchida conforme moradores avaliarem os profissionais.</p>
                        </div>
                    </div>
                <?php else: ?>
                    <?php foreach ($topProfessionals as $professional): ?>
                        <?php require __DIR__ . '/../app/views/partials/professional-card.php'; ?>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <section class="section section-alt" aria-labelledby="how-title">
        <div class="container">
            <h2 class="section-heading" id="how-title">Como funciona</h2>
            <div class="how-grid">
                <article class="how-card">
                    <span class="how-number">1</span>
                    <h3>Pesquise o serviço</h3>
                    <p>Escolha uma categoria ou descreva exatamente o que você precisa.</p>
                </article>
                <article class="how-card">
                    <span class="how-number">2</span>
                    <h3>Compare perfis</h3>
                    <p>Consulte a descrição, a região atendida, a avaliação e a disponibilidade.</p>
                </article>
                <article class="how-card">
                    <span class="how-number">3</span>
                    <h3>Converse pelo WhatsApp</h3>
                    <p>Inicie o contato com uma mensagem que identifica a origem da conversa.</p>
                </article>
            </div>
        </div>
    </section>

    <section class="trust-strip" aria-label="Compromissos da plataforma">
        <div class="container trust-grid">
            <div class="trust-item">
                <?= iconSvg('shield') ?>
                <span><strong>Perfis moderados</strong><span>Publicação após aprovação</span></span>
            </div>
            <div class="trust-item">
                <?= iconSvg('star') ?>
                <span><strong>Avaliações transparentes</strong><span>Notas aprovadas pela plataforma</span></span>
            </div>
            <div class="trust-item">
                <?= iconSvg('map-pin') ?>
                <span><strong>Atendimento local</strong><span>Profissionais da sua região</span></span>
            </div>
        </div>
    </section>

    <section class="cta-section" aria-labelledby="cta-title">
        <div class="container">
            <div class="cta-panel">
                <div class="cta-copy">
                    <h2 id="cta-title">É profissional e quer receber novos contatos?</h2>
                    <p>Crie seu perfil, informe seus serviços e aguarde a aprovação da plataforma.</p>
                </div>
                <a class="button button-light" href="<?= htmlspecialchars(appUrl('/cadastro.php?tipo=profissional'), ENT_QUOTES, 'UTF-8') ?>">Cadastrar meu serviço <?= iconSvg('arrow-right') ?></a>
            </div>
        </div>
    </section>
</main>

<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
