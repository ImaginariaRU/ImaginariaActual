<?php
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

use Imaginaria\Cache\Backend\File as FileBackend;
use Imaginaria\Cache\Backend\Memory as MemoryBackend;
use Imaginaria\Cache\Backend\Redis as RedisBackend;
use Imaginaria\Cache\BackendInterface;
use Imaginaria\Cache\CleanMode;

/**
 * Типы кеширования: file, memory (in-process), redis
 *
 */
define('SYS_CACHE_TYPE_FILE', 'file');
define('SYS_CACHE_TYPE_MEMORY', 'memory');
define('SYS_CACHE_TYPE_REDIS', 'redis');

/**
 * Модуль кеширования.
 *
 * Три бэкенда: Imaginaria\Cache\Backend\File, Memory, Redis.
 * Значения сериализуются на этом уровне (serialize/unserialize), теги
 * реализованы через ключи версий тегов (общие для всех бэкендов).
 *
 * Пример использования:
 * <pre>
 *    // Получает пользователя по его логину
 *    public function GetUserByLogin($sLogin) {
 *        if (false === ($oUser = $this->Cache_Get("user_login_{$sLogin}"))) {
 *            $oUser = $this->oMapper->GetUserByLogin($sLogin);
 *            $this->Cache_Set($oUser, "user_login_{$sLogin}", array(), 60*60*24*5);
 *        }
 *        return $oUser;
 *    }
 *
 *    // Обновляет пользователя в БД
 *    public function UpdateUser($oUser) {
 *        $this->Cache_Delete("user_login_{$oUser->getLogin()}");
 *        $this->Cache_Clean(CleanMode::MATCHING_TAG, array('user_update'));
 *        return $this->oMapper->UpdateUser($oUser);
 *    }
 * </pre>
 *
 * @package engine.modules
 * @since 1.0
 */
class ModuleCache extends Module
{
    /**
     * Объект бэкенда кеширования
     *
     * @var BackendInterface|null
     */
    protected $oBackendCache = null;
    /**
     * Используется кеширование или нет
     *
     * @var bool
     */
    protected $bUseCache;
    /**
     * Тип кеширования, прописан в глобальном конфиге config.php
     *
     * @var string
     */
    protected $sCacheType;
    /**
     * Префикс ключей кеша
     *
     * @var string
     */
    protected $sCachePrefix = '';
    /**
     * Статистика кеширования
     *
     * @var array
     */
    protected $aStats = array(
        'time' => 0,
        'count' => 0,
        'count_get' => 0,
        'count_set' => 0,
    );
    /**
     * Хранилище для кеша на время сессии
     * @see SetLife
     * @see GetLife
     *
     * @var array
     */
    protected $aStoreLife = array();
    /**
     * Префикс для "умного" кеширования
     * @see SmartSet
     * @see SmartGet
     *
     * @var string
     */
    protected $sPrefixSmartCache = 'for-smart-cache-';

    /**
     * Инициализируем нужный тип кеша
     *
     * @throws Exception
     */
    public function Init()
    {
        $this->bUseCache = (bool)Config::Get('sys.cache.use');
        $this->sCacheType = (string)Config::Get('sys.cache.type');
        $this->sCachePrefix = (string)Config::Get('sys.cache.prefix');

        if (!$this->bUseCache) {
            return;
        }

        $aFileConfig = array(
            'dir' => (string)Config::Get('sys.cache.dir'),
        );

        if ($this->sCacheType == SYS_CACHE_TYPE_FILE) {
            $this->oBackendCache = new FileBackend($aFileConfig);
        } elseif ($this->sCacheType == SYS_CACHE_TYPE_MEMORY) {
            $this->oBackendCache = new MemoryBackend();
        } elseif ($this->sCacheType == SYS_CACHE_TYPE_REDIS) {
            $oRedis = new RedisBackend((array)Config::Get('redis'));
            if ($oRedis->isAvailable()) {
                $this->oBackendCache = $oRedis;
            } else {
                /**
                 * Redis недоступен — фоллбэк на файловый кэш (в проде это tmpfs)
                 */
                $this->oBackendCache = new FileBackend($aFileConfig);
                $this->sCacheType = SYS_CACHE_TYPE_FILE;
            }
        } else {
            throw new Exception("Wrong type of caching: " . $this->sCacheType . " (file, memory, redis)");
        }

        if (!$this->oBackendCache->isAvailable()) {
            $this->bUseCache = false;
            $this->oBackendCache = null;
            return;
        }

        /**
         * Дабы не засорять место протухшим кешем, удаляем его в случайном порядке, например 1 из 50 раз
         */
        if (rand(1, 50) == 33) {
            $this->Clean(CleanMode::OLD);
        }
    }

