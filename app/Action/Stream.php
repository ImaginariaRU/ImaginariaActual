<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Action\Stream as ActionStream;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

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
 * Экшен обработки ленты активности
 *
 * @package actions
 * @since 1.0
 */
class Stream extends Action
{
    /**
     * Текущий пользователь
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent;
    /**
     * Какое меню активно
     *
     * @var string
     */
    protected $sMenuItemSelect = 'user';

    /**
     * Инициализация
     *
     */
    public function Init()
    {
        /**
         * Личная лента доступна только для авторизованных, для гостей показываем общую ленту
         */
        $this->oUserCurrent = $this->User_getUserCurrent();
        if ($this->oUserCurrent) {
            $this->SetDefaultEvent('user');
        } else {
            $this->SetDefaultEvent('all');
        }
        $this->Viewer()->Assign('aStreamEventTypes', $this->Stream_getEventTypes());

        $this->Viewer()->Assign('sMenuHeadItemSelect', 'stream');
        /**
         * Загружаем в шаблон JS текстовки
         */
        Lang::addJs(array(
            'stream_subscribes_already_subscribed', 'error'
        ));
    }

    /**
     * Выполняется при завершении работы экшена
     *
     */
    public function EventShutdown()
    {
        /**
         * Загружаем в шаблон необходимые переменные
         */
        $this->Viewer()->Assign('sMenuItemSelect', $this->sMenuItemSelect);
    }

