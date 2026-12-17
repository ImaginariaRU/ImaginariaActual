#!/usr/bin/env php
<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('APP_HOST') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = '/admin.tools/admin.export_config.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);

require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

use Symfony\Component\Yaml\Yaml;

$aDb = (array)Config::Get('db.params');
$sHost = (string)($aDb['host'] ?? 'localhost');
$iPort = (int)($aDb['port'] ?? 3306);
$sDbName = (string)($aDb['dbname'] ?? '');
$sUser = (string)($aDb['user'] ?? '');
$sPass = (string)($aDb['pass'] ?? '');
$sPrefix = (string)Config::Get('db.table.prefix');

if ($sDbName === '') {
    fwrite(STDERR, 'db.params.dbname is empty' . PHP_EOL);
    exit(1);
}

try {
    $oPdo = new PDO(
        sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $sHost, $iPort, $sDbName),
        $sUser,
        $sPass,
        array(PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC)
    );

    $sTableAdminset = $sPrefix . 'adminset';
    $sTablePluginsSettings = $sPrefix . 'plugins_settings';

    $aExport = array();
    $aRows = $oPdo->query(
        "SELECT `adminset_key`, `adminset_val` FROM `{$sTableAdminset}` WHERE `adminset_key` LIKE 'config.all.%' ORDER BY `adminset_key`"
    )->fetchAll();

    foreach ($aRows as $aRow) {
        $sPath = substr((string)$aRow['adminset_key'], strlen('config.all.'));
        if ($sPath === '') {
            continue;
        }

        $raw = (string)$aRow['adminset_val'];
        $value = @unserialize($raw, array('allowed_classes' => false));
        if ($value === false && $raw !== serialize(false)) {
            $value = $raw;
        }

        $aKeys = explode('.', $sPath);
        $aRef =& $aExport;
        foreach ($aKeys as $sKey) {
            if (!isset($aRef[$sKey]) || !is_array($aRef[$sKey])) {
                $aRef[$sKey] = array();
            }
            $aRef =& $aRef[$sKey];
        }
        $aRef = $value;
        unset($aRef);
    }

    $sYaml = "# Экспорт настроек из таблицы {$sTableAdminset} (config.all.*)\n"
        . "# Таблица помечена deprecated; источник истины — файлы config/config.local.yaml и config_exported.yaml\n"
        . Yaml::dump($aExport, 10, 2, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK);

    $sTarget = $sRoot . '/config/config_exported.yaml';
    if (file_put_contents($sTarget, $sYaml, LOCK_EX) === false) {
        throw new RuntimeException("Unable to write {$sTarget}");
    }

    echo sprintf('Exported %d setting(s) from %s to config/config_exported.yaml', count($aRows), $sTableAdminset), PHP_EOL;

    foreach (array(
        $sTableAdminset => 'DEPRECATED: settings moved to config/config_exported.yaml',
        $sTablePluginsSettings => 'DEPRECATED: configengine removed; use plugin_settings schema',
    ) as $sTable => $sComment) {
        $sExists = $oPdo->query("SHOW TABLES LIKE " . $oPdo->quote($sTable))->fetchColumn();
        if ($sExists) {
            $sCommentSql = str_replace("'", "''", $sComment);
            $oPdo->exec("ALTER TABLE `{$sTable}` COMMENT = '{$sCommentSql}'");
            echo "Marked deprecated: {$sTable}", PHP_EOL;
        }
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Export failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}

exit(0);
