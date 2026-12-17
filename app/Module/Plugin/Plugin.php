<?php

namespace Imaginaria\Module\Plugin;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\LS;
use Imaginaria\Core\Module;
use Imaginaria\Core\PluginRegistry;
use Imaginaria\Core\Router;
use SimpleXMLElement;
use Smarty;

use Imaginaria\Lang;
use Imaginaria\Message;
use Imaginaria\Cache\Cache;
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
 * Модуль управления плагинами
 *
 * @package engine.modules
 * @since 1.0
 */
class Plugin extends Module
{
    /**
     * Файл описания плагина
     *
     * @var string
     */
    const PLUGIN_XML_FILE = 'plugin.xml';
    /**
     * Путь к директории с плагинами
     *
     * @var string
     */
    protected $sPluginsDir;
    /**
     * Список плагинов
     *
     * @var array
     */
    protected $aPluginsList = array();
    /**
     * Список engine-rewrite`ов (модули, экшены, сущности, шаблоны)
     * Определяет типы объектов, которые может переопределить/унаследовать плагин
     *
     * @var array
     */
    protected $aDelegates = array(
        'module' => array(),
        'mapper' => array(),
        'action' => array(),
        'entity' => array(),
        'template' => array(),
        'block' => array(),
    );
    /**
     * Стек наследований
     *
     * @var array
     */
    protected $aInherits = array();

    /**
     * Инициализация модуля
     *
     */
    public function Init()
    {
        $this->sPluginsDir = Config::Get('path.root.server') . '/plugins/';
    }

    /**
     * Получает список информации о всех плагинах, загруженных в plugin-директорию
     *
     * @return array
     */
    public function GetList($aFilter = array())
    {
        if ($aPaths = glob($this->sPluginsDir . '*', GLOB_ONLYDIR)) {
            $aList = array_map('basename', $aPaths);
            $aActivePlugins = $this->GetActivePlugins();
            foreach ($aList as $sPlugin) {
                $this->aPluginsList[$sPlugin] = array(
                    'code' => $sPlugin,
                    'is_active' => in_array($sPlugin, $aActivePlugins)
                );

                /**
                 * Считываем данные из XML файла описания
                 */
                $sPluginXML = $this->sPluginsDir . $sPlugin . DIRECTORY_SEPARATOR . self::PLUGIN_XML_FILE;
                if ($oXml = @simplexml_load_file($sPluginXML)) {
                    /**
                     * Обрабатываем данные, считанные из XML-описания
                     */
                    $sLang = Lang::LANG;

                    $this->Xlang($oXml, 'name', $sLang);
                    $this->Xlang($oXml, 'author', $sLang);
                    $this->Xlang($oXml, 'description', $sLang);
                    $oXml->homepage = $this->Text()->Parser((string)$oXml->homepage);
                    $oXml->settings = preg_replace('/{([^}]+)}/', Router::GetPath('$1'), $oXml->settings);

                    $this->aPluginsList[$sPlugin]['property'] = $oXml;
                } else {
                    /**
                     * Если XML-файл описания отсутствует, или не является валидным XML,
                     * удаляем плагин из списка
                     */
                    unset($this->aPluginsList[$sPlugin]);
                }
            }
        }
        /**
         * Если нужно сортировать плагины
         */
        $function_rule_compare_property_name_data = function ($a, $b) {
            if ((string)$a['property']->name->data == (string)$b['property']->name->data) { return 0; }
            return  ((string)$a['property']->name->data < (string)$b['property']->name->data)
                    ? -1
                    : 1;
        };

        if (isset($aFilter['order'])) {
            if ($aFilter['order'] == 'name') {
                $aPlugins = $this->aPluginsList;
                uasort($aPlugins, $function_rule_compare_property_name_data);
                return $aPlugins;
            }
        }
        return $this->aPluginsList;
    }

    /**
     * Получает значение параметра из XML на основе языковой разметки
     *
     * @param SimpleXMLElement $oXml XML узел
     * @param string $sProperty Свойство, которое нужно вернуть
     * @param string $sLang Название языка
     */
    protected function Xlang($oXml, $sProperty, $sLang)
    {
        $sProperty = trim($sProperty);

        if (!count($data = $oXml->xpath("{$sProperty}/lang[@name='{$sLang}']"))) {
            $data = $oXml->xpath("{$sProperty}/lang[@name='default']");
        }
        $oXml->$sProperty->data = $this->Text()->Parser(trim((string)array_shift($data)));
    }

