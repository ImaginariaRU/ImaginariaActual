<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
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
 * Экшен обработки регистрации
 *
 * @package actions
 * @since 1.0
 */
class Registration extends Action
{
    /**
     * Инициализация
     *
     */
    public function Init()
    {
        /**
         * Проверяем авторизован ли юзер
         */
        if ($this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('registration_is_authorization'), Lang::get('attention'));
            return Router::Action('error');
        }

        /**
         * Если включены инвайты то перенаправляем на страницу регистрации по инвайтам
         */
        if (!$this->User()->IsAuthorization() and Config::Get('general.reg.invite') and !in_array(Router::GetActionEvent(), array('invite', 'activate', 'confirm')) and !$this->CheckInviteRegister()) {
            return Router::Action('registration', 'invite');
        }
        $this->SetDefaultEvent('index');
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('registration'));
    }

    /**
     * Пытается ли юзер зарегистрироваться с помощью кода приглашения
     *
     * @return bool
     */
    protected function CheckInviteRegister()
    {
        if ($this->Session()->Get('invite_code')) {
            return true;
        }
        return false;
    }



    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Регистрируем евенты
     *
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
        $this->AddEvent('confirm', 'EventConfirm');
        $this->AddEvent('activate', 'EventActivate');
        $this->AddEvent('invite', 'EventInvite');
        $this->AddEvent('ajax-validate-fields', 'EventAjaxValidateFields');
        $this->AddEvent('ajax-registration', 'EventAjaxRegistration');
    }

    /**
     * Ajax валидация форму регистрации
     */
    protected function EventAjaxValidateFields()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Создаем объект пользователя и устанавливаем сценарий валидации
         */
        $oUser = Engine::GetEntity('ModuleUser_EntityUser');
        $oUser->_setValidateScenario('registration');
        /**
         * Пробегаем по переданным полям/значениям и валидируем их каждое в отдельности
         */
        $aFields = getRequest('fields');
        if (is_array($aFields)) {
            foreach ($aFields as $aField) {
                if (isset($aField['field']) and isset($aField['value'])) {
                    $this->Hook()->Run('registration_validate_field', array('aField' => &$aField));

                    $sField = $aField['field'];
                    $sValue = $aField['value'];
                    /**
                     * Список полей для валидации
                     */
                    switch ($sField) {
                        case 'login':
                            $oUser->setLogin($sValue);
                            break;
                        case 'mail':
                            $oUser->setMail($sValue);
                            break;
                        case 'captcha':
                            $oUser->setCaptcha($sValue);
                            break;
                        case 'password':
                            $oUser->setPassword($sValue);
                            break;
                        case 'password_confirm':
                            $oUser->setPasswordConfirm($sValue);
                            $oUser->setPassword(isset($aField['params']['password']) ? $aField['params']['password'] : null);
                            break;
                        default:
                            continue 2; // was 1
                    }
                    /**
                     * Валидируем поле
                     */
                    $oUser->_Validate(array($sField), false);
                }
            }
        }
        /**
         * Возникли ошибки?
         */
        if ($oUser->_hasValidateErrors()) {
            /**
             * Получаем ошибки
             */
            $this->Viewer()->AssignAjax('aErrors', $oUser->_getValidateErrors());
        }
    }

    /**
     * Обработка Ajax регистрации
     */
    protected function EventAjaxRegistration()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Создаем объект пользователя и устанавливаем сценарий валидации
         */
        $oUser = Engine::GetEntity('ModuleUser_EntityUser');
        $oUser->_setValidateScenario('registration');
        /**
         * Заполняем поля (данные)
         */
        $oUser->setLogin(getRequestStr('login'));
        $oUser->setMail(getRequestStr('mail'));
        $oUser->setPassword(getRequestStr('password'));
        $oUser->setPasswordConfirm(getRequestStr('password_confirm'));
        $oUser->setCaptcha(getRequestStr('captcha'));
        $oUser->setDateRegister(date("Y-m-d H:i:s"));
        $oUser->setIpRegister(func_getIp());
        /**
         * Если используется активация, то генерим код активации
         */
        if (Config::Get('general.reg.activation')) {
            $oUser->setActivate(0);
            $oUser->setActivateKey(md5(generateRandomString() . time()));
        } else {
            $oUser->setActivate(1);
            $oUser->setActivateKey(null);
        }
        $this->Hook()->Run('registration_validate_before', array('oUser' => $oUser));
        /**
         * Запускаем валидацию
         */
        if ($oUser->_Validate()) {
            /**
             * Ограничение количества регистраций с одного IP
             */
            $iIpLimit = (int)Config::Get('general.reg.ip_limit');
            if ($iIpLimit > 0) {
                $iIpPeriod = max(1, (int)(Config::Get('general.reg.ip_limit_period') ?: 3600));
                if ($this->User()->GetCountRegistrationsByIp($oUser->getIpRegister(), $iIpPeriod) >= $iIpLimit) {
                    Message::AddErrorSingle(Lang::get('registration_ip_limit_error'), Lang::get('error'));
                    return;
                }
            }
            $this->Hook()->Run('registration_validate_after', array('oUser' => $oUser));
            $oUser->setPassword(md5($oUser->getPassword()));
            if ($this->User()->Add($oUser)) {
                if ((int)$oUser->getActivate() === 1) {
                    $this->Blog()->EnsurePersonalBlog($oUser);
                }
                $this->Hook()->Run('registration_after', array('oUser' => $oUser));
                /**
                 * Убиваем каптчу
                 */
                unset($_SESSION['captcha_keystring']);
                /**
                 * Подписываем пользователя на дефолтные события в ленте активности
                 */
                $this->Stream_switchUserEventDefaultTypes($oUser->getId());
                /**
                 * Если юзер зарегистрировался по приглашению то обновляем инвайт
                 */
                if (Config::Get('general.reg.invite') and $oInvite = $this->User()->GetInviteByCode($this->GetInviteRegister())) {
                    $oInvite->setUserToId($oUser->getId());
                    $oInvite->setDateUsed(date("Y-m-d H:i:s"));
                    $oInvite->setUsed(1);
                    $this->User()->UpdateInvite($oInvite);
                }
                /**
                 * Если стоит регистрация с активацией то проводим её
                 */
                if (Config::Get('general.reg.activation')) {
                    /**
                     * Отправляем на мыло письмо о подтверждении регистрации
                     */
                    $this->Notify()->SendRegistrationActivate($oUser, getRequestStr('password'));
                    $this->Viewer()->AssignAjax('sUrlRedirect', Router::GetPath('registration') . 'confirm/');
                } else {
                    $this->Notify()->SendRegistration($oUser, getRequestStr('password'));
                    $oUser = $this->User()->GetUserById($oUser->getId());
                    /**
                     * Сразу авторизуем
                     */
                    $this->User()->Authorization($oUser, false);
                    $this->DropInviteRegister();
                    /**
                     * Определяем URL для редиректа после авторизации
                     */
                    $sUrl = Config::Get('module.user.redirect_after_registration');
                    if (getRequestStr('return-path')) {
                        $sUrl = getRequestStr('return-path');
                    }
                    $this->Viewer()->AssignAjax('sUrlRedirect', $sUrl ? $sUrl : Config::Get('path.root.web'));
                    Message::AddNoticeSingle(Lang::get('registration_ok'));
                }
            } else {
                Message::AddErrorSingle(Lang::get('system_error'));
                return;
            }
        } else {
            /**
             * Получаем ошибки
             */
            $this->Viewer()->AssignAjax('aErrors', $oUser->_getValidateErrors());
        }
    }

    /**
     * Вожвращает код приглашения из сессии
     *
     * @return string
     */
    protected function GetInviteRegister()
    {
        return $this->Session()->Get('invite_code');
    }

    /**
     * Удаляет код приглашения из сессии
     */
    protected function DropInviteRegister()
    {
        if (Config::Get('general.reg.invite')) {
            $this->Session()->Drop('invite_code');
        }
    }

    /**
     * Показывает страничку регистрации
     * Просто вывод шаблона
     */
    protected function EventIndex()
    {
    }

    /**
     * Обрабатывает активацию аккаунта
     */
    protected function EventActivate()
    {
        $bError = false;
        /**
         * Проверяет передан ли код активации
         */
        $sActivateKey = $this->GetParam(0);
        if (!func_check($sActivateKey, 'md5')) {
            $bError = true;
        }
        /**
         * Проверяет верный ли код активации
         */
        if (!($oUser = $this->User()->GetUserByActivateKey($sActivateKey))) {
            $bError = true;
        }
        /**
         *
         */
        if ($oUser and $oUser->getActivate()) {
            Message::AddErrorSingle(Lang::get('registration_activate_error_reactivate'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Если что то не то
         */
        if ($bError) {
            Message::AddErrorSingle(Lang::get('registration_activate_error_code'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Активируем
         */
        $oUser->setActivate(1);
        $oUser->setDateActivate(date("Y-m-d H:i:s"));
        /**
         * Сохраняем юзера
         */
        if ($this->User()->Update($oUser)) {
            $this->Blog()->EnsurePersonalBlog($oUser);
            $this->DropInviteRegister();
            $this->Viewer()->Assign('bRefreshToHome', true);
            $this->User()->Authorization($oUser, false);
            return;
        } else {
            Message::AddErrorSingle(Lang::get('system_error'));
            return Router::Action('error');
        }
    }

    /**
     * Обработка кода приглашения при включеном режиме инвайтов
     *
     */
    protected function EventInvite()
    {
        if (!Config::Get('general.reg.invite')) {
            return parent::EventNotFound();
        }
        /**
         * Обработка отправки формы с кодом приглашения
         */
        if (isPost('submit_invite')) {
            /**
             * проверяем код приглашения на валидность
             */
            if ($this->CheckInviteRegister()) {
                $sInviteId = $this->GetInviteRegister();
            } else {
                $sInviteId = getRequestStr('invite_code');
            }
            $oInvate = $this->User()->GetInviteByCode($sInviteId);
            if ($oInvate) {
                if (!$this->CheckInviteRegister()) {
                    $this->Session()->Set('invite_code', $oInvate->getCode());
                }
                return Router::Action('registration');
            } else {
                Message::AddError(Lang::get('registration_invite_code_error'), Lang::get('error'));
            }
        }
    }

    /**
     * Просто выводит шаблон для подтверждения регистрации
     *
     */
    protected function EventConfirm()
    {
    }
}
