<?php
declare(strict_types=1);

/**
 * Hostinger Scheduled Cron Script: Process 60-minute Lead SLA Expirations.
 * Can be run via CLI (`php /path/to/cron/process_leads.php`)
 * OR via secure HTTP GET (`?token=CRON_SECRET_TOKEN`) if required on shared hosting.
 */

require_once dirname(__DIR__) . '/includes/services/LeadDistributionService.php';

if (PHP_SAPI !== 'cli') {
    $expected = (string) (app_config()['cron_token'] ?? '');
    $provided = (string) ($_GET['token'] ?? '');
    if ($expected === '' || !hash_equals($expected, $provided)) {
        http_response_code(403);
        exit('Forbidden');
    }
    header('Content-Type: application/json; charset=utf-8');
}

try {
    $summary = LeadDistributionService::processExpiredSlaWindows();
    $output = [
        'ok'        => true,
        'timestamp' => date('c'),
        'summary'   => $summary,
    ];
    echo json_encode($output, JSON_PRETTY_PRINT) . PHP_EOL;
} catch (Throwable $e) {
    error_log('[Cron process_leads] ' . $e->getMessage());
    if (PHP_SAPI !== 'cli') {
        http_response_code(500);
        $publicMsg = (app_config()['debug'] ?? false) ? $e->getMessage() : 'Internal processing error. Check server logs.';
        echo json_encode(['ok' => false, 'error' => $publicMsg]) . PHP_EOL;
    } else {
        echo json_encode(['ok' => false, 'error' => $e->getMessage()]) . PHP_EOL;
    }
    exit(1);
}

