<?php
declare(strict_types=1);

/**
 * 3D ASCII Christmas / New Year Greeting Card — Shared Storage & Security Helpers
 *
 * @author    Hüseyin Pehlivan (pehlivancore) <https://www.huseyinpehlivan.com>
 * @copyright Copyright (c) 2026 Hüseyin Pehlivan
 * @license   MIT License (see LICENSE file)
 *
 * Original 3D ASCII Christmas tree concept & shaders inspired by Luca Radez (@luca_radez).
 * JetBrains Mono font licensed under SIL Open Font License 1.1 (fonts/OFL.txt).
 *
 * Direct web access is strictly denied.
 */
if (basename($_SERVER['SCRIPT_FILENAME'] ?? '') === basename(__FILE__)) {
    http_response_code(403);
    exit('Forbidden');
}

const CARD_TTL_SECONDS     = 30 * 86400; // 30 days (1 month)
const MAX_ACTIVE_CARDS     = 5000;       // Disk-fill protection (~2 MB cap)
const RATE_LIMIT_MAX       = 15;         // Max 15 cards per IP per hour
const RATE_LIMIT_WINDOW    = 3600;       // 1 hour
const MAX_REQUEST_BYTES    = 4096;       // 4 KB POST body cap

/**
 * Returns a secure storage directory for persisted card JSON files.
 * Prefers YENILYIL_DATA_DIR or sibling ../yenilyil-data outside the web root.
 */
function card_data_dir(): string {
    $envDir = getenv('YENILYIL_DATA_DIR');
    if (is_string($envDir) && $envDir !== '') {
        return rtrim($envDir, '/\\');
    }
    $sibling = dirname(__DIR__) . DIRECTORY_SEPARATOR . 'yenilyil-data';
    if (is_dir($sibling) && is_writable($sibling)) {
        return $sibling;
    }
    return __DIR__ . DIRECTORY_SEPARATOR . 'data';
}

function ensure_storage_dirs(): array {
    $base = card_data_dir();
    $cardsDir = $base . DIRECTORY_SEPARATOR . 'cards';
    $rateDir  = $base . DIRECTORY_SEPARATOR . 'ratelimit';

    foreach ([$base, $cardsDir, $rateDir] as $dir) {
        if (!is_dir($dir)) {
            @mkdir($dir, 0750, true);
        }
    }

    // Defense-in-depth guards if data/ is ever placed inside a web directory
    $htaccess = $base . DIRECTORY_SEPARATOR . '.htaccess';
    if (!is_file($htaccess)) {
        @file_put_contents($htaccess, "Options -Indexes\n<IfModule mod_authz_core.c>\n  Require all denied\n</IfModule>\n<IfModule !mod_authz_core.c>\n  Order allow,deny\n  Deny from all\n</IfModule>\n");
    }
    $indexGuard = $base . DIRECTORY_SEPARATOR . 'index.php';
    if (!is_file($indexGuard)) {
        @file_put_contents($indexGuard, "<?php http_response_code(403); exit('Forbidden');\n");
    }

    return [$cardsDir, $rateDir];
}

function send_security_headers(bool $isJson = false): void {
    header('X-Content-Type-Options: nosniff');
    header('X-Frame-Options: SAMEORIGIN');
    header('Referrer-Policy: no-referrer');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
    if ($isJson) {
        header('Content-Type: application/json; charset=UTF-8');
        header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        header("Content-Security-Policy: default-src 'self'; script-src 'self' 'unsafe-inline'; style-src 'self' 'unsafe-inline'; img-src 'self' data: blob:; media-src 'self' data: blob:; font-src 'self' data:; connect-src 'self'; frame-ancestors 'self'; base-uri 'self'; form-action 'self'");
    }
}

function clean_text(mixed $raw, int $maxLen, bool $allowNewlines = false): string {
    if (!is_string($raw)) {
        return '';
    }
    $s = @iconv('UTF-8', 'UTF-8//IGNORE', $raw);
    if ($s === false) {
        $s = $raw;
    }
    if ($allowNewlines) {
        $s = str_replace(["\r\n", "\r"], "\n", $s);
        $s = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x7F]/u', '', $s) ?? '';
    } else {
        $s = preg_replace('/[\x00-\x1F\x7F]+/u', ' ', $s) ?? '';
    }
    $s = trim($s);
    if (function_exists('mb_substr')) {
        return mb_substr($s, 0, $maxLen, 'UTF-8');
    }
    return substr($s, 0, $maxLen);
}

