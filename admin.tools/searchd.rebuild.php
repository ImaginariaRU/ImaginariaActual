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
$_SERVER['SCRIPT_NAME'] = '/admin.tools/searchd.rebuild.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);
require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';

use Arris\Toolkit\SphinxQL\PDOWrapper;
use Imaginaria\Module\Searchd\Client;

$aOptions = getopt('', array('index::', 'chunk::', 'sleep::', 'create', 'help'));

if (isset($aOptions['help'])) {
    echo "Usage: php admin.tools/searchd.rebuild.php [options]\n";
    echo "  --index=topics|comments|all   index to rebuild (default: all)\n";
    echo "  --chunk=500                   rows per chunk\n";
    echo "  --sleep=0                     sleep seconds after each chunk\n";
    echo "  --create                      create RT indexes dynamically (for test stand)\n";
    exit(0);
}

$sRequested = strtolower((string)($aOptions['index'] ?? 'all'));
$iChunk = max(1, (int)($aOptions['chunk'] ?? 500));
$iSleep = max(0, (int)($aOptions['sleep'] ?? 0));
$bCreate = array_key_exists('create', $aOptions);

$aIndexMap = array(
    'topics' => Client::GetIndexName('topics'),
    'comments' => Client::GetIndexName('comments'),
);
if ($sRequested === 'all') {
    $aSelected = array('topics', 'comments');
} elseif ($sRequested === 'topics' || $sRequested === $aIndexMap['topics'] || $sRequested === strtolower($aIndexMap['topics'])) {
    $aSelected = array('topics');
} elseif ($sRequested === 'comments' || $sRequested === $aIndexMap['comments'] || $sRequested === strtolower($aIndexMap['comments'])) {
    $aSelected = array('comments');
} else {
    fwrite(STDERR, "Unknown index: {$sRequested}. Use topics, comments or all." . PHP_EOL);
    exit(1);
}

$aDb = (array)\Config::Get('db.params');
$aSearchd = (array)\Config::Get('searchd.params');

