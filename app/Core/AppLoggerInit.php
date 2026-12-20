<?php

namespace Imaginaria\Core;

use Arris\AppLogger;
use Arris\AppLogger\Monolog\Logger as MonologLogger;
use Imaginaria\Config;

/**
 * Инициализация файлового логгера Arris\AppLogger.
 *
 * Скоупы и файлы:
 *   search — logs/YYYY-MM-DD__search.log (+ error.log для ERROR+)
 *   app    — logs/YYYY-MM-DD__app.log (+ error.log для ERROR+)
 *   admin  — logs/admin_YYYY-MM-DD.log (+ error.log для ERROR+)
 */
final class AppLoggerInit
{
    private static bool $bInitialized = false;
    private static string $sTraceId = '';

    /**
     * Инициализирует AppLogger по секции конфига logger.*.
     * Повторные вызовы безопасны (идемпотентно).
     */
    public static function Init(): void
    {
        if (self::$bInitialized) {
            return;
        }
        self::$bInitialized = true;

        $aConfig = (array)Config::Get('logger');
        $bEnabled = (bool)($aConfig['enabled'] ?? true);

        $sPath = trim((string)($aConfig['path'] ?? 'logs'));
        if ($sPath === '') {
            $sPath = 'logs';
        }
        if (!str_starts_with($sPath, '/')) {
            $sPath = rtrim((string)Config::Get('path.root.server'), '/\\') . '/' . ltrim($sPath, '/\\');
        }

        $aLevels = array(
            'DEBUG' => MonologLogger::DEBUG,
            'INFO' => MonologLogger::INFO,
            'NOTICE' => MonologLogger::NOTICE,
            'WARNING' => MonologLogger::WARNING,
            'ERROR' => MonologLogger::ERROR,
            'CRITICAL' => MonologLogger::CRITICAL,
            'ALERT' => MonologLogger::ALERT,
            'EMERGENCY' => MonologLogger::EMERGENCY,
        );
        $sLevel = strtoupper(trim((string)($aConfig['level'] ?? 'debug')));
        $iLevel = $aLevels[$sLevel] ?? MonologLogger::DEBUG;

        if ($bEnabled) {
            $bReady = is_dir($sPath) || @mkdir($sPath, 0775, true);
            if (!$bReady || !is_writable($sPath)) {
                error_log('[logger] каталог недоступен: ' . $sPath);
                $bEnabled = false;
            }
        }

        self::$sTraceId = bin2hex(random_bytes(8));
        $sPrefix = date('Y-m-d') . '__';

        AppLogger::init('imaginaria', self::$sTraceId, array(
            'default_logfile_path' => $sPath,
            'default_logfile_prefix' => $sPrefix,
        ));

        // error первым: pushHandler работает по LIFO, поэтому собственный файл
        // обрабатывается первым и при bubbling=true сообщение уходит ещё и в error.log
        AppLogger::addScope('search', array(
            array('error.log', MonologLogger::ERROR),
            array('search.log', $iLevel, array('bubbling' => true)),
        ), $bEnabled);

        AppLogger::addScope('app', array(
            array('error.log', MonologLogger::ERROR),
            array('app.log', $iLevel, array('bubbling' => true)),
        ), $bEnabled);

        $sAdminLogFile = $sPath . '/admin_' . date('Y-m-d') . '.log';
        AppLogger::addScope('admin', array(
            array('error.log', MonologLogger::ERROR),
            array($sAdminLogFile, $iLevel, array('bubbling' => true)),
        ), $bEnabled);

        $fnContextProcessor = static function (array $aRecord): array {
            $aContext = array('trace_id' => self::$sTraceId);
            if (PHP_SAPI === 'cli') {
                $aContext['cli'] = basename((string)($_SERVER['argv'][0] ?? 'cli'));
            } else {
                $aContext['ip'] = (string)($_SERVER['REMOTE_ADDR'] ?? '');
                $aContext['method'] = (string)($_SERVER['REQUEST_METHOD'] ?? '');
                $aContext['path'] = (string)(parse_url((string)($_SERVER['REQUEST_URI'] ?? ''), PHP_URL_PATH) ?: '');
            }
            $aRecord['context'] = $aContext + (is_array($aRecord['context'] ?? null) ? $aRecord['context'] : array());
            return $aRecord;
        };

        AppLogger::scope('search')->pushProcessor($fnContextProcessor);
        AppLogger::scope('app')->pushProcessor($fnContextProcessor);
        AppLogger::scope('admin')->pushProcessor($fnContextProcessor);
    }

    public static function GetTraceId(): string
    {
        return self::$sTraceId;
    }
}
