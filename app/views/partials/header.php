<?php
$currentPage = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
require_once __DIR__ . '/../../helpers/security.php';
$loggedInUser = $_SESSION['auth'] ?? null;
?>
<header class="site-header" data-header>
    <div class="container header-inner">
        <a class="brand" href="<?= htmlspecialchars(appUrl('/'), ENT_QUOTES, 'UTF-8') ?>" aria-label="<?= htmlspecialchars($appConfig['name'], ENT_QUOTES, 'UTF-8') ?> — Página inicial">
            <span class="brand-mark" aria-hidden="true">
                <span></span><span></span><span></span>
            </span>
            <span class="brand-name"><?= htmlspecialchars($appConfig['name'], ENT_QUOTES, 'UTF-8') ?></span>
        </a>

        <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="primary-navigation" data-nav-toggle>
            <span class="sr-only">Abrir menu</span>
            <?= iconSvg('menu', 'icon nav-toggle-icon') ?>
            <?= iconSvg('close', 'icon nav-close-icon') ?>
        </button>

        <nav class="primary-nav" id="primary-navigation" aria-label="Navegação principal" data-nav>
            <a class="<?= $currentPage === 'profissionais.php' ? 'is-active' : '' ?>" href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Encontrar profissional</a>
            <a href="<?= htmlspecialchars(appUrl('/#categorias'), ENT_QUOTES, 'UTF-8') ?>">Categorias</a>
            <a href="<?= htmlspecialchars(appUrl('/cadastro.php?tipo=profissional'), ENT_QUOTES, 'UTF-8') ?>">Sou profissional</a>
            <div class="mobile-nav-actions">
                <?php if (is_array($loggedInUser)): ?>
                    <a class="button button-ghost" href="<?= htmlspecialchars(appUrl($loggedInUser['role'] === 'admin' ? '/admin/index.php' : ($loggedInUser['role'] === 'professional' ? '/painel/index.php' : '/')), ENT_QUOTES, 'UTF-8') ?>">Minha conta</a>
                    <form action="<?= htmlspecialchars(appUrl('/logout.php'), ENT_QUOTES, 'UTF-8') ?>" method="post">
                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                        <button class="button button-primary" type="submit">Sair</button>
                    </form>
                <?php else: ?>
                    <a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>">Entrar</a>
                    <a class="button button-primary" href="<?= htmlspecialchars(appUrl('/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>">Criar conta</a>
                <?php endif; ?>
            </div>
        </nav>

        <div class="header-actions">
            <?php if (is_array($loggedInUser)): ?>
                <a class="button button-ghost" href="<?= htmlspecialchars(appUrl($loggedInUser['role'] === 'admin' ? '/admin/index.php' : ($loggedInUser['role'] === 'professional' ? '/painel/index.php' : '/')), ENT_QUOTES, 'UTF-8') ?>">
                    <?= htmlspecialchars((string) ($loggedInUser['name'] ?? 'Minha conta'), ENT_QUOTES, 'UTF-8') ?>
                </a>
                <form action="<?= htmlspecialchars(appUrl('/logout.php'), ENT_QUOTES, 'UTF-8') ?>" method="post">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <button class="button button-primary button-small" type="submit">Sair</button>
                </form>
            <?php else: ?>
                <a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>">Entrar</a>
                <a class="button button-primary button-small" href="<?= htmlspecialchars(appUrl('/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>">Criar conta</a>
            <?php endif; ?>
        </div>
    </div>
</header>