function clean_lang(mixed $raw): string {
    return (is_string($raw) && strtolower(trim($raw)) === 'en') ? 'en' : 'tr';
}

function is_valid_card_id(string $id): bool {
    return (bool) preg_match('/^[a-z0-9]{10,16}$/', $id);
}

/**
 * Lists carol.mp3 (default) followed by validated mp3/*.mp3 files in natural order.
 */
function list_mp3_tracks(): array {
    $mp3Dir = __DIR__ . DIRECTORY_SEPARATOR . 'mp3';
    $extras = [];
    if (is_dir($mp3Dir)) {
        $files = @glob($mp3Dir . DIRECTORY_SEPARATOR . '*.mp3') ?: [];
        foreach ($files as $f) {
            $base = basename($f);
            if ($base !== 'carol.mp3' && preg_match('/^[a-zA-Z0-9_-]{1,32}\.mp3$/', $base)) {
                $extras[] = $base;
            }
        }
        natsort($extras);
        $extras = array_values($extras);
    }
    if (!$extras) {
        for ($i = 1; $i <= 11; $i++) {
            $extras[] = "{$i}.mp3";
        }
    }
    return array_merge(['carol.mp3'], $extras);
}

/**
 * Validates selected track against whitelist + strict regex; defaults to carol.mp3.
 */
function clean_track(mixed $raw): string {
    $tracks = list_mp3_tracks();
    $default = 'carol.mp3';
    if (!is_string($raw) && !is_int($raw)) {
        return $default;
    }
    $val = trim((string) $raw);
    if ($val === '' || strtolower($val) === 'carol' || strtolower($val) === 'orijinal') {
        return $default;
    }
    if (ctype_digit($val)) {
        $val .= '.mp3';
    }
    if (!preg_match('/^[a-zA-Z0-9_-]{1,32}\.mp3$/', $val)) {
        return $default;
    }
    if (in_array($val, $tracks, true)) {
        return $val;
    }
    return $default;
}

function generate_card_id(int $length = 12): string {
    $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
    $max = strlen($alphabet) - 1;
    $id = '';
    for ($i = 0; $i < $length; $i++) {
        $id .= $alphabet[random_int(0, $max)];
    }
    return $id;
}

function card_file_path(string $id): ?string {
    if (!is_valid_card_id($id)) {
        return null;
    }
    [$cardsDir] = ensure_storage_dirs();
    return $cardsDir . DIRECTORY_SEPARATOR . $id . '.json';
}

function load_card_by_id(string $id): ?array {
    $path = card_file_path($id);
    if ($path === null || !is_file($path)) {
        return null;
    }
    $raw = @file_get_contents($path);
    if ($raw === false) {
        return null;
    }
    $data = json_decode(ltrim($raw, "\xEF\xBB\xBF"), true);
    if (!is_array($data)) {
        return null;
    }
    $expiresAt = (int) ($data['expires_at'] ?? 0);
    if ($expiresAt > 0 && time() > $expiresAt) {
        @unlink($path);
        return ['expired' => true];
    }
    return $data;
}

function cleanup_expired_files(): array {
    [$cardsDir, $rateDir] = ensure_storage_dirs();
    $now = time();
    $deletedCards = 0;
    $keptCards = 0;
    $deletedRates = 0;

    $files = @glob($cardsDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
    foreach ($files as $file) {
        $raw = @file_get_contents($file);
        $data = is_string($raw) ? json_decode(ltrim($raw, "\xEF\xBB\xBF"), true) : null;
        $expiresAt = is_array($data) ? (int) ($data['expires_at'] ?? 0) : 0;
        $mtime = (int) (@filemtime($file) ?: 0);

        $isExpired = ($expiresAt > 0 && $now > $expiresAt)
            || ($expiresAt === 0 && $mtime > 0 && ($now - $mtime) > (CARD_TTL_SECONDS + 86400));

        if ($isExpired) {
            if (@unlink($file)) {
                $deletedCards++;
            }
        } else {
            $keptCards++;
        }
    }

    $rateFiles = @glob($rateDir . DIRECTORY_SEPARATOR . '*.json') ?: [];
    foreach ($rateFiles as $rf) {
        $mtime = (int) (@filemtime($rf) ?: 0);
        if ($mtime > 0 && ($now - $mtime) > (RATE_LIMIT_WINDOW * 2)) {
            if (@unlink($rf)) {
                $deletedRates++;
            }
        }
    }

    return [
        'deleted_cards' => $deletedCards,
        'active_cards'  => $keptCards,
        'deleted_rates' => $deletedRates,
    ];
}
