<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional'], true);

require_once __DIR__ . '/../../app/helpers/icons.php';

$database = getDatabaseConnection();
$professionalStatement = $database->prepare(
    'SELECT id, professional_name, status, average_rating, review_count, is_available
     FROM professionals WHERE user_id = :user_id'
);
$professionalStatement->execute(['user_id' => $currentUser['id']]);
$professional = $professionalStatement->fetch() ?: [];

$dashboard = [
    'services' => 0,
    'reviews' => 0,
];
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
            </div>
            <div class="panel-card">
                <h2>Status do perfil</h2>
                <?php
                $statusLabels = ['pending' => 'Aguardando aprovação', 'approved' => 'Aprovado', 'rejected' => 'Rejeitado', 'blocked' => 'Bloqueado'];
                $status = (string) ($professional['status'] ?? 'pending');
                ?>
                <p class="status-badge status-<?= htmlspecialchars($status, ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($statusLabels[$status] ?? 'Aguardando aprovação', ENT_QUOTES, 'UTF-8') ?></p>
                <p>Complete o perfil e os serviços. A publicação pública só ocorre após aprovação administrativa.</p>
                <a class="button button-primary" href="/painel/perfil.php">Editar perfil</a>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
