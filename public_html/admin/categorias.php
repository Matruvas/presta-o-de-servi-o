<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/security.php';
$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $categoryId = max(0, (int) ($_POST['category_id'] ?? 0));
        if ($action === 'toggle' && $categoryId > 0) {
            $database->prepare(
                "UPDATE categories SET status = IF(status = 'active', 'inactive', 'active'),
                 updated_at = UTC_TIMESTAMP() WHERE id = :category_id"
            )->execute(['category_id' => $categoryId]);
            setFlashMessage('success', 'Status da categoria atualizado.');
            redirectTo('/admin/categorias.php');
        } elseif ($action === 'save') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
            $slug = trim(is_string($slug) ? $slug : '', '-');
            if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 100 || $slug === '') {
                $errors['_form'] = 'Informe nome e slug válidos.';
            } else {
                try {
                    if ($categoryId > 0) {
                        $database->prepare(
                            'UPDATE categories SET name = :name, slug = :slug, description = :description,
                             icon = :icon, updated_at = UTC_TIMESTAMP() WHERE id = :category_id'
                        )->execute([
                            'name' => $name,
                            'slug' => $slug,
                            'description' => trim((string) ($_POST['description'] ?? '')),
                            'icon' => trim((string) ($_POST['icon'] ?? '')),
                            'category_id' => $categoryId,
                        ]);
                    } else {
                        $database->prepare(
                            'INSERT INTO categories (name, slug, description, icon, status, sort_order, created_at, updated_at)
                             VALUES (:name, :slug, :description, :icon, \'active\', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
                        )->execute([
                            'name' => $name,
                            'slug' => $slug,
                            'description' => trim((string) ($_POST['description'] ?? '')),
                            'icon' => trim((string) ($_POST['icon'] ?? '')),
                        ]);
                    }
                    setFlashMessage('success', 'Categoria salva.');
                    redirectTo('/admin/categorias.php');
                } catch (PDOException $exception) {
                    $errors['_form'] = 'Já existe uma categoria com este nome ou slug.';
                }
            }
        }
    }
}
$categories = $database->query(
    'SELECT id, name, slug, description, icon, status, sort_order FROM categories ORDER BY sort_order, name'
)->fetchAll();
$pageTitle = 'Categorias | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page"><div class="container panel-layout">
    <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
    <section class="panel-content">
        <div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Categorias</h1></div></div>
        <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <form class="panel-form" method="post">
            <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="save">
            <div class="panel-form-grid"><label>Nome<input name="name" maxlength="100" required></label><label>Slug<input name="slug" maxlength="120" required></label></div>
            <div class="panel-form-grid"><label>Descrição<input name="description" maxlength="255"></label><label>Ícone<input name="icon" maxlength="80" placeholder="tools"></label></div>
            <button class="button button-primary" type="submit">Adicionar categoria</button>
        </form>
        <div class="admin-table" style="margin-top:18px;">
            <?php foreach ($categories as $category): ?>
                <article class="admin-row"><div><h2><?= htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars((string) $category['slug'], ENT_QUOTES, 'UTF-8') ?></p></div><span class="status-badge"><?= htmlspecialchars((string) $category['status'], ENT_QUOTES, 'UTF-8') ?></span><form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="category_id" value="<?= (int) $category['id'] ?>"><button class="button button-ghost" type="submit"><?= $category['status'] === 'active' ? 'Desativar' : 'Ativar' ?></button></form></article>
            <?php endforeach; ?>
        </div>
    </section>
</div></main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
