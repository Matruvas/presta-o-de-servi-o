<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/icons.php';
require_once __DIR__ . '/../../app/helpers/public_data.php';
require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/services/professional_management.php';

$database = getDatabaseConnection();
$professionalId = filter_var($_GET['id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
if ($professionalId === false) {
    http_response_code(404);
    redirectTo('/admin/profissionais.php');
}

$errors = [];
$flash = consumeFlashMessage();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $action = professionalInputString($_POST, 'action');
        $reason = professionalInputString($_POST, 'reason');
        try {
            $database->beginTransaction();
            $currentStatement = $database->prepare(
                'SELECT status, suspended_from_status, rejection_reason, approved_at, approved_by
                 FROM professionals WHERE id = :professional_id FOR UPDATE'
            );
            $currentStatement->execute(['professional_id' => $professionalId]);
            $current = $currentStatement->fetch();
            if (!is_array($current)) {
                $database->rollBack();
                http_response_code(404);
                $errors['_form'] = 'Profissional não encontrado.';
            } else {
                $transition = professionalStatusTransition((string) $current['status'], $action, $reason);
                if ($transition['status'] === null) {
                    $database->rollBack();
                    $errors['_form'] = (string) $transition['reason'];
                } else {
                    $newStatus = $transition['status'] === 'restore'
                        ? ((string) ($current['suspended_from_status'] ?? 'pending'))
                        : (string) $transition['status'];
                    $suspendedFrom = $transition['status'] === 'blocked'
                        ? $transition['suspended_from_status']
                        : null;
                    $rejectionReason = professionalRejectionReasonAfterTransition(
                        isset($current['rejection_reason']) ? (string) $current['rejection_reason'] : null,
                        $action,
                        $newStatus,
                        $reason
                    );
                    $approvedAt = $newStatus === 'approved'
                        ? ($current['approved_at'] ?? gmdate('Y-m-d H:i:s'))
                        : ($newStatus === 'blocked' ? $current['approved_at'] : null);
                    $approvedBy = $newStatus === 'approved'
                        ? ($current['approved_by'] ?? $currentUser['id'])
                        : ($newStatus === 'blocked' ? $current['approved_by'] : null);
                    $update = $database->prepare(
                        'UPDATE professionals SET status = :status,
                            suspended_from_status = :suspended_from_status,
                            rejection_reason = :rejection_reason,
                            approved_at = :approved_at, approved_by = :approved_by,
                            updated_at = UTC_TIMESTAMP()
                         WHERE id = :professional_id'
                    );
                    $update->execute([
                        'status' => $newStatus,
                        'suspended_from_status' => $suspendedFrom,
                        'rejection_reason' => $rejectionReason,
                        'approved_at' => $approvedAt,
                        'approved_by' => $approvedBy,
                        'professional_id' => $professionalId,
                    ]);

                    $history = $database->prepare(
                        'INSERT INTO professional_status_history
                            (professional_id, admin_user_id, previous_status, new_status, reason)
                         VALUES (:professional_id, :admin_id, :previous_status, :new_status, :reason)'
                    );
                    $history->execute([
                        'professional_id' => $professionalId,
                        'admin_id' => $currentUser['id'],
                        'previous_status' => $current['status'],
                        'new_status' => $newStatus,
                        'reason' => $reason !== '' ? $reason : null,
                    ]);
                    recordProfessionalAdminAction($database, (int) $currentUser['id'], 'professional.' . $action, (int) $professionalId, [
                        'previous_status' => $current['status'],
                        'new_status' => $newStatus,
                        'reason' => $reason !== '' ? $reason : null,
                    ]);
                    $database->commit();
                    setFlashMessage('success', 'Situação do profissional atualizada.');
                    redirectTo('/admin/profissional.php?id=' . (int) $professionalId);
                }
            }
        } catch (Throwable $exception) {
            if ($database->inTransaction()) {
                $database->rollBack();
            }
            error_log('[admin profissional moderação] ' . $exception->getMessage());
            $errors['_form'] = 'Não foi possível registrar a alteração. Tente novamente.';
        }
    }
}

$statement = $database->prepare(
    "SELECT p.*, u.name AS account_name, u.email AS account_email, u.phone AS account_phone,
            (SELECT COALESCE(GROUP_CONCAT(c.name ORDER BY c.name SEPARATOR ', '), '')
             FROM professional_categories pc
             INNER JOIN categories c ON c.id = pc.category_id
             WHERE pc.professional_id = p.id) AS category_names
     FROM professionals p
     INNER JOIN users u ON u.id = p.user_id
     WHERE p.id = :professional_id
     LIMIT 1"
);
$statement->execute(['professional_id' => $professionalId]);
$professional = $statement->fetch();
if (!is_array($professional)) {
    http_response_code(404);
}

