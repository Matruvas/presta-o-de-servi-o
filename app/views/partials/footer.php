<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="<?= htmlspecialchars(appUrl('/'), ENT_QUOTES, 'UTF-8') ?>" aria-label="Página inicial">
                <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
                <span class="brand-name"><?= htmlspecialchars($appConfig['name'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <p>Conectando moradores a profissionais locais confiáveis.</p>
        </div>
        <div>
            <h2>Explorar</h2>
            <a href="<?= htmlspecialchars(appUrl('/profissionais.php'), ENT_QUOTES, 'UTF-8') ?>">Profissionais</a>
            <a href="<?= htmlspecialchars(appUrl('/#categorias'), ENT_QUOTES, 'UTF-8') ?>">Categorias</a>
            <a href="<?= htmlspecialchars(appUrl('/cadastro.php?tipo=profissional'), ENT_QUOTES, 'UTF-8') ?>">Cadastrar serviço</a>
        </div>
        <div>
            <h2>Para profissionais</h2>
            <a href="<?= htmlspecialchars(appUrl('/cadastro.php?tipo=profissional'), ENT_QUOTES, 'UTF-8') ?>">Criar perfil</a>
            <a href="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>">Acessar painel</a>
        </div>
        <div>
            <h2>Informações</h2>
            <a href="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>">Área administrativa</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($appConfig['name'], ENT_QUOTES, 'UTF-8') ?>. Todos os direitos reservados.</p>
    </div>
</footer>

<script src="<?= htmlspecialchars(appUrl('/assets/js/app.js'), ENT_QUOTES, 'UTF-8') ?>" defer></script>
</body>
</html>
