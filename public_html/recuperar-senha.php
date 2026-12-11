<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/services/auth_service.php';
require_once __DIR__ . '/../app/services/mail_service.php';

$error = null;
$flash = consumeFlashMessage();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $error = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $email = normalizeEmail((string) ($_POST['email'] ?? ''));

        try {
            if (filter_var($email, FILTER_VALIDATE_EMAIL) !== false && strlen($email) <= 190) {
                requestPasswordReset(getDatabaseConnection(), $email);
            }
        } catch (Throwable $exception) {
            error_log('[password reset request] ' . $exception->getMessage());
        }

        $flash = [
            'type' => 'success',
            'message' => 'Se o endereço informado estiver cadastrado, enviaremos as instruções de recuperação.',
        ];
    }
}

$pageTitle = 'Recuperar senha | ' . $appConfig['name'];
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="auth-page">
    <div class="auth-container auth-container-narrow">
        <section class="auth-card" aria-labelledby="recover-title">
            <div class="auth-heading">
                <span class="auth-icon"><?= iconSvg('key') ?></span>
                <p class="eyebrow">Recuperação segura</p>
                <h1 id="recover-title">Esqueceu sua senha?</h1>
                <p>Informe o e-mail da conta. Se ele estiver cadastrado, enviaremos um link temporário.</p>
            </div>

            <?php if ($flash !== null): ?>
                <div class="form-alert form-alert-success" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if ($error !== null): ?>
                <div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= htmlspecialchars(appUrl('/recuperar-senha.php'), ENT_QUOTES, 'UTF-8') ?>" data-auth-form>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label for="recover-email">E-mail</label>
                <input id="recover-email" name="email" type="email" autocomplete="email" maxlength="190" required>
                <button class="button button-primary auth-submit" type="submit">Enviar instruções</button>
            </form>
            <p class="auth-bottom"><a href="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>">Voltar para entrar</a></p>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
