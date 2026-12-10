<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional'], true);

require_once __DIR__ . '/../../app/helpers/icons.php';
require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/helpers/public_data.php';

$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$errors = [];
$professionalStatement = $database->prepare(
    'SELECT id FROM professionals WHERE user_id = :user_id'
);
$professionalStatement->execute(['user_id' => $currentUser['id']]);
$professionalId = (int) $professionalStatement->fetchColumn();

if ($professionalId === 0) {
    setFlashMessage('error', 'Perfil profissional não encontrado.');
    redirectTo('/painel/perfil.php');
}

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $action = (string) ($_POST['action'] ?? '');
        $title = trim((string) ($_POST['title'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $priceFrom = trim((string) ($_POST['price_from'] ?? ''));
        $priceUnit = trim((string) ($_POST['price_unit'] ?? ''));
        $serviceId = max(0, (int) ($_POST['service_id'] ?? 0));

        if (!in_array($action, ['create', 'toggle', 'delete'], true)) {
            $errors['_form'] = 'Operação inválida.';
        } elseif (in_array($action, ['create'], true)) {
            if (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 160) {
                $errors['title'] = 'Informe um título de 3 a 160 caracteres.';
            }
            if (mb_strlen($description, 'UTF-8') > 3000) {
                $errors['description'] = 'A descrição pode ter até 3000 caracteres.';
            }
            $priceValue = null;
            if ($priceFrom !== '') {
                $priceFrom = str_replace(['.', ' '], ['', ''], $priceFrom);
                $priceFrom = str_replace(',', '.', $priceFrom);
                if (!is_numeric($priceFrom) || (float) $priceFrom < 0 || (float) $priceFrom > 99999999.99) {
                    $errors['price_from'] = 'Informe um preço válido.';
                } else {
                    $priceValue = (float) $priceFrom;
                }
            }
            if (mb_strlen($priceUnit, 'UTF-8') > 40) {
                $errors['price_unit'] = 'A unidade de preço pode ter até 40 caracteres.';
            }

            if ($errors === []) {
                $insert = $database->prepare(
                    'INSERT INTO services
                        (professional_id, title, description, price_from, price_unit, status, created_at, updated_at)
                     VALUES
                        (:professional_id, :title, :description, :price_from, :price_unit, \'active\', UTC_TIMESTAMP(), UTC_TIMESTAMP())'
                );
                $insert->execute([
                    'professional_id' => $professionalId,
                    'title' => $title,
                    'description' => $description,
                    'price_from' => $priceValue,
                    'price_unit' => $priceUnit,
                ]);
                setFlashMessage('success', 'Serviço cadastrado.');
                redirectTo('/painel/servicos.php');
            }
        } else {
            if ($serviceId === 0) {
                $errors['_form'] = 'Serviço inválido.';
            } elseif ($action === 'delete') {
                $delete = $database->prepare(
                    'DELETE FROM services WHERE id = :service_id AND professional_id = :professional_id'
                );
                $delete->execute(['service_id' => $serviceId, 'professional_id' => $professionalId]);
                setFlashMessage('success', 'Serviço removido.');
                redirectTo('/painel/servicos.php');
            } else {
                $toggle = $database->prepare(
                    "UPDATE services
                     SET status = IF(status = 'active', 'inactive', 'active'),
                         updated_at = UTC_TIMESTAMP()
                     WHERE id = :service_id AND professional_id = :professional_id"
                );
                $toggle->execute(['service_id' => $serviceId, 'professional_id' => $professionalId]);
                setFlashMessage('success', 'Status do serviço atualizado.');
                redirectTo('/painel/servicos.php');
            }
        }
    }
}

$servicesStatement = $database->prepare(
    'SELECT id, title, description, price_from, price_unit, status, created_at
     FROM services
     WHERE professional_id = :professional_id
     ORDER BY status ASC, title ASC'
);
$servicesStatement->execute(['professional_id' => $professionalId]);
$services = $servicesStatement->fetchAll();

$pageTitle = 'Serviços | ' . $appConfig['name'];
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <?php require __DIR__ . '/../../app/views/partials/panel-nav.php'; ?>
        <section class="panel-content">
            <div class="section-header"><div><p class="eyebrow">Profissional</p><h1 class="section-heading">Serviços oferecidos</h1></div></div>
            <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form class="panel-form panel-service-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="create">
                <label>Título do serviço<input name="title" maxlength="160" required value="<?= htmlspecialchars((string) ($_POST['title'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['title'])): ?><small class="field-error"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Descrição<textarea name="description" maxlength="3000" rows="4"><?= htmlspecialchars((string) ($_POST['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <div class="panel-form-grid">
                    <label>Preço inicial (opcional)<input name="price_from" inputmode="decimal" placeholder="0,00" value="<?= htmlspecialchars((string) ($_POST['price_from'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Unidade<input name="price_unit" maxlength="40" placeholder="por hora, por visita..." value="<?= htmlspecialchars((string) ($_POST['price_unit'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
                <?php if (isset($errors['price_from'])): ?><small class="field-error"><?= htmlspecialchars($errors['price_from'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <button class="button button-primary" type="submit">Adicionar serviço</button>
            </form>
            <div class="panel-table">
                <?php if ($services === []): ?>
                    <div class="empty-state"><div class="empty-state-inner"><h2>Nenhum serviço cadastrado</h2><p>Use o formulário acima para publicar seu primeiro serviço.</p></div></div>
                <?php else: ?>
                    <?php foreach ($services as $service): ?>
                        <article class="panel-service-row">
                            <div><h2><?= htmlspecialchars((string) $service['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <?php if (!empty($service['description'])): ?><p><?= htmlspecialchars(normalizePublicText((string) $service['description'], 180), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                                <?php if ($service['price_from'] !== null): ?><strong>R$ <?= number_format((float) $service['price_from'], 2, ',', '.') ?><?= $service['price_unit'] ? ' / ' . htmlspecialchars((string) $service['price_unit'], ENT_QUOTES, 'UTF-8') : '' ?></strong><?php endif; ?>
                            </div>
                            <div class="row-actions">
                                <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="toggle"><input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>"><button class="button button-ghost" type="submit"><?= $service['status'] === 'active' ? 'Desativar' : 'Ativar' ?></button></form>
                                <form method="post" onsubmit="return confirm('Remover este serviço?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="action" value="delete"><input type="hidden" name="service_id" value="<?= (int) $service['id'] ?>"><button class="button button-danger" type="submit">Excluir</button></form>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
