<?php

/**
 * Single run of the scheduled backup for a system cron job.
 * Exit codes: 0 - ok or nothing to do, 1 - error.
 *
 * Cron line (every 5 minutes): /5 * * * * php /path/to/cockpit/addons/Backup/cron.php
 */

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

date_default_timezone_set('UTC');

require dirname(__DIR__, 2) . '/bootstrap.php';

$backup = Cockpit::instance()->module('backup');
$backup->applyWorkerLocale();

try {
    $result = $backup->runScheduledBackupIfDue();
    echo json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) . PHP_EOL;
} catch (\Throwable $e) {
    fwrite(STDERR, 'Scheduled backup failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

if (($result['status'] ?? '') === 'failed') {
    fwrite(STDERR, 'Scheduled backup failed: ' . ($result['error'] ?? 'unknown error') . PHP_EOL);
    exit(1);
}
