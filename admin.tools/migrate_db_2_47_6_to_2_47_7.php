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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_47_6_to_2_47_7.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sPageTable = (string)\Config::Get('db.table.page');

if ($sPageTable === '') {
    fwrite(STDERR, 'db.table.page is not configured' . PHP_EOL);
    exit(1);
}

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

    $fnColumnExists = static function (PDO $oPdo, string $sTable, string $sColumn): bool {
        $oStmt = $oPdo->prepare(
            'SELECT COUNT(*) FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?'
        );
        $oStmt->execute(array($sTable, $sColumn));
        return (int)$oStmt->fetchColumn() > 0;
    };

    if (!$fnTableExists($oPdo, $sPageTable)) {
        fwrite(STDERR, "Table {$sPageTable} does not exist." . PHP_EOL);
        exit(1);
    }

    if (!$fnColumnExists($oPdo, $sPageTable, 'page_url_external')) {
        $oPdo->exec("ALTER TABLE `{$sPageTable}` ADD COLUMN `page_url_external` varchar(255) DEFAULT NULL AFTER `page_url_full`");
        echo "Added column page_url_external to {$sPageTable}." . PHP_EOL;
    } else {
        echo "Column page_url_external already exists in {$sPageTable}." . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