$services = $photos = $history = [];
if (is_array($professional)) {
    $servicesStatement = $database->prepare(
        'SELECT title, description, price_from, price_unit, billing_type, status
         FROM services WHERE professional_id = :professional_id ORDER BY title'
    );
    $servicesStatement->execute(['professional_id' => $professionalId]);
    $services = $servicesStatement->fetchAll();

    $photosStatement = $database->prepare(
        'SELECT file_path, alt_text FROM professional_photos
         WHERE professional_id = :professional_id ORDER BY sort_order, id'
    );
    $photosStatement->execute(['professional_id' => $professionalId]);
    $photos = $photosStatement->fetchAll();

    $historyStatement = $database->prepare(
        'SELECT h.previous_status, h.new_status, h.reason, h.created_at, u.name AS admin_name
         FROM professional_status_history h
         INNER JOIN users u ON u.id = h.admin_user_id
         WHERE h.professional_id = :professional_id
         ORDER BY h.created_at DESC, h.id DESC LIMIT 100'
    );
    $historyStatement->execute(['professional_id' => $professionalId]);
    $history = $historyStatement->fetchAll();
}

$statusLabels = ['pending' => 'Pendente', 'approved' => 'Aprovado', 'rejected' => 'Rejeitado', 'blocked' => 'Suspenso'];
$pageTitle = 'Detalhes do profissional | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
        <section class="panel-content">
            <div class="section-header"><div><p class="eyebrow">Administração</p><h1 class="section-heading">Detalhes do profissional</h1></div><a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/admin/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Voltar à lista</a></div>
            <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if (!is_array($professional)): ?>
                <div class="empty-state"><div class="empty-state-inner"><h2>Profissional não encontrado</h2><a class="button button-primary" href="<?= htmlspecialchars(appUrl('/admin/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Voltar à listagem</a></div></div>
            <?php else: ?>
                <?php
                $status = (string) $professional['status'];
                $profileImage = publicProfessionalPhoto($professional['profile_photo'] ?? null);
                ?>
                <article class="panel-card admin-professional-summary">
                    <?php if ($profileImage !== null): ?><img class="admin-profile-photo" src="<?= htmlspecialchars($profileImage, ENT_QUOTES, 'UTF-8') ?>" alt="Foto de <?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?>"><?php endif; ?>
                    <div><span class="status-badge status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES, 'UTF-8') ?></span>
                        <h2><?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars((string) $professional['city'], ENT_QUOTES, 'UTF-8') ?><?= $professional['state'] !== '' ? ' · ' . htmlspecialchars((string) $professional['state'], ENT_QUOTES, 'UTF-8') : '' ?></p>
                        <p><?= htmlspecialchars((string) ($professional['category_names'] ?: 'Sem categorias selecionadas'), ENT_QUOTES, 'UTF-8') ?></p>
                    </div>
                </article>
                <div class="admin-detail-grid">
                    <article class="panel-card"><h2>Dados de cadastro</h2><dl class="detail-list">
                        <dt>Nome da conta</dt><dd><?= htmlspecialchars((string) $professional['account_name'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>E-mail da conta (privado)</dt><dd><?= htmlspecialchars((string) $professional['account_email'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Telefone da conta</dt><dd><?= htmlspecialchars((string) ($professional['account_phone'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>E-mail de contato</dt><dd><?= htmlspecialchars((string) ($professional['contact_email'] ?? '—'), ENT_QUOTES, 'UTF-8') ?><?= (int) $professional['contact_email_public'] === 1 ? ' (público autorizado)' : ' (privado)' ?></dd>
                        <dt>WhatsApp</dt><dd><?= htmlspecialchars((string) $professional['whatsapp'], ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Telefone público</dt><dd><?= htmlspecialchars((string) ($professional['phone'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Bairro</dt><dd><?= htmlspecialchars((string) ($professional['neighborhood'] ?? '—'), ENT_QUOTES, 'UTF-8') ?></dd>
                        <dt>Regiões atendidas</dt><dd><?= nl2br(htmlspecialchars((string) ($professional['regions_served'] ?? '—'), ENT_QUOTES, 'UTF-8')) ?></dd>
                        <dt>Especialidades</dt><dd><?= nl2br(htmlspecialchars((string) ($professional['specialties'] ?? '—'), ENT_QUOTES, 'UTF-8')) ?></dd>
                        <dt>Horários</dt><dd><?= nl2br(htmlspecialchars((string) ($professional['business_hours'] ?? '—'), ENT_QUOTES, 'UTF-8')) ?></dd>
                        <dt>Cadastrado em</dt><dd><?= htmlspecialchars((string) $professional['created_at'], ENT_QUOTES, 'UTF-8') ?></dd>
                    </dl></article>
                    <article class="panel-card"><h2>Apresentação</h2><p><?= nl2br(htmlspecialchars((string) ($professional['description'] ?: 'Sem descrição.'), ENT_QUOTES, 'UTF-8')) ?></p>
                        <?php if (!empty($professional['rejection_reason'])): ?><div class="form-alert form-alert-error" style="margin-top:16px"><strong>Justificativa atual:</strong> <?= htmlspecialchars((string) $professional['rejection_reason'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
                    </article>
                </div>
                <article class="panel-card" style="margin-top:18px"><h2>Moderação</h2><p>Situação atual: <strong><?= htmlspecialchars($statusLabels[$status] ?? $status, ENT_QUOTES, 'UTF-8') ?></strong></p>
                    <div class="moderation-actions">
                        <?php if ($status !== 'approved' && $status !== 'blocked'): ?>
                            <form method="post" onsubmit="return confirm('Aprovar este perfil e permitir sua publicação?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="approve"><button class="button button-primary" type="submit">Aprovar profissional</button></form>
                        <?php endif; ?>
                        <?php if (in_array($status, ['pending', 'rejected'], true)): ?>
                            <form method="post" onsubmit="return confirm('Rejeitar este cadastro? A justificativa será registrada.')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="reject"><label>Justificativa da rejeição<textarea name="reason" maxlength="500" required rows="2"></textarea></label><button class="button button-danger" type="submit">Rejeitar cadastro</button></form>
                        <?php endif; ?>
                        <?php if ($status !== 'blocked'): ?>
                            <form method="post" onsubmit="return confirm('Suspender este perfil? Ele deixará de aparecer publicamente.')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="suspend"><label>Motivo da suspensão<textarea name="reason" maxlength="500" required rows="2"></textarea></label><button class="button button-danger" type="submit">Suspender perfil</button></form>
                        <?php else: ?>
                            <form method="post" onsubmit="return confirm('Reativar este perfil, restaurando o status anterior?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="reactivate"><button class="button button-primary" type="submit">Reativar e restaurar situação anterior</button></form>
                        <?php endif; ?>
                    </div>
                </article>
                <div class="admin-detail-grid" style="margin-top:18px">
                    <article class="panel-card"><h2>Serviços cadastrados</h2><?php if ($services === []): ?><p>Nenhum serviço.</p><?php else: ?><ul class="plain-list"><?php foreach ($services as $service): ?><li><strong><?= htmlspecialchars((string) $service['title'], ENT_QUOTES, 'UTF-8') ?></strong> · <?= htmlspecialchars((string) $service['status'], ENT_QUOTES, 'UTF-8') ?></li><?php endforeach; ?></ul><?php endif; ?></article>
                    <article class="panel-card"><h2>Portfólio</h2><?php if ($photos === []): ?><p>Nenhuma foto.</p><?php else: ?><div class="profile-gallery"><?php foreach ($photos as $photo): ?><?php $photoUrl = publicProfessionalPhoto((string) $photo['file_path']); ?><?php if ($photoUrl !== null): ?><figure><img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) ($photo['alt_text'] ?: 'Imagem do portfólio'), ENT_QUOTES, 'UTF-8') ?>" loading="lazy"></figure><?php endif; ?><?php endforeach; ?></div><?php endif; ?></article>
                </div>
                <article class="panel-card" style="margin-top:18px"><h2>Histórico administrativo</h2>
                    <?php if ($history === []): ?><p>Nenhuma alteração de status registrada após a implantação do histórico.</p><?php else: ?><div class="panel-table"><?php foreach ($history as $item): ?><article class="admin-row"><div><h3><?= htmlspecialchars($statusLabels[$item['previous_status']] ?? (string) $item['previous_status'], ENT_QUOTES, 'UTF-8') ?> → <?= htmlspecialchars($statusLabels[$item['new_status']] ?? (string) $item['new_status'], ENT_QUOTES, 'UTF-8') ?></h3><p><?= htmlspecialchars((string) ($item['reason'] ?? 'Sem justificativa adicional.'), ENT_QUOTES, 'UTF-8') ?></p></div><small><?= htmlspecialchars((string) $item['admin_name'], ENT_QUOTES, 'UTF-8') ?> · <?= htmlspecialchars((string) $item['created_at'], ENT_QUOTES, 'UTF-8') ?></small></article><?php endforeach; ?></div><?php endif; ?>
                </article>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