    /**
     * Тип фактически используемого бэкенда (с учётом фоллбэка)
     *
     * @return string
     */
    public function GetBackendType()
    {
        return $this->sCacheType;
    }

    /**
     * Получить значение из кеша
     *
     * @param string|array $sName Имя ключа
     * @return mixed|bool
     */
    public function Get($sName)
    {
        if (!$this->bUseCache) {
            return false;
        }
        if (is_array($sName)) {
            return $this->multiGet($sName);
        }

        $fStart = microtime(true);
        $sRaw = $this->oBackendCache->get($this->valueKey($sName));
        $this->touchStats('get', $fStart);

        if ($sRaw === false) {
            return false;
        }

        $aEnvelope = @unserialize($sRaw);
        if (!is_array($aEnvelope) || !array_key_exists('data', $aEnvelope)) {
            return false;
        }

        if (!empty($aEnvelope['tags']) && is_array($aEnvelope['tags'])) {
            foreach ($aEnvelope['tags'] as $sTag => $sVersion) {
                if ($this->getTagVersion($sTag) !== $sVersion) {
                    return false;
                }
            }
        }

        return $aEnvelope['data'];
    }

    /**
     * Получения значения из "умного" кеша для борьбы с конкурирующими запросами
     * Если кеш "протух", и за ним обращаются много запросов, то только первый запрос вернет FALSE, остальные будут получать чуть устаревшие данные из временного кеша, пока их не обновит первый запрос
     *
     * @param string $sName    Имя ключа
     * @return bool|mixed
     */
    public function SmartGet($sName)
    {
        if (!$this->bUseCache) {
            return false;
        }

        /**
         * Если данных в основном кеше нет, то перекладываем их из временного
         */
        if (($data = $this->Get($sName)) === false) {
            $this->Set($this->Get($this->sPrefixSmartCache . $sName), $sName, array(), 60); // храним данные из временного в основном недолго
        }
        return $data;
    }

