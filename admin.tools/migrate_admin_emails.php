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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_admin_emails.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sTable = (string)\Config::Get('db.table.admin_emails');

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

    $oPdo->exec("CREATE TABLE IF NOT EXISTS `{$sTable}` (
        `domain` varchar(253) NOT NULL,
        `is_allowed` tinyint(1) NOT NULL DEFAULT '0',
        `comment` varchar(255) DEFAULT NULL,
        `date_add` datetime NOT NULL,
        PRIMARY KEY (`domain`),
        KEY `is_allowed` (`is_allowed`)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

    $iCount = (int)$oPdo->query("SELECT COUNT(*) FROM `{$sTable}`")->fetchColumn();
    echo "Table {$sTable}: ready, rows: {$iCount}", PHP_EOL;

    if ($iCount === 0) {
        $fnReadList = static function (string $sFile): array {
            if (!is_readable($sFile)) {
                return array();
            }
            $aRows = file($sFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
            if (!is_array($aRows)) {
                return array();
            }
            $aResult = array();
            foreach ($aRows as $sLine) {
                $sLine = trim($sLine);
                if ($sLine === '' || $sLine[0] === '#') {
                    continue;
                }
                $sDomain = strtolower(ltrim($sLine, '@'));
                if ($sDomain !== '') {
                    $aResult[$sDomain] = true;
                }
            }
            return array_keys($aResult);
        };

        $aImports = array(
            1 => $sRoot . '/config/plugins/blacklist/whitelist.txt',
            0 => $sRoot . '/config/plugins/blacklist/blacklist.txt',
        );
        $oStmt = $oPdo->prepare("INSERT INTO `{$sTable}` (domain, is_allowed, comment, date_add)
            VALUES (?, ?, ?, NOW())
            ON DUPLICATE KEY UPDATE is_allowed = VALUES(is_allowed)");
        $sNow = date('Y-m-d H:i:s');
        $iImported = 0;
        foreach ($aImports as $iAllowed => $sFile) {
            foreach ($fnReadList($sFile) as $sDomain) {
                $oStmt->execute(array($sDomain, $iAllowed, 'legacy import'));
                $iImported++;
            }
        }
        echo "Imported legacy domain lists: {$iImported} row(s)", PHP_EOL;
    }

    if (class_exists(\Imaginaria\Cache\Cache::class)) {
        \Imaginaria\Cache\Cache::Delete('Admin:emails_allowed');
        \Imaginaria\Cache\Cache::Delete('Admin:emails_denied');
        \Imaginaria\Cache\Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('admin_emails'));
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
