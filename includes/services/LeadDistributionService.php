<?php
declare(strict_types=1);

require_once __DIR__ . '/WhatsAppService.php';

/**
 * Dedicated PHP Service Layer for Lead Creation, Priority Distribution,
 * Row-Level Locked Acceptance, Notifications, and Server-Side 60-Minute SLA Expiration.
 */
final class LeadDistributionService
{
    /**
     * Create a lead automatically from an inquiry (idempotent: prevents duplicates).
     */
    public static function createLeadFromInquiry(int $inquiryId): int
    {
        $pdo = db();

        $existing = $pdo->prepare('SELECT id FROM leads WHERE inquiry_id = ? LIMIT 1');
        $existing->execute([$inquiryId]);
        $existingId = $existing->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $stmt = $pdo->prepare('SELECT * FROM inquiries WHERE id = ? LIMIT 1');
        $stmt->execute([$inquiryId]);
        $inq = $stmt->fetch();
        if (!$inq) {
            throw new RuntimeException('Inquiry not found.');
        }

        $leadCode = generate_unique_code('LD');
        $ins = $pdo->prepare('
            INSERT INTO leads
            (lead_code, source_type, inquiry_id, customer_name, customer_phone, customer_email,
             city_id, city_name, event_category_id, design_id, event_date, budget_range,
             requirements_summary, distribution_stage, status)
            VALUES (?, "inquiry", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_admin", "new")
        ');
        $ins->execute([
            $leadCode,
            $inquiryId,
            $inq['customer_name'],
            $inq['customer_phone'],
            $inq['customer_email'],
            $inq['city_id'],
            $inq['city_name'],
            $inq['event_category_id'],
            $inq['design_id'],
            $inq['event_date'],
            $inq['estimated_budget'],
            $inq['message'],
        ]);
        $leadId = (int) $pdo->lastInsertId();

        $pdo->prepare('UPDATE inquiries SET status = "converted_to_lead" WHERE id = ?')->execute([$inquiryId]);
        self::logActivity($leadId, 'system', null, 'lead_created', 'Lead created automatically from customer inquiry ' . $inq['reference_code']);

        NotificationService::notifyAdmin(
            'new_inquiry',
            'New Inquiry Lead: ' . $leadCode,
            sprintf('%s requested decor in %s (%s).', $inq['customer_name'], $inq['city_name'], $inq['estimated_budget'] ?: 'Budget unspecified'),
            'lead',
            $leadId,
            'admin/leads/index.php?lead_id=' . $leadId
        );

        WhatsAppService::notifyAdminNewLead($leadId, $leadCode, (string) $inq['city_name'], (string) $inq['customer_name'], 'inquiry');

        return $leadId;
    }

    /**
     * Create a lead automatically from a booking request (idempotent: prevents duplicates).
     */
    public static function createLeadFromBooking(int $bookingId): int
    {
        $pdo = db();

        $existing = $pdo->prepare('SELECT id FROM leads WHERE booking_id = ? LIMIT 1');
        $existing->execute([$bookingId]);
        $existingId = $existing->fetchColumn();
        if ($existingId !== false) {
            return (int) $existingId;
        }

        $stmt = $pdo->prepare('SELECT * FROM bookings WHERE id = ? LIMIT 1');
        $stmt->execute([$bookingId]);
        $bk = $stmt->fetch();
        if (!$bk) {
            throw new RuntimeException('Booking not found.');
        }

        $leadCode = generate_unique_code('LD');
        $summary = trim(($bk['venue_name'] ? 'Venue: ' . $bk['venue_name'] . '. ' : '') . ($bk['special_requirements'] ?? ''));
        $ins = $pdo->prepare('
            INSERT INTO leads
            (lead_code, source_type, booking_id, customer_name, customer_phone, customer_email,
             city_id, city_name, event_category_id, design_id, event_date, budget_range,
             requirements_summary, distribution_stage, status)
            VALUES (?, "booking", ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, "pending_admin", "new")
        ');
        $ins->execute([
            $leadCode,
            $bookingId,
            $bk['customer_name'],
            $bk['customer_phone'],
            $bk['customer_email'],
            $bk['city_id'],
            $bk['city_name'],
            $bk['event_category_id'],
            $bk['design_id'],
            $bk['event_date'],
            $bk['budget_range'],
            $summary,
        ]);
        $leadId = (int) $pdo->lastInsertId();

        self::logActivity($leadId, 'system', null, 'lead_created', 'Lead created automatically from booking ' . $bk['booking_code']);

        NotificationService::notifyAdmin(
            'new_booking',
            'New Booking Request: ' . $leadCode,
            sprintf('%s requested booking in %s for %s.', $bk['customer_name'], $bk['city_name'], $bk['event_date']),
            'lead',
            $leadId,
            'admin/leads/index.php?lead_id=' . $leadId
        );

        WhatsAppService::notifyAdminNewLead($leadId, $leadCode, (string) $bk['city_name'], (string) $bk['customer_name'], 'booking');

        return $leadId;
    }

    /**
     * Assign a lead to selected city companies according to priority rules:
     * - Platinum: max 3 companies
     * - Gold: max 5 companies
     * - Premium: generalized pool (ONLY allowed after manual Super Admin approval)
     *
     * @return array{ok: bool, assigned_count: int, error?: string}
     */
    public static function assignLead(int $leadId, array $companyIds, int $adminId, string $tier): array
    {
        $pdo = db();
        $companyIds = array_values(array_unique(array_map('intval', $companyIds)));
        if ($companyIds === []) {
            return ['ok' => false, 'assigned_count' => 0, 'error' => 'Select at least one active company.'];
        }

        if ($tier === TIER_PLATINUM && count($companyIds) > PLATINUM_ALLOCATION_LIMIT) {
            return ['ok' => false, 'assigned_count' => 0, 'error' => 'Platinum wave allows a maximum of ' . PLATINUM_ALLOCATION_LIMIT . ' companies.'];
        }
        if ($tier === TIER_GOLD && count($companyIds) > GOLD_ALLOCATION_LIMIT) {
            return ['ok' => false, 'assigned_count' => 0, 'error' => 'Gold wave allows a maximum of ' . GOLD_ALLOCATION_LIMIT . ' companies.'];
        }

        $pdo->beginTransaction();
        try {
            $leadStmt = $pdo->prepare('SELECT * FROM leads WHERE id = ? FOR UPDATE');
            $leadStmt->execute([$leadId]);
            $lead = $leadStmt->fetch();
            if (!$lead) {
                $pdo->rollBack();
                return ['ok' => false, 'assigned_count' => 0, 'error' => 'Lead not found.'];
            }
            if ($lead['accepted_company_id'] !== null) {
                $pdo->rollBack();
                return ['ok' => false, 'assigned_count' => 0, 'error' => 'Lead has already been accepted by a partner company.'];
            }
            if ($tier === TIER_PREMIUM && empty($lead['generalized_approved_at'])) {
                $pdo->rollBack();
                return ['ok' => false, 'assigned_count' => 0, 'error' => 'Generalized distribution requires explicit Super Admin approval first.'];
            }

            $existingTierStmt = $pdo->prepare('SELECT company_id FROM lead_assignments WHERE lead_id = ? AND tier = ?');
            $existingTierStmt->execute([$leadId, $tier]);
            $existingTierIds = array_map('intval', $existingTierStmt->fetchAll(PDO::FETCH_COLUMN));
            $projectedTierCount = count(array_unique(array_merge($existingTierIds, $companyIds)));

            if ($tier === TIER_PLATINUM && $projectedTierCount > PLATINUM_ALLOCATION_LIMIT) {
                $pdo->rollBack();
                return ['ok' => false, 'assigned_count' => 0, 'error' => 'Platinum wave cumulative limit is ' . PLATINUM_ALLOCATION_LIMIT . ' companies per lead.'];
            }
            if ($tier === TIER_GOLD && $projectedTierCount > GOLD_ALLOCATION_LIMIT) {
                $pdo->rollBack();
                return ['ok' => false, 'assigned_count' => 0, 'error' => 'Gold wave cumulative limit is ' . GOLD_ALLOCATION_LIMIT . ' companies per lead.'];
            }

            $stageMap = [
                TIER_PLATINUM => 'platinum_wave',
                TIER_GOLD     => 'gold_wave',
                TIER_PREMIUM  => 'generalized_wave',
            ];
            $waveNum = match ($tier) {
                TIER_PLATINUM => 1,
                TIER_GOLD     => 2,
                default       => 3,
            };

            $assignedCount = 0;
            $notifyList = [];

            $ins = $pdo->prepare('
                INSERT INTO lead_assignments
                (lead_id, company_id, tier, wave_number, assigned_by_admin_id, assigned_at, sla_expires_at, status)
                VALUES (?, ?, ?, ?, ?, NOW(), DATE_ADD(NOW(), INTERVAL ? MINUTE), "pending")
                ON DUPLICATE KEY UPDATE
                    tier = VALUES(tier),
                    wave_number = VALUES(wave_number),
                    assigned_at = NOW(),
                    sla_expires_at = DATE_ADD(NOW(), INTERVAL ? MINUTE),
                    status = "pending"
            ');

            $leadCityId = $lead['city_id'] !== null ? (int) $lead['city_id'] : 0;
            if ($leadCityId > 0) {
                $compStmt = $pdo->prepare('
                    SELECT c.id, c.company_name, c.whatsapp_number
                    FROM companies c
                    WHERE c.id = ? AND c.status = "active"
                      AND (
                          c.primary_city_id = ?
                          OR EXISTS (
                              SELECT 1 FROM company_cities cc
                              WHERE cc.company_id = c.id AND cc.city_id = ? AND cc.status = "active"
                          )
                      )
                    LIMIT 1
                ');
            } else {
                $compStmt = $pdo->prepare('SELECT id, company_name, whatsapp_number FROM companies WHERE id = ? AND status = "active" LIMIT 1');
            }

            foreach ($companyIds as $cid) {
                if ($leadCityId > 0) {
                    $compStmt->execute([$cid, $leadCityId, $leadCityId]);
                } else {
                    $compStmt->execute([$cid]);
                }
                $comp = $compStmt->fetch();
                if (!$comp) {
                    continue;
                }
                $ins->execute([
                    $leadId,
                    $cid,
                    $tier,
                    $waveNum,
                    $adminId,
                    LEAD_SLA_MINUTES,
                    LEAD_SLA_MINUTES,
                ]);
                $assignedCount++;
                $notifyList[] = $comp;
            }

            if ($assignedCount === 0) {
                $pdo->rollBack();
                return ['ok' => false, 'assigned_count' => 0, 'error' => 'No active verified companies were eligible for assignment.'];
            }

            $pdo->prepare('UPDATE leads SET distribution_stage = ?, status = "assigned" WHERE id = ?')
                ->execute([$stageMap[$tier] ?? 'platinum_wave', $leadId]);

            self::logActivity(
                $leadId,
                'admin',
                $adminId,
                'lead_assigned_' . $tier,
                sprintf('Assigned to %d %s partner(s) with a %d-minute server SLA window.', $assignedCount, ucfirst($tier), LEAD_SLA_MINUTES)
            );

            $pdo->commit();

            // Dispatch scoped Company Dashboard & WhatsApp notifications outside transaction lock
            $waSettings = WhatsAppService::getSettings();
            $template = $waSettings['template_lead_assigned'] ?? 'lead_assigned_partner';
            foreach ($notifyList as $comp) {
                $cid = (int) $comp['id'];
                NotificationService::notifyCompany(
                    $cid,
                    'lead_assigned',
                    'New Lead Assigned: ' . $lead['lead_code'],
                    sprintf('Event in %s (%s). Please respond within 60 minutes.', $lead['city_name'], $lead['event_date'] ?: 'Date flexible'),
                    'lead',
                    $leadId,
                    'company/leads.php?lead_id=' . $leadId
                );

                if (!empty($comp['whatsapp_number'])) {
                    $waRes = WhatsAppService::sendTemplate(
                        (string) $comp['whatsapp_number'],
                        $template,
                        [$lead['lead_code'], $lead['city_name'], (string) ($lead['event_date'] ?: 'Flexible')],
                        $leadId,
                        $cid,
                        'company',
                        'lead_assigned'
                    );
                    if ($waRes['ok']) {
                        $pdo->prepare('UPDATE lead_assignments SET whatsapp_notified = 1 WHERE lead_id = ? AND company_id = ?')
                            ->execute([$leadId, $cid]);
                    }
                }
            }

            return ['ok' => true, 'assigned_count' => $assignedCount];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[LeadDistributionService::assignLead] ' . $e->getMessage());
            return ['ok' => false, 'assigned_count' => 0, 'error' => 'Database error while assigning lead.'];
        }
    }

    /**
     * Thread-safe lead acceptance using PDO transactions and FOR UPDATE row locks.
     */
    public static function acceptLead(int $leadId, int $companyId, string $note = '', ?float $quotedAmount = null): array
    {
        $pdo = db();
        $pdo->beginTransaction();

        try {
            $leadStmt = $pdo->prepare('SELECT * FROM leads WHERE id = ? FOR UPDATE');
            $leadStmt->execute([$leadId]);
            $lead = $leadStmt->fetch();

            if (!$lead) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Lead record not found.'];
            }

            if ($lead['accepted_company_id'] !== null) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'This lead was already claimed by another partner.'];
            }

            $assignStmt = $pdo->prepare('
                SELECT * FROM lead_assignments
                WHERE lead_id = ? AND company_id = ?
                FOR UPDATE
            ');
            $assignStmt->execute([$leadId, $companyId]);
            $assignment = $assignStmt->fetch();

            if (!$assignment) {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'You are not assigned to this lead.'];
            }

            if ($assignment['status'] !== 'pending') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Assignment is no longer pending (status: ' . $assignment['status'] . ').'];
            }

            if (strtotime($assignment['sla_expires_at']) < time()) {
                $pdo->prepare('UPDATE lead_assignments SET status = "expired" WHERE id = ?')->execute([$assignment['id']]);
                $pdo->commit();
                return ['ok' => false, 'error' => 'The 60-minute response window for this assignment has expired.'];
            }

            // Collect superseded partners for notification
            $supStmt = $pdo->prepare('SELECT company_id FROM lead_assignments WHERE lead_id = ? AND id <> ? AND status = "pending"');
            $supStmt->execute([$leadId, $assignment['id']]);
            $supersededCompanies = $supStmt->fetchAll(PDO::FETCH_COLUMN);

            $pdo->prepare('
                UPDATE lead_assignments
                SET status = "accepted", responded_at = NOW()
                WHERE id = ?
            ')->execute([$assignment['id']]);

            $pdo->prepare('
                UPDATE lead_assignments
                SET status = "superseded"
                WHERE lead_id = ? AND id <> ? AND status = "pending"
            ')->execute([$leadId, $assignment['id']]);

            $pdo->prepare('
                UPDATE leads
                SET accepted_company_id = ?, accepted_at = NOW(), distribution_stage = "accepted", status = "accepted"
                WHERE id = ?
            ')->execute([$companyId, $leadId]);

            $pdo->prepare('
                INSERT INTO lead_responses (lead_assignment_id, lead_id, company_id, action, response_note, quoted_amount)
                VALUES (?, ?, ?, "accept", ?, ?)
            ')->execute([$assignment['id'], $leadId, $companyId, $note, $quotedAmount]);

            $compNameStmt = $pdo->prepare('SELECT company_name FROM companies WHERE id = ? LIMIT 1');
            $compNameStmt->execute([$companyId]);
            $compName = (string) ($compNameStmt->fetchColumn() ?: 'Partner');

            self::logActivity($leadId, 'company', $companyId, 'lead_accepted', $compName . ' accepted the lead exclusively.');

            $pdo->commit();

            NotificationService::notifyAdmin(
                'lead_accepted',
                'Lead Accepted: ' . $lead['lead_code'],
                sprintf('%s accepted lead %s (%s).', $compName, $lead['lead_code'], $lead['city_name']),
                'lead',
                $leadId,
                'admin/leads/index.php?lead_id=' . $leadId
            );

            foreach ($supersededCompanies as $otherId) {
                NotificationService::notifyCompany(
                    (int) $otherId,
                    'lead_superseded',
                    'Lead Claimed: ' . $lead['lead_code'],
                    'This lead has been claimed by another partner.',
                    'lead',
                    $leadId,
                    'company/leads.php?lead_id=' . $leadId
                );
            }

            return ['ok' => true];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log('[LeadDistributionService::acceptLead] ' . $e->getMessage());
            return ['ok' => false, 'error' => 'Could not accept lead due to a server error.'];
        }
    }

    /**
     * Partner rejects an assigned lead.
     */
    public static function rejectLead(int $leadId, int $companyId, string $reason = ''): array
    {
        $pdo = db();
        $pdo->beginTransaction();
        try {
            $stmt = $pdo->prepare('SELECT * FROM lead_assignments WHERE lead_id = ? AND company_id = ? FOR UPDATE');
            $stmt->execute([$leadId, $companyId]);
            $assignment = $stmt->fetch();
            if (!$assignment || $assignment['status'] !== 'pending') {
                $pdo->rollBack();
                return ['ok' => false, 'error' => 'Assignment is not pending.'];
            }

            $pdo->prepare('UPDATE lead_assignments SET status = "rejected", responded_at = NOW() WHERE id = ?')
                ->execute([$assignment['id']]);

            $pdo->prepare('
                INSERT INTO lead_responses (lead_assignment_id, lead_id, company_id, action, response_note)
                VALUES (?, ?, ?, "reject", ?)
            ')->execute([$assignment['id'], $leadId, $companyId, $reason]);

            $leadStmt = $pdo->prepare('SELECT lead_code, city_name FROM leads WHERE id = ? LIMIT 1');
            $leadStmt->execute([$leadId]);
            $lead = $leadStmt->fetch();

            $compStmt = $pdo->prepare('SELECT company_name FROM companies WHERE id = ? LIMIT 1');
            $compStmt->execute([$companyId]);
            $compName = (string) ($compStmt->fetchColumn() ?: 'Partner');

            self::logActivity($leadId, 'company', $companyId, 'lead_rejected', $compName . ' declined lead: ' . ($reason ?: 'No reason provided'));

            $pdo->commit();

            if ($lead) {
                NotificationService::notifyAdmin(
                    'lead_rejected',
                    'Lead Declined: ' . $lead['lead_code'],
                    sprintf('%s declined lead %s (%s).', $compName, $lead['lead_code'], $lead['city_name']),
                    'lead',
                    $leadId,
                    'admin/leads/index.php?lead_id=' . $leadId
                );
            }

            return ['ok' => true];
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            return ['ok' => false, 'error' => 'Database error while declining lead.'];
        }
    }

    /**
     * Log follow-up or quote response from partner company and notify Super Admin.
     */
    public static function logCompanyResponse(int $leadId, int $companyId, string $note, string $action = 'follow_up', ?float $quotedAmount = null): bool
    {
        $pdo = db();
        $stmt = $pdo->prepare('SELECT id FROM lead_assignments WHERE lead_id = ? AND company_id = ? LIMIT 1');
        $stmt->execute([$leadId, $companyId]);
        $assignId = (int) $stmt->fetchColumn();
        if ($assignId <= 0) {
            return false;
        }

        $allowedActions = ['follow_up', 'quote_sent', 'status_update', 'internal_note'];
        if (!in_array($action, $allowedActions, true)) {
            $action = 'follow_up';
        }

        $pdo->prepare('INSERT INTO lead_responses (lead_assignment_id, lead_id, company_id, action, response_note, quoted_amount) VALUES (?, ?, ?, ?, ?, ?)')
            ->execute([$assignId, $leadId, $companyId, $action, $note, $quotedAmount]);

        $leadStmt = $pdo->prepare('SELECT lead_code FROM leads WHERE id = ? LIMIT 1');
        $leadStmt->execute([$leadId]);
        $leadCode = (string) ($leadStmt->fetchColumn() ?: ('#' . $leadId));

        $compStmt = $pdo->prepare('SELECT company_name FROM companies WHERE id = ? LIMIT 1');
        $compStmt->execute([$companyId]);
        $compName = (string) ($compStmt->fetchColumn() ?: 'Partner');

        self::logActivity($leadId, 'company', $companyId, 'lead_response_' . $action, $compName . ': ' . ($note ?: 'Updated lead response.'));

        NotificationService::notifyAdmin(
            'lead_response',
            'Lead Update on ' . $leadCode,
            sprintf('%s posted a %s update: %s', $compName, str_replace('_', ' ', $action), $note ?: 'Status updated'),
            'lead',
            $leadId,
            'admin/leads/index.php?lead_id=' . $leadId
        );

        return true;
    }

    /**
     * Manual Super Admin approval for generalized Premium distribution.
     */
    public static function approveGeneralizedDistribution(int $leadId, int $adminId): bool
    {
        $pdo = db();
        $stmt = $pdo->prepare('
            UPDATE leads
            SET generalized_approved_by = ?, generalized_approved_at = NOW(), distribution_stage = "generalized_pending_approval"
            WHERE id = ? AND accepted_company_id IS NULL
        ');
        $stmt->execute([$adminId, $leadId]);
        if ($stmt->rowCount() > 0) {
            $leadStmt = $pdo->prepare('SELECT lead_code FROM leads WHERE id = ? LIMIT 1');
            $leadStmt->execute([$leadId]);
            $leadCode = (string) ($leadStmt->fetchColumn() ?: ('#' . $leadId));

            self::logActivity($leadId, 'admin', $adminId, 'generalized_approved', 'Super Admin approved generalized Premium distribution.');
            NotificationService::notifyAdmin(
                'generalized_approval',
                'Generalized Distribution Approved: ' . $leadCode,
                'Lead ' . $leadCode . ' is approved for Premium generalized distribution.',
                'lead',
                $leadId,
                'admin/leads/index.php?lead_id=' . $leadId
            );
            return true;
        }
        return false;
    }

    /**
     * Server-side cron processor: expires overdue 60-minute SLA windows and notifies Super Admin.
     *
     * @return array{expired_assignments: int, escalated_leads: int}
     */
    public static function processExpiredSlaWindows(): array
    {
        $pdo = db();
        $expiredAssignments = 0;
        $escalatedLeads = 0;

        $overdue = $pdo->query('
            SELECT la.id, la.lead_id, l.lead_code, l.city_name
            FROM lead_assignments la
            INNER JOIN leads l ON l.id = la.lead_id
            WHERE la.status = "pending" AND la.sla_expires_at <= NOW() AND l.accepted_company_id IS NULL
        ')->fetchAll();

        $affectedLeads = [];
        $updAssign = $pdo->prepare('UPDATE lead_assignments SET status = "expired", admin_notified_expiry = 1 WHERE id = ? AND status = "pending"');

        foreach ($overdue as $row) {
            $updAssign->execute([$row['id']]);
            if ($updAssign->rowCount() > 0) {
                $expiredAssignments++;
                $affectedLeads[(int) $row['lead_id']] = [
                    'lead_code' => $row['lead_code'],
                    'city_name' => $row['city_name'],
                ];
            }
        }

        $pendingCountStmt = $pdo->prepare('SELECT COUNT(*) FROM lead_assignments WHERE lead_id = ? AND status = "pending"');
        $updLead = $pdo->prepare('UPDATE leads SET distribution_stage = "generalized_pending_approval", status = "sla_expired" WHERE id = ? AND accepted_company_id IS NULL');

        foreach ($affectedLeads as $leadId => $meta) {
            $pendingCountStmt->execute([$leadId]);
            if ((int) $pendingCountStmt->fetchColumn() === 0) {
                $updLead->execute([$leadId]);
                $escalatedLeads++;
                self::logActivity(
                    $leadId,
                    'cron',
                    null,
                    'sla_expired_escalated',
                    '60-minute response window expired without acceptance. Awaiting Super Admin review or generalized approval.'
                );
                NotificationService::notifyAdmin(
                    'sla_timeout',
                    '60-Min SLA Timeout: ' . $meta['lead_code'],
                    sprintf('Assigned partners did not respond within 60 minutes for %s (%s). Manual review/generalized approval required.', $meta['lead_code'], $meta['city_name']),
                    'lead',
                    $leadId,
                    'admin/leads/index.php?lead_id=' . $leadId
                );
                WhatsAppService::notifyAdminSlaExpiry($leadId, $meta['lead_code'], $meta['city_name']);
            }
        }

        return [
            'expired_assignments' => $expiredAssignments,
            'escalated_leads'     => $escalatedLeads,
        ];
    }

    public static function logActivity(int $leadId, string $actorType, ?int $actorId, string $eventType, string $description, ?array $metadata = null): void
    {
        $stmt = db()->prepare('
            INSERT INTO lead_activity_logs (lead_id, actor_type, actor_id, event_type, description, metadata_json)
            VALUES (?, ?, ?, ?, ?, ?)
        ');
        $stmt->execute([
            $leadId,
            $actorType,
            $actorId,
            $eventType,
            $description,
            $metadata ? json_encode($metadata, JSON_UNESCAPED_UNICODE) : null,
        ]);
    }
}
