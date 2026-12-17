<?php

declare(strict_types=1);

namespace Imaginaria;

use Symfony\Component\Yaml\Yaml;

/**
 * Конфигурация приложения Imaginaria.
 *
 * Заменяет legacy ConfigSimple: древовидный массив с доступом по dot-path,
 * загрузка PHP/YAML/JSON, рекурсивный мерж слоёв, раскрытие ___placeholder___,
 * без eval(). Класс сохраняет совместимый API Config::Get/Set/... через
 * глобальный алиас Config (class_alias в конце файла).
 */
final class Config
{
    public const DEFAULT_CONFIG_INSTANCE = 'general';
    public const CONFIG_SEPARATOR = '.';

    /** @var array<string, self> */
    private static array $aInstance = array();

    /** @var array<string, mixed> */
    private array $aConfig = array();

    private static bool $bPluginDefaultsApplied = false;
    private static bool $bPluginsConfigured = false;
    private static string $sCacheStatus = 'none';

    private function __construct()
    {
    }

    /**
     * Возвращает инстанс конфига по имени.
     */
    public static function getInstance(string $sName = self::DEFAULT_CONFIG_INSTANCE): self
    {
        if (!isset(self::$aInstance[$sName])) {
            self::$aInstance[$sName] = new self();
        }
        return self::$aInstance[$sName];
    }

    /**
     * Загружает конфиг из файла: PHP (return array), YAML/YML, JSON.
     *
     * @param string $sFile
     * @param bool   $bRewrite true — заменить весь конфиг, false — смержить поверх
     * @param string $sInstance
     * @return bool|self
     */
    public static function LoadFromFile(string $sFile, bool $bRewrite = true, string $sInstance = self::DEFAULT_CONFIG_INSTANCE)
    {
        if (!is_file($sFile)) {
            return false;
        }

        $aConfig = self::parseFile($sFile);
        return self::Load($aConfig, $bRewrite, $sInstance);
    }

    /**
     * Читает файл конфига (PHP/YAML/JSON) и возвращает массив без изменения состояния Config.
     *
     * @return array<string, mixed>
     */
    public static function parseFile(string $sFile): array
    {
        if (!is_file($sFile)) {
            return array();
        }

        $sExt = strtolower(pathinfo($sFile, PATHINFO_EXTENSION));

        try {
            if ($sExt === 'yaml' || $sExt === 'yml') {
                $aConfig = Yaml::parseFile($sFile, Yaml::PARSE_CONSTANT);
            } elseif ($sExt === 'php') {
                $aConfig = include $sFile;
            } elseif ($sExt === 'json') {
                $sJson = file_get_contents($sFile);
                if ($sJson === false) {
                    return array();
                }
                $aConfig = json_decode($sJson, true, 512, JSON_THROW_ON_ERROR);
            } else {
                throw new \RuntimeException("Unsupported config format: .{$sExt}");
            }
        } catch (\Throwable $e) {
            throw new \RuntimeException("Unable to load config file '{$sFile}': " . $e->getMessage(), 0, $e);
        }

        if ($aConfig === null) {
            return array();
        }
        if (!is_array($aConfig)) {
            throw new \RuntimeException("Config file '{$sFile}' must return an array");
        }

        return $aConfig;
    }

    /**
     * Загружает конфиг из массива.
     *
     * @param array  $aConfig
     * @param bool   $bRewrite
     * @param string $sInstance
     * @return bool|self
     */
    public static function Load($aConfig, bool $bRewrite = true, string $sInstance = self::DEFAULT_CONFIG_INSTANCE)
    {
        if (!is_array($aConfig)) {
            return false;
        }
        self::getInstance($sInstance)->SetConfig($aConfig, $bRewrite);
        return self::getInstance($sInstance);
    }

    /**
     * Текущий конфиг инстанса как массив.
     */
    public function GetConfig(): array
    {
        return $this->aConfig;
    }

