<?php
declare(strict_types=1);

require_once __DIR__ . '/NotificationService.php';

/**
 * WhatsApp Business Cloud API Service Layer.
 * Honest reporting: never reports success unless the external Cloud API returns HTTP 2xx + message ID.
 */
final class WhatsAppService
{
    public static function getSettings(): ?array
    {
        try {
            $row = db()->query('SELECT * FROM whatsapp_settings ORDER BY id ASC LIMIT 1')->fetch();
            return $row ?: null;
        } catch (Throwable $e) {
            return null;
        }
    }

    /**
     * Send a template message via Meta WhatsApp Cloud API and persist audit logs.
     *
     * @return array{ok: bool, log_id: ?int, status: string, error?: string}
     */
    public static function sendTemplate(
        string $recipientPhone,
        string $templateName,
        array $bodyParams = [],
        ?int $leadId = null,
        ?int $companyId = null,
        string $recipientType = 'company',
        string $notificationType = 'lead_assigned'
    ): array {
        $pdo = db();
        $settings = self::getSettings();
        $normalizedPhone = self::normalizePhone($recipientPhone, $settings['default_country_code'] ?? '91');

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => $normalizedPhone,
            'type'              => 'template',
            'template'          => [
                'name'       => $templateName,
                'language'   => ['code' => 'en'],
                'components' => $bodyParams !== [] ? [[
                    'type'       => 'body',
                    'parameters' => array_map(
                        static fn($val) => ['type' => 'text', 'text' => (string) $val],
                        $bodyParams
                    ),
                ]] : [],
            ],
        ];

