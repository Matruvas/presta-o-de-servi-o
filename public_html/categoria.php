<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$category = null;

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare(
        "SELECT id, name, slug, description FROM categories
         WHERE slug = :slug AND status = 'active'"
    );
    $statement->execute(['slug' => $slug]);
    $category = $statement->fetch();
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
        <div class="empty-state">
            <div class="empty-state-inner">
                <span class="empty-state-icon"><?= iconSvg('tools') ?></span>
                <h3>Profissionais desta categoria</h3>
                <p>Os perfis aprovados aparecerão aqui em breve.</p>
                <a class="button button-primary" href="/profissionais.php<?= $slug !== '' ? '?categoria=' . urlencode($slug) : '' ?>">Ver busca completa</a>
            </div>
        </div>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
