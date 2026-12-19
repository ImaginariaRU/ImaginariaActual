<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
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
 * Обрабатывые авторизацию
 *
 * @package actions
 * @since 1.0
 */
class Login extends Action
{
    /**
     * Инициализация
     *
     */
    public function Init()
    {
        /**
         * Устанавливаем дефолтный евент
         */
        $this->SetDefaultEvent('index');
        /**
         * Отключаем отображение статистики выполнения
         */
        Router::SetIsShowStats(false);
    }

    /**
     * Регистрируем евенты
     *
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventLogin');
        $this->AddEvent('exit', 'EventExit');
        $this->AddEvent('reminder', 'EventReminder');
        $this->AddEvent('reactivation', 'EventReactivation');

        $this->AddEvent('ajax-login', 'EventAjaxLogin');
        $this->AddEvent('ajax-reminder', 'EventAjaxReminder');
        $this->AddEvent('ajax-reactivation', 'EventAjaxReactivation');
    }

    /**
     * Ajax авторизация
     */
    protected function EventAjaxLogin()
    {
        /**
         * Устанвливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Логин и пароль являются строками?
         */
        if (!is_string(getRequest('login')) or !is_string(getRequest('password'))) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Проверяем есть ли такой юзер по логину
         */
        if ((func_check(getRequest('login'), 'mail') and $oUser = $this->User()->GetUserByMail(getRequest('login'))) or $oUser = $this->User()->GetUserByLogin(getRequest('login'))) {
            /**
             * Сверяем хеши паролей и проверяем активен ли юзер
             */

            if ($oUser->getPassword() == func_encrypt(getRequest('password'))) {
                if (!$oUser->getActivate()) {
                    Message::AddErrorSingle(Lang::get('user_not_activated', array('reactivation_path' => Router::GetPath('login') . 'reactivation')));
                    return;
                }
                if (!$oUser->isAdministrator() && ($aBan = $this->Admin()->GetUserBan($oUser->getId()))) {
                    $sBanText = !empty($aBan['banunlim'])
                        ? Lang::get('admin_ban_denied_unlim')
                        : Lang::get('admin_ban_denied_until', array('date' => $aBan['banline']));
                    Message::AddErrorSingle($sBanText, Lang::get('admin_ban_denied_title'));
                    return;
                }
                $bRemember = getRequest('remember', false) ? true : false;
                /**
                 * Авторизуем
                 */
                $this->User()->Authorization($oUser, $bRemember);
                /**
                 * Определяем редирект
                 */
                $sUrl = Config::Get('module.user.redirect_after_login');
                if (getRequestStr('return-path')) {
                    $sUrl = getRequestStr('return-path');
                }
                $this->Viewer()->AssignAjax('sUrlRedirect', $sUrl ? $sUrl : Config::Get('path.root.web'));
                return;
            }
        }
        Message::AddErrorSingle(Lang::get('user_login_bad'));
    }

    /**
     * Повторный запрос активации
     */
    protected function EventReactivation()
    {
        if ($this->User()->GetUserCurrent()) {
            Router::Location(Config::Get('path.root.web') . '/');
        }

        $this->Viewer()->AddHtmlTitle(Lang::get('reactivation'));
    }

    /**
     *  Ajax повторной активации
     */
    protected function EventAjaxReactivation()
    {
        $this->Viewer()->SetResponseAjax('json');

        if ((func_check(getRequestStr('mail'), 'mail') and $oUser = $this->User()->GetUserByMail(getRequestStr('mail')))) {
            if ($oUser->getActivate()) {
                Message::AddErrorSingle(Lang::get('registration_activate_error_reactivate'));
                return;
            } else {
                $oUser->setActivateKey(md5(generateRandomString() . time()));
                if ($this->User()->Update($oUser)) {
                    Message::AddNotice(Lang::get('reactivation_send_link'));
                    $this->Notify()->SendReactivationCode($oUser);
                    return;
                }
            }
        }

        Message::AddErrorSingle(Lang::get('password_reminder_bad_email'));
    }

    /**
     * Обрабатываем процесс залогинивания
     * По факту только отображение шаблона, дальше вступает в дело Ajax
     *
     */
    protected function EventLogin()
    {
        /**
         * Если уже авторизирован
         */
        if ($this->User()->GetUserCurrent()) {
            Router::Location(Config::Get('path.root.web') . '/');
        }
        $this->Viewer()->AddHtmlTitle(Lang::get('login'));
    }

    /**
     * Обрабатываем процесс разлогинивания
     *
     */
    protected function EventExit()
    {
        $this->Security()->ValidateSendForm();
        $this->User()->Logout();
        $this->Viewer()->Assign('bRefreshToHome', true);
    }

    /**
     * Ajax запрос на восстановление пароля
     */
    protected function EventAjaxReminder()
    {
        /**
         * Устанвливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь с таким емайлом существует?
         */
        if ((func_check(getRequestStr('mail'), 'mail') and $oUser = $this->User()->GetUserByMail(getRequestStr('mail')))) {
            /**
             * Формируем и отправляем ссылку на смену пароля
             */
            $oReminder = Engine::GetEntity('User_Reminder');
            $oReminder->setCode(generateRandomString(32));
            $oReminder->setDateAdd(date("Y-m-d H:i:s"));
            $oReminder->setDateExpire(date("Y-m-d H:i:s", time() + 60 * 60 * 24 * 7));
            $oReminder->setDateUsed(null);
            $oReminder->setIsUsed(0);
            $oReminder->setUserId($oUser->getId());
            if ($this->User()->AddReminder($oReminder)) {
                Message::AddNotice(Lang::get('password_reminder_send_link'));
                $this->Notify()->SendReminderCode($oUser, $oReminder);
                return;
            }
        }
        Message::AddError(Lang::get('password_reminder_bad_email'), Lang::get('error'));
    }

    /**
     * Обработка напоминания пароля, подтверждение смены пароля
     *
     */
    protected function EventReminder()
    {
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('password_reminder'));
        /**
         * Проверка кода на восстановление пароля и генерация нового пароля
         */
        if (func_check($this->GetParam(0), 'md5')) {
            /**
             * Проверка кода подтверждения
             */
            if ($oReminder = $this->User()->GetReminderByCode($this->GetParam(0))) {
                if (!$oReminder->getIsUsed() and strtotime($oReminder->getDateExpire()) > time() and $oUser = $this->User()->GetUserById($oReminder->getUserId())) {
                    $sNewPassword = generateRandomString(7);
                    $oUser->setPassword(func_encrypt($sNewPassword));
                    if ($this->User()->Update($oUser)) {
                        $oReminder->setDateUsed(date("Y-m-d H:i:s"));
                        $oReminder->setIsUsed(1);
                        $this->User()->UpdateReminder($oReminder);
                        $this->Notify()->SendReminderPassword($oUser, $sNewPassword);
                        $this->SetTemplateAction('reminder_confirm');
                        return;
                    }
                }
            }
            Message::AddErrorSingle(Lang::get('password_reminder_bad_code'), Lang::get('error'));
            return Router::Action('error');
        }
    }
}
