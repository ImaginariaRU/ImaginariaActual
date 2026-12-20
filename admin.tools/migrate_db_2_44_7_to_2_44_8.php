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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_44_7_to_2_44_8.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sMailsTable = (string)\Config::Get('db.table.scheduler_mails');

if ($sMailsTable === '') {
    fwrite(STDERR, 'db.table.scheduler_mails is not configured' . PHP_EOL);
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

    $fnIndexExists = static function (PDO $oPdo, string $sTable, string $sIndex): bool {
        $oStmt = $oPdo->prepare(
            'SELECT COUNT(*) FROM information_schema.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND INDEX_NAME = ?'
        );
        $oStmt->execute(array($sTable, $sIndex));
        return (int)$oStmt->fetchColumn() > 0;
    };

    if (!$fnTableExists($oPdo, $sMailsTable)) {
        fwrite(STDERR, "Table {$sMailsTable} does not exist. Run migrate_db_2_42_0_to_2_43_0.php first." . PHP_EOL);
        exit(1);
    }

    if (!$fnColumnExists($oPdo, $sMailsTable, 'mail_kind')) {
        $oPdo->exec("ALTER TABLE `{$sMailsTable}` ADD COLUMN `mail_kind` varchar(64) NOT NULL DEFAULT '' AFTER `mail_is_html`");
        echo "Added column mail_kind to {$sMailsTable}." . PHP_EOL;
    } else {
        echo "Column mail_kind already exists in {$sMailsTable}." . PHP_EOL;
    }

    if (!$fnIndexExists($oPdo, $sMailsTable, 'idx_mail_queue_kind')) {
        $oPdo->exec("ALTER TABLE `{$sMailsTable}` ADD KEY `idx_mail_queue_kind` (`mail_kind`)");
        echo "Added index idx_mail_queue_kind to {$sMailsTable}." . PHP_EOL;
    } else {
        echo "Index idx_mail_queue_kind already exists in {$sMailsTable}." . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
