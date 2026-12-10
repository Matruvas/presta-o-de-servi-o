<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/helpers/icons.php';

$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $professionalId = max(0, (int) ($_POST['professional_id'] ?? 0));
        $action = (string) ($_POST['action'] ?? '');
        $status = match ($action) {
            'approve' => 'approved',
            'reject' => 'rejected',
            'block' => 'blocked',
            'unblock' => 'approved',
            default => null,
        };
        if ($professionalId === 0 || $status === null) {
            $errors['_form'] = 'Operação inválida.';
        } else {
            $update = $database->prepare(
                "UPDATE professionals
                 SET status = :status,
                     approved_at = CASE WHEN :status = 'approved' THEN UTC_TIMESTAMP() ELSE approved_at END,
                     approved_by = CASE WHEN :status = 'approved' THEN :admin_id ELSE approved_by END,
                     rejection_reason = CASE WHEN :status = 'rejected' THEN :reason ELSE rejection_reason END,
                     updated_at = UTC_TIMESTAMP()
                 WHERE id = :professional_id"
            );
            $update->execute([
                'status' => $status,
                'admin_id' => $currentUser['id'],
                'reason' => trim((string) ($_POST['reason'] ?? '')),
                'professional_id' => $professionalId,
            ]);
            setFlashMessage('success', 'Status do profissional atualizado.');
            redirectTo('/admin/profissionais.php');
        }
    }
}

$professionals = $database->query(
    "SELECT p.id, p.professional_name, p.city, p.state, p.status, p.is_featured,
            p.average_rating, p.review_count, p.created_at, u.email, u.phone
     FROM professionals p
     INNER JOIN users u ON u.id = p.user_id
     ORDER BY FIELD(p.status, 'pending', 'approved', 'rejected', 'blocked'),
              p.created_at DESC"
)->fetchAll();

$pageTitle = 'Profissionais | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page"><div class="container panel-layout">
    <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
    <section class="panel-content">
        <div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Profissionais</h1></div></div>
        <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
        <?php if ($professionals === []): ?>
            <div class="empty-state"><div class="empty-state-inner"><h2>Nenhum profissional cadastrado</h2></div></div>
        <?php else: ?>
            <div class="admin-table">
                <?php foreach ($professionals as $professional): ?>
                    <article class="admin-row">
                        <div><h2><?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?></h2><p><?= htmlspecialchars((string) $professional['city'], ENT_QUOTES, 'UTF-8') ?><?= $professional['state'] ? ' - ' . htmlspecialchars((string) $professional['state'], ENT_QUOTES, 'UTF-8') : '' ?></p><small><?= htmlspecialchars((string) $professional['email'], ENT_QUOTES, 'UTF-8') ?></small></div>
                        <span class="status-badge status-<?= htmlspecialchars((string) $professional['status'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars((string) $professional['status'], ENT_QUOTES, 'UTF-8') ?></span>
                        <div class="row-actions">
                            <?php if ($professional['status'] !== 'approved'): ?>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="approve"><input type="hidden" name="professional_id" value="<?= (int) $professional['id'] ?>"><button class="button button-primary" type="submit">Aprovar</button></form>
                            <?php endif; ?>
                            <?php if ($professional['status'] !== 'blocked'): ?>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="block"><input type="hidden" name="professional_id" value="<?= (int) $professional['id'] ?>"><button class="button button-danger" type="submit">Bloquear</button></form>
                            <?php else: ?>
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="unblock"><input type="hidden" name="professional_id" value="<?= (int) $professional['id'] ?>"><button class="button button-ghost" type="submit">Desbloquear</button></form>
                            <?php endif; ?>
                        </div>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
</div></main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
