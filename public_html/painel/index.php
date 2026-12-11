<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional']);

require_once __DIR__ . '/../../app/helpers/icons.php';

$database = getDatabaseConnection();
$professionalStatement = $database->prepare(
    'SELECT id, professional_name, slug, status, average_rating, review_count, is_available,
            rejection_reason, profile_photo, approved_at
     FROM professionals WHERE user_id = :user_id'
);
$professionalStatement->execute(['user_id' => $currentUser['id']]);
$professional = $professionalStatement->fetch() ?: [];

$dashboard = [
    'services' => 0,
    'reviews' => 0,
    'photos' => 0,
    'categories' => 0,
    'contacts' => 0,
];
$suspensionReason = null;
if (is_array($professional) && isset($professional['id'])) {
    $statement = $database->prepare(
        "SELECT COUNT(*) FROM services
         WHERE professional_id = :professional_id AND status = 'active'"
    );
    $statement->execute(['professional_id' => $professional['id']]);
    $dashboard['services'] = (int) $statement->fetchColumn();

    $statement = $database->prepare(
        "SELECT COUNT(*) FROM reviews
         WHERE professional_id = :professional_id AND status = 'approved'"
    );
    $statement->execute(['professional_id' => $professional['id']]);
    $dashboard['reviews'] = (int) $statement->fetchColumn();

    foreach ([
        'photos' => 'SELECT COUNT(*) FROM professional_photos WHERE professional_id = :professional_id',
        'categories' => 'SELECT COUNT(*) FROM professional_categories WHERE professional_id = :professional_id',
        'contacts' => 'SELECT COUNT(*) FROM contact_events WHERE professional_id = :professional_id',
    ] as $key => $sql) {
        $statement = $database->prepare($sql);
        $statement->execute(['professional_id' => $professional['id']]);
        $dashboard[$key] = (int) $statement->fetchColumn();
    }

    $categoryStatement = $database->prepare(
        'SELECT c.name FROM professional_categories pc
         INNER JOIN categories c ON c.id = pc.category_id
         WHERE pc.professional_id = :professional_id AND c.status = \'active\'
         ORDER BY c.name'
    );
    $categoryStatement->execute(['professional_id' => $professional['id']]);
    $professionalCategories = $categoryStatement->fetchAll(PDO::FETCH_COLUMN);
    if (($professional['status'] ?? '') === 'blocked') {
        $reasonStatement = $database->prepare(
            "SELECT reason FROM professional_status_history
             WHERE professional_id = :professional_id AND new_status = 'blocked'
             ORDER BY created_at DESC, id DESC LIMIT 1"
        );
        $reasonStatement->execute(['professional_id' => $professional['id']]);
        $suspensionReason = $reasonStatement->fetchColumn() ?: null;
    }
} else {
    $professionalCategories = [];
}

$pageTitle = 'Painel profissional | ' . $appConfig['name'];
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <?php require __DIR__ . '/../../app/views/partials/panel-nav.php'; ?>
        <section class="panel-content">
            <div class="section-header">
                <div>
                    <p class="eyebrow">Painel profissional</p>
                    <h1 class="section-heading">Olá, <?= htmlspecialchars((string) ($professional['professional_name'] ?? $currentUser['name']), ENT_QUOTES, 'UTF-8') ?></h1>
                </div>
            </div>
            <div class="panel-stats">
                <article><span><?= iconSvg('tools') ?></span><div><strong><?= $dashboard['services'] ?></strong><small>Serviços ativos</small></div></article>
                <article><span><?= iconSvg('star') ?></span><div><strong><?= $dashboard['reviews'] ?></strong><small>Avaliações aprovadas</small></div></article>
                <article><span><?= iconSvg('shield') ?></span><div><strong><?= number_format((float) ($professional['average_rating'] ?? 0), 1, ',', '.') ?></strong><small>Nota média</small></div></article>
                <article><span><?= iconSvg('user') ?></span><div><strong><?= $dashboard['categories'] ?></strong><small>Categorias</small></div></article>
                <article><span><?= iconSvg('image') ?></span><div><strong><?= $dashboard['photos'] ?></strong><small>Fotos no portfólio</small></div></article>
                <article><span><?= iconSvg('whatsapp') ?></span><div><strong><?= $dashboard['contacts'] ?></strong><small>Contatos registrados</small></div></article>
            </div>
            <div class="panel-card">
                <h2>Status do perfil</h2>
                <?php
                $statusLabels = ['pending' => 'Aguardando aprovação', 'approved' => 'Aprovado', 'rejected' => 'Rejeitado', 'blocked' => 'Bloqueado'];
                $status = (string) ($professional['status'] ?? 'pending');
                ?>
                <p class="status-badge status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$status] ?? 'Aguardando aprovação', ENT_QUOTES, 'UTF-8') ?></p>
                <?php if ($status === 'rejected' && !empty($professional['rejection_reason'])): ?>
                    <div class="form-alert form-alert-error"><strong>Justificativa:</strong> <?= htmlspecialchars((string) $professional['rejection_reason'], ENT_QUOTES, 'UTF-8') ?></div>
                <?php elseif ($status === 'blocked'): ?>
                    <div class="form-alert form-alert-error"><strong>Seu perfil está suspenso</strong> e não aparece publicamente.<?= $suspensionReason !== null ? ' Motivo: ' . htmlspecialchars((string) $suspensionReason, ENT_QUOTES, 'UTF-8') : '' ?> Entre em contato com a administração para receber orientações.</div>
                <?php else: ?>
                    <p>Complete seu perfil, informe serviços e mantenha seus dados atualizados. A publicação pública só ocorre após aprovação administrativa.</p>
                <?php endif; ?>
                <?php if ($professionalCategories !== []): ?><p><strong>Categorias:</strong> <?= htmlspecialchars(implode(', ', $professionalCategories), ENT_QUOTES, 'UTF-8') ?></p><?php else: ?><p class="profile-muted">Nenhuma categoria selecionada.</p><?php endif; ?>
                <a class="button button-primary" href="<?= htmlspecialchars(appUrl('/painel/perfil.php'), ENT_QUOTES, 'UTF-8') ?>">Editar perfil</a>
                <a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/painel/servicos.php'), ENT_QUOTES, 'UTF-8') ?>">Gerenciar serviços</a>
                <a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/painel/portfolio.php'), ENT_QUOTES, 'UTF-8') ?>">Gerenciar portfólio</a>
                <?php if ($status === 'approved' && (int) $professional['is_available'] === 1): ?><a class="section-link" href="<?= htmlspecialchars(appUrl('/profissional.php?slug=' . urlencode((string) ($professional['slug'] ?? ''))), ENT_QUOTES, 'UTF-8') ?>">Visualizar perfil público <?= iconSvg('arrow-right') ?></a><?php endif; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
