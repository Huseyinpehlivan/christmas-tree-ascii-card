<?php
declare(strict_types=1);

/**
 * 3D ASCII Christmas / New Year Greeting Card — Hardened 30-Day Share API (api.php)
 *
 * @author    Hüseyin Pehlivan (pehlivancore) <https://www.huseyinpehlivan.com>
 * @copyright Copyright (c) 2026 Hüseyin Pehlivan
 * @license   MIT License (see LICENSE file)
 *
 * Security controls:
 *  - POST + application/json only, max 4 KB payload
 *  - Same-Origin host verification
 *  - Strict field whitelist, length limits, and UTF-8 sanitization
 *  - Hashed-IP rate limiting (15 cards/hour/IP; raw IPs never stored)
 *  - Global active card quota (5,000 cards max) + 30-day TTL
 */

require_once __DIR__ . '/storage.php';

send_security_headers(true);

function json_fail(int $status, string $msg): never {
    http_response_code($status);
    echo json_encode(['ok' => false, 'error' => $msg], JSON_UNESCAPED_UNICODE);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Allow: POST');
    json_fail(405, 'Method Not Allowed (POST only).');
}

$host = strtolower((string) ($_SERVER['HTTP_HOST'] ?? ''));
$origin = (string) ($_SERVER['HTTP_ORIGIN'] ?? '');
if ($origin !== '') {
    $origHost = strtolower((string) (parse_url($origin, PHP_URL_HOST) ?? ''));
    $origPort = parse_url($origin, PHP_URL_PORT);
    $origFull = $origPort ? "{$origHost}:{$origPort}" : $origHost;
    if ($host !== '' && $origFull !== $host && $origHost !== explode(':', $host)[0]) {
        json_fail(403, 'Forbidden origin.');
    }
}

$contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
if (!str_contains($contentType, 'application/json')) {
    json_fail(415, 'Content-Type must be application/json.');
}

$contentLength = (int) ($_SERVER['CONTENT_LENGTH'] ?? 0);
if ($contentLength > MAX_REQUEST_BYTES) {
    json_fail(413, 'Payload too large.');
}

$rawBody = file_get_contents('php://input', false, null, 0, MAX_REQUEST_BYTES + 1);
if ($rawBody === false || strlen($rawBody) > MAX_REQUEST_BYTES) {
    json_fail(413, 'Payload exceeds limit.');
}

$input = json_decode($rawBody, true);
if (!is_array($input)) {
    json_fail(400, 'Invalid JSON body.');
}

$lang = clean_lang($input['lang'] ?? 'tr');
[$cardsDir, $rateDir] = ensure_storage_dirs();

// Hashed-IP hourly rate limit
$clientIp = (string) ($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0');
$ipKey = hash('sha256', $clientIp . '|' . date('Y-m-d') . '|' . __DIR__);
$rateFile = $rateDir . DIRECTORY_SEPARATOR . $ipKey . '.json';
$now = time();

$fp = @fopen($rateFile, 'c+');
if ($fp !== false) {
    if (flock($fp, LOCK_EX)) {
        $existing = stream_get_contents($fp);
        $hits = is_string($existing) ? json_decode($existing, true) : [];
        if (!is_array($hits)) {
            $hits = [];
        }
        $hits = array_values(array_filter($hits, static fn($ts) => is_int($ts) && ($now - $ts) < RATE_LIMIT_WINDOW));
        if (count($hits) >= RATE_LIMIT_MAX) {
            flock($fp, LOCK_UN);
            fclose($fp);
            json_fail(429, $lang === 'en'
                ? 'Too many cards created. Please try again later.'
                : 'Çok fazla kart oluşturdunuz. Lütfen biraz sonra tekrar deneyin.');
        }
        $hits[] = $now;
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($hits));
        fflush($fp);
        flock($fp, LOCK_UN);
    }
    fclose($fp);
}

// Disk-fill protection
$existingCards = @glob($cardsDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
if (count($existingCards) >= MAX_ACTIVE_CARDS) {
    $res = cleanup_expired_files();
    if ($res['active_cards'] >= MAX_ACTIVE_CARDS) {
        json_fail(503, $lang === 'en'
            ? 'Card storage quota is full. Please try again later.'
            : 'Kart depolama kotası dolu. Lütfen daha sonra deneyin.');
    }
} elseif (random_int(1, 50) === 1) {
    cleanup_expired_files();
}

$defaultTitle = $lang === 'en' ? 'MERRY CHRISTMAS' : 'MUTLU YILLAR';
$title     = clean_text($input['title'] ?? $defaultTitle, 32, false);
if ($title === '') {
    $title = $defaultTitle;
}
$name      = clean_text($input['name'] ?? '', 32, false);
$message   = clean_text($input['message'] ?? '', 320, true);
$signature = clean_text($input['signature'] ?? '', 40, false);
$panelMode = (($input['panelMode'] ?? 'kart') === 'kod') ? 'kod' : 'kart';
$track     = clean_track($input['track'] ?? 'carol.mp3');

$expiresAt = $now + CARD_TTL_SECONDS;

$id = '';
$targetPath = '';
for ($attempt = 0; $attempt < 6; $attempt++) {
    $candidate = generate_card_id(12);
    $path = card_file_path($candidate);
    if ($path !== null && !file_exists($path)) {
        $id = $candidate;
        $targetPath = $path;
        break;
    }
}
if ($id === '' || $targetPath === '') {
    json_fail(500, 'Could not allocate card ID.');
}

$record = [
    'id'         => $id,
    'lang'       => $lang,
    'title'      => $title,
    'name'       => $name,
    'message'    => $message,
    'signature'  => $signature,
    'panelMode'  => $panelMode,
    'track'      => $track,
    'created_at' => $now,
    'expires_at' => $expiresAt,
];

$payload = json_encode($record, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT);
if ($payload === false || @file_put_contents($targetPath, $payload, LOCK_EX) === false) {
    json_fail(500, 'Failed to save card.');
}
@chmod($targetPath, 0640);

$isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
    || (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https')
    || ((int) ($_SERVER['SERVER_PORT'] ?? 80) === 443);
$scheme = $isHttps ? 'https' : 'http';
$scriptDir = rtrim(str_replace('\\', '/', dirname((string) ($_SERVER['SCRIPT_NAME'] ?? '/'))), '/');
$basePath = $scriptDir === '' ? '/' : ($scriptDir . '/');
$shareUrl = "{$scheme}://{$host}{$basePath}?k={$id}";

echo json_encode([
    'ok'            => true,
    'id'            => $id,
    'url'           => $shareUrl,
    'expires_at'    => $expiresAt,
    'expires_label' => $lang === 'en' ? date('Y-m-d', $expiresAt) : date('d.m.Y', $expiresAt),
    'ttl_days'      => 30,
], JSON_UNESCAPED_UNICODE);
