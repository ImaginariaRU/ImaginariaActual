<?php

use Arris\Toolkit\RedisClient;
use Imaginaria\Config;
use Imaginaria\Core\PluginRegistry;

/**
 * Operations with Config object
 */
$sRootDir = dirname(__DIR__);
require_once $sRootDir . '/vendor/autoload.php';
require_once $sRootDir . '/app/Config.php';

$bIsCli = PHP_SAPI === 'cli';
$bForceConfigReload = !empty($GLOBALS['LS_CONFIG_FORCE_RELOAD']);
$bAllowCliRedis = !empty($GLOBALS['LS_CONFIG_ALLOW_CLI_REDIS']);
$bInvalidateSnapshot = !empty($GLOBALS['LS_CONFIG_INVALIDATE_SNAPSHOT']);
$sConfigCacheKey = 'Config:snapshot';

/**
 * Локальный конфиг: PHP имеет приоритет, YAML — fallback если PHP нет.
 * Читаем его первым, чтобы получить Redis-креды для кэша конфига.
 */
$sLocalPhp = __DIR__ . '/config.local.php';
$sLocalYaml = __DIR__ . '/config.local.yaml';
$sLocalConfigFile = null;
$aLocalConfig = array();

if (is_file($sLocalPhp)) {
    $sLocalConfigFile = $sLocalPhp;
    $aLocalConfig = Config::parseFile($sLocalPhp);
} elseif (is_file($sLocalYaml)) {
    $sLocalConfigFile = $sLocalYaml;
    $aLocalConfig = Config::parseFile($sLocalYaml);
}

/**
 * Отпечаток исходных файлов конфигурации. Снапшот в Redis считается
 * актуальным только при совпадении отпечатка; иначе он пересобирается
 * из config.php + локального конфига.
 */
$aConfigSourceParts = array();
$aConfigSources = array(
    'config' => __DIR__ . '/config.php',
    'local'  => $sLocalConfigFile,
);
foreach ($aConfigSources as $sConfigSourceLabel => $sConfigSourceFile) {
    if ($sConfigSourceFile !== null && is_file($sConfigSourceFile)) {
        $sConfigSourceHash = @hash_file('sha256', $sConfigSourceFile);
        if ($sConfigSourceHash === false) {
            $sConfigSourceHash = 'unreadable:' . @filemtime($sConfigSourceFile) . ':' . @filesize($sConfigSourceFile);
        }
        $aConfigSourceParts[] = $sConfigSourceLabel . '=' . basename($sConfigSourceFile) . ':' . $sConfigSourceHash;
    } else {
        $aConfigSourceParts[] = $sConfigSourceLabel . '=missing';
    }
}
$sConfigSourcesHash = hash('sha256', implode("\n", $aConfigSourceParts));

/**
 * Redis-кэш конфига (та же Redis DB, что кэш сайта).
 * Это только кэш: источник истины — файлы и Plugin<Name>::GetConfig().
 */
$aRedisDefaults = array(
    'enabled' => false,
    'host' => '127.0.0.1',
    'port' => 6379,
    'database' => 8,
    'password' => null,
    'key_prefix' => '',
);
$aRedisBoot = isset($aLocalConfig['redis']) && is_array($aLocalConfig['redis'])
    ? Config::func_array_merge_assoc($aRedisDefaults, $aLocalConfig['redis'])
    : $aRedisDefaults;

$bRedisEnabled = (bool)($aRedisBoot['enabled'] ?? false);
if ($bIsCli && !$bAllowCliRedis) {
    // В CLI Redis не используем по умолчанию: конфиг всегда читается из файлов,
    // чтобы консольные скрипты не могли перезаписать веб-снапшот (например, с HTTP_HOST=localhost).
    $bRedisEnabled = false;
}
$oRedis = null;

if ($bRedisEnabled) {
    try {
        $oRedis = new RedisClient(
            (string)($aRedisBoot['host'] ?? '127.0.0.1'),
            (int)($aRedisBoot['port'] ?? 6379),
            (int)($aRedisBoot['database'] ?? 8),
            isset($aRedisBoot['password']) && $aRedisBoot['password'] !== null && $aRedisBoot['password'] !== ''
                ? (string)$aRedisBoot['password']
                : null,
            true
        );
        $oRedis->connect();

        // phpredis::select() при несуществующем номере БД молча остаётся на текущей БД
        $iConfiguredDb = (int)($aRedisBoot['database'] ?? 8);
        if ((int)$oRedis->getClient()->getDbNum() !== $iConfiguredDb) {
            $oRedis = null;
        }
    } catch (Throwable $e) {
        $oRedis = null;
    }
}

if ($oRedis !== null) {
    $sConfigCacheKey = (string)($aRedisBoot['key_prefix'] ?? '') . $sConfigCacheKey;
}

$bCacheLoaded = false;

$bSnapshotInvalidated = false;

if ($oRedis !== null) {
    try {
        if ($bForceConfigReload || $bInvalidateSnapshot) {
            $oRedis->getClient()->del($sConfigCacheKey);
            $bSnapshotInvalidated = true;
        } else {
            $sRawSnapshot = $oRedis->getClient()->get($sConfigCacheKey);
            if (is_string($sRawSnapshot) && $sRawSnapshot !== '') {
                $aEnvelope = @unserialize($sRawSnapshot, array('allowed_classes' => false));
                if (
                    is_array($aEnvelope)
                    && ($aEnvelope['format'] ?? null) === 1
                    && ($aEnvelope['source_hash'] ?? null) === $sConfigSourcesHash
                    && isset($aEnvelope['config'])
                    && is_array($aEnvelope['config'])
                ) {
                    Config::Load($aEnvelope['config'], true);
                    Config::setPluginDefaultsApplied(true);
                    Config::setCacheStatus('hit');
                    $bCacheLoaded = true;
                }
            }
        }
    } catch (Throwable $e) {
        $oRedis = null;
    }
}

