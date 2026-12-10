<?php

declare(strict_types=1);

function authAttemptCountBySubject(PDO $database, string $action, string $subjectHash, int $windowMinutes): int
{
    $cutoff = gmdate('Y-m-d H:i:s', time() - max(1, $windowMinutes) * 60);
    $statement = $database->prepare(
        "SELECT COUNT(*) FROM auth_attempts
         WHERE action = :action
           AND attempted_at >= :cutoff
           AND subject_hash = :subject_hash"
    );
    $statement->execute([
        'action' => $action,
        'cutoff' => $cutoff,
        'subject_hash' => $subjectHash,
    ]);

    return (int) $statement->fetchColumn();
}

function authAttemptCountByIp(PDO $database, string $action, string $ipHash, int $windowMinutes): int
{
    $cutoff = gmdate('Y-m-d H:i:s', time() - max(1, $windowMinutes) * 60);
    $statement = $database->prepare(
        "SELECT COUNT(*) FROM auth_attempts
         WHERE action = :action
           AND attempted_at >= :cutoff
           AND ip_hash = :ip_hash"
    );
    $statement->execute([
        'action' => $action,
        'cutoff' => $cutoff,
        'ip_hash' => $ipHash,
    ]);

    return (int) $statement->fetchColumn();
}

function recordAuthAttempt(PDO $database, string $action, string $subjectHash, string $ipHash): void
{
    $statement = $database->prepare(
        'INSERT INTO auth_attempts (action, subject_hash, ip_hash, attempted_at)
         VALUES (:action, :subject_hash, :ip_hash, :attempted_at)'
    );
    $statement->execute([
        'action' => $action,
        'subject_hash' => $subjectHash,
        'ip_hash' => $ipHash,
        'attempted_at' => gmdate('Y-m-d H:i:s'),
    ]);
}

function clearAuthAttemptsBySubject(PDO $database, string $action, string $subjectHash): void
{
    $statement = $database->prepare(
        'DELETE FROM auth_attempts
         WHERE action = :action
           AND subject_hash = :subject_hash'
    );
    $statement->execute([
        'action' => $action,
        'subject_hash' => $subjectHash,
    ]);
}
