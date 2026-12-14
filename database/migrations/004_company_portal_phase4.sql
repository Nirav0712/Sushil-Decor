-- ============================================================================
-- Migration 004: Phase 04 Advanced Company Partner Dashboard Extensions
-- Non-destructive migration: preserves all existing companies, leads & data.
-- ============================================================================

SET NAMES utf8mb4;

-- 1. Extend `companies` with private profile fields (logo, cover, description, website, social links)
SET @has_cmp_desc := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'description');
SET @sql_cmp_desc := IF(@has_cmp_desc = 0, 'ALTER TABLE `companies` ADD COLUMN `description` TEXT DEFAULT NULL AFTER `address`', 'SELECT 1');
PREPARE s1 FROM @sql_cmp_desc; EXECUTE s1; DEALLOCATE PREPARE s1;

SET @has_cmp_logo := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'logo_path');
SET @sql_cmp_logo := IF(@has_cmp_logo = 0, 'ALTER TABLE `companies` ADD COLUMN `logo_path` VARCHAR(255) DEFAULT NULL AFTER `description`', 'SELECT 1');
PREPARE s2 FROM @sql_cmp_logo; EXECUTE s2; DEALLOCATE PREPARE s2;

SET @has_cmp_cov := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'cover_image');
SET @sql_cmp_cov := IF(@has_cmp_cov = 0, 'ALTER TABLE `companies` ADD COLUMN `cover_image` VARCHAR(255) DEFAULT NULL AFTER `logo_path`', 'SELECT 1');
PREPARE s3 FROM @sql_cmp_cov; EXECUTE s3; DEALLOCATE PREPARE s3;

SET @has_cmp_web := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'website_url');
SET @sql_cmp_web := IF(@has_cmp_web = 0, 'ALTER TABLE `companies` ADD COLUMN `website_url` VARCHAR(255) DEFAULT NULL AFTER `cover_image`', 'SELECT 1');
PREPARE s4 FROM @sql_cmp_web; EXECUTE s4; DEALLOCATE PREPARE s4;

SET @has_cmp_ig := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'instagram_url');
SET @sql_cmp_ig := IF(@has_cmp_ig = 0, 'ALTER TABLE `companies` ADD COLUMN `instagram_url` VARCHAR(255) DEFAULT NULL AFTER `website_url`', 'SELECT 1');
PREPARE s5 FROM @sql_cmp_ig; EXECUTE s5; DEALLOCATE PREPARE s5;

SET @has_cmp_fb := (SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'companies' AND COLUMN_NAME = 'facebook_url');
SET @sql_cmp_fb := IF(@has_cmp_fb = 0, 'ALTER TABLE `companies` ADD COLUMN `facebook_url` VARCHAR(255) DEFAULT NULL AFTER `instagram_url`', 'SELECT 1');
PREPARE s6 FROM @sql_cmp_fb; EXECUTE s6; DEALLOCATE PREPARE s6;

-- 2. Support `internal_note` in `lead_responses.action`
ALTER TABLE `lead_responses`
    MODIFY COLUMN `action` ENUM('accept', 'reject', 'follow_up', 'quote_sent', 'status_update', 'internal_note') NOT NULL;

-- 3. Create `company_service_area_requests` for Admin-approved coverage changes
CREATE TABLE IF NOT EXISTS `company_service_area_requests` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `requested_city_ids_json` JSON NOT NULL,
    `request_note` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'approved', 'rejected') NOT NULL DEFAULT 'pending',
    `reviewed_by_admin_id` BIGINT UNSIGNED DEFAULT NULL,
    `review_note` VARCHAR(255) DEFAULT NULL,
    `reviewed_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_area_req_company_status` (`company_id`, `status`),
    CONSTRAINT `fk_area_req_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_area_req_admin` FOREIGN KEY (`reviewed_by_admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

