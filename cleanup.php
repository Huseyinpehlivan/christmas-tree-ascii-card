<?php
declare(strict_types=1);

/**
 * 3D ASCII Christmas / New Year Greeting Card — 30-Day Expiration Cleanup Cron (CLI-ONLY)
 *
 * @author    Hüseyin Pehlivan (pehlivancore) <https://www.huseyinpehlivan.com>
 * @copyright Copyright (c) 2026 Hüseyin Pehlivan
 * @license   MIT License (see LICENSE file)
 *
 * Direct HTTP access is strictly forbidden (403).
 * Example cron (daily at 03:30):
 *   30 3 * * * /usr/bin/php /path/to/cleanup.php >> /var/log/yenilyil-cleanup.log 2>&1
 */
if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('Forbidden');
}

require_once __DIR__ . '/storage.php';

$stats = cleanup_expired_files();
$ts = date('Y-m-d H:i:s');
echo "[{$ts}] yenilyil cleanup: deleted_cards={$stats['deleted_cards']} active_cards={$stats['active_cards']} deleted_rates={$stats['deleted_rates']}\n";
