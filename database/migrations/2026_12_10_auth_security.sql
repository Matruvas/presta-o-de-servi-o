-- Auth hardening migration for databases created before Phase 3.
-- Apply this migration once. It contains no DELETE, DROP, TRUNCATE, or data
-- rewrite statements. The unique phone index is first so duplicate values
-- cause the migration to stop before any other schema change:
-- SELECT phone, COUNT(*) AS occurrences FROM users
-- WHERE phone IS NOT NULL GROUP BY phone HAVING COUNT(*) > 1;

ALTER TABLE users
    ADD UNIQUE KEY uq_users_phone (phone);

ALTER TABLE users
    ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 0 AFTER status;

CREATE TABLE IF NOT EXISTS auth_attempts (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    action ENUM('login', 'password_reset') NOT NULL,
    subject_hash CHAR(64) NOT NULL,
    ip_hash CHAR(64) NOT NULL,
    attempted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_auth_attempts_action_subject_time (action, subject_hash, attempted_at),
    KEY idx_auth_attempts_action_ip_time (action, ip_hash, attempted_at),
    KEY idx_auth_attempts_attempted_at (attempted_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