    /**
     * Переключает состояние плагина  активный/не активный
     *
     * @param string $sPlugin Название плагина(код)
     * @param string $sAction    Действие - activate/deactivate
     * @return null|bool
     */
    public function Toggle($sPlugin, $sAction)
    {
        $aPlugins = $this->GetList();
        if (!isset($aPlugins[$sPlugin])) return null;

        $sPluginName = func_camelize($sPlugin);

        switch ($sAction) {
            case 'activate':
            case 'deactivate':
                $sAction = ucfirst($sAction);

                $sClassName = PluginRegistry::hasRegistry()
                    ? PluginRegistry::loadPluginClass($sPlugin)
                    : null;
                if (!$sClassName) {
                    $sFile = "{$this->sPluginsDir}{$sPlugin}/Plugin{$sPluginName}.class.php";
                    if (is_file($sFile)) {
                        require_once($sFile);
                        $sClassName = "Plugin{$sPluginName}";
                        if (!class_exists($sClassName)) {
                            $sClassName = null;
                        }
                    }
                }
                if ($sClassName) {
                    $oPlugin = new $sClassName;

                    if ($sAction == 'Activate') {
                        /**
                         * Проверяем совместимость с версией LS
                         */
                        if (defined('LS_VERSION')
                            and version_compare(LS_VERSION, (string)$aPlugins[$sPlugin]['property']->requires->livestreet, '<')) {
                            Message::AddError(
                                Lang::get(
                                    'plugins_activation_version_error',
                                    array(
                                        'version' => $aPlugins[$sPlugin]['property']->requires->livestreet)
                                ),
                                Lang::get('error'),
                                true
                            );
                            return;
                        }
                        /**
                         * Проверяем наличие require-плагинов
                         */
                        if ($aPlugins[$sPlugin]['property']->requires->plugins) {
                            $aActivePlugins = $this->GetActivePlugins();
                            $iConflict = 0;
                            foreach ($aPlugins[$sPlugin]['property']->requires->plugins->children() as $sReqPlugin) {
                                if (!in_array($sReqPlugin, $aActivePlugins)) {
                                    $iConflict++;
                                    Message::AddError(
                                        Lang::get('plugins_activation_requires_error',
                                            array(
                                                'plugin' => func_camelize($sReqPlugin)
                                            )
                                        ),
                                        Lang::get('error'),
                                        true
                                    );
                                }
                            }
                            if ($iConflict) {
                                return;
                            }
                        }

                        /**
                         * Проверяем, не вступает ли данный плагин в конфликт с уже активированными
                         * (по поводу объявленных делегатов)
                         */
                        $aPluginDelegates = $oPlugin->GetDelegates();
                        $aPluginInherits = $oPlugin->GetInherits();
                        $iConflict = 0;
                        foreach ($this->aDelegates as $sGroup => $aReplaceList) {
                            $iCount = 0;
                            if (isset($aPluginDelegates[$sGroup])
                                and is_array($aPluginDelegates[$sGroup])
                                and $iCount = count($aOverlap = array_intersect_key($aReplaceList, $aPluginDelegates[$sGroup]))) {
                                $iConflict += $iCount;
                                foreach ($aOverlap as $sResource => $aConflict) {
                                    Message::AddError(
                                        Lang::get('plugins_activation_overlap', array(
                                            'resource' => $sResource,
                                            'delegate' => $aConflict['delegate'],
                                            'plugin' => $aConflict['sign']
                                        )),
                                        Lang::get('error'), true
                                    );
                                }
                            }
                            if (isset($aPluginInherits[$sGroup])
                                and is_array($aPluginInherits[$sGroup])
                                and $iCount = count($aOverlap = array_intersect_key($aReplaceList, $aPluginInherits[$sGroup]))) {
                                $iConflict += $iCount;
                                foreach ($aOverlap as $sResource => $aConflict) {
                                    Message::AddError(
                                        Lang::get('plugins_activation_overlap', array(
                                            'resource' => $sResource,
                                            'delegate' => $aConflict['delegate'],
                                            'plugin' => $aConflict['sign']
                                        )),
                                        Lang::get('error'), true
                                    );
                                }
                            }
                            if ($iCount) {
                                return;
                            }
                        }
                        /**
                         * Проверяем на конфликт с наследуемыми классами
                         */
                        $iConflict = 0;
                        foreach ($aPluginDelegates as $sGroup => $aReplaceList) {
                            foreach ($aReplaceList as $sResource => $aConflict) {
                                if (isset($this->aInherits[$sResource])) {
                                    $iConflict += count($this->aInherits[$sResource]['items']);
                                    foreach ($this->aInherits[$sResource]['items'] as $aItem) {
                                        Message::AddError(
                                            Lang::get('plugins_activation_overlap_inherit', array(
                                                'resource' => $sResource,
                                                'plugin' => $aItem['sign']
                                            )),
                                            Lang::get('error'), true
                                        );
                                    }
                                }
                            }
                        }
                        if ($iConflict) {
                            return;
                        }
                    }

                    $bResult = $oPlugin->$sAction();
                } else {
                    /**
                     * Исполняемый файл плагина не найден
                     */
                    Message::AddError(Lang::get('plugins_activation_file_not_found'), Lang::get('error'), true);
                    return;
                }

                if ($bResult) {
                    /**
                     * Переопределяем список активированных пользователем плагинов
                     */
                    $aActivePlugins = $this->GetActivePlugins();
                    if ($sAction == 'Activate') {
                        /**
                         * Вносим данные в файл об активации плагина
                         */
                        $aActivePlugins[] = $sPlugin;
                    } else {
                        /**
                         * Вносим данные в файл о деактивации плагина
                         */
                        $aIndex = array_keys($aActivePlugins, $sPlugin);
                        if (is_array($aIndex)) {
                            unset($aActivePlugins[array_shift($aIndex)]);
                        }
                    }
                    /**
                     * Сбрасываем весь кеш, т.к. могут быть закешированы унаследованые плагинами сущности
                     */
                    Cache::Clean();
                    if (!$this->SetActivePlugins($aActivePlugins)) {
                        Message::AddError(Lang::get('plugins_activation_file_write_error'), Lang::get('error'), true);
                        return;
                    }
                    /**
                     * Очищаем компиленые шаблоны от Smarty
                     */
                    $oSmarty = $this->Viewer()->GetSmartyObject();
                    $oSmarty->clearCompiledTemplate();
                }
                return $bResult;

            default:
                return null;
        }
    }

