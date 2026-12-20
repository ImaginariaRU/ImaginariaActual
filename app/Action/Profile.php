<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Action\Profile as ActionProfile;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
use Imaginaria\Module\Blog\Blog as ModuleBlog;
use Imaginaria\Module\User\User as ModuleUser;
use Imaginaria\Module\User\Entity\Note as ModuleUser_EntityNote;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;
use Imaginaria\Module\Viewer\Viewer as ModuleViewer;
use Imaginaria\Core\Router;

use Imaginaria\Lang;
use Imaginaria\Message;

/**
 * Экшен обработки профайла юзера, т.е. УРЛ вида /profile/login/
 *
 * @package actions
 * @since 1.0
 */
class Profile extends Action
{
    /**
     * Объект юзера чей профиль мы смотрим
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserProfile;
    /**
     * Главное меню
     *
     * @var string
     */
    protected $sMenuHeadItemSelect = 'people';
    /**
     * Субменю
     *
     * @var string
     */
    protected $sMenuSubItemSelect = '';
    /**
     * Текущий пользователь
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent;

    /**
     * Инициализация
     */
    public function Init()
    {
        $this->oUserCurrent = $this->User()->GetUserCurrent();
    }

    /**
     * Отображение стены пользователя
     */
    public function EventWall()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Получаем записи стены
         */
        $aWall = $this->Wall()->GetWall(array('wall_user_id' => $this->oUserProfile->getId(), 'pid' => null), array('id' => 'desc'), 1, Config::Get('module.wall.per_page'));
        $this->Viewer()->Assign('aWall', $aWall['collection']);
        $this->Viewer()->Assign('iCountWall', $aWall['count']);
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('wall');
    }

    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Проверка корректности профиля
     */
    protected function CheckUserProfile()
    {
        /**
         * Проверяем есть ли такой юзер
         */
        if (!($this->oUserProfile = $this->User()->GetUserByLogin($this->sCurrentEvent))) {
            return false;
        }
        return true;
    }

    /**
     * Проверяет, что текущий пользователь активирован и может писать в профиль.
     *
     * @return bool
     */
    protected function CheckCanWriteProfile(): bool
    {
        if (!$this->oUserCurrent) {
            return false;
        }
        if (!$this->User()->CanWriteProfile($this->oUserCurrent)) {
            Message::AddError(Lang::get('profile_write_activation_required'), Lang::get('error'));
            return false;
        }
        return true;
    }

    /**
     * Добавление записи на стену
     */
    public function EventWallAdd()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            return parent::EventNotFound();
        }
        if (!$this->CheckCanWriteProfile()) {
            return;
        }
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Создаем запись
         */
        $oWall = Engine::GetEntity('Wall');
        $oWall->_setValidateScenario('add');
        $oWall->setWallUserId($this->oUserProfile->getId());
        $oWall->setUserId($this->oUserCurrent->getId());
        $oWall->setText(getRequestStr('sText'));
        $oWall->setPid(getRequestStr('iPid'));

        $this->Hook()->Run('wall_add_validate_before', array('oWall' => $oWall));
        if ($oWall->_Validate()) {
            /**
             * Экранируем текст и добавляем запись в БД
             */
            $oWall->setText($this->Text()->Parser($oWall->getText()));
            $this->Hook()->Run('wall_add_before', array('oWall' => $oWall));
            if ($this->Wall()->AddWall($oWall)) {
                $this->Hook()->Run('wall_add_after', array('oWall' => $oWall));
                /**
                 * Отправляем уведомления
                 */
                if ($oWall->getWallUserId() != $oWall->getUserId()) {
                    $this->Notify()->SendWallNew($oWall, $this->oUserCurrent);
                }
                if ($oWallParent = $oWall->GetPidWall() and $oWallParent->getUserId() != $oWall->getUserId()) {
                    $this->Notify()->SendWallReply($oWallParent, $oWall, $this->oUserCurrent);
                }
                /**
                 * Добавляем событие в ленту
                 */
                $this->Stream()->Write($oWall->getUserId(), 'add_wall', $oWall->getId());
            } else {
                Message::AddError(Lang::get('wall_add_error'), Lang::get('error'));
            }
        } else {
            Message::AddError($oWall->_getValidateError(), Lang::get('error'));
        }
    }

    /**
     * Удаление записи со стены
     */
    public function EventWallRemove()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            return parent::EventNotFound();
        }
        if (!$this->CheckCanWriteProfile()) {
            return;
        }
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Получаем запись
         */
        if (!($oWall = $this->Wall()->GetWallById(getRequestStr('iId')))) {
            return parent::EventNotFound();
        }
        /**
         * Если разрешено удаление - удаляем
         */
        if ($oWall->isAllowDelete()) {
            $this->Wall()->DeleteWall($oWall);
            return;
        }
        return parent::EventNotFound();
    }

    /**
     * Ajax подгрузка сообщений стены
     */
    public function EventWallLoad()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Формируем фильтр для запроса к БД
         */
        $aFilter = array(
            'wall_user_id' => $this->oUserProfile->getId(),
            'pid' => null
        );
        if (is_numeric(getRequest('iIdLess'))) {
            $aFilter['id_less'] = getRequest('iIdLess');
        } elseif (is_numeric(getRequest('iIdMore'))) {
            $aFilter['id_more'] = getRequest('iIdMore');
        } else {
            Message::AddError(Lang::get('error'));
            return;
        }
        /**
         * Получаем сообщения и формируем ответ
         */
        $aWall = $this->Wall()->GetWall($aFilter, array('id' => 'desc'), 1, Config::Get('module.wall.per_page'));
        $this->Viewer()->Assign('aWall', $aWall['collection']);
        $this->Viewer()->Assign('oUserCurrent', $this->oUserCurrent); // хак, т.к. к этому моменту текущий юзер не загружен в шаблон
        $this->Viewer()->AssignAjax('sText', $this->Viewer()->Fetch('actions/ActionProfile/wall_items.tpl'));
        $this->Viewer()->AssignAjax('iCountWall', $aWall['count']);
        $this->Viewer()->AssignAjax('iCountWallReturn', count($aWall['collection']));
    }

    /**
     * Подгрузка ответов на стене к сообщению
     */
    public function EventWallLoadReply()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        if (!($oWall = $this->Wall()->GetWallById(getRequestStr('iPid'))) or $oWall->getPid()) {
            return parent::EventNotFound();
        }
        /**
         * Формируем фильтр для запроса к БД
         */
        $aFilter = array(
            'wall_user_id' => $this->oUserProfile->getId(),
            'pid' => $oWall->getId()
        );
        if (is_numeric(getRequest('iIdLess'))) {
            $aFilter['id_less'] = getRequest('iIdLess');
        } elseif (is_numeric(getRequest('iIdMore'))) {
            $aFilter['id_more'] = getRequest('iIdMore');
        } else {
            Message::AddError(Lang::get('error'));
            return;
        }
        /**
         * Получаем сообщения и формируем ответ
         * Необходимо вернуть все ответы, но ставим "разумное" ограничение
         */
        $aWall = $this->Wall()->GetWall($aFilter, array('id' => 'asc'), 1, 300);
        $this->Viewer()->Assign('aReplyWall', $aWall['collection']);
        $this->Viewer()->AssignAjax('sText', $this->Viewer()->Fetch('actions/ActionProfile/wall_items_reply.tpl'));
        $this->Viewer()->AssignAjax('iCountWall', $aWall['count']);
        $this->Viewer()->AssignAjax('iCountWallReturn', count($aWall['collection']));
    }

    /**
     * Сохраняет заметку о пользователе
     */
    public function EventAjaxNoteSave()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            return parent::EventNotFound();
        }
        if (!$this->CheckCanWriteProfile()) {
            return;
        }
        /**
         * Создаем заметку и проводим валидацию
         */
        $oNote = Engine::GetEntity('ModuleUser_EntityNote');
        $oNote->setTargetUserId(getRequestStr('iUserId'));
        $oNote->setUserId($this->oUserCurrent->getId());
        $oNote->setText(getRequestStr('text'));

        if ($oNote->_Validate()) {
            /**
             * Экранируем текст и добавляем запись в БД
             */
            $oNote->setText(htmlspecialchars(strip_tags($oNote->getText())));
            if ($this->User()->SaveNote($oNote)) {
                $this->Viewer()->AssignAjax('sText', $oNote->getText());
            } else {
                Message::AddError(Lang::get('user_note_save_error'), Lang::get('error'));
            }
        } else {
            Message::AddError($oNote->_getValidateError(), Lang::get('error'));
        }
    }

    /**
     * Удаляет заметку о пользователе
     */
    public function EventAjaxNoteRemove()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        if (!$this->oUserCurrent) {
            return parent::EventNotFound();
        }
        if (!$this->CheckCanWriteProfile()) {
            return;
        }

        if (!($oUserTarget = $this->User()->GetUserById(getRequestStr('iUserId')))) {
            return parent::EventNotFound();
        }
        if (!($oNote = $this->User()->GetUserNote($oUserTarget->getId(), $this->oUserCurrent->getId()))) {
            return parent::EventNotFound();
        }
        $this->User()->DeleteUserNoteById($oNote->getId());
    }

    /**
     * Список созданных заметок
     */
    public function EventCreatedNotes()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'notes';
        /**
         * Заметки может читать только сам пользователь
         */
        if (!$this->oUserCurrent or $this->oUserCurrent->getId() != $this->oUserProfile->getId()) {
            return parent::EventNotFound();
        }
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(2, 2) ? $this->GetParamEventMatch(2, 2) : 1;
        /**
         * Получаем список заметок
         */
        $aResult = $this->User()->GetUserNotesByUserId($this->oUserProfile->getId(), $iPage, Config::Get('module.user.usernote_per_page'));
        $aNotes = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.user.usernote_per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'created/notes');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aNotes', $aNotes);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile_notes'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('created_notes');
    }

    /**
     * Добавление пользователя в друзья, по отправленной заявке
     */
    public function EventFriendOffer()
    {
        /**
         * Из реквеста дешефруем ID польователя
         */
        $sUserId = xxtea_decrypt(base64_decode(rawurldecode(getRequestStr('code'))), Config::Get('module.talk.encrypt'));
        if (!$sUserId) {
            return $this->EventNotFound();
        }
        list($sUserId,) = explode('_', $sUserId, 2);

        $sAction = $this->GetParam(0);
        /**
         * Получаем текущего пользователя
         */
        if (!$this->User()->IsAuthorization()) {
            return $this->EventNotFound();
        }
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        /**
         * Получаем объект пользователя приславшего заявку,
         * если пользователь не найден, переводим в раздел сообщений (Talk) -
         * так как пользователь мог перейти сюда либо из talk-сообщений,
         * либо из e-mail письма-уведомления
         */
        if (!$oUser = $this->User()->GetUserById($sUserId)) {
            Message::AddError(Lang::get('user_not_found'), Lang::get('error'), true);
            Router::Location(Router::GetPath('talk'));
            return;
        }
        /**
         * Получаем связь дружбы из базы данных.
         * Если связь не найдена либо статус отличен от OFFER,
         * переходим в раздел Talk и возвращаем сообщение об ошибке
         */
        $oFriend = $this->User()->GetFriend($this->oUserCurrent->getId(), $oUser->getId(), 0);
        if (!$oFriend
            || !in_array(
                $oFriend->getFriendStatus(),
                array(
                    ModuleUser::USER_FRIEND_OFFER + ModuleUser::USER_FRIEND_NULL,
                )
            )
        ) {
            $sMessage = ($oFriend)
                ? Lang::get('user_friend_offer_already_done')
                : Lang::get('user_friend_offer_not_found');
            Message::AddError($sMessage, Lang::get('error'), true);

            Router::Location(Router::GetPath('talk'));
            return;
        }
        /**
         * Устанавливаем новый статус связи
         */
        $oFriend->setStatusTo(
            ($sAction == 'accept')
                ? ModuleUser::USER_FRIEND_ACCEPT
                : ModuleUser::USER_FRIEND_REJECT
        );

        if ($this->User()->UpdateFriend($oFriend)) {
            $sMessage = ($sAction == 'accept')
                ? Lang::get('user_friend_add_ok')
                : Lang::get('user_friend_offer_reject');

            Message::AddNoticeSingle($sMessage, Lang::get('attention'), true);
            $this->NoticeFriendOffer($oUser, $sAction);
        } else {
            Message::AddErrorSingle(
                Lang::get('system_error'),
                Lang::get('error'),
                true
            );
        }
        Router::Location(Router::GetPath('talk'));
    }

    /**
     * Отправляет пользователю Talk уведомление о принятии или отклонении его заявки
     *
     * @param ModuleUser_EntityUser $oUser
     * @param string $sAction
     */
    protected function NoticeFriendOffer($oUser, $sAction)
    {
        /**
         * Проверяем допустимость действия
         */
        if (!in_array($sAction, array('accept', 'reject'))) {
            return false;
        }
        /**
         * Проверяем настройки (нужно ли отправлять уведомление)
         */
        if (!Config::Get("module.user.friend_notice.{$sAction}")) {
            return false;
        }

        $sTitle = Lang::get("user_friend_{$sAction}_notice_title");
        $sText = Lang::get(
            "user_friend_{$sAction}_notice_text",
            array(
                'login' => $this->oUserCurrent->getLogin(),
            )
        );
        $oTalk = $this->Talk()->SendTalk($sTitle, $sText, $this->oUserCurrent, array($oUser), false, false);
        $this->Talk()->DeleteTalkUserByArray($oTalk->getId(), $this->oUserCurrent->getId());
    }

    /**
     * Подтверждение заявки на добавления в друзья
     */
    public function EventAjaxFriendAccept()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        $sUserId = getRequestStr('idUser', null, 'post');
        /**
         * Если пользователь не авторизирован, возвращаем ошибку
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(
                Lang::get('need_authorization'),
                Lang::get('error')
            );
            return;
        }
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        /**
         * При попытке добавить в друзья себя, возвращаем ошибку
         */
        if ($this->oUserCurrent->getId() == $sUserId) {
            Message::AddErrorSingle(
                Lang::get('user_friend_add_self'),
                Lang::get('error')
            );
            return;
        }
        /**
         * Если пользователь не найден, возвращаем ошибку
         */
        if (!$oUser = $this->User()->GetUserById($sUserId)) {
            Message::AddErrorSingle(
                Lang::get('user_not_found'),
                Lang::get('error')
            );
            return;
        }
        $this->oUserProfile = $oUser;
        /**
         * Получаем статус дружбы между пользователями
         */
        $oFriend = $this->User()->GetFriend($oUser->getId(), $this->oUserCurrent->getId());
        /**
         * При попытке потдвердить ранее отклоненную заявку,
         * проверяем, чтобы изменяющий был принимающей стороной
         */
        if ($oFriend
            && ($oFriend->getStatusFrom() == ModuleUser::USER_FRIEND_OFFER || $oFriend->getStatusFrom() == ModuleUser::USER_FRIEND_ACCEPT)
            && ($oFriend->getStatusTo() == ModuleUser::USER_FRIEND_REJECT || $oFriend->getStatusTo() == ModuleUser::USER_FRIEND_NULL)
            && $oFriend->getUserTo() == $this->oUserCurrent->getId()) {
            /**
             * Меняем статус с отвергнутое, на акцептованное
             */
            $oFriend->setStatusByUserId(ModuleUser::USER_FRIEND_ACCEPT, $this->oUserCurrent->getId());
            if ($this->User()->UpdateFriend($oFriend)) {
                Message::AddNoticeSingle(Lang::get('user_friend_add_ok'), Lang::get('attention'));
                $this->NoticeFriendOffer($oUser, 'accept');
                /**
                 * Добавляем событие в ленту
                 */
                $this->Stream_write($oFriend->getUserFrom(), 'add_friend', $oFriend->getUserTo());
                $this->Stream_write($oFriend->getUserTo(), 'add_friend', $oFriend->getUserFrom());
                /**
                 * Добавляем пользователей к друг другу в ленту активности
                 */
                $this->Stream_subscribeUser($oFriend->getUserFrom(), $oFriend->getUserTo());
                $this->Stream_subscribeUser($oFriend->getUserTo(), $oFriend->getUserFrom());

                $oViewerLocal = $this->GetViewerLocal();
                $oViewerLocal->Assign('oUserFriend', $oFriend);
                $this->Viewer()->AssignAjax('sToggleText', $oViewerLocal->Fetch("actions/ActionProfile/friend_item.tpl"));

            } else {
                Message::AddErrorSingle(
                    Lang::get('system_error'),
                    Lang::get('error')
                );
            }
            return;
        }

        Message::AddErrorSingle(
            Lang::get('system_error'),
            Lang::get('error')
        );
        return;
    }

    /**
     * Функция создает локальный объект вьювера для рендеринга html-объектов в ajax запросах
     *
     * @return ModuleViewer
     */
    protected function GetViewerLocal()
    {
        /**
         * Получаем HTML код inject-объекта
         */
        $oViewerLocal = $this->Viewer()->GetLocalViewer();
        $oViewerLocal->Assign('oUserCurrent', $this->oUserCurrent);
        $oViewerLocal->Assign('oUserProfile', $this->oUserProfile);

        $oViewerLocal->Assign('USER_FRIEND_NULL', ModuleUser::USER_FRIEND_NULL);
        $oViewerLocal->Assign('USER_FRIEND_OFFER', ModuleUser::USER_FRIEND_OFFER);
        $oViewerLocal->Assign('USER_FRIEND_ACCEPT', ModuleUser::USER_FRIEND_ACCEPT);
        $oViewerLocal->Assign('USER_FRIEND_REJECT', ModuleUser::USER_FRIEND_REJECT);
        $oViewerLocal->Assign('USER_FRIEND_DELETE', ModuleUser::USER_FRIEND_DELETE);

        return $oViewerLocal;
    }

    /**
     * Обработка Ajax добавления в друзья
     */
    public function EventAjaxFriendAdd()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        $sUserId = getRequestStr('idUser');
        $sUserText = getRequestStr('userText', '');
        /**
         * Если пользователь не авторизирован, возвращаем ошибку
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(
                Lang::get('need_authorization'),
                Lang::get('error')
            );
            return;
        }
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        /**
         * При попытке добавить в друзья себя, возвращаем ошибку
         */
        if ($this->oUserCurrent->getId() == $sUserId) {
            Message::AddErrorSingle(
                Lang::get('user_friend_add_self'),
                Lang::get('error')
            );
            return;
        }
        /**
         * Если пользователь не найден, возвращаем ошибку
         */
        if (!$oUser = $this->User()->GetUserById($sUserId)) {
            Message::AddErrorSingle(
                Lang::get('user_not_found'),
                Lang::get('error')
            );
            return;
        }
        $this->oUserProfile = $oUser;
        /**
         * Получаем статус дружбы между пользователями
         */
        $oFriend = $this->User()->GetFriend($oUser->getId(), $this->oUserCurrent->getId());
        /**
         * Если связи ранее не было в базе данных, добавляем новую
         */
        if (!$oFriend) {
            $this->SubmitAddFriend($oUser, $sUserText, $oFriend);
            return;
        }
        /**
         * Если статус связи соответствует статусам отправленной и акцептованной заявки,
         * то предупреждаем что этот пользователь уже является нашим другом
         */
        if ($oFriend->getFriendStatus() == ModuleUser::USER_FRIEND_OFFER + ModuleUser::USER_FRIEND_ACCEPT) {
            Message::AddErrorSingle(
                Lang::get('user_friend_already_exist'),
                Lang::get('error')
            );
            return;
        }
        /**
         * Если пользователь ранее отклонил нашу заявку,
         * возвращаем сообщение об ошибке
         */
        if ($oFriend->getUserFrom() == $this->oUserCurrent->getId()
            && $oFriend->getStatusTo() == ModuleUser::USER_FRIEND_REJECT) {
            Message::AddErrorSingle(
                Lang::get('user_friend_offer_reject'),
                Lang::get('error')
            );
            return;
        }
        /**
         * Если дружба была удалена, то проверяем кто ее удалил
         * и разрешаем восстановить только удалившему
         */
        if ($oFriend->getFriendStatus() > ModuleUser::USER_FRIEND_DELETE
            && $oFriend->getFriendStatus() < ModuleUser::USER_FRIEND_REJECT) {
            /**
             * Определяем статус связи текущего пользователя
             */
            $iStatusCurrent = $oFriend->getStatusByUserId($this->oUserCurrent->getId());

            if ($iStatusCurrent == ModuleUser::USER_FRIEND_DELETE) {
                /**
                 * Меняем статус с удаленного, на акцептованное
                 */
                $oFriend->setStatusByUserId(ModuleUser::USER_FRIEND_ACCEPT, $this->oUserCurrent->getId());
                if ($this->User()->UpdateFriend($oFriend)) {
                    /**
                     * Добавляем событие в ленту
                     */
                    $this->Stream_write($oFriend->getUserFrom(), 'add_friend', $oFriend->getUserTo());
                    $this->Stream_write($oFriend->getUserTo(), 'add_friend', $oFriend->getUserFrom());
                    Message::AddNoticeSingle(Lang::get('user_friend_add_ok'), Lang::get('attention'));

                    $oViewerLocal = $this->GetViewerLocal();
                    $oViewerLocal->Assign('oUserFriend', $oFriend);
                    $this->Viewer()->AssignAjax('sToggleText', $oViewerLocal->Fetch("actions/ActionProfile/friend_item.tpl"));

                } else {
                    Message::AddErrorSingle(
                        Lang::get('system_error'),
                        Lang::get('error')
                    );
                }
                return;
            } else {
                Message::AddErrorSingle(
                    Lang::get('user_friend_add_deleted'),
                    Lang::get('error')
                );
                return;
            }
        }
    }

    /**
     * Обработка добавления в друзья
     *
     * @param $oUser
     * @param $sUserText
     * @param null $oFriend
     * @return bool
     */
    protected function SubmitAddFriend($oUser, $sUserText, $oFriend = null)
    {
        /**
         * Ограничения на добавления в друзья, т.к. приглашение отправляется в личку, то и ограничиваем по ней
         */
        if (!$this->ACL()->CanSendTalkTime($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('user_friend_add_time_limit'), Lang::get('error'));
            return false;
        }
        /**
         * Обрабатываем текст заявки
         */
        $sUserText = $this->Text()->Parser($sUserText);
        /**
         * Создаем связь с другом
         */
        $oFriendNew = Engine::GetEntity('User_Friend');
        $oFriendNew->setUserTo($oUser->getId());
        $oFriendNew->setUserFrom($this->oUserCurrent->getId());
        // Добавляем заявку в друзья
        $oFriendNew->setStatusFrom(ModuleUser::USER_FRIEND_OFFER);
        $oFriendNew->setStatusTo(ModuleUser::USER_FRIEND_NULL);

        $bStateError = ($oFriend)
            ? !$this->User()->UpdateFriend($oFriendNew)
            : !$this->User()->AddFriend($oFriendNew);

        if (!$bStateError) {
            Message::AddNoticeSingle(Lang::get('user_friend_offer_send'), Lang::get('attention'));

            $sTitle = Lang::get(
                'user_friend_offer_title',
                array(
                    'login' => $this->oUserCurrent->getLogin(),
                    'friend' => $oUser->getLogin()
                )
            );

            $sCode = $this->oUserCurrent->getId() . '_' . $oUser->getId();
            $sCode = rawurlencode(base64_encode(xxtea_encrypt($sCode, Config::Get('module.talk.encrypt'))));

            $aPath = array(
                'accept' => Router::GetPath('profile') . 'friendoffer/accept/?code=' . $sCode,
                'reject' => Router::GetPath('profile') . 'friendoffer/reject/?code=' . $sCode
            );

            $sText = Lang::get(
                'user_friend_offer_text',
                array(
                    'login' => $this->oUserCurrent->getLogin(),
                    'accept_path' => $aPath['accept'],
                    'reject_path' => $aPath['reject'],
                    'user_text' => $sUserText
                )
            );
            $oTalk = $this->Talk()->SendTalk($sTitle, $sText, $this->oUserCurrent, array($oUser), false, false);
            /**
             * Отправляем пользователю заявку
             */
            $this->Notify()->SendUserFriendNew(
                $oUser, $this->oUserCurrent, $sUserText,
                Router::GetPath('talk') . 'read/' . $oTalk->getId() . '/'
            );
            /**
             * Удаляем отправляющего юзера из переписки
             */
            $this->Talk()->DeleteTalkUserByArray($oTalk->getId(), $this->oUserCurrent->getId());
        } else {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
        }

        $oViewerLocal = $this->GetViewerLocal();
        $oViewerLocal->Assign('oUserFriend', $oFriendNew);
        $this->Viewer()->AssignAjax('sToggleText', $oViewerLocal->Fetch("actions/ActionProfile/friend_item.tpl"));
    }

    /**
     * Удаление пользователя из друзей
     */
    public function EventAjaxFriendDelete()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        $sUserId = getRequestStr('idUser', null, 'post');
        /**
         * Если пользователь не авторизирован, возвращаем ошибку
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(
                Lang::get('need_authorization'),
                Lang::get('error')
            );
            return;
        }
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        /**
         * При попытке добавить в друзья себя, возвращаем ошибку
         */
        if ($this->oUserCurrent->getId() == $sUserId) {
            Message::AddErrorSingle(
                Lang::get('user_friend_add_self'),
                Lang::get('error')
            );
            return;
        }
        /**
         * Если пользователь не найден, возвращаем ошибку
         */
        if (!$oUser = $this->User()->GetUserById($sUserId)) {
            Message::AddErrorSingle(
                Lang::get('user_friend_del_no'),
                Lang::get('error')
            );
            return;
        }
        $this->oUserProfile = $oUser;
        /**
         * Получаем статус дружбы между пользователями.
         * Если статус не определен, или отличается от принятой заявки,
         * возвращаем ошибку
         */
        $oFriend = $this->User()->GetFriend($oUser->getId(), $this->oUserCurrent->getId());
        $aAllowedFriendStatus = array(ModuleUser::USER_FRIEND_ACCEPT + ModuleUser::USER_FRIEND_OFFER, ModuleUser::USER_FRIEND_ACCEPT + ModuleUser::USER_FRIEND_ACCEPT);
        if (!$oFriend || !in_array($oFriend->getFriendStatus(), $aAllowedFriendStatus)) {
            Message::AddErrorSingle(
                Lang::get('user_friend_del_no'),
                Lang::get('error')
            );
            return;
        }
        /**
         * Удаляем из друзей
         */
        if ($this->User()->DeleteFriend($oFriend)) {
            Message::AddNoticeSingle(Lang::get('user_friend_del_ok'), Lang::get('attention'));

            $oViewerLocal = $this->GetViewerLocal();
            $oViewerLocal->Assign('oUserFriend', $oFriend);
            $this->Viewer()->AssignAjax('sToggleText', $oViewerLocal->Fetch("actions/ActionProfile/friend_item.tpl"));

            /**
             * Отправляем пользователю сообщение об удалении дружеской связи
             */
            if (Config::Get('module.user.friend_notice.delete')) {
                $sText = Lang::get(
                    'user_friend_del_notice_text',
                    array(
                        'login' => $this->oUserCurrent->getLogin(),
                    )
                );
                $oTalk = $this->Talk()->SendTalk(
                    Lang::get('user_friend_del_notice_title'),
                    $sText, $this->oUserCurrent,
                    array($oUser), false, false
                );
                $this->Talk()->DeleteTalkUserByArray($oTalk->getId(), $this->oUserCurrent->getId());
            }
            return;
        } else {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
    }

    /**
     * Обработка подтверждения старого емайла при его смене
     */
    public function EventChangemailConfirmFrom()
    {
        if (!($oChangemail = $this->User()->GetUserChangemailByCodeFrom($this->GetParamEventMatch(1, 0)))) {
            return parent::EventNotFound();
        }

        if ($oChangemail->getConfirmFrom() or $oChangemail->getDateUsed() or strtotime($oChangemail->getDateExpired()) < time()) {
            return parent::EventNotFound();
        }

        if ($this->User()->GetChangemailMode() === 'single') {
            if (!$this->User()->ApplyUserChangemail($oChangemail)) {
                Message::AddError(Lang::get('settings_profile_mail_error_used'), Lang::get('error'));
                $this->Viewer()->Assign('sText', Lang::get('settings_profile_mail_error_used'));
                $this->SetTemplateAction('changemail_confirm');
                return;
            }
            $this->Viewer()->Assign('sText', Lang::get('settings_profile_mail_change_ok', array('mail' => htmlspecialchars($oChangemail->getMailTo()))));
            $this->SetTemplateAction('changemail_confirm');
            return;
        }

        $oChangemail->setConfirmFrom(1);
        $this->User()->UpdateUserChangemail($oChangemail);

        /**
         * Отправляем уведомление
         */
        $oUser = $this->User()->GetUserById($oChangemail->getUserId());
        $this->Notify()->Send($oChangemail->getMailTo(),
            'notify.user_changemail_to.tpl',
            Lang::get('notify_subject_user_changemail'),
            array(
                'oUser' => $oUser,
                'oChangemail' => $oChangemail,
            ));

        $this->Viewer()->Assign('sText', Lang::get('settings_profile_mail_change_to_notice'));
        $this->SetTemplateAction('changemail_confirm');
    }

    /**
     * Обработка подтверждения нового емайла при смене старого
     */
    public function EventChangemailConfirmTo()
    {
        if (!($oChangemail = $this->User()->GetUserChangemailByCodeTo($this->GetParamEventMatch(1, 0)))) {
            return parent::EventNotFound();
        }

        if (!$oChangemail->getConfirmFrom() or $oChangemail->getConfirmTo() or $oChangemail->getDateUsed() or strtotime($oChangemail->getDateExpired()) < time()) {
            return parent::EventNotFound();
        }

        if (!$this->User()->ApplyUserChangemail($oChangemail)) {
            Message::AddError(Lang::get('settings_profile_mail_error_used'), Lang::get('error'));
            $this->Viewer()->Assign('sText', Lang::get('settings_profile_mail_error_used'));
            $this->SetTemplateAction('changemail_confirm');
            return;
        }

        $this->Viewer()->Assign('sText', Lang::get('settings_profile_mail_change_ok', array('mail' => htmlspecialchars($oChangemail->getMailTo()))));
        $this->SetTemplateAction('changemail_confirm');
    }

    /**
     * Выполняется при завершении работы экшена
     */
    public function EventShutdown()
    {
        if (!$this->oUserProfile) {
            return;
        }
        /**
         * Загружаем в шаблон необходимые переменные
         */
        $iCountTopicFavourite = $this->Topic()->GetCountTopicsFavouriteByUserId($this->oUserProfile->getId());
        $iCountTopicUser = $this->Topic()->GetCountTopicsPersonalByUser($this->oUserProfile->getId(), 1);
        $iCountCommentUser = $this->Comment()->GetCountCommentsByUserId($this->oUserProfile->getId(), 'topic');
        $iCountCommentFavourite = $this->Comment()->GetCountCommentsFavouriteByUserId($this->oUserProfile->getId());
        $iCountNoteUser = $this->User()->GetCountUserNotesByUserId($this->oUserProfile->getId());

        $this->Viewer()->Assign('oUserProfile', $this->oUserProfile);
        $this->Viewer()->Assign('iCountTopicUser', $iCountTopicUser);
        $this->Viewer()->Assign('iCountCommentUser', $iCountCommentUser);
        $this->Viewer()->Assign('iCountTopicFavourite', $iCountTopicFavourite);
        $this->Viewer()->Assign('iCountCommentFavourite', $iCountCommentFavourite);
        $this->Viewer()->Assign('iCountNoteUser', $iCountNoteUser);
        $this->Viewer()->Assign('iCountWallUser', $this->Wall()->GetCountWall(array('wall_user_id' => $this->oUserProfile->getId(), 'pid' => null)));
        /**
         * Общее число публикация и избранного
         */
        $this->Viewer()->Assign('iCountCreated', (($this->oUserCurrent and $this->oUserCurrent->getId() == $this->oUserProfile->getId()) ? $iCountNoteUser : 0) + $iCountTopicUser + $iCountCommentUser);
        $this->Viewer()->Assign('iCountFavourite', $iCountCommentFavourite + $iCountTopicFavourite);
        /**
         * Заметка текущего пользователя о юзере
         */
        if ($this->oUserCurrent) {
            $this->Viewer()->Assign('oUserNote', $this->oUserProfile->getUserNote());
        }
        $this->Viewer()->Assign('iCountFriendsUser', $this->User()->GetCountUsersFriend($this->oUserProfile->getId()));

        $this->Viewer()->Assign('sMenuSubItemSelect', $this->sMenuSubItemSelect);
        $this->Viewer()->Assign('sMenuHeadItemSelect', $this->sMenuHeadItemSelect);
        $this->Viewer()->Assign('USER_FRIEND_NULL', ModuleUser::USER_FRIEND_NULL);
        $this->Viewer()->Assign('USER_FRIEND_OFFER', ModuleUser::USER_FRIEND_OFFER);
        $this->Viewer()->Assign('USER_FRIEND_ACCEPT', ModuleUser::USER_FRIEND_ACCEPT);
        $this->Viewer()->Assign('USER_FRIEND_REJECT', ModuleUser::USER_FRIEND_REJECT);
        $this->Viewer()->Assign('USER_FRIEND_DELETE', ModuleUser::USER_FRIEND_DELETE);
    }

    /**
     * Регистрация евентов
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('friendoffer', 'EventFriendOffer');
        $this->AddEvent('ajaxfriendadd', 'EventAjaxFriendAdd');
        $this->AddEvent('ajaxfrienddelete', 'EventAjaxFriendDelete');
        $this->AddEvent('ajaxfriendaccept', 'EventAjaxFriendAccept');
        $this->AddEvent('ajax-note-save', 'EventAjaxNoteSave');
        $this->AddEvent('ajax-note-remove', 'EventAjaxNoteRemove');

        $this->AddEventPreg('/^.+$/i', '/^(whois)?$/i', 'EventWhois');

        $this->AddEventPreg('/^.+$/i', '/^wall$/i', '/^$/i', 'EventWall');
        $this->AddEventPreg('/^.+$/i', '/^wall$/i', '/^add$/i', 'EventWallAdd');
        $this->AddEventPreg('/^.+$/i', '/^wall$/i', '/^load$/i', 'EventWallLoad');
        $this->AddEventPreg('/^.+$/i', '/^wall$/i', '/^load-reply$/i', 'EventWallLoadReply');
        $this->AddEventPreg('/^.+$/i', '/^wall$/i', '/^remove$/i', 'EventWallRemove');

        $this->AddEventPreg('/^.+$/i', '/^favourites$/i', '/^comments$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventFavouriteComments');
        $this->AddEventPreg('/^.+$/i', '/^favourites$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventFavourite');
        $this->AddEventPreg('/^.+$/i', '/^favourites$/i', '/^topics/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventFavourite');
        $this->AddEventPreg('/^.+$/i', '/^favourites$/i', '/^topics/i', '/^tag/i', '/^.+/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventFavouriteTopicsTag');

        $this->AddEventPreg('/^.+$/i', '/^created/i', '/^notes/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventCreatedNotes');
        $this->AddEventPreg('/^.+$/i', '/^created/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventCreatedTopics');
        $this->AddEventPreg('/^.+$/i', '/^created/i', '/^topics/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventCreatedTopics');
        $this->AddEventPreg('/^.+$/i', '/^created/i', '/^comments$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventCreatedComments');

        $this->AddEventPreg('/^.+$/i', '/^friends/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventFriends');
        $this->AddEventPreg('/^.+$/i', '/^stream/i', '/^$/i', 'EventStream');

        $this->AddEventPreg('/^changemail$/i', '/^confirm-from/i', '/^\w{32}$/i', 'EventChangemailConfirmFrom');
        $this->AddEventPreg('/^changemail$/i', '/^confirm-to/i', '/^\w{32}$/i', 'EventChangemailConfirmTo');
    }

    /**
     * Чтение активности пользователя (stream)
     */
    protected function EventStream()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Читаем события
         */
        $aEvents = $this->Stream()->ReadByUserId($this->oUserProfile->getId());
        $this->Viewer()->Assign('bDisableGetMoreButton', $this->Stream()->GetCountByUserId($this->oUserProfile->getId()) < Config::Get('module.stream.count_default'));
        $this->Viewer()->Assign('aStreamEvents', $aEvents);
        if (count($aEvents)) {
            $oEvenLast = end($aEvents);
            $this->Viewer()->Assign('iStreamLastId', $oEvenLast->getId());
        }
        $this->SetTemplateAction('stream');
    }

    /**
     * Список друзей пользователей
     */
    protected function EventFriends()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(1, 2) ? $this->GetParamEventMatch(1, 2) : 1;
        /**
         * Получаем список комментов
         */
        $aResult = $this->User()->GetUsersFriend($this->oUserProfile->getId(), $iPage, Config::Get('module.user.per_page'));
        $aFriends = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.user.per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'friends');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aFriends', $aFriends);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile_friends') . ' ' . $this->oUserProfile->getLogin());

        $this->SetTemplateAction('friends');
    }

    /**
     * Список топиков пользователя
     */
    protected function EventCreatedTopics()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'topics';
        /**
         * Передан ли номер страницы
         */
        if ($this->GetParamEventMatch(1, 0) == 'topics') {
            $iPage = $this->GetParamEventMatch(2, 2) ? $this->GetParamEventMatch(2, 2) : 1;
        } else {
            $iPage = $this->GetParamEventMatch(1, 2) ? $this->GetParamEventMatch(1, 2) : 1;
        }
        /**
         * Получаем список топиков
         */
        $aResult = $this->Topic()->GetTopicsPersonalByUser($this->oUserProfile->getId(), 1, $iPage, Config::Get('module.topic.per_page'));
        $aTopics = $aResult['collection'];
        /**
         * Вызов хуков
         */
        $this->Hook()->Run('topics_list_show', array('aTopics' => $aTopics));
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.topic.per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'created/topics');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aTopics', $aTopics);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_publication') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_publication_blog'));
        $this->Viewer()->SetHtmlRssAlternate(Router::GetPath('rss') . 'personal_blog/' . $this->oUserProfile->getLogin() . '/', $this->oUserProfile->getLogin());
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('created_topics');
    }

    /**
     * Вывод комментариев пользователя
     */
    protected function EventCreatedComments()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'comments';
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(2, 2) ? $this->GetParamEventMatch(2, 2) : 1;
        /**
         * Получаем список комментов
         */
        $aResult = $this->Comment()->GetCommentsByUserId($this->oUserProfile->getId(), 'topic', $iPage, Config::Get('module.comment.per_page'));
        $aComments = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.comment.per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'created/comments');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aComments', $aComments);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_publication') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_publication_comment'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('created_comments');
    }

    /**
     * Выводит список избранноего юзера
     *
     */
    protected function EventFavourite()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'topics';
        /**
         * Передан ли номер страницы
         */
        if ($this->GetParamEventMatch(1, 0) == 'topics') {
            $iPage = $this->GetParamEventMatch(2, 2) ? $this->GetParamEventMatch(2, 2) : 1;
        } else {
            $iPage = $this->GetParamEventMatch(1, 2) ? $this->GetParamEventMatch(1, 2) : 1;
        }
        /**
         * Получаем список избранных топиков
         */
        $aResult = $this->Topic()->GetTopicsFavouriteByUserId($this->oUserProfile->getId(), $iPage, Config::Get('module.topic.per_page'));
        $aTopics = $aResult['collection'];
        /**
         * Вызов хуков
         */
        $this->Hook()->Run('topics_list_show', array('aTopics' => $aTopics));
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.topic.per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'favourites/topics');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aTopics', $aTopics);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile_favourites'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('favourite_topics');
    }

    /**
     * Список топиков из избранного по тегу
     */
    protected function EventFavouriteTopicsTag()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        /**
         * Пользователь авторизован и просматривает свой профиль?
         */
        if (!$this->oUserCurrent or $this->oUserProfile->getId() != $this->oUserCurrent->getId()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'topics';
        $sTag = $this->GetParamEventMatch(3, 0);
        /*
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(4, 2) ? $this->GetParamEventMatch(4, 2) : 1;
        /**
         * Получаем список избранных топиков
         */
        $aResult = $this->Favourite()->GetTags(array('target_type' => 'topic', 'user_id' => $this->oUserProfile->getId(), 'text' => $sTag), array('target_id' => 'desc'), $iPage, Config::Get('module.topic.per_page'));
        $aTopicId = array();
        foreach ($aResult['collection'] as $oTag) {
            $aTopicId[] = $oTag->getTargetId();
        }
        $aTopics = $this->Topic()->GetTopicsAdditionalData($aTopicId);
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.topic.per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'favourites/topics/tag/' . htmlspecialchars($sTag));
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aTopics', $aTopics);
        $this->Viewer()->Assign('sFavouriteTag', htmlspecialchars($sTag));
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile_favourites'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('favourite_topics');
    }

    /**
     * Выводит список избранноего юзера
     *
     */
    protected function EventFavouriteComments()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'comments';
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(2, 2) ? $this->GetParamEventMatch(2, 2) : 1;
        /**
         * Получаем список избранных комментариев
         */
        $aResult = $this->Comment()->GetCommentsFavouriteByUserId($this->oUserProfile->getId(), $iPage, Config::Get('module.comment.per_page'));
        $aComments = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.comment.per_page'), Config::Get('pagination.pages.count'), $this->oUserProfile->getUserWebPath() . 'favourites/comments');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aComments', $aComments);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile_favourites_comments'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('favourite_comments');
    }

    /**
     * Показывает инфу профиля
     *
     */
    protected function EventWhois()
    {
        if (!$this->CheckUserProfile()) {
            return parent::EventNotFound();
        }
        $this->sMenuSubItemSelect = 'main';
        /**
         * Получаем список друзей
         */
        $aUsersFriend = $this->User()->GetUsersFriend($this->oUserProfile->getId(), 1, Config::Get('module.user.friend_on_profile'));
        /**
         * Если активен режим инвайтов, то прогружаем дополнительную информацию
         */
        if (Config::Get('general.reg.invite')) {
            /**
             * Получаем список тех кого пригласил юзер
             */
            $aUsersInvite = $this->User()->GetUsersInvite($this->oUserProfile->getId());
            $this->Viewer()->Assign('aUsersInvite', $aUsersInvite);
            /**
             * Получаем того юзера, кто пригласил текущего
             */
            $oUserInviteFrom = $this->User()->GetUserInviteFrom($this->oUserProfile->getId());
            $this->Viewer()->Assign('oUserInviteFrom', $oUserInviteFrom);
        }
        /**
         * Получаем список юзеров блога
         */
        $aBlogUsers = $this->Blog()->GetBlogUsersByUserId($this->oUserProfile->getId(), ModuleBlog::BLOG_USER_ROLE_USER);
        $aBlogModerators = $this->Blog()->GetBlogUsersByUserId($this->oUserProfile->getId(), ModuleBlog::BLOG_USER_ROLE_MODERATOR);
        $aBlogAdministrators = $this->Blog()->GetBlogUsersByUserId($this->oUserProfile->getId(), ModuleBlog::BLOG_USER_ROLE_ADMINISTRATOR);
        /**
         * Получаем список блогов которые создал юзер
         */
        $aBlogsOwner = $this->Blog()->GetBlogsByOwnerId($this->oUserProfile->getId());
        /**
         * Получаем список контактов
         */
        $aUserFields = $this->User_getUserFieldsValues($this->oUserProfile->getId());
        /**
         * Вызов хуков
         */
        $this->Hook()->Run('profile_whois_show', array("oUserProfile" => $this->oUserProfile));
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aBlogUsers', $aBlogUsers);
        $this->Viewer()->Assign('aBlogModerators', $aBlogModerators);
        $this->Viewer()->Assign('aBlogAdministrators', $aBlogAdministrators);
        $this->Viewer()->Assign('aBlogsOwner', $aBlogsOwner);
        $this->Viewer()->Assign('aUsersFriend', $aUsersFriend['collection']);
        $this->Viewer()->Assign('aUserFields', $aUserFields);
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile') . ' ' . $this->oUserProfile->getLogin());
        $this->Viewer()->AddHtmlTitle(Lang::get('user_menu_profile_whois'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('whois');
    }
}
