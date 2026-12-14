-- ============================================================================
-- Migration 003: Performance Composite Indexes for Leads Dashboard & Reports
-- Non-destructive index addition.
-- ============================================================================

SET @has_idx_sc := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leads' AND INDEX_NAME = 'idx_leads_status_created'
);
SET @sql_idx_sc := IF(@has_idx_sc = 0, 'ALTER TABLE `leads` ADD KEY `idx_leads_status_created` (`status`, `created_at`)', 'SELECT 1');
PREPARE stmt_sc FROM @sql_idx_sc; EXECUTE stmt_sc; DEALLOCATE PREPARE stmt_sc;

SET @has_idx_ca := (
    SELECT COUNT(*) FROM information_schema.STATISTICS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'leads' AND INDEX_NAME = 'idx_leads_created_at'
);
SET @sql_idx_ca := IF(@has_idx_ca = 0, 'ALTER TABLE `leads` ADD KEY `idx_leads_created_at` (`created_at`)', 'SELECT 1');
PREPARE stmt_ca FROM @sql_idx_ca; EXECUTE stmt_ca; DEALLOCATE PREPARE stmt_ca;

