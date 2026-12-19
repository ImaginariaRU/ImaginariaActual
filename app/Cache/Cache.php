<?php

declare(strict_types=1);

namespace Imaginaria\Cache;

use Imaginaria\Cache\Backend\File as FileBackend;
use Imaginaria\Cache\Backend\Memory as MemoryBackend;
use Imaginaria\Cache\Backend\Redis as RedisBackend;

/**
 * Кэш сайта: статический сервис (PSR-4, без модуля Engine).
 *
 * Три бэкенда: Imaginaria\Cache\Backend\File, Memory, Redis.
 * Значения сериализуются здесь (serialize/unserialize), группы инвалидации (ранее tags) реализованы
 * через ключи версий `invalidation:<тег>` (общие для всех бэкендов).
 *
 * Пример использования:
 * <pre>
 *    // Получает пользователя по его логину
 *    if (false === ($oUser = Cache::Get("user_login_{$sLogin}"))) {
 *        $oUser = $this->oMapper->GetUserByLogin($sLogin);
 *        Cache::Set($oUser, "user_login_{$sLogin}", array(), 60*60*24*5);
 *    }
 *
 *    // Обновляет пользователя в БД
 *    Cache::Delete("user_login_{$oUser->getLogin()}");
 *    Cache::Clean(CleanMode::MATCHING_TAG, array('user_update'));
 * </pre>
 */
final class Cache
{
    private const TYPE_FILE = 'file';
    private const TYPE_MEMORY = 'memory';
    private const TYPE_REDIS = 'redis';

    private const SMART_PREFIX = 'for-smart-cache-';

    /**
     * Максимальная длина логического ключа кэша.
     * Более длинные ключи сохраняют префикс группы, а остаток заменяется SHA-256.
     */
    private const MAX_KEY_LENGTH = 80;
    private const HASH_ALGO = 'sha256';

    private static ?BackendInterface $oBackendCache = null;

    private static bool $bInitialized = false;

    private static bool $bUseCache = false;

    private static string $sCacheType = self::TYPE_FILE;

    /**
     * Статистика кеширования
     *
     * @var array<string, int|float>
     */
    private static array $aStats = array(
        'time' => 0,
        'count' => 0,
        'count_get' => 0,
        'count_set' => 0,
    );

    /**
     * Хранилище для кеша на время сессии (Registry)
     *
     * @var array<string, mixed>
     */
    private static array $aStoreLife = array();

    private function __construct()
    {
    }

    /**
     * Ленивая инициализация бэкенда по конфигу.
     *
     * @throws \Exception
     */
    private static function init(): void
    {
        if (self::$bInitialized) {
            return;
        }
        self::$bInitialized = true;

        self::$bUseCache = (bool)\Config::Get('sys.cache.use');
        self::$sCacheType = (string)\Config::Get('sys.cache.type');

        if (!self::$bUseCache) {
            return;
        }

        // CLI-скрипты не должны ходить в общий Redis: используем процессный MemoryBackend.
        if (PHP_SAPI === 'cli' && self::$sCacheType === self::TYPE_REDIS) {
            self::$sCacheType = self::TYPE_MEMORY;
        }

        $aFileConfig = array(
            'dir' => (string)\Config::Get('sys.cache.dir'),
        );

        if (self::$sCacheType === self::TYPE_FILE) {
            self::$oBackendCache = new FileBackend($aFileConfig);
        } elseif (self::$sCacheType === self::TYPE_MEMORY) {
            self::$oBackendCache = new MemoryBackend();
        } elseif (self::$sCacheType === self::TYPE_REDIS) {
            $oRedis = new RedisBackend((array)\Config::Get('redis'));
            if ($oRedis->isAvailable()) {
                self::$oBackendCache = $oRedis;
            } else {
                /**
                 * Redis недоступен — фоллбэк на файловый кэш (в проде это tmpfs)
                 */
                self::$oBackendCache = new FileBackend($aFileConfig);
                self::$sCacheType = self::TYPE_FILE;
            }
        } else {
            throw new \Exception("Wrong type of caching: " . self::$sCacheType . " (file, memory, redis)");
        }

        if (!self::$oBackendCache->isAvailable()) {
            self::$bUseCache = false;
            self::$oBackendCache = null;
            return;
        }

        /**
         * Дабы не засорять место протухшим кешем, удаляем его в случайном порядке, например 1 из 50 раз
         */
        if (rand(1, 50) == 33) {
            self::Clean(CleanMode::OLD);
        }
    }

