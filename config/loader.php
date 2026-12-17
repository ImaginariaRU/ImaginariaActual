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

/**
 * Operations with Config object
 */
$sRootDir = dirname(__DIR__);
require_once $sRootDir . '/vendor/autoload.php';
require_once $sRootDir . '/app/Config.php';

Config::LoadFromFile(__DIR__ . '/config.php');

Config::Set("module.search", [
    'entity_prefix' =>  '',
    'sphinx'    =>  [
        'host'  =>  '127.0.0.1',
        'port'  =>  9312
	// 'host' => 'unix:///tmp/sphinx.socket'
    ],
    'mode'  =>  'new'
]);

/**
 * Подгружаем локальный конфиг: YAML имеет приоритет, PHP — fallback если YAML нет
 */
if (file_exists(__DIR__ . '/config.local.yaml')) {
    Config::LoadFromFile(__DIR__ . '/config.local.yaml', false);
} elseif (file_exists(__DIR__ . '/config.local.php')) {
    Config::LoadFromFile(__DIR__ . '/config.local.php', false);
}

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
 * Загружает конфиги плагинов вида /plugins/[plugin_name]/config/*.php
 * и include-файлы /plugins/[plugin_name]/include/*.php
 */
$sPluginsDir = Config::Get('path.root.server') . '/plugins';
$sPluginsListFile = $sPluginsDir . '/' . Config::Get('sys.plugins.activation_file');
if ($aPluginsList = @file($sPluginsListFile)) {
    $aPluginsList = array_map('trim', $aPluginsList);
    foreach ($aPluginsList as $sPlugin) {
        $aConfigFiles = \glob($sPluginsDir . '/' . $sPlugin . '/config/*.php');
        if ($aConfigFiles and \count($aConfigFiles) > 0) {
            foreach ($aConfigFiles as $sPath) {
                $aConfig = fGetConfig($sPath);
                if (!empty($aConfig) && is_array($aConfig)) {
                    // Если конфиг этого плагина пуст, то загружаем массив целиком
                    $sKey = "plugin.$sPlugin";
                    if (!Config::isExist($sKey)) {
                        Config::Set($sKey, $aConfig);
                    } else {
                        // Если уже существую привязанные к плагину ключи,
                        // то сливаем старые и новое значения ассоциативно
                        Config::Set(
                            $sKey,
                            Config::func_array_merge_assoc(Config::Get($sKey), $aConfig)
                        );
                    }
                }
            }
        }
        /**
         * Подключаем include-файлы
         */
        $aIncludeFiles = glob($sPluginsDir . '/' . $sPlugin . '/include/*.php');
        if ($aIncludeFiles and count($aIncludeFiles)) {
            foreach ($aIncludeFiles as $sPath) {
                require_once($sPath);
            }
        }
    }
}