if (!$bCacheLoaded) {
    Config::LoadFromFile(__DIR__ . '/config.php');

    if (!empty($aLocalConfig)) {
        Config::Load($aLocalConfig, false);
    }

    /**
     * Применяем дефолты активных плагинов из Plugin<Name>::GetConfig().
     * Побочные эффекты Configure() выполняются ниже, до создания Router.
     */
    $aPluginList = func_list_plugins();
    if (!empty($aPluginList)) {
        if (!class_exists('LsObject', false)) {
            class_exists('LsObject');
        }
        if (!class_exists('Plugin', false)) {
            class_exists('Plugin');
        }

        foreach ($aPluginList as $sPluginName) {
            $sPluginClass = PluginRegistry::loadPluginClass($sPluginName);
            if (!$sPluginClass || !method_exists($sPluginClass, 'GetConfig')) {
                continue;
            }

            $aDefaults = $sPluginClass::GetConfig();
            if (!is_array($aDefaults)) {
                continue;
            }

            $sConfigKey = 'plugin.' . $sPluginName;
            $aOverrides = (array)Config::Get($sConfigKey);
            if (!empty($aOverrides)) {
                $aDefaults = Config::func_array_merge_assoc($aDefaults, $aOverrides);
            }
            if (!empty($aDefaults) || !empty($aOverrides)) {
                Config::Set($sConfigKey, $aDefaults);
            }
        }
    }
    Config::setPluginDefaultsApplied(true);

    if ($oRedis !== null) {
        if ($bInvalidateSnapshot) {
            // CLI-режим перезагрузки конфига только инвалидирует снапшот:
            // новый снапшот соберёт веб-запрос с корректным HTTP_HOST.
            Config::setCacheStatus($bSnapshotInvalidated ? 'invalidated' : 'fallback');
        } else {
            try {
                $sEnvelope = serialize(array(
                    'format' => 1,
                    'source_hash' => $sConfigSourcesHash,
                    'config' => Config::Get(''),
                ));
                $oRedis->getClient()->set($sConfigCacheKey, $sEnvelope);
                Config::setCacheStatus($bForceConfigReload ? 'rebuilt' : 'populated');
            } catch (Throwable $e) {
                Config::setCacheStatus('fallback');
            }
        }
    } else {
        Config::setCacheStatus($bRedisEnabled ? 'fallback' : 'disabled');
    }
}

/**
 * Установка часового пояса и локали.
 * Выполняется после загрузки конфига (в том числе из Redis-снапшота).
 */
date_default_timezone_set((string)(Config::Get('sys.timezone') ?: 'Europe/Moscow'));
setlocale(LC_ALL, 'ru_RU.UTF-8');

/**
 * Инициализируем файловый логгер приложения (Arris\AppLogger).
 */
\Imaginaria\Core\AppLoggerInit::Init();

/**
 * Применяем побочные эффекты Configure() всех активных плагинов.
 * Это должно произойти до Router::getInstance()/ParseUrl(): плагины
 * добавляют router.uri/router.page во время Configure(), а Router
 * читает конфиг ещё до Engine::Init().
 */
$aPluginList = func_list_plugins();
if (!empty($aPluginList)) {
    if (!class_exists('LsObject', false)) {
        class_exists('LsObject');
    }
    if (!class_exists('Plugin', false)) {
        class_exists('Plugin');
    }

    foreach ($aPluginList as $sPluginName) {
        $sPluginClass = PluginRegistry::loadPluginClass($sPluginName);
        if ($sPluginClass && method_exists($sPluginClass, 'Configure')) {
            $sPluginClass::Configure();
        }
    }
}
\Imaginaria\Module\Topic\Slug::ConfigureRouter();
Config::setPluginsConfigured(true);

/**
 * Проверяем и создаём каталоги кэша при использовании tmpfs-кэша.
 * Config::Get() уже раскрывает плейсхолдеры ___path.root.server___ и т.п.
 */
$aSysCache = (array)Config::Get('sys.cache');
if (array_key_exists('tmpfs_cache', $aSysCache) && $aSysCache['tmpfs_cache']) {
    foreach ([
        Config::Get('sys.cache.dir'),
        Config::Get('path.smarty.compiled'),
        Config::Get('path.smarty.cache'),
    ] as $sCachePath) {
        if (is_string($sCachePath) && $sCachePath !== '' && !is_dir($sCachePath)) {
            mkdir($sCachePath, 0777, true);
        }
    }
}

/**
 * Подключаем include-файлы активных плагинов.
 * Дефолтные настройки плагинов живут в Plugin<Name>::GetConfig()/Configure()
 * и применяются в config/loader.php до инициализации Router.
 */
$sPluginsDir = Config::Get('path.root.server') . '/plugins';
foreach (PluginRegistry::activeSlugs() as $sPlugin) {
    $aIncludeFiles = glob($sPluginsDir . '/' . $sPlugin . '/include/*.php');
    if ($aIncludeFiles and count($aIncludeFiles)) {
        foreach ($aIncludeFiles as $sPath) {
            require_once($sPath);
        }
    }
}
