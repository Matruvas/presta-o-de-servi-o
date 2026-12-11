<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/bootstrap.php';
require_once __DIR__ . '/../app/config/database.php';
require_once __DIR__ . '/../app/helpers/icons.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/services/auth_service.php';

$errors = [];
$values = [
    'name' => '',
    'email' => '',
    'phone' => '',
    'role' => ($_GET['tipo'] ?? '') === 'profissional' ? 'professional' : 'resident',
];
$flash = consumeFlashMessage();

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    $values = [
        'name' => trim((string) ($_POST['name'] ?? '')),
        'email' => normalizeEmail((string) ($_POST['email'] ?? '')),
        'phone' => trim((string) ($_POST['phone'] ?? '')),
        'role' => (string) ($_POST['role'] ?? ''),
    ];

    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $validated = validateRegistration($_POST);
        $errors = $validated['errors'];
        $values = array_merge($values, $validated['values']);

        if ($errors === []) {
            try {
                $result = createAccount(getDatabaseConnection(), $_POST);
                $errors = $result['errors'];
                $values = array_merge($values, $result['values']);

                if ($errors === []) {
                    setFlashMessage('success', 'Conta criada. Entre com seu e-mail e senha para continuar.');
                    redirectTo('/login.php');
                }
            } catch (Throwable $exception) {
                error_log('[cadastro] ' . $exception->getMessage());
                http_response_code(503);
                $errors['_form'] = 'Não foi possível concluir o cadastro agora. Verifique a configuração do serviço e tente novamente.';
            }
        }
    }
}

$pageTitle = 'Criar conta | ' . $appConfig['name'];
$pageDescription = 'Crie uma conta de morador ou profissional na plataforma.';
require __DIR__ . '/../app/views/partials/head.php';
require __DIR__ . '/../app/views/partials/header.php';
?>
<main class="auth-page">
    <div class="auth-container">
        <section class="auth-card" aria-labelledby="register-title">
            <div class="auth-heading">
                <span class="auth-icon"><?= iconSvg('user') ?></span>
                <p class="eyebrow">Comece por aqui</p>
                <h1 id="register-title">Crie sua conta</h1>
                <p>Encontre serviços ou apresente seu trabalho para a comunidade.</p>
            </div>

            <?php if ($flash !== null): ?>
                <div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>
            <?php if (isset($errors['_form'])): ?>
                <div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= htmlspecialchars(appUrl('/cadastro.php'), ENT_QUOTES, 'UTF-8') ?>" data-auth-form>
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">

                <label for="register-role">Quero me cadastrar como</label>
                <select id="register-role" name="role" required aria-invalid="<?= isset($errors['role']) ? 'true' : 'false' ?>">
                    <option value="resident" <?= $values['role'] === 'resident' ? 'selected' : '' ?>>Morador</option>
                    <option value="professional" <?= $values['role'] === 'professional' ? 'selected' : '' ?>>Prestador de serviços</option>
                </select>
                <?php if (isset($errors['role'])): ?><small class="field-error"><?= htmlspecialchars($errors['role'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                <label for="register-name">Nome completo</label>
                <input id="register-name" name="name" type="text" autocomplete="name" maxlength="120" required value="<?= htmlspecialchars($values['name'], ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['name']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['name'])): ?><small class="field-error"><?= htmlspecialchars($errors['name'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                <label for="register-email">E-mail</label>
                <input id="register-email" name="email" type="email" autocomplete="email" maxlength="190" required value="<?= htmlspecialchars($values['email'], ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['email']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['email'])): ?><small class="field-error"><?= htmlspecialchars($errors['email'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                <label for="register-phone">Telefone com DDD</label>
                <input id="register-phone" name="phone" type="tel" autocomplete="tel" inputmode="tel" placeholder="(11) 99999-9999" maxlength="20" required value="<?= htmlspecialchars((string) $values['phone'], ENT_QUOTES, 'UTF-8') ?>" aria-invalid="<?= isset($errors['phone']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['phone'])): ?><small class="field-error"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                <label for="register-password">Senha</label>
                <input id="register-password" name="password" type="password" autocomplete="new-password" minlength="12" maxlength="72" required aria-describedby="password-hint" aria-invalid="<?= isset($errors['password']) ? 'true' : 'false' ?>">
                <small class="field-hint" id="password-hint">Use pelo menos 12 caracteres; máximo de 72 bytes.</small>
                <?php if (isset($errors['password'])): ?><small class="field-error"><?= htmlspecialchars($errors['password'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                <label for="register-password-confirmation">Confirme a senha</label>
                <input id="register-password-confirmation" name="password_confirmation" type="password" autocomplete="new-password" minlength="12" maxlength="72" required data-password-match="#register-password" aria-invalid="<?= isset($errors['password_confirmation']) ? 'true' : 'false' ?>">
                <?php if (isset($errors['password_confirmation'])): ?><small class="field-error"><?= htmlspecialchars($errors['password_confirmation'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>

                <button class="button button-primary auth-submit" type="submit">Criar conta</button>
            </form>
            <p class="auth-bottom">Já tem cadastro? <a href="<?= htmlspecialchars(appUrl('/login.php'), ENT_QUOTES, 'UTF-8') ?>">Entrar</a></p>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../app/views/partials/footer.php'; ?>
