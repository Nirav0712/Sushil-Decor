-- ============================================================================
-- Migration 002: Notifications, Full Service Management & Payment Removal
-- Non-destructive migration: preserves existing leads, companies, services,
-- inquiries, and customer data.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Migrate any companies previously marked 'pending_payment' to 'pending_verification'
UPDATE `companies`
SET `status` = 'pending_verification'
WHERE `status` = 'pending_payment';

ALTER TABLE `companies`
    MODIFY COLUMN `status` ENUM('pending_verification', 'active', 'suspended', 'rejected') NOT NULL DEFAULT 'pending_verification';

-- 2. Prevent duplicate lead creation per inquiry or booking
SET @has_uq_inq := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leads' AND INDEX_NAME = 'uq_leads_inquiry'
);
SET @sql_uq_inq := IF(@has_uq_inq = 0, 'ALTER TABLE `leads` ADD UNIQUE KEY `uq_leads_inquiry` (`inquiry_id`)', 'SELECT 1');
PREPARE stmt_inq FROM @sql_uq_inq; EXECUTE stmt_inq; DEALLOCATE PREPARE stmt_inq;

SET @has_uq_bk := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leads' AND INDEX_NAME = 'uq_leads_booking'
);
SET @sql_uq_bk := IF(@has_uq_bk = 0, 'ALTER TABLE `leads` ADD UNIQUE KEY `uq_leads_booking` (`booking_id`)', 'SELECT 1');
PREPARE stmt_bk FROM @sql_uq_bk; EXECUTE stmt_bk; DEALLOCATE PREPARE stmt_bk;

-- 3. Extend `services` for full Admin Service Management (category, inclusions, SEO)
SET @has_srv_cat := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'event_category_id'
);
SET @sql_srv_cat := IF(@has_srv_cat = 0, 'ALTER TABLE `services` ADD COLUMN `event_category_id` BIGINT UNSIGNED DEFAULT NULL AFTER `slug`, ADD KEY `idx_services_category` (`event_category_id`), ADD CONSTRAINT `fk_services_category` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL', 'SELECT 1');
PREPARE stmt_sc FROM @sql_srv_cat; EXECUTE stmt_sc; DEALLOCATE PREPARE stmt_sc;

SET @has_srv_inc := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'included_details'
);
SET @sql_srv_inc := IF(@has_srv_inc = 0, 'ALTER TABLE `services` ADD COLUMN `included_details` TEXT DEFAULT NULL AFTER `full_description`', 'SELECT 1');
PREPARE stmt_si FROM @sql_srv_inc; EXECUTE stmt_si; DEALLOCATE PREPARE stmt_si;

SET @has_srv_st := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'seo_title'
);
SET @sql_srv_st := IF(@has_srv_st = 0, 'ALTER TABLE `services` ADD COLUMN `seo_title` VARCHAR(180) DEFAULT NULL AFTER `is_featured`', 'SELECT 1');
PREPARE stmt_st FROM @sql_srv_st; EXECUTE stmt_st; DEALLOCATE PREPARE stmt_st;

SET @has_srv_sd := (
    SELECT COUNT(*) FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'services' AND COLUMN_NAME = 'seo_description'
);
SET @sql_srv_sd := IF(@has_srv_sd = 0, 'ALTER TABLE `services` ADD COLUMN `seo_description` VARCHAR(320) DEFAULT NULL AFTER `seo_title`', 'SELECT 1');
PREPARE stmt_sd FROM @sql_srv_sd; EXECUTE stmt_sd; DEALLOCATE PREPARE stmt_sd;

-- 4. Create `admin_notifications`
CREATE TABLE IF NOT EXISTS `admin_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `type` ENUM(
        'new_inquiry',
        'new_booking',
        'company_registration',
        'lead_response',
        'lead_accepted',
        'lead_rejected',
        'sla_timeout',
        'generalized_approval',
        'system_alert'
    ) NOT NULL DEFAULT 'system_alert',
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `entity_type` VARCHAR(60) DEFAULT NULL,
    `entity_id` BIGINT UNSIGNED DEFAULT NULL,
    `link_url` VARCHAR(255) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_admin_notif_read_created` (`is_read`, `created_at`),
    KEY `idx_admin_notif_type` (`type`, `created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5. Create `company_notifications`
CREATE TABLE IF NOT EXISTS `company_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `type` ENUM(
        'lead_assigned',
        'lead_superseded',
        'sla_warning',
        'account_approved',
        'account_updated',
        'system_alert'
    ) NOT NULL DEFAULT 'lead_assigned',
    `title` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `entity_type` VARCHAR(60) DEFAULT NULL,
    `entity_id` BIGINT UNSIGNED DEFAULT NULL,
    `link_url` VARCHAR(255) DEFAULT NULL,
    `is_read` TINYINT(1) NOT NULL DEFAULT 0,
    `read_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_company_notif_company_read` (`company_id`, `is_read`, `created_at`),
    CONSTRAINT `fk_company_notif_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Create `notification_delivery_logs`
CREATE TABLE IF NOT EXISTS `notification_delivery_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `channel` ENUM('dashboard', 'whatsapp') NOT NULL DEFAULT 'dashboard',
    `recipient_type` ENUM('admin', 'company') NOT NULL,
    `recipient_id` BIGINT UNSIGNED DEFAULT NULL,
    `notification_type` VARCHAR(80) NOT NULL,
    `reference_id` BIGINT UNSIGNED DEFAULT NULL,
    `status` ENUM('delivered', 'queued', 'sent', 'failed', 'not_configured') NOT NULL DEFAULT 'delivered',
    `detail` TEXT DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_notif_delivery_recipient` (`recipient_type`, `recipient_id`, `created_at`),
    KEY `idx_notif_delivery_channel` (`channel`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

