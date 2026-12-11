<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional']);

require_once __DIR__ . '/../../app/helpers/icons.php';
require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/services/professional_management.php';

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
$allowedCategoryIds = array_map(static fn (array $row): int => (int) $row['id'], $categories);
$selectedStatement = $database->prepare(
    'SELECT category_id FROM professional_categories WHERE professional_id = :professional_id'
);
$selectedStatement->execute(['professional_id' => $professional['id']]);
$selectedCategories = array_map(
    static fn (array $row): int => (int) $row['category_id'],
    $selectedStatement->fetchAll()
);
$values = [
    'professional_name' => (string) $professional['professional_name'],
    'description' => (string) ($professional['description'] ?? ''),
    'phone' => (string) ($professional['phone'] ?? ''),
    'whatsapp' => (string) ($professional['whatsapp'] ?? ''),
    'contact_email' => (string) ($professional['contact_email'] ?? ''),
    'neighborhood' => (string) ($professional['neighborhood'] ?? ''),
    'city' => (string) ($professional['city'] ?? ''),
    'state' => (string) ($professional['state'] ?? ''),
    'regions_served' => (string) ($professional['regions_served'] ?? ''),
    'specialties' => (string) ($professional['specialties'] ?? ''),
    'business_hours' => (string) ($professional['business_hours'] ?? ''),
    'contact_email_public' => (int) ($professional['contact_email_public'] ?? 0),
    'is_available' => (int) ($professional['is_available'] ?? 0),
];

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    if (!verifyCsrfToken($_POST['csrf_token'] ?? null)) {
        $errors['_form'] = 'Sua sessão expirou. Atualize a página e tente novamente.';
    } else {
        $validated = validateProfessionalProfileInput($_POST, $allowedCategoryIds);
        $values = $validated['values'];
        $selectedCategories = $validated['categories'];
        $errors = $validated['errors'];

        $photoUpload = $_FILES['profile_photo'] ?? [];
        $photoValidation = validateProfessionalImageUpload(is_array($photoUpload) ? $photoUpload : []);
        $errors += $photoValidation['errors'];
        $newPhotoPath = null;
        if ($errors === [] && ($photoUpload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            try {
                if (!is_uploaded_file((string) ($photoUpload['tmp_name'] ?? ''))) {
                    throw new RuntimeException('O arquivo recebido não é um upload válido.');
                }
                $newPhotoPath = storeProfessionalImage($photoUpload, 'profile');
            } catch (Throwable $exception) {
                error_log('[painel perfil upload] ' . $exception->getMessage());
                $errors['image'] = 'Não foi possível salvar a foto. Verifique o arquivo e tente novamente.';
            }
        }

        if ($errors === []) {
            try {
                $database->beginTransaction();
                $photoPath = $newPhotoPath ?? ($professional['profile_photo'] ?? null);
                $update = $database->prepare(
                    'UPDATE professionals SET professional_name = :name,
                        description = :description, phone = :phone, whatsapp = :whatsapp,
                        contact_email = :contact_email, contact_email_public = :contact_email_public,
                        neighborhood = :neighborhood, city = :city, state = :state,
                        regions_served = :regions, specialties = :specialties,
                        business_hours = :business_hours, profile_photo = :profile_photo,
                        is_available = :is_available,
                        updated_at = UTC_TIMESTAMP()
                     WHERE id = :professional_id'
                );
                $update->execute([
                    'name' => $values['professional_name'],
                    'description' => $values['description'],
                    'phone' => $values['phone'],
                    'whatsapp' => $values['whatsapp'],
                    'contact_email' => $values['contact_email'],
                    'contact_email_public' => $values['contact_email_public'],
                    'neighborhood' => $values['neighborhood'],
                    'city' => $values['city'],
                    'state' => $values['state'],
                    'regions' => $values['regions_served'],
                    'specialties' => $values['specialties'],
                    'business_hours' => $values['business_hours'],
                    'profile_photo' => $photoPath,
                    'is_available' => $values['is_available'],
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
                foreach ($selectedCategories as $categoryId) {
                    $insertCategory->execute([
                        'professional_id' => $professional['id'],
                        'category_id' => $categoryId,
                    ]);
                }

                $database->commit();
                if ($newPhotoPath !== null && !empty($professional['profile_photo'])) {
                    try {
                        deleteManagedProfessionalImage((string) $professional['profile_photo'], 'profile');
                    } catch (Throwable $cleanupException) {
                        error_log('[painel perfil foto antiga] ' . $cleanupException->getMessage());
                    }
                }
                setFlashMessage('success', 'Perfil atualizado com sucesso.');
                redirectTo('/painel/perfil.php');
            } catch (Throwable $exception) {
                if ($database->inTransaction()) {
                    $database->rollBack();
                }
                if ($newPhotoPath !== null) {
                    try {
                        deleteManagedProfessionalImage($newPhotoPath, 'profile');
                    } catch (Throwable $cleanupException) {
                        error_log('[painel perfil limpeza upload] ' . $cleanupException->getMessage());
                    }
                }
                error_log('[painel perfil] ' . $exception->getMessage());
                $errors['_form'] = 'Não foi possível salvar o perfil agora.';
            }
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
            <?php if ($professional['status'] === 'rejected'): ?><div class="form-alert form-alert-error" role="status"><strong>Cadastro rejeitado.</strong> <?= htmlspecialchars((string) ($professional['rejection_reason'] ?? 'Consulte a administração para mais informações.'), ENT_QUOTES, 'UTF-8') ?> Atualize os dados e solicite uma nova análise.</div><?php elseif ($professional['status'] === 'blocked'): ?><div class="form-alert form-alert-error" role="status"><strong>Perfil suspenso.</strong> O perfil não está visível publicamente. Entre em contato com a administração para obter orientações.</div><?php elseif ($professional['status'] === 'pending'): ?><div class="demo-note" role="status"><strong>Em análise:</strong> seu perfil será publicado após aprovação administrativa.</div><?php endif; ?>
            <form class="panel-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <label>Nome profissional<input name="professional_name" required minlength="2" maxlength="160" value="<?= htmlspecialchars($values['professional_name'], ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['professional_name'])): ?><small class="field-error"><?= htmlspecialchars($errors['professional_name'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Foto de perfil<input type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" data-image-preview-input="#profile-photo-preview" aria-describedby="photo-hint"></label>
                <small class="field-hint" id="photo-hint">JPEG, PNG ou WebP; até 5 MB.</small>
                <?php if (isset($errors['image'])): ?><small class="field-error"><?= htmlspecialchars($errors['image'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="profile-avatar profile-photo-preview" id="profile-photo-preview">
                    <?php $currentPhoto = publicProfessionalPhoto($professional['profile_photo'] ?? null); ?>
                    <?php if ($currentPhoto !== null): ?><img src="<?= htmlspecialchars($currentPhoto, ENT_QUOTES, 'UTF-8') ?>" alt="Foto de perfil atual"><?php else: ?><?= iconSvg('user') ?><?php endif; ?>
                </div>
                <label>Descrição e apresentação<textarea name="description" rows="6" maxlength="3000"><?= htmlspecialchars($values['description'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <?php if (isset($errors['description'])): ?><small class="field-error"><?= htmlspecialchars($errors['description'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="panel-form-grid">
                    <label>Telefone<input name="phone" maxlength="20" required value="<?= htmlspecialchars((string) ($values['phone'] ?: ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>WhatsApp<input name="whatsapp" maxlength="20" required value="<?= htmlspecialchars((string) ($values['whatsapp'] ?: ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
                <?php if (isset($errors['phone'])): ?><small class="field-error"><?= htmlspecialchars($errors['phone'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <?php if (isset($errors['whatsapp'])): ?><small class="field-error"><?= htmlspecialchars($errors['whatsapp'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>E-mail de contato<input type="email" name="contact_email" maxlength="190" value="<?= htmlspecialchars((string) ($values['contact_email'] ?? ''), ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['contact_email'])): ?><small class="field-error"><?= htmlspecialchars($errors['contact_email'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label class="availability-check"><input type="checkbox" name="contact_email_public" value="1" <?= (int) $values['contact_email_public'] === 1 ? 'checked' : '' ?>> Autorizar exibição pública deste e-mail</label>
                <div class="panel-form-grid">
                    <label>Bairro<input name="neighborhood" maxlength="120" value="<?= htmlspecialchars($values['neighborhood'], ENT_QUOTES, 'UTF-8') ?>"></label>
                    <label>Cidade<input name="city" maxlength="120" value="<?= htmlspecialchars($values['city'], ENT_QUOTES, 'UTF-8') ?>"></label>
                </div>
                <label>UF<input name="state" maxlength="2" value="<?= htmlspecialchars($values['state'], ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['state'])): ?><small class="field-error"><?= htmlspecialchars($errors['state'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Regiões atendidas<textarea name="regions_served" rows="3" maxlength="5000"><?= htmlspecialchars($values['regions_served'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <?php if (isset($errors['regions_served'])): ?><small class="field-error"><?= htmlspecialchars($errors['regions_served'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Especialidades<textarea name="specialties" rows="3" maxlength="2000" placeholder="Descreva suas especialidades"><?= htmlspecialchars($values['specialties'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <?php if (isset($errors['specialties'])): ?><small class="field-error"><?= htmlspecialchars($errors['specialties'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label>Horários de atendimento<textarea name="business_hours" rows="3" maxlength="1500" placeholder="Ex.: Seg–Sex, 8h às 18h"><?= htmlspecialchars($values['business_hours'], ENT_QUOTES, 'UTF-8') ?></textarea></label>
                <?php if (isset($errors['business_hours'])): ?><small class="field-error"><?= htmlspecialchars($errors['business_hours'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <fieldset class="category-checks" id="categorias"><legend>Categorias</legend>
                    <?php foreach ($categories as $category): ?>
                        <label><input type="checkbox" name="categories[]" value="<?= (int) $category['id'] ?>" <?= in_array((int) $category['id'], $selectedCategories, true) ? 'checked' : '' ?>> <?= htmlspecialchars((string) $category['name'], ENT_QUOTES, 'UTF-8') ?></label>
                    <?php endforeach; ?>
                </fieldset>
                <?php if (isset($errors['categories'])): ?><small class="field-error"><?= htmlspecialchars($errors['categories'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <label class="availability-check"><input type="checkbox" name="is_available" value="1" <?= (int) $values['is_available'] === 1 ? 'checked' : '' ?>> Disponível para novos contatos</label>
                <button class="button button-primary" type="submit">Salvar perfil</button>
            </form>
            <article class="panel-card" style="margin-top:18px"><h2>Portfólio</h2><p>Adicione fotos de trabalhos realizados e gerencie as legendas.</p><a class="button button-ghost" href="<?= htmlspecialchars(appUrl('/painel/portfolio.php'), ENT_QUOTES, 'UTF-8') ?>">Gerenciar galeria</a></article>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
