<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/services/professional_management.php';
require_once __DIR__ . '/../app/helpers/public_data.php';

$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) {
        $failures[] = $message;
    }
};

$validProfile = validateProfessionalProfileInput([
    'professional_name' => 'Profissional de Teste',
    'description' => 'Apresentação demonstrativa.',
    'phone' => '(11) 99999-1234',
    'whatsapp' => '(11) 99999-1234',
    'contact_email' => 'contato@example.test',
    'contact_email_public' => '1',
    'city' => 'Campinas',
    'state' => 'sp',
    'categories' => ['2', '1', '2'],
    'specialties' => 'Instalação e manutenção',
    'business_hours' => 'Segunda a sexta, 9h às 17h',
    'is_available' => '1',
], [1, 2]);
$assert($validProfile['errors'] === [], 'Valid professional profile passes server validation');
$assert($validProfile['categories'] === [2, 1], 'Duplicate categories are deduplicated');
$assert($validProfile['values']['contact_email_public'] === 1, 'Public email authorization is explicitly opt-in');
$assert($validProfile['values']['state'] === 'SP', 'State code is normalized');

$invalidProfile = validateProfessionalProfileInput([
    'professional_name' => 'X',
    'phone' => '123',
    'whatsapp' => '123',
    'contact_email' => 'invalid',
    'contact_email_public' => '0',
    'is_available' => '0',
    'categories' => ['1', '999', 'bad'],
], [1]);
$assert(isset($invalidProfile['errors']['professional_name']), 'Invalid professional name is rejected');
$assert(isset($invalidProfile['errors']['phone']), 'Invalid profile phone is rejected');
$assert(isset($invalidProfile['errors']['contact_email']), 'Invalid contact email is rejected');
$assert(isset($invalidProfile['errors']['categories']), 'Unapproved category IDs are rejected');
$assert($invalidProfile['values']['contact_email_public'] === 0, 'Non-affirmative email visibility stays private');
$assert($invalidProfile['values']['is_available'] === 0, 'Availability accepts only explicit enabled value');
$arrayProfile = validateProfessionalProfileInput([
    'professional_name' => ['Not a string'],
    'phone' => ['bad'],
    'whatsapp' => ['bad'],
    'categories' => [['1']],
], [1]);
$assert(isset($arrayProfile['errors']['professional_name']), 'Array-valued text fields are rejected');
$assert(isset($arrayProfile['errors']['categories']), 'Nested category IDs are rejected');

$transition = professionalStatusTransition('pending', 'reject', '');
$assert($transition['status'] === null, 'Rejection requires a reason');
$transition = professionalStatusTransition('pending', 'reject', 'Documentação incompleta.');
$assert($transition['status'] === 'rejected', 'Pending professional can be rejected');
$rejectionReason = professionalRejectionReasonAfterTransition(
    null,
    'reject',
    (string) $transition['status'],
    'Documentação incompleta.'
);
$assert($rejectionReason === 'Documentação incompleta.', 'Rejecting a pending professional stores the submitted reason');
$transition = professionalStatusTransition('approved', 'suspend', 'Documentação inconsistente.');
$assert($transition['status'] === 'blocked' && $transition['suspended_from_status'] === 'approved', 'Suspension remembers prior approval');
$professionalStatusBeforeApprovedSuspension = $transition['suspended_from_status'];
$approvedSuspensionReason = professionalRejectionReasonAfterTransition(
    null,
    'suspend',
    (string) $transition['status'],
    'Motivo da suspensão.'
);
$assert($approvedSuspensionReason === null, 'Suspending an approved profile does not invent a rejection reason');
$transition = professionalStatusTransition('blocked', 'reactivate', '');
$assert($transition['status'] === 'restore', 'Only suspended status is eligible for restoration');
$restoredApprovedStatus = $transition['status'] === 'restore'
    ? (string) $professionalStatusBeforeApprovedSuspension
    : (string) $transition['status'];
$restoredApprovedReason = professionalRejectionReasonAfterTransition($approvedSuspensionReason, 'reactivate', (string) $restoredApprovedStatus, '');
$assert($restoredApprovedStatus === 'approved' && $restoredApprovedReason === null, 'Reactivating an approved profile restores approval without a rejection reason');
$rejectedSuspension = professionalStatusTransition('rejected', 'suspend', 'Motivo distinto da suspensão.');
$assert(
    $rejectedSuspension['status'] === 'blocked' && $rejectedSuspension['suspended_from_status'] === 'rejected',
    'Suspension remembers rejected status'
);
$rejectionReason = professionalRejectionReasonAfterTransition(
    $rejectionReason,
    'suspend',
    (string) $rejectedSuspension['status'],
    'Motivo distinto da suspensão.'
);
$assert($rejectionReason === 'Documentação incompleta.', 'Suspending a rejected professional preserves the rejection reason');
$restoredRejectedTransition = professionalStatusTransition('blocked', 'reactivate', '');
$restoredRejectedStatus = $restoredRejectedTransition['status'] === 'restore'
    ? (string) $rejectedSuspension['suspended_from_status']
    : (string) $restoredRejectedTransition['status'];
