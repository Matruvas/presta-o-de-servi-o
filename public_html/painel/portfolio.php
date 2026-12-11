<?php

declare(strict_types=1);

require_once __DIR__ . '/../../app/bootstrap.php';
require_once __DIR__ . '/../../app/config/database.php';
require_once __DIR__ . '/../../app/middleware/auth.php';

$currentUser = requireAuthenticatedRole(['professional'], true);

require_once __DIR__ . '/../../app/helpers/icons.php';
require_once __DIR__ . '/../../app/helpers/public_data.php';
require_once __DIR__ . '/../../app/helpers/security.php';
require_once __DIR__ . '/../../app/services/professional_management.php';

$database = getDatabaseConnection();
$flash = consumeFlashMessage();
$errors = [];
$professionalStatement = $database->prepare('SELECT id FROM professionals WHERE user_id = :user_id');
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
        $photoId = filter_var($_POST['photo_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

        if ($action === 'upload') {
            $caption = professionalInputString($_POST, 'caption');
            if (mb_strlen($caption, 'UTF-8') > 160) {
                $errors['caption'] = 'A legenda pode ter até 160 caracteres.';
            }
            $upload = $_FILES['portfolio_image'] ?? [];
            $validation = validateProfessionalImageUpload(is_array($upload) ? $upload : [], true);
            $errors += $validation['errors'];

            if ($errors === []) {
                $countStatement = $database->prepare(
                    'SELECT COUNT(*) FROM professional_photos WHERE professional_id = :professional_id'
                );
                $countStatement->execute(['professional_id' => $professionalId]);
                if ((int) $countStatement->fetchColumn() >= 20) {
                    $errors['_form'] = 'O portfólio atingiu o limite de 20 imagens.';
                } elseif (!is_uploaded_file((string) ($upload['tmp_name'] ?? ''))) {
                    $errors['_form'] = 'O arquivo recebido não é um upload válido.';
                } else {
                    $storedPath = null;
                    try {
                        $storedPath = storeProfessionalImage($upload, 'portfolio');
                        $sortStatement = $database->prepare(
                            'SELECT COALESCE(MAX(sort_order), -1) + 1
                             FROM professional_photos WHERE professional_id = :professional_id'
                        );
                        $sortStatement->execute(['professional_id' => $professionalId]);
                        $sortOrder = (int) $sortStatement->fetchColumn();
                        $insert = $database->prepare(
                            'INSERT INTO professional_photos (professional_id, file_path, alt_text, sort_order)
                             VALUES (:professional_id, :file_path, :caption, :sort_order)'
                        );
                        $insert->execute([
                            'professional_id' => $professionalId,
                            'file_path' => $storedPath,
                            'caption' => $caption !== '' ? $caption : null,
                            'sort_order' => $sortOrder,
                        ]);
                        setFlashMessage('success', 'Imagem adicionada ao portfólio.');
                        redirectTo('/painel/portfolio.php');
                    } catch (Throwable $exception) {
                        if ($storedPath !== null) {
                            try {
                                deleteManagedProfessionalImage($storedPath, 'portfolio');
                            } catch (Throwable $cleanupException) {
                                error_log('[painel portfolio limpeza upload] ' . $cleanupException->getMessage());
                            }
                        }
                        error_log('[painel portfolio upload] ' . $exception->getMessage());
                        $errors['_form'] = 'Não foi possível adicionar a imagem. Tente novamente.';
                    }
                }
            }
        } elseif (!in_array($action, ['delete', 'caption', 'up', 'down'], true) || $photoId === false) {
            $errors['_form'] = 'Operação inválida.';
        } else {
            $photoStatement = $database->prepare(
                'SELECT id, file_path, alt_text, sort_order
                 FROM professional_photos
                 WHERE id = :photo_id AND professional_id = :professional_id'
            );
            $photoStatement->execute(['photo_id' => $photoId, 'professional_id' => $professionalId]);
            $photo = $photoStatement->fetch();
            if (!is_array($photo)) {
                $errors['_form'] = 'Imagem não encontrada.';
            } elseif ($action === 'delete') {
                $delete = $database->prepare(
                    'DELETE FROM professional_photos WHERE id = :photo_id AND professional_id = :professional_id'
                );
                try {
                    $delete->execute(['photo_id' => $photoId, 'professional_id' => $professionalId]);
                    if ($delete->rowCount() !== 1) {
                        $errors['_form'] = 'Imagem não encontrada.';
                    } else {
                        $fileDeleted = true;
                        try {
                            deleteManagedProfessionalImage((string) $photo['file_path'], 'portfolio');
                        } catch (Throwable $exception) {
                            error_log('[painel portfolio delete] ' . $exception->getMessage());
                            $fileDeleted = false;
                        }
                        setFlashMessage(
                            $fileDeleted ? 'success' : 'error',
                            $fileDeleted
                                ? 'Imagem removida do portfólio.'
                                : 'A imagem foi removida da galeria, mas o arquivo não pôde ser excluído. Avise a administração.'
                        );
                        redirectTo('/painel/portfolio.php');
                    }
                } catch (Throwable $exception) {
                    error_log('[painel portfolio delete] ' . $exception->getMessage());
                    $errors['_form'] = 'Não foi possível remover a imagem agora.';
                }
            } elseif ($action === 'caption') {
                $caption = professionalInputString($_POST, 'caption');
                if (mb_strlen($caption, 'UTF-8') > 160) {
                    $errors['caption'] = 'A legenda pode ter até 160 caracteres.';
                } else {
                    $update = $database->prepare(
                        'UPDATE professional_photos SET alt_text = :caption
                         WHERE id = :photo_id AND professional_id = :professional_id'
                    );
                    try {
                        $update->execute([
                            'caption' => $caption !== '' ? $caption : null,
                            'photo_id' => $photoId,
                            'professional_id' => $professionalId,
                        ]);
                        setFlashMessage('success', 'Legenda atualizada.');
                        redirectTo('/painel/portfolio.php');
                    } catch (Throwable $exception) {
                        error_log('[painel portfolio caption] ' . $exception->getMessage());
                        $errors['_form'] = 'Não foi possível atualizar a legenda agora.';
                    }
                }
            } else {
                $direction = $action === 'up' ? -1 : 1;
                try {
                    $neighbor = $database->prepare(
                        'SELECT id, sort_order FROM professional_photos
                         WHERE professional_id = :professional_id
                           AND sort_order ' . ($direction < 0 ? '<' : '>') . ' :current_order
                         ORDER BY sort_order ' . ($direction < 0 ? 'DESC' : 'ASC') . ', id ' . ($direction < 0 ? 'DESC' : 'ASC') . '
                         LIMIT 1'
                    );
                    $neighbor->execute([
                        'professional_id' => $professionalId,
                        'current_order' => $photo['sort_order'],
                    ]);
                    $other = $neighbor->fetch();
                    if (is_array($other)) {
                        $database->beginTransaction();
                        $move = $database->prepare(
                            'UPDATE professional_photos SET sort_order = :sort_order
                             WHERE id = :photo_id AND professional_id = :professional_id'
                        );
                        $move->execute([
                            'sort_order' => $other['sort_order'],
                            'photo_id' => $photoId,
                            'professional_id' => $professionalId,
                        ]);
                        $move->execute([
                            'sort_order' => $photo['sort_order'],
                            'photo_id' => $other['id'],
                            'professional_id' => $professionalId,
                        ]);
                        $database->commit();
                    } else {
                        $errors['_form'] = 'Esta imagem já está no limite da ordem selecionada.';
                    }
                } catch (Throwable $exception) {
                    if ($database->inTransaction()) {
                        $database->rollBack();
                    }
                    error_log('[painel portfolio order] ' . $exception->getMessage());
                    $errors['_form'] = 'Não foi possível atualizar a ordem das imagens agora.';
                }
                if ($errors === []) {
                    setFlashMessage('success', 'Ordem do portfólio atualizada.');
                    redirectTo('/painel/portfolio.php');
                }
            }
        }
    }
}

