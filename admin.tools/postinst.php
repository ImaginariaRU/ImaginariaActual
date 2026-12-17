#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

// CLI не имеет HTTP-окружения, а config.local.php/yaml и некоторые плагины его читают.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('APP_HOST') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = '/admin.tools/postinst.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';

$aArgs = array_slice($GLOBALS['argv'] ?? [], 1);

$sUsage = 'Usage: php admin.tools/postinst.php --redis:clear | --reload:config | --smarty:clear' . PHP_EOL;

if (in_array('--help', $aArgs, true) || in_array('-h', $aArgs, true)) {
    echo $sUsage;
    exit(0);
}

$aActions = array_values(array_intersect($aArgs, ['--redis:clear', '--reload:config', '--smarty:clear']));
$aUnknownArgs = array_diff($aArgs, ['--redis:clear', '--reload:config', '--smarty:clear']);
if (!empty($aUnknownArgs)) {
    fwrite(STDERR, 'Unknown argument(s): ' . implode(' ', $aUnknownArgs) . PHP_EOL);
    fwrite(STDERR, $sUsage);
    exit(1);
}
if (count($aActions) !== 1) {
    fwrite(STDERR, $sUsage);
    exit(1);
}

$sAction = $aActions[0];

if ($sAction === '--reload:config') {
    $GLOBALS['LS_CONFIG_FORCE_RELOAD'] = true;
}

require_once $sRoot . '/config/loader.php';

if ($sAction === '--reload:config') {
    $sStatus = Config::getCacheStatus();
    if ($sStatus === 'rebuilt') {
        echo 'Config cache reloaded in Redis (key Config:snapshot).', PHP_EOL;
        exit(0);
    }
    fwrite(STDERR, sprintf(
        'Config cache was not reloaded in Redis (status: %s).',
        $sStatus
    ) . PHP_EOL);
    exit(1);
}

if ($sAction === '--smarty:clear') {
    $aSmartyPaths = array(
        'Smarty compiled' => (string)Config::Get('path.smarty.compiled'),
        'Smarty cache' => (string)Config::Get('path.smarty.cache'),
    );

    $fnRemovePath = static function (string $sPath) use (&$fnRemovePath): void {
        if (is_link($sPath) || is_file($sPath)) {
            if (!@unlink($sPath)) {
                throw new RuntimeException("Unable to delete file: {$sPath}");
            }
            return;
        }

        if (!is_dir($sPath)) {
            return;
        }

        foreach (scandir($sPath) ?: array() as $sItem) {
            if ($sItem === '.' || $sItem === '..') {
                continue;
            }
            $fnRemovePath($sPath . DIRECTORY_SEPARATOR . $sItem);
        }

        if (!@rmdir($sPath)) {
            throw new RuntimeException("Unable to delete directory: {$sPath}");
        }
    };

    try {
        $bAny = false;
        foreach ($aSmartyPaths as $sLabel => $sPath) {
            if ($sPath === '') {
                continue;
            }
            if (!is_dir($sPath)) {
                echo sprintf('%s: %s (not found, skipped)', $sLabel, $sPath), PHP_EOL;
                continue;
            }

            $bAny = true;
            $iRemoved = 0;
            foreach (scandir($sPath) ?: array() as $sItem) {
                if ($sItem === '.' || $sItem === '..') {
                    continue;
                }
                $fnRemovePath($sPath . DIRECTORY_SEPARATOR . $sItem);
                $iRemoved++;
            }

            echo sprintf('%s: %s cleared (%d item(s))', $sLabel, $sPath, $iRemoved), PHP_EOL;
        }

        if (!$bAny) {
            echo 'Smarty cache directories not found, nothing to clear.', PHP_EOL;
        }
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Failed to clear Smarty cache: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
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
    $oRedis = new Arris\Toolkit\RedisClient($sHost, $iPort, $iDatabase, $sPassword, true);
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
