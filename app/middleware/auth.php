<?php

declare(strict_types=1);

require_once __DIR__ . '/../helpers/security.php';
require_once __DIR__ . '/../services/auth_service.php';

function requireAuthenticatedRole(array $allowedRoles, bool $requireApprovedProfessional = false): array
{
    if (!is_array($_SESSION['auth'] ?? null)) {
        setFlashMessage('error', 'Entre na sua conta para continuar.');
        redirectTo('/login.php');
    }

    try {
        $user = authenticatedUser(getDatabaseConnection());
    } catch (Throwable $exception) {
        error_log('[auth middleware] ' . $exception->getMessage());
        http_response_code(503);
        exit('O servico de autenticacao esta temporariamente indisponivel.');
    }

    if ($user === null) {
        if (session_status() === PHP_SESSION_ACTIVE) {
            setFlashMessage('error', 'Entre na sua conta para continuar.');
        }
        redirectTo('/login.php');
    }

    if (!in_array((string) $user['role'], $allowedRoles, true)) {
        http_response_code(403);
        echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Acesso negado</title>';
        echo '<main><h1>Acesso negado</h1><p>Sua conta nao tem permissao para acessar esta area.</p>';
        echo '<a href="' . htmlspecialchars(appUrl('/'), ENT_QUOTES, 'UTF-8') . '">Voltar ao inicio</a></main></html>';
        exit;
    }

    if (
        $requireApprovedProfessional
        && $user['role'] === 'professional'
        && !isApprovedProfessional(getDatabaseConnection(), (int) $user['id'])
    ) {
        http_response_code(403);
        echo '<!doctype html><html lang="pt-BR"><meta charset="utf-8"><title>Perfil aguardando aprovação</title>';
        echo '<main><h1>Perfil aguardando aprovação</h1>';
        echo '<p>Esta área ficará disponível após a aprovação do seu perfil profissional.</p>';
        echo '<a href="' . htmlspecialchars(appUrl('/painel/perfil.php'), ENT_QUOTES, 'UTF-8') . '">Revisar meu perfil</a></main></html>';
        exit;
    }

    return $user;
}

function isApprovedProfessional(PDO $database, int $userId): bool
{
    $statement = $database->prepare(
        'SELECT status FROM professionals WHERE user_id = :user_id LIMIT 1'
    );
    $statement->execute(['user_id' => $userId]);

    return $statement->fetchColumn() === 'approved';
}
