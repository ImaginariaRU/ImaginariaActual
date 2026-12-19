#!/usr/bin/env php
<?php

declare(strict_types=1);

use Imaginaria\Core\Cron;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('APP_HOST') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = '/admin.cron/scheduler.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';
require_once $sRoot . '/app/Core/Cron.php';

class SchedulerCron extends Cron
{
    public function Client()
    {
        $aResult = $this->Scheduler()->RunDueTasks((int)(Config::Get('module.scheduler.batch_size') ?: 50));
        $sLine = sprintf(
            'Scheduler: found=%d done=%d retried=%d failed=%d skipped=%d',
            $aResult['found'],
            $aResult['done'],
            $aResult['retried'],
            $aResult['failed'],
            $aResult['skipped']
        );
        $this->Log($sLine);
        print $sLine . PHP_EOL;
    }
}

$sLockFile = rtrim((string)Config::Get('sys.cache.dir'), '/\\') . DIRECTORY_SEPARATOR . 'scheduler.lock';
$app = new SchedulerCron($sLockFile);

try {
    print $app->Exec();
} catch (Throwable $e) {
    fwrite(STDERR, 'Scheduler cron failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