    /**
     * Возвращает список активированных плагинов в системе
     *
     * @return array
     */
    public function GetActivePlugins()
    {
        if (PluginRegistry::hasRegistry()) {
            return PluginRegistry::activeSlugs();
        }
        /**
         * Читаем данные из файла PLUGINS.DAT
         */
        $aPlugins = [];

        $activation_file = $this->sPluginsDir . Config::Get('sys.plugins.activation_file');
        if (is_readable($activation_file)) {
            $aPlugins = file($activation_file);

            $aPlugins = array_filter($aPlugins, static function($row){
                if (strpos($row, '#') === 0 || strpos($row, '//') === 0 || empty(trim($row))) {
                    return false;
                }
                return true;
            });

            $aPlugins = array_map(static function($row) {
                return trim($row);
            }, $aPlugins);

            $aPlugins = array_unique($aPlugins);
        }

        return $aPlugins;
    }

    /**
     * Записывает список активных плагинов в файл PLUGINS.DAT
     *
     * @param array|string $aPlugins Список плагинов
     * @return bool
     */
    public function SetActivePlugins($aPlugins)
    {
        if (!is_array($aPlugins)) $aPlugins = array($aPlugins);
        $aPlugins = array_values(array_unique(array_map('trim', $aPlugins)));
        if (PluginRegistry::hasRegistry()) {
            return PluginRegistry::setActive($aPlugins);
        }
        /**
         * Записываем данные в файл PLUGINS.DAT
         */
        if (@file_put_contents($this->sPluginsDir . Config::Get('sys.plugins.activation_file'), implode(PHP_EOL, $aPlugins)) !== false) {
            return true;
        }
        return false;
    }

