<?php

declare(strict_types=1);

require_once __DIR__ . '/../app/services/auth_validation.php';
require_once __DIR__ . '/../app/services/auth_service.php';
require_once __DIR__ . '/../app/helpers/security.php';
require_once __DIR__ . '/../app/middleware/auth.php';
require_once __DIR__ . '/../app/services/rate_limiter.php';

$failures = [];
$assert = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) {
        $failures[] = $message;
    }
};

$assert(normalizeEmail('  Example@Example.COM ') === 'example@example.com', 'Email normalization');
$assert(
    normalizeBrazilianPhone('(11) 99999-1234') === '5511999991234',
    'Brazilian mobile phone normalization'
);
$assert(
    normalizeBrazilianPhone('+55 (21) 3333-1234') === '552133331234',
    'Brazilian landline phone normalization'
);
$assert(normalizeBrazilianPhone('123') === null, 'Invalid phone rejection');

$validRegistration = validateRegistration([
    'name' => 'Pessoa de Teste',
    'email' => 'Pessoa@example.com',
    'phone' => '(11) 99999-1234',
    'role' => 'resident',
    'password' => 'correct-horse-battery',
    'password_confirmation' => 'correct-horse-battery',
]);
$assert($validRegistration['errors'] === [], 'Valid resident registration');
$assert($validRegistration['values']['email'] === 'pessoa@example.com', 'Normalized registration email');
$assert($validRegistration['values']['phone'] === '5511999991234', 'Normalized registration phone');

$professionalRegistration = validateRegistration([
    'name' => 'Profissional de Teste',
    'email' => 'professional@example.com',
    'phone' => '21988887777',
    'role' => 'professional',
    'password' => 'correct-horse-battery',
    'password_confirmation' => 'correct-horse-battery',
]);
$assert($professionalRegistration['errors'] === [], 'Valid professional registration');

$invalidRegistration = validateRegistration([
    'name' => '',
    'email' => 'invalid',
    'phone' => '12',
    'role' => 'admin',
    'password' => 'weak',
    'password_confirmation' => 'different',
]);
$assert(isset($invalidRegistration['errors']['name']), 'Required name validation');
$assert(isset($invalidRegistration['errors']['email']), 'Email validation');
$assert(isset($invalidRegistration['errors']['phone']), 'Phone validation');
$assert(isset($invalidRegistration['errors']['role']), 'Role allowlist');
$assert(isset($invalidRegistration['errors']['password']), 'Password strength validation');
$assert(isset($invalidRegistration['errors']['password_confirmation']), 'Password confirmation validation');
$assert(
    isset(validateNewPassword('short', 'short')['password']),
    'Password reset strength validation'
);
$assert(roleHome('resident') === '/', 'Resident redirect target');
$assert(roleHome('professional') === '/painel/index.php', 'Professional redirect target');
$assert(roleHome('admin') === '/admin/index.php', 'Admin redirect target');
$assert(
    isValidPasswordResetBaseUrl('https://example.test', 'production'),
    'HTTPS password reset base URL accepted in production'
);
$assert(
    !isValidPasswordResetBaseUrl('http://example.test', 'production'),
    'HTTP password reset base URL rejected in production'
);
$assert(
    isValidPasswordResetBaseUrl('http://localhost:8080', 'development'),
    'Local HTTP password reset base URL accepted in development'
);
$assert(
    !isValidPasswordResetBaseUrl('https://user:pass@example.test', 'production'),
    'Credential-bearing password reset base URL rejected'
);

$approvalDatabase = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$approvalDatabase->exec(
    'CREATE TABLE professionals (user_id INTEGER PRIMARY KEY, status TEXT NOT NULL)'
);
$approvalDatabase->exec(
    "INSERT INTO professionals (user_id, status) VALUES (10, 'pending'), (11, 'approved'), (12, 'blocked')"
);
$assert(!isApprovedProfessional($approvalDatabase, 10), 'Pending professional is not approved');
$assert(isApprovedProfessional($approvalDatabase, 11), 'Approved professional status');
$assert(!isApprovedProfessional($approvalDatabase, 12), 'Blocked professional is not approved');
$assert(!isApprovedProfessional($approvalDatabase, 13), 'Missing professional is not approved');

$rateDatabase = new PDO('sqlite::memory:', null, null, [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);
$rateDatabase->exec(
    'CREATE TABLE auth_attempts (
        action TEXT NOT NULL,
        subject_hash TEXT NOT NULL,
        ip_hash TEXT NOT NULL,
        attempted_at TEXT NOT NULL
    )'
);
for ($attempt = 0; $attempt < 5; $attempt++) {
    recordAuthAttempt($rateDatabase, 'login', 'email-hash-' . $attempt, 'shared-ip-hash');
}
$assert(
    authAttemptCountByIp($rateDatabase, 'login', 'shared-ip-hash', 15) === 5,
    'Login rate limit counts attempts by IP on the server'
);
clearAuthAttemptsBySubject($rateDatabase, 'login', 'email-hash-0');
$assert(
    authAttemptCountBySubject($rateDatabase, 'login', 'email-hash-0', 15) === 0,
    'Successful login clears the authenticated account rate-limit attempts'
);
$assert(
    authAttemptCountByIp($rateDatabase, 'login', 'shared-ip-hash', 15) === 4,
    'Successful login preserves rate-limit attempts for other accounts on the IP'
);

session_start();
$_SESSION['pre_authentication_state'] = 'must be removed';
$previousSessionId = session_id();
establishAuthenticatedSession([
    'id' => 42,
    'name' => 'Teste',
    'role' => 'professional',
    'auth_version' => 0,
]);
$assert(session_id() !== $previousSessionId, 'Session ID rotates after authentication');
$assert(!isset($_SESSION['pre_authentication_state']), 'Pre-authentication session data is discarded');
$assert(($_SESSION['auth']['role'] ?? null) === 'professional', 'Authenticated role is stored');

$csrf = csrfToken();
$assert(verifyCsrfToken($csrf), 'Valid CSRF token');
$assert(!verifyCsrfToken('incorrect'), 'Invalid CSRF token rejection');
clearAuthenticatedSession();
$assert(session_status() === PHP_SESSION_NONE, 'Logout destroys the PHP session');

session_name('phase3_expiry_test');
session_start();
$_SESSION = [
    'session_started_at' => time(),
    'last_activity_at' => time() - 7200,
    'auth' => ['user_id' => 42],
];
require __DIR__ . '/../app/bootstrap.php';
$assert(!isset($_SESSION['auth']), 'Idle session expiry clears authentication');
clearAuthenticatedSession();

if ($failures !== []) {
    foreach ($failures as $failure) {
        fwrite(STDERR, 'FAIL: ' . $failure . PHP_EOL);
    }
    exit(1);
}

echo "Auth validation and session tests passed." . PHP_EOL;
