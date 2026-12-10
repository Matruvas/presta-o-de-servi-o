-- Auth hardening migration for databases created before Phase 3.
-- Before applying the unique phone key, inspect duplicate values below and
-- resolve them manually without deleting accounts:
-- SELECT phone, COUNT(*) AS occurrences FROM users
-- WHERE phone IS NOT NULL GROUP BY phone HAVING COUNT(*) > 1;
--
-- Apply this migration once. Existing reset-token columns are already present
-- in the original schema.

ALTER TABLE users
    ADD COLUMN auth_version INT UNSIGNED NOT NULL DEFAULT 0 AFTER status;

ALTER TABLE users
    ADD UNIQUE KEY uq_users_phone (phone);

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