    /**
     * Поддержка мульти-запросов к кешу
     *
     * @param array $aName Имя ключа
     * @return bool|array
     */
    public function multiGet($aName)
    {
        if (count($aName) == 0) {
            return false;
        }

        $aData = array();
        foreach ($aName as $key => $sName) {
            if ((false !== ($data = $this->Get($sName)))) {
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
     * @param mixed  $data     Данные для хранения в кеше
     * @param string $sName    Имя ключа
     * @param array  $aTags    Список тегов, для возможности удалять сразу несколько кешей по тегу
     * @param int|bool $iTimeLife Время жизни кеша в секундах; false — значение по умолчанию (3600 сек)
     * @return bool
     */
    public function Set($data, $sName, $aTags = array(), $iTimeLife = false)
    {
        if (!$this->bUseCache) {
            return false;
        }

        $aTagVersions = array();
        if (is_array($aTags)) {
            foreach ($aTags as $sTag) {
                if (is_string($sTag) && $sTag !== '') {
                    $aTagVersions[$sTag] = $this->ensureTagVersion($sTag);
                }
            }
        }

        $sRaw = serialize(array(
            'tags' => $aTagVersions,
            'data' => $data,
        ));

        $fStart = microtime(true);
        $bResult = $this->oBackendCache->set($this->valueKey($sName), $sRaw, $this->resolveTtl($iTimeLife));
        $this->touchStats('set', $fStart);

        return $bResult;
    }

    /**
     * Устанавливаем значение в "умном" кеша для борьбы с конкурирующими запросами
     * Дополнительно сохраняет значение во временном кеше на чуть большее время
     *
     * @param mixed  $data     Данные для хранения в кеше
     * @param string $sName    Имя ключа
     * @param array  $aTags    Список тегов, для возможности удалять сразу несколько кешей по тегу
     * @param int    $iTimeLife Время жизни кеша в секундах
     * @return bool
     */
    public function SmartSet($data, $sName, $aTags = array(), $iTimeLife = false)
    {
        $this->Set($data, $this->sPrefixSmartCache . $sName, array(), $iTimeLife !== false ? $iTimeLife + 60 : false);
        return $this->Set($data, $sName, $aTags, $iTimeLife);
    }

    /**
     * Удаляет значение из кеша по ключу(имени)
     *
     * @param string $sName Имя ключа
     * @return bool
     */
    public function Delete($sName)
    {
        if (!$this->bUseCache) {
            return false;
        }
        return $this->oBackendCache->delete($this->valueKey($sName));
    }

    /**
     * Чистит кеши
     *
     * @param string $cMode Режим очистки кеша (см. Imaginaria\Cache\CleanMode)
     * @param array  $aTags Список тегов, актуально для режимов MATCHING_TAG / MATCHING_ANY_TAG
     * @return bool
     */
    public function Clean($cMode = CleanMode::ALL, $aTags = array())
    {
        if (!$this->bUseCache) {
            return false;
        }

        switch ($cMode) {
            case CleanMode::ALL:
                return $this->oBackendCache->cleanAll();
            case CleanMode::OLD:
                return $this->oBackendCache->cleanOld();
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
                        $this->oBackendCache->delete($this->tagKey($sTag));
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
    public function GetStats()
    {
        return $this->aStats;
    }

    /**
     * Сохраняет значение в кеше на время исполнения скрипта(сессии), некий аналог Registry
     *
     * @param mixed  $data  Данные для сохранения в кеше
     * @param string $sName Имя ключа
     */
    public function SetLife($data, $sName)
    {
        $this->aStoreLife[$sName] = $data;
    }

    /**
     * Получает значение из текущего кеша сессии
     *
     * @param string $sName Имя ключа
     * @return mixed
     */
    public function GetLife($sName)
    {
        if (key_exists($sName, $this->aStoreLife)) {
            return $this->aStoreLife[$sName];
        }
        return false;
    }

    /**
     * Ключ значения в бэкенде
     *
     * @param string $sName
     * @return string
     */
    protected function valueKey($sName)
    {
        return 'v:' . md5($this->sCachePrefix . $sName);
    }

    /**
     * Ключ версии тега в бэкенде
     *
     * @param string $sTag
     * @return string
     */
    protected function tagKey($sTag)
    {
        return 't:' . md5($this->sCachePrefix . 'tag:' . $sTag);
    }

    /**
     * Текущая версия тега (или false, если тега ещё нет)
     *
     * @param string $sTag
     * @return string|false
     */
    protected function getTagVersion($sTag)
    {
        return $this->oBackendCache->get($this->tagKey($sTag));
    }

    /**
     * Возвращает версию тега, создавая новую при отсутствии
     *
     * @param string $sTag
     * @return string
     */
    protected function ensureTagVersion($sTag)
    {
        $sKey = $this->tagKey($sTag);
        $sVersion = $this->oBackendCache->get($sKey);
        if ($sVersion === false || $sVersion === '') {
            $sVersion = bin2hex(random_bytes(8));
            $this->oBackendCache->set($sKey, $sVersion, null);
        }
        return $sVersion;
    }

    /**
     * TTL для записи: false — дефолт 3600 сек, null — бессрочно, int — секунды
     *
     * @param mixed $iTimeLife
     * @return int|null
     */
    protected function resolveTtl($iTimeLife)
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
    protected function touchStats($sMethod, $fStart)
    {
        $this->aStats['time'] += microtime(true) - $fStart;
        $this->aStats['count']++;
        if ($sMethod == 'get') {
            $this->aStats['count_get']++;
        }
        if ($sMethod == 'set') {
            $this->aStats['count_set']++;
        }
    }
}
