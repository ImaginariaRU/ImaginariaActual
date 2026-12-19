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
    // Явное исключение для CLI: этому режиму разрешён Redis только для
    // удаления устаревшего Config:snapshot (сам снапшот создаст веб-запрос).
    $GLOBALS['LS_CONFIG_ALLOW_CLI_REDIS'] = true;
    $GLOBALS['LS_CONFIG_INVALIDATE_SNAPSHOT'] = true;
}

require_once $sRoot . '/config/loader.php';

if ($sAction === '--reload:config') {
    $sStatus = Config::getCacheStatus();
    if ($sStatus === 'invalidated') {
        echo 'Config snapshot invalidated in Redis (key Config:snapshot); it will be rebuilt on the next web request.', PHP_EOL;
        exit(0);
    }
    fwrite(STDERR, sprintf(
        'Config snapshot was not invalidated in Redis (status: %s).',
        $sStatus
    ) . PHP_EOL);
    exit(1);
}

if ($sAction === '--smarty:clear') {
    try {
        $iCompiled = \Imaginaria\Cache\CacheCleaner::ClearSmartyCompiled();
        $iAssets = \Imaginaria\Cache\CacheCleaner::ClearAssetsCache();
        echo sprintf('Smarty compiled cleared: %d item(s)', $iCompiled), PHP_EOL;
        echo sprintf('Smarty/assets cache cleared: %d item(s)', $iAssets), PHP_EOL;
        exit(0);
    } catch (Throwable $e) {
        fwrite(STDERR, 'Failed to clear Smarty cache: ' . $e->getMessage() . PHP_EOL);
        exit(1);
    }
}

try {
    $aResult = \Imaginaria\Cache\CacheCleaner::ClearRedisCache();
    if (!$aResult['redis_enabled']) {
        echo 'Redis is disabled in config (redis.enabled = false); application cache cleared.', PHP_EOL;
    } else {
        echo sprintf(
            'Redis database #%d cleared: %d key(s) removed.',
            $aResult['database'],
            $aResult['keys']
        ), PHP_EOL;
    }
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, $e->getMessage() . PHP_EOL);
    exit(1);
}
