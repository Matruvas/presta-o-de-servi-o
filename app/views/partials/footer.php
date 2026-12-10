<footer class="site-footer">
    <div class="container footer-grid">
        <div class="footer-brand">
            <a class="brand brand-light" href="/" aria-label="Página inicial">
                <span class="brand-mark" aria-hidden="true"><span></span><span></span><span></span></span>
                <span class="brand-name"><?= htmlspecialchars($appConfig['name'], ENT_QUOTES, 'UTF-8') ?></span>
            </a>
            <p>Conectando moradores a profissionais locais confiáveis.</p>
        </div>
        <div>
            <h2>Explorar</h2>
            <a href="/profissionais.php">Profissionais</a>
            <a href="/#categorias">Categorias</a>
            <a href="/cadastro.php?tipo=profissional">Cadastrar serviço</a>
        </div>
        <div>
            <h2>Para profissionais</h2>
            <a href="/cadastro.php?tipo=profissional">Criar perfil</a>
            <a href="/login.php">Acessar painel</a>
        </div>
        <div>
            <h2>Informações</h2>
            <a href="/login.php">Área administrativa</a>
        </div>
    </div>
    <div class="container footer-bottom">
        <p>&copy; <?= date('Y') ?> <?= htmlspecialchars($appConfig['name'], ENT_QUOTES, 'UTF-8') ?>. Todos os direitos reservados.</p>
    </div>
</footer>

<script src="/assets/js/app.js" defer></script>
</body>
</html>
