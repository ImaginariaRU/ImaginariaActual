#!/usr/bin/env php
<?php

declare(strict_types=1);

use Arris\Toolkit\RedisClient;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

// CLI не имеет HTTP-окружения, а config.local.php и некоторые плагины его читают.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('APP_HOST') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = '/admin.tools/postinst.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);

require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aArgs = array_slice($GLOBALS['argv'] ?? [], 1);

if (in_array('--help', $aArgs, true) || in_array('-h', $aArgs, true)) {
    echo 'Usage: php admin.tools/postinst.php --redis:clear', PHP_EOL;
    exit(0);
}

$aUnknownArgs = array_diff($aArgs, ['--redis:clear']);
if (!empty($aUnknownArgs)) {
    fwrite(STDERR, 'Unknown argument(s): ' . implode(' ', $aUnknownArgs) . PHP_EOL);
    fwrite(STDERR, 'Usage: php admin.tools/postinst.php --redis:clear' . PHP_EOL);
    exit(1);
}

if (!in_array('--redis:clear', $aArgs, true)) {
    fwrite(STDERR, 'Usage: php admin.tools/postinst.php --redis:clear' . PHP_EOL);
    exit(1);
}

$aRedisConfig = Config::Get('redis');
if (!is_array($aRedisConfig)) {
    fwrite(STDERR, 'Redis config section is missing (redis.*)' . PHP_EOL);
    exit(1);
}

if (!(bool)($aRedisConfig['enabled'] ?? false)) {
    echo 'Redis is disabled in config (redis.enabled = false), nothing to clear.', PHP_EOL;
    exit(0);
}

$sHost = (string)($aRedisConfig['host'] ?? '127.0.0.1');
$iPort = (int)($aRedisConfig['port'] ?? 6379);
$iDatabase = (int)($aRedisConfig['database'] ?? 0);
$sPassword = isset($aRedisConfig['password']) && $aRedisConfig['password'] !== null && $aRedisConfig['password'] !== ''
    ? (string)$aRedisConfig['password']
    : null;

try {
    $oRedis = new RedisClient($sHost, $iPort, $iDatabase, $sPassword, true);
    $oRedis->connect();

    // phpredis::select() при несуществующем номере БД возвращает false без исключения,
    // поэтому обязательно проверяем, что реально выбрана нужная БД, прежде чем делать FLUSHDB.
    $iActualDatabase = (int)$oRedis->getClient()->getDbNum();
    if ($iActualDatabase !== $iDatabase) {
        throw new RuntimeException(sprintf(
            'Redis selected database #%d instead of configured #%d',
            $iActualDatabase,
            $iDatabase
        ));
    }

    $iKeys = (int)$oRedis->getClient()->dbSize();
    if (!$oRedis->flushDatabase()) {
        throw new RuntimeException('FLUSHDB returned false');
    }

    echo sprintf(
        'Redis database #%d (%s:%d) cleared: %d key(s) removed.',
        $iDatabase,
        $sHost,
        $iPort,
        $iKeys
    ), PHP_EOL;

    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, sprintf(
        'Failed to clear Redis database #%d (%s:%d): %s',
        $iDatabase,
        $sHost,
        $iPort,
        $e->getMessage()
    ) . PHP_EOL);
    exit(1);
}
