<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/functions.php';

/**
 * Server-side reverse geocoding service.
 * Keeps any external API keys strictly on the server, never in frontend JavaScript.
 */
final class ReverseGeocodingService
{
    /**
     * Reverse-geocode coordinates and match against active cities in MySQL.
     *
     * @return array{ok: bool, matched: bool, detected_name: ?string, city: ?array, distance_km: ?float, message: string}
     */
    public static function detectCity(float $latitude, float $longitude): array
    {
        if ($latitude < -90 || $latitude > 90 || $longitude < -180 || $longitude > 180) {
            return [
                'ok'            => false,
                'matched'       => false,
                'detected_name' => null,
                'city'          => null,
                'distance_km'   => null,
                'message'       => 'Invalid geographic coordinates.',
            ];
        }

        $cfg = app_config()['geocode'];
        $candidates = [];
        $detectedLabel = null;

        if (($cfg['provider'] ?? 'nominatim') === 'google' && !empty($cfg['google_key'])) {
            $res = self::fetchGoogle($latitude, $longitude, (string) $cfg['google_key']);
            $candidates = $res['candidates'];
            $detectedLabel = $res['label'];
        } else {
            $res = self::fetchNominatim($latitude, $longitude, (string) ($cfg['user_agent'] ?? 'SushilDecorPlatform/1.0'));
            $candidates = $res['candidates'];
            $detectedLabel = $res['label'];
        }

        $cities = get_active_cities();
        if ($cities === []) {
            return [
                'ok'            => true,
                'matched'       => false,
                'detected_name' => $detectedLabel,
                'city'          => null,
                'distance_km'   => null,
                'message'       => 'No active service cities configured.',
            ];
        }

        // 1. Exact or normalized name match against reverse-geocoded locality/city/state_district
        foreach ($candidates as $cand) {
            $normCand = self::normalizeName($cand);
            if ($normCand === '') {
                continue;
            }
            foreach ($cities as $city) {
                $normCity = self::normalizeName((string) $city['name']);
                if ($normCity === $normCand || str_contains($normCand, $normCity) || str_contains($normCity, $normCand)) {
                    return [
                        'ok'            => true,
                        'matched'       => true,
                        'detected_name' => $detectedLabel ?? $city['name'],
                        'city'          => $city,
                        'distance_km'   => null,
                        'message'       => 'Matched active service city: ' . $city['name'],
                    ];
                }
            }
        }

        // 2. Coordinate proximity match (within 75 km radius of a configured city center)
        $nearest = null;
        $nearestKm = PHP_FLOAT_MAX;
        foreach ($cities as $city) {
            if ($city['latitude'] === null || $city['longitude'] === null) {
                continue;
            }
            $km = self::haversineKm($latitude, $longitude, (float) $city['latitude'], (float) $city['longitude']);
            if ($km < $nearestKm) {
                $nearestKm = $km;
                $nearest = $city;
            }
        }

        if ($nearest !== null && $nearestKm <= 75.0) {
            return [
                'ok'            => true,
                'matched'       => true,
                'detected_name' => $detectedLabel ?? $nearest['name'],
                'city'          => $nearest,
                'distance_km'   => round($nearestKm, 1),
                'message'       => 'Matched nearby service city: ' . $nearest['name'],
            ];
        }

        return [
            'ok'            => true,
            'matched'       => false,
            'detected_name' => $detectedLabel,
            'city'          => null,
            'distance_km'   => $nearest ? round($nearestKm, 1) : null,
            'message'       => $detectedLabel
                ? "We detected {$detectedLabel}. Select an active service city below to view available decor."
                : 'Could not match your exact location. Please choose a city manually.',
        ];
    }

    private static function fetchNominatim(float $lat, float $lon, string $userAgent): array
    {
        if (!function_exists('curl_init')) {
            return ['candidates' => [], 'label' => null];
        }

        $url = sprintf(
            'https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat=%s&lon=%s&zoom=10&addressdetails=1',
            rawurlencode((string) $lat),
            rawurlencode((string) $lon)
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
            CURLOPT_HTTPHEADER     => [
                'Accept: application/json',
                'User-Agent: ' . $userAgent,
            ],
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $code !== 200) {
            return ['candidates' => [], 'label' => null];
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || !isset($data['address']) || !is_array($data['address'])) {
            return ['candidates' => [], 'label' => null];
        }

        $addr = $data['address'];
        $candidates = array_values(array_filter([
            $addr['city'] ?? null,
            $addr['town'] ?? null,
            $addr['state_district'] ?? null,
            $addr['county'] ?? null,
            $addr['suburb'] ?? null,
            $addr['state'] ?? null,
        ], 'is_string'));

        return [
            'candidates' => $candidates,
            'label'      => $candidates[0] ?? null,
        ];
    }

    private static function fetchGoogle(float $lat, float $lon, string $apiKey): array
    {
        if (!function_exists('curl_init')) {
            return ['candidates' => [], 'label' => null];
        }

        $url = sprintf(
            'https://maps.googleapis.com/maps/api/geocode/json?latlng=%s,%s&result_type=locality|administrative_area_level_2&key=%s',
            rawurlencode((string) $lat),
            rawurlencode((string) $lon),
            rawurlencode($apiKey)
        );

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 6,
            CURLOPT_CONNECTTIMEOUT => 4,
        ]);
        $raw = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if (!is_string($raw) || $code !== 200) {
            return ['candidates' => [], 'label' => null];
        }

        $data = json_decode($raw, true);
        $candidates = [];
        foreach ($data['results'][0]['address_components'] ?? [] as $comp) {
            if (!empty($comp['long_name'])) {
                $candidates[] = (string) $comp['long_name'];
            }
        }

        return [
            'candidates' => $candidates,
            'label'      => $candidates[0] ?? null,
        ];
    }

    private static function normalizeName(string $name): string
    {
        $clean = strtolower(trim($name));
        $clean = str_replace(['new delhi', 'delhi ncr', 'bengaluru', 'bangalore', 'bombay', 'calcutta'], ['delhi', 'delhi', 'bengaluru', 'bengaluru', 'mumbai', 'kolkata'], $clean);
        return preg_replace('/[^a-z0-9]/', '', $clean) ?? '';
    }

    private static function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadius = 6371.0;
        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);
        $a = sin($dLat / 2) ** 2 + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;
        return 2 * $earthRadius * asin(min(1.0, sqrt($a)));
    }
}

