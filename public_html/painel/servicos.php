<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional'], true);

require_once __DIR__ . '/../../app/helpers/icons.php';
require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/helpers/public_data.php';
require_once __DIR__ . '/../../app/services/professional_management.php';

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
        $action = professionalInputString($_POST, 'action');
        $title = professionalInputString($_POST, 'title');
        $description = professionalInputString($_POST, 'description');
        $priceFrom = professionalInputString($_POST, 'price_from');
        $priceUnit = professionalInputString($_POST, 'price_unit');
        $billingType = professionalInputString($_POST, 'billing_type') ?: 'quote';
        $serviceId = filter_var($_POST['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        $serviceId = $serviceId === false ? 0 : (int) $serviceId;

        if (!in_array($action, ['create', 'update', 'toggle', 'delete'], true)) {
            $errors['_form'] = 'Operação inválida.';
        } elseif (in_array($action, ['create', 'update'], true)) {
            if ($action === 'update' && $serviceId === 0) {
                $errors['_form'] = 'Serviço inválido.';
            }
            if (mb_strlen($title, 'UTF-8') < 3 || mb_strlen($title, 'UTF-8') > 160) {
                $errors['title'] = 'Informe um título de 3 a 160 caracteres.';
            }
            if (mb_strlen($description, 'UTF-8') > 3000) {
                $errors['description'] = 'A descrição pode ter até 3000 caracteres.';
            }
            $priceValue = null;
            if ($priceFrom !== '') {
                $normalizedPrice = preg_replace('/\s+/', '', $priceFrom) ?? '';
                if (str_contains($normalizedPrice, ',')) {
                    $normalizedPrice = str_replace('.', '', $normalizedPrice);
                    $normalizedPrice = str_replace(',', '.', $normalizedPrice);
                }
                if (!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $normalizedPrice) || (float) $normalizedPrice > 99999999.99) {
                    $errors['price_from'] = 'Informe um preço válido.';
                } else {
                    $priceValue = (float) $normalizedPrice;
                }
            }
            if (mb_strlen($priceUnit, 'UTF-8') > 40) {
                $errors['price_unit'] = 'A unidade de preço pode ter até 40 caracteres.';
            }
            if (!in_array($billingType, ['quote', 'fixed', 'hourly', 'daily', 'visit'], true)) {
                $errors['billing_type'] = 'Selecione um tipo de cobrança válido.';
            }

            if ($errors === []) {
                $parameters = [
                    'professional_id' => $professionalId,
                    'title' => $title,
                    'description' => $description,
                    'price_from' => $priceValue,
                    'price_unit' => $priceUnit !== '' ? $priceUnit : null,
                    'billing_type' => $billingType,
                ];
                if ($action === 'create') {
                    $save = $database->prepare(
                        'INSERT INTO services
                            (professional_id, title, description, price_from, price_unit, billing_type, status, created_at, updated_at)
                         VALUES
                            (:professional_id, :title, :description, :price_from, :price_unit, :billing_type, \'active\', UTC_TIMESTAMP(), UTC_TIMESTAMP())'
                    );
                    try {
                        $save->execute($parameters);
                        setFlashMessage('success', 'Serviço cadastrado.');
                    } catch (Throwable $exception) {
                        error_log('[painel serviços create] ' . $exception->getMessage());
                        $errors['_form'] = 'Não foi possível cadastrar o serviço agora.';
                    }
                } else {
                    $parameters['service_id'] = $serviceId;
                    $save = $database->prepare(
                        'UPDATE services SET title = :title, description = :description,
                            price_from = :price_from, price_unit = :price_unit, billing_type = :billing_type,
                            updated_at = UTC_TIMESTAMP()
                         WHERE id = :service_id AND professional_id = :professional_id'
                    );
                    try {
                        $save->execute($parameters);
                        if ($save->rowCount() === 0) {
                            $exists = $database->prepare(
                                'SELECT 1 FROM services WHERE id = :service_id AND professional_id = :professional_id'
                            );
                            $exists->execute(['service_id' => $serviceId, 'professional_id' => $professionalId]);
                            if ($exists->fetchColumn() === false) {
                                $errors['_form'] = 'Serviço não encontrado.';
                            }
                        }
                        if ($errors === []) {
                            setFlashMessage('success', 'Serviço atualizado.');
                        }
                    } catch (Throwable $exception) {
                        error_log('[painel serviços update] ' . $exception->getMessage());
                        $errors['_form'] = 'Não foi possível atualizar o serviço agora.';
                    }
                }
                if ($errors === []) {
                    redirectTo('/painel/servicos.php');
                }
            }
        } else {
            if ($serviceId === 0) {
                $errors['_form'] = 'Serviço inválido.';
            } elseif ($action === 'delete') {
                $delete = $database->prepare(
                    'DELETE FROM services WHERE id = :service_id AND professional_id = :professional_id'
                );
                try {
                    $delete->execute(['service_id' => $serviceId, 'professional_id' => $professionalId]);
                } catch (Throwable $exception) {
                    error_log('[painel serviços delete] ' . $exception->getMessage());
                    $errors['_form'] = 'Não foi possível remover o serviço agora.';
                }
                if ($errors === []) {
                    if ($delete->rowCount() === 1) {
                        setFlashMessage('success', 'Serviço removido.');
                        redirectTo('/painel/servicos.php');
                    }
                    $errors['_form'] = 'Serviço não encontrado.';
                }
            } else {
                $toggle = $database->prepare(
                    "UPDATE services
                     SET status = IF(status = 'active', 'inactive', 'active'),
                         updated_at = UTC_TIMESTAMP()
                     WHERE id = :service_id AND professional_id = :professional_id"
                );
                try {
                    $toggle->execute(['service_id' => $serviceId, 'professional_id' => $professionalId]);
                } catch (Throwable $exception) {
                    error_log('[painel serviços toggle] ' . $exception->getMessage());
                    $errors['_form'] = 'Não foi possível alterar o status do serviço agora.';
                }
                if ($errors === [] && $toggle->rowCount() === 1) {
                    setFlashMessage('success', 'Status do serviço atualizado.');
                    redirectTo('/painel/servicos.php');
                } elseif ($errors === []) {
                    $errors['_form'] = 'Serviço não encontrado.';
                }
            }
        }
    }
}

