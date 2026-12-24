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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_51_2_to_2_51_3.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sTopicTable = (string)\Config::Get('db.table.topic');
$sTopicContentTable = (string)\Config::Get('db.table.topic_content');

if ($sTopicTable === '' || $sTopicContentTable === '') {
    fwrite(STDERR, 'db.table.topic or db.table.topic_content is not configured' . PHP_EOL);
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

    foreach (array($sTopicTable, $sTopicContentTable) as $sTable) {
        if (!$fnTableExists($oPdo, $sTable)) {
            fwrite(STDERR, "Table {$sTable} does not exist." . PHP_EOL);
            exit(1);
        }
    }

    foreach (array('topic_is_redirect', 'topic_redirect_link', 'topic_redirect_count') as $sColumn) {
        if (!$fnColumnExists($oPdo, $sTopicContentTable, $sColumn)) {
            fwrite(STDERR, "Column {$sColumn} is missing in {$sTopicContentTable}. Run migrate_db_2_51_1_to_2_51_2.php first." . PHP_EOL);
            exit(1);
        }
    }

    $oCount = $oPdo->query(
        "SELECT COUNT(*) FROM `{$sTopicTable}` t
         INNER JOIN `{$sTopicContentTable}` tc ON tc.topic_id = t.topic_id
         WHERE t.topic_type = 'link'"
    );
    $iTotal = (int)$oCount->fetchColumn();

    $oSelect = $oPdo->prepare(
        "SELECT t.topic_id, tc.topic_extra
         FROM `{$sTopicTable}` t
         INNER JOIN `{$sTopicContentTable}` tc ON tc.topic_id = t.topic_id
         WHERE t.topic_type = 'link' AND t.topic_id > ?
         ORDER BY t.topic_id ASC
         LIMIT 100"
    );

    $oUpdate = $oPdo->prepare(
        "UPDATE `{$sTopicContentTable}` SET topic_extra = ? WHERE topic_id = ?"
    );

    $iLastId = 0;
    $iProcessed = 0;
    $iUpdated = 0;
    $iSkipped = 0;

    while (true) {
        $oSelect->execute(array($iLastId));
        $aRows = $oSelect->fetchAll();
        if (!$aRows) {
            break;
        }

        $oPdo->beginTransaction();
        try {
            foreach ($aRows as $aRow) {
                $iTopicId = (int)$aRow['topic_id'];
                $iLastId = $iTopicId;
                $iProcessed++;

                $mExtra = @unserialize((string)$aRow['topic_extra'], array('allowed_classes' => false));
                if (
                    !is_array($mExtra)
                    || (!array_key_exists('url', $mExtra) && !array_key_exists('count_jump', $mExtra))
                ) {
                    $iSkipped++;
                    continue;
                }

                unset($mExtra['url'], $mExtra['count_jump']);
                $oUpdate->execute(array(serialize($mExtra), $iTopicId));
                $iUpdated++;
            }
            $oPdo->commit();
        } catch (Throwable $e) {
            if ($oPdo->inTransaction()) {
                $oPdo->rollBack();
            }
            throw $e;
        }

        $iPercent = $iTotal > 0 ? (int)floor($iProcessed * 100 / $iTotal) : 100;
        echo "Processed {$iProcessed}/{$iTotal} link topics ({$iPercent}%)" . PHP_EOL;
    }

    echo "Done: processed={$iProcessed}, updated={$iUpdated}, skipped={$iSkipped}." . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
