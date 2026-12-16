<?php

use Imaginaria\Lang;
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
 * Обрабатывает пользовательские ленты контента
 *
 * @package actions
 * @since 1.0
 */
class ActionUserfeed extends Action
{
    /**
     * Текущий пользователь
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent;

    /**
     * Инициализация
     *
     */
    public function Init()
    {
        /**
         * Доступ только у авторизованных пользователей
         */
        $this->oUserCurrent = $this->User_getUserCurrent();
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        $this->SetDefaultEvent('index');

        $this->Viewer()->Assign('sMenuItemSelect', 'feed');
    }

    /**
     * При завершении экшена загружаем в шаблон необходимые переменные
     *
     */
    public function EventShutdown()
    {
        /**
         * Подсчитываем новые топики
         */
        $iCountTopicsCollectiveNew = $this->Topic_GetCountTopicsCollectiveNew();
        $iCountTopicsPersonalNew = $this->Topic_GetCountTopicsPersonalNew();
        $iCountTopicsNew = $iCountTopicsCollectiveNew + $iCountTopicsPersonalNew;
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('iCountTopicsCollectiveNew', $iCountTopicsCollectiveNew);
        $this->Viewer()->Assign('iCountTopicsPersonalNew', $iCountTopicsPersonalNew);
        $this->Viewer()->Assign('iCountTopicsNew', $iCountTopicsNew);
    }

    /**
     * Регистрация евентов
     *
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
        $this->AddEvent('subscribe', 'EventSubscribe');
        $this->AddEvent('subscribeByLogin', 'EventSubscribeByLogin');
        $this->AddEvent('unsubscribe', 'EventUnSubscribe');
        $this->AddEvent('get_more', 'EventGetMore');
    }

    /**
     * Выводит ленту контента(топики) для пользователя
     *
     */
    protected function EventIndex()
    {
        /**
         * Получаем топики
         */
        $aTopics = $this->Userfeed_read($this->oUserCurrent->getId());
        /**
         * Вызов хуков
         */
        $this->Hook_Run('topics_list_show', array('aTopics' => $aTopics));
        $this->Viewer()->Assign('aTopics', $aTopics);
        if (count($aTopics)) {
            $this->Viewer()->Assign('iUserfeedLastId', end($aTopics)->getId());
        }
        if (count($aTopics) < Config::Get('module.userfeed.count_default')) {
            $this->Viewer()->Assign('bDisableGetMoreButton', true);
        } else {
            $this->Viewer()->Assign('bDisableGetMoreButton', false);
        }
        $this->SetTemplateAction('list');
    }

    /**
     * Подгрузка ленты топиков (замена постраничности)
     *
     */
    protected function EventGetMore()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Проверяем последний просмотренный ID топика
         */
        $iFromId = getRequestStr('last_id');
        if (!$iFromId) {
            $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Получаем топики
         */
        $aTopics = $this->Userfeed_read($this->oUserCurrent->getId(), null, $iFromId);
        /**
         * Вызов хуков
         */
        $this->Hook_Run('topics_list_show', array('aTopics' => $aTopics));
        /**
         * Загружаем данные в ajax ответ
         */
        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aTopics', $aTopics);
        $this->Viewer()->AssignAjax('result', $oViewer->Fetch('topic_list.tpl'));
        $this->Viewer()->AssignAjax('topics_count', count($aTopics));

        if (count($aTopics)) {
            $this->Viewer()->AssignAjax('iUserfeedLastId', end($aTopics)->getId());
        }
    }

    /**
     * Подписка на контент блога или пользователя
     *
     */
    protected function EventSubscribe()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Проверяем наличие ID блога или пользователя
         */
        if (!getRequest('id')) {
            $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
        }
        $sType = getRequestStr('type');
        $iType = null;
        /**
         * Определяем тип подписки
         */
        switch ($sType) {
            case 'blogs':
                $iType = ModuleUserfeed::SUBSCRIBE_TYPE_BLOG;
                /**
                 * Проверяем существование блога
                 */
                if (!$this->Blog_GetBlogById(getRequestStr('id'))) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                break;
            case 'users':
                $iType = ModuleUserfeed::SUBSCRIBE_TYPE_USER;
                /**
                 * Проверяем существование пользователя
                 */
                if (!$this->User_GetUserById(getRequestStr('id'))) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                if ($this->oUserCurrent->getId() == getRequestStr('id')) {
                    $this->Message()->AddError(Lang::get('userfeed_error_subscribe_to_yourself'), Lang::get('error'));
                    return;
                }
                break;
            default:
                $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                return;
        }
        /**
         * Подписываем
         */
        $this->Userfeed_subscribeUser($this->oUserCurrent->getId(), $iType, getRequestStr('id'));
        $this->Message()->AddNotice(Lang::get('userfeed_subscribes_updated'), Lang::get('attention'));
    }

    /**
     * Подписка на пользвователя по логину
     *
     */
    protected function EventSubscribeByLogin()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Передан ли логин
         */
        if (!getRequest('login') or !is_string(getRequest('login'))) {
            $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Проверяем существование прользователя
         */
        $oUser = $this->User_getUserByLogin(getRequestStr('login'));
        if (!$oUser) {
            $this->Message()->AddError(Lang::get('user_not_found', array('login' => htmlspecialchars(getRequestStr('login')))), Lang::get('error'));
            return;
        }
        /**
         * Не даем подписаться на самого себя
         */
        if ($this->oUserCurrent->getId() == $oUser->getId()) {
            $this->Message()->AddError(Lang::get('userfeed_error_subscribe_to_yourself'), Lang::get('error'));
            return;
        }
        /**
         * Подписываем
         */
        $this->Userfeed_subscribeUser($this->oUserCurrent->getId(), ModuleUserfeed::SUBSCRIBE_TYPE_USER, $oUser->getId());
        /**
         * Загружаем данные ajax ответ
         */
        $this->Viewer()->AssignAjax('uid', $oUser->getId());
        $this->Viewer()->AssignAjax('user_login', $oUser->getLogin());
        $this->Viewer()->AssignAjax('user_web_path', $oUser->getUserWebPath());
        $this->Viewer()->AssignAjax('user_avatar_48', $oUser->getProfileAvatarPath(48));
        $this->Viewer()->AssignAjax('lang_error_msg', Lang::get('userfeed_subscribes_already_subscribed'));
        $this->Viewer()->AssignAjax('lang_error_title', Lang::get('error'));
        $this->Message()->AddNotice(Lang::get('userfeed_subscribes_updated'), Lang::get('attention'));
    }

    /**
     * Отписка от блога или пользователя
     *
     */
    protected function EventUnsubscribe()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        if (!getRequest('id')) {
            $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        $sType = getRequestStr('type');
        $iType = null;
        /**
         * Определяем от чего отписываемся
         */
        switch ($sType) {
            case 'blogs':
                $iType = ModuleUserfeed::SUBSCRIBE_TYPE_BLOG;
                break;
            case 'users':
                $iType = ModuleUserfeed::SUBSCRIBE_TYPE_USER;
                break;
            default:
                $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                return;
        }
        /**
         * Отписываем пользователя
         */
        $this->Userfeed_unsubscribeUser($this->oUserCurrent->getId(), $iType, getRequestStr('id'));
        $this->Message()->AddNotice(Lang::get('userfeed_subscribes_updated'), Lang::get('attention'));
    }
}