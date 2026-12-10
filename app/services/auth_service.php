<?php

declare(strict_types=1);

require_once __DIR__ . '/auth_validation.php';
require_once __DIR__ . '/rate_limiter.php';

function createAccount(PDO $database, array $input): array
{
    $validated = validateRegistration($input);

    if ($validated['errors'] !== []) {
        return ['errors' => $validated['errors'], 'values' => $validated['values']];
    }

    $values = $validated['values'];
    $duplicate = $database->prepare(
        'SELECT email, phone FROM users WHERE email = :email OR phone = :phone LIMIT 1'
    );
    $duplicate->execute([
        'email' => $values['email'],
        'phone' => $values['phone'],
    ]);
    $existing = $duplicate->fetch();

    if (is_array($existing)) {
        $errors = [];
        if (normalizeEmail((string) $existing['email']) === $values['email']) {
            $errors['email'] = 'Este e-mail já está cadastrado.';
        }
        if (
            $existing['phone'] !== null
            && hash_equals((string) $existing['phone'], (string) $values['phone'])
        ) {
            $errors['phone'] = 'Este telefone já está cadastrado.';
        }

        return ['errors' => $errors, 'values' => $values];
    }

    $database->beginTransaction();

    try {
        $insertUser = $database->prepare(
            "INSERT INTO users (name, email, password_hash, phone, role, status, created_at, updated_at)
             VALUES (:name, :email, :password_hash, :phone, :role, 'active', UTC_TIMESTAMP(), UTC_TIMESTAMP())"
        );
        $insertUser->execute([
            'name' => $values['name'],
            'email' => $values['email'],
            'password_hash' => password_hash($validated['password'], PASSWORD_DEFAULT),
            'phone' => $values['phone'],
            'role' => $values['role'],
        ]);
        $userId = (int) $database->lastInsertId();

        if ($values['role'] === 'professional') {
            $baseSlug = createSlug($values['name']);
            $slug = $baseSlug . '-' . bin2hex(random_bytes(4));
            $insertProfessional = $database->prepare(
                "INSERT INTO professionals
                    (user_id, professional_name, slug, whatsapp, status, city, state, created_at, updated_at)
                 VALUES
                    (:user_id, :professional_name, :slug, :whatsapp, 'pending', '', '', UTC_TIMESTAMP(), UTC_TIMESTAMP())"
            );
            $insertProfessional->execute([
                'user_id' => $userId,
                'professional_name' => $values['name'],
                'slug' => $slug,
                'whatsapp' => $values['phone'],
            ]);
        }

        $database->commit();

        return ['errors' => [], 'values' => $values, 'user_id' => $userId];
    } catch (PDOException $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }

        if (($exception->errorInfo[1] ?? null) === 1062) {
            return [
                'errors' => ['email' => 'Este e-mail ou telefone já está cadastrado.'],
                'values' => $values,
            ];
        }

        throw $exception;
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }

        throw $exception;
    }
}

function createSlug(string $value): string
{
    $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $value);
    $slug = strtolower(is_string($ascii) ? $ascii : $value);
    $slug = preg_replace('/[^a-z0-9]+/', '-', $slug);
    $slug = trim(is_string($slug) ? $slug : '', '-');

    return $slug !== '' ? substr($slug, 0, 140) : 'profissional';
}

function authenticateUser(PDO $database, string $email, string $password): array
{
    $email = normalizeEmail($email);
    $subjectHash = hash('sha256', $email);
    $ipHash = clientIpHash();

    if (strlen($password) > 72) {
        recordAuthAttempt($database, 'login', $subjectHash, $ipHash);

        return ['success' => false, 'limited' => false];
    }

    if (
        authAttemptCountBySubject($database, 'login', $subjectHash, 15) >= 5
        || authAttemptCountByIp($database, 'login', $ipHash, 15) >= 30
    ) {
        return ['success' => false, 'limited' => true];
    }

    $statement = $database->prepare(
        'SELECT id, name, email, password_hash, role, status, auth_version
         FROM users WHERE email = :email LIMIT 1'
    );
    $statement->execute(['email' => $email]);
    $user = $statement->fetch();
    static $dummyPasswordHash = null;
    $dummyPasswordHash ??= password_hash(bin2hex(random_bytes(32)), PASSWORD_DEFAULT);

    if (
        !is_array($user)
        || $user['status'] !== 'active'
    ) {
        password_verify($password, $dummyPasswordHash);
        recordAuthAttempt($database, 'login', $subjectHash, $ipHash);

        return ['success' => false, 'limited' => false];
    }

    if (!password_verify($password, (string) $user['password_hash'])) {
        recordAuthAttempt($database, 'login', $subjectHash, $ipHash);

        return ['success' => false, 'limited' => false];
    }

    clearAuthAttemptsBySubject($database, 'login', $subjectHash);

    if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
        $rehash = $database->prepare('UPDATE users SET password_hash = :hash WHERE id = :id');
        $rehash->execute([
            'hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $user['id'],
        ]);
    }

    return ['success' => true, 'user' => $user];
}

function establishAuthenticatedSession(array $user): void
{
    if (!session_regenerate_id(true)) {
        throw new RuntimeException('Nao foi possivel renovar a sessao autenticada.');
    }

    $_SESSION = [
        'session_started_at' => time(),
        'last_activity_at' => time(),
        '_csrf_token' => bin2hex(random_bytes(32)),
        'auth' => [
            'user_id' => (int) $user['id'],
            'name' => (string) $user['name'],
            'role' => (string) $user['role'],
            'auth_version' => (int) $user['auth_version'],
        ],
    ];
}

function authenticatedUser(PDO $database): ?array
{
    $sessionUser = $_SESSION['auth'] ?? null;

    if (
        !is_array($sessionUser)
        || !isset($sessionUser['user_id'], $sessionUser['auth_version'])
    ) {
        return null;
    }

    $statement = $database->prepare(
        'SELECT id, name, email, role, status, auth_version
         FROM users WHERE id = :id LIMIT 1'
    );
    $statement->execute(['id' => $sessionUser['user_id']]);
    $user = $statement->fetch();

    if (
        !is_array($user)
        || $user['status'] !== 'active'
        || (int) $user['auth_version'] !== (int) $sessionUser['auth_version']
    ) {
        clearAuthenticatedSession();

        return null;
    }

    $_SESSION['auth']['name'] = (string) $user['name'];
    $_SESSION['auth']['role'] = (string) $user['role'];

    return $user;
}

function clearAuthenticatedSession(): void
{
    $_SESSION = [];

    if (ini_get('session.use_cookies')) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', [
            'expires' => time() - 42000,
            'path' => $params['path'],
            'domain' => $params['domain'],
            'secure' => $params['secure'],
            'httponly' => $params['httponly'],
            'samesite' => $params['samesite'] ?? 'Lax',
        ]);
    }

    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
}

function roleHome(string $role): string
{
    return match ($role) {
        'admin' => '/admin/index.php',
        'professional' => '/painel/index.php',
        default => '/',
    };
}

function isValidPasswordResetBaseUrl(string $baseUrl, string $environment): bool
{
    $parts = parse_url($baseUrl);

    return $baseUrl !== ''
        && is_array($parts)
        && !empty($parts['host'])
        && !isset($parts['user'])
        && !isset($parts['pass'])
        && !isset($parts['query'])
        && !isset($parts['fragment'])
        && (
            strtolower((string) ($parts['scheme'] ?? '')) === 'https'
            || $environment !== 'production'
        )
        && preg_match('/[\r\n]/', $baseUrl) !== 1;
}

function requestPasswordReset(PDO $database, string $email): void
{
    $normalizedEmail = normalizeEmail($email);
    $subjectHash = hash('sha256', $normalizedEmail);
    $ipHash = clientIpHash();

    if (
        authAttemptCountBySubject($database, 'password_reset', $subjectHash, 60) >= 3
        || authAttemptCountByIp($database, 'password_reset', $ipHash, 60) >= 10
    ) {
        return;
    }

    recordAuthAttempt($database, 'password_reset', $subjectHash, $ipHash);

    $lookup = $database->prepare(
        "SELECT id, email, name FROM users WHERE email = :email AND status = 'active' LIMIT 1"
    );
    $lookup->execute(['email' => $normalizedEmail]);
    $user = $lookup->fetch();

    if (!is_array($user)) {
        return;
    }

    $token = bin2hex(random_bytes(32));
    $tokenHash = hash('sha256', $token);
    $saveToken = $database->prepare(
        'UPDATE users
         SET reset_token_hash = :token_hash,
             reset_token_expires_at = UTC_TIMESTAMP() + INTERVAL 1 HOUR
         WHERE id = :id'
    );
    $saveToken->execute([
        'token_hash' => $tokenHash,
        'id' => $user['id'],
    ]);

    $baseUrl = (string) envValue('APP_BASE_URL', '');
    if (!isValidPasswordResetBaseUrl($baseUrl, (string) envValue('APP_ENV', 'production'))) {
        throw new RuntimeException('APP_BASE_URL precisa ser uma URL base HTTPS valida em producao.');
    }

    $resetUrl = $baseUrl . '/redefinir-senha.php?token=' . urlencode($token);
    sendPasswordResetEmail((string) $user['email'], (string) $user['name'], $resetUrl);
}

function resetPassword(PDO $database, string $token, string $password, string $confirmation): array
{
    $errors = validateNewPassword($password, $confirmation);

    if ($errors !== []) {
        return $errors;
    }

    if (preg_match('/^[a-f0-9]{64}$/', $token) !== 1) {
        return ['token' => 'Este link de recuperação é inválido ou expirou.'];
    }

    $tokenHash = hash('sha256', $token);
    $database->beginTransaction();

    try {
        $find = $database->prepare(
            "SELECT id FROM users
             WHERE reset_token_hash = :token_hash
               AND reset_token_expires_at > UTC_TIMESTAMP()
               AND status = 'active'
             LIMIT 1 FOR UPDATE"
        );
        $find->execute(['token_hash' => $tokenHash]);
        $userId = $find->fetchColumn();

        if ($userId === false) {
            $database->rollBack();

            return ['token' => 'Este link de recuperação é inválido ou expirou.'];
        }

        $update = $database->prepare(
            'UPDATE users
             SET password_hash = :password_hash,
                 reset_token_hash = NULL,
                 reset_token_expires_at = NULL,
                 auth_version = auth_version + 1,
                 updated_at = UTC_TIMESTAMP()
             WHERE id = :id'
        );
        $update->execute([
            'password_hash' => password_hash($password, PASSWORD_DEFAULT),
            'id' => $userId,
        ]);
        $database->commit();

        return [];
    } catch (Throwable $exception) {
        if ($database->inTransaction()) {
            $database->rollBack();
        }

        throw $exception;
    }
}
