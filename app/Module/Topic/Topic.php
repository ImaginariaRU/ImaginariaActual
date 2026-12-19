<?php

namespace Imaginaria\Module\Topic;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
use Imaginaria\Core\Module;
use Imaginaria\Module\Blog\Entity\Blog as ModuleBlog_EntityBlog;
use Imaginaria\Module\Favourite\Entity\Favourite as ModuleFavourite_EntityFavourite;
use Imaginaria\Module\Image\Image as ModuleImage;
use Imaginaria\Module\Scheduler\Entity\Task as ModuleScheduler_EntityTask;
use Imaginaria\Module\Scheduler\Scheduler as ModuleScheduler;
use Imaginaria\Module\Topic\Entity\Topic as ModuleTopic_EntityTopic;
use Imaginaria\Module\Topic\Entity\TopicPhoto as ModuleTopic_EntityTopicPhoto;
use Imaginaria\Module\Topic\Entity\TopicQuestionVote as ModuleTopic_EntityTopicQuestionVote;
use Imaginaria\Module\Topic\Entity\TopicRead as ModuleTopic_EntityTopicRead;
use Imaginaria\Module\Topic\Entity\TopicTag as ModuleTopic_EntityTopicTag;
use Imaginaria\Module\Topic\Mapper\Topic as ModuleTopic_MapperTopic;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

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
 * Модуль для работы с топиками
 *
 * @package modules.topic
 * @since 1.0
 */
class Topic extends Module
{
    /**
     * Объект маппера
     *
     * @var ModuleTopic_MapperTopic
     */
    protected $oMapperTopic;
    /**
     * Объект текущего пользователя
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;
    /**
     * Список типов топика
     *
     * @var array
     */
    protected $aTopicTypes = array(
        'topic', 'link', 'question', 'photoset'
    );

    /**
     * Инициализация
     *
     */
    public function Init()
    {
        $this->oMapperTopic = Engine::GetMapper(__CLASS__);
        $this->oUserCurrent = $this->User()->GetUserCurrent();
    }

    /**
     * Возвращает список типов топика
     *
     * @return array
     */
    public function GetTopicTypes()
    {
        return $this->aTopicTypes;
    }

    /**
     * Добавляет в новый тип топика
     *
     * @param string $sType Новый тип
     * @return bool
     */
    public function AddTopicType($sType)
    {
        if (!in_array($sType, $this->aTopicTypes)) {
            $this->aTopicTypes[] = $sType;
            return true;
        }
        return false;
    }

    /**
     * Проверяет разрешен ли данный тип топика
     *
     * @param string $sType Тип
     * @return bool
     */
    public function IsAllowTopicType($sType)
    {
        return in_array($sType, $this->aTopicTypes);
    }

    /**
     * Добавляет топик
     *
     * @param ModuleTopic_EntityTopic $oTopic Объект топика
     * @return ModuleTopic_EntityTopic|bool
     */
    public function AddTopic(ModuleTopic_EntityTopic $oTopic)
    {
        $aArgs = array($oTopic);
        $this->Hook()->Run('module_topic_addtopic_before', $aArgs);

        $result = false;
        if ($sId = $this->oMapperTopic->AddTopic($oTopic)) {
            $oTopic->setId($sId);
            if ($oTopic->getPublish() and $oTopic->getTags()) {
                $aTags = explode(',', $oTopic->getTags());
                foreach ($aTags as $sTag) {
                    $oTag = Engine::GetEntity('Topic_TopicTag');
                    $oTag->setTopicId($oTopic->getId());
                    $oTag->setUserId($oTopic->getUserId());
                    $oTag->setBlogId($oTopic->getBlogId());
                    $oTag->setText($sTag);
                    $this->AddTopicTag($oTag);
                }
            }
            //чистим зависимые кеши
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('topic_new', "topic_update_user_{$oTopic->getUserId()}", "topic_new_blog_{$oTopic->getBlogId()}"));
            $result = $oTopic;
            $this->UpdateTopicUrl($oTopic);
            $this->Searchd()->UpdateTopicIndex($oTopic->getId());
        }

