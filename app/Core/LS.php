<?php

namespace Imaginaria\Core;

use Imaginaria\Module\User\User as ModuleUser;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

/**
 * Короткий алиас для вызова основных методов движка
 *
 * @package engine
 * @since 1.0
 */
class LS extends LsObject
{

    static protected $oInstance = null;

    static public function getInstance()
    {
        if (isset(self::$oInstance) and (self::$oInstance instanceof self)) {
            return self::$oInstance;
        } else {
            self::$oInstance = new self();
            return self::$oInstance;
        }
    }

    /**
     * Возвращает объект сущности
     * @see Engine::GetEntity
     *
     * @param string $sName    Название сущности
     * @param array $aParams Параметры для передачи в конструктор
     * @return Entity
     */
    static public function Ent($sName, $aParams = array())
    {
        return Engine::GetEntity($sName, $aParams);
    }

    /**
     * Возвращает объект маппера
     * @see Engine::GetMapper
     *
     * @param string $sClassName Класс модуля маппера
     * @param string|null $sName Имя маппера
     * @param \DbSimple\Adapter\Mysqli|null $oConnect Объект коннекта к БД
     * @return mixed
     */
    static public function Mpr($sClassName, $sName = null, $oConnect = null)
    {
        return Engine::GetMapper($sClassName, $sName, $oConnect);
    }

    /**
     * Возвращает true если текущий пользователь администратор
     * @see ModuleUser::GetUserCurrent
     * @see ModuleUser_EntityUser::isAdministrator
     *
     * @return bool
     */
    static public function Adm()
    {
        return self::CurUsr() && self::CurUsr()->isAdministrator();
    }

    /**
     * Возвращает текущего авторизованного пользователя
     * @see ModuleUser::GetUserCurrent
     *
     * @return ModuleUser_EntityUser
     */
    static public function CurUsr()
    {
        return self::E()->GetModuleObject('User')->GetUserCurrent();
    }

    /**
     * Возвращает ядро
     * @see Engine::GetInstance
     *
     * @return Engine
     */
    static public function E()
    {
        return Engine::GetInstance();
    }

    /**
     * Статический вызов метода модуля для PHP >= 5.3
     * Например <pre>LS::Module_Method()</pre>
     *
     * @static
     * @param string $sName    Полное название метода, например <pre>Module_Method</pre>
     * @param array $aArgs Список аргуметов метода
     * @return mixed
     */
    public static function __callStatic($sName, $aArgs = array())
    {
        return call_user_func_array(array(self::E(), $sName), $aArgs);
    }

    /**
     * Вызов метода модуля
     * Например <pre>$LS->Module_Method()</pre>
     *
     * @param string $sName    Полное название метода, например <pre>Module_Method</pre>
     * @param array $aArgs Список аргуметов метода
     * @return mixed
     */
    public function __call($sName, $aArgs = array())
    {
        return call_user_func_array(array(self::E(), $sName), $aArgs);
    }
}
