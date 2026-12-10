<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['admin']);

require_once __DIR__ . '/../../app/helpers/security.php';
$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$errors = [];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou.';
    } else {
        $allowedKeys = [
            'site_name', 'site_description', 'primary_color', 'secondary_color',
            'default_city', 'default_state', 'whatsapp_message',
        ];
        $statement = $database->prepare(
            'UPDATE settings SET setting_value = :value, updated_at = UTC_TIMESTAMP()
             WHERE setting_key = :key'
        );
        foreach ($allowedKeys as $key) {
            if (!array_key_exists($key, $_POST)) {
                continue;
            }
            $value = trim((string) $_POST[$key]);
            if (in_array($key, ['primary_color', 'secondary_color'], true) && preg_match('/^#[0-9a-fA-F]{6}$/', $value) !== 1) {
                $errors[$key] = 'Informe uma cor hexadecimal.';
                continue;
            }
            $statement->execute(['key' => $key, 'value' => $value]);
        }
        if ($errors === []) {
            setFlashMessage('success', 'Configurações atualizadas.');
            redirectTo('/admin/configuracoes.php');
        }
    }
}

$settingsRows = $database->query(
    'SELECT setting_key, setting_value FROM settings WHERE setting_group IN (\'general\', \'appearance\', \'location\', \'contact\')'
)->fetchAll();
$settings = [];
foreach ($settingsRows as $row) {
    $settings[$row['setting_key']] = $row['setting_value'];
}
$pageTitle = 'Configurações | Administração';
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page"><div class="container panel-layout">
    <?php require __DIR__ . '/../../app/views/partials/admin-nav.php'; ?>
    <section class="panel-content"><div class="section-header"><div><p class="eyebrow">Área administrativa</p><h1 class="section-heading">Configurações</h1></div></div>
    <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
    <form class="panel-form" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
        <div class="panel-form-grid"><label>Nome da plataforma<input name="site_name" maxlength="100" value="<?= htmlspecialchars((string) ($settings['site_name'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label><label>Cidade padrão<input name="default_city" maxlength="120" value="<?= htmlspecialchars((string) ($settings['default_city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label></div>
        <label>Descrição da plataforma<input name="site_description" maxlength="255" value="<?= htmlspecialchars((string) ($settings['site_description'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
        <div class="panel-form-grid"><label>Cor primária<input name="primary_color" type="color" value="<?= htmlspecialchars((string) ($settings['primary_color'] ?? '#2563eb'), ENT_QUOTES, 'UTF-8') ?>"></label><label>Cor secundária<input name="secondary_color" type="color" value="<?= htmlspecialchars((string) ($settings['secondary_color'] ?? '#0f172a'), ENT_QUOTES, 'UTF-8') ?>"></label></div>
        <div class="panel-form-grid"><label>UF padrão<input name="default_state" maxlength="2" value="<?= htmlspecialchars((string) ($settings['default_state'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label><label>Mensagem padrão do WhatsApp<input name="whatsapp_message" maxlength="255" value="<?= htmlspecialchars((string) ($settings['whatsapp_message'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label></div>
        <button class="button button-primary" type="submit">Salvar configurações</button>
    </form>
    </section>
</div></main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
