#!/usr/bin/env php
<?php

declare(strict_types=1);

use Imaginaria\Cache\Cache;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

// CLI не имеет HTTP-окружения, а config.local.php/yaml и некоторые плагины его читают.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('APP_HOST') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = '/admin.tools/admin.recalc.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);

require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';
require_once $sRoot . '/engine/classes/Engine.class.php';

ini_set('display_errors', '0');
error_reporting(E_ALL);
set_time_limit(0);

$aAliases = array(
    'comments-tree' => 'comments-tree',
    'comments' => 'comments-tree',
    'restorecomment' => 'comments-tree',
    'favourites' => 'favourites',
    'favourite' => 'favourites',
    'recalcfavourite' => 'favourites',
    'votes' => 'votes',
    'vote' => 'votes',
    'recalcvote' => 'votes',
    'topics' => 'topics',
    'topic' => 'topics',
    'recalctopic' => 'topics',
    'all' => 'all',
);

$sUsage = <<<TXT
Usage: php admin.tools/admin.recalc.php <task> [<task2> ...]

Tasks:
  comments-tree, restorecomment   Rebuild comment tree (nested set left/right/level), with progress
  favourites, recalcfavourite     Recalculate favourites counters (comments + topics)
  votes, recalcvote               Recalculate topic votes counters
  topics, recalctopic             Recalculate topics count in blogs
  all                             Run all tasks

TXT;

$aRawArgs = array_slice($GLOBALS['argv'] ?? [], 1);
if (empty($aRawArgs) || in_array('--help', $aRawArgs, true) || in_array('-h', $aRawArgs, true)) {
    echo $sUsage;
    exit(empty($aRawArgs) ? 1 : 0);
}

$aTasks = array();
foreach ($aRawArgs as $sArg) {
    $sNormalized = $aAliases[ltrim(strtolower($sArg), '-')] ?? null;
    if ($sNormalized === null) {
        fwrite(STDERR, "Unknown task: {$sArg}" . PHP_EOL . $sUsage);
        exit(1);
    }
    if ($sNormalized === 'all') {
        foreach (array('comments-tree', 'favourites', 'votes', 'topics') as $sAllTask) {
            if (!in_array($sAllTask, $aTasks, true)) {
                $aTasks[] = $sAllTask;
            }
        }
    } elseif (!in_array($sNormalized, $aTasks, true)) {
        $aTasks[] = $sNormalized;
    }
}

try {
    $oEngine = Engine::getInstance();
    $oEngine->Init();

    $fnStep = static function (string $sLabel, callable $fnCallback): void {
        echo "  {$sLabel}... ";
        flush();
        $fStart = microtime(true);
        $result = $fnCallback();
        if ($result === false) {
            throw new RuntimeException("step failed: {$sLabel}");
        }
        echo sprintf("done (%.2fs)", microtime(true) - $fStart), PHP_EOL;
        flush();
    };

    foreach ($aTasks as $sTask) {
        echo PHP_EOL, "=== {$sTask} ===", PHP_EOL;
        $fTaskStart = microtime(true);

        switch ($sTask) {
            case 'comments-tree':
                $oComment = $oEngine->GetModuleObject('Comment');
                echo '  Rebuilding comment tree...', PHP_EOL;
                flush();

                $iLastPercent = -1;
                $fProgressStart = microtime(true);
                $oComment->RestoreTree(null, null, static function (int $iDone, int $iTotal, string $sTargetType, int $iTargetId) use ($fProgressStart, &$iLastPercent): void {
                    $fPercent = $iTotal > 0 ? ($iDone / $iTotal * 100) : 100.0;
                    $iPercent = (int)floor($fPercent);
                    if ($iDone === 1 || $iDone === $iTotal || $iPercent >= $iLastPercent + 1) {
                        fwrite(STDOUT, sprintf(
                            "\r  Progress: %d/%d (%d%%) type=%s target_id=%d elapsed=%.1fs",
                            $iDone,
                            $iTotal,
                            $iPercent,
                            $sTargetType,
                            $iTargetId,
                            microtime(true) - $fProgressStart
                        ));
                        if ($iDone === $iTotal) {
                            fwrite(STDOUT, PHP_EOL);
                        }
                        flush();
                        $iLastPercent = $iPercent;
                    }
                });
                if ($iLastPercent === -1) {
                    echo '  No comment targets found.', PHP_EOL;
                }
                $fnStep('Clearing cache', static function () {
                    Cache::Clean();
                    return true;
                });
                break;

            case 'favourites':
                $fnStep('Recalculating comment favourites', static function () use ($oEngine) {
                    return $oEngine->GetModuleObject('Comment')->RecalculateFavourite();
                });
                $fnStep('Recalculating topic favourites', static function () use ($oEngine) {
                    return $oEngine->GetModuleObject('Topic')->RecalculateFavourite();
                });
                $fnStep('Clearing cache', static function () {
                    Cache::Clean();
                    return true;
                });
                break;

            case 'votes':
                $fnStep('Recalculating topic votes', static function () use ($oEngine) {
                    return $oEngine->GetModuleObject('Topic')->RecalculateVote();
                });
                $fnStep('Clearing cache', static function () {
                    Cache::Clean();
                    return true;
                });
                break;

            case 'topics':
                $fnStep('Recalculating topics count in blogs', static function () use ($oEngine) {
                    return $oEngine->GetModuleObject('Blog')->RecalculateCountTopic();
                });
                $fnStep('Clearing cache', static function () {
                    Cache::Clean();
                    return true;
                });
                break;
        }

        echo sprintf('  Finished %s in %.2fs', $sTask, microtime(true) - $fTaskStart), PHP_EOL;
    }

    echo PHP_EOL, 'All tasks completed.', PHP_EOL;
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, PHP_EOL . 'FAILED: ' . $e->getMessage() . PHP_EOL);
    exit(1);
}