    /**
     * Тип фактически используемого бэкенда (с учётом фоллбэка)
     *
     * @return string
     */
    public static function GetBackendType(): string
    {
        self::init();
        return self::$sCacheType;
    }

    /**
     * Получить значение из кеша
     *
     * @param string|array $sName Имя ключа
     * @return mixed|bool
     */
    public static function Get($sName)
    {
        self::init();
        if (!self::$bUseCache) {
            return false;
        }
        if (is_array($sName)) {
            return self::multiGet($sName);
        }

        $fStart = microtime(true);
        $sRaw = self::$oBackendCache->get(self::valueKey($sName));
        self::touchStats('get', $fStart);

        if ($sRaw === false) {
            return false;
        }

        $aEnvelope = @unserialize($sRaw);
        if (!is_array($aEnvelope) || !array_key_exists('data', $aEnvelope)) {
            return false;
        }

        if (!empty($aEnvelope['tags']) && is_array($aEnvelope['tags'])) {
            foreach ($aEnvelope['tags'] as $sTag => $sVersion) {
                if (self::getTagVersion($sTag) !== $sVersion) {
                    return false;
                }
            }
        }

        return $aEnvelope['data'];
    }

    /**
     * Получение значения из "умного" кеша для борьбы с конкурирующими запросами.
     * Если кеш "протух", и за ним обращаются много запросов, то только первый запрос
     * вернёт FALSE, остальные будут получать чуть устаревшие данные из временного кеша.
     *
     * @param string $sName Имя ключа
     * @return bool|mixed
     */
    public static function SmartGet($sName)
    {
        self::init();
        if (!self::$bUseCache) {
            return false;
        }

        if (($data = self::Get($sName)) === false) {
            self::Set(self::Get(self::SMART_PREFIX . $sName), $sName, array(), 60);
        }
        return $data;
    }

    /**
     * Поддержка мульти-запросов к кешу
     *
     * @param array $aName Список имён ключей
     * @return bool|array
     */
    public static function multiGet($aName)
    {
        self::init();
        if (count($aName) == 0) {
            return false;
        }

        $aData = array();
        foreach ($aName as $key => $sName) {
            if ((false !== ($data = self::Get($sName)))) {
                $aData[$sName] = $data;
            }
        }
        if (count($aData) > 0) {
            return $aData;
        }
        return false;
    }

    /**
     * Записать значение в кеш
     *
     * @param mixed    $data      Данные для хранения в кеше
     * @param string   $sName     Имя ключа
     * @param array    $aTags     Список тегов
     * @param int|bool $iTimeLife Время жизни в секундах; false — значение по умолчанию (3600 сек)
     * @return bool
     */
    public static function Set($data, $sName, $aTags = array(), $iTimeLife = false)
    {
        self::init();
        if (!self::$bUseCache) {
            return false;
        }

        $aTagVersions = array();
        if (is_array($aTags)) {
            foreach ($aTags as $sTag) {
                if (is_string($sTag) && $sTag !== '') {
                    $aTagVersions[$sTag] = self::ensureTagVersion($sTag);
                }
            }
        }

        $sRaw = serialize(array(
            'tags' => $aTagVersions,
            'data' => $data,
        ));

        $fStart = microtime(true);
        $bResult = self::$oBackendCache->set(self::valueKey($sName), $sRaw, self::resolveTtl($iTimeLife));
        self::touchStats('set', $fStart);

        return $bResult;
    }

    /**
     * Устанавливаем значение в "умном" кеше (см. SmartGet)
     *
     * @param mixed    $data
     * @param string   $sName
     * @param array    $aTags
     * @param int|bool $iTimeLife
     * @return bool
     */
    public static function SmartSet($data, $sName, $aTags = array(), $iTimeLife = false)
    {
        self::init();
        self::Set($data, self::SMART_PREFIX . $sName, array(), $iTimeLife !== false ? $iTimeLife + 60 : false);
        return self::Set($data, $sName, $aTags, $iTimeLife);
    }

