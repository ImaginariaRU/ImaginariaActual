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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_48_13_to_2_48_14.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sBlogTable = (string)\Config::Get('db.table.blog');
$sUserTable = (string)\Config::Get('db.table.user');

if ($sBlogTable === '' || $sUserTable === '') {
    fwrite(STDERR, 'db.table.blog or db.table.user is not configured' . PHP_EOL);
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

    foreach (array($sBlogTable, $sUserTable) as $sTable) {
        if (!$fnTableExists($oPdo, $sTable)) {
            fwrite(STDERR, "Table {$sTable} does not exist." . PHP_EOL);
            exit(1);
        }
    }

    $sSql = "UPDATE `{$sBlogTable}` b
        INNER JOIN `{$sUserTable}` u ON u.user_id = b.user_owner_id
        SET b.blog_title = CONCAT('Личный блог: ', u.user_login)
        WHERE b.blog_type = 'personal'
          AND BINARY b.blog_title <> BINARY CONCAT('Личный блог: ', u.user_login)";

    $oPdo->beginTransaction();
    try {
        $iUpdated = $oPdo->exec($sSql);
        $oPdo->commit();
    } catch (Throwable $e) {
        if ($oPdo->inTransaction()) {
            $oPdo->rollBack();
        }
        throw $e;
    }

    echo "Renamed personal blogs: {$iUpdated}." . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
