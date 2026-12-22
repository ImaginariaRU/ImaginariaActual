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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_47_4_to_2_47_5.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');

$sAdminsetTable = (string)\Config::Get('db.table.adminset');
if ($sAdminsetTable === '') {
    $sAdminsetTable = (string)\Config::Get('db.table.prefix') . 'adminset';
}
$sTopicTagTable = (string)\Config::Get('db.table.topic_tag');

try {
    $oPdo = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $aDb['host'] ?? 'localhost',
            $aDb['port'] ?? 3306,
            $aDb['dbname'] ?? ''
        ),
        (string)($aDb['user'] ?? ''),
        (string)($aDb['pass'] ?? ''),
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::MYSQL_ATTR_USE_BUFFERED_QUERY => true,
        )
    );

    $fnTableExists = static function (PDO $oPdo, string $sTable): bool {
        $oStmt = $oPdo->prepare(
            'SELECT COUNT(*) FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?'
        );
        $oStmt->execute(array($sTable));
        return (int)$oStmt->fetchColumn() > 0;
    };

    $fnFulltextIndexExists = static function (PDO $oPdo, string $sTable, string $sIndex): bool {
        $oStmt = $oPdo->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ? AND INDEX_TYPE = ?'
        );
        $oStmt->execute(array($sTable, $sIndex, 'FULLTEXT'));
        return (int)$oStmt->fetchColumn() > 0;
    };

    $aIndexes = array(
        array($sAdminsetTable, 'adminset_key'),
        array($sAdminsetTable, 'adminset_val'),
        array($sTopicTagTable, 'topic_tag_text'),
    );

    foreach ($aIndexes as $aIndex) {
        list($sTable, $sIndex) = $aIndex;
        if ($sTable === '' || !$fnTableExists($oPdo, $sTable)) {
            echo "Table {$sTable} does not exist, skipped index {$sIndex}." . PHP_EOL;
            continue;
        }
        if (!$fnFulltextIndexExists($oPdo, $sTable, $sIndex)) {
            echo "FULLTEXT index {$sIndex} already absent in {$sTable}." . PHP_EOL;
            continue;
        }
        $oPdo->exec("ALTER TABLE `{$sTable}` DROP INDEX `{$sIndex}`");
        echo "Dropped FULLTEXT index {$sIndex} from {$sTable}." . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
