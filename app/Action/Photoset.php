<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
use Imaginaria\Module\Topic\Entity\Topic as ModuleTopic_EntityTopic;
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
 * Обработка УРЛа вида /photoset/ - управление своими топиками(тип: фотосет)
 *
 * @package actions
 * @since 1.0
 */
class Photoset extends Action
{
    /**
     * Главное меню
     *
     * @var string
     */
    protected $sMenuHeadItemSelect = 'blog';
    /**
     * Меню
     *
     * @var string
     */
    protected $sMenuItemSelect = 'topic';
    /**
     * СубМеню
     *
     * @var string
     */
    protected $sMenuSubItemSelect = 'photoset';
    /**
     * Текущий юзер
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
        /**
         * Проверяем авторизован ли юзер
         */
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        $this->SetDefaultEvent('add');
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_photoset_title'));
        /**
         * Загружаем в шаблон JS текстовки
         */
        Lang::addJs(array(
            'topic_photoset_photo_delete', 'topic_photoset_mark_as_preview', 'topic_photoset_photo_delete_confirm',
            'topic_photoset_is_preview', 'topic_photoset_upload_choose'
        ));
    }

    /**
     * При завершении экшена загружаем необходимые переменные
     *
     */
    public function EventShutdown()
    {
        $this->Viewer()->Assign('sMenuHeadItemSelect', $this->sMenuHeadItemSelect);
        $this->Viewer()->Assign('sMenuItemSelect', $this->sMenuItemSelect);
        $this->Viewer()->Assign('sMenuSubItemSelect', $this->sMenuSubItemSelect);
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
        if (!(bool)Config::Get('module.topic.photoset.enabled')) {
            foreach (array('add', 'edit', 'deleteimage', 'upload', 'setimagedescription') as $sEvent) {
                $this->AddEvent($sEvent, 'EventDisabled');
            }
            // Для уже существующих фотосетов оставляем только догрузку фотографий.
            $this->AddEvent('getMore', 'EventGetMore');
            return;
        }

        $this->AddEvent('add', 'EventAdd'); // Добавление топика
        $this->AddEvent('edit', 'EventEdit'); // Редактирование топика
        $this->AddEvent('deleteimage', 'EventDeletePhoto'); // Удаление изображения
        $this->AddEvent('upload', 'EventUpload'); // Загрузка изображения
        $this->AddEvent('getMore', 'EventGetMore');    // Загрузка изображения на сервер
        $this->AddEvent('setimagedescription', 'EventSetPhotoDescription'); // Установка описания к фото
    }

    protected function EventDisabled()
    {
        return parent::EventNotFound();
    }

    /**
     * AJAX подгрузка следующих фото
     *
     */
    protected function EventGetMore()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Существует ли топик
         */
        $oTopic = $this->Topic_getTopicById(getRequestStr('topic_id'));
        if (!$oTopic || !getRequest('last_id')) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return false;
        }
        /**
         * Получаем список фото
         */
        $aPhotos = $oTopic->getPhotosetPhotos(getRequestStr('last_id'), Config::Get('module.topic.photoset.per_page'));
        $aResult = array();
        if (count($aPhotos)) {
            /**
             * Формируем данные для ajax ответа
             */
            foreach ($aPhotos as $oPhoto) {
                $aResult[] = array('id' => $oPhoto->getId(), 'path_thumb' => $oPhoto->getWebPath('50crop'), 'path' => $oPhoto->getWebPath(), 'description' => $oPhoto->getDescription());
            }
            $this->Viewer()->AssignAjax('photos', $aResult);
        }
        $this->Viewer()->AssignAjax('bHaveNext', count($aPhotos) == Config::Get('module.topic.photoset.per_page'));
    }

    /**
     * AJAX удаление фото
     *
     */
    protected function EventDeletePhoto()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Поиск фото по id
         */
        $oPhoto = $this->Topic_getTopicPhotoById(getRequestStr('id'));
        if ($oPhoto) {
            if ($oPhoto->getTopicId()) {
                /**
                 * Проверяем права на топик
                 */
                if ($oTopic = $this->Topic()->GetTopicById($oPhoto->getTopicId()) and $this->ACL()->IsAllowEditTopic($oTopic, $this->oUserCurrent)) {
                    if ($oTopic->getPhotosetCount() > 1) {
                        $this->Topic_deleteTopicPhoto($oPhoto);
                        /**
                         * Если удаляем главную фотку топика, то её необходимо сменить
                         */
                        if ($oPhoto->getId() == $oTopic->getPhotosetMainPhotoId()) {
                            $aPhotos = $oTopic->getPhotosetPhotos(0, 1);
                            $oTopic->setPhotosetMainPhotoId($aPhotos[0]->getId());
                        }
                        $oTopic->setPhotosetCount($oTopic->getPhotosetCount() - 1);
                        $this->Topic()->UpdateTopic($oTopic);
                        Message::AddNotice(Lang::get('topic_photoset_photo_deleted'), Lang::get('attention'));
                    } else {
                        Message::AddError(Lang::get('topic_photoset_photo_deleted_error_last'), Lang::get('error'));
                    }
                    return;
                }
            } else {
                $this->Topic_deleteTopicPhoto($oPhoto);
                Message::AddNotice(Lang::get('topic_photoset_photo_deleted'), Lang::get('attention'));
                return;
            }
        }
        Message::AddError(Lang::get('system_error'), Lang::get('error'));
    }

    /**
     * AJAX установка описания фото
     *
     */
    protected function EventSetPhotoDescription()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Поиск фото по id
         */
        $oPhoto = $this->Topic_getTopicPhotoById(getRequestStr('id'));
        if ($oPhoto) {
            if ($oPhoto->getTopicId()) {
                // проверяем права на топик
                if ($oTopic = $this->Topic()->GetTopicById($oPhoto->getTopicId()) and $this->ACL()->IsAllowEditTopic($oTopic, $this->oUserCurrent)) {
                    $oPhoto->setDescription(htmlspecialchars(strip_tags(getRequestStr('text'))));
                    $this->Topic_updateTopicPhoto($oPhoto);
                }
            } else {
                $oPhoto->setDescription(htmlspecialchars(strip_tags(getRequestStr('text'))));
                $this->Topic_updateTopicPhoto($oPhoto);
            }
        }
    }

    /**
     * AJAX загрузка фоток
     *
     * @return unknown
     */
    protected function EventUpload()
    {
        /**
         * Устанавливаем формат Ajax ответа
         * В зависимости от типа загрузчика устанавливается тип ответа
         */
        if (getRequest('is_iframe')) {
            $this->Viewer()->SetResponseAjax('jsonIframe', false);
        } else {
            $this->Viewer()->SetResponseAjax('json');
        }
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Файл был загружен?
         */
        if (!isset($_FILES['Filedata']['tmp_name'])) {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
            return false;
        }

        $iTopicId = getRequestStr('topic_id');
        $sTargetId = null;
        $iCountPhotos = 0;
        // Если от сервера не пришёл id топика, то пытаемся определить временный код для нового топика. Если и его нет. то это ошибка
        if (!$iTopicId) {
            $sTargetId = empty($_COOKIE['ls_photoset_target_tmp']) ? getRequestStr('ls_photoset_target_tmp') : $_COOKIE['ls_photoset_target_tmp'];
            if (!$sTargetId) {
                Message::AddError(Lang::get('system_error'), Lang::get('error'));
                return false;
            }
            $iCountPhotos = $this->Topic_getCountPhotosByTargetTmp($sTargetId);
        } else {
            /**
             * Загрузка фото к уже существующему топику
             */
            $oTopic = $this->Topic_getTopicById($iTopicId);
            if (!$oTopic or !$this->ACL()->IsAllowEditTopic($oTopic, $this->oUserCurrent)) {
                Message::AddError(Lang::get('system_error'), Lang::get('error'));
                return false;
            }
            $iCountPhotos = $this->Topic_getCountPhotosByTopicId($iTopicId);
        }
        /**
         * Максимальное количество фото в топике
         */
        if ($iCountPhotos >= Config::Get('module.topic.photoset.count_photos_max')) {
            Message::AddError(Lang::get('topic_photoset_error_too_much_photos', array('MAX' => Config::Get('module.topic.photoset.count_photos_max'))), Lang::get('error'));
            return false;
        }
        /**
         * Максимальный размер фото
         */
        if (filesize($_FILES['Filedata']['tmp_name']) > Config::Get('module.topic.photoset.photo_max_size') * 1024) {
            Message::AddError(Lang::get('topic_photoset_error_bad_filesize', array('MAX' => Config::Get('module.topic.photoset.photo_max_size'))), Lang::get('error'));
            return false;
        }
        /**
         * Загружаем файл
         */
        $sFile = $this->Topic()->UploadTopicPhoto($_FILES['Filedata']);
        if ($sFile) {
            /**
             * Создаем фото
             */
            $oPhoto = Engine::GetEntity('Topic_TopicPhoto');
            $oPhoto->setPath($sFile);
            if ($iTopicId) {
                $oPhoto->setTopicId($iTopicId);
            } else {
                $oPhoto->setTargetTmp($sTargetId);
            }
            if ($oPhoto = $this->Topic_addTopicPhoto($oPhoto)) {
                /**
                 * Если топик уже существует (редактирование), то обновляем число фоток в нём
                 */
                if (isset($oTopic)) {
                    $oTopic->setPhotosetCount($oTopic->getPhotosetCount() + 1);
                    $this->Topic()->UpdateTopic($oTopic);
                }

                $this->Viewer()->AssignAjax('file', $oPhoto->getWebPath('100crop'));
                $this->Viewer()->AssignAjax('id', $oPhoto->getId());
                Message::AddNotice(Lang::get('topic_photoset_photo_added'), Lang::get('attention'));
            } else {
                Message::AddError(Lang::get('system_error'), Lang::get('error'));
            }
        } else {
            Message::AddError(Lang::get('system_error'), Lang::get('error'));
        }
    }

    /**
     * Редактирование топика
     *
     */
    protected function EventEdit()
    {
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Получаем номер топика из УРЛ и проверяем существует ли он
         */
        $sTopicId = $this->GetParam(0);
        if (!($oTopic = $this->Topic()->GetTopicById($sTopicId))) {
            return parent::EventNotFound();
        }
        /**
         * Проверяем тип топика
         */
        if ($oTopic->getType() != 'photoset') {
            return parent::EventNotFound();
        }
        /**
         * Если права на редактирование
         */
        if (!$this->ACL()->IsAllowEditTopic($oTopic, $this->oUserCurrent)) {
            return parent::EventNotFound();
        }
        /**
         * Вызов хуков
         */
        $this->Hook()->Run('topic_edit_show', array('oTopic' => $oTopic));
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aBlogsAllow', $this->Blog()->GetBlogsAllowByUser($this->oUserCurrent));
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_photoset_title_edit'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('add');

        if (!is_numeric(getRequest('topic_id'))) {
            $_REQUEST['topic_id'] = '';
        }
        /**
         * Проверяем отправлена ли форма с данными(хотяб одна кнопка)
         */
        if (isset($_REQUEST['submit_topic_publish']) or isset($_REQUEST['submit_topic_save'])) {
            /**
             * Обрабатываем отправку формы
             */
            return $this->SubmitEdit($oTopic);
        } else {
            /**
             * Заполняем поля формы для редактирования
             * Только перед отправкой формы!
             */
            $_REQUEST['topic_title'] = $oTopic->getTitle();
            $_REQUEST['topic_text'] = $oTopic->getTextSource();
            $_REQUEST['topic_tags'] = $oTopic->getTags();
            $_REQUEST['blog_id'] = $oTopic->getBlogId();
            $_REQUEST['topic_id'] = $oTopic->getId();
            $_REQUEST['topic_publish_index'] = $oTopic->getPublishIndex();
            $_REQUEST['topic_forbid_comment'] = $oTopic->getForbidComment();
            $_REQUEST['topic_main_photo'] = $oTopic->getPhotosetMainPhotoId();
        }
        $this->Viewer()->Assign('aPhotos', $this->Topic_getPhotosByTopicId($oTopic->getId()));
    }

    /**
     * Обработка редактирования топика
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @return mixed
     */
    protected function SubmitEdit($oTopic)
    {
        $oTopic->_setValidateScenario('photoset');
        /**
         * Сохраняем старое значение идентификатора блога
         */
        $sBlogIdOld = $oTopic->getBlogId();
        /**
         * Заполняем поля для валидации
         */
        $oTopic->setBlogId(getRequestStr('blog_id'));
        $oTopic->setTitle(strip_tags(getRequestStr('topic_title')));
        $oTopic->setTextSource(getRequestStr('topic_text'));
        $oTopic->setTags(getRequestStr('topic_tags'));
        $oTopic->setUserIp(func_getIp());
        /**
         * Проверка корректности полей формы
         */
        if (!$this->checkTopicFields($oTopic)) {
            return false;
        }
        /**
         * Определяем в какой блог делаем запись
         */
        $iBlogId = $oTopic->getBlogId();
        if ($iBlogId == 0) {
            $oBlog = $this->Blog()->GetPersonalBlogByUserId($oTopic->getUserId());
        } else {
            $oBlog = $this->Blog()->GetBlogById($iBlogId);
        }
        /**
         * Если блог не определен выдаем предупреждение
         */
        if (!$oBlog) {
            Message::AddErrorSingle(Lang::get('topic_create_blog_error_unknown'), Lang::get('error'));
            return false;
        }
        /**
         * Проверяем права на постинг в блог
         */
        if (!$this->ACL()->IsAllowBlog($oBlog, $this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('topic_create_blog_error_noallow'), Lang::get('error'));
            return false;
        }
        $bWasPublished = (int)$oTopic->getPublish() === 1;
        /**
         * Проверяем разрешено ли постить топик по времени
         */
        if (isPost('submit_topic_publish') and !$oTopic->getPublishDraft() and !$this->ACL()->CanPostTopicTime($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('topic_time_limit'), Lang::get('error'));
            return;
        }
        $mScheduleAt = $bWasPublished ? null : $this->GetTopicScheduleAt();
        if ($mScheduleAt === false) {
            return false;
        }
        $bScheduled = is_string($mScheduleAt);
        /**
         * Теперь можно смело редактировать топик
         */
        $oTopic->setBlogId($oBlog->getId());
        /**
         * Получаемый и устанавливаем разрезанный текст по тегу <cut>
         */
        list($sTextShort, $sTextNew, $sTextCut) = $this->Text()->Cut($oTopic->getTextSource());
        $oTopic->setCutText($sTextCut);
        $oTopic->setText($this->Text()->Parser($sTextNew));
        $oTopic->setTextShort($this->Text()->Parser($sTextShort));

        $aPhotos = $oTopic->getPhotosetPhotos();
        if (!($oPhotoMain = $this->Topic_getTopicPhotoById(getRequestStr('topic_main_photo')) and $oPhotoMain->getTopicId() == $oTopic->getId())) {
            $oPhotoMain = $aPhotos[0];
        }
        $oTopic->setPhotosetMainPhotoId($oPhotoMain->getId());
        $oTopic->setPhotosetCount(count($aPhotos));
        /**
         * Публикуем или сохраняем в черновиках
         */
        $bSendNotify = false;
        if (isset($_REQUEST['submit_topic_publish'])) {
            if ($bScheduled) {
                $oTopic->setPublish(0);
                $oTopic->setPublishDraft(0);
            } else {
                $oTopic->setPublish(1);
                if (!$bWasPublished) {
                    $oTopic->setPublishDraft(1);
                    $oTopic->setDateAdd(date("Y-m-d H:i:s"));
                    $bSendNotify = true;
                }
            }
        } else {
            $oTopic->setPublish(0);
        }
        /**
         * Принудительный вывод на главную
         */
        if ($this->ACL()->IsAllowPublishIndex($this->oUserCurrent)) {
            if (getRequest('topic_publish_index')) {
                $oTopic->setPublishIndex(1);
            } else {
                $oTopic->setPublishIndex(0);
            }
        }
        /**
         * Запрет на комментарии к топику
         */
        $oTopic->setForbidComment(0);
        if (getRequest('topic_forbid_comment')) {
            $oTopic->setForbidComment(1);
        }
        $this->Hook()->Run('topic_edit_before', array('oTopic' => $oTopic, 'oBlog' => $oBlog));
        /**
         * Сохраняем топик
         */
        if ($this->Topic()->UpdateTopic($oTopic)) {
            if ($bScheduled) {
                if (!$this->Topic()->SchedulePublishTopic($oTopic, $mScheduleAt, $oTopic->getUserId())) {
                    Message::AddErrorSingle(Lang::get('system_error'));
                    return Router::Action('error');
                }
            } else {
                $this->Topic()->CancelScheduledTopic($oTopic->getId(), $oTopic->getUserId());
            }
            $this->Hook()->Run('topic_edit_after', array('oTopic' => $oTopic, 'oBlog' => $oBlog, 'bSendNotify' => &$bSendNotify));
            /**
             * Обновляем данные в комментариях, если топик был перенесен в новый блог
             */
            if ($sBlogIdOld != $oTopic->getBlogId()) {
                $this->Comment()->UpdateTargetParentByTargetId($oTopic->getBlogId(), 'topic', $oTopic->getId());
                $this->Comment()->UpdateTargetParentByTargetIdOnline($oTopic->getBlogId(), 'topic', $oTopic->getId());
            }
            /**
             * Обновляем количество топиков в блоге
             */
            if ($sBlogIdOld != $oTopic->getBlogId()) {
                $this->Blog()->RecalculateCountTopicByBlogId($sBlogIdOld);
            }
            $this->Blog()->RecalculateCountTopicByBlogId($oTopic->getBlogId());
            /**
             * Добавляем событие в ленту
             */
            $this->Stream_write($oTopic->getUserId(), 'add_topic', $oTopic->getId(), $oTopic->getPublish() && $oBlog->getType() != 'close');
            /**
             * Рассылаем о новом топике подписчикам блога
             */
            if ($bSendNotify) {
                $this->Topic()->SendNotifyTopicNew($oBlog, $oTopic, $this->oUserCurrent);
            }
            if ($bScheduled) {
                Message::AddNoticeSingle(Lang::get('topic_scheduled_added'), null, true);
                Router::Location(Router::GetPath('topic') . 'scheduled/');
            }
            if (!$oTopic->getPublish() and !$this->oUserCurrent->isAdministrator() and $this->oUserCurrent->getId() != $oTopic->getUserId()) {
                Router::Location($oBlog->getUrlFull());
            }
            Router::Location($oTopic->getUrl());
        } else {
            Message::AddErrorSingle(Lang::get('system_error'));
            return Router::Action('error');
        }
    }

    /**
     * Проверка полей формы
     *
     * @return bool
     */
    protected function checkTopicFields($oTopic)
    {
        $this->Security()->ValidateSendForm();
        if (!isPost('submit_topic_publish') && isPost('submit_topic_save')) {
            $oTopic->SetAllowEmptyTags(true);
            $oTopic->SetAllowEmptyText(true);
        }

        $bOk = true;
        if (!$oTopic->_Validate()) {
            Message::AddError($oTopic->_getValidateError(), Lang::get('error'));
            $bOk = false;
        }

        $sTargetId = null;
        $iCountPhotos = 0;
        if (!$oTopic->getTopicId()) {
            if (isset($_COOKIE['ls_photoset_target_tmp'])) {
                $iCountPhotos = $this->Topic_getCountPhotosByTargetTmp($_COOKIE['ls_photoset_target_tmp']);
            } else {
                Message::AddError(Lang::get('system_error'), Lang::get('error'));
                return false;
            }
        } else {
            $iCountPhotos = $this->Topic_getCountPhotosByTopicId($oTopic->getId());
        }
        if ($iCountPhotos < Config::Get('module.topic.photoset.count_photos_min') || $iCountPhotos > Config::Get('module.topic.photoset.count_photos_max')) {
            Message::AddError(Lang::get('topic_photoset_error_count_photos', array('MIN' => Config::Get('module.topic.photoset.count_photos_min'), 'MAX' => Config::Get('module.topic.photoset.count_photos_max'))), Lang::get('error'));
            return false;
        }
        /**
         * Выполнение хуков
         */
        $this->Hook()->Run('check_photoset_fields', array('bOk' => &$bOk));

        return $bOk;
    }

    /**
     * Добавление топика
     *
     */
    protected function EventAdd()
    {
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Вызов хуков
         */
        $this->Hook()->Run('topic_add_show');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aBlogsAllow', $this->Blog()->GetBlogsAllowByUser($this->oUserCurrent));
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_photoset_title_create'));

        if (!is_numeric(getRequest('topic_id'))) {
            $_REQUEST['topic_id'] = '';
        }
        $aPhotos = array();
        /**
         * Если нет временного ключа для нового топика, то генерируеи. если есть, то загружаем фото по этому ключу
         */
        if (empty($_COOKIE['ls_photoset_target_tmp'])) {
            setcookie('ls_photoset_target_tmp', generateRandomString(), [
                'expires'  => time() + 24 * 3600,
                'path'     => Config::Get('sys.cookie.path') ?: '/',
                'domain'   => Config::Get('sys.cookie.host') ?: '',
                'secure'   => false,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
        } else {
            setcookie('ls_photoset_target_tmp', $_COOKIE['ls_photoset_target_tmp'], [
                'expires'  => time() + 24 * 3600,
                'path'     => Config::Get('sys.cookie.path') ?: '/',
                'domain'   => Config::Get('sys.cookie.host') ?: '',
                'secure'   => false,
                'httponly' => false,
                'samesite' => 'Lax',
            ]);
            $aPhotos = $this->Topic_getPhotosByTargetTmp($_COOKIE['ls_photoset_target_tmp']);
        }
        $this->Viewer()->Assign('aPhotos', $aPhotos);
        /**
         * Обрабатываем отправку формы
         */
        return $this->SubmitAdd();
    }

    /**
     * Обработка добавлени топика
     *
     * @return mixed
     */
    protected function SubmitAdd()
    {
        /**
         * Проверяем отправлена ли форма с данными(хотяб одна кнопка)
         */
        if (!isPost('submit_topic_publish') and !isPost('submit_topic_save')) {
            return false;
        }
        $oTopic = Engine::GetEntity('Topic');
        $oTopic->_setValidateScenario('photoset');
        /**
         * Заполняем поля для валидации
         */
        $oTopic->setBlogId(getRequestStr('blog_id'));
        $oTopic->setTitle(strip_tags(getRequestStr('topic_title')));
        $oTopic->setTextSource(getRequestStr('topic_text'));
        $oTopic->setTags(getRequestStr('topic_tags'));
        $oTopic->setUserId($this->oUserCurrent->getId());
        $oTopic->setType('photoset');
        $oTopic->setDateAdd(date("Y-m-d H:i:s"));
        $oTopic->setUserIp(func_getIp());
        /**
         * Проверка корректности полей формы
         */
        if (!$this->checkTopicFields($oTopic)) {
            return false;
        }
        /**
         * Определяем в какой блог делаем запись
         */
        $iBlogId = $oTopic->getBlogId();
        if ($iBlogId == 0) {
            $oBlog = $this->Blog()->GetPersonalBlogByUserId($this->oUserCurrent->getId());
        } else {
            $oBlog = $this->Blog()->GetBlogById($iBlogId);
        }
        /**
         * Если блог не определен выдаем предупреждение
         */
        if (!$oBlog) {
            Message::AddErrorSingle(Lang::get('topic_create_blog_error_unknown'), Lang::get('error'));
            return false;
        }
        /**
         * Проверяем права на постинг в блог
         */
        if (!$this->ACL()->IsAllowBlog($oBlog, $this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('topic_create_blog_error_noallow'), Lang::get('error'));
            return false;
        }
        /**
         * Проверяем разрешено ли постить топик по времени
         */
        if (isPost('submit_topic_publish') and !$this->ACL()->CanPostTopicTime($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('topic_time_limit'), Lang::get('error'));
            return;
        }
        $mScheduleAt = $this->GetTopicScheduleAt();
        if ($mScheduleAt === false) {
            return false;
        }
        $bScheduled = is_string($mScheduleAt);
        /**
         * Теперь можно смело добавлять топик к блогу
         */
        $oTopic->setBlogId($oBlog->getId());
        /**
         * Получаемый и устанавливаем разрезанный текст по тегу <cut>
         */
        list($sTextShort, $sTextNew, $sTextCut) = $this->Text()->Cut($oTopic->getTextSource());
        $oTopic->setCutText($sTextCut);
        $oTopic->setText($this->Text()->Parser($sTextNew));
        $oTopic->setTextShort($this->Text()->Parser($sTextShort));

        $sTargetTmp = $_COOKIE['ls_photoset_target_tmp'];
        $aPhotos = $this->Topic_getPhotosByTargetTmp($sTargetTmp);
        if (!($oPhotoMain = $this->Topic_getTopicPhotoById(getRequestStr('topic_main_photo')) and $oPhotoMain->getTargetTmp() == $sTargetTmp)) {
            $oPhotoMain = $aPhotos[0];
        }
        $oTopic->setPhotosetMainPhotoId($oPhotoMain->getId());
        $oTopic->setPhotosetCount(count($aPhotos));
        /**
         * Публикуем или сохраняем
         */
        if (isset($_REQUEST['submit_topic_publish'])) {
            if ($bScheduled) {
                $oTopic->setPublish(0);
                $oTopic->setPublishDraft(0);
            } else {
                $oTopic->setPublish(1);
                $oTopic->setPublishDraft(1);
            }
        } else {
            $oTopic->setPublish(0);
            $oTopic->setPublishDraft(0);
        }
        /**
         * Принудительный вывод на главную
         */
        $oTopic->setPublishIndex(0);
        if ($this->ACL()->IsAllowPublishIndex($this->oUserCurrent)) {
            if (getRequest('topic_publish_index')) {
                $oTopic->setPublishIndex(1);
            }
        }
        /**
         * Запрет на комментарии к топику
         */
        $oTopic->setForbidComment(0);
        if (getRequest('topic_forbid_comment')) {
            $oTopic->setForbidComment(1);
        }
        /**
         * Запускаем выполнение хуков
         */
        $this->Hook()->Run('topic_add_before', array('oTopic' => $oTopic, 'oBlog' => $oBlog));
        /**
         * Добавляем топик
         */
        if ($this->Topic()->AddTopic($oTopic)) {
            if ($bScheduled) {
                if (!$this->Topic()->SchedulePublishTopic($oTopic, $mScheduleAt, $this->oUserCurrent->getId())) {
                    $this->Topic()->DeleteTopic($oTopic);
                    Message::AddErrorSingle(Lang::get('system_error'));
                    return Router::Action('error');
                }
            }
            $this->Hook()->Run('topic_add_after', array('oTopic' => $oTopic, 'oBlog' => $oBlog));
            /**
             * Получаем топик, чтоб подцепить связанные данные
             */
            $oTopic = $this->Topic()->GetTopicById($oTopic->getId());
            /**
             * Обновляем количество топиков в блоге
             */
            $this->Blog()->RecalculateCountTopicByBlogId($oTopic->getBlogId());
            /**
             * Добавляем автора топика в подписчики на новые комментарии к этому топику
             */
            $this->Subscribe()->AddSubscribeSimple('topic_new_comment', $oTopic->getId(), $this->oUserCurrent->getMail());
            /**
             * Делаем рассылку спама всем, кто состоит в этом блоге
             */
            if ($oTopic->getPublish() == 1 and $oBlog->getType() != 'personal') {
                $this->Topic()->SendNotifyTopicNew($oBlog, $oTopic, $this->oUserCurrent);
            }
            /**
             * Привязываем фото к id топика
             * здесь нужно это делать одним запросом, а не перебором сущностей
             */
            if (count($aPhotos)) {
                foreach ($aPhotos as $oPhoto) {
                    $oPhoto->setTargetTmp(null);
                    $oPhoto->setTopicId($oTopic->getId());
                    $this->Topic_updateTopicPhoto($oPhoto);
                }
            }
            /**
             * Удаляем временную куку
             */
            setcookie('ls_photoset_target_tmp', '', [
                'expires'  => 1,
                'path'     => '/',
            ]);
            /**
             * Добавляем событие в ленту
             */
            $this->Stream_write($oTopic->getUserId(), 'add_topic', $oTopic->getId(), $oTopic->getPublish() && $oBlog->getType() != 'close');
            if ($bScheduled) {
                Message::AddNoticeSingle(Lang::get('topic_scheduled_added'), null, true);
                Router::Location(Router::GetPath('topic') . 'scheduled/');
            }
            Router::Location($oTopic->getUrl());
        } else {
            Message::AddErrorSingle(Lang::get('system_error'));
            return Router::Action('error');
        }
    }
}
