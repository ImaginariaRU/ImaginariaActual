<?php

/**
 * Локализация сайта.
 *
 * Одноязычный сервис: один словарь (russian), без переключения языка,
 * без модуля и без магических вызовов через Engine.
 */
final class Lang
{
    /**
     * Единственный язык сайта
     */
    public const LANG = 'russian';

    /**
     * Список текстовок
     *
     * @var array<string, mixed>
     */
    private static array $messages = [];

    /**
     * Список ключей текстовок для вывода в JS
     *
     * @var array<int, string>
     */
    private static array $jsKeys = [];

    private static bool $booted = false;

    private function __construct()
    {
    }

    /**
     * Загружает словари: ядро, активные плагины, скин.
     * Вызывается один раз при инициализации Engine.
     */
    public static function boot(): void
    {
        if (self::$booted) {
            return;
        }
        self::$booted = true;
        self::$messages = [];

        $sServerPath = rtrim((string)Config::Get('path.root.server'), '/');

        self::addFile($sServerPath . '/templates/language/' . self::LANG . '.php');

        if (class_exists('Engine', false)) {
            $aPlugins = Engine::getInstance()->GetPlugins();
            if (is_array($aPlugins)) {
                foreach (array_keys($aPlugins) as $sPluginName) {
                    $aFiles = glob($sServerPath . '/plugins/' . $sPluginName . '/templates/language/' . self::LANG . '*.php');
                    if (is_array($aFiles)) {
                        foreach ($aFiles as $sFile) {
                            self::addPluginFile($sFile, $sPluginName);
                        }
                    }
                }
            }
        }

        self::addFile((string)Config::Get('path.smarty.template') . '/settings/language/' . self::LANG . '.php');
    }

    /**
     * Получает текстовку по её имени
     *
     * @param string $key      Имя текстовки (поддерживается точечный путь: plugin.name.key)
     * @param array  $replace  Список параметров для замены в текстовке (%%name%%)
     * @param bool   $delete   Удалять или нет параметры, которые не были заменены
     * @return mixed
     */
    public static function get($key, $replace = array(), $delete = true): mixed
    {
        $sKey = (string)$key;

        $value = self::lookup($sKey);
        if ($value === null) {
            /**
             * Плоский ключ из словаря плагина (исторически так работает aceadminpanel: adm_*)
             */
            $value = self::lookupPluginFlat($sKey);
        }
        if ($value === null) {
            return 'NOT_FOUND_LANG_TEXT';
        }
        return self::format($value, $replace, $delete);
    }

    /**
     * Как get(), но для ненайденного ключа возвращает его имя в верхнем регистре
     * (поведение прежнего aceadminpanel для шаблонов админки).
     *
     * @param string $key
     * @param array  $replace
     * @param bool   $delete
     * @return mixed
     */
    public static function find($key, $replace = array(), $delete = true): mixed
    {
        $value = self::get($key, $replace, $delete);
        if ($value === 'NOT_FOUND_LANG_TEXT') {
            return strtoupper((string)$key);
        }
        return $value;
    }

    /**
     * Поиск плоского ключа в словарях плагинов
     *
     * @param string $sKey
     * @return mixed|null
     */
    private static function lookupPluginFlat(string $sKey): mixed
    {
        if (!isset(self::$messages['plugin']) || !is_array(self::$messages['plugin'])) {
            return null;
        }
        foreach (self::$messages['plugin'] as $aPluginMessages) {
            if (is_array($aPluginMessages) && array_key_exists($sKey, $aPluginMessages)) {
                return $aPluginMessages[$sKey];
            }
        }
        return null;
    }

    /**
     * Все загруженные текстовки (для {$aLang.*} в шаблонах)
     *
     * @return array
     */
    public static function all(): array
    {
        return self::$messages;
    }

    /**
     * Добавляет текстовки верхнего уровня
     *
     * @param mixed $messages
     */
    public static function add($messages): void
    {
        if (is_array($messages)) {
            self::$messages = array_merge(self::$messages, $messages);
        }
    }

    /**
     * Добавляет текстовки из файла
     *
     * @param string $sFile
     */
    public static function addFile(string $sFile): void
    {
        if (is_file($sFile)) {
            self::add(include($sFile));
        }
    }

    /**
     * Добавляет ключ(и) текстовок для вывода в JS
     *
     * @param array|string $keys
     */
    public static function addJs($keys): void
    {
        if (!is_array($keys)) {
            $keys = array($keys);
        }
        self::$jsKeys = array_merge(self::$jsKeys, $keys);
    }

    /**
     * Текстовки для вывода в JS (aLangJs)
     *
     * @return array
     */
    public static function jsMessages(): array
    {
        $aResult = array();
        foreach (self::$jsKeys as $sName) {
            $aResult[$sName] = self::get($sName, array(), false);
        }
        return $aResult;
    }

    /**
     * Поиск значения по ключу (прямому или точечному пути)
     *
     * @param string $sKey
     * @return mixed|null
     */
    private static function lookup(string $sKey): mixed
    {
        if (strpos($sKey, '.') !== false) {
            $sLang = self::$messages;
            foreach (explode('.', $sKey) as $k) {
                if (!is_array($sLang) || !array_key_exists($k, $sLang)) {
                    return null;
                }
                $sLang = $sLang[$k];
            }
            return $sLang;
        }

        return array_key_exists($sKey, self::$messages) ? self::$messages[$sKey] : null;
    }

    /**
     * Подстановка %%var%% и чистка незаменённых параметров
     *
     * @param mixed $value
     * @param mixed $replace
     * @param mixed $delete
     * @return mixed
     */
    private static function format($value, $replace, $delete): mixed
    {
        if (is_array($replace) && count($replace) && is_string($value)) {
            $aReplacePairs = array();
            foreach ($replace as $sFrom => $sTo) {
                $aReplacePairs["%%{$sFrom}%%"] = $sTo;
            }
            $value = strtr($value, $aReplacePairs);
        }

        if (Config::Get('module.lang.delete_undefined') && $delete && is_string($value)) {
            $value = preg_replace("/\%\%[\S]+\%\%/U", '', $value);
        }

        return $value;
    }

    /**
     * Добавляет текстовки плагина в секцию plugin.<name>
     *
     * @param string $sFile
     * @param string $sPluginName
     */
    private static function addPluginFile(string $sFile, string $sPluginName): void
    {
        if (!is_file($sFile)) {
            return;
        }
        $aMessages = include($sFile);
        if (!is_array($aMessages)) {
            return;
        }
        if (isset(self::$messages['plugin'][$sPluginName]) && is_array(self::$messages['plugin'][$sPluginName])) {
            self::$messages['plugin'][$sPluginName] = array_merge(self::$messages['plugin'][$sPluginName], $aMessages);
        } else {
            self::$messages['plugin'][$sPluginName] = $aMessages;
        }
    }
}
