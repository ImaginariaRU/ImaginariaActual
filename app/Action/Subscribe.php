<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Core\Engine;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;
use Imaginaria\Core\Router;

use Imaginaria\Lang;
use Imaginaria\Message;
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
 * Экшен обработки подписок пользователей
 *
 * @package actions
 * @since 1.0
 */
class Subscribe extends Action
{
    /**
     * Текущий пользователь
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;

    /**
     * Инициализация
     *
     */
    public function Init()
    {
        $this->oUserCurrent = $this->User()->GetUserCurrent();
    }

    /**
     * Регистрация евентов
     *
     */
    protected function RegisterEvent()
    {
        $this->AddEventPreg('/^unsubscribe$/i', '/^\w{32}$/i', 'EventUnsubscribe');
        $this->AddEvent('ajax-subscribe-toggle', 'EventAjaxSubscribeToggle');
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */


    /**
     * Отписка от подписки
     */
    protected function EventUnsubscribe()
    {
        /**
         * Получаем подписку по ключу
         */
        if ($oSubscribe = $this->Subscribe()->GetSubscribeByKey($this->getParam(0)) and $oSubscribe->getStatus() == 1) {
            /**
             * Отписываем пользователя
             */
            $oSubscribe->setStatus(0);
            $oSubscribe->setDateRemove(date("Y-m-d H:i:s"));
            $this->Subscribe()->UpdateSubscribe($oSubscribe);

            Message::AddNotice(Lang::get('subscribe_change_ok'), null, true);
        }
        /**
         * Получаем URL для редиректа
         */
        if ((!$sUrl = $this->Subscribe()->GetUrlTarget($oSubscribe->getTargetType(), $oSubscribe->getTargetId()))) {
            $sUrl = Router::GetPath('index');
        }
        Router::Location($sUrl);
    }

    /**
     * Изменение состояния подписки
     */
    protected function EventAjaxSubscribeToggle()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Получаем емайл подписки и проверяем его на валидность
         */
        $sMail = getRequestStr('mail');
        if ($this->oUserCurrent) {
            $sMail = $this->oUserCurrent->getMail();
        }
        if (!func_check($sMail, 'mail')) {
            Message::AddError(Lang::get('registration_mail_error'), Lang::get('error'));
            return;
        }
        /**
         * Получаем тип объекта подписки
         */
        $sTargetType = getRequestStr('target_type');
        if (!$this->Subscribe()->IsAllowTargetType($sTargetType)) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        $sTargetId = getRequestStr('target_id') ? getRequestStr('target_id') : null;
        $iValue = getRequest('value') ? 1 : 0;

        $oSubscribe = null;
        /**
         * Есть ли доступ к подписке гостям?
         */
        if (!$this->oUserCurrent and !$this->Subscribe()->IsAllowTargetForGuest($sTargetType)) {
            Message::AddError(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Проверка объекта подписки
         */
        if (!$this->Subscribe()->CheckTarget($sTargetType, $sTargetId, $iValue)) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Если подписка еще не существовала, то создаем её
         */
        if ($oSubscribe = $this->Subscribe()->AddSubscribeSimple($sTargetType, $sTargetId, $sMail)) {
            $oSubscribe->setStatus($iValue);
            $this->Subscribe()->UpdateSubscribe($oSubscribe);
            Message::AddNotice(Lang::get('subscribe_change_ok'), Lang::get('attention'));
            return;
        }
        Message::AddError(Lang::get('system_error'), Lang::get('error'));
        return;
    }
}
