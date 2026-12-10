<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';

$slug = trim((string) ($_GET['slug'] ?? ''));
$professional = null;

try {
    $database = getDatabaseConnection();
    $statement = $database->prepare(
        "SELECT p.*, COALESCE(GROUP_CONCAT(DISTINCT c.name SEPARATOR ', '), '') AS category_names
         FROM professionals p
         LEFT JOIN professional_categories pc ON pc.professional_id = p.id
         LEFT JOIN categories c ON c.id = pc.category_id
         WHERE p.slug = :slug AND p.status = 'approved'
         GROUP BY p.id"
    );
    $statement->execute(['slug' => $slug]);
    $professional = $statement->fetch();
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
                    <a class="button button-primary" href="/profissionais.php">Encontrar profissionais</a>
                </div>
            </div>
        <?php else: ?>
            <div class="section-header">
                <div>
                    <h1 class="section-heading"><?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?></h1>
                    <?php if (!empty($professional['category_names'])): ?>
                        <p><?= htmlspecialchars((string) $professional['category_names'], ENT_QUOTES, 'UTF-8') ?></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