    /**
     * Удаляет плагины с сервера
     *
     * @param array $aPlugins Список плагинов для удаления
     */
    public function Delete($aPlugins)
    {
        if (!is_array($aPlugins)) $aPlugins = array($aPlugins);

        $aActivePlugins = $this->GetActivePlugins();
        foreach ($aPlugins as $sPluginCode) {
            if (!is_string($sPluginCode)) continue;
            /**
             * Если плагин активен, деактивируем его
             */
            if (in_array($sPluginCode, $aActivePlugins)) $this->Toggle($sPluginCode, 'deactivate');

            /**
             * Удаляем директорию с плагином
             */
            func_rmdir($this->sPluginsDir . $sPluginCode);
        }
    }

    /**
     * Перенаправление вызовов на модули, экшены, сущности
     *
     * @param  string $sType
     * @param  string $sFrom
     * @param  string $sTo
     * @param  string $sSign
     */
    public function Delegate($sType, $sFrom, $sTo, $sSign = __CLASS__)
    {
        /**
         * Запрещаем неподписанные делегаты
         */
        if (!is_string($sSign) or !strlen($sSign)) return null;
        if (!in_array($sType, array_keys($this->aDelegates)) or !$sFrom or !$sTo) return null;

        $sFrom = \imaginaria_legacy_name(trim($sFrom));
        $sTo = \imaginaria_legacy_name(trim($sTo));
        $this->aDelegates[$sType][$sFrom] = array(
            'delegate' => $sTo,
            'sign' => $sSign
        );
    }

    /**
     * Добавляет в стек наследника класса
     *
     * @param string $sFrom
     * @param string $sTo
     * @param string $sSign
     */
    public function Inherit($sFrom, $sTo, $sSign = __CLASS__)
    {
        if (!is_string($sSign) or !strlen($sSign)) return null;
        if (!$sFrom or !$sTo) return null;

        $sFrom = \imaginaria_legacy_name(trim($sFrom));
        $sTo = \imaginaria_legacy_name(trim($sTo));
        $this->aInherits[$sFrom]['items'][] = array(
            'inherit' => $sTo,
            'sign' => $sSign
        );
        $this->aInherits[$sFrom]['position'] = count($this->aInherits[$sFrom]['items']) - 1;
    }

    /**
     * Получает следующего родителя у наследника.
     * ВНИМАНИЕ! Данный метод нужно вызвать только из __autoload()
     *
     * @param string $sFrom
     * @return string
     */
    public function GetParentInherit($sFrom)
    {
        $sFrom = \imaginaria_legacy_name($sFrom);
        if (!isset($this->aInherits[$sFrom]['items']) or count($this->aInherits[$sFrom]['items']) <= 1 or $this->aInherits[$sFrom]['position'] < 1) {
            return $sFrom;
        }
        $this->aInherits[$sFrom]['position']--;
        return $this->aInherits[$sFrom]['items'][$this->aInherits[$sFrom]['position']]['inherit'];
    }

    /**
     * Возвращает список наследуемых классов
     *
     * @param string $sFrom
     * @return null|array
     */
    public function GetInherits($sFrom)
    {
        $sFrom = \imaginaria_legacy_name(trim($sFrom));
        if (isset($this->aInherits[$sFrom])) {
            return $this->aInherits[$sFrom]['items'];
        }
        return null;
    }

    /**
     * Возвращает последнего наследника в цепочке
     *
     * @param $sFrom
     * @return null|string
     */
    public function GetLastInherit($sFrom)
    {
        $sFrom = \imaginaria_legacy_name(trim($sFrom));
        if (isset($this->aInherits[$sFrom])) {
            return $this->aInherits[$sFrom]['items'][count($this->aInherits[$sFrom]['items']) - 1];
        }
        return null;
    }

    /**
     * Возвращает делегат модуля, экшена, сущности.
     * Если делегат не определен, пытается найти наследника, иначе отдает переданный в качестве sender`a параметр
     *
     * @param  string $sType
     * @param  string $sFrom
     * @return string
     */
    protected function canonicalClassName($sClass)
    {
        $sClass = \imaginaria_legacy_name((string)$sClass);
        if (strpos(ltrim($sClass, '\\'), 'Imaginaria\\Plugins\\') === 0) {
            $sLegacy = PluginRegistry::legacyName($sClass);
            if ($sLegacy !== null) {
                return $sLegacy;
            }
        }
        return $sClass;
    }