$restoredRejectedReason = professionalRejectionReasonAfterTransition($rejectionReason, 'reactivate', (string) $restoredRejectedStatus, '');
$assert($restoredRejectedStatus === 'rejected', 'Reactivating a rejected professional restores the rejected status');
$assert($restoredRejectedReason === 'Documentação incompleta.', 'Reactivating a rejected professional preserves its original rejection reason');
$transition = professionalStatusTransition('approved', 'reject', 'Motivo');
$assert($transition['status'] === null, 'Active profile cannot be rejected without first changing status');

$pngPath = tempnam(sys_get_temp_dir(), 'professional-image-');
$pngChunk = static fn (string $type, string $data): string => pack('N', strlen($data)) . $type . $data . pack('N', crc32($type . $data));
$png = "\x89PNG\r\n\x1a\n"
    . $pngChunk('IHDR', pack('N2C5', 1, 1, 8, 6, 0, 0, 0))
    . $pngChunk('IDAT', gzcompress("\x00\xff\xff\xff\xff"))
    . $pngChunk('IEND', '');
file_put_contents($pngPath, $png);
$imageResult = validateProfessionalImageUpload([
    'error' => UPLOAD_ERR_OK,
    'tmp_name' => $pngPath,
    'size' => strlen($png),
    'name' => 'not-trusted.php',
    'type' => 'text/plain',
]);
$assert($imageResult['errors'] === [], 'Valid PNG is accepted based on detected content, not client filename or MIME');
$assert($imageResult['extension'] === 'png', 'Detected PNG receives a safe extension');
$oversizeResult = validateProfessionalImageUpload([
    'error' => UPLOAD_ERR_OK,
    'tmp_name' => $pngPath,
    'size' => strlen($png),
], false, strlen($png) - 1);
$assert(isset($oversizeResult['errors']['image']), 'Files over the configured size limit are rejected');

$largePngPath = tempnam(sys_get_temp_dir(), 'professional-large-image-');
$largePng = "\x89PNG\r\n\x1a\n"
    . $pngChunk('IHDR', pack('N2C5', 8001, 1, 8, 6, 0, 0, 0))
    . $pngChunk('IDAT', gzcompress("\x00" . str_repeat("\xff", 8001 * 4)))
    . $pngChunk('IEND', '');
file_put_contents($largePngPath, $largePng);
$largeImageResult = validateProfessionalImageUpload([
    'error' => UPLOAD_ERR_OK,
    'tmp_name' => $largePngPath,
    'size' => strlen($largePng),
]);
$assert(isset($largeImageResult['errors']['image']), 'Images exceeding the maximum dimension are rejected');

$scriptPath = tempnam(sys_get_temp_dir(), 'professional-script-');
$script = '<?php echo "not an image";';
file_put_contents($scriptPath, $script);
$scriptResult = validateProfessionalImageUpload([
    'error' => UPLOAD_ERR_OK,
    'tmp_name' => $scriptPath,
    'size' => strlen($script),
    'name' => 'picture.png',
    'type' => 'image/png',
]);
$assert(isset($scriptResult['errors']['image']), 'Script payload with an image extension is rejected');
$arrayUploadResult = validateProfessionalImageUpload([
    'error' => UPLOAD_ERR_OK,
    'tmp_name' => ['invalid'],
    'size' => ['invalid'],
]);
$assert(isset($arrayUploadResult['errors']['image']), 'Array-valued upload metadata is rejected');

$assert(
    managedProfessionalImagePath('uploads/profissionais/../../app/bootstrap.php', 'profile') === null,
    'Managed upload path rejects traversal'
);
$assert(
    publicProfessionalPhoto('/uploads/trabalhos/' . str_repeat('a', 64) . '.webp') !== null,
    'Public portfolio path accepts managed image files'
);
$assert(
    publicProfessionalPhoto('/uploads/trabalhos/../../app/config.php') === null,
    'Public image helper rejects path traversal'
);

@unlink($pngPath);
@unlink($largePngPath);
@unlink($scriptPath);

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDERR, 'FAIL: ' . $failure . PHP_EOL);
    }
    exit(1);
}

echo "Professional management validation tests passed." . PHP_EOL;
