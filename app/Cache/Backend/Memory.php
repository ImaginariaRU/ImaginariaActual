<?php

declare(strict_types=1);

namespace Imaginaria\Cache\Backend;

use Imaginaria\Cache\BackendInterface;

/**
 * In-memory бэкенд кэша: массив в пределах одного запроса/процесса.
 * Полезен для CLI, тестов и как безопасный fallback.
 */
final class Memory implements BackendInterface
{
    /**
     * @var array<string, array{expires:int, value:string}>
     */
    private array $aStore = array();

    public function isAvailable(): bool
    {
        return true;
    }

    public function get(string $sKey): string|false
    {
        if (!array_key_exists($sKey, $this->aStore)) {
            return false;
        }

        $aItem = $this->aStore[$sKey];
        if ($aItem['expires'] !== 0 && $aItem['expires'] < time()) {
            unset($this->aStore[$sKey]);
            return false;
        }

        return $aItem['value'];
    }

    public function set(string $sKey, string $sValue, ?int $iTtl): bool
    {
        $this->aStore[$sKey] = array(
            'expires' => $iTtl === null ? 0 : time() + $iTtl,
            'value' => $sValue,
        );
        return true;
    }

    public function delete(string $sKey): bool
    {
        unset($this->aStore[$sKey]);
        return true;
    }

    public function cleanAll(): bool
    {
        $this->aStore = array();
        return true;
    }

    public function cleanOld(): bool
    {
        $iNow = time();
        foreach ($this->aStore as $sKey => $aItem) {
            if ($aItem['expires'] !== 0 && $aItem['expires'] < $iNow) {
                unset($this->aStore[$sKey]);
            }
        }
        return true;
    }
}
