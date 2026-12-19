<?php
namespace Imaginaria\Module\Logger;

use Arris\AppLogger\Monolog\Handler\RotatingFileHandler;
use Arris\AppLogger\Monolog\Handler\StreamHandler;
use Arris\AppLogger\Monolog\Logger as MonologLogger;
use Imaginaria\Config;
use Imaginaria\Core\Module;
use Psr\Log\LoggerInterface;

/*-------------------------------------------------------
*
*   LiveStreet Engine Social Networking
*   Copyright © 2008 Mzhelskiy Maxim
*
*--------------------------------------------------------
*
*   Official site: www.livestreet.ru
*   Contact e-mail: rus.engine@gmail.com
*
*   GNU General Public License, version 2:
*   http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*
---------------------------------------------------------
*/

/**
 * Модуль логирования (PSR-3 / Arris\AppLogger\Monolog).
 *
 * Совместимый интерфейс: Debug(), Notice(), Error(), SetFileName(), GetFileName().
 * Внутри используется встроенный в karelwintersky/arris.logger Monolog-форк.
 *
 * @package engine.modules
 * @since 1.0
 */
class Logger extends Module implements LoggerInterface
{
    /**
     * Уровни логгирования (legacy API SetWriteLevel)
     *
     * @var array
     */
    protected $logLevel = array('DEBUG', 'NOTICE', 'ERROR');

    /**
     * Текущий уровень логирования (индекс в $logLevel)
     *
     * @var int
     */
    protected $writeLevel = 0;

    protected bool $bUseTrace = false;
    protected ?string $sFileName = null;
    protected string $sPathLogs = '';
    protected bool $bUseRotate = false;
    protected int $iSizeForRotate = 1000000;
    protected int $iRandom;

    /**
     * @var array<string, MonologLogger>
     */
    protected array $aLoggers = array();

    /**
     * Инициализация, устанавливает имя файла лога
     */
    public function Init()
    {
        $this->sPathLogs = rtrim((string)Config::Get('path.root.server'), '/\\') . '/logs/';
        $this->SetFileName((string)Config::Get('sys.logs.file'));
        $this->iRandom = rand(1000, 9999);
    }

    /**
     * Устанавливает текущий уровень лога.
     *
     * @param int|string $level 0/DEBUG, 1/NOTICE, 2/ERROR
     * @return bool
     */
    public function SetWriteLevel($level)
    {
        if (preg_match("/^\d$/", (string)$level) and isset($this->logLevel[(int)$level])) {
            $this->writeLevel = (int)$level;
            return true;
        }
        $sLevel = strtoupper((string)$level);
        $iKey = array_search($sLevel, $this->logLevel, true);
        if ($iKey !== false) {
            $this->writeLevel = (int)$iKey;
            return true;
        }
        return false;
    }

    public function GetWriteLevel()
    {
        return $this->writeLevel;
    }

    public function SetUseTrace($bool)
    {
        $this->bUseTrace = (bool)$bool;
    }

    public function GetUseTrace()
    {
        return $this->bUseTrace;
    }

    public function SetUseRotate($bool)
    {
        $this->bUseRotate = (bool)$bool;
        $this->aLoggers = array();
    }

    public function GetUseRotate()
    {
        return $this->bUseRotate;
    }

    public function SetFileName($sFile)
    {
        $this->sFileName = (string)$sFile;
    }

    public function GetFileName()
    {
        return $this->sFileName;
    }

    /**
     * Порог по уровню из legacy SetWriteLevel().
     */
    protected function GetThreshold(): int
    {
        $aThresholds = array(
            0 => MonologLogger::DEBUG,
            1 => MonologLogger::NOTICE,
            2 => MonologLogger::ERROR,
        );
        return $aThresholds[$this->writeLevel] ?? MonologLogger::DEBUG;
    }

    /**
     * Возвращает (и при необходимости создаёт) логгер для текущего файла.
     */
    protected function GetMonolog(): MonologLogger
    {
        $sFile = (string)$this->sFileName;
        if (!isset($this->aLoggers[$sFile])) {
            $sTarget = $sFile === '-'
                ? 'php://stdout'
                : $this->sPathLogs . $sFile;
            $oLogger = new MonologLogger('imaginaria.' . ($sFile === '' ? 'default' : $sFile));
            if ($this->bUseRotate) {
                $oHandler = new RotatingFileHandler($sTarget, 0, MonologLogger::DEBUG);
            } else {
                $oHandler = new StreamHandler($sTarget, MonologLogger::DEBUG);
            }
            $oLogger->pushHandler($oHandler);
            $this->aLoggers[$sFile] = $oLogger;
        }
        return $this->aLoggers[$sFile];
    }

    protected function NormalizeLevel($level): int
    {
        if (is_int($level)) {
            return $level;
        }
        $aLevels = array(
            'debug' => MonologLogger::DEBUG,
            'info' => MonologLogger::INFO,
            'notice' => MonologLogger::NOTICE,
            'warning' => MonologLogger::WARNING,
            'warn' => MonologLogger::WARNING,
            'error' => MonologLogger::ERROR,
            'critical' => MonologLogger::CRITICAL,
            'alert' => MonologLogger::ALERT,
            'emergency' => MonologLogger::EMERGENCY,
        );
        return $aLevels[strtolower((string)$level)] ?? MonologLogger::DEBUG;
    }

    protected function parserTrace($aTrace)
    {
        $msg = '';
        for ($i = count($aTrace) - 1; $i >= 0; $i--) {
            if (isset($aTrace[$i]['class'])) {
                $funct = $aTrace[$i]['class'] . $aTrace[$i]['type'] . $aTrace[$i]['function'] . '()';
            } else {
                $funct = ($aTrace[$i]['function'] ?? '') . '()';
            }
            $msg .= ($aTrace[$i]['file'] ?? '') . '(line:' . ($aTrace[$i]['line'] ?? 0) . '){' . $funct . '}';
            if ($i != 0) {
                $msg .= ' => ';
            }
        }
        return $msg;
    }

    /* ---------------------------------------------------------------------
     * PSR-3
     * ------------------------------------------------------------------- */

    public function emergency(string|\Stringable $message, array $context = []): void
    {
        $this->log('emergency', $message, $context);
    }

    public function alert(string|\Stringable $message, array $context = []): void
    {
        $this->log('alert', $message, $context);
    }

    public function critical(string|\Stringable $message, array $context = []): void
    {
        $this->log('critical', $message, $context);
    }

    public function error(string|\Stringable $message, array $context = []): void
    {
        $this->log('error', $message, $context);
    }

    public function warning(string|\Stringable $message, array $context = []): void
    {
        $this->log('warning', $message, $context);
    }

    public function notice(string|\Stringable $message, array $context = []): void
    {
        $this->log('notice', $message, $context);
    }

    public function info(string|\Stringable $message, array $context = []): void
    {
        $this->log('info', $message, $context);
    }

    public function debug(string|\Stringable $message, array $context = []): void
    {
        $this->log('debug', $message, $context);
    }

    public function log($level, string|\Stringable $message, array $context = []): void
    {
        $iLevel = $this->NormalizeLevel($level);
        if ($iLevel < $this->GetThreshold()) {
            return;
        }
        $sMessage = (string)$message;
        if ($this->bUseTrace) {
            $sMessage .= ' [' . $this->parserTrace(debug_backtrace()) . ']';
        }
        // Передаём числовой уровень: в arris.logger 2.2.1 toMonologLevel() для строк
        // ссылается на отсутствующую функцию Monolog\strtr().
        $this->GetMonolog()->log($iLevel, $sMessage, $context);
    }
}