$servicesStatement = $database->prepare(
    'SELECT id, title, description, price_from, price_unit, billing_type, status, created_at
     FROM services
     WHERE professional_id = :professional_id
     ORDER BY status ASC, title ASC'
);
$servicesStatement->execute(['professional_id' => $professionalId]);
$services = $servicesStatement->fetchAll();
$editingServiceId = filter_var($_GET['editar'] ?? $_POST['service_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
$editingServiceId = $editingServiceId === false ? 0 : (int) $editingServiceId;
$editingService = null;
if ($editingServiceId > 0) {
    foreach ($services as $serviceRow) {
        if ((int) $serviceRow['id'] === $editingServiceId) {
            $editingService = $serviceRow;
            break;
        }
    }
    if ($editingService === null) {
        $errors['_form'] = 'Serviço não encontrado.';
    }
}
$formTitle = isset($_POST['title'])
    ? professionalInputString($_POST, 'title')
    : (string) ($editingService['title'] ?? '');
$formDescription = isset($_POST['description'])
    ? professionalInputString($_POST, 'description')
    : (string) ($editingService['description'] ?? '');
$formPrice = isset($_POST['price_from'])
    ? professionalInputString($_POST, 'price_from')
    : ($editingService !== null && $editingService['price_from'] !== null
        ? number_format((float) $editingService['price_from'], 2, ',', '.')
        : '');
$formBillingType = isset($_POST['billing_type'])
    ? professionalInputString($_POST, 'billing_type')
    : (string) ($editingService['billing_type'] ?? 'quote');
$formPriceUnit = isset($_POST['price_unit'])
    ? professionalInputString($_POST, 'price_unit')
    : (string) ($editingService['price_unit'] ?? '');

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
                <input type="hidden" name="action" value="<?= $editingService !== null ? 'update' : 'create' ?>">
                <?php if ($editingService !== null): ?><input type="hidden" name="service_id" value="<?= (int) $editingService['id'] ?>"><?php endif; ?>
                <label>Título do serviço<input name="title" maxlength="160" minlength="3" required value="<?= htmlspecialchars($formTitle, ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['title'])): ?><small class="field-error"><?= htmlspecialchars($errors['title'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Descrição<textarea name="description" maxlength="3000" rows="4"><?= htmlspecialchars($formDescription, ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <?php if (isset($errors['description'])): ?><small class="field-error"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="panel-form-grid">
                    <label>Preço inicial (opcional)<input name="price_from" inputmode="decimal" placeholder="0,00" value="<?= htmlspecialchars($formPrice, ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Tipo de cobrança<select name="billing_type"><?php foreach (['quote' => 'A combinar', 'fixed' => 'Preço fixo', 'hourly' => 'Por hora', 'daily' => 'Por diária', 'visit' => 'Por visita'] as $value => $label): ?><option value="<?= $value ?>" <?= $formBillingType === $value ? 'selected' : '' ?>><?= $label ?></option><?php endforeach; ?></select></label>
                </div>
                <?php if (isset($errors['price_from'])): ?><small class="field-error"><?= htmlspecialchars($errors['price_from'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <?php if (isset($errors['billing_type'])): ?><small class="field-error"><?= htmlspecialchars($errors['billing_type'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Unidade ou observação de preço<input name="price_unit" maxlength="40" placeholder="Ex.: instalação simples" value="<?= htmlspecialchars($formPriceUnit, ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['price_unit'])): ?><small class="field-error"><?= htmlspecialchars($errors['price_unit'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="row-actions"><button class="button button-primary" type="submit"><?= $editingService !== null ? 'Salvar alterações' : 'Adicionar serviço' ?></button><?php if ($editingService !== null): ?><a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/painel/servicos.php'), ENT_QUOTES, 'UTF-8') ?>">Cancelar edição</a><?php endif; ?></div>
            </form>
            <div class="panel-table">
                <?php if ($services === []): ?>
                    <div class="empty-state"><div class="empty-state-inner"><h2>Nenhum serviço cadastrado</h2><p>Use o formulário acima para publicar seu primeiro serviço.</p></div></div>
                <?php else: ?>
                    <?php foreach ($services as $service): ?>
                        <article class="panel-service-row">
                            <div><h2><?= htmlspecialchars((string) $service['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                                <?php if (!empty($service['description'])): ?><p><?= htmlspecialchars(normalizePublicText((string) $service['description'], 180), ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                                <?php
                                $billingLabels = ['quote' => 'A combinar', 'fixed' => 'Preço fixo', 'hourly' => 'Por hora', 'daily' => 'Por diária', 'visit' => 'Por visita'];
                                $billingLabel = $billingLabels[$service['billing_type']] ?? 'A combinar';
                                ?>
                                <?php if ($service['price_from'] !== null): ?><strong>A partir de R$ <?= number_format((float) $service['price_from'], 2, ',', '.') ?> · <?= htmlspecialchars($billingLabel, ENT_QUOTES, 'UTF-8') ?><?= $service['price_unit'] ? ' · ' . htmlspecialchars((string) $service['price_unit'], ENT_QUOTES, 'UTF-8') : '' ?></strong><?php else: ?><strong><?= htmlspecialchars($billingLabel, ENT_QUOTES, 'UTF-8') ?></strong><?php endif; ?>
                            </div>
                            <div class="row-actions">
                                <a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/painel/servicos.php?editar=' . (int) $service['id']), ENT_QUOTES, 'UTF-8') ?>">Editar</a>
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