$photosStatement = $database->prepare(
    'SELECT id, file_path, alt_text, sort_order, created_at
     FROM professional_photos WHERE professional_id = :professional_id
     ORDER BY sort_order ASC, id ASC'
);
$photosStatement->execute(['professional_id' => $professionalId]);
$photos = $photosStatement->fetchAll();
$postedCaption = professionalInputString($_POST, 'caption');

$pageTitle = 'Portfólio | ' . $appConfig['name'];
require __DIR__ . '/../../app/views/partials/head.php';
require __DIR__ . '/../../app/views/partials/header.php';
?>
<main class="panel-page">
    <div class="container panel-layout">
        <?php require __DIR__ . '/../../app/views/partials/panel-nav.php'; ?>
        <section class="panel-content">
            <div class="section-header"><div><p class="eyebrow">Profissional</p><h1 class="section-heading">Portfólio</h1></div></div>
            <?php if ($flash !== null): ?><div class="form-alert form-alert-<?= htmlspecialchars($flash['type'], ENT_QUOTES, 'UTF-8') ?>" role="status"><?= htmlspecialchars($flash['message'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <?php if (isset($errors['_form'])): ?><div class="form-alert form-alert-error" role="alert"><?= htmlspecialchars($errors['_form'], ENT_QUOTES, 'UTF-8') ?></div><?php endif; ?>
            <form class="panel-form" method="post" enctype="multipart/form-data">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="upload">
                <label>Adicionar imagem<input type="file" name="portfolio_image" accept="image/jpeg,image/png,image/webp" required data-image-preview-input="#portfolio-preview" aria-describedby="portfolio-image-hint"></label>
                <small class="field-hint" id="portfolio-image-hint">JPEG, PNG ou WebP, até 5 MB; limite de 20 imagens. A validação também é feita no servidor.</small>
                <?php if (isset($errors['image'])): ?><small class="field-error"><?= htmlspecialchars($errors['image'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <div class="profile-gallery upload-preview" id="portfolio-preview" aria-live="polite"></div>
                <label>Legenda (opcional)<input type="text" name="caption" maxlength="160" value="<?= htmlspecialchars($postedCaption, ENT_QUOTES, 'UTF-8') ?>"></label>
                <?php if (isset($errors['caption'])): ?><small class="field-error"><?= htmlspecialchars($errors['caption'], ENT_QUOTES, 'UTF-8') ?></small><?php endif; ?>
                <button class="button button-primary" type="submit">Enviar imagem</button>
            </form>

            <div class="panel-table" style="margin-top:20px">
                <?php if ($photos === []): ?>
                    <div class="empty-state"><div class="empty-state-inner"><span class="empty-state-icon"><?= iconSvg('tools') ?></span><h2>Nenhuma imagem no portfólio</h2><p>Adicione fotos autorizadas de trabalhos realizados para exibi-las no perfil público.</p></div></div>
                <?php else: ?>
                    <div class="profile-gallery portfolio-grid">
                        <?php foreach ($photos as $index => $photo): ?>
                            <?php $photoUrl = publicProfessionalPhoto((string) $photo['file_path']); ?>
                            <?php if ($photoUrl !== null): ?>
                                <article class="portfolio-item">
                                    <figure><img src="<?= htmlspecialchars($photoUrl, ENT_QUOTES, 'UTF-8') ?>" alt="<?= htmlspecialchars((string) ($photo['alt_text'] ?: 'Imagem do portfólio'), ENT_QUOTES, 'UTF-8') ?>" loading="lazy"></figure>
                                    <form method="post" class="portfolio-caption-form">
                                        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>">
                                        <input type="hidden" name="action" value="caption">
                                        <input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>">
                                        <label class="sr-only" for="caption-<?= (int) $photo['id'] ?>">Legenda</label>
                                        <input id="caption-<?= (int) $photo['id'] ?>" type="text" name="caption" maxlength="160" value="<?= htmlspecialchars((string) ($photo['alt_text'] ?? ''), ENT_QUOTES, 'UTF-8') ?>" placeholder="Legenda da imagem">
                                        <button class="button button-small button-ghost" type="submit">Salvar legenda</button>
                                    </form>
                                    <div class="row-actions">
                                        <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>"><input type="hidden" name="action" value="up"><button class="button button-small button-ghost" type="submit" <?= $index === 0 ? 'disabled' : '' ?>>Mover para cima</button></form>
                                        <form method="post"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>"><input type="hidden" name="action" value="down"><button class="button button-small button-ghost" type="submit" <?= $index === count($photos) - 1 ? 'disabled' : '' ?>>Mover para baixo</button></form>
                                        <form method="post" onsubmit="return confirm('Excluir esta imagem do portfólio?')"><input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrfToken(), ENT_QUOTES, 'UTF-8') ?>"><input type="hidden" name="photo_id" value="<?= (int) $photo['id'] ?>"><input type="hidden" name="action" value="delete"><button class="button button-small button-danger" type="submit">Excluir</button></form>
                                    </div>
                                </article>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </section>
    </div>
</main>
<?php require __DIR__ . '/../../app/views/partials/footer.php'; ?>