    /**
     * Устанавливает массив конфига.
     */
    public function SetConfig($aConfig = array(), $bRewrite = true): bool
    {
        if (!is_array($aConfig)) {
            $this->aConfig = array();
            return false;
        }

        if ($bRewrite) {
            $this->aConfig = $aConfig;
        } else {
            $this->aConfig = self::func_array_merge_assoc($this->aConfig, $aConfig);
        }

        return true;
    }

    /**
     * Получает значение по dot-path.
     *
     * @param string $sKey
     * @param string $sInstance
     * @return mixed
     */
    public static function Get($sKey = '', $sInstance = self::DEFAULT_CONFIG_INSTANCE)
    {
        $oConfig = self::getInstance((string)$sInstance);

        if ($sKey === '' || $sKey === null) {
            return $oConfig->GetConfig();
        }

        return $oConfig->GetValue((string)$sKey, (string)$sInstance);
    }

    /**
     * Получает значение по dot-path из текущего инстанса с раскрытием плейсхолдеров.
     *
     * @param string $sKey
     * @param string $sInstance
     * @return mixed
     */
    public function GetValue($sKey, $sInstance = self::DEFAULT_CONFIG_INSTANCE)
    {
        $bFound = false;
        $mValue = self::findPath($this->aConfig, (string)$sKey, $bFound);

        if (!$bFound) {
            return null;
        }

        return self::resolveValue($mValue, $this->aConfig, array());
    }

    /**
     * Устанавливает значение по dot-path.
     *
     * @param string $sKey
     * @param mixed  $value
     * @param string $sInstance
     * @return bool
     */
    public static function Set($sKey, $value, $sInstance = self::DEFAULT_CONFIG_INSTANCE): bool
    {
        $oConfig = self::getInstance((string)$sInstance);

        if (is_array($value) && isset($value['$root$']) && is_array($value['$root$'])) {
            $aRoot = $value['$root$'];
            unset($value['$root$']);
            foreach ($aRoot as $sRk => $mRv) {
                $mCurrent = self::isExist($sRk, $sInstance)
                    ? self::func_array_merge_assoc(self::Get($sRk, $sInstance), $mRv)
                    : $mRv;
                self::Set($sRk, $mCurrent, $sInstance);
            }
        }

        $aKeys = explode(self::CONFIG_SEPARATOR, (string)$sKey);
        $aRef =& $oConfig->aConfig;

        foreach ($aKeys as $sK) {
            if (!isset($aRef[$sK]) || !is_array($aRef[$sK])) {
                $aRef[$sK] = array();
            }
            $aRef =& $aRef[$sK];
        }

        $aRef = $value;
        unset($aRef);

        return true;
    }

    /**
     * Проверяет существование ключа по dot-path.
     *
     * @param string $sKey
     * @param string $sInstance
     * @return bool
     */
    public static function isExist($sKey, $sInstance = self::DEFAULT_CONFIG_INSTANCE): bool
    {
        if ($sKey === '' || $sKey === null) {
            return count(self::getInstance((string)$sInstance)->GetConfig()) > 0;
        }

        $bFound = false;
        self::findPath(self::getInstance((string)$sInstance)->aConfig, (string)$sKey, $bFound);

        return $bFound;
    }

    /**
     * Рекурсивно раскрывает плейсхолдеры вида ___path.root.server___.
     *
     * @param mixed  $mCfg
     * @param string $sInstance
     * @return mixed
     */
    public static function KeyReplace($mCfg, $sInstance = self::DEFAULT_CONFIG_INSTANCE)
    {
        $oConfig = self::getInstance((string)$sInstance);
        return self::resolveValue($mCfg, $oConfig->aConfig, array());
    }

