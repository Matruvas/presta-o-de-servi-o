<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional']);

require_once __DIR__ . '/../../app/helpers/icons.php';
require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/services/auth_validation.php';

$database = getDatabaseConnection();
$errors = [];
$flash = consumeFlashMessage();

$professionalStatement = $database->prepare(
    'SELECT * FROM professionals WHERE user_id = :user_id'
);
$professionalStatement->execute(['user_id' => $currentUser['id']]);
$professional = $professionalStatement->fetch();

if (!is_array($professional)) {
    setFlashMessage('error', 'Perfil profissional não encontrado.');
    redirectTo('/painel/index.php');
}

$categories = $database->query(
    "SELECT id, name FROM categories WHERE status = 'active' ORDER BY name"
)->fetchAll();
$selectedStatement = $database->prepare(
    'SELECT category_id FROM professional_categories WHERE professional_id = :professional_id'
);
$selectedStatement->execute(['professional_id' => $professional['id']]);
$selectedCategories = array_map(
    static fn (array $row): int => (int) $row['category_id'],
    $selectedStatement->fetchAll()
);

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $name = trim((string) ($_POST['professional_name'] ?? ''));
        $description = trim((string) ($_POST['description'] ?? ''));
        $phone = normalizeBrazilianPhone((string) ($_POST['phone'] ?? ''));
        $whatsapp = normalizeBrazilianPhone((string) ($_POST['whatsapp'] ?? ''));
        $neighborhood = trim((string) ($_POST['neighborhood'] ?? ''));
        $city = trim((string) ($_POST['city'] ?? ''));
        $state = strtoupper(trim((string) ($_POST['state'] ?? '')));
        $regions = trim((string) ($_POST['regions_served'] ?? ''));
        $isAvailable = isset($_POST['is_available']) ? 1 : 0;

        if (mb_strlen($name, 'UTF-8') < 2 || mb_strlen($name, 'UTF-8') > 160) {
            $errors['professional_name'] = 'Informe um nome profissional válido.';
        }
        if (mb_strlen($description, 'UTF-8') > 3000) {
            $errors['description'] = 'A descrição pode ter até 3000 caracteres.';
        }
        if ($phone === null) {
            $errors['phone'] = 'Informe um telefone válido com DDD.';
        }
        if ($whatsapp === null) {
            $errors['whatsapp'] = 'Informe um WhatsApp válido com DDD.';
        }
        if ($city !== '' && mb_strlen($city, 'UTF-8') > 120) {
            $errors['city'] = 'Cidade deve ter até 120 caracteres.';
        }
        if (!preg_match('/^[A-Z]{2}$/', $state) && $state !== '') {
            $errors['state'] = 'Informe uma UF com duas letras.';
        }
        if (mb_strlen($regions, 'UTF-8') > 5000) {
            $errors['regions_served'] = 'A descrição das regiões pode ter até 5000 caracteres.';
        }

        $postedCategories = is_array($_POST['categories'] ?? null)
            ? array_values(array_unique(array_map('intval', $_POST['categories'])))
            : [];
        $validCategoryIds = array_map(static fn (array $row): int => (int) $row['id'], $categories);
        foreach ($postedCategories as $categoryId) {
            if (!in_array($categoryId, $validCategoryIds, true)) {
                $errors['categories'] = 'Selecione apenas categorias disponíveis.';
                break;
            }
        }

        if ($errors === []) {
            $database->beginTransaction();
            try {
                $update = $database->prepare(
                    'UPDATE professionals SET professional_name = :name,
                        description = :description, phone = :phone, whatsapp = :whatsapp,
                        neighborhood = :neighborhood, city = :city, state = :state,
                        regions_served = :regions, is_available = :is_available,
                        updated_at = UTC_TIMESTAMP()
                     WHERE id = :professional_id'
                );
                $update->execute([
                    'name' => $name,
                    'description' => $description,
                    'phone' => $phone,
                    'whatsapp' => $whatsapp,
                    'neighborhood' => $neighborhood,
                    'city' => $city,
                    'state' => $state,
                    'regions' => $regions,
                    'is_available' => $isAvailable,
                    'professional_id' => $professional['id'],
                ]);

                $deleteCategories = $database->prepare(
                    'DELETE FROM professional_categories WHERE professional_id = :professional_id'
                );
                $deleteCategories->execute(['professional_id' => $professional['id']]);

                $insertCategory = $database->prepare(
                    'INSERT INTO professional_categories (professional_id, category_id)
                     VALUES (:professional_id, :category_id)'
                );
                foreach ($postedCategories as $categoryId) {
                    $insertCategory->execute([
                        'professional_id' => $professional['id'],
                        'category_id' => $categoryId,
                    ]);
                }

                $database->commit();
                setFlashMessage('success', 'Perfil atualizado com sucesso.');
                redirectTo('/painel/perfil.php');
            } catch (Throwable $exception) {
                if ($database->inTransaction()) {
                    $database->rollBack();
                }
                error_log('[painel perfil] ' . $exception->getMessage());
                $errors['_form'] = 'Não foi possível salvar o perfil agora.';
            }
        } else {
            $professional = array_merge($professional, [
                'professional_name' => $name,
                'description' => $description,
                'phone' => $phone,
                'whatsapp' => $whatsapp,
                'neighborhood' => $neighborhood,
                'city' => $city,
                'state' => $state,
                'regions_served' => $regions,
                'is_available' => $isAvailable,
            ]);
            $selectedCategories = $postedCategories;
        }
    }
}

$pageTitle = 'Meu perfil | ' . $appConfig['name'];
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <?php require __DIR__ . '/../../app/views/partials/panel-nav.php'; ?>
        <section class="panel-content">
            <div class="section-header"><div><p class="eyebrow">Profissional</p><h1 class="section-heading">Meu perfil</h1></div></div>
            <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form class="panel-form" method="post">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label>Nome profissional<input name="professional_name" required maxlength="160" value="<?= htmlspecialchars((string) $professional['professional_name'], ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['professional_name'])): ?><small class="field-error"><?= htmlspecialchars($errors['professional_name'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Descrição<textarea name="description" rows="6" maxlength="3000"><?= htmlspecialchars((string) ($professional['description'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <?php if (isset($errors['description'])): ?><small class="field-error"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="panel-form-grid">
                    <label>Telefone<input name="phone" maxlength="20" required value="<?= htmlspecialchars((string) ($professional['phone'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>WhatsApp<input name="whatsapp" maxlength="20" required value="<?= htmlspecialchars((string) ($professional['whatsapp'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
                <?php if (isset($errors['phone'])): ?><small class="field-error"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <?php if (isset($errors['whatsapp'])): ?><small class="field-error"><?= htmlspecialchars($errors['whatsapp'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="panel-form-grid">
                    <label>Bairro<input name="neighborhood" maxlength="120" value="<?= htmlspecialchars((string) ($professional['neighborhood'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Cidade<input name="city" maxlength="120" value="<?= htmlspecialchars((string) ($professional['city'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
                <label>UF<input name="state" maxlength="2" value="<?= htmlspecialchars((string) ($professional['state'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                <label>Regiões atendidas<textarea name="regions_served" rows="3" maxlength="5000"><?= htmlspecialchars((string) ($professional['regions_served'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <fieldset class="category-checks"><legend>Categorias</legend>
                    <?php foreach ($categories as $category): ?>
                        <label><input type="checkbox" name="categories[]" value="<?= (int) $category['id'] ?>" <?= in_array((int) $category['id'], $selectedCategories, true) ? 'checked' : '' ?>> <?= htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8') ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <label class="availability-check"><input type="checkbox" name="is_available" <?= (int) ($professional['is_available'] ?? 0) === 1 ? 'checked' : '' ?>> Disponível para novos contatos</label>
                <button class="button button-primary" type="submit">Salvar perfil</button>
            </form>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
