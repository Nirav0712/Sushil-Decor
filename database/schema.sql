-- ============================================================================
-- Sushil Decor - Premium Decoration Services & Lead Management Platform
-- Database Schema (MySQL 8.0+ / MariaDB 10.6+ - Hostinger Shared Hosting Ready)
-- ============================================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

-- ----------------------------------------------------------------------------
-- 1. users (Customer / Platform Portal Accounts)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) NOT NULL,
    `phone` VARCHAR(25) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('customer', 'partner_user') NOT NULL DEFAULT 'customer',
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `email_verified_at` DATETIME DEFAULT NULL,
    `last_login_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    KEY `idx_users_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. admin_users (Super Admin & Operations Staff)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `admin_users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `full_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) NOT NULL,
    `phone` VARCHAR(25) DEFAULT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `role` ENUM('super_admin', 'operations_manager', 'content_editor', 'support') NOT NULL DEFAULT 'operations_manager',
    `status` ENUM('active', 'inactive', 'suspended') NOT NULL DEFAULT 'active',
    `last_login_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_admin_users_email` (`email`),
    KEY `idx_admin_users_role_status` (`role`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. cities (Declared before companies for FK integrity)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `cities` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `state` VARCHAR(120) NOT NULL,
    `country` VARCHAR(100) NOT NULL DEFAULT 'India',
    `latitude` DECIMAL(10,7) DEFAULT NULL,
    `longitude` DECIMAL(10,7) DEFAULT NULL,
    `tagline` VARCHAR(180) DEFAULT NULL,
    `is_popular` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_cities_slug` (`slug`),
    UNIQUE KEY `uq_cities_name_state` (`name`, `state`),
    KEY `idx_cities_status_popular` (`status`, `is_popular`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. membership_plans
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `membership_plans` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(120) NOT NULL,
    `tier` ENUM('platinum', 'gold', 'premium') NOT NULL,
    `priority_rank` TINYINT UNSIGNED NOT NULL DEFAULT 3,
    `allocation_limit` INT UNSIGNED DEFAULT NULL COMMENT 'Platinum: 3, Gold: 5, Premium: NULL (generalized)',
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `currency` CHAR(3) NOT NULL DEFAULT 'INR',
    `billing_cycle_days` INT UNSIGNED NOT NULL DEFAULT 365,
    `description` TEXT DEFAULT NULL,
    `features_json` JSON DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_membership_plans_slug` (`slug`),
    KEY `idx_membership_plans_tier_status` (`tier`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. companies (Private partner profiles; never exposed as public portfolios)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `companies` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_code` VARCHAR(32) NOT NULL,
    `company_name` VARCHAR(180) NOT NULL,
    `owner_name` VARCHAR(120) NOT NULL,
    `email` VARCHAR(160) NOT NULL,
    `phone` VARCHAR(25) NOT NULL,
    `whatsapp_number` VARCHAR(25) NOT NULL,
    `password_hash` VARCHAR(255) NOT NULL,
    `primary_city_id` BIGINT UNSIGNED DEFAULT NULL,
    `address` TEXT DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `logo_path` VARCHAR(255) DEFAULT NULL,
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `website_url` VARCHAR(255) DEFAULT NULL,
    `instagram_url` VARCHAR(255) DEFAULT NULL,
    `facebook_url` VARCHAR(255) DEFAULT NULL,
    `gst_number` VARCHAR(30) DEFAULT NULL,
    `experience_years` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `current_plan_id` BIGINT UNSIGNED DEFAULT NULL,
    `is_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('pending_verification', 'active', 'suspended', 'rejected') NOT NULL DEFAULT 'pending_verification',
    `last_login_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_companies_code` (`company_code`),
    UNIQUE KEY `uq_companies_email` (`email`),
    KEY `idx_companies_status` (`status`),
    KEY `idx_companies_city` (`primary_city_id`),
    KEY `idx_companies_plan` (`current_plan_id`),
    CONSTRAINT `fk_companies_city` FOREIGN KEY (`primary_city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_companies_plan` FOREIGN KEY (`current_plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. payments (Created before membership_subscriptions so subscription links cleanly)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `payments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `plan_id` BIGINT UNSIGNED NOT NULL,
    `merchant_order_id` VARCHAR(80) NOT NULL,
    `gateway_name` VARCHAR(50) NOT NULL DEFAULT 'razorpay',
    `gateway_order_id` VARCHAR(120) DEFAULT NULL,
    `gateway_payment_id` VARCHAR(120) DEFAULT NULL,
    `gateway_signature` VARCHAR(255) DEFAULT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `currency` CHAR(3) NOT NULL DEFAULT 'INR',
    `status` ENUM('Pending', 'Successful', 'Failed', 'Refunded') NOT NULL DEFAULT 'Pending',
    `webhook_verified` TINYINT(1) NOT NULL DEFAULT 0,
    `webhook_payload` JSON DEFAULT NULL,
    `failure_reason` VARCHAR(255) DEFAULT NULL,
    `paid_at` DATETIME DEFAULT NULL,
    `refunded_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_payments_merchant_order` (`merchant_order_id`),
    KEY `idx_payments_gateway_order` (`gateway_order_id`),
    KEY `idx_payments_company_status` (`company_id`, `status`),
    CONSTRAINT `fk_payments_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_payments_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. membership_subscriptions
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `membership_subscriptions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `plan_id` BIGINT UNSIGNED NOT NULL,
    `payment_id` BIGINT UNSIGNED DEFAULT NULL,
    `status` ENUM('pending', 'active', 'expired', 'cancelled') NOT NULL DEFAULT 'pending',
    `starts_at` DATETIME DEFAULT NULL,
    `ends_at` DATETIME DEFAULT NULL,
    `auto_renew` TINYINT(1) NOT NULL DEFAULT 0,
    `activated_via` ENUM('webhook', 'admin_manual', 'system') NOT NULL DEFAULT 'webhook',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_subscriptions_company_status` (`company_id`, `status`),
    KEY `idx_subscriptions_ends_at` (`ends_at`),
    CONSTRAINT `fk_subscriptions_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_subscriptions_plan` FOREIGN KEY (`plan_id`) REFERENCES `membership_plans` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_subscriptions_payment` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. company_cities
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `company_cities` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `city_id` BIGINT UNSIGNED NOT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_company_city` (`company_id`, `city_id`),
    KEY `idx_company_cities_city` (`city_id`, `status`),
    CONSTRAINT `fk_company_cities_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_company_cities_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. event_categories
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `event_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `tagline` VARCHAR(200) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `icon_name` VARCHAR(60) NOT NULL DEFAULT 'sparkles',
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `hero_image` VARCHAR(255) DEFAULT NULL,
    `starting_price` DECIMAL(10,2) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_categories_slug` (`slug`),
    KEY `idx_event_categories_status_featured` (`status`, `is_featured`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. decoration_designs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `decoration_designs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `category_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `slug` VARCHAR(200) NOT NULL,
    `subtitle` VARCHAR(220) DEFAULT NULL,
    `description` TEXT DEFAULT NULL,
    `style_tag` VARCHAR(80) DEFAULT NULL,
    `base_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `price_max` DECIMAL(10,2) DEFAULT NULL,
    `setup_duration` VARCHAR(80) DEFAULT NULL,
    `venue_suitability` VARCHAR(160) DEFAULT NULL,
    `color_palette` VARCHAR(140) DEFAULT NULL,
    `primary_image` VARCHAR(255) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('active', 'draft', 'archived') NOT NULL DEFAULT 'active',
    `views_count` INT UNSIGNED NOT NULL DEFAULT 0,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_decoration_designs_slug` (`slug`),
    KEY `idx_designs_category_status` (`category_id`, `status`),
    KEY `idx_designs_featured` (`is_featured`, `status`, `sort_order`),
    CONSTRAINT `fk_designs_category` FOREIGN KEY (`category_id`) REFERENCES `event_categories` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. design_images
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `design_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `design_id` BIGINT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(200) DEFAULT NULL,
    `caption` VARCHAR(240) DEFAULT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_design_images_design` (`design_id`, `status`, `sort_order`),
    CONSTRAINT `fk_design_images_design` FOREIGN KEY (`design_id`) REFERENCES `decoration_designs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 12. design_inclusions
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `design_inclusions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `design_id` BIGINT UNSIGNED NOT NULL,
    `title` VARCHAR(160) NOT NULL,
    `description` VARCHAR(300) DEFAULT NULL,
    `icon_name` VARCHAR(60) NOT NULL DEFAULT 'check-circle',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_design_inclusions_design` (`design_id`, `status`, `sort_order`),
    CONSTRAINT `fk_design_inclusions_design` FOREIGN KEY (`design_id`) REFERENCES `decoration_designs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. services
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(140) NOT NULL,
    `slug` VARCHAR(160) NOT NULL,
    `event_category_id` BIGINT UNSIGNED DEFAULT NULL,
    `service_location` VARCHAR(160) NOT NULL DEFAULT 'Ahmedabad, Gujarat',
    `short_description` VARCHAR(260) DEFAULT NULL,
    `full_description` TEXT DEFAULT NULL,
    `included_details` TEXT DEFAULT NULL,
    `key_features` TEXT DEFAULT NULL,
    `why_choose_us` TEXT DEFAULT NULL,
    `faqs_json` LONGTEXT DEFAULT NULL,
    `icon_name` VARCHAR(60) NOT NULL DEFAULT 'flower-2',
    `cover_image` VARCHAR(255) DEFAULT NULL,
    `cover_image_alt` VARCHAR(200) DEFAULT NULL,
    `starting_price` DECIMAL(10,2) DEFAULT NULL,
    `is_featured` TINYINT(1) NOT NULL DEFAULT 1,
    `seo_title` VARCHAR(180) DEFAULT NULL,
    `seo_description` VARCHAR(320) DEFAULT NULL,
    `seo_focus_keyword` VARCHAR(140) DEFAULT NULL,
    `seo_secondary_keywords` VARCHAR(320) DEFAULT NULL,
    `canonical_url` VARCHAR(255) DEFAULT NULL,
    `og_title` VARCHAR(180) DEFAULT NULL,
    `og_description` VARCHAR(320) DEFAULT NULL,
    `og_image` VARCHAR(255) DEFAULT NULL,
    `robots_directive` VARCHAR(40) NOT NULL DEFAULT 'index, follow',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_services_slug` (`slug`),
    KEY `idx_services_category` (`event_category_id`),
    KEY `idx_services_status_featured` (`status`, `is_featured`, `sort_order`),
    CONSTRAINT `fk_services_category` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13b. service_images (Multi-image gallery per service)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `service_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `alt_text` VARCHAR(200) DEFAULT NULL,
    `caption` VARCHAR(255) DEFAULT NULL,
    `is_primary` TINYINT(1) NOT NULL DEFAULT 0,
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_service_images_service` (`service_id`, `is_primary`, `sort_order`),
    CONSTRAINT `fk_service_images_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 14. service_cities
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `service_cities` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `service_id` BIGINT UNSIGNED NOT NULL,
    `city_id` BIGINT UNSIGNED NOT NULL,
    `custom_starting_price` DECIMAL(10,2) DEFAULT NULL,
    `is_available` TINYINT(1) NOT NULL DEFAULT 1,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_service_city` (`service_id`, `city_id`),
    KEY `idx_service_cities_city` (`city_id`, `is_available`, `status`),
    CONSTRAINT `fk_service_cities_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_service_cities_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 15. hero_slides
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `hero_slides` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(200) NOT NULL,
    `subtitle` VARCHAR(320) DEFAULT NULL,
    `eyebrow_text` VARCHAR(100) DEFAULT NULL,
    `cta_primary_text` VARCHAR(60) DEFAULT NULL,
    `cta_primary_url` VARCHAR(200) DEFAULT NULL,
    `cta_secondary_text` VARCHAR(60) DEFAULT NULL,
    `cta_secondary_url` VARCHAR(200) DEFAULT NULL,
    `desktop_image` VARCHAR(255) NOT NULL,
    `mobile_image` VARCHAR(255) DEFAULT NULL,
    `video_url` VARCHAR(255) DEFAULT NULL,
    `overlay_opacity` DECIMAL(3,2) NOT NULL DEFAULT 0.30,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_hero_slides_status_order` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 17. gallery_categories (Created before gallery_images for FK)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery_categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(120) NOT NULL,
    `slug` VARCHAR(140) NOT NULL,
    `description` VARCHAR(260) DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_gallery_categories_slug` (`slug`),
    KEY `idx_gallery_categories_status` (`status`, `sort_order`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 16. gallery_images
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `gallery_images` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `gallery_category_id` BIGINT UNSIGNED NOT NULL,
    `design_id` BIGINT UNSIGNED DEFAULT NULL,
    `city_id` BIGINT UNSIGNED DEFAULT NULL,
    `title` VARCHAR(160) NOT NULL,
    `caption` VARCHAR(280) DEFAULT NULL,
    `image_path` VARCHAR(255) NOT NULL,
    `aspect_ratio` ENUM('portrait', 'landscape', 'square') NOT NULL DEFAULT 'landscape',
    `is_featured` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `sort_order` INT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_gallery_images_cat_status` (`gallery_category_id`, `status`, `sort_order`),
    KEY `idx_gallery_images_featured` (`is_featured`, `status`),
    CONSTRAINT `fk_gallery_category` FOREIGN KEY (`gallery_category_id`) REFERENCES `gallery_categories` (`id`) ON DELETE RESTRICT,
    CONSTRAINT `fk_gallery_design` FOREIGN KEY (`design_id`) REFERENCES `decoration_designs` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_gallery_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 18. inquiries
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `inquiries` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `reference_code` VARCHAR(40) NOT NULL,
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_email` VARCHAR(160) DEFAULT NULL,
    `customer_phone` VARCHAR(25) NOT NULL,
    `customer_whatsapp` VARCHAR(25) DEFAULT NULL,
    `city_id` BIGINT UNSIGNED DEFAULT NULL,
    `city_name` VARCHAR(120) NOT NULL,
    `event_category_id` BIGINT UNSIGNED DEFAULT NULL,
    `design_id` BIGINT UNSIGNED DEFAULT NULL,
    `service_id` BIGINT UNSIGNED DEFAULT NULL,
    `event_date` DATE DEFAULT NULL,
    `guest_count` INT UNSIGNED DEFAULT NULL,
    `estimated_budget` VARCHAR(80) DEFAULT NULL,
    `venue_address` VARCHAR(255) DEFAULT NULL,
    `message` TEXT DEFAULT NULL,
    `attachment_path` VARCHAR(255) DEFAULT NULL,
    `source_page` VARCHAR(120) DEFAULT NULL,
    `status` ENUM('new', 'converted_to_lead', 'closed', 'spam') NOT NULL DEFAULT 'new',
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_inquiries_ref` (`reference_code`),
    KEY `idx_inquiries_status_created` (`status`, `created_at`),
    KEY `idx_inquiries_city` (`city_id`),
    CONSTRAINT `fk_inquiries_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inquiries_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inquiries_category` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inquiries_design` FOREIGN KEY (`design_id`) REFERENCES `decoration_designs` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_inquiries_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 19. bookings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `bookings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `booking_code` VARCHAR(40) NOT NULL,
    `user_id` BIGINT UNSIGNED DEFAULT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_email` VARCHAR(160) DEFAULT NULL,
    `customer_phone` VARCHAR(25) NOT NULL,
    `customer_whatsapp` VARCHAR(25) DEFAULT NULL,
    `city_id` BIGINT UNSIGNED DEFAULT NULL,
    `city_name` VARCHAR(120) NOT NULL,
    `event_category_id` BIGINT UNSIGNED DEFAULT NULL,
    `design_id` BIGINT UNSIGNED DEFAULT NULL,
    `event_date` DATE NOT NULL,
    `event_time_slot` VARCHAR(60) DEFAULT NULL,
    `venue_name` VARCHAR(180) DEFAULT NULL,
    `venue_address` VARCHAR(255) DEFAULT NULL,
    `guest_count` INT UNSIGNED DEFAULT NULL,
    `budget_range` VARCHAR(80) DEFAULT NULL,
    `special_requirements` TEXT DEFAULT NULL,
    `status` ENUM('pending', 'under_review', 'confirmed', 'cancelled') NOT NULL DEFAULT 'pending',
    `ip_address` VARCHAR(45) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_bookings_code` (`booking_code`),
    KEY `idx_bookings_status_date` (`status`, `event_date`),
    KEY `idx_bookings_city` (`city_id`),
    CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_bookings_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_bookings_category` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_bookings_design` FOREIGN KEY (`design_id`) REFERENCES `decoration_designs` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 20. leads
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `leads` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_code` VARCHAR(40) NOT NULL,
    `source_type` ENUM('inquiry', 'booking', 'manual') NOT NULL DEFAULT 'inquiry',
    `inquiry_id` BIGINT UNSIGNED DEFAULT NULL,
    `booking_id` BIGINT UNSIGNED DEFAULT NULL,
    `customer_name` VARCHAR(120) NOT NULL,
    `customer_phone` VARCHAR(25) NOT NULL,
    `customer_email` VARCHAR(160) DEFAULT NULL,
    `city_id` BIGINT UNSIGNED DEFAULT NULL,
    `city_name` VARCHAR(120) NOT NULL,
    `event_category_id` BIGINT UNSIGNED DEFAULT NULL,
    `design_id` BIGINT UNSIGNED DEFAULT NULL,
    `event_date` DATE DEFAULT NULL,
    `budget_range` VARCHAR(80) DEFAULT NULL,
    `requirements_summary` TEXT DEFAULT NULL,
    `distribution_stage` ENUM(
        'pending_admin',
        'platinum_wave',
        'gold_wave',
        'generalized_pending_approval',
        'generalized_wave',
        'accepted',
        'expired',
        'closed'
    ) NOT NULL DEFAULT 'pending_admin',
    `accepted_company_id` BIGINT UNSIGNED DEFAULT NULL,
    `accepted_at` DATETIME DEFAULT NULL,
    `generalized_approved_by` BIGINT UNSIGNED DEFAULT NULL,
    `generalized_approved_at` DATETIME DEFAULT NULL,
    `status` ENUM('new', 'assigned', 'in_progress', 'accepted', 'sla_expired', 'closed', 'cancelled') NOT NULL DEFAULT 'new',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_leads_code` (`lead_code`),
    UNIQUE KEY `uq_leads_inquiry` (`inquiry_id`),
    UNIQUE KEY `uq_leads_booking` (`booking_id`),
    KEY `idx_leads_stage_status` (`distribution_stage`, `status`),
    KEY `idx_leads_status_created` (`status`, `created_at`),
    KEY `idx_leads_created_at` (`created_at`),
    KEY `idx_leads_city_created` (`city_id`, `created_at`),
    KEY `idx_leads_accepted_company` (`accepted_company_id`),
    CONSTRAINT `fk_leads_inquiry` FOREIGN KEY (`inquiry_id`) REFERENCES `inquiries` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_leads_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_leads_city` FOREIGN KEY (`city_id`) REFERENCES `cities` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_leads_category` FOREIGN KEY (`event_category_id`) REFERENCES `event_categories` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_leads_design` FOREIGN KEY (`design_id`) REFERENCES `decoration_designs` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_leads_accepted_company` FOREIGN KEY (`accepted_company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_leads_generalized_admin` FOREIGN KEY (`generalized_approved_by`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 21. lead_assignments
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lead_assignments` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `tier` ENUM('platinum', 'gold', 'premium') NOT NULL,
    `wave_number` TINYINT UNSIGNED NOT NULL DEFAULT 1,
    `assigned_by_admin_id` BIGINT UNSIGNED DEFAULT NULL,
    `assigned_at` DATETIME NOT NULL,
    `sla_expires_at` DATETIME NOT NULL,
    `status` ENUM('pending', 'accepted', 'rejected', 'expired', 'superseded') NOT NULL DEFAULT 'pending',
    `responded_at` DATETIME DEFAULT NULL,
    `whatsapp_notified` TINYINT(1) NOT NULL DEFAULT 0,
    `admin_notified_expiry` TINYINT(1) NOT NULL DEFAULT 0,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_lead_company` (`lead_id`, `company_id`),
    KEY `idx_assignments_status_sla` (`status`, `sla_expires_at`),
    KEY `idx_assignments_company_status` (`company_id`, `status`),
    CONSTRAINT `fk_assignments_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_assignments_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_assignments_admin` FOREIGN KEY (`assigned_by_admin_id`) REFERENCES `admin_users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 22. lead_responses
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lead_responses` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_assignment_id` BIGINT UNSIGNED NOT NULL,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `company_id` BIGINT UNSIGNED NOT NULL,
    `action` ENUM('accept', 'reject', 'follow_up', 'quote_sent', 'status_update', 'internal_note') NOT NULL,
    `response_note` TEXT DEFAULT NULL,
    `quoted_amount` DECIMAL(10,2) DEFAULT NULL,
    `follow_up_at` DATETIME DEFAULT NULL,
    `status` ENUM('active', 'archived') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_lead_responses_lead_company` (`lead_id`, `company_id`),
    CONSTRAINT `fk_responses_assignment` FOREIGN KEY (`lead_assignment_id`) REFERENCES `lead_assignments` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_responses_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE,
    CONSTRAINT `fk_responses_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 23. lead_activity_logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `lead_activity_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED NOT NULL,
    `actor_type` ENUM('system', 'admin', 'company', 'cron') NOT NULL DEFAULT 'system',
    `actor_id` BIGINT UNSIGNED DEFAULT NULL,
    `event_type` VARCHAR(80) NOT NULL,
    `description` TEXT NOT NULL,
    `metadata_json` JSON DEFAULT NULL,
    `status` ENUM('logged', 'flagged') NOT NULL DEFAULT 'logged',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_lead_activity_lead_created` (`lead_id`, `created_at`),
    CONSTRAINT `fk_activity_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 24. whatsapp_settings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `whatsapp_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `provider_name` VARCHAR(60) NOT NULL DEFAULT 'meta_cloud_api',
    `phone_number_id` VARCHAR(80) DEFAULT NULL,
    `business_account_id` VARCHAR(80) DEFAULT NULL,
    `api_version` VARCHAR(20) NOT NULL DEFAULT 'v20.0',
    `access_token_encrypted` TEXT DEFAULT NULL,
    `verify_token` VARCHAR(120) DEFAULT NULL,
    `default_country_code` VARCHAR(10) NOT NULL DEFAULT '91',
    `admin_alert_numbers` VARCHAR(255) DEFAULT NULL COMMENT 'Comma-separated E.164 recipient numbers',
    `template_lead_assigned` VARCHAR(100) NOT NULL DEFAULT 'lead_assigned_partner',
    `template_sla_alert` VARCHAR(100) NOT NULL DEFAULT 'lead_sla_expired_admin',
    `is_enabled` TINYINT(1) NOT NULL DEFAULT 0,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'inactive',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 25. whatsapp_message_logs
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `whatsapp_message_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `lead_id` BIGINT UNSIGNED DEFAULT NULL,
    `company_id` BIGINT UNSIGNED DEFAULT NULL,
    `recipient_phone` VARCHAR(30) NOT NULL,
    `template_name` VARCHAR(100) NOT NULL,
    `message_payload` JSON DEFAULT NULL,
    `provider_message_id` VARCHAR(140) DEFAULT NULL,
    `http_status` SMALLINT UNSIGNED DEFAULT NULL,
    `response_payload` JSON DEFAULT NULL,
    `error_message` TEXT DEFAULT NULL,
    `status` ENUM('queued', 'sent', 'delivered', 'read', 'failed') NOT NULL DEFAULT 'queued',
    `sent_at` DATETIME DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_wa_logs_status_created` (`status`, `created_at`),
    KEY `idx_wa_logs_lead` (`lead_id`),
    CONSTRAINT `fk_wa_logs_lead` FOREIGN KEY (`lead_id`) REFERENCES `leads` (`id`) ON DELETE SET NULL,
    CONSTRAINT `fk_wa_logs_company` FOREIGN KEY (`company_id`) REFERENCES `companies` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 26. website_settings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `website_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_group` VARCHAR(60) NOT NULL DEFAULT 'general',
    `setting_label` VARCHAR(140) NOT NULL,
    `setting_value` LONGTEXT DEFAULT NULL,
    `value_type` ENUM('text', 'textarea', 'html', 'image', 'boolean', 'json') NOT NULL DEFAULT 'text',
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_website_settings_key` (`setting_key`),
    KEY `idx_website_settings_group` (`setting_group`, `status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 27. seo_settings
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `seo_settings` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `page_key` VARCHAR(80) NOT NULL,
    `route_path` VARCHAR(160) NOT NULL,
    `meta_title` VARCHAR(180) NOT NULL,
    `meta_description` VARCHAR(320) DEFAULT NULL,
    `meta_keywords` VARCHAR(300) DEFAULT NULL,
    `og_title` VARCHAR(180) DEFAULT NULL,
    `og_description` VARCHAR(320) DEFAULT NULL,
    `og_image` VARCHAR(255) DEFAULT NULL,
    `canonical_url` VARCHAR(255) DEFAULT NULL,
    `robots_directive` VARCHAR(60) NOT NULL DEFAULT 'index, follow',
    `schema_json` LONGTEXT DEFAULT NULL,
    `status` ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_seo_settings_page_key` (`page_key`),
    KEY `idx_seo_settings_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- Auxiliary Security Table: rate_limits (for login & public form throttling)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `rate_limits` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `rate_key` VARCHAR(160) NOT NULL,
    `attempts` INT UNSIGNED NOT NULL DEFAULT 1,
    `window_starts_at` DATETIME NOT NULL,
    `blocked_until` DATETIME DEFAULT NULL,
    `status` ENUM('active', 'blocked') NOT NULL DEFAULT 'active',
    `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_rate_limits_key` (`rate_key`),
    KEY `idx_rate_limits_window` (`window_starts_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 28. admin_notifications (Super Admin Real-Time In-Dashboard Notifications)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 29. company_notifications (Partner Company Scoped In-Dashboard Notifications)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 30. notification_delivery_logs (Audit log for Dashboard & WhatsApp Alerts)
-- ----------------------------------------------------------------------------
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

-- ----------------------------------------------------------------------------
-- 31. company_service_area_requests (Admin-Approved Service Coverage Requests)
-- ----------------------------------------------------------------------------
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

SET FOREIGN_KEY_CHECKS = 1;

