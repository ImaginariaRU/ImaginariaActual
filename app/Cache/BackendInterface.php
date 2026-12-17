<?php

declare(strict_types=1);

namespace Imaginaria\Cache;

/**
 * Минимальный интерфейс бэкенда кэша: хранилище «ключ -> строка» с TTL.
 *
 * Сериализация значений и теги (версии тегов) делаются уровнем выше,
 * в Imaginaria\Cache\Cache, поэтому бэкенд работает только со строками.
 */
interface BackendInterface
{
    /**
     * Возвращает строку из кэша или false, если ключа нет / истёк TTL.
     *
     * @param string $sKey
     * @return string|false
     */
    public function get(string $sKey): string|false;

    /**
     * Сохраняет строку.
     *
     * @param string   $sKey
     * @param string   $sValue
     * @param int|null $iTtl   Время жизни в секундах; null — бессрочно
     * @return bool
     */
    public function set(string $sKey, string $sValue, ?int $iTtl): bool;

    /**
     * Удаляет ключ.
     *
     * @param string $sKey
     * @return bool
     */
    public function delete(string $sKey): bool;

    /**
     * Полная очистка кэша.
     *
     * @return bool
     */
    public function cleanAll(): bool;

    /**
     * Удаление протухших записей.
     *
     * @return bool
     */
    public function cleanOld(): bool;

    /**
     * Доступен ли бэкенд.
     *
     * @return bool
     */
    public function isAvailable(): bool;
}
