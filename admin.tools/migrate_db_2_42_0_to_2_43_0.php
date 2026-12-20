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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_42_0_to_2_43_0.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sMailsTable = (string)\Config::Get('db.table.scheduler_mails');
$sNotifyTable = (string)\Config::Get('db.table.notify_task');

if ($sMailsTable === '') {
    fwrite(STDERR, 'db.table.scheduler_mails is not configured' . PHP_EOL);
    exit(1);
}

$sCreateSql = "CREATE TABLE IF NOT EXISTS `{$sMailsTable}` (
    `mail_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `mail_to` varchar(255) NOT NULL,
    `mail_to_name` varchar(255) DEFAULT NULL,
    `mail_subject` varchar(255) NOT NULL,
    `mail_body` mediumtext NOT NULL,
    `mail_is_html` tinyint(1) NOT NULL DEFAULT '1',
    `run_at` datetime NOT NULL,
    `status` varchar(16) NOT NULL DEFAULT 'pending',
    `attempts` tinyint(3) unsigned NOT NULL DEFAULT '0',
    `locked_at` datetime DEFAULT NULL,
    `last_error` text DEFAULT NULL,
    `date_created` datetime NOT NULL,
    `date_updated` datetime NOT NULL,
    `date_sent` datetime DEFAULT NULL,
    PRIMARY KEY (`mail_id`),
    KEY `idx_mail_queue_due` (`status`, `run_at`, `mail_id`),
    KEY `idx_mail_queue_created` (`status`, `date_created`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3";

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

    $bMailsTableExisted = $fnTableExists($oPdo, $sMailsTable);
    $oPdo->exec($sCreateSql);
    echo ($bMailsTableExisted ? "Table {$sMailsTable} already exists." : "Created table {$sMailsTable}.") . PHP_EOL;

    if ($sNotifyTable !== '' && $fnTableExists($oPdo, $sNotifyTable)) {
        $oPdo->exec("ALTER TABLE `{$sNotifyTable}` COMMENT = 'DEPRECATED since 2.43.0'");
        echo "Marked table {$sNotifyTable} as DEPRECATED since 2.43.0." . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
