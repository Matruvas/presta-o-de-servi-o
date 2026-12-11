<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/public_data.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$category = null;
$professionals = [];
$pageNumber = max(1, filter_var($_GET['pagina'] ?? 1, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]) ?: 1);
$perPage = 12;
$totalResults = 0;
$totalPages = 1;

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare(
        "SELECT id, name, slug, description FROM categories
         WHERE slug = :slug AND status = 'active'"
    );
    $statement->execute(['slug' => $slug]);
    $category = $statement->fetch();

    if (is_array($category)) {
        $countStatement = $database->prepare(
            "SELECT COUNT(DISTINCT p.id)
             FROM professionals p
             INNER JOIN users public_user ON public_user.id = p.user_id
                 AND public_user.status = 'active' AND public_user.role = 'professional'
             INNER JOIN professional_categories pc ON pc.professional_id = p.id
             WHERE pc.category_id = :category_id
               AND p.status = 'approved' AND p.is_available = 1"
        );
        $countStatement->execute(['category_id' => $category['id']]);
        $totalResults = (int) $countStatement->fetchColumn();
        $totalPages = max(1, (int) ceil($totalResults / $perPage));
        $pageNumber = min($pageNumber, $totalPages);

        $listStatement = $database->prepare(
            "SELECT p.id, p.professional_name, p.slug, p.profile_photo,
                    p.description, p.neighborhood, p.city, p.whatsapp,
                    p.average_rating, p.review_count,
                    COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
             FROM professionals p
             INNER JOIN users public_user ON public_user.id = p.user_id
                 AND public_user.status = 'active' AND public_user.role = 'professional'
             INNER JOIN professional_categories selected_pc
               ON selected_pc.professional_id = p.id
              AND selected_pc.category_id = :category_id
             LEFT JOIN professional_categories pc ON pc.professional_id = p.id
             LEFT JOIN categories c ON c.id = pc.category_id
             WHERE p.status = 'approved' AND p.is_available = 1
             GROUP BY p.id
             ORDER BY p.is_featured DESC, p.average_rating DESC,
                      p.review_count DESC, p.professional_name ASC
             LIMIT :limit OFFSET :offset"
        );
        $listStatement->bindValue(':category_id', (int) $category['id'], PDO::PARAM_INT);
        $listStatement->bindValue(':limit', $perPage, PDO::PARAM_INT);
        $listStatement->bindValue(':offset', ($pageNumber - 1) * $perPage, PDO::PARAM_INT);
        $listStatement->execute();
        $professionals = $listStatement->fetchAll();
    }
} catch (Throwable $exception) {
    error_log('[categoria] ' . $exception->getMessage());
}

$categoryName = is_array($category) ? (string) $category['name'] : 'Categoria';
$pageTitle = $categoryName . ' | ' . $appConfig['name'];
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="section">
    <div class="container">
        <div class="section-header">
            <div>
                <h1 class="section-heading"><?= htmlspecialchars($categoryName, ENT_QUOTES, 'UTF-8') ?></h1>
                <?php if (is_array($category) && !empty($category['description'])): ?>
                    <p><?= htmlspecialchars((string) $category['description'], ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>
        </div>
        <?php if (!is_array($category)): ?>
            <div class="empty-state">
                <div class="empty-state-inner">
                    <span class="empty-state-icon"><?= iconSvg('tools') ?></span>
                    <h2>Categoria não encontrada</h2>
                    <p>Escolha uma categoria ativa ou consulte todos os profissionais.</p>
                    <a class="button button-primary" href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Ver todos os profissionais</a>
                </div>
            </div>
        <?php elseif ($professionals === []): ?>
            <div class="empty-state">
                <div class="empty-state-inner">
                    <span class="empty-state-icon"><?= iconSvg('tools') ?></span>
                    <h2>Nenhum profissional disponível</h2>
                    <p>Esta categoria ainda não possui perfis aprovados e ativos.</p>
                    <a class="button button-primary" href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Ver outras categorias</a>
                </div>
            </div>
        <?php else: ?>
            <p class="results-count"><?= $totalResults === 1 ? '1 profissional encontrado' : $totalResults . ' profissionais encontrados' ?></p>
            <div class="professional-grid" style="margin-top: 24px;">
                <?php foreach ($professionals as $professional): ?>
                    <?php require __DIR__ . '/../app/views/partials/professional-card.php'; ?>
                <?php endforeach; ?>
            </div>
            <?php if ($totalPages > 1): ?>
                <nav class="pagination" aria-label="Paginação da categoria">
                    <?php for ($pageLink = 1; $pageLink <= $totalPages; $pageLink++): ?>
                        <a class="<?= $pageLink === $pageNumber ? 'is-active' : '' ?>" href="<?= htmlspecialchars(appUrl('/categoria.php?' . http_build_query(['slug' => $slug, 'pagina' => $pageLink])), ENT_QUOTES, 'UTF-8') ?>" <?= $pageLink === $pageNumber ? 'aria-current="page"' : '' ?>><?= $pageLink ?></a>
                    <?php endfor; ?>
                </nav>
            <?php endif; ?>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