    /**
     * Рекурсивно мержит ассоциативные массивы: значения из $aArr2 перекрывают $aArr1.
     * Списки (массивы с числовыми ключами) заменяются целиком, как в старом ConfigSimple.
     */
    public static function func_array_merge_assoc($aArr1, $aArr2)
    {
        $aRes = $aArr1;

        foreach ((array)$aArr2 as $k2 => $v2) {
            $bIsList = false;
            if (is_array($v2)) {
                foreach ($v2 as $k => $v) {
                    if (is_int($k)) {
                        $bIsList = true;
                        break;
                    }
                }
            }

            if (is_array($v2) && !$bIsList && isset($aArr1[$k2]) && is_array($aArr1[$k2])) {
                $aRes[$k2] = self::func_array_merge_assoc($aArr1[$k2], $v2);
            } else {
                $aRes[$k2] = $v2;
            }
        }

        return $aRes;
    }

    /**
     * Флаг: дефолты плагинов уже применены при сборке/загрузке снапшота конфига.
     */
    public static function setPluginDefaultsApplied(bool $bApplied): void
    {
        self::$bPluginDefaultsApplied = $bApplied;
    }

    public static function arePluginDefaultsApplied(): bool
    {
        return self::$bPluginDefaultsApplied;
    }

    /**
     * Флаг: побочные эффекты Plugin<Name>::Configure() уже применены в loader.
     */
    public static function setPluginsConfigured(bool $bConfigured): void
    {
        self::$bPluginsConfigured = $bConfigured;
    }

    public static function arePluginsConfigured(): bool
    {
        return self::$bPluginsConfigured;
    }

    /**
     * Статус Redis-кэша конфига: hit, rebuilt, fallback, disabled, none.
     */
    public static function setCacheStatus(string $sStatus): void
    {
        self::$sCacheStatus = $sStatus;
    }

    public static function getCacheStatus(): string
    {
        return self::$sCacheStatus;
    }

    /**
     * Поиск значения по dot-path в массиве.
     *
     * @param array  $aData
     * @param string $sPath
     * @param bool   $bFound
     * @return mixed
     */
    private static function findPath(array $aData, string $sPath, bool &$bFound)
    {
        $bFound = false;

        if ($sPath === '') {
            $bFound = true;
            return $aData;
        }

        $mCfg = $aData;
        foreach (explode(self::CONFIG_SEPARATOR, $sPath) as $sK) {
            if (!is_array($mCfg) || !array_key_exists($sK, $mCfg)) {
                return null;
            }
            $mCfg = $mCfg[$sK];
        }

        $bFound = true;
        return $mCfg;
    }

    /**
     * Раскрывает плейсхолдеры в строке/массиве с защитой от циклов.
     *
     * @param mixed $mValue
     * @param array $aData
     * @param array $aStack
     * @return mixed
     */
    private static function resolveValue($mValue, array $aData, array $aStack)
    {
        if (is_array($mValue)) {
            $aResult = array();
            foreach ($mValue as $k => $v) {
                $aResult[$k] = self::resolveValue($v, $aData, $aStack);
            }
            return $aResult;
        }

        if (!is_string($mValue) || strpos($mValue, '___') === false) {
            return $mValue;
        }

        return preg_replace_callback('~___([A-Za-z0-9_.]+)___~u', function (array $aMatch) use ($aData, $aStack) {
            $sKey = $aMatch[1];

            if (in_array($sKey, $aStack, true)) {
                return $aMatch[0];
            }

            $bFound = false;
            $mReplacement = self::findPath($aData, $sKey, $bFound);
            if (!$bFound || is_array($mReplacement)) {
                return $aMatch[0];
            }

            $aNextStack = $aStack;
            $aNextStack[] = $sKey;
            $mReplacement = self::resolveValue($mReplacement, $aData, $aNextStack);

            return is_scalar($mReplacement) || $mReplacement === null ? (string)$mReplacement : '';
        }, $mValue) ?? $mValue;
    }
}

if (!class_exists('Config', false)) {
    class_alias(Config::class, 'Config');
}
