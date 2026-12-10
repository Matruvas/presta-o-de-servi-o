<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';

$query = trim((string) ($_GET['q'] ?? ''));
$neighborhood = trim((string) ($_GET['bairro'] ?? ''));
$categorySlug = trim((string) ($_GET['categoria'] ?? ''));
$professionals = [];
$categories = [];

try {
    $database = getDatabaseConnection();

    $categories = $database->query(
        "SELECT id, name, slug FROM categories WHERE status = 'active' ORDER BY sort_order, name"
    )->fetchAll();

    $sql = "SELECT p.id, p.professional_name, p.slug, p.neighborhood, p.city,
                   p.average_rating, p.review_count,
                   COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
            FROM professionals p
            LEFT JOIN professional_categories pc ON pc.professional_id = p.id
            LEFT JOIN categories c ON c.id = pc.category_id
            WHERE p.status = 'approved' AND p.is_available = 1";
    $parameters = [];

    if ($query !== '') {
        $sql .= " AND (p.professional_name LIKE :query OR p.description LIKE :query
                  OR c.name LIKE :query)";
        $parameters['query'] = '%' . $query . '%';
    }

    if ($neighborhood !== '') {
        $sql .= " AND p.neighborhood LIKE :neighborhood";
        $parameters['neighborhood'] = '%' . $neighborhood . '%';
    }

    if ($categorySlug !== '') {
        $sql .= " AND EXISTS (
            SELECT 1 FROM professional_categories pc_filter
            INNER JOIN categories cf ON cf.id = pc_filter.category_id
            WHERE pc_filter.professional_id = p.id AND cf.slug = :category_slug
        )";
        $parameters['category_slug'] = $categorySlug;
    }

    $sql .= " GROUP BY p.id
              ORDER BY p.average_rating DESC, p.review_count DESC, p.professional_name ASC";

    $statement = $database->prepare($sql);
    $statement->execute($parameters);
    $professionals = $statement->fetchAll();
} catch (Throwable $exception) {
    error_log('[profissionais] ' . $exception->getMessage());
}

$pageTitle = 'Encontrar profissionais | ' . $appConfig['name'];
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-heading">Encontrar profissionais</h1>
                <p>Use os filtros para localizar serviços em sua região.</p>
            </div>
        </div>

        <form class="search-panel" action="/profissionais.php" method="get" role="search">
            <label class="search-field">
                <span class="sr-only">Nome ou serviço</span>
                <?= iconSvg('search') ?>
                <input type="search" name="q" value="<?= htmlspecialchars($query, ENT_QUOTES, 'UTF-8') ?>" placeholder="Nome ou serviço">
            </label>
            <label class="search-field search-field-location">
                <span class="sr-only">Bairro</span>
                <?= iconSvg('map-pin') ?>
                <input type="text" name="bairro" value="<?= htmlspecialchars($neighborhood, ENT_QUOTES, 'UTF-8') ?>" placeholder="Seu bairro">
            </label>
            <button class="search-submit" type="submit" aria-label="Pesquisar"><?= iconSvg('arrow-right') ?></button>
        </form>

        <div class="professional-grid" style="margin-top: 30px;">
            <?php if ($professionals === []): ?>
                <div class="empty-state">
                    <div class="empty-state-inner">
                        <span class="empty-state-icon"><?= iconSvg('search') ?></span>
                        <h3>Nenhum profissional encontrado</h3>
                        <p>Amplie os filtros ou aguarde novos perfis aprovados pela plataforma.</p>
                    </div>
                </div>
            <?php else: ?>
                <?php foreach ($professionals as $professional): ?>
                    <?php require __DIR__ . '/../app/views/partials/professional-card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
