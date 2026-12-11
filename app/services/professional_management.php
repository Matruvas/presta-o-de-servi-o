<?php

declare(strict_types=1);

require_once __DIR__ . '/auth_validation.php';

function professionalInputString(array $input, string $key): string
{
    $value = $input[$key] ?? '';

    return is_string($value) ? trim($value) : '';
}

function validateProfessionalProfileInput(array $input, array $allowedCategoryIds): array
{
    $values = [
        'professional_name' => professionalInputString($input, 'professional_name'),
        'description' => professionalInputString($input, 'description'),
        'phone' => normalizeBrazilianPhone(professionalInputString($input, 'phone')),
        'whatsapp' => normalizeBrazilianPhone(professionalInputString($input, 'whatsapp')),
        'contact_email' => normalizeEmail(professionalInputString($input, 'contact_email')),
        'neighborhood' => professionalInputString($input, 'neighborhood'),
        'city' => professionalInputString($input, 'city'),
        'state' => strtoupper(professionalInputString($input, 'state')),
        'regions_served' => professionalInputString($input, 'regions_served'),
        'specialties' => professionalInputString($input, 'specialties'),
        'business_hours' => professionalInputString($input, 'business_hours'),
        'contact_email_public' => in_array($input['contact_email_public'] ?? null, ['1', 1], true) ? 1 : 0,
        'is_available' => in_array($input['is_available'] ?? null, ['1', 1], true) ? 1 : 0,
    ];
    $errors = [];

    if (mb_strlen($values['professional_name'], 'UTF-8') < 2 || mb_strlen($values['professional_name'], 'UTF-8') > 160) {
        $errors['professional_name'] = 'Informe um nome profissional válido.';
    }
    if (mb_strlen($values['description'], 'UTF-8') > 3000) {
        $errors['description'] = 'A apresentação pode ter até 3000 caracteres.';
    }
    if ($values['phone'] === null) {
        $errors['phone'] = 'Informe um telefone válido com DDD.';
    }
    if ($values['whatsapp'] === null) {
        $errors['whatsapp'] = 'Informe um WhatsApp válido com DDD.';
    }
    if (
        $values['contact_email'] !== ''
        && (filter_var($values['contact_email'], FILTER_VALIDATE_EMAIL) === false
            || strlen($values['contact_email']) > 190)
    ) {
        $errors['contact_email'] = 'Informe um e-mail de contato válido.';
    }
    if ($values['contact_email'] === '') {
        $values['contact_email'] = null;
        $values['contact_email_public'] = 0;
    }
    foreach (['neighborhood' => 120, 'city' => 120, 'regions_served' => 5000, 'specialties' => 2000, 'business_hours' => 1500] as $field => $limit) {
        if (mb_strlen($values[$field], 'UTF-8') > $limit) {
            $errors[$field] = 'Este campo excede o limite permitido.';
        }
    }
    if ($values['state'] !== '' && !preg_match('/^[A-Z]{2}$/', $values['state'])) {
        $errors['state'] = 'Informe uma UF com duas letras.';
    }

    $submittedCategories = $input['categories'] ?? [];
    if (!is_array($submittedCategories)) {
        $submittedCategories = [];
        $errors['categories'] = 'Seleção de categorias inválida.';
    }
    $categories = [];
    foreach ($submittedCategories as $categoryId) {
        $categoryId = filter_var($categoryId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        if ($categoryId === false || !in_array((int) $categoryId, $allowedCategoryIds, true)) {
            $errors['categories'] = 'Selecione apenas categorias disponíveis.';
            break;
        }
        $categories[] = (int) $categoryId;
    }

    return [
        'values' => $values,
        'categories' => array_values(array_unique($categories)),
        'errors' => $errors,
    ];
}

function professionalStatusTransition(string $currentStatus, string $action, string $reason): array
{
    $reason = trim($reason);
    if (mb_strlen($reason, 'UTF-8') > 500) {
        return ['status' => null, 'suspended_from_status' => null, 'reason' => 'A justificativa pode ter até 500 caracteres.'];
    }

    return match ($action) {
        'approve' => $currentStatus === 'blocked'
            ? ['status' => null, 'suspended_from_status' => null, 'reason' => 'Reative o perfil suspenso antes de aprová-lo.']
            : ['status' => 'approved', 'suspended_from_status' => null, 'reason' => null],
        'reject' => !in_array($currentStatus, ['pending', 'rejected'], true)
            ? ['status' => null, 'suspended_from_status' => null, 'reason' => 'Somente cadastros pendentes ou rejeitados podem ser rejeitados.']
            : ($reason === ''
                ? ['status' => null, 'suspended_from_status' => null, 'reason' => 'Informe a justificativa da rejeição.']
                : ['status' => 'rejected', 'suspended_from_status' => null, 'reason' => null]),
        'suspend' => $currentStatus === 'blocked'
            ? ['status' => null, 'suspended_from_status' => null, 'reason' => 'Este perfil já está suspenso.']
            : ($reason === ''
                ? ['status' => null, 'suspended_from_status' => null, 'reason' => 'Informe o motivo da suspensão.']
                : ['status' => 'blocked', 'suspended_from_status' => $currentStatus, 'reason' => null]),
        'reactivate' => $currentStatus !== 'blocked'
            ? ['status' => null, 'suspended_from_status' => null, 'reason' => 'Somente perfis suspensos podem ser reativados.']
            : ['status' => 'restore', 'suspended_from_status' => null, 'reason' => null],
        default => ['status' => null, 'suspended_from_status' => null, 'reason' => 'Operação inválida.'],
    };
}

function professionalRejectionReasonAfterTransition(
    ?string $currentReason,
    string $action,
    string $newStatus,
    string $submittedReason
): ?string {
    if ($action === 'reject' && $newStatus === 'rejected') {
        return trim($submittedReason);
    }

    if (in_array($newStatus, ['rejected', 'blocked'], true)) {
        return $currentReason;
    }

    return null;
}

function validateProfessionalImageUpload(array $file, bool $required = false, int $maximumBytes = 5242880): array
{
    $uploadError = filter_var($file['error'] ?? UPLOAD_ERR_NO_FILE, FILTER_VALIDATE_INT);
    if ($uploadError === UPLOAD_ERR_NO_FILE) {
        return [
            'errors' => $required ? ['image' => 'Selecione uma imagem.'] : [],
            'mime' => null,
            'extension' => null,
        ];
    }

    if ($uploadError !== UPLOAD_ERR_OK) {
        return ['errors' => ['image' => 'O upload da imagem não foi concluído. Tente novamente.'], 'mime' => null, 'extension' => null];
    }

    $temporaryPath = $file['tmp_name'] ?? null;
    $reportedSize = filter_var($file['size'] ?? null, FILTER_VALIDATE_INT);
    if (!is_string($temporaryPath) || $reportedSize === false) {
        return ['errors' => ['image' => 'Os dados do arquivo enviado são inválidos.'], 'mime' => null, 'extension' => null];
    }
    if ($temporaryPath === '' || !is_file($temporaryPath) || !is_readable($temporaryPath)) {
        return ['errors' => ['image' => 'O arquivo enviado não está disponível.'], 'mime' => null, 'extension' => null];
    }
    $actualSize = filesize($temporaryPath);
    if ($actualSize === false || $actualSize < 1 || $actualSize > $maximumBytes || $reportedSize !== $actualSize) {
        return ['errors' => ['image' => 'A imagem deve ter no máximo 5 MB.'], 'mime' => null, 'extension' => null];
    }

    $fileInfo = new finfo(FILEINFO_MIME_TYPE);
    $mime = $fileInfo->file($temporaryPath);
    $imageInfo = getimagesize($temporaryPath);
    $extensions = [
        'image/jpeg' => ['extension' => 'jpg', 'type' => IMAGETYPE_JPEG],
        'image/png' => ['extension' => 'png', 'type' => IMAGETYPE_PNG],
        'image/webp' => ['extension' => 'webp', 'type' => IMAGETYPE_WEBP],
    ];
    if (
        !is_string($mime)
        || !isset($extensions[$mime])
        || !is_array($imageInfo)
        || ($imageInfo['mime'] ?? null) !== $mime
        || ($imageInfo[2] ?? null) !== $extensions[$mime]['type']
    ) {
        return ['errors' => ['image' => 'Formato inválido. Envie uma imagem JPEG, PNG ou WebP.'], 'mime' => null, 'extension' => null];
    }

    $width = (int) ($imageInfo[0] ?? 0);
    $height = (int) ($imageInfo[1] ?? 0);
    if ($width < 1 || $height < 1 || $width > 8000 || $height > 8000 || $width * $height > 24000000) {
        return ['errors' => ['image' => 'As dimensões da imagem excedem o limite permitido.'], 'mime' => null, 'extension' => null];
    }

    return [
        'errors' => [],
        'mime' => $mime,
        'extension' => $extensions[$mime]['extension'],
    ];
}

function storeProfessionalImage(array $file, string $area): string
{
    $areas = [
        'profile' => ['directory' => 'profissionais', 'relative' => 'uploads/profissionais'],
        'portfolio' => ['directory' => 'trabalhos', 'relative' => 'uploads/trabalhos'],
    ];
    if (!isset($areas[$area])) {
        throw new InvalidArgumentException('Área de upload inválida.');
    }

    $validation = validateProfessionalImageUpload($file);
    if ($validation['errors'] !== [] || !is_string($validation['extension'])) {
        throw new RuntimeException('Imagem inválida para armazenamento.');
    }

    $root = dirname(__DIR__, 2) . '/public_html/uploads/' . $areas[$area]['directory'];
    if (!is_dir($root) && !mkdir($root, 0755, true) && !is_dir($root)) {
        throw new RuntimeException('Não foi possível preparar o diretório de imagens.');
    }
    if (!is_writable($root) || !chmod($root, 0755)) {
        throw new RuntimeException('O diretório de imagens não permite gravação segura.');
    }

    $filename = bin2hex(random_bytes(32)) . '.' . $validation['extension'];
    $destination = $root . '/' . $filename;
    if (!move_uploaded_file((string) $file['tmp_name'], $destination)) {
        throw new RuntimeException('Não foi possível armazenar a imagem enviada.');
    }
    if (!chmod($destination, 0644)) {
        unlink($destination);
        throw new RuntimeException('Não foi possível aplicar permissões seguras à imagem.');
    }

    return $areas[$area]['relative'] . '/' . $filename;
}

function managedProfessionalImagePath(string $relativePath, string $area): ?string
{
    $directories = [
        'profile' => 'profissionais',
        'portfolio' => 'trabalhos',
    ];
    if (!isset($directories[$area])) {
        return null;
    }

    $directory = $directories[$area];
    if (!preg_match(
        '#^uploads/' . preg_quote($directory, '#') . '/[a-f0-9]{64}\.(?:jpg|png|webp)$#D',
        $relativePath
    )) {
        return null;
    }

    $uploadRoot = realpath(dirname(__DIR__, 2) . '/public_html/uploads/' . $directory);
    $filePath = realpath(dirname(__DIR__, 2) . '/public_html/' . $relativePath);
    if ($uploadRoot === false || $filePath === false || !str_starts_with($filePath, $uploadRoot . DIRECTORY_SEPARATOR)) {
        return null;
    }

    return $filePath;
}

function deleteManagedProfessionalImage(string $relativePath, string $area): void
{
    $path = managedProfessionalImagePath($relativePath, $area);
    if ($path !== null && is_file($path) && !unlink($path)) {
        throw new RuntimeException('Não foi possível remover a imagem armazenada.');
    }
}

function recordProfessionalAdminAction(PDO $database, int $adminId, string $action, int $professionalId, array $details): void
{
    $ipAddress = $_SERVER['REMOTE_ADDR'] ?? null;
    if (!is_string($ipAddress) || filter_var($ipAddress, FILTER_VALIDATE_IP) === false) {
        $ipAddress = null;
    }

    $statement = $database->prepare(
        'INSERT INTO admin_logs (admin_user_id, action, entity_type, entity_id, details, ip_address)
         VALUES (:admin_id, :action, \'professional\', :professional_id, :details, :ip_address)'
    );
    $statement->execute([
        'admin_id' => $adminId,
        'action' => $action,
        'professional_id' => $professionalId,
        'details' => json_encode($details, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE),
        'ip_address' => $ipAddress,
    ]);
}
