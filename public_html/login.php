<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/services/auth_service.php';

$errors = [];
$email = normalizeEmail((string) ($_POST['email'] ?? ''));
$flash = consumeFlashMessage();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        try {
            $result = authenticateUser(
                getDatabaseConnection(),
                $email,
                (string) ($_POST['password'] ?? '')
            );

            if ($result['success']) {
                establishAuthenticatedSession($result['user']);
                redirectTo(roleHome((string) $result['user']['role']));
            }

            $errors['_form'] = $result['limited']
                ? 'Muitas tentativas. Aguarde 15 minutos antes de tentar novamente.'
                : 'E-mail ou senha inválidos.';
        } catch (Throwable $exception) {
            error_log('[login] ' . $exception->getMessage());
            http_response_code(503);
            $errors['_form'] = 'Não foi possível autenticar agora. Tente novamente mais tarde.';
        }
    }
}

$pageTitle = 'Entrar | ' . $appConfig['name'];
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="auth-page">
    <div class="auth-container auth-container-narrow">
        <section class="auth-card" aria-labelledby="login-title">
            <div class="auth-heading">
                <span class="auth-icon"><?= iconSvg('shield') ?></span>
                <p class="eyebrow">Bem-vindo de volta</p>
                <h1 id="login-title">Acesse sua conta</h1>
                <p>Entre para continuar na plataforma.</p>
            </div>

            <?php if ($flash !== null): ?>
                <div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (isset($errors['_form'])): ?>
                <div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>" data-auth-form>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="login-email">E-mail</label>
                <input id="login-email" name="email" type="email" autocomplete="username" maxlength="190" required value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>">

                <div class="label-row">
                    <label for="login-password">Senha</label>
                    <a href="<?= htmlspecialchars(appUrl('/recuperar-senha.php'), ENT_QUOTES, 'UTF-8') ?>">Esqueci minha senha</a>
                </div>
                <input id="login-password" name="password" type="password" autocomplete="current-password" required>

                <button class="button button-primary auth-submit" type="submit">Entrar</button>
            </form>
            <p class="auth-bottom">Ainda não tem conta? <a href="<?= htmlspecialchars(appUrl('/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>">Criar conta</a></p>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
