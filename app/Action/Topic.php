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
 * Экшен обработки УРЛа вида /topic/ - управление своими топиками
 *
 * @package actions
 * @since 1.0
 */
class Topic extends Action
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
    protected $sMenuSubItemSelect = 'topic';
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
        if (!$this->User()->IsAuthorization()) {
            return parent::EventNotFound();
        }
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        /**
         * Усанавливаем дефолтный евент
         */
        $this->Viewer()->Assign('sEditorPostType', 'topic');
        $this->SetDefaultEvent('add');
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_title'));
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
        $this->AddEvent('add', 'EventAdd');
        $this->AddEventPreg('/^published$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventShowTopics');
        $this->AddEventPreg('/^saved$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventShowTopics');
        $this->AddEventPreg('/^scheduled$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventShowScheduled');
        $this->AddEvent('edit', 'EventEdit');
        $this->AddEvent('delete', 'EventDelete');
    }

    /**
     * Редактирование топика
     *
     */
    protected function EventEdit()
    {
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
        if ($oTopic->getType() != 'topic') {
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
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_topic_edit'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplate('editor/post.tpl');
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
        }
    }

    /**
     * Обработка редактирования топика
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @return mixed
     */
    protected function SubmitEdit($oTopic)
    {
        $oTopic->_setValidateScenario('topic');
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
        $oTopic->setBlogId($oBlog->getId());
        /**
         * Получаемый и устанавливаем разрезанный текст по тегу <cut>
         */
        list($sTextShort, $sTextNew, $sTextCut) = $this->Text()->Cut($oTopic->getTextSource());

        $oTopic->setCutText($sTextCut);
        $oTopic->setText($this->Text()->Parser($sTextNew));
        $oTopic->setTextShort($this->Text()->Parser($sTextShort));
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
                $this->Topic()->SendNotifyTopicNew($oBlog, $oTopic, $oTopic->getUser());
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
        /**
         * Валидируем топик
         */
        if (!$oTopic->_Validate()) {
            Message::AddError($oTopic->_getValidateError(), Lang::get('error'));
            $bOk = false;
        }
        /**
         * Выполнение хуков
         */
        $this->Hook()->Run('check_topic_fields', array('bOk' => &$bOk));

        return $bOk;
    }

    /**
     * Удаление топика
     *
     */
    protected function EventDelete()
    {
        $this->Security()->ValidateSendForm();
        /**
         * Получаем номер топика из УРЛ и проверяем существует ли он
         */
        $sTopicId = $this->GetParam(0);
        if (!($oTopic = $this->Topic()->GetTopicById($sTopicId))) {
            return parent::EventNotFound();
        }
        /**
         * проверяем есть ли право на удаление топика
         */
        if (!$this->ACL()->IsAllowDeleteTopic($oTopic, $this->oUserCurrent)) {
            return parent::EventNotFound();
        }
        /**
         * Удаляем топик
         */
        $this->Hook()->Run('topic_delete_before', array('oTopic' => $oTopic));
        $this->Topic()->DeleteTopic($oTopic);
        $this->Hook()->Run('topic_delete_after', array('oTopic' => $oTopic));
        if (getRequestStr('from') === 'saved') {
            Router::Location(Router::GetPath('topic') . 'saved/');
        }
        /**
         * Перенаправляем на страницу со списком топиков из блога этого топика
         */
        Router::Location($oTopic->getBlog()->getUrlFull());
    }

    /**
     * Добавление топика
     *
     */
    protected function EventAdd()
    {
        /**
         * Вызов хуков
         */
        $this->Hook()->Run('topic_add_show');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aBlogsAllow', $this->Blog()->GetBlogsAllowByUser($this->oUserCurrent));
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_topic_create'));
        /**
         * Обрабатываем отправку формы
         */
        $this->SetTemplate('editor/post.tpl');
        return $this->SubmitAdd();
    }

    /**
     * Обработка добавления топика
     *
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
        $oTopic->_setValidateScenario('topic');
        /**
         * Заполняем поля для валидации
         */
        $oTopic->setBlogId(getRequestStr('blog_id'));
        $oTopic->setTitle(strip_tags(getRequestStr('topic_title')));
        $oTopic->setTextSource(getRequestStr('topic_text'));
        $oTopic->setTags(getRequestStr('topic_tags'));
        $oTopic->setUserId($this->oUserCurrent->getId());
        $oTopic->setType('topic');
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

        //@todo: ПОЧЕМУ НЕ $this->Topic->AddTopic() ???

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

    /**
     * Список отложенных публикаций пользователя.
     */
    protected function EventShowScheduled()
    {
        $this->sMenuSubItemSelect = 'scheduled';

        if (isPost('submit_topic_publish_now') || isPost('submit_topic_cancel_schedule')) {
            $this->Security()->ValidateSendForm();
            $iTopicId = (int)getRequest('topic_id', 0, 'post');
            $oTopic = $this->Topic()->GetTopicById($iTopicId);
            if (!$oTopic || !$this->ACL()->IsAllowEditTopic($oTopic, $this->oUserCurrent)) {
                return parent::EventNotFound();
            }
            if (isPost('submit_topic_publish_now')) {
                if ($this->Topic()->PublishScheduledTopicNow($oTopic)) {
                    Message::AddNoticeSingle(Lang::get('topic_scheduled_published'), null, true);
                    Router::Location($oTopic->getUrl());
                }
                Message::AddErrorSingle(Lang::get('system_error'));
                return Router::Action('error');
            }
            $this->Topic()->CancelScheduledTopic($oTopic->getId(), $oTopic->getUserId());
            Message::AddNoticeSingle(Lang::get('topic_scheduled_cancelled'), null, true);
            Router::Location(Router::GetPath('topic') . 'saved/');
        }

        $iPage = $this->GetParamEventMatch(0, 2) ? $this->GetParamEventMatch(0, 2) : 1;
        $aResult = $this->Topic()->GetScheduledTopicsByUserId(
            $this->oUserCurrent->getId(),
            $iPage,
            Config::Get('module.topic.per_page')
        );
        $aPaging = $this->Viewer()->MakePaging(
            $aResult['count'],
            $iPage,
            Config::Get('module.topic.per_page'),
            Config::Get('pagination.pages.count'),
            Router::GetPath('topic') . 'scheduled'
        );
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aTopics', $aResult['collection']);
        $this->Viewer()->Assign('aTopicPreviews', $this->BuildTopicPreviews($aResult['collection']));
        $this->Viewer()->Assign('aTopicScheduleDates', $aResult['schedule']);
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_menu_scheduled'));
        $this->SetTemplate('editor/scheduled.tpl');
    }

    /**
     * Выводит список топиков
     *
     */
    protected function EventShowTopics()
    {
        /**
         * Меню
         */
        $this->sMenuSubItemSelect = $this->sCurrentEvent;
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(0, 2) ? $this->GetParamEventMatch(0, 2) : 1;
        /**
         * Получаем список топиков
         */
        $aResult = $this->Topic()->GetTopicsPersonalByUser($this->oUserCurrent->getId(), $this->sCurrentEvent == 'published' ? 1 : 0, $iPage, Config::Get('module.topic.per_page'));
        $aTopics = $aResult['collection'];
        if ($this->sCurrentEvent == 'saved') {
            $this->Viewer()->Assign('aTopicPreviews', $this->BuildTopicPreviews($aTopics));
            $this->SetTemplate('editor/drafts.tpl');
        } elseif ($this->sCurrentEvent == 'published') {
            $this->SetTemplate('editor/posts.tpl');
        }
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.topic.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('topic') . $this->sCurrentEvent);
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aTopics', $aTopics);
        $this->Viewer()->AddHtmlTitle(Lang::get('topic_menu_' . $this->sCurrentEvent));
    }

    /**
     * Короткие текстовые превью топиков для списков редактора.
     *
     * @param array $aTopics
     * @return array
     */
    protected function BuildTopicPreviews(array $aTopics)
    {
        $aPreviews = array();
        foreach ($aTopics as $oTopic) {
            $sPreview = (string)$oTopic->getTextShort();
            if (trim(strip_tags($sPreview)) === '') {
                $sPreview = (string)$oTopic->getText();
            }
            if (trim(strip_tags($sPreview)) === '') {
                $sPreview = (string)$oTopic->getTextSource();
            }
            $sPreview = html_entity_decode(strip_tags($sPreview), ENT_QUOTES | ENT_HTML5, 'UTF-8');
            $sPreview = trim(preg_replace('/\s+/u', ' ', $sPreview));
            if (mb_strlen($sPreview, 'UTF-8') > 200) {
                $sPreview = mb_substr($sPreview, 0, 200, 'UTF-8') . '…';
            }
            $aPreviews[$oTopic->getId()] = $sPreview;
        }
        return $aPreviews;
    }
}