    protected function isClassTypeCompatible($sType, $sClassName)
    {
        switch ($sType) {
            case 'module':
                return (bool)preg_match('/^(?:Plugin[^_]+_)?Module[A-Za-z0-9]+$/', (string)$sClassName);
            case 'mapper':
                return (bool)preg_match('/_Mapper[A-Za-z0-9]+$/', (string)$sClassName);
            case 'entity':
                return (bool)preg_match('/_Entity[A-Za-z0-9]+$/', (string)$sClassName);
            case 'action':
                return (bool)preg_match('/^(?:Plugin[^_]+_)?Action[A-Za-z0-9]+$/', (string)$sClassName);
            case 'block':
                return (bool)preg_match('/^(?:Plugin[^_]+_)?Block[A-Za-z0-9_]+$/', (string)$sClassName);
            case 'hook':
                return (bool)preg_match('/^(?:Plugin[^_]+_)?Hook[A-Za-z0-9_]+$/', (string)$sClassName);
            default:
                return true;
        }
    }

    public function GetDelegate($sType, $sFrom)
    {
        $sOriginal = (string)$sFrom;
        $bNamespaced = strpos(ltrim($sOriginal, '\\'), 'Imaginaria\\') === 0;
        $sFrom = \imaginaria_legacy_name($sOriginal);
        if ($bNamespaced) {
            $sForType = strpos(ltrim($sOriginal, '\\'), 'Imaginaria\\Plugins\\') === 0
                ? (PluginRegistry::legacyName($sOriginal) ?? $sFrom)
                : $sFrom;
            if (!$this->isClassTypeCompatible($sType, $sForType)) {
                return $sOriginal;
            }
        }
        if (isset($this->aDelegates[$sType][$sFrom]['delegate'])) {
            return $this->aDelegates[$sType][$sFrom]['delegate'];
        } elseif ($aInherit = $this->GetLastInherit($sFrom)) {
            return $aInherit['inherit'];
        }
        return $sFrom;
    }

    /**
     * @param string $sType
     * @param string $sFrom
     * @return array|null
     */
    public function GetDelegates($sType, $sFrom)
    {
        $sFrom = \imaginaria_legacy_name($sFrom);
        if (isset($this->aDelegates[$sType][$sFrom]['delegate'])) {
            return array($this->aDelegates[$sType][$sFrom]['delegate']);
        } else if ($aInherits = $this->GetInherits($sFrom)) {
            $aReturn = array();
            foreach (array_reverse($aInherits) as $v) {
                $aReturn[] = $v['inherit'];
            }
            return $aReturn;
        }
        return null;
    }

    /**
     * Возвращает цепочку делегатов
     *
     * @param string $sType
     * @param string $sTo
     * @return array
     */
    public function GetDelegationChain($sType, $sTo)
    {
        $sTo = \imaginaria_legacy_name($sTo);
        $sRootDelegater = $this->GetRootDelegater($sType, $sTo);
        return $this->collectAllDelegatesRecursive($sType, array($sRootDelegater));
    }

    /**
     * Возвращает делегируемый класс
     *
     * @param string $sType
     * @param string $sTo
     * @return string
     */
    public function GetRootDelegater($sType, $sTo)
    {
        $sTo = \imaginaria_legacy_name($sTo);
        $sItem = $sTo;
        $sItemDelegater = $this->GetDelegater($sType, $sTo);
        while (empty($sRootDelegater)) {
            if ($sItem == $sItemDelegater) {
                $sRootDelegater = $sItem;
            }
            $sItem = $sItemDelegater;
            $sItemDelegater = $this->GetDelegater($sType, $sItemDelegater);
        }
        return $sRootDelegater;
    }

    /**
     * Составляет цепочку делегатов
     *
     * @param string $sType
     * @param string $aDelegates
     * @return array
     */
    public function collectAllDelegatesRecursive($sType, $aDelegates)
    {
        foreach ($aDelegates as $sClass) {
            if ($aNewDelegates = $this->GetDelegates($sType, $sClass)) {
                $aDelegates = array_merge($this->collectAllDelegatesRecursive($sType, $aNewDelegates), $aDelegates);
            }
        }
        return $aDelegates;
    }

    /**
     * Возвращает делегирующий объект по имени делегата
     *
     * @param  string $sType Объект
     * @param  string $sTo Делегат
     * @return string
     */
    public function GetDelegater($sType, $sTo)
    {
        $sOriginal = (string)$sTo;
        $bNamespaced = strpos(ltrim($sOriginal, '\\'), 'Imaginaria\\') === 0;
        $sCheck = $bNamespaced
            ? (strpos(ltrim($sOriginal, '\\'), 'Imaginaria\\Plugins\\') === 0
                ? (PluginRegistry::legacyName($sOriginal) ?? \imaginaria_legacy_name($sOriginal))
                : \imaginaria_legacy_name($sOriginal))
            : \imaginaria_legacy_name($sOriginal);
        if ($bNamespaced && !$this->isClassTypeCompatible($sType, $sCheck)) {
            return $sOriginal;
        }
        $sTo = \imaginaria_legacy_name($sOriginal);
        $sCanonicalTo = $this->canonicalClassName($sOriginal);
        $aDelegateMapper = array();
        foreach ($this->aDelegates[$sType] as $kk => $vv) {
            if ($this->canonicalClassName($vv['delegate']) == $sCanonicalTo) {
                $aDelegateMapper[$kk] = $vv;
            }
        }
        if (is_array($aDelegateMapper) and count($aDelegateMapper)) {
            $aKeys = array_keys($aDelegateMapper);
            return array_shift($aKeys);
        }
        foreach ($this->aInherits as $k => $v) {
            $aInheritMapper = array();
            foreach ($v['items'] as $kk => $vv) {
                if ($this->canonicalClassName($vv['inherit']) == $sCanonicalTo) {
                    $aInheritMapper[$kk] = $vv;
                }
            }
            if (is_array($aInheritMapper) and count($aInheritMapper)) {
                return $k;
            }
        }
        return $sTo;
    }

    /**
     * Возвращает подпись делегата модуля, экшена, сущности.
     *
     * @param  string $sType
     * @param  string $sFrom
     * @return string|null
     */
    public function GetDelegateSign($sType, $sFrom)
    {
        $sFrom = \imaginaria_legacy_name($sFrom);
        if (isset($this->aDelegates[$sType][$sFrom]['sign'])) {
            return $this->aDelegates[$sType][$sFrom]['sign'];
        }
        if ($aInherit = $this->GetLastInherit($sFrom)) {
            return $aInherit['sign'];
        }
        return null;
    }

    /**
     * Возвращает true, если установлено правило делегирования
     * и класс является базовым в данном правиле
     *
     * @param  string $sType
     * @param  string $sFrom
     * @return bool
     */
    public function isDelegater($sType, $sFrom)
    {
        $sFrom = \imaginaria_legacy_name($sFrom);
        if (isset($this->aDelegates[$sType][$sFrom]['delegate'])) {
            return true;
        } elseif ($aInherit = $this->GetLastInherit($sFrom)) {
            return true;
        }
        return false;
    }

    /**
     * Возвращает true, если устано
     *
     * @param  string $sType
     * @param  string $sTo
     * @return bool
     */
    public function isDelegated($sType, $sTo)
    {
        $sTo = \imaginaria_legacy_name($sTo);
        /**
         * Фильтруем маппер делегатов/наследников
         * @var array
         */
        $aDelegateMapper = array();
        foreach ($this->aDelegates[$sType] as $kk => $vv) {
            if ($vv['delegate'] == $sTo) {
                $aDelegateMapper[$kk] = $vv;
            }
        }
        if (is_array($aDelegateMapper) and count($aDelegateMapper)) {
            return true;
        }
        foreach ($this->aInherits as $k => $v) {
            $aInheritMapper = array();
            foreach ($v['items'] as $kk => $vv) {
                if ($vv['inherit'] == $sTo) {
                    $aInheritMapper[$kk] = $vv;
                }
            }
            if (is_array($aInheritMapper) and count($aInheritMapper)) {
                return true;
            }
        }
        return false;
    }

    /**
     * Возвращает список объектов, доступных для делегирования
     *
     * @return array
     */
    public function GetDelegateObjectList()
    {
        return array_keys($this->aDelegates);
    }
}

