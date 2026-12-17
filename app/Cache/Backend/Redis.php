<?php

declare(strict_types=1);

namespace Imaginaria\Cache\Backend;

use Arris\Toolkit\RedisClient;
use Imaginaria\Cache\BackendInterface;
use Throwable;

/**
 * Redis-бэкенд кэша на Arris\Toolkit\RedisClient (nanoredis).
 *
 * Клиент создаётся один раз (на запрос/процесс) в Cache::init().
 * Сериализация и группы инвалидации — в Imaginaria\Cache\Cache, здесь «сырой» транспорт строк.
 */
final class Redis implements BackendInterface
{
    private ?RedisClient $oClient = null;

    private string $sKeyPrefix = '';

    private bool $bAvailable = false;

    public function __construct(array $aConfig = array())
    {
        if (!(bool)($aConfig['enabled'] ?? true)) {
            return;
        }

        $this->sKeyPrefix = (string)($aConfig['key_prefix'] ?? '');

        try {
            $oClient = new RedisClient(
                (string)($aConfig['host'] ?? '127.0.0.1'),
                (int)($aConfig['port'] ?? 6379),
                isset($aConfig['database']) ? (int)$aConfig['database'] : null,
                isset($aConfig['password']) && $aConfig['password'] !== '' ? (string)$aConfig['password'] : null,
                true
            );

            // Значения кэша уже сериализованы Cache — не трогаем их JSON/native-сериализатором
            $oClient->setSerializer(
                'raw',
                static fn($value): string => (string)$value,
                static fn(string $raw): string => $raw
            );

            $oClient->connect();
            $oClient->getClient()->ping();

            $this->oClient = $oClient;
            $this->bAvailable = true;
        } catch (Throwable $e) {
            $this->oClient = null;
            $this->bAvailable = false;
        }
    }

    public function isAvailable(): bool
    {
        return $this->bAvailable && $this->oClient !== null;
    }

    public function get(string $sKey): string|false
    {
        if (!$this->isAvailable()) {
            return false;
        }

        try {
            $result = $this->oClient->get($this->key($sKey));
            return is_string($result) ? $result : false;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function set(string $sKey, string $sValue, ?int $iTtl): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        try {
            $iTimeout = ($iTtl === null || $iTtl <= 0) ? null : $iTtl;
            return (bool)$this->oClient->set($this->key($sKey), $sValue, $iTimeout);
        } catch (Throwable $e) {
            return false;
        }
    }

    public function delete(string $sKey): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        try {
            $this->oClient->getClient(true)->del($this->key($sKey));
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function cleanAll(): bool
    {
        if (!$this->isAvailable()) {
            return false;
        }

        try {
            $aKeys = $this->oClient->keys($this->sKeyPrefix . '*');
            if (!empty($aKeys)) {
                $this->oClient->getClient(true)->del($aKeys);
            }
            return true;
        } catch (Throwable $e) {
            return false;
        }
    }

    public function cleanOld(): bool
    {
        // Redis сам удаляет ключи по TTL
        return true;
    }

    private function key(string $sKey): string
    {
        return $this->sKeyPrefix . $sKey;
    }
}
