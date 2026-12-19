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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_38_3_to_2_39_0.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sTable = (string)\Config::Get('db.table.plugins_settings');
if ($sTable === '') {
    fwrite(STDERR, 'db.table.plugins_settings is not configured' . PHP_EOL);
    exit(1);
}

$sCreateSql = "CREATE TABLE `{$sTable}` (
    `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `plugin` varchar(64) NOT NULL,
    `field` varchar(100) NOT NULL,
    `serialized` longtext DEFAULT NULL,
    `raw` longtext DEFAULT NULL,
    `id_editor` int(10) unsigned DEFAULT NULL,
    `dt_insert` datetime(6) NOT NULL DEFAULT CURRENT_TIMESTAMP(6),
    PRIMARY KEY (`id`),
    KEY `idx_plugins_settings_lookup` (`plugin`, `field`, `dt_insert`, `id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";

try {
    $sDsn = sprintf(
        'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
        $aDb['host'] ?? 'localhost',
        $aDb['port'] ?? 3306,
        $aDb['dbname'] ?? ''
    );
    $oPdo = new PDO($sDsn, (string)($aDb['user'] ?? ''), (string)($aDb['pass'] ?? ''), array(
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ));

    $fnTableExists = static function (PDO $oPdo, string $sTable): bool {
        $oStmt = $oPdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $oStmt->execute(array($sTable));
        return (int)$oStmt->fetchColumn() > 0;
    };

    if (!$fnTableExists($oPdo, $sTable)) {
        $oPdo->exec($sCreateSql);
        echo "Created table {$sTable}.", PHP_EOL;
        exit(0);
    }

    $fnColumns = static function (PDO $oPdo, string $sTable): array {
        $aColumns = array();
        foreach ($oPdo->query("SHOW COLUMNS FROM `{$sTable}`") as $aRow) {
            $aColumns[] = (string)$aRow['Field'];
        }
        return $aColumns;
    };

    $aColumns = $fnColumns($oPdo, $sTable);
    $aRequired = array('id', 'plugin', 'field', 'serialized', 'raw', 'id_editor', 'dt_insert');
    $aOldColumns = array('pluginname', 'autoload');
    $bStructureOk = !array_diff($aRequired, $aColumns) && !array_intersect($aOldColumns, $aColumns);

    if ($bStructureOk) {
        echo "Table {$sTable} already has the required structure, nothing to do.", PHP_EOL;
        exit(0);
    }

    $aOldRows = $oPdo->query("SELECT * FROM `{$sTable}`")->fetchAll();
    $aMigrated = array();

    foreach ($aOldRows as $aRow) {
        $sPlugin = isset($aRow['plugin']) ? trim((string)$aRow['plugin']) : '';
        $sField = isset($aRow['field']) ? trim((string)$aRow['field']) : '';
        if ($sPlugin === '' && isset($aRow['pluginname'])) {
            $sName = trim((string)$aRow['pluginname']);
            if (preg_match('/^_data_([^_]+)_(.+)$/', $sName, $aMatch)) {
                $sPlugin = $aMatch[1];
                $sField = $aMatch[2];
            } elseif ($sName !== '') {
                $sPlugin = 'legacy';
                $sField = $sName;
            }
        }
        if ($sPlugin === '' || $sField === '') {
            continue;
        }

        $mSerialized = array_key_exists('serialized', $aRow) ? $aRow['serialized'] : null;
        $sRaw = array_key_exists('raw', $aRow) ? $aRow['raw'] : null;

        if ($sRaw === null && is_string($mSerialized) && $mSerialized !== '') {
            $mValue = @unserialize($mSerialized, array('allowed_classes' => false));
            if (is_string($mValue)) {
                $sRaw = $mValue;
            } elseif ($mValue !== false) {
                $sJson = json_encode($mValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
                $sRaw = $sJson !== false ? $sJson : null;
            }
        }
        if ($mSerialized === null && $sRaw !== null) {
            $mSerialized = serialize($sRaw);
        }

        $iEditor = null;
        if (isset($aRow['id_editor']) && $aRow['id_editor'] !== null && $aRow['id_editor'] !== '') {
            $iEditor = (int)$aRow['id_editor'];
        }

        $aMigrated[] = array(
            'plugin' => $sPlugin,
            'field' => $sField,
            'serialized' => $mSerialized,
            'raw' => $sRaw,
            'id_editor' => $iEditor,
        );
    }

    $sBackup = $sTable . '_legacy_' . date('YmdHis');
    $oPdo->exec("RENAME TABLE `{$sTable}` TO `{$sBackup}`");

    try {
        $oPdo->exec($sCreateSql);
        $oStmt = $oPdo->prepare(
            "INSERT INTO `{$sTable}` (plugin, field, serialized, raw, id_editor, dt_insert)
             VALUES (?, ?, ?, ?, ?, CURRENT_TIMESTAMP(6))"
        );
        foreach ($aMigrated as $aRow) {
            $oStmt->execute(array(
                $aRow['plugin'],
                $aRow['field'],
                $aRow['serialized'],
                $aRow['raw'],
                $aRow['id_editor'],
            ));
        }
        $oPdo->exec("DROP TABLE `{$sBackup}`");
        echo sprintf(
            'Migrated table %s to new structure; imported %d row(s).',
            $sTable,
            count($aMigrated)
        ), PHP_EOL;
    } catch (Throwable $e) {
        try {
            $oPdo->exec("DROP TABLE IF EXISTS `{$sTable}`");
            $oPdo->exec("RENAME TABLE `{$sBackup}` TO `{$sTable}`");
        } catch (Throwable $restoreError) {
            fwrite(STDERR, 'Restore failed: ' . $restoreError->getMessage() . PHP_EOL);
        }
        throw $e;
    }

    if (class_exists(\Imaginaria\Cache\Cache::class)) {
        \Imaginaria\Cache\Cache::Delete('PluginSettings:newwebcode');
        \Imaginaria\Cache\Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('plugin_settings'));
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
