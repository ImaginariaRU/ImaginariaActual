<?php
/*-------------------------------------------------------
*
*   LiveStreet Engine Social Networking
*   Copyright © 2008 Mzhelskiy Maxim
*
*--------------------------------------------------------
*
*   Official site: www.livestreet.ru
*   Contact e-mail: rus.engine@gmail.com
*
*   GNU General Public License, version 2:
*   http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*
---------------------------------------------------------
*/

use Arris\Toolkit\RedisClient;
use Imaginaria\Config;

/**
 * Operations with Config object
 */
$sRootDir = dirname(__DIR__);
require_once $sRootDir . '/vendor/autoload.php';
require_once $sRootDir . '/app/Config.php';

$bForceConfigReload = !empty($GLOBALS['LS_CONFIG_FORCE_RELOAD']);
$sConfigCacheKey = 'Config:snapshot';

/**
 * Локальный конфиг: PHP имеет приоритет, YAML — fallback если PHP нет.
 * Читаем его первым, чтобы получить Redis-креды для кэша конфига.
 */
$sLocalPhp = __DIR__ . '/config.local.php';
$sLocalYaml = __DIR__ . '/config.local.yaml';
$aLocalConfig = array();

if (is_file($sLocalPhp)) {
    $aLocalConfig = Config::parseFile($sLocalPhp);
} elseif (is_file($sLocalYaml)) {
    $aLocalConfig = Config::parseFile($sLocalYaml);
}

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

if ($oRedis !== null) {
    try {
        if ($bForceConfigReload) {
            $oRedis->getClient()->del($sConfigCacheKey);
        } else {
            $sRawSnapshot = $oRedis->getClient()->get($sConfigCacheKey);
            if (is_string($sRawSnapshot) && $sRawSnapshot !== '') {
                $aEnvelope = @unserialize($sRawSnapshot, array('allowed_classes' => false));
                if (
                    is_array($aEnvelope)
                    && ($aEnvelope['format'] ?? null) === 1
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

    Config::Set('module.search', [
        'entity_prefix' => '',
        'sphinx' => [
            'host' => '127.0.0.1',
            'port' => 9312
            // 'host' => 'unix:///tmp/sphinx.socket'
        ],
        'mode' => 'new'
    ]);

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
            require_once $sRootDir . '/engine/classes/LsObject.class.php';
        }
        if (!class_exists('Plugin', false)) {
            require_once $sRootDir . '/engine/classes/Plugin.class.php';
        }

        foreach ($aPluginList as $sPluginName) {
            $aPluginFiles = glob($sRootDir . '/plugins/' . $sPluginName . '/Plugin*.class.php');
            if (empty($aPluginFiles)) {
                continue;
            }
            require_once $aPluginFiles[0];
            $sPluginClass = basename($aPluginFiles[0], '.class.php');
            if (!class_exists($sPluginClass, false) || !method_exists($sPluginClass, 'GetConfig')) {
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
        try {
            $sEnvelope = serialize(array(
                'format' => 1,
                'config' => Config::Get(''),
            ));
            $oRedis->getClient()->set($sConfigCacheKey, $sEnvelope);
            Config::setCacheStatus($bForceConfigReload ? 'rebuilt' : 'populated');
        } catch (Throwable $e) {
            Config::setCacheStatus('fallback');
        }
    } else {
        Config::setCacheStatus($bRedisEnabled ? 'fallback' : 'disabled');
    }
}

/**
 * Применяем побочные эффекты Configure() всех активных плагинов.
 * Это должно произойти до Router::getInstance()/ParseUrl(): niceurl и другие
 * плагины добавляют router.uri/router.page во время Configure(), а Router
 * читает конфиг ещё до Engine::Init().
 */
$aPluginList = func_list_plugins();
if (!empty($aPluginList)) {
    if (!class_exists('LsObject', false)) {
        require_once $sRootDir . '/engine/classes/LsObject.class.php';
    }
    if (!class_exists('Plugin', false)) {
        require_once $sRootDir . '/engine/classes/Plugin.class.php';
    }

    foreach ($aPluginList as $sPluginName) {
        $aPluginFiles = glob($sRootDir . '/plugins/' . $sPluginName . '/Plugin*.class.php');
        if (empty($aPluginFiles)) {
            continue;
        }
        require_once $aPluginFiles[0];
        $sPluginClass = basename($aPluginFiles[0], '.class.php');
        if (class_exists($sPluginClass, false) && method_exists($sPluginClass, 'Configure')) {
            $sPluginClass::Configure();
        }
    }
}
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
$sPluginsListFile = $sPluginsDir . '/' . Config::Get('sys.plugins.activation_file');
if ($aPluginsList = @file($sPluginsListFile)) {
    $aPluginsList = array_map('trim', $aPluginsList);
    foreach ($aPluginsList as $sPlugin) {
        $aIncludeFiles = glob($sPluginsDir . '/' . $sPlugin . '/include/*.php');
        if ($aIncludeFiles and count($aIncludeFiles)) {
            foreach ($aIncludeFiles as $sPath) {
                require_once($sPath);
            }
        }
    }
}
