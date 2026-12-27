<?php
declare(strict_types=1);

/**
 * 3D ASCII Christmas / New Year Greeting Card — Bilingual PHP Entrypoint (index.php)
 *
 * @author    Hüseyin Pehlivan (pehlivancore) <https://www.huseyinpehlivan.com>
 * @copyright Copyright (c) 2026 Hüseyin Pehlivan
 * @license   MIT License (see LICENSE file)
 *
 * Original 3D ASCII Christmas tree concept & shaders inspired by Luca Radez (@luca_radez).
 * JetBrains Mono font licensed under SIL Open Font License 1.1 (fonts/OFL.txt).
 *
 * Supported modes:
 *   1) 30-day short link: ?k=<12-char-id>
 *   2) Query parameters:  ?lang=tr|en&isim=...&baslik=...&mesaj=...&imza=...&mod=kart|kod&muzik=...
 *   3) Editor mode:       no parameters
 */

require_once __DIR__ . '/storage.php';

send_security_headers(false);

$defaultMsgTr = 'Yeni yılın sana sağlık, huzur, mutluluk ve hayallerinin gerçeğe dönüştüğü harika günler getirmesini dilerim.';
$defaultMsgEn = 'Wishing you health, peace, joy, and wonderful new beginnings throughout the year ahead.';

$lang       = clean_lang($_GET['lang'] ?? 'tr');
$defaultTitle = $lang === 'en' ? 'MERRY CHRISTMAS' : 'MUTLU YILLAR';
$defaultMsg   = $lang === 'en' ? $defaultMsgEn : $defaultMsgTr;

$name       = '';
$title      = $defaultTitle;
$message    = $defaultMsg;
$signature  = '';
$panelMode  = 'kart';
$tracks     = list_mp3_tracks();
$track      = clean_track('carol.mp3');
$hasCustom  = false;
$cardId     = '';
$expiresAt  = 0;
$isExpired  = false;

// 1) Persistent 30-day short card ID (?k=...)
$kParam = isset($_GET['k']) && is_string($_GET['k']) ? trim($_GET['k']) : '';
if ($kParam !== '') {
    if (is_valid_card_id($kParam)) {
        $loaded = load_card_by_id($kParam);
        if (is_array($loaded)) {
            if (!empty($loaded['expired'])) {
                $isExpired = true;
            } else {
                $cardId    = $kParam;
                $lang      = clean_lang($loaded['lang'] ?? 'tr');
                $defaultTitle = $lang === 'en' ? 'MERRY CHRISTMAS' : 'MUTLU YILLAR';
                $defaultMsg   = $lang === 'en' ? $defaultMsgEn : $defaultMsgTr;
                $title     = clean_text($loaded['title'] ?? $defaultTitle, 32, false) ?: $defaultTitle;
                $name      = clean_text($loaded['name'] ?? '', 32, false);
                $message   = clean_text($loaded['message'] ?? $defaultMsg, 320, true) ?: $defaultMsg;
                $signature = clean_text($loaded['signature'] ?? '', 40, false);
                $panelMode = (($loaded['panelMode'] ?? 'kart') === 'kod') ? 'kod' : 'kart';
                $track     = clean_track($loaded['track'] ?? 'carol.mp3');
                $expiresAt = (int) ($loaded['expires_at'] ?? 0);
                $hasCustom = true;
            }
        } else {
            $isExpired = true;
        }
    } else {
        $isExpired = true;
    }
} else {
    // 2) Direct query parameters (supports both TR and EN parameter aliases)
    $name      = clean_text($_GET['isim'] ?? ($_GET['name'] ?? ''), 32, false);
    $titleRaw  = clean_text($_GET['baslik'] ?? ($_GET['title'] ?? $defaultTitle), 32, false);
    $title     = $titleRaw !== '' ? $titleRaw : $defaultTitle;
    $msgRaw    = clean_text($_GET['mesaj'] ?? ($_GET['message'] ?? $defaultMsg), 320, true);
    $message   = $msgRaw !== '' ? $msgRaw : $defaultMsg;
    $signature = clean_text($_GET['imza'] ?? ($_GET['from'] ?? ''), 40, false);
    $panelMode = (($_GET['mod'] ?? ($_GET['mode'] ?? 'kart')) === 'kod') ? 'kod' : 'kart';
    $track     = clean_track($_GET['muzik'] ?? ($_GET['track'] ?? 'carol.mp3'));
    $hasCustom = isset($_GET['isim']) || isset($_GET['name']) || isset($_GET['baslik']) || isset($_GET['title'])
        || isset($_GET['mesaj']) || isset($_GET['message']) || isset($_GET['imza']) || isset($_GET['from']) || isset($_GET['kart']);
}

if ($lang === 'en') {
    $ogTitle = $name !== ''
        ? "{$title} for {$name} 🎄"
        : "{$title} — 3D ASCII Greeting Card 🎄";
    $ogDesc = $isExpired
        ? 'This 30-day holiday card has expired. Create your own 3D ASCII card in seconds!'
        : ($signature !== '' ? "{$message} — {$signature}" : $message);
} else {
    $ogTitle = $name !== ''
        ? "{$name} için {$title} 🎄"
        : "{$title} — 3D ASCII Yılbaşı Kartı 🎄";
    $ogDesc = $isExpired
        ? 'Bu yılbaşı kartının 30 günlük geçerlilik süresi doldu. Hemen kendi yeni yıl kartını oluşturabilirsin!'
        : ($signature !== '' ? "{$message} — {$signature}" : $message);
}

$eTitle = htmlspecialchars($ogTitle, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
$eDesc  = htmlspecialchars($ogDesc, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

$metaBlock = <<<HTML
<title>{$eTitle}</title>
<meta name="description" content="{$eDesc}">
<meta name="robots" content="noindex, nofollow">
<meta property="og:type" content="website">
<meta property="og:title" content="{$eTitle}">
<meta property="og:description" content="{$eDesc}">
<meta name="twitter:card" content="summary">
<meta name="twitter:title" content="{$eTitle}">
<meta name="twitter:description" content="{$eDesc}">
HTML;

$config = [
    'lang'          => $lang,
    'title'         => $title,
    'name'          => $name,
    'message'       => $message,
    'signature'     => $signature,
    'panelMode'     => $panelMode,
    'track'         => $track,
    'tracks'        => $tracks,
    'recipientMode' => $hasCustom,
    'cardId'        => $cardId,
    'expiresAt'     => $expiresAt,
    'expired'       => $isExpired,
    'hasServerApi'  => true,
];

$jsonConfig = json_encode(
    $config,
    JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
);

$configBlock = "<script>\n  window.CARD_CONFIG = {$jsonConfig};\n</script>";

$htmlPath = __DIR__ . DIRECTORY_SEPARATOR . 'index.html';
$html = @file_get_contents($htmlPath);
if ($html === false) {
    http_response_code(500);
    echo 'index.html not found.';
    exit;
}

$html = preg_replace('/<html lang="[^"]*">/', '<html lang="' . $lang . '">', $html, 1);
$html = preg_replace('/<!-- PHP_META -->.*?<!-- \/PHP_META -->/s', $metaBlock, $html, 1);
$html = preg_replace('/<!-- PHP_CONFIG -->.*?<!-- \/PHP_CONFIG -->/s', $configBlock, $html, 1);

echo $html;
