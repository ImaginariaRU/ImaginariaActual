<?php

declare(strict_types=1);

namespace Imaginaria\Cache;

use Arris\Toolkit\RedisClient;
use Imaginaria\Config;
use RuntimeException;
use Throwable;

/**
 * Очистка кэшей сайта: Redis/кэш приложения, Smarty compiled, кэш минификации.
 * Используется и админкой, и CLI-скриптом postinst.
 */
final class CacheCleaner
{
    /**
     * Очищает кэш приложения и Redis-БД из конфига.
     *
     * @return array{redis_enabled:bool,database:int,keys:int,app_cache:string}
     */
    public static function ClearRedisCache(): array
    {
        Cache::Clean(CleanMode::ALL);
        $sCacheType = Cache::GetBackendType();

        $aRedisConfig = Config::Get('redis');
        if (!is_array($aRedisConfig)) {
            throw new RuntimeException('Redis config section is missing (redis.*)');
        }
        if (!(bool)($aRedisConfig['enabled'] ?? false)) {
            return array(
                'redis_enabled' => false,
                'database' => 0,
                'keys' => 0,
                'app_cache' => $sCacheType,
            );
        }

        $sHost = (string)($aRedisConfig['host'] ?? '127.0.0.1');
        $iPort = (int)($aRedisConfig['port'] ?? 6379);
        $iDatabase = (int)($aRedisConfig['database'] ?? 0);
        $sPassword = isset($aRedisConfig['password']) && $aRedisConfig['password'] !== null && $aRedisConfig['password'] !== ''
            ? (string)$aRedisConfig['password']
            : null;

        try {
            $oRedis = new RedisClient($sHost, $iPort, $iDatabase, $sPassword, true);
            $oRedis->connect();

            // phpredis::select() при несуществующем номере БД возвращает false без исключения,
            // поэтому обязательно проверяем, что реально выбрана нужная БД, прежде чем делать FLUSHDB.
            $iActualDatabase = (int)$oRedis->getClient()->getDbNum();
            if ($iActualDatabase !== $iDatabase) {
                throw new RuntimeException(sprintf(
                    'Redis selected database #%d instead of configured #%d',
                    $iActualDatabase,
                    $iDatabase
                ));
            }

            $iKeys = (int)$oRedis->getClient()->dbSize();
            if (!$oRedis->flushDatabase()) {
                throw new RuntimeException('FLUSHDB returned false');
            }

            return array(
                'redis_enabled' => true,
                'database' => $iDatabase,
                'keys' => $iKeys,
                'app_cache' => $sCacheType,
            );
        } catch (Throwable $e) {
            throw new RuntimeException(sprintf(
                'Failed to clear Redis database #%d (%s:%d): %s',
                $iDatabase,
                $sHost,
                $iPort,
                $e->getMessage()
            ), 0, $e);
        }
    }

    /**
     * Очищает Smarty compiled-шаблоны.
     */
    public static function ClearSmartyCompiled(): int
    {
        return self::ClearDirectory((string)Config::Get('path.smarty.compiled'));
    }

    /**
     * Очищает кэш минификации CSS/JS.
     */
    public static function ClearAssetsCache(): int
    {
        return self::ClearDirectory((string)Config::Get('path.smarty.cache'));
    }

    /**
     * Удаляет содержимое каталога, оставляя сам каталог.
     */
    public static function ClearDirectory(string $sPath): int
    {
        $sPath = rtrim($sPath, '/\\');
        if ($sPath === '' || !is_dir($sPath)) {
            return 0;
        }

        $iRemoved = 0;
        foreach (scandir($sPath) ?: array() as $sItem) {
            if ($sItem === '.' || $sItem === '..') {
                continue;
            }
            self::RemovePath($sPath . DIRECTORY_SEPARATOR . $sItem);
            $iRemoved++;
        }
        return $iRemoved;
    }

    private static function RemovePath(string $sPath): void
    {
        if (is_link($sPath) || is_file($sPath)) {
            if (!@unlink($sPath)) {
                throw new RuntimeException("Unable to delete file: {$sPath}");
            }
            return;
        }
        if (!is_dir($sPath)) {
            return;
        }
        foreach (scandir($sPath) ?: array() as $sItem) {
            if ($sItem === '.' || $sItem === '..') {
                continue;
            }
            self::RemovePath($sPath . DIRECTORY_SEPARATOR . $sItem);
        }
        if (!@rmdir($sPath)) {
            throw new RuntimeException("Unable to delete directory: {$sPath}");
        }
    }
}
