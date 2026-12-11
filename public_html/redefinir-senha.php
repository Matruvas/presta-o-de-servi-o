<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/services/auth_service.php';

header('Cache-Control: no-store, private');
header('Referrer-Policy: no-referrer');

$token = (string) ($_POST['token'] ?? $_GET['token'] ?? '');
$errors = [];
$tokenValid = false;

if (preg_match('/^[a-f0-9]{64}$/', $token) === 1) {
    try {
        $database = getDatabaseConnection();
        $statement = $database->prepare(
            "SELECT id FROM users
             WHERE reset_token_hash = :token_hash
               AND reset_token_expires_at > UTC_TIMESTAMP()
               AND status = 'active'
             LIMIT 1"
        );
        $statement->execute(['token_hash' => hash('sha256', $token)]);
        $tokenValid = $statement->fetchColumn() !== false;
    } catch (Throwable $exception) {
        error_log('[password reset verify] ' . $exception->getMessage());
        http_response_code(503);
        $errors['_form'] = 'O serviço está temporariamente indisponível. Tente novamente mais tarde.';
    }
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST' && !isset($errors['_form'])) {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } elseif (!$tokenValid) {
        $errors['token'] = 'Este link de recuperação é inválido ou expirou.';
    } else {
        try {
            $errors = resetPassword(
                getDatabaseConnection(),
                $token,
                (string) ($_POST['password'] ?? ''),
                (string) ($_POST['password_confirmation'] ?? '')
            );

            if ($errors === []) {
                setFlashMessage('success', 'Senha alterada. Entre usando sua nova senha.');
                redirectTo('/login.php');
            }
        } catch (Throwable $exception) {
            error_log('[password reset] ' . $exception->getMessage());
            http_response_code(503);
            $errors['_form'] = 'Não foi possível redefinir a senha agora. Tente novamente.';
        }
    }
}

$pageTitle = 'Redefinir senha | ' . $appConfig['name'];
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="auth-page">
    <div class="auth-container auth-container-narrow">
        <section class="auth-card" aria-labelledby="reset-title">
            <div class="auth-heading">
                <span class="auth-icon"><?= iconSvg('key') ?></span>
                <p class="eyebrow">Acesso à sua conta</p>
                <h1 id="reset-title">Defina uma nova senha</h1>
                <p>Escolha uma senha segura com pelo menos 12 caracteres.</p>
            </div>

            <?php if (isset($errors['_form'])): ?>
                <div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <?php if (!$tokenValid): ?>
                <?php if (!isset($errors['_form'])): ?>
                    <div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($errors['token'] ?? 'Este link de recuperação é inválido ou expirou.', ENT_QUOTES, 'UTF-8') ?></div>
                <?php endif; ?>
                <p class="auth-bottom"><a href="<?= htmlspecialchars(appUrl('/recuperar-senha.php'), ENT_QUOTES, 'UTF-8') ?>">Solicitar novo link</a></p>
            <?php else: ?>
                <form class="auth-form" method="post" action="<?= htmlspecialchars(appUrl('/redefinir-senha.php'), ENT_QUOTES, 'UTF-8') ?>" data-auth-form>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="token" value="<?= htmlspecialchars($token, ENT_QUOTES, 'UTF-8') ?>">
                    <label for="new-password">Nova senha</label>
                    <input id="new-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required>
                    <?php if (isset($errors['password'])): ?><small class="field-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                    <label for="new-password-confirmation">Confirme a nova senha</label>
                    <input id="new-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required data-password-match="#new-password">
                    <?php if (isset($errors['password_confirmation'])): ?><small class="field-error"><?= htmlspecialchars($errors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                    <button class="button button-primary auth-submit" type="submit">Salvar nova senha</button>
                </form>
            <?php endif; ?>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
