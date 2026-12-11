-- Add profile management, service billing and suspension-state fields.
-- Apply once after a backup. This migration adds columns and a table, and widens
-- the rejection-reason column without changing existing values.

ALTER TABLE professionals
    ADD COLUMN contact_email VARCHAR(190) NULL AFTER whatsapp,
    ADD COLUMN contact_email_public TINYINT(1) NOT NULL DEFAULT 0 AFTER contact_email,
    ADD COLUMN specialties TEXT NULL AFTER regions_served,
    ADD COLUMN business_hours TEXT NULL AFTER specialties,
    ADD COLUMN suspended_from_status ENUM('pending', 'approved', 'rejected') NULL AFTER status;

ALTER TABLE services
    ADD COLUMN billing_type ENUM('quote', 'fixed', 'hourly', 'daily', 'visit') NOT NULL DEFAULT 'quote' AFTER price_unit;

ALTER TABLE professionals
    MODIFY COLUMN rejection_reason VARCHAR(500) NULL;

CREATE TABLE IF NOT EXISTS professional_status_history (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    professional_id BIGINT UNSIGNED NOT NULL,
    admin_user_id BIGINT UNSIGNED NOT NULL,
    previous_status ENUM('pending', 'approved', 'rejected', 'blocked') NOT NULL,
    new_status ENUM('pending', 'approved', 'rejected', 'blocked') NOT NULL,
    reason VARCHAR(500) NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_professional_status_history_professional (professional_id, created_at),
    CONSTRAINT fk_professional_status_history_professional
        FOREIGN KEY (professional_id) REFERENCES professionals(id) ON DELETE CASCADE,
    CONSTRAINT fk_professional_status_history_admin
        FOREIGN KEY (admin_user_id) REFERENCES users(id) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
