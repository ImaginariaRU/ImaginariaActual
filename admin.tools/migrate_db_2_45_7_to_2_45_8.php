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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_45_7_to_2_45_8.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sCommentTable = (string)\Config::Get('db.table.comment');
$sHistoryTable = (string)\Config::Get('db.table.comment_edit_history');
if ($sHistoryTable === '') {
    $sHistoryTable = str_replace('comment', 'editcomment_data', $sCommentTable);
}

if ($sCommentTable === '') {
    fwrite(STDERR, 'db.table.comment is not configured' . PHP_EOL);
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

    if (!$fnTableExists($oPdo, $sCommentTable)) {
        fwrite(STDERR, "Table {$sCommentTable} does not exist." . PHP_EOL);
        exit(1);
    }

    if (!$fnColumnExists($oPdo, $sCommentTable, 'comment_edit_count')) {
        $oPdo->exec("ALTER TABLE `{$sCommentTable}` ADD COLUMN `comment_edit_count` int(11) NOT NULL DEFAULT '0'");
        echo "Added column comment_edit_count to {$sCommentTable}." . PHP_EOL;
    } else {
        echo "Column comment_edit_count already exists in {$sCommentTable}." . PHP_EOL;
    }

    if (!$fnColumnExists($oPdo, $sCommentTable, 'comment_edit_date')) {
        $oPdo->exec("ALTER TABLE `{$sCommentTable}` ADD COLUMN `comment_edit_date` datetime DEFAULT NULL");
        echo "Added column comment_edit_date to {$sCommentTable}." . PHP_EOL;
    } else {
        echo "Column comment_edit_date already exists in {$sCommentTable}." . PHP_EOL;
    }

    if (!$fnTableExists($oPdo, $sHistoryTable)) {
        $oPdo->exec("CREATE TABLE `{$sHistoryTable}` (
            `id` int(11) unsigned NOT NULL AUTO_INCREMENT,
            `comment_id` int(11) unsigned DEFAULT NULL,
            `user_id` int(11) unsigned DEFAULT NULL,
            `date_add` datetime NOT NULL,
            `comment_text_source` text DEFAULT NULL,
            PRIMARY KEY (`id`),
            KEY `user_id` (`user_id`),
            KEY `comment_id` (`comment_id`),
            KEY `fsearch` (`comment_id`, `date_add`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3");
        echo "Created table {$sHistoryTable}." . PHP_EOL;
    } else {
        echo "Table {$sHistoryTable} already exists." . PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
