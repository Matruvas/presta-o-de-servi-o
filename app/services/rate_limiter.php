<?php

declare(strict_types=1);

function authAttemptCount(PDO $database, string $action, string $subjectHash, string $ipHash, int $windowMinutes): int
{
    $statement = $database->prepare(
        "SELECT COUNT(*) FROM auth_attempts
         WHERE action = :action
           AND attempted_at >= UTC_TIMESTAMP() - INTERVAL :window_minutes MINUTE
           AND (subject_hash = :subject_hash OR ip_hash = :ip_hash)"
    );
    $statement->bindValue(':action', $action);
    $statement->bindValue(':window_minutes', $windowMinutes, PDO::PARAM_INT);
    $statement->bindValue(':subject_hash', $subjectHash);
    $statement->bindValue(':ip_hash', $ipHash);
    $statement->execute();

    return (int) $statement->fetchColumn();
}

function recordAuthAttempt(PDO $database, string $action, string $subjectHash, string $ipHash): void
{
    $statement = $database->prepare(
        'INSERT INTO auth_attempts (action, subject_hash, ip_hash, attempted_at)
         VALUES (:action, :subject_hash, :ip_hash, UTC_TIMESTAMP())'
    );
    $statement->execute([
        'action' => $action,
        'subject_hash' => $subjectHash,
        'ip_hash' => $ipHash,
    ]);
}

function clearAuthAttempts(PDO $database, string $action, string $subjectHash, string $ipHash): void
{
    $statement = $database->prepare(
        'DELETE FROM auth_attempts WHERE action = :action AND subject_hash = :subject_hash AND ip_hash = :ip_hash'
    );
    $statement->execute([
        'action' => $action,
        'subject_hash' => $subjectHash,
        'ip_hash' => $ipHash,
    ]);
}