    /**
     * Регистрация евентов
     *
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('user', 'EventUser');
        $this->AddEvent('all', 'EventAll');
        $this->AddEvent('subscribe', 'EventSubscribe');
        $this->AddEvent('subscribeByLogin', 'EventSubscribeByLogin');
        $this->AddEvent('unsubscribe', 'EventUnSubscribe');
        $this->AddEvent('switchEventType', 'EventSwitchEventType');
        $this->AddEvent('get_more', 'EventGetMore');
        $this->AddEvent('get_more_user', 'EventGetMoreUser');
        $this->AddEvent('get_more_all', 'EventGetMoreAll');
    }

    /**
     * Список событий в ленте активности пользователя
     *
     */
    protected function EventUser()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        $this->Viewer()->AddBlock('right', 'streamConfig');
        /**
         * Читаем события
         */
        $aEvents = $this->Stream()->Read();
        $this->Viewer()->Assign('bDisableGetMoreButton', $this->Stream()->GetCountByReaderId($this->oUserCurrent->getId()) < Config::Get('module.stream.count_default'));
        $this->Viewer()->Assign('aStreamEvents', $aEvents);
        if (count($aEvents)) {
            $oEvenLast = end($aEvents);
            $this->Viewer()->Assign('iStreamLastId', $oEvenLast->getId());
        }
    }

    /**
     * Список событий в общей ленте активности сайта
     *
     */
    protected function EventAll()
    {
        $this->sMenuItemSelect = 'all';
        /**
         * Читаем события
         */
        $aEvents = $this->Stream()->ReadAll();
        $this->Viewer()->Assign('bDisableGetMoreButton', $this->Stream()->GetCountAll() < Config::Get('module.stream.count_default'));
        $this->Viewer()->Assign('aStreamEvents', $aEvents);
        if (count($aEvents)) {
            $oEvenLast = end($aEvents);
            $this->Viewer()->Assign('iStreamLastId', $oEvenLast->getId());
        }
    }

    /**
     * Активаци/деактивация типа события
     *
     */
    protected function EventSwitchEventType()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        if (!getRequest('type')) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
        }
        /**
         * Активируем/деактивируем тип
         */
        $this->Stream_switchUserEventType($this->oUserCurrent->getId(), getRequestStr('type'));
        Message::AddNotice(Lang::get('stream_subscribes_updated'), Lang::get('attention'));
    }

    /**
     * Погрузка событий (замена постраничности)
     *
     */
    protected function EventGetMore()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        /**
         * Необходимо передать последний просмотренный ID событий
         */
        $iFromId = getRequestStr('last_id');
        if (!$iFromId) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Получаем события
         */
        $aEvents = $this->Stream()->Read(null, $iFromId);

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aStreamEvents', $aEvents);
        $oViewer->Assign('sDateLast', getRequestStr('date_last'));
        if (count($aEvents)) {
            $oEvenLast = end($aEvents);
            $this->Viewer()->AssignAjax('iStreamLastId', $oEvenLast->getId());
        }
        /**
         * Возвращаем данные в ajax ответе
         */
        $this->Viewer()->AssignAjax('result', $oViewer->Fetch('actions/ActionStream/events.tpl'));
        $this->Viewer()->AssignAjax('events_count', count($aEvents));
    }

    /**
     * Погрузка событий для всего сайта
     *
     */
    protected function EventGetMoreAll()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        /**
         * Необходимо передать последний просмотренный ID событий
         */
        $iFromId = getRequestStr('last_id');
        if (!$iFromId) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Получаем события
         */
        $aEvents = $this->Stream()->ReadAll(null, $iFromId);

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aStreamEvents', $aEvents);
        $oViewer->Assign('sDateLast', getRequestStr('date_last'));
        if (count($aEvents)) {
            $oEvenLast = end($aEvents);
            $this->Viewer()->AssignAjax('iStreamLastId', $oEvenLast->getId());
        }
        /**
         * Возвращаем данные в ajax ответе
         */
        $this->Viewer()->AssignAjax('result', $oViewer->Fetch('actions/ActionStream/events.tpl'));
        $this->Viewer()->AssignAjax('events_count', count($aEvents));
    }

    /**
     * Подгрузка событий для пользователя
     *
     */
    protected function EventGetMoreUser()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        /**
         * Необходимо передать последний просмотренный ID событий
         */
        $iFromId = getRequestStr('last_id');
        if (!$iFromId) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        if (!($oUser = $this->User()->GetUserById(getRequestStr('user_id')))) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Получаем события
         */
        $aEvents = $this->Stream()->ReadByUserId($oUser->getId(), null, $iFromId);

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aStreamEvents', $aEvents);
        $oViewer->Assign('sDateLast', getRequestStr('date_last'));
        if (count($aEvents)) {
            $oEvenLast = end($aEvents);
            $this->Viewer()->AssignAjax('iStreamLastId', $oEvenLast->getId());
        }
        /**
         * Возвращаем данные в ajax ответе
         */
        $this->Viewer()->AssignAjax('result', $oViewer->Fetch('actions/ActionStream/events.tpl'));
        $this->Viewer()->AssignAjax('events_count', count($aEvents));
    }

    /**
     * Подписка на пользователя по ID
     *
     */
    protected function EventSubscribe()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        /**
         * Проверяем существование пользователя
         */
        if (!$this->User_getUserById(getRequestStr('id'))) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
        }
        if ($this->oUserCurrent->getId() == getRequestStr('id')) {
            Message::AddError(Lang::get('stream_error_subscribe_to_yourself'), Lang::get('error'));
            return;
        }
        /**
         * Подписываем на пользователя
         */
        $this->Stream_subscribeUser($this->oUserCurrent->getId(), getRequestStr('id'));
        Message::AddNotice(Lang::get('stream_subscribes_updated'), Lang::get('attention'));
    }

    /**
     * Подписка на пользователя по логину
     *
     */
    protected function EventSubscribeByLogin()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        if (!getRequest('login') or !is_string(getRequest('login'))) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Проверяем существование пользователя
         */
        $oUser = $this->User_getUserByLogin(getRequestStr('login'));
        if (!$oUser) {
            Message::AddError(Lang::get('user_not_found', array('login' => htmlspecialchars(getRequestStr('login')))), Lang::get('error'));
            return;
        }
        if ($this->oUserCurrent->getId() == $oUser->getId()) {
            Message::AddError(Lang::get('stream_error_subscribe_to_yourself'), Lang::get('error'));
            return;
        }
        /**
         * Подписываем на пользователя
         */
        $this->Stream_subscribeUser($this->oUserCurrent->getId(), $oUser->getId());
        $this->Viewer()->AssignAjax('uid', $oUser->getId());
        $this->Viewer()->AssignAjax('user_login', $oUser->getLogin());
        $this->Viewer()->AssignAjax('user_web_path', $oUser->getUserWebPath());
        $this->Viewer()->AssignAjax('user_avatar_48', $oUser->getProfileAvatarPath(48));
        Message::AddNotice(Lang::get('userfeed_subscribes_updated'), Lang::get('attention'));
    }

    /**
     * Отписка от пользователя
     *
     */
    protected function EventUnsubscribe()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            parent::EventNotFound();
        }
        /**
         * Пользователь с таким ID существует?
         */
        if (!$this->User_getUserById(getRequestStr('id'))) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
        }
        /**
         * Отписываем
         */
        $this->Stream_unsubscribeUser($this->oUserCurrent->getId(), getRequestStr('id'));
        Message::AddNotice(Lang::get('stream_subscribes_updated'), Lang::get('attention'));
    }
}