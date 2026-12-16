<?php

declare(strict_types=1);

namespace Imaginaria\Cache\Backend;

use Imaginaria\Cache\BackendInterface;

/**
 * Файловый бэкенд кэша.
 *
 * Файлы: <dir>/<md5(key)>.cache, содержимое: "<expires>\n<value>",
 * где expires — unix-время (0 — бессрочно). Запись атомарная (tempnam + rename).
 */
final class File implements BackendInterface
{
    private string $sDir;

    public function __construct(array $aConfig = array())
    {
        $sDir = rtrim((string)($aConfig['dir'] ?? ''), '/\\');
        $this->sDir = $sDir;

        if ($sDir !== '' && !is_dir($sDir)) {
            @mkdir($sDir, 0777, true);
        }
    }

    public function isAvailable(): bool
    {
        return $this->sDir !== '' && is_dir($this->sDir) && is_writable($this->sDir);
    }

    public function get(string $sKey): string|false
    {
        $sFile = $this->path($sKey);
        $sData = @file_get_contents($sFile);
        if ($sData === false) {
            return false;
        }

        $iPos = strpos($sData, "\n");
        if ($iPos === false) {
            return false;
        }

        $iExpires = (int)substr($sData, 0, $iPos);
        if ($iExpires !== 0 && $iExpires < time()) {
            @unlink($sFile);
            return false;
        }

        return substr($sData, $iPos + 1);
    }

    public function set(string $sKey, string $sValue, ?int $iTtl): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        $sFile = $this->path($sKey);
        $iExpires = $iTtl === null ? 0 : time() + $iTtl;
        $sData = $iExpires . "\n" . $sValue;

        $sTmp = @tempnam($this->sDir, 'cache_');
        if ($sTmp === false) {
            return false;
        }
        if (@file_put_contents($sTmp, $sData) === false) {
            @unlink($sTmp);
            return false;
        }
        if (!@rename($sTmp, $sFile)) {
            @unlink($sTmp);
            return false;
        }

        return true;
    }

    public function delete(string $sKey): bool
    {
        $sFile = $this->path($sKey);
        if (is_file($sFile)) {
            return @unlink($sFile);
        }
        return true;
    }

    public function cleanAll(): bool
    {
        foreach ($this->files() as $sFile) {
            @unlink($sFile);
        }
        return true;
    }

    public function cleanOld(): bool
    {
        $iNow = time();
        foreach ($this->files() as $sFile) {
            $h = @fopen($sFile, 'r');
            if ($h === false) {
                continue;
            }
            $sLine = fgets($h);
            fclose($h);

            $iExpires = (int)trim((string)$sLine);
            if ($iExpires !== 0 && $iExpires < $iNow) {
                @unlink($sFile);
            }
        }
        return true;
    }

    private function path(string $sKey): string
    {
        return $this->sDir . DIRECTORY_SEPARATOR . md5($sKey) . '.cache';
    }

    /**
     * @return array<int, string>
     */
    private function files(): array
    {
        if ($this->sDir === '' || !is_dir($this->sDir)) {
            return array();
        }
        $aFiles = glob($this->sDir . DIRECTORY_SEPARATOR . '*.cache');
        return is_array($aFiles) ? $aFiles : array();
    }
}