    /**
     * Удаляет значение из кеша по ключу
     *
     * @param string $sName
     * @return bool
     */
    public static function Delete($sName)
    {
        self::init();
        if (!self::$bUseCache) {
            return false;
        }
        return self::$oBackendCache->delete(self::valueKey($sName));
    }

    /**
     * Чистит кеши
     *
     * @param string $cMode Режим очистки (см. Imaginaria\Cache\CleanMode)
     * @param array  $aTags Теги для режимов MATCHING_TAG / MATCHING_ANY_TAG
     * @return bool
     */
    public static function Clean($cMode = CleanMode::ALL, $aTags = array())
    {
        self::init();
        if (!self::$bUseCache) {
            return false;
        }

        switch ($cMode) {
            case CleanMode::ALL:
                return self::$oBackendCache->cleanAll();
            case CleanMode::OLD:
                return self::$oBackendCache->cleanOld();
            case CleanMode::MATCHING_TAG:
            case CleanMode::MATCHING_ANY_TAG:
                if (is_string($aTags)) {
                    $aTags = array($aTags);
                }
                if (!is_array($aTags)) {
                    return false;
                }
                foreach ($aTags as $sTag) {
                    if (is_string($sTag) && $sTag !== '') {
                        self::$oBackendCache->delete(self::invalidationKey($sTag));
                    }
                }
                return true;
            default:
                return false;
        }
    }

    /**
     * Возвращает статистику использования кеша
     *
     * @return array
     */
    public static function GetStats()
    {
        self::init();
        return self::$aStats;
    }

    /**
     * Сохраняет значение в кеше на время исполнения скрипта (сессии)
     *
     * @param mixed  $data
     * @param string $sName
     */
    public static function SetLife($data, $sName)
    {
        self::$aStoreLife[$sName] = $data;
    }

    /**
     * Получает значение из кеша сессии
     *
     * @param string $sName
     * @return mixed
     */
    public static function GetLife($sName)
    {
        if (key_exists($sName, self::$aStoreLife)) {
            return self::$aStoreLife[$sName];
        }
        return false;
    }

    /**
     * Каноническое читаемое представление значения для имени ключа кэша.
     * Заменяет serialize() в именах ключей: списки -> "1,2,3",
     * ассоциативные массивы -> "key=value;key2=value2" (ключи отсортированы).
     * Служебные символы '%', ';' и ':' кодируются, чтобы ':' оставался
     * только разделителем иерархии ключа (Group:rest / Plugins:<plugin>:rest).
     *
     * @param mixed $value
     * @return string
     */
    public static function keyPart($value): string
    {
        if (is_array($value)) {
            if (empty($value)) {
                return 'empty';
            }
            if (array_is_list($value)) {
                $aParts = array();
                foreach ($value as $v) {
                    $aParts[] = is_array($v) ? self::keyPart($v) : self::scalarKeyPart($v);
                }
                return implode(',', $aParts);
            }
            ksort($value);
            $aParts = array();
            foreach ($value as $k => $v) {
                $aParts[] = self::escapeKeyPart((string)$k) . '=' . (is_array($v) ? self::keyPart($v) : self::scalarKeyPart($v));
            }
            return implode(';', $aParts);
        }
        return self::scalarKeyPart($value);
    }

    private static function scalarKeyPart($value): string
    {
        if (is_bool($value)) {
            return $value ? 'true' : 'false';
        }
        if ($value === null) {
            return 'null';
        }
        if (is_scalar($value)) {
            $sValue = preg_replace('/\s+/', ' ', trim((string)$value));
            return self::escapeKeyPart((string)$sValue);
        }
        return md5(serialize($value));
    }

    private static function escapeKeyPart(string $s): string
    {
        // '%' — escape-символ, ';' — разделитель пар, ':' — разделитель иерархии ключа
        return str_replace(array('%', ';', ':'), array('%25', '%3B', '%3A'), $s);
    }

