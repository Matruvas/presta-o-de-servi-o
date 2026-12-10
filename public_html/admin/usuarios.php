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
        $userId = max(0, (int) ($_POST['user_id'] ?? 0));
        $action = (string) ($_POST['action'] ?? '');
        if ($userId === 0 || $userId === (int) $currentUser['id'] || !in_array($action, ['block', 'unblock'], true)) {
            $errors['_form'] = 'Não foi possível alterar este usuário.';
        } else {
            $update = $database->prepare('UPDATE users SET status = :status, auth_version = auth_version + 1, updated_at = UTC_TIMESTAMP() WHERE id = :user_id');
            $update->execute(['status' => $action === 'block' ? 'blocked' : 'active', 'user_id' => $userId]);
            setFlashMessage('success', 'Status do usuário atualizado.');
            redirectTo('/admin/usuarios.php');
        }
    }
}
$users = $database->query(
    'SELECT id, name, email, phone, role, status, created_at FROM users ORDER BY created_at DESC'
)->fetchAll();
$pageTitle = 'Usuários | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page"><div class="container panel-layout">
    <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
    <section class="panel-content">
        <div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Usuários</h1></div></div>
        <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <div class="admin-table">
            <?php foreach ($users as $user): ?>
                <article class="admin-row"><div><h2><?= htmlspecialchars((string) $user['name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars((string) $user['email'], ENT_QUOTES, 'UTF-8') ?></p><small><?= htmlspecialchars((string) $user['role'], ENT_QUOTES, 'UTF-8') ?></small></div><span class="status-badge status-<?= htmlspecialchars((string) $user['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $user['status'], ENT_QUOTES, 'UTF-8') ?></span>
                    <?php if ((int) $user['id'] !== (int) $currentUser['id']): ?>
                        <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="user_id" value="<?= (int) $user['id'] ?>"><input type="hidden" name="action" value="<?= $user['status'] === 'blocked' ? 'unblock' : 'block' ?>"><button class="button <?= $user['status'] === 'blocked' ? 'button-ghost' : 'button-danger' ?>" type="submit"><?= $user['status'] === 'blocked' ? 'Desbloquear' : 'Bloquear' ?></button></form>
                    <?php endif; ?>
                </article>
            <?php endforeach; ?>
        </div>
    </section>
</div></main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