try {
    $oMysql = new PDO(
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
            PDO::ATTR_EMULATE_PREPARES => true,
        )
    );

    $oSearchd = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;charset=utf8',
            $aSearchd['host'] ?? 'localhost',
            $aSearchd['port'] ?? 9306
        ),
        (string)($aSearchd['user'] ?? 'root'),
        (string)($aSearchd['password'] ?? ''),
        array(
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => true,
        )
    );

    $fnIndexExists = static function (PDO $oSearchd, string $sIndex): bool {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $sIndex)) {
            throw new InvalidArgumentException('Invalid index name: ' . $sIndex);
        }
        $aRows = $oSearchd->query("SHOW TABLES LIKE '{$sIndex}'")->fetchAll();
        return count($aRows) > 0;
    };

    $fnCreateIndex = static function (PDO $oSearchd, string $sType, string $sIndex): void {
        if (!preg_match('/^[A-Za-z0-9_]+$/', $sIndex)) {
            throw new InvalidArgumentException('Invalid index name: ' . $sIndex);
        }
        if ($sType === 'topics') {
            $sSql = "CREATE TABLE IF NOT EXISTS {$sIndex} (
                id bigint,
                topic_title text,
                topic_text text,
                topic_publish integer,
                topic_date_add timestamp,
                user_login string attribute,
                nice_url string attribute,
                tag multi
            ) morphology='lemmatize_ru_all, lemmatize_en_all, soundex, metaphone'
              html_strip='1'
              html_remove_elements='style, script, code, a'
              min_stemming_len='3'
              min_word_len='3'
              min_infix_len='3'
              min_prefix_len='1'
              index_exact_words='1'
              charset_table='english, russian, non_cjk'";
        } else {
            $sSql = "CREATE TABLE IF NOT EXISTS {$sIndex} (
                id bigint,
                comment_text text,
                comment_id integer,
                comment_delete integer,
                comment_date timestamp,
                user_login string attribute,
                user_profile_avatar string attribute,
                nice_url string attribute
            ) morphology='lemmatize_ru_all, lemmatize_en_all, soundex, metaphone'
              html_strip='1'
              html_remove_elements='style, script, code'
              min_stemming_len='4'
              charset_table='0..9, english, russian, _'";
        }
        $oSearchd->exec($sSql);
        echo "Created RT index {$sIndex}.", PHP_EOL;
    };

    if ($bCreate) {
        foreach ($aSelected as $sType) {
            if (!$fnIndexExists($oSearchd, $aIndexMap[$sType])) {
                $fnCreateIndex($oSearchd, $sType, $aIndexMap[$sType]);
            }
        }
    }

    foreach ($aSelected as $sType) {
        if (!$fnIndexExists($oSearchd, $aIndexMap[$sType])) {
            throw new RuntimeException(
                "Index [{$aIndexMap[$sType]}] not present. Create it in Manticore config or run with --create on test stand."
            );
        }
    }

    $sTopic = (string)\Config::Get('db.table.topic');
    $sTopicContent = (string)\Config::Get('db.table.topic_content');
    $sTopicTag = (string)\Config::Get('db.table.topic_tag');
    $sComment = (string)\Config::Get('db.table.comment');
    $sUser = (string)\Config::Get('db.table.user');
    $sNiceUrl = (string)\Config::Get('module.topic.slug.table');

    $sTopicsSource = "(
        SELECT
            t.topic_id AS id,
            t.topic_title AS topic_title,
            tc.topic_text AS topic_text,
            u.user_login AS user_login,
            UNIX_TIMESTAMP(t.topic_date_add) AS topic_date_add,
            t.topic_publish AS topic_publish,
            COALESCE(nt.title_lat, '') AS nice_url,
            (SELECT GROUP_CONCAT(tt.topic_tag_id ORDER BY tt.topic_tag_id)
             FROM {$sTopicTag} tt
             WHERE tt.topic_id = t.topic_id) AS tag_ids
        FROM {$sTopic} t
        INNER JOIN {$sTopicContent} tc ON tc.topic_id = t.topic_id
        INNER JOIN {$sUser} u ON u.user_id = t.user_id
        LEFT JOIN {$sNiceUrl} nt ON nt.id = t.topic_id
    ) AS src";

    $sCommentsSource = "(
        SELECT
            c.comment_id AS id,
            c.comment_id AS comment_id,
            c.comment_text AS comment_text,
            c.comment_delete AS comment_delete,
            UNIX_TIMESTAMP(c.comment_date) AS comment_date,
            u.user_login AS user_login,
            COALESCE(u.user_profile_avatar, '') AS user_profile_avatar,
            COALESCE(nt.title_lat, '') AS nice_url
        FROM {$sComment} c
        INNER JOIN {$sTopic} t ON t.topic_id = c.target_id
        INNER JOIN {$sUser} u ON u.user_id = c.user_id
        LEFT JOIN {$sNiceUrl} nt ON nt.id = c.target_id
        WHERE c.target_type = 'topic'
            AND t.topic_publish = 1
    ) AS src";

    $fnTopicSet = static function (array $aRow): array {
        $aTagIds = array_values(array_filter(array_map(
            'intval',
            explode(',', (string)($aRow['tag_ids'] ?? ''))
        )));
        $aSet = array(
            'id' => (int)$aRow['id'],
            'topic_title' => (string)$aRow['topic_title'],
            'topic_text' => (string)$aRow['topic_text'],
            'topic_publish' => (int)$aRow['topic_publish'],
            'topic_date_add' => (int)$aRow['topic_date_add'],
            'user_login' => (string)$aRow['user_login'],
            'nice_url' => (string)$aRow['nice_url'],
        );
        if (!empty($aTagIds)) {
            $aSet['tag'] = implode(',', $aTagIds);
        }
        return $aSet;
    };

    $fnCommentSet = static function (array $aRow): array {
        return array(
            'id' => (int)$aRow['id'],
            'comment_text' => (string)$aRow['comment_text'],
            'comment_id' => (int)$aRow['comment_id'],
            'comment_delete' => (int)$aRow['comment_delete'],
            'comment_date' => (int)$aRow['comment_date'],
            'user_login' => (string)$aRow['user_login'],
            'user_profile_avatar' => (string)$aRow['user_profile_avatar'],
            'nice_url' => (string)$aRow['nice_url'],
        );
    };

    $oWrapper = new PDOWrapper($oMysql, $oSearchd, array(
        'chunk_length' => $iChunk,
        'log_rows_inside_chunk' => false,
        'log_total_rows_found' => true,
        'log_before_chunk' => true,
        'log_after_chunk' => true,
        'sleep_after_chunk' => $iSleep > 0,
        'sleep_time' => $iSleep,
        'log_before_index' => true,
        'log_after_index' => true,
    ));

    foreach ($aSelected as $sType) {
        if ($sType === 'topics') {
            $iCount = $oWrapper->rebuildAbstractIndex(
                $sTopicsSource,
                $aIndexMap['topics'],
                $fnTopicSet,
                '',
                true,
                array('tag')
            );
        } else {
            $iCount = $oWrapper->rebuildAbstractIndex(
                $sCommentsSource,
                $aIndexMap['comments'],
                $fnCommentSet,
                ''
            );
        }
        echo "Rebuilt {$aIndexMap[$sType]}: {$iCount} row(s).", PHP_EOL;
    }
} catch (Throwable $e) {
    fwrite(STDERR, 'Searchd rebuild failed: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