        $logStmt = $pdo->prepare('
            INSERT INTO whatsapp_message_logs
            (lead_id, company_id, recipient_phone, template_name, message_payload, status)
            VALUES (?, ?, ?, ?, ?, "queued")
        ');
        $logStmt->execute([
            $leadId,
            $companyId,
            $normalizedPhone,
            $templateName,
            json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);
        $logId = (int) $pdo->lastInsertId();

        if (!$settings || !(int) $settings['is_enabled'] || $settings['status'] !== 'active'
            || empty($settings['phone_number_id']) || empty($settings['access_token_encrypted'])) {
            $err = 'WhatsApp Cloud API credentials are not configured or disabled in Super Admin settings.';
            $pdo->prepare('UPDATE whatsapp_message_logs SET status = "failed", error_message = ? WHERE id = ?')
                ->execute([$err, $logId]);
            NotificationService::logDelivery('whatsapp', $recipientType, $companyId, $notificationType, $leadId, 'not_configured', $err);
            return ['ok' => false, 'log_id' => $logId, 'status' => 'not_configured', 'error' => $err];
        }

        if (!function_exists('curl_init')) {
            $err = 'cURL extension unavailable on server.';
            $pdo->prepare('UPDATE whatsapp_message_logs SET status = "failed", error_message = ? WHERE id = ?')
                ->execute([$err, $logId]);
            NotificationService::logDelivery('whatsapp', $recipientType, $companyId, $notificationType, $leadId, 'failed', $err);
            return ['ok' => false, 'log_id' => $logId, 'status' => 'failed', 'error' => $err];
        }

        $apiVersion = preg_replace('/[^a-zA-Z0-9.]/', '', (string) ($settings['api_version'] ?: 'v20.0'));
        $endpoint = sprintf(
            'https://graph.facebook.com/%s/%s/messages',
            $apiVersion,
            rawurlencode((string) $settings['phone_number_id'])
        );

        $ch = curl_init($endpoint);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 10,
            CURLOPT_HTTPHEADER     => [
                'Authorization: Bearer ' . $settings['access_token_encrypted'],
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS     => json_encode($payload, JSON_UNESCAPED_UNICODE),
        ]);

        $rawResponse = curl_exec($ch);
        $httpStatus = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($curlErr !== '' || !is_string($rawResponse)) {
            $err = $curlErr !== '' ? $curlErr : 'Empty response from WhatsApp Cloud API.';
            $pdo->prepare('UPDATE whatsapp_message_logs SET http_status = ?, status = "failed", error_message = ? WHERE id = ?')
                ->execute([$httpStatus ?: null, $err, $logId]);
            NotificationService::logDelivery('whatsapp', $recipientType, $companyId, $notificationType, $leadId, 'failed', $err);
            return ['ok' => false, 'log_id' => $logId, 'status' => 'failed', 'error' => $err];
        }

        $decoded = json_decode($rawResponse, true);
        if ($httpStatus >= 200 && $httpStatus < 300 && !empty($decoded['messages'][0]['id'])) {
            $msgId = (string) $decoded['messages'][0]['id'];
            $pdo->prepare('
                UPDATE whatsapp_message_logs
                SET provider_message_id = ?, http_status = ?, response_payload = ?, status = "sent", sent_at = NOW()
                WHERE id = ?
            ')->execute([$msgId, $httpStatus, $rawResponse, $logId]);

            NotificationService::logDelivery('whatsapp', $recipientType, $companyId, $notificationType, $leadId, 'sent', 'Message ID: ' . $msgId);
            return ['ok' => true, 'log_id' => $logId, 'status' => 'sent'];
        }

        $errMsg = $decoded['error']['message'] ?? 'WhatsApp API rejected message.';
        $pdo->prepare('
            UPDATE whatsapp_message_logs
            SET http_status = ?, response_payload = ?, error_message = ?, status = "failed"
            WHERE id = ?
        ')->execute([$httpStatus, $rawResponse, $errMsg, $logId]);
        NotificationService::logDelivery('whatsapp', $recipientType, $companyId, $notificationType, $leadId, 'failed', $errMsg);

        return ['ok' => false, 'log_id' => $logId, 'status' => 'failed', 'error' => $errMsg];
    }

    public static function notifyAdminNewLead(int $leadId, string $leadCode, string $cityName, string $customerName, string $sourceType): void
    {
        $settings = self::getSettings();
        $rawNumbers = trim((string) ($settings['admin_alert_numbers'] ?? ''));
        if ($rawNumbers === '') {
            $rawNumbers = get_setting('contact_whatsapp', '');
        }
        $numbers = array_filter(array_map('trim', explode(',', $rawNumbers)));
        if ($numbers === []) {
            NotificationService::logDelivery('whatsapp', 'admin', null, 'new_' . $sourceType, $leadId, 'not_configured', 'No Super Admin WhatsApp recipient number configured.');
            return;
        }

        $template = $settings['template_lead_assigned'] ?: 'new_customer_lead_admin';
        foreach ($numbers as $num) {
            self::sendTemplate($num, $template, [$leadCode, $customerName, $cityName], $leadId, null, 'admin', 'new_' . $sourceType);
        }
    }

    public static function notifyAdminSlaExpiry(int $leadId, string $leadCode, string $cityName): void
    {
        $settings = self::getSettings();
        $rawNumbers = trim((string) ($settings['admin_alert_numbers'] ?? ''));
        if ($rawNumbers === '') {
            NotificationService::logDelivery('whatsapp', 'admin', null, 'sla_timeout', $leadId, 'not_configured', 'No Super Admin alert number configured.');
            return;
        }
        $numbers = array_filter(array_map('trim', explode(',', $rawNumbers)));
        $template = $settings['template_sla_alert'] ?: 'lead_sla_expired_admin';
        foreach ($numbers as $num) {
            self::sendTemplate($num, $template, [$leadCode, $cityName], $leadId, null, 'admin', 'sla_timeout');
        }
    }

    /**
     * Retry a failed WhatsApp message log using its recorded recipient, template, and parameters.
     *
     * @return array{ok: bool, log_id: ?int, status: string, error?: string}
     */
    public static function retryFailedLog(int $logId): array
    {
        $stmt = db()->prepare('SELECT * FROM whatsapp_message_logs WHERE id = ? LIMIT 1');
        $stmt->execute([$logId]);
        $row = $stmt->fetch();
        if (!$row) {
            return ['ok' => false, 'log_id' => null, 'status' => 'failed', 'error' => 'Message log not found.'];
        }

        $payload = json_decode((string) ($row['message_payload'] ?? '{}'), true);
        $params = [];
        foreach ($payload['template']['components'][0]['parameters'] ?? [] as $p) {
            if (isset($p['text'])) {
                $params[] = (string) $p['text'];
            }
        }

        return self::sendTemplate(
            (string) $row['recipient_phone'],
            (string) $row['template_name'],
            $params,
            $row['lead_id'] !== null ? (int) $row['lead_id'] : null,
            $row['company_id'] !== null ? (int) $row['company_id'] : null,
            $row['company_id'] !== null ? 'company' : 'admin',
            'manual_retry'
        );
    }

    private static function normalizePhone(string $phone, string $defaultCc): string
    {
        $digits = preg_replace('/\D/', '', $phone) ?? '';
        if (strlen($digits) === 10) {
            return $defaultCc . $digits;
        }
        return $digits;
    }
}
