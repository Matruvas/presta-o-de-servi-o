<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/icons.php';

$database = getDatabaseConnection();
$counts = [
    'users' => 0,
    'professionals' => 0,
    'pending' => 0,
    'reviews' => 0,
];
foreach ([
    'users' => 'SELECT COUNT(*) FROM users',
    'professionals' => 'SELECT COUNT(*) FROM professionals',
    'pending' => "SELECT COUNT(*) FROM professionals WHERE status = 'pending'",
    'reviews' => 'SELECT COUNT(*) FROM reviews',
] as $key => $sql) {
    $counts[$key] = (int) $database->query($sql)->fetchColumn();
}

$pageTitle = 'Administração | ' . $appConfig['name'];
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <aside class="panel-sidebar-nav"><p>Administração</p><nav>
            <a href="<?= htmlspecialchars(appUrl('/admin/index.php'), ENT_QUOTES, 'UTF-8') ?>">Dashboard</a>
            <a href="<?= htmlspecialchars(appUrl('/admin/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Profissionais</a>
            <a href="<?= htmlspecialchars(appUrl('/admin/usuarios.php'), ENT_QUOTES, 'UTF-8') ?>">Usuários</a>
            <a href="<?= htmlspecialchars(appUrl('/admin/categorias.php'), ENT_QUOTES, 'UTF-8') ?>">Categorias</a>
            <a href="<?= htmlspecialchars(appUrl('/admin/avaliacoes.php'), ENT_QUOTES, 'UTF-8') ?>">Avaliações</a>
            <a href="<?= htmlspecialchars(appUrl('/admin/configuracoes.php'), ENT_QUOTES, 'UTF-8') ?>">Configurações</a>
        </nav></aside>
        <section class="panel-content">
            <div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Dashboard</h1></div></div>
            <div class="panel-stats">
                <article><span><?= iconSvg('user') ?></span><div><strong><?= $counts['users'] ?></strong><small>Usuários</small></div></article>
                <article><span><?= iconSvg('tools') ?></span><div><strong><?= $counts['professionals'] ?></strong><small>Profissionais</small></div></article>
                <article><span><?= iconSvg('clock') ?></span><div><strong><?= $counts['pending'] ?></strong><small>Pendentes</small></div></article>
                <article><span><?= iconSvg('star') ?></span><div><strong><?= $counts['reviews'] ?></strong><small>Avaliações</small></div></article>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
