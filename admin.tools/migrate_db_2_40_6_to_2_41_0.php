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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/migrate_db_2_40_6_to_2_41_0.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

$aDb = (array)\Config::Get('db.params');
$sTaskTable = (string)\Config::Get('db.table.scheduler_task');
$sTopicTable = (string)\Config::Get('db.table.topic');

if ($sTaskTable === '' || $sTopicTable === '') {
    fwrite(STDERR, 'db.table.scheduler_task / db.table.topic are not configured' . PHP_EOL);
    exit(1);
}

$sCreateSql = "CREATE TABLE IF NOT EXISTS `{$sTaskTable}` (
    `task_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
    `task_action` varchar(64) NOT NULL,
    `entity_type` varchar(32) NOT NULL,
    `entity_id` int(10) unsigned NOT NULL,
    `user_id` int(10) unsigned DEFAULT NULL,
    `run_at` datetime NOT NULL,
    `status` varchar(16) NOT NULL DEFAULT 'pending',
    `attempts` tinyint(3) unsigned NOT NULL DEFAULT '0',
    `locked_at` datetime DEFAULT NULL,
    `last_error` text DEFAULT NULL,
    `payload` text DEFAULT NULL,
    `date_created` datetime NOT NULL,
    `date_updated` datetime NOT NULL,
    PRIMARY KEY (`task_id`),
    KEY `idx_scheduler_due` (`status`, `run_at`),
    KEY `idx_scheduler_entity` (`entity_type`, `entity_id`, `task_action`, `status`),
    KEY `idx_scheduler_user` (`user_id`, `status`, `run_at`)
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

    $bTaskTableExisted = $fnTableExists($oPdo, $sTaskTable);
    $oPdo->exec($sCreateSql);
    echo ($bTaskTableExisted ? "Table {$sTaskTable} already exists." : "Created table {$sTaskTable}.") . PHP_EOL;

    $sNow = date('Y-m-d H:i:s');
    $oPdo->beginTransaction();
    try {
        $oStmt = $oPdo->prepare(
            "SELECT topic_id, user_id, blog_id, topic_type, topic_date_add
             FROM `{$sTopicTable}`
             WHERE topic_publish = 1 AND topic_date_add > ?
             ORDER BY topic_id ASC"
        );
        $oStmt->execute(array($sNow));
        $aOldTopics = $oStmt->fetchAll();

        $fnHasTask = static function (PDO $oPdo, string $sTaskTable, int $iTopicId): bool {
            $oCheck = $oPdo->prepare(
                "SELECT COUNT(*) FROM `{$sTaskTable}`
                 WHERE task_action = 'topic.publish'
                   AND entity_type = 'topic'
                   AND entity_id = ?
                   AND status IN ('pending', 'running', 'done')"
            );
            $oCheck->execute(array($iTopicId));
            return (int)$oCheck->fetchColumn() > 0;
        };

        $oInsertTask = $oPdo->prepare(
            "INSERT INTO `{$sTaskTable}`
                (task_action, entity_type, entity_id, user_id, run_at, status, attempts, payload, date_created, date_updated)
             VALUES
                ('topic.publish', 'topic', ?, ?, ?, 'pending', 0, ?, ?, ?)"
        );
        $oUpdateTopic = $oPdo->prepare(
            "UPDATE `{$sTopicTable}`
             SET topic_publish = 0, topic_publish_draft = 0
             WHERE topic_id = ? AND topic_publish = 1"
        );

        $iMigrated = 0;
        $iSkipped = 0;
        foreach ($aOldTopics as $aRow) {
            $iTopicId = (int)$aRow['topic_id'];
            if ($fnHasTask($oPdo, $sTaskTable, $iTopicId)) {
                $iSkipped++;
                continue;
            }
            $sPayload = json_encode(
                array(
                    'type' => (string)$aRow['topic_type'],
                    'blog_id' => (int)$aRow['blog_id'],
                ),
                JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
            );
            $oInsertTask->execute(array(
                $iTopicId,
                $aRow['user_id'] !== null ? (int)$aRow['user_id'] : null,
                (string)$aRow['topic_date_add'],
                $sPayload !== false ? $sPayload : null,
                $sNow,
                $sNow,
            ));
            $oUpdateTopic->execute(array($iTopicId));
            $iMigrated++;
        }

        $oPdo->commit();
    } catch (Throwable $e) {
        $oPdo->rollBack();
        throw $e;
    }

    echo sprintf(
        'Migrated delayed topics from delayedpost: %d topic(s), skipped: %d.',
        $iMigrated,
        $iSkipped
    ) . PHP_EOL;
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
