<aside class="panel-sidebar-nav">
    <p>Painel profissional</p>
    <nav aria-label="Navegação do painel profissional">
        <a href="<?= htmlspecialchars(appUrl('/painel/index.php'), ENT_QUOTES, 'UTF-8') ?>">Visão geral</a>
        <a href="<?= htmlspecialchars(appUrl('/painel/perfil.php'), ENT_QUOTES, 'UTF-8') ?>">Meu perfil</a>
        <a href="<?= htmlspecialchars(appUrl('/painel/perfil.php#categorias'), ENT_QUOTES, 'UTF-8') ?>">Categorias e especialidades</a>
        <a href="<?= htmlspecialchars(appUrl('/painel/servicos.php'), ENT_QUOTES, 'UTF-8') ?>">Serviços</a>
        <a href="<?= htmlspecialchars(appUrl('/painel/portfolio.php'), ENT_QUOTES, 'UTF-8') ?>">Portfólio</a>
        <a href="<?= htmlspecialchars(appUrl('/painel/avaliacoes.php'), ENT_QUOTES, 'UTF-8') ?>">Avaliações</a>
    </nav>
</aside>