    /**
     * Ключ значения в бэкенде.
     *
     * Модули и плагины сами задают группу в имени ключа:
     *   Blog:..., Comment:..., Topic:..., User:..., Plugins:<plugin_name>:..., Entity:...
     * Ключи без группы попадают в Misc: — это диагностический fallback,
     * сигнализирующий о забытом префиксе.
     *
     * @param string $sName
     * @return string
     */
    private static function valueKey($sName): string
    {
        $sKey = (string)$sName;

        // Служебный ключ "умного" кэша хранит группу исходного значения
        if (strpos($sKey, self::SMART_PREFIX) === 0) {
            $sInner = self::valueKey(substr($sKey, strlen(self::SMART_PREFIX)));
            return self::shortKey('Smart:' . $sInner);
        }

        // Иерархия ключа: Group:rest или Plugins:<plugin_name>:rest.
        // Любые ':' внутри rest кодируются, чтобы не ломать структуру ключа.
        if (preg_match('/^(Plugins:[A-Za-z0-9_-]+):(.*)$/', $sKey, $aMatch)) {
            return self::shortKey($aMatch[1] . ':' . str_replace(':', '%3A', $aMatch[2]));
        }
        if (preg_match('/^([A-Z][A-Za-z0-9]*):(.*)$/', $sKey, $aMatch)) {
            return self::shortKey($aMatch[1] . ':' . str_replace(':', '%3A', $aMatch[2]));
        }

        return self::shortKey('Misc:' . str_replace(':', '%3A', $sKey));
    }

    /**
     * Сокращает слишком длинный ключ, сохраняя его логический префикс.
     *
     * Например: Topic:count_blog_... -> Topic:<sha256(исходного ключа)>.
     * Короткие ключи возвращаются без изменений.
     */
    private static function shortKey(string $sKey): string
    {
        if (strlen($sKey) <= self::MAX_KEY_LENGTH) {
            return $sKey;
        }

        $sPrefix = self::keyPrefix($sKey);
        return $sPrefix . hash(self::HASH_ALGO, $sKey);
    }

    /**
     * Возвращает читаемый префикс ключа (включая двоеточие).
     */
    private static function keyPrefix(string $sKey): string
    {
        if (strpos($sKey, 'Smart:') === 0) {
            $sRest = substr($sKey, strlen('Smart:'));
            return 'Smart:' . self::keyPrefix($sRest);
        }
        if (preg_match('/^(Plugins:[A-Za-z0-9_-]+:)/', $sKey, $aMatch)) {
            return $aMatch[1];
        }
        if (preg_match('/^(invalidation:)/', $sKey, $aMatch)) {
            return $aMatch[1];
        }
        if (preg_match('/^([A-Z][A-Za-z0-9]*:)/', $sKey, $aMatch)) {
            return $aMatch[1];
        }
        return '';
    }

    /**
     * Ключ версии группы инвалидации (ранее tag) в бэкенде
     *
     * @param string $sTag
     * @return string
     */
    private static function invalidationKey($sTag): string
    {
        return self::shortKey('invalidation:' . $sTag);
    }

    /**
     * Текущая версия группы инвалидации (или false, если группы ещё нет)
     *
     * @param string $sTag
     * @return string|false
     */
    private static function getTagVersion($sTag)
    {
        return self::$oBackendCache->get(self::invalidationKey($sTag));
    }

    /**
     * Возвращает версию группы инвалидации, создавая новую при отсутствии
     *
     * @param string $sTag
     * @return string
     */
    private static function ensureTagVersion($sTag)
    {
        $sKey = self::invalidationKey($sTag);
        $sVersion = self::$oBackendCache->get($sKey);
        if ($sVersion === false || $sVersion === '') {
            $sVersion = bin2hex(random_bytes(8));
            self::$oBackendCache->set($sKey, $sVersion, null);
        }
        return $sVersion;
    }

    /**
     * TTL для записи: false — дефолт 3600 сек, null — бессрочно, int — секунды
     *
     * @param mixed $iTimeLife
     * @return int|null
     */
    private static function resolveTtl($iTimeLife)
    {
        if ($iTimeLife === null) {
            return null;
        }
        if ($iTimeLife === false) {
            return 3600;
        }
        $iTtl = (int)$iTimeLife;
        return $iTtl > 0 ? $iTtl : 3600;
    }

    /**
     * Обновление статистики
     *
     * @param string $sMethod
     * @param float  $fStart
     */
    private static function touchStats($sMethod, $fStart)
    {
        self::$aStats['time'] += microtime(true) - $fStart;
        self::$aStats['count']++;
        if ($sMethod == 'get') {
            self::$aStats['count_get']++;
        }
        if ($sMethod == 'set') {
            self::$aStats['count_set']++;
        }
    }
}