        $this->Hook()->Run('module_topic_addtopic_after', array('result' => &$result, 'params' => $aArgs));
        return $result;
    }

    /**
     * Добавление тега к топику
     *
     * @param ModuleTopic_EntityTopicTag $oTopicTag Объект тега топика
     * @return int
     */
    public function AddTopicTag(ModuleTopic_EntityTopicTag $oTopicTag)
    {
        return $this->oMapperTopic->AddTopicTag($oTopicTag);
    }

    /**
     * Удаляет топик.
     * Если тип таблиц в БД InnoDB, то удалятся всё связи по топику(комменты,голосования,избранное)
     *
     * @param ModuleTopic_EntityTopic|int $oTopicId Объект топика или ID
     * @return bool
     */
    public function DeleteTopic($oTopicId)
    {
        if ($oTopicId instanceof ModuleTopic_EntityTopic) {
            $sTopicId = $oTopicId->getId();
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_update_user_{$oTopicId->getUserId()}"));
        } else {
            $sTopicId = $oTopicId;
        }
        /**
         * Чистим зависимые кеши
         */
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('topic_update'));
        Cache::Delete("Topic:{$sTopicId}");
        /**
         * Список изображений
         */
        $aPhotos = $this->getPhotosByTopicId($sTopicId);
        $this->Scheduler()->CancelPending(
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic',
            (int)$sTopicId
        );
        /**
         * Если топик успешно удален, удаляем связанные данные
         */
        if ($bResult = $this->oMapperTopic->DeleteTopic($sTopicId)) {
            $bResult = $this->DeleteTopicAdditionalData($sTopicId, $aPhotos);
            $this->Searchd()->DeleteTopicIndex($sTopicId);
            return $bResult;
        }

        return false;
    }

    /**
     * Получить список изображений из фотосета по id топика
     *
     * @param int $iTopicId ID топика
     * @param int|null $iFromId ID с которого начинать выборку
     * @param int|null $iCount Количество
     * @return array
     */
    public function getPhotosByTopicId($iTopicId, $iFromId = null, $iCount = null)
    {
        return $this->oMapperTopic->getPhotosByTopicId($iTopicId, $iFromId, $iCount);
    }

    /**
     * Удаляет свзяанные с топика данные
     *
     * @param  int $iTopicId ID топика
     * @return bool
     */
    public function DeleteTopicAdditionalData($iTopicId, $aPhotos = array())
    {
        /**
         * Чистим зависимые кеши
         */
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('topic_update'));
        Cache::Delete("Topic:{$iTopicId}");
        /**
         * Удаляем контент топика
         */
        $this->DeleteTopicContentByTopicId($iTopicId);
        /**
         * Удаляем slug топика
         */
        $this->oMapperTopic->DeleteTopicTitleLatByTopicId($iTopicId);
        /**
         * Удаляем комментарии к топику.
         * При удалении комментариев они удаляются из избранного,прямого эфира и голоса за них
         */
        $this->Comment()->DeleteCommentByTargetId($iTopicId, 'topic');
        /**
         * Удаляем топик из избранного
         */
        $this->DeleteFavouriteTopicByArrayId($iTopicId);
        /**
         * Удаляем топик из прочитанного
         */
        $this->DeleteTopicReadByArrayId($iTopicId);
        /**
         * Удаляем голосование к топику
         */
        $this->Vote()->DeleteVoteByTarget($iTopicId, 'topic');
        /**
         * Удаляем теги
         */
        $this->DeleteTopicTagsByTopicId($iTopicId);
        /**
         * Удаляем фото у топика фотосета
         */
        if (count($aPhotos)) {
            foreach ($aPhotos as $oPhoto) {
                $this->deleteTopicPhoto($oPhoto);
            }
        }
        return true;
    }

    /**
     * Удаление контента топика по его номеру
     *
     * @param int $iTopicId ID топика
     * @return bool
     */
    public function DeleteTopicContentByTopicId($iTopicId)
    {
        return $this->oMapperTopic->DeleteTopicContentByTopicId($iTopicId);
    }

    /**
     * Удаляет топики из избранного по списку
     *
     * @param  array $aTopicId Список ID топиков
     * @return bool
     */
    public function DeleteFavouriteTopicByArrayId($aTopicId)
    {
        return $this->Favourite()->DeleteFavouriteByTargetId($aTopicId, 'topic');
    }

    /**
     * Удаляет записи о чтении записей по списку идентификаторов
     *
     * @param  array|int $aTopicId Список ID топиков
     * @return bool
     */
    public function DeleteTopicReadByArrayId($aTopicId)
    {
        if (!is_array($aTopicId)) $aTopicId = array($aTopicId);
        return $this->oMapperTopic->DeleteTopicReadByArrayId($aTopicId);
    }

    /**
     * Удаляет теги у топика
     *
     * @param int $sTopicId ID топика
     * @return bool
     */
    public function DeleteTopicTagsByTopicId($sTopicId)
    {
        return $this->oMapperTopic->DeleteTopicTagsByTopicId($sTopicId);
    }

    /**
     * Удалить изображение
     *
     * @param ModuleTopic_EntityTopicPhoto $oPhoto Объект фото
     */
    public function deleteTopicPhoto($oPhoto)
    {
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("photoset_photo_update"));
        $this->oMapperTopic->deleteTopicPhoto($oPhoto->getId());

        $this->Image()->RemoveFile($this->Image()->GetServerPath($oPhoto->getWebPath()));
        $aSizes = Config::Get('module.topic.photoset.size');
        // Удаляем все сгенерированные миниатюры основываясь на данных из конфига.
        foreach ($aSizes as $aSize) {
            $sSize = $aSize['w'];
            if ($aSize['crop']) {
                $sSize .= 'crop';
            }
            $this->Image()->RemoveFile($this->Image()->GetServerPath($oPhoto->getWebPath($sSize)));
        }
    }

    /**
     * Нормализует дату отложенной публикации из формы (datetime-local) в формат БД.
     *
     * @param mixed $sValue
     * @return string|null
     */
    public function NormalizeScheduledPublishAt($sValue)
    {
        $sValue = trim(str_replace('T', ' ', (string)$sValue));
        if ($sValue === '') {
            return null;
        }
        if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}$/', $sValue)) {
            $sValue .= ':00';
        }
        if (!preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $sValue)) {
            return null;
        }
        $oDate = \DateTime::createFromFormat('Y-m-d H:i:s', $sValue);
        if (!$oDate || $oDate->format('Y-m-d H:i:s') !== $sValue) {
            return null;
        }
        $iTimestamp = $oDate->getTimestamp();
        if ($iTimestamp <= time()) {
            return null;
        }
        return date('Y-m-d H:i:00', $iTimestamp);
    }

    /**
     * Планирует публикацию топика на указанное время.
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @param string $sRunAt
     * @param int|null $iUserId
     * @return bool
     */
    public function SchedulePublishTopic(ModuleTopic_EntityTopic $oTopic, $sRunAt, $iUserId = null)
    {
        $sRunAt = $this->NormalizeScheduledPublishAt($sRunAt);
        if (!$sRunAt) {
            return false;
        }
        $iUserId = $iUserId !== null ? (int)$iUserId : (int)$oTopic->getUserId();
        $bResult = $this->Scheduler()->Schedule(
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic',
            (int)$oTopic->getId(),
            $sRunAt,
            $iUserId,
            array(
                'type' => $oTopic->getType(),
                'blog_id' => (int)$oTopic->getBlogId(),
            )
        );
        if ($bResult) {
            $this->CleanScheduledTopicCaches($iUserId);
        }
        return $bResult;
    }

    /**
     * Отменяет запланированную публикацию топика (топик остаётся черновиком).
     *
     * @param int $iTopicId
     * @param int|null $iUserId
     * @return bool
     */
    public function CancelScheduledTopic($iTopicId, $iUserId = null)
    {
        $bResult = $this->Scheduler()->CancelPending(
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic',
            (int)$iTopicId
        );
        $this->CleanScheduledTopicCaches($iUserId !== null ? (int)$iUserId : null);
        return $bResult;
    }

    /**
     * Возвращает дату запланированной публикации топика или null.
     *
     * @param int $iTopicId
     * @return string|null
     */
    public function GetScheduledPublishAt($iTopicId)
    {
        $oTask = $this->Scheduler()->GetPendingTask(
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic',
            (int)$iTopicId
        );
        return $oTask ? $oTask->getRunAt() : null;
    }

    /**
     * Карта topic_id => run_at для списка топиков.
     *
     * @param array $aTopicId
     * @return array
     */
    public function GetScheduledPublishDatesByTopicIds(array $aTopicId)
    {
        $aTasks = $this->Scheduler()->GetPendingTasksByEntityIds(
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic',
            $aTopicId
        );
        $aResult = array();
        foreach ($aTasks as $iTopicId => $oTask) {
            $aResult[(int)$iTopicId] = $oTask->getRunAt();
        }
        return $aResult;
    }

    /**
     * Список отложенных топиков пользователя, упорядоченный по времени публикации.
     *
     * @param int $iUserId
     * @param int $iPage
     * @param int $iPerPage
     * @return array
     */
    public function GetScheduledTopicsByUserId($iUserId, $iPage = 1, $iPerPage = 10)
    {
        $aTasksResult = $this->Scheduler()->GetPendingTasksByUser(
            (int)$iUserId,
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic',
            (int)$iPage,
            (int)$iPerPage
        );
        $aTopicId = array();
        $aSchedule = array();
        foreach ($aTasksResult['collection'] as $oTask) {
            $iTopicId = (int)$oTask->getEntityId();
            $aTopicId[] = $iTopicId;
            $aSchedule[$iTopicId] = $oTask->getRunAt();
        }

        $aTopics = array();
        if (!empty($aTopicId)) {
            $aTopicsMap = $this->GetTopicsAdditionalData($aTopicId);
            foreach ($aTopicId as $iTopicId) {
                if (isset($aTopicsMap[$iTopicId])) {
                    $aTopics[] = $aTopicsMap[$iTopicId];
                }
            }
        }

        return array(
            'collection' => $aTopics,
            'count' => $aTopicsResult['count'],
            'schedule' => $aSchedule,
        );
    }

    /**
     * Количество отложенных топиков пользователя.
     *
     * @param int $iUserId
     * @return int
     */
    public function GetCountScheduledTopicsByUserId($iUserId)
    {
        return $this->Scheduler()->GetCountPendingTasksByUser(
            (int)$iUserId,
            ModuleScheduler::ACTION_TOPIC_PUBLISH,
            'topic'
        );
    }

    /**
     * Публикует отложенный топик (вызывается из крона).
     *
     * @param ModuleScheduler_EntityTask $oTask
     * @return bool
     */
    public function PublishScheduledTopic(ModuleScheduler_EntityTask $oTask)
    {
        if ($oTask->getTaskAction() !== ModuleScheduler::ACTION_TOPIC_PUBLISH
            || $oTask->getEntityType() !== 'topic') {
            return true;
        }
        $oTopic = $this->GetTopicById((int)$oTask->getEntityId());
        if (!$oTopic) {
            return true;
        }
        if ((int)$oTopic->getPublish() === 1) {
            return true;
        }
        return $this->PublishTopic($oTopic);
    }

    /**
     * Публикует отложенный топик немедленно (кнопка «Опубликовать сейчас»).
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @return bool
     */
    public function PublishScheduledTopicNow(ModuleTopic_EntityTopic $oTopic)
    {
        $this->CancelScheduledTopic((int)$oTopic->getId(), (int)$oTopic->getUserId());
        return $this->PublishTopic($oTopic);
    }

    /**
     * Публикует скрытый/черновой топик со всеми побочными эффектами публикации.
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @return bool
     */
    public function PublishTopic(ModuleTopic_EntityTopic $oTopic)
    {
        if ((int)$oTopic->getPublish() === 1) {
            return true;
        }
        $oTopic->setPublish(1);
        if ((int)$oTopic->getPublishDraft() === 0) {
            $oTopic->setPublishDraft(1);
            $oTopic->setDateAdd(date('Y-m-d H:i:s'));
        }
        if (!$this->UpdateTopic($oTopic)) {
            return false;
        }

        $oBlog = $oTopic->getBlog();
        if (!$oBlog) {
            $oBlog = $this->Blog()->GetBlogById($oTopic->getBlogId());
        }
        if ($oBlog) {
            $this->Blog()->RecalculateCountTopicByBlogId($oBlog->getId());
            $this->Stream()->Write(
                $oTopic->getUserId(),
                'add_topic',
                $oTopic->getId(),
                $oBlog->getType() !== 'close'
            );
            if ($oBlog->getType() !== 'personal') {
                $oAuthor = $this->User()->GetUserById($oTopic->getUserId());
                if ($oAuthor) {
                    $this->SendNotifyTopicNew($oBlog, $oTopic, $oAuthor);
                }
            }
        }
        return true;
    }

    protected function CleanScheduledTopicCaches($iUserId = null): void
    {
        $aTags = array('topic_update', 'topic_new');
        if ($iUserId) {
            $aTags[] = "topic_update_user_{$iUserId}";
        }
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, $aTags);
    }

    /**
     * Обновляет топик
     *
     * @param ModuleTopic_EntityTopic $oTopic Объект топика
     * @return bool
     */
    public function UpdateTopic(ModuleTopic_EntityTopic $oTopic)
    {
        $aArgs = array($oTopic);
        $this->Hook()->Run('module_topic_updatetopic_before', $aArgs);
        $this->UpdateTopicUrl($oTopic);

        /**
         * Получаем топик ДО изменения
         */
        $oTopicOld = $this->GetTopicById($oTopic->getId());
        $oTopic->setDateEdit(date("Y-m-d H:i:s"));
        $result = false;
        if ($this->oMapperTopic->UpdateTopic($oTopic)) {
            /**
             * Если топик изменил видимость(publish) или локацию (BlogId) или список тегов
             */
            if (($oTopic->getPublish() != $oTopicOld->getPublish()) || ($oTopic->getBlogId() != $oTopicOld->getBlogId()) || ($oTopic->getTags() != $oTopicOld->getTags())) {
                /**
                 * Обновляем теги
                 */
                $this->DeleteTopicTagsByTopicId($oTopic->getId());
                if ($oTopic->getPublish() and $oTopic->getTags()) {
                    $aTags = explode(',', $oTopic->getTags());
                    foreach ($aTags as $sTag) {
                        $oTag = Engine::GetEntity('Topic_TopicTag');
                        $oTag->setTopicId($oTopic->getId());
                        $oTag->setUserId($oTopic->getUserId());
                        $oTag->setBlogId($oTopic->getBlogId());
                        $oTag->setText($sTag);
                        $this->AddTopicTag($oTag);
                    }
                }
            }
            if ($oTopic->getPublish() != $oTopicOld->getPublish()) {
                /**
                 * Обновляем избранное
                 */
                $this->SetFavouriteTopicPublish($oTopic->getId(), $oTopic->getPublish());
                /**
                 * Удаляем комментарий топика из прямого эфира
                 */
                if ($oTopic->getPublish() == 0) {
                    $this->Comment()->DeleteCommentOnlineByTargetId($oTopic->getId(), 'topic');
                }
                /**
                 * Изменяем видимость комментов
                 */
                $this->Comment()->SetCommentsPublish($oTopic->getId(), 'topic', $oTopic->getPublish());
            }
            //чистим зависимые кеши
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('topic_update', "topic_update_user_{$oTopic->getUserId()}"));
            Cache::Delete("Topic:{$oTopic->getId()}");
            $result = true;

            if ((int)$oTopic->getPublish() === 1) {
                $this->Scheduler()->CancelPending(
                    ModuleScheduler::ACTION_TOPIC_PUBLISH,
                    'topic',
                    (int)$oTopic->getId()
                );
            }

            $this->Searchd()->UpdateTopicIndex($oTopic->getId());
            if (!$oTopicOld
                || $oTopic->getPublish() != $oTopicOld->getPublish()
                || $oTopic->getTitle() != $oTopicOld->getTitle()) {
                $this->Searchd()->SyncTopicComments($oTopic->getId());
            }
        }

        $this->Hook()->Run('module_topic_updatetopic_after', array('result' => &$result, 'params' => $aArgs));
        return $result;
    }

    /**
     * Получить топик по айдишнику
     *
     * @param int $sId ID топика
     * @return ModuleTopic_EntityTopic|null
     */
    public function GetTopicById($sId)
    {
        if (!is_numeric($sId)) {
            return null;
        }
        $aTopics = $this->GetTopicsAdditionalData($sId);
        if (isset($aTopics[$sId])) {
            return $aTopics[$sId];
        }
        return null;
    }

    /**
     * Возвращает топик по его title_lat.
     *
     * @param string $sTitle
     * @return ModuleTopic_EntityTopic|null
     */
    public function GetTopicByTitleLat($sTitle)
    {
        return $this->GetTopicById($this->oMapperTopic->GetTopicIdByTitleLat($sTitle));
    }

    /**
     * Обновляет/создаёт title_lat топика.
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @return bool
     */
    public function UpdateTopicUrl($oTopic)
    {
        $i = 2;
        $sTitle = $sTitleSold = Slug::Translit($oTopic->getTitle());
        while (($oTopicOld = $this->GetTopicByTitleLat($sTitle)) and $oTopicOld->getId() != $oTopic->getId()) {
            $sTitle = $sTitleSold . '_' . $i;
            $i++;
        }
        $oTopic->setTitleLat($sTitle);

        return $this->oMapperTopic->SaveTopicTitleLat($oTopic->getId(), $sTitle);
    }

    /**
     * Строит полный URL топика.
     *
     * @param ModuleTopic_EntityTopic $oTopic
     * @return string
     */
    public function BuildUrlForTopic($oTopic)
    {
        return Slug::BuildUrlForTopic($oTopic);
    }

    /**
     * Получает дополнительные данные(объекты) для топиков по их ID
     *
     * @param array $aTopicId Список ID топиков
     * @param array|null $aAllowData Список типов дополнительных данных, которые нужно подключать к топикам
     * @return array
     */
    public function GetTopicsAdditionalData($aTopicId, $aAllowData = null)
    {
        if (is_null($aAllowData)) {
            $aAllowData = array('user' => array(), 'blog' => array('owner' => array(), 'relation_user'), 'vote', 'favourite', 'comment_new');
        }
        func_array_simpleflip($aAllowData);
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        /**
         * Получаем "голые" топики
         */
        $aTopics = $this->GetTopicsByArrayId($aTopicId);
        $aTopicTitleLat = $this->oMapperTopic->GetTopicTitleLatByArrayId($aTopicId);
        /**
         * Формируем ID дополнительных данных, которые нужно получить
         */
        $aUserId = array();
        $aBlogId = array();
        $aTopicIdQuestion = array();
        $aPhotoMainId = array();
        foreach ($aTopics as $oTopic) {
            if (isset($aAllowData['user'])) {
                $aUserId[] = $oTopic->getUserId();
            }
            if (isset($aAllowData['blog'])) {
                $aBlogId[] = $oTopic->getBlogId();
            }
            if ($oTopic->getType() == 'question') {
                $aTopicIdQuestion[] = $oTopic->getId();
            }
            if ($oTopic->getType() == 'photoset' and $oTopic->getPhotosetMainPhotoId()) {
                $aPhotoMainId[] = $oTopic->getPhotosetMainPhotoId();
            }
        }
        /**
         * Получаем дополнительные данные
         */
        $aTopicsVote = array();
        $aFavouriteTopics = array();
        $aTopicsQuestionVote = array();
        $aTopicsRead = array();
        $aUsers = isset($aAllowData['user']) && is_array($aAllowData['user']) ? $this->User()->GetUsersAdditionalData($aUserId, $aAllowData['user']) : $this->User()->GetUsersAdditionalData($aUserId);
        $aBlogs = isset($aAllowData['blog']) && is_array($aAllowData['blog']) ? $this->Blog()->GetBlogsAdditionalData($aBlogId, $aAllowData['blog']) : $this->Blog()->GetBlogsAdditionalData($aBlogId);
        if (isset($aAllowData['vote']) and $this->oUserCurrent) {
            $aTopicsVote = $this->Vote()->GetVoteByArray($aTopicId, 'topic', $this->oUserCurrent->getId());
            $aTopicsQuestionVote = $this->GetTopicsQuestionVoteByArray($aTopicIdQuestion, $this->oUserCurrent->getId());
        }
        if (isset($aAllowData['favourite']) and $this->oUserCurrent) {
            $aFavouriteTopics = $this->GetFavouriteTopicsByArray($aTopicId, $this->oUserCurrent->getId());
        }
        if (isset($aAllowData['comment_new']) and $this->oUserCurrent) {
            $aTopicsRead = $this->GetTopicsReadByArray($aTopicId, $this->oUserCurrent->getId());
        }
        $aPhotosetMainPhotos = $this->GetTopicPhotosByArrayId($aPhotoMainId);
        /**
         * Добавляем данные к результату - списку топиков
         */
        foreach ($aTopics as $oTopic) {
            if (isset($aUsers[$oTopic->getUserId()])) {
                $oTopic->setUser($aUsers[$oTopic->getUserId()]);
            } else {
                $oTopic->setUser(null); // или $oTopic->setUser(new ModuleUser_EntityUser());
            }
            if (isset($aBlogs[$oTopic->getBlogId()])) {
                $oTopic->setBlog($aBlogs[$oTopic->getBlogId()]);
            } else {
                $oTopic->setBlog(null); // или $oTopic->setBlog(new ModuleBlog_EntityBlog());
            }
            if (isset($aTopicsVote[$oTopic->getId()])) {
                $oTopic->setVote($aTopicsVote[$oTopic->getId()]);
            } else {
                $oTopic->setVote(null);
            }
            if (isset($aFavouriteTopics[$oTopic->getId()])) {
                $oTopic->setFavourite($aFavouriteTopics[$oTopic->getId()]);
            } else {
                $oTopic->setFavourite(null);
            }
            if (isset($aTopicsQuestionVote[$oTopic->getId()])) {
                $oTopic->setUserQuestionIsVote(true);
            } else {
                $oTopic->setUserQuestionIsVote(false);
            }
            if (isset($aTopicsRead[$oTopic->getId()])) {
                $oTopic->setCountCommentNew($oTopic->getCountComment() - $aTopicsRead[$oTopic->getId()]->getCommentCountLast());
                $oTopic->setDateRead($aTopicsRead[$oTopic->getId()]->getDateRead());
            } else {
                $oTopic->setCountCommentNew(0);
                $oTopic->setDateRead(date("Y-m-d H:i:s"));
            }
            if (isset($aPhotosetMainPhotos[$oTopic->getPhotosetMainPhotoId()])) {
                $oTopic->setPhotosetMainPhoto($aPhotosetMainPhotos[$oTopic->getPhotosetMainPhotoId()]);
            } else {
                $oTopic->setPhotosetMainPhoto(null);
            }
            $oTopic->setTitleLat($aTopicTitleLat[(int)$oTopic->getId()] ?? null);
        }
        return $aTopics;
    }

    /**
     * Получить список топиков по списку айдишников
     *
     * @param array $aTopicId Список ID топиков
     * @return array
     */
    public function GetTopicsByArrayId($aTopicId)
    {
        if (!$aTopicId) {
            return array();
        }
        if (Config::Get('sys.cache.solid')) {
            return $this->GetTopicsByArrayIdSolid($aTopicId);
        }

        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);
        $aTopics = array();
        $aTopicIdNotNeedQuery = array();
        /**
         * Делаем мульти-запрос к кешу
         */
        $aCacheKeys = func_build_cache_keys($aTopicId, 'Topic:');
        if (false !== ($data = Cache::Get($aCacheKeys))) {
            /**
             * проверяем что досталось из кеша
             */
            foreach ($aCacheKeys as $sValue => $sKey) {
                if (array_key_exists($sKey, $data)) {
                    if ($data[$sKey]) {
                        $aTopics[$data[$sKey]->getId()] = $data[$sKey];
                    } else {
                        $aTopicIdNotNeedQuery[] = $sValue;
                    }
                }
            }
        }
        /**
         * Смотрим каких топиков не было в кеше и делаем запрос в БД
         */
        $aTopicIdNeedQuery = array_diff($aTopicId, array_keys($aTopics));
        $aTopicIdNeedQuery = array_diff($aTopicIdNeedQuery, $aTopicIdNotNeedQuery);
        $aTopicIdNeedStore = $aTopicIdNeedQuery;
        if ($data = $this->oMapperTopic->GetTopicsByArrayId($aTopicIdNeedQuery)) {
            foreach ($data as $oTopic) {
                /**
                 * Добавляем к результату и сохраняем в кеш
                 */
                $aTopics[$oTopic->getId()] = $oTopic;
                Cache::Set($oTopic, "Topic:{$oTopic->getId()}", array(), 60 * 60 * 24 * 4);
                $aTopicIdNeedStore = array_diff($aTopicIdNeedStore, array($oTopic->getId()));
            }
        }
        /**
         * Сохраняем в кеш запросы не вернувшие результата
         */
        foreach ($aTopicIdNeedStore as $sId) {
            Cache::Set(null, "Topic:{$sId}", array(), 60 * 60 * 24 * 4);
        }
        /**
         * Сортируем результат согласно входящему массиву
         */
        $aTopics = func_array_sort_by_keys($aTopics, $aTopicId);
        return $aTopics;
    }

    /**
     * Получить список топиков по списку айдишников, но используя единый кеш
     *
     * @param array $aTopicId Список ID топиков
     * @return array
     */
    public function GetTopicsByArrayIdSolid($aTopicId)
    {
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);
        $aTopics = array();
        $s = join(',', $aTopicId);
        if (false === ($data = Cache::Get("Topic:id_{$s}"))) {
            $data = $this->oMapperTopic->GetTopicsByArrayId($aTopicId);
            foreach ($data as $oTopic) {
                $aTopics[$oTopic->getId()] = $oTopic;
            }
            Cache::Set($aTopics, "Topic:id_{$s}", array("topic_update"), 60 * 60 * 24 * 1);
            return $aTopics;
        }
        return $data;
    }

    /**
     * Получить список голосований в топике-опросе по списку айдишников
     *
     * @param array $aTopicId Список ID топиков
     * @param int $sUserId ID пользователя
     * @return array
     */
    public function GetTopicsQuestionVoteByArray($aTopicId, $sUserId)
    {
        if (!$aTopicId) {
            return array();
        }
        if (Config::Get('sys.cache.solid')) {
            return $this->GetTopicsQuestionVoteByArraySolid($aTopicId, $sUserId);
        }
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);
        $aTopicsQuestionVote = array();
        $aTopicIdNotNeedQuery = array();
        /**
         * Делаем мульти-запрос к кешу
         */
        $aCacheKeys = func_build_cache_keys($aTopicId, 'Topic:question_vote_', '_' . $sUserId);
        if (false !== ($data = Cache::Get($aCacheKeys))) {
            /**
             * проверяем что досталось из кеша
             */
            foreach ($aCacheKeys as $sValue => $sKey) {
                if (array_key_exists($sKey, $data)) {
                    if ($data[$sKey]) {
                        $aTopicsQuestionVote[$data[$sKey]->getTopicId()] = $data[$sKey];
                    } else {
                        $aTopicIdNotNeedQuery[] = $sValue;
                    }
                }
            }
        }
        /**
         * Смотрим каких топиков не было в кеше и делаем запрос в БД
         */
        $aTopicIdNeedQuery = array_diff($aTopicId, array_keys($aTopicsQuestionVote));
        $aTopicIdNeedQuery = array_diff($aTopicIdNeedQuery, $aTopicIdNotNeedQuery);
        $aTopicIdNeedStore = $aTopicIdNeedQuery;
        if ($data = $this->oMapperTopic->GetTopicsQuestionVoteByArray($aTopicIdNeedQuery, $sUserId)) {
            foreach ($data as $oTopicVote) {
                /**
                 * Добавляем к результату и сохраняем в кеш
                 */
                $aTopicsQuestionVote[$oTopicVote->getTopicId()] = $oTopicVote;
                Cache::Set($oTopicVote, "Topic:question_vote_{$oTopicVote->getTopicId()}_{$oTopicVote->getVoterId()}", array(), 60 * 60 * 24 * 4);
                $aTopicIdNeedStore = array_diff($aTopicIdNeedStore, array($oTopicVote->getTopicId()));
            }
        }
        /**
         * Сохраняем в кеш запросы не вернувшие результата
         */
        foreach ($aTopicIdNeedStore as $sId) {
            Cache::Set(null, "Topic:question_vote_{$sId}_{$sUserId}", array(), 60 * 60 * 24 * 4);
        }
        /**
         * Сортируем результат согласно входящему массиву
         */
        $aTopicsQuestionVote = func_array_sort_by_keys($aTopicsQuestionVote, $aTopicId);
        return $aTopicsQuestionVote;
    }

    /**
     * Получить список голосований в топике-опросе по списку айдишников, но используя единый кеш
     *
     * @param array $aTopicId Список ID топиков
     * @param int $sUserId ID пользователя
     * @return array
     */
    public function GetTopicsQuestionVoteByArraySolid($aTopicId, $sUserId)
    {
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);
        $aTopicsQuestionVote = array();
        $s = join(',', $aTopicId);
        if (false === ($data = Cache::Get("Topic:question_vote_{$sUserId}_id_{$s}"))) {
            $data = $this->oMapperTopic->GetTopicsQuestionVoteByArray($aTopicId, $sUserId);
            foreach ($data as $oTopicVote) {
                $aTopicsQuestionVote[$oTopicVote->getTopicId()] = $oTopicVote;
            }
            Cache::Set($aTopicsQuestionVote, "Topic:question_vote_{$sUserId}_id_{$s}", array("topic_question_vote_user_{$sUserId}"), 60 * 60 * 24 * 1);
            return $aTopicsQuestionVote;
        }
        return $data;
    }

    /**
     * Получить список избранного по списку айдишников
     *
     * @param array $aTopicId Список ID топиков
     * @param int $sUserId ID пользователя
     * @return array
     */
    public function GetFavouriteTopicsByArray($aTopicId, $sUserId)
    {
        return $this->Favourite()->GetFavouritesByArray($aTopicId, 'topic', $sUserId);
    }

    /**
     * Получить список просмотром/чтения топиков по списку айдишников
     *
     * @param array $aTopicId Список ID топиков
     * @param int $sUserId ID пользователя
     * @return array
     */
    public function GetTopicsReadByArray($aTopicId, $sUserId)
    {
        if (!$aTopicId) {
            return array();
        }
        if (Config::Get('sys.cache.solid')) {
            return $this->GetTopicsReadByArraySolid($aTopicId, $sUserId);
        }
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);
        $aTopicsRead = array();
        $aTopicIdNotNeedQuery = array();
        /**
         * Делаем мульти-запрос к кешу
         */
        $aCacheKeys = func_build_cache_keys($aTopicId, 'Topic:read_', '_' . $sUserId);
        if (false !== ($data = Cache::Get($aCacheKeys))) {
            /**
             * проверяем что досталось из кеша
             */
            foreach ($aCacheKeys as $sValue => $sKey) {
                if (array_key_exists($sKey, $data)) {
                    if ($data[$sKey]) {
                        $aTopicsRead[$data[$sKey]->getTopicId()] = $data[$sKey];
                    } else {
                        $aTopicIdNotNeedQuery[] = $sValue;
                    }
                }
            }
        }
        /**
         * Смотрим каких топиков не было в кеше и делаем запрос в БД
         */
        $aTopicIdNeedQuery = array_diff($aTopicId, array_keys($aTopicsRead));
        $aTopicIdNeedQuery = array_diff($aTopicIdNeedQuery, $aTopicIdNotNeedQuery);
        $aTopicIdNeedStore = $aTopicIdNeedQuery;
        if ($data = $this->oMapperTopic->GetTopicsReadByArray($aTopicIdNeedQuery, $sUserId)) {
            foreach ($data as $oTopicRead) {
                /**
                 * Добавляем к результату и сохраняем в кеш
                 */
                $aTopicsRead[$oTopicRead->getTopicId()] = $oTopicRead;
                Cache::Set($oTopicRead, "Topic:read_{$oTopicRead->getTopicId()}_{$oTopicRead->getUserId()}", array(), 60 * 60 * 24 * 4);
                $aTopicIdNeedStore = array_diff($aTopicIdNeedStore, array($oTopicRead->getTopicId()));
            }
        }
        /**
         * Сохраняем в кеш запросы не вернувшие результата
         */
        foreach ($aTopicIdNeedStore as $sId) {
            Cache::Set(null, "Topic:read_{$sId}_{$sUserId}", array(), 60 * 60 * 24 * 4);
        }
        /**
         * Сортируем результат согласно входящему массиву
         */
        $aTopicsRead = func_array_sort_by_keys($aTopicsRead, $aTopicId);
        return $aTopicsRead;
    }

    /**
     * Получить список просмотром/чтения топиков по списку айдишников, но используя единый кеш
     *
     * @param array $aTopicId Список ID топиков
     * @param int $sUserId ID пользователя
     * @return array
     */
    public function GetTopicsReadByArraySolid($aTopicId, $sUserId)
    {
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);
        $aTopicsRead = array();
        $s = join(',', $aTopicId);
        if (false === ($data = Cache::Get("Topic:read_{$sUserId}_id_{$s}"))) {
            $data = $this->oMapperTopic->GetTopicsReadByArray($aTopicId, $sUserId);
            foreach ($data as $oTopicRead) {
                $aTopicsRead[$oTopicRead->getTopicId()] = $oTopicRead;
            }
            Cache::Set($aTopicsRead, "Topic:read_{$sUserId}_id_{$s}", array("topic_read_user_{$sUserId}"), 60 * 60 * 24 * 1);
            return $aTopicsRead;
        }
        return $data;
    }

    /**
     * Возвращает список фотографий к топику-фотосет по списку id фоток
     *
     * @param array $aPhotoId Список ID фото
     * @return array
     */
    public function GetTopicPhotosByArrayId($aPhotoId)
    {
        if (!$aPhotoId) {
            return array();
        }
        if (!is_array($aPhotoId)) {
            $aPhotoId = array($aPhotoId);
        }
        $aPhotoId = array_unique($aPhotoId);
        $aPhotos = array();
        $s = join(',', $aPhotoId);
        if (false === ($data = Cache::Get("Photoset:photo_id_{$s}"))) {
            $data = $this->oMapperTopic->GetTopicPhotosByArrayId($aPhotoId);
            foreach ($data as $oPhoto) {
                $aPhotos[$oPhoto->getId()] = $oPhoto;
            }
            Cache::Set($aPhotos, "Photoset:photo_id_{$s}", array("photoset_photo_update"), 60 * 60 * 24 * 1);
            return $aPhotos;
        }
        return $data;
    }

    /**
     * Устанавливает переданный параметр публикации таргета (топика)
     *
     * @param  int $sTopicId ID топика
     * @param  int $iPublish Флаг публикации топика
     * @return bool
     */
    public function SetFavouriteTopicPublish($sTopicId, $iPublish)
    {
        return $this->Favourite()->SetFavouriteTargetPublish($sTopicId, 'topic', $iPublish);
    }

    /**
     * Получает список топиков из избранного
     *
     * @param  int $sUserId ID пользователя
     * @param  int $iCurrPage Номер текущей страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @return array('collection'=>array,'count'=>int)
     */
    public function GetTopicsFavouriteByUserId($sUserId, $iCurrPage, $iPerPage)
    {
        $aCloseTopics = array();
        /**
         * Получаем список идентификаторов избранных записей
         */
        $data = ($this->oUserCurrent && $sUserId == $this->oUserCurrent->getId())
            ? $this->Favourite()->GetFavouritesByUserId($sUserId, 'topic', $iCurrPage, $iPerPage, $aCloseTopics)
            : $this->Favourite()->GetFavouriteOpenTopicsByUserId($sUserId, $iCurrPage, $iPerPage);
        /**
         * Получаем записи по переданому массиву айдишников
         */
        $data['collection'] = $this->GetTopicsAdditionalData($data['collection']);
        return $data;
    }

    /**
     * Возвращает число топиков в избранном
     *
     * @param  int $sUserId ID пользователя
     * @return int
     */
    public function GetCountTopicsFavouriteByUserId($sUserId)
    {
        $aCloseTopics = array();
        return ($this->oUserCurrent && $sUserId == $this->oUserCurrent->getId())
            ? $this->Favourite()->GetCountFavouritesByUserId($sUserId, 'topic', $aCloseTopics)
            : $this->Favourite()->GetCountFavouriteOpenTopicsByUserId($sUserId);
    }

    /**
     * Количество черновиков у пользователя
     *
     * @param int $iUserId ID пользователя
     * @return int
     */
    public function GetCountDraftTopicsByUserId($iUserId)
    {
        return $this->GetCountTopicsByFilter(array(
            'user_id' => $iUserId,
            'topic_publish' => 0,
            'exclude_scheduled' => true
        ));
    }

    /**
     * Количество топиков по фильтру
     *
     * @param array $aFilter Фильтр
     * @return int
     */
    public function GetCountTopicsByFilter($aFilter)
    {
        $s = Cache::keyPart($aFilter);
        if (false === ($data = Cache::Get("Topic:count_{$s}"))) {
            $data = $this->oMapperTopic->GetCountTopics($aFilter);
            Cache::Set($data, "Topic:count_{$s}", array('topic_update', 'topic_new'), 60 * 60 * 24 * 1);
        }
        return $data;
    }

    /**
     * Получает список хороших топиков для вывода на главную страницу(из всех блогов, как коллективных так и персональных)
     *
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  bool $bAddAccessible Указывает на необходимость добавить в выдачу топики,
     *                                из блогов доступных пользователю. При указании false,
     *                                в выдачу будут переданы только топики из общедоступных блогов.
     * @return array
     */
    public function GetTopicsGood($iPage, $iPerPage, $bAddAccessible = true)
    {
        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open'
            ),
            'topic_publish' => 1,
            'topic_rating' => array(
                'value' => Config::Get('module.blog.index_good'),
                'type' => 'top',
                'publish_index' => 1,
            )
        );
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $bAddAccessible) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }

        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Список топиков по фильтру
     *
     * @param  array $aFilter Фильтр
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  array|null $aAllowData Список типов данных для подгрузки в топики
     * @return array('collection'=>array,'count'=>int)
     */
    public function GetTopicsByFilter($aFilter, $iPage = 1, $iPerPage = 10, $aAllowData = null)
    {
        if (!is_numeric($iPage) or $iPage <= 0) {
            $iPage = 1;
        }
        $s = Cache::keyPart($aFilter);
        if (false === ($data = Cache::Get("Topic:filter_{$s}_{$iPage}_{$iPerPage}"))) {
            $data = array(
                'collection' => $this->oMapperTopic->GetTopics($aFilter, $iCount, $iPage, $iPerPage),
                'count' => $iCount
            );
            Cache::Set($data, "Topic:filter_{$s}_{$iPage}_{$iPerPage}", array('topic_update', 'topic_new'), 60 * 60 * 24 * 3);
        }
        $data['collection'] = $this->GetTopicsAdditionalData($data['collection'], $aAllowData);
        return $data;
    }

    /**
     * аналог функции GetTopicsGood() из Topics.class.php но с другими критериями отбора
     *
     * @param $iPage
     * @param $iPerPage
     * @param bool $bAddAccessible
     * @return array
     */
    public function getTopicsForRSS($iPage, $iPerPage)
    {
        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open'
            ),
            'topic_publish' => 1,
            'topic_rating' => array(
                'value' => Config::Get('module.rss.sufficient_rating'),
                'type' => 'top',
                'publish_index' => 1,
            )
        );

        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает список новых топиков, ограничение новизны по дате из конфига
     *
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  bool $bAddAccessible Указывает на необходимость добавить в выдачу топики,
     *                                из блогов доступных пользователю. При указании false,
     *                                в выдачу будут переданы только топики из общедоступных блогов.
     * @return array
     */
    public function GetTopicsNew($iPage, $iPerPage, $bAddAccessible = true)
    {
        $sDate = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open',
            ),
            'topic_publish' => 1,
            'topic_new' => $sDate,
        );
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $bAddAccessible) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает список ВСЕХ новых топиков
     *
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  bool $bAddAccessible Указывает на необходимость добавить в выдачу топики,
     *                                из блогов доступных пользователю. При указании false,
     *                                в выдачу будут переданы только топики из общедоступных блогов.
     * @return array
     */
    public function GetTopicsNewAll($iPage, $iPerPage, $bAddAccessible = true)
    {
        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open',
            ),
            'topic_publish' => 1,
        );
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $bAddAccessible) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает список ВСЕХ обсуждаемых топиков
     *
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  int|string $sPeriod Период в виде секунд или конкретной даты
     * @param  bool $bAddAccessible Указывает на необходимость добавить в выдачу топики,
     *                                из блогов доступных пользователю. При указании false,
     *                                в выдачу будут переданы только топики из общедоступных блогов.
     * @return array
     */
    public function GetTopicsDiscussed($iPage, $iPerPage, $sPeriod = null, $bAddAccessible = true)
    {
        if (is_numeric($sPeriod)) {
            // количество последних секунд
            $sPeriod = date("Y-m-d H:00:00", time() - $sPeriod);
        }

        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open',
            ),
            'topic_publish' => 1
        );
        if ($sPeriod) {
            $aFilter['topic_date_more'] = $sPeriod;
        }
        $aFilter['order'] = ' t.topic_count_comment desc, t.topic_id desc ';
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $bAddAccessible) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает список ВСЕХ рейтинговых топиков
     *
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  int|string $sPeriod Период в виде секунд или конкретной даты
     * @param  bool $bAddAccessible Указывает на необходимость добавить в выдачу топики,
     *                                из блогов доступных пользователю. При указании false,
     *                                в выдачу будут переданы только топики из общедоступных блогов.
     * @return array
     */
    public function GetTopicsTop($iPage, $iPerPage, $sPeriod = null, $bAddAccessible = true)
    {
        if (is_numeric($sPeriod)) {
            // количество последних секунд
            $sPeriod = date("Y-m-d H:00:00", time() - $sPeriod);
        }

        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open',
            ),
            'topic_publish' => 1
        );
        if ($sPeriod) {
            $aFilter['topic_date_more'] = $sPeriod;
        }
        $aFilter['order'] = array('t.topic_rating desc', 't.topic_id desc');
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $bAddAccessible) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает заданое число последних топиков
     *
     * @param int $iCount Количество
     * @return array
     */
    public function GetTopicsLast($iCount)
    {
        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open',
            ),
            'topic_publish' => 1,
        );
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        $aReturn = $this->GetTopicsByFilter($aFilter, 1, $iCount);
        if (isset($aReturn['collection'])) {
            return $aReturn['collection'];
        }
        return false;
    }

    /**
     * список топиков из персональных блогов
     *
     * @param int $iPage Номер страницы
     * @param int $iPerPage Количество элементов на страницу
     * @param string $sShowType Тип выборки топиков
     * @param string|int $sPeriod Период в виде секунд или конкретной даты
     * @return array
     */
    public function GetTopicsPersonal($iPage, $iPerPage, $sShowType = 'good', $sPeriod = null)
    {
        if (is_numeric($sPeriod)) {
            // количество последних секунд
            $sPeriod = date("Y-m-d H:00:00", time() - $sPeriod);
        }
        $aFilter = array(
            'blog_type' => array(
                'personal',
            ),
            'topic_publish' => 1,
        );
        if ($sPeriod) {
            $aFilter['topic_date_more'] = $sPeriod;
        }
        switch ($sShowType) {
            case 'good':
                $aFilter['topic_rating'] = array(
                    'value' => Config::Get('module.blog.personal_good'),
                    'type' => 'top',
                );
                break;
            case 'bad':
                $aFilter['topic_rating'] = array(
                    'value' => Config::Get('module.blog.personal_good'),
                    'type' => 'down',
                );
                break;
            case 'new':
                $aFilter['topic_new'] = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
                break;
            case 'newall':
                // нет доп фильтра
                break;
            case 'discussed':
                $aFilter['order'] = array('t.topic_count_comment desc', 't.topic_id desc');
                break;
            case 'top':
                $aFilter['order'] = array('t.topic_rating desc', 't.topic_id desc');
                break;
            default:
                break;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает число новых топиков в персональных блогах
     *
     * @return int
     */
    public function GetCountTopicsPersonalNew()
    {
        $sDate = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
        $aFilter = array(
            'blog_type' => array(
                'personal',
            ),
            'topic_publish' => 1,
            'topic_new' => $sDate,
        );
        return $this->GetCountTopicsByFilter($aFilter);
    }

    /**
     * Получает список топиков по юзеру
     *
     * @param int $sUserId ID пользователя
     * @param int $iPublish Флаг публикации топика
     * @param int $iPage Номер страницы
     * @param int $iPerPage Количество элементов на страницу
     * @return array
     */
    public function GetTopicsPersonalByUser($sUserId, $iPublish, $iPage, $iPerPage)
    {
        $aFilter = array(
            'topic_publish' => $iPublish,
            'user_id' => $sUserId,
            'blog_type' => array('open', 'personal'),
        );
        if ((int)$iPublish === 0) {
            $aFilter['exclude_scheduled'] = true;
        }
        /**
         * Если пользователь смотрит свой профиль, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $this->oUserCurrent->getId() == $sUserId) {
            $aFilter['blog_type'][] = 'close';
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Возвращает количество топиков которые создал юзер
     *
     * @param int $sUserId ID пользователя
     * @param int $iPublish Флаг публикации топика
     * @return array
     */
    public function GetCountTopicsPersonalByUser($sUserId, $iPublish)
    {
        $aFilter = array(
            'topic_publish' => $iPublish,
            'user_id' => $sUserId,
            'blog_type' => array('open', 'personal'),
        );
        /**
         * Если пользователь смотрит свой профиль, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent && $this->oUserCurrent->getId() == $sUserId) {
            $aFilter['blog_type'][] = 'close';
        }
        $s = Cache::keyPart($aFilter);
        if (false === ($data = Cache::Get("Topic:count_user_{$s}"))) {
            $data = $this->oMapperTopic->GetCountTopics($aFilter);
            Cache::Set($data, "Topic:count_user_{$s}", array("topic_update_user_{$sUserId}"), 60 * 60 * 24);
        }
        return $data;
    }

    /**
     * Получает список топиков из указанного блога
     *
     * @param  int $iBlogId ID блога
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  array $aAllowData Список типов данных для подгрузки в топики
     * @param  bool $bIdsOnly Возвращать только ID или список объектов
     * @return array
     */
    public function GetTopicsByBlogId($iBlogId, $iPage = 0, $iPerPage = 0, $aAllowData = array(), $bIdsOnly = true)
    {
        $aFilter = array('blog_id' => $iBlogId);

        if (!$aTopics = $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage, $aAllowData)) {
            return false;
        }

        return ($bIdsOnly)
            ? array_keys($aTopics['collection'])
            : $aTopics;
    }

    /**
     * Список топиков из коллективных блогов
     *
     * @param int $iPage Номер страницы
     * @param int $iPerPage Количество элементов на страницу
     * @param string $sShowType Тип выборки топиков
     * @param string $sPeriod Период в виде секунд или конкретной даты
     * @return array
     */
    public function GetTopicsCollective($iPage, $iPerPage, $sShowType = 'good', $sPeriod = null)
    {
        if (is_numeric($sPeriod)) {
            // количество последних секунд
            $sPeriod = date("Y-m-d H:00:00", time() - $sPeriod);
        }
        $aFilter = array(
            'blog_type' => array(
                'open',
            ),
            'topic_publish' => 1,
        );
        if ($sPeriod) {
            $aFilter['topic_date_more'] = $sPeriod;
        }
        switch ($sShowType) {
            case 'good':
                $aFilter['topic_rating'] = array(
                    'value' => Config::Get('module.blog.collective_good'),
                    'type' => 'top',
                );
                break;
            case 'bad':
                $aFilter['topic_rating'] = array(
                    'value' => Config::Get('module.blog.collective_good'),
                    'type' => 'down',
                );
                break;
            case 'new':
                $aFilter['topic_new'] = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
                break;
            case 'newall':
                // нет доп фильтра
                break;
            case 'discussed':
                $aFilter['order'] = array('t.topic_count_comment desc', 't.topic_id desc');
                break;
            case 'top':
                $aFilter['order'] = array('t.topic_rating desc', 't.topic_id desc');
                break;
            default:
                break;
        }
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает число новых топиков в коллективных блогах
     *
     * @return int
     */
    public function GetCountTopicsCollectiveNew()
    {
        $sDate = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
        $aFilter = array(
            'blog_type' => array(
                'open',
            ),
            'topic_publish' => 1,
            'topic_new' => $sDate,
        );
        /**
         * Если пользователь авторизирован, то добавляем в выдачу
         * закрытые блоги в которых он состоит
         */
        if ($this->oUserCurrent) {
            $aOpenBlogs = $this->Blog()->GetAccessibleBlogsByUser($this->oUserCurrent);
            if (count($aOpenBlogs)) $aFilter['blog_type']['close'] = $aOpenBlogs;
        }
        return $this->GetCountTopicsByFilter($aFilter);
    }

    /**
     * Получает топики по рейтингу и дате
     *
     * @param string $sDate Дата
     * @param int $iLimit Количество
     * @return array
     */
    public function GetTopicsRatingByDate($sDate, $iLimit = 20)
    {
        /**
         * Получаем список блогов, топики которых нужно исключить из выдачи
         */
        $aCloseBlogs = ($this->oUserCurrent)
            ? $this->Blog()->GetInaccessibleBlogsByUser($this->oUserCurrent)
            : $this->Blog()->GetInaccessibleBlogsByUser();

        $s = 'close=' . Cache::keyPart($aCloseBlogs);

        if (false === ($data = Cache::Get("Topic:rating_{$sDate}_{$iLimit}_{$s}"))) {
            $data = $this->oMapperTopic->GetTopicsRatingByDate($sDate, $iLimit, $aCloseBlogs);
            Cache::Set($data, "Topic:rating_{$sDate}_{$iLimit}_{$s}", array('topic_update'), 60 * 60 * 24 * 2);
        }
        $data = $this->GetTopicsAdditionalData($data);
        return $data;
    }

    /**
     * Список топиков из блога
     *
     * @param ModuleBlog_EntityBlog $oBlog Объект блога
     * @param int $iPage Номер страницы
     * @param int $iPerPage Количество элементов на страницу
     * @param string $sShowType Тип выборки топиков
     * @param string $sPeriod Период в виде секунд или конкретной даты
     * @return array
     */
    public function GetTopicsByBlog($oBlog, $iPage, $iPerPage, $sShowType = 'good', $sPeriod = null)
    {
        if (is_numeric($sPeriod)) {
            // количество последних секунд
            $sPeriod = date("Y-m-d H:00:00", time() - $sPeriod);
        }
        $aFilter = array(
            'topic_publish' => 1,
            'blog_id' => $oBlog->getId(),
        );
        if ($sPeriod) {
            $aFilter['topic_date_more'] = $sPeriod;
        }
        switch ($sShowType) {
            case 'good':
                $aFilter['topic_rating'] = array(
                    'value' => Config::Get('module.blog.collective_good'),
                    'type' => 'top',
                );
                break;
            case 'bad':
                $aFilter['topic_rating'] = array(
                    'value' => Config::Get('module.blog.collective_good'),
                    'type' => 'down',
                );
                break;
            case 'new':
                $aFilter['topic_new'] = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
                break;
            case 'newall':
                // нет доп фильтра
                break;
            case 'discussed':
                $aFilter['order'] = array('t.topic_count_comment desc', 't.topic_id desc');
                break;
            case 'top':
                $aFilter['order'] = array('t.topic_rating desc', 't.topic_id desc');
                break;
            default:
                break;
        }
        return $this->GetTopicsByFilter($aFilter, $iPage, $iPerPage);
    }

    /**
     * Получает число новых топиков из блога
     *
     * @param ModuleBlog_EntityBlog $oBlog Объект блога
     * @return int
     */
    public function GetCountTopicsByBlogNew($oBlog)
    {
        $sDate = date("Y-m-d H:00:00", time() - Config::Get('module.topic.new_time'));
        $aFilter = array(
            'topic_publish' => 1,
            'blog_id' => $oBlog->getId(),
            'topic_new' => $sDate,

        );
        return $this->GetCountTopicsByFilter($aFilter);
    }

    /**
     * Получает список топиков по тегу
     *
     * @param  string $sTag Тег
     * @param  int $iPage Номер страницы
     * @param  int $iPerPage Количество элементов на страницу
     * @param  bool $bAddAccessible Указывает на необходимость добавить в выдачу топики,
     *                                из блогов доступных пользователю. При указании false,
     *                                в выдачу будут переданы только топики из общедоступных блогов.
     * @return array
     */
    public function GetTopicsByTag($sTag, $iPage, $iPerPage, $bAddAccessible = true)
    {
        $aCloseBlogs = ($this->oUserCurrent && $bAddAccessible)
            ? $this->Blog()->GetInaccessibleBlogsByUser($this->oUserCurrent)
            : $this->Blog()->GetInaccessibleBlogsByUser();

        $s = 'close=' . Cache::keyPart($aCloseBlogs);
        if (false === ($data = Cache::Get("Topic:tag_{$sTag}_{$iPage}_{$iPerPage}_{$s}"))) {
            $data = array('collection' => $this->oMapperTopic->GetTopicsByTag($sTag, $aCloseBlogs, $iCount, $iPage, $iPerPage), 'count' => $iCount);
            Cache::Set($data, "Topic:tag_{$sTag}_{$iPage}_{$iPerPage}_{$s}", array('topic_update', 'topic_new'), 60 * 60 * 24 * 2);
        }
        $data['collection'] = $this->GetTopicsAdditionalData($data['collection']);
        return $data;
    }

    /**
     * Получает список тегов топиков
     *
     * @param int $iLimit Количество
     * @param array $aExcludeTopic Список ID топиков для исключения
     * @return array
     */
    public function GetTopicTags($iLimit, $aExcludeTopic = array())
    {
        $s = 'exclude=' . Cache::keyPart($aExcludeTopic);
        if (false === ($data = Cache::Get("Tags:{$iLimit}_{$s}"))) {
            $data = $this->oMapperTopic->GetTopicTags($iLimit, $aExcludeTopic);
            Cache::Set($data, "Tags:{$iLimit}_{$s}", array('topic_update', 'topic_new'), 60 * 60 * 24 * 3);
        }
        return $data;
    }

    /**
     * Получает список тегов из топиков открытых блогов (open,personal)
     *
     * @param  int $iLimit Количество
     * @param  int|null $iUserId ID пользователя, чью теги получаем
     * @return array
     */
    public function GetOpenTopicTags($iLimit, $iUserId = null)
    {
        if (false === ($data = Cache::Get("Tags:{$iLimit}_{$iUserId}_open"))) {
            $data = $this->oMapperTopic->GetOpenTopicTags($iLimit, $iUserId);
            Cache::Set($data, "Tags:{$iLimit}_{$iUserId}_open", array('topic_update', 'topic_new'), 60 * 60 * 24 * 3);
        }
        return $data;
    }

    /**
     * Увеличивает у топика число комментов
     *
     * @param int $sTopicId ID топика
     * @return bool
     */
    public function increaseTopicCountComment($sTopicId)
    {
        Cache::Delete("Topic:{$sTopicId}");
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_update"));
        return $this->oMapperTopic->increaseTopicCountComment($sTopicId);
    }

    /**
     * Получает привязку топика к ибранному(добавлен ли топик в избранное у юзера)
     *
     * @param int $sTopicId ID топика
     * @param int $sUserId ID пользователя
     * @return ModuleFavourite_EntityFavourite
     */
    public function GetFavouriteTopic($sTopicId, $sUserId)
    {
        return $this->Favourite()->GetFavourite($sTopicId, 'topic', $sUserId);
    }

    /**
     * Получить список избранного по списку айдишников, но используя единый кеш
     *
     * @param array $aTopicId Список ID топиков
     * @param int $sUserId ID пользователя
     * @return array
     */
    public function GetFavouriteTopicsByArraySolid($aTopicId, $sUserId)
    {
        return $this->Favourite()->GetFavouritesByArraySolid($aTopicId, 'topic', $sUserId);
    }

    /**
     * Добавляет топик в избранное
     *
     * @param ModuleFavourite_EntityFavourite $oFavouriteTopic Объект избранного
     * @return bool
     */
    public function AddFavouriteTopic(ModuleFavourite_EntityFavourite $oFavouriteTopic)
    {
        return $this->Favourite()->AddFavourite($oFavouriteTopic);
    }

    /**
     * Удаляет топик из избранного
     *
     * @param ModuleFavourite_EntityFavourite $oFavouriteTopic Объект избранного
     * @return bool
     */
    public function DeleteFavouriteTopic(ModuleFavourite_EntityFavourite $oFavouriteTopic)
    {
        return $this->Favourite()->DeleteFavourite($oFavouriteTopic);
    }

    /**
     * Получает список тегов по первым буквам тега
     *
     * @param string $sTag Тэг
     * @param int $iLimit Количество
     * @return bool
     */
    public function GetTopicTagsByLike($sTag, $iLimit)
    {
        if (false === ($data = Cache::Get("Tags:like_{$sTag}_{$iLimit}"))) {
            $data = $this->oMapperTopic->GetTopicTagsByLike($sTag, $iLimit);
            Cache::Set($data, "Tags:like_{$sTag}_{$iLimit}", array("topic_update", "topic_new"), 60 * 60 * 24 * 3);
        }
        return $data;
    }

    /**
     * Обновляем/устанавливаем дату прочтения топика, если читаем его первый раз то добавляем
     *
     * @param ModuleTopic_EntityTopicRead $oTopicRead Объект факта чтения топика
     * @return bool
     */
    public function SetTopicRead(ModuleTopic_EntityTopicRead $oTopicRead)
    {
        if ($this->GetTopicRead($oTopicRead->getTopicId(), $oTopicRead->getUserId())) {
            Cache::Delete("Topic:read_{$oTopicRead->getTopicId()}_{$oTopicRead->getUserId()}");
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_read_user_{$oTopicRead->getUserId()}"));
            $this->oMapperTopic->UpdateTopicRead($oTopicRead);
        } else {
            Cache::Delete("Topic:read_{$oTopicRead->getTopicId()}_{$oTopicRead->getUserId()}");
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_read_user_{$oTopicRead->getUserId()}"));
            $this->oMapperTopic->AddTopicRead($oTopicRead);
        }
        return true;
    }

    /**
     * Получаем дату прочтения топика юзером
     *
     * @param int $sTopicId ID топика
     * @param int $sUserId ID пользователя
     * @return ModuleTopic_EntityTopicRead|null
     */
    public function GetTopicRead($sTopicId, $sUserId)
    {
        $data = $this->GetTopicsReadByArray($sTopicId, $sUserId);
        if (isset($data[$sTopicId])) {
            return $data[$sTopicId];
        }
        return null;
    }

    /**
     * Проверяет голосовал ли юзер за топик-вопрос
     *
     * @param int $sTopicId ID топика
     * @param int $sUserId ID пользователя
     * @return ModuleTopic_EntityTopicQuestionVote|null
     */
    public function GetTopicQuestionVote($sTopicId, $sUserId)
    {
        $data = $this->GetTopicsQuestionVoteByArray($sTopicId, $sUserId);
        if (isset($data[$sTopicId])) {
            return $data[$sTopicId];
        }
        return null;
    }

    /**
     * Добавляет факт голосования за топик-вопрос
     *
     * @param ModuleTopic_EntityTopicQuestionVote $oTopicQuestionVote Объект голосования в топике-опросе
     * @return bool
     */
    public function AddTopicQuestionVote(ModuleTopic_EntityTopicQuestionVote $oTopicQuestionVote)
    {
        Cache::Delete("Topic:question_vote_{$oTopicQuestionVote->getTopicId()}_{$oTopicQuestionVote->getVoterId()}");
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_question_vote_user_{$oTopicQuestionVote->getVoterId()}"));
        return $this->oMapperTopic->AddTopicQuestionVote($oTopicQuestionVote);
    }

    /**
     * Получает топик по уникальному хешу(текст топика)
     *
     * @param int $sUserId
     * @param string $sHash
     * @return ModuleTopic_EntityTopic|null
     */
    public function GetTopicUnique($sUserId, $sHash)
    {
        $sId = $this->oMapperTopic->GetTopicUnique($sUserId, $sHash);
        return $this->GetTopicById($sId);
    }

    /**
     * Рассылает уведомления о новом топике подписчикам блога
     *
     * @param ModuleBlog_EntityBlog $oBlog Объект блога
     * @param ModuleTopic_EntityTopic $oTopic Объект топика
     * @param ModuleUser_EntityUser $oUserTopic Объект пользователя
     */
    public function SendNotifyTopicNew($oBlog, $oTopic, $oUserTopic)
    {
        $aBlogUsersResult = $this->Blog()->GetBlogUsersByBlogId($oBlog->getId(), null, null); // нужно постранично пробегаться по всем
        $aBlogUsers = $aBlogUsersResult['collection'];
        foreach ($aBlogUsers as $oBlogUser) {
            if ($oBlogUser->getUserId() == $oUserTopic->getId()) {
                continue;
            }
            $this->Notify()->SendTopicNewToSubscribeBlog($oBlogUser->getUser(), $oTopic, $oBlog, $oUserTopic);
        }
        //отправляем создателю блога
        if ($oBlog->getOwnerId() != $oUserTopic->getId()) {
            $this->Notify()->SendTopicNewToSubscribeBlog($oBlog->getOwner(), $oTopic, $oBlog, $oUserTopic);
        }
    }

    /**
     * Возвращает список последних топиков пользователя, опубликованных не более чем $iTimeLimit секунд назад
     *
     * @param  int $sUserId ID пользователя
     * @param  int $iTimeLimit Число секунд
     * @param  int $iCountLimit Количество
     * @param  array $aAllowData Список типов данных для подгрузки в топики
     * @return array
     */
    public function GetLastTopicsByUserId($sUserId, $iTimeLimit, $iCountLimit = 1, $aAllowData = array())
    {
        $aFilter = array(
            'topic_publish' => 1,
            'user_id' => $sUserId,
            'topic_new' => date("Y-m-d H:i:s", time() - $iTimeLimit),
        );
        $aTopics = $this->GetTopicsByFilter($aFilter, 1, $iCountLimit, $aAllowData);

        return $aTopics;
    }

    /**
     * Перемещает топики в другой блог
     *
     * @param  array $aTopics Список ID топиков
     * @param  int $sBlogId ID блога
     * @return bool
     */
    public function MoveTopicsByArrayId($aTopics, $sBlogId)
    {
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_update", "topic_new_blog_{$sBlogId}"));
        if ($res = $this->oMapperTopic->MoveTopicsByArrayId($aTopics, $sBlogId)) {
            // перемещаем теги
            $this->oMapperTopic->MoveTopicsTagsByArrayId($aTopics, $sBlogId);
            // меняем target parent у комментов
            $this->Comment()->UpdateTargetParentByTargetId($sBlogId, 'topic', $aTopics);
            // меняем target parent у комментов в прямом эфире
            $this->Comment()->UpdateTargetParentByTargetIdOnline($sBlogId, 'topic', $aTopics);
            return $res;
        }
        return false;
    }

    /**
     * Перемещает топики в другой блог
     *
     * @param  int $sBlogId ID старого блога
     * @param  int $sBlogIdNew ID нового блога
     * @return bool
     */
    public function MoveTopics($sBlogId, $sBlogIdNew)
    {
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("topic_update", "topic_new_blog_{$sBlogId}", "topic_new_blog_{$sBlogIdNew}"));
        if ($res = $this->oMapperTopic->MoveTopics($sBlogId, $sBlogIdNew)) {
            // перемещаем теги
            $this->oMapperTopic->MoveTopicsTags($sBlogId, $sBlogIdNew);
            // меняем target parent у комментов
            $this->Comment()->MoveTargetParent($sBlogId, 'topic', $sBlogIdNew);
            // меняем target parent у комментов в прямом эфире
            $this->Comment()->MoveTargetParentOnline($sBlogId, 'topic', $sBlogIdNew);
            return $res;
        }
        return false;
    }

    /**
     * Загрузка изображений при написании топика
     *
     * @param  array $aFile Массив $_FILES
     * @param  ModuleUser_EntityUser $oUser Объект пользователя
     * @return string|bool
     */
    public function UploadTopicImageFile($aFile, $oUser)
    {
        $aArgs = array($aFile, $oUser);
        $result = false;

        if (is_array($aFile) && isset($aFile['tmp_name'])) {
            $sFileTmp = Config::Get('sys.cache.dir') . generateRandomString();
            if (move_uploaded_file($aFile['tmp_name'], $sFileTmp)) {
                $sDirUpload = $this->Image()->GetIdDir($oUser->getId());
                $aParams = $this->Image()->BuildParams('topic');

                if ($sFileImage = $this->Image()->Resize($sFileTmp, $sDirUpload, generateRandomString(6), Config::Get('view.img_max_width'), Config::Get('view.img_max_height'), Config::Get('view.img_resize_width'), null, true, $aParams)) {
                    @unlink($sFileTmp);
                    $result = $this->Image()->GetWebPath($sFileImage);
                } else {
                    @unlink($sFileTmp);
                }
            }
        }

        $this->Hook()->Run('module_topic_uploadtopicimagefile_after', array('result' => &$result, 'params' => $aArgs));
        return $result;
    }

    /**
     * Загрузка изображений по переданному URL
     *
     * @param  string $sUrl URL изображения
     * @param  ModuleUser_EntityUser $oUser
     * @return string|int
     */
    public function UploadTopicImageUrl($sUrl, $oUser)
    {
        /**
         * Проверяем, является ли файл изображением
         */
        if (!@getimagesize($sUrl)) {
            return ModuleImage::UPLOAD_IMAGE_ERROR_TYPE;
        }
        /**
         * Открываем файловый поток и считываем файл поблочно,
         * контролируя максимальный размер изображения
         */
        $oFile = fopen($sUrl, 'r');
        if (!$oFile) {
            return ModuleImage::UPLOAD_IMAGE_ERROR_READ;
        }

        $iMaxSizeKb = Config::Get('view.img_max_size_url');
        $iSizeKb = 0;
        $sContent = '';
        while (!feof($oFile) and $iSizeKb < $iMaxSizeKb) {
            $sContent .= fread($oFile, 1024 * 1);
            $iSizeKb++;
        }
        /**
         * Если конец файла не достигнут,
         * значит файл имеет недопустимый размер
         */
        if (!feof($oFile)) {
            return ModuleImage::UPLOAD_IMAGE_ERROR_SIZE;
        }
        fclose($oFile);
        /**
         * Создаем tmp-файл, для временного хранения изображения
         */
        $sFileTmp = Config::Get('sys.cache.dir') . generateRandomString();

        $fp = fopen($sFileTmp, 'w');
        fwrite($fp, $sContent);
        fclose($fp);

        $sDirSave = $this->Image()->GetIdDir($oUser->getId());
        $aParams = $this->Image()->BuildParams('topic');
        /**
         * Передаем изображение на обработку
         */
        if ($sFileImg = $this->Image()->Resize($sFileTmp, $sDirSave, generateRandomString(), Config::Get('view.img_max_width'), Config::Get('view.img_max_height'), Config::Get('view.img_resize_width'), null, true, $aParams)) {
            @unlink($sFileTmp);
            return $this->Image()->GetWebPath($sFileImg);
        }

        @unlink($sFileTmp);
        return ModuleImage::UPLOAD_IMAGE_ERROR;
    }

    /**
     * Добавить к топику изображение
     *
     * @param ModuleTopic_EntityTopicPhoto $oPhoto Объект фото к топику-фотосету
     * @return ModuleTopic_EntityTopicPhoto|bool
     */
    public function addTopicPhoto($oPhoto)
    {
        if ($sId = $this->oMapperTopic->addTopicPhoto($oPhoto)) {
            $oPhoto->setId($sId);
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("photoset_photo_update"));
            return $oPhoto;
        }
        return false;
    }

    /**
     * Получить изображение из фотосета по его id
     *
     * @param int $sId ID фото
     * @return ModuleTopic_EntityTopicPhoto|null
     */
    public function getTopicPhotoById($sId)
    {
        $aPhotos = $this->GetTopicPhotosByArrayId($sId);
        if (isset($aPhotos[$sId])) {
            return $aPhotos[$sId];
        }
        return null;
    }

    /**
     * Получить список изображений из фотосета по временному коду
     *
     * @param string $sTargetTmp Временный ключ
     * @return array
     */
    public function getPhotosByTargetTmp($sTargetTmp)
    {
        return $this->oMapperTopic->getPhotosByTargetTmp($sTargetTmp);
    }

    /**
     * Получить число изображений из фотосета по id топика
     *
     * @param int $iTopicId ID топика
     * @return int
     */
    public function getCountPhotosByTopicId($iTopicId)
    {
        return $this->oMapperTopic->getCountPhotosByTopicId($iTopicId);
    }

    /**
     * Получить число изображений из фотосета по id топика
     *
     * @param string $sTargetTmp Временный ключ
     * @return int
     */
    public function getCountPhotosByTargetTmp($sTargetTmp)
    {
        return $this->oMapperTopic->getCountPhotosByTargetTmp($sTargetTmp);
    }

    /**
     * Обновить данные по изображению
     *
     * @param ModuleTopic_EntityTopicPhoto $oPhoto Объект фото
     */
    public function updateTopicPhoto($oPhoto)
    {
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("photoset_photo_update"));
        $this->oMapperTopic->updateTopicPhoto($oPhoto);
    }

    /**
     * Загрузить изображение
     *
     * @param array $aFile Массив $_FILES
     * @return string|bool
     */
    public function UploadTopicPhoto($aFile)
    {
        if (!is_array($aFile) || !isset($aFile['tmp_name'])) {
            return false;
        }

        $sFileName = generateRandomString(10);
        $sPath = Config::Get('path.uploads.images') . '/topic/' . date('Y/m/d') . '/';

        if (!is_dir(Config::Get('path.root.server') . $sPath)) {
            mkdir(Config::Get('path.root.server') . $sPath, 0755, true);
        }

        $sFileTmp = Config::Get('path.root.server') . $sPath . $sFileName;
        if (!move_uploaded_file($aFile['tmp_name'], $sFileTmp)) {
            return false;
        }


        $aParams = $this->Image()->BuildParams('photoset');

        $oImage = $this->Image()->CreateImageObject($sFileTmp);
        /**
         * Если объект изображения не создан,
         * возвращаем ошибку
         */
        if ($sError = $oImage->get_last_error()) {
            // Вывод сообщения об ошибки, произошедшей при создании объекта изображения
            Message::AddError($sError, Lang::get('error'));
            @unlink($sFileTmp);
            return false;
        }
        /**
         * Превышает максимальные размеры из конфига
         */
        if (($oImage->get_image_params('width') > Config::Get('view.img_max_width')) or ($oImage->get_image_params('height') > Config::Get('view.img_max_height'))) {
            Message::AddError(Lang::get('topic_photoset_error_size'), Lang::get('error'));
            @unlink($sFileTmp);
            return false;
        }

        /**
         * Добавляем к загруженному файлу расширение
         */
        $sFile = $sFileTmp . '.' . $oImage->get_image_params('format');
        rename($sFileTmp, $sFile);

        $aSizes = Config::Get('module.topic.photoset.size');
        foreach ($aSizes as $aSize) {
            /**
             * Для каждого указанного в конфиге размера генерируем картинку
             */
            $sNewFileName = $sFileName . '_' . $aSize['w'];
            $oImage = $this->Image()->CreateImageObject($sFile);
            if ($aSize['crop']) {
                $this->Image()->CropProportion($oImage, $aSize['w'], $aSize['h'], true);
                $sNewFileName .= 'crop';
            }
            $this->Image()->Resize($sFile, $sPath, $sNewFileName, Config::Get('view.img_max_width'), Config::Get('view.img_max_height'), $aSize['w'], $aSize['h'], true, $aParams, $oImage);
        }
        return $this->Image()->GetWebPath($sFile);
    }

    /**
     * Пересчитывает счетчик избранных топиков
     *
     * @return bool
     */
    public function RecalculateFavourite()
    {
        return $this->oMapperTopic->RecalculateFavourite();
    }

    /**
     * Пересчитывает счетчики голосований
     *
     * @return bool
     */
    public function RecalculateVote()
    {
        return $this->oMapperTopic->RecalculateVote();
    }

    /**
     * Алиас для корректной работы ORM
     *
     * @param array $aTopocId Список ID топиков
     * @return array
     */
    public function GetTopicItemsByArrayId($aTopocId)
    {
        return $this->GetTopicsByArrayId($aTopocId);
    }
}