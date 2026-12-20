<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
use Imaginaria\Module\Acl\ACL as ModuleACL;
use Imaginaria\Module\Image\Image as ModuleImage;
use Imaginaria\Module\Topic\Entity\Topic as ModuleTopic_EntityTopic;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

use Imaginaria\Lang;
use Imaginaria\Message;

/**
 * Экшен обработки ajax запросов
 * Ответ отдает в JSON фомате
 *
 * @package actions
 * @since 1.0
 */
class Ajax extends Action
{
    /**
     * Текущий пользователь
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;

    /**
     * Инициализация
     */
    public function Init()
    {
        /**
         * Устанавливаем формат ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Получаем текущего пользователя
         */
        $this->oUserCurrent = $this->User()->GetUserCurrent();
    }

    /**
     * Регистрация эвентов
     *
     * @throws \Exception
     */
    protected function RegisterEvent()
    {
        $this->AddEventPreg('/^vote$/i', '/^comment$/', 'EventVoteComment');
        $this->AddEventPreg('/^vote$/i', '/^topic$/', 'EventVoteTopic');
        $this->AddEventPreg('/^vote$/i', '/^blog$/', 'EventVoteBlog');
        $this->AddEventPreg('/^vote$/i', '/^user$/', 'EventVoteUser');
        $this->AddEventPreg('/^vote$/i', '/^question$/', 'EventVoteQuestion');

        $this->AddEventPreg('/^favourite$/i', '/^save-tags/', 'EventFavouriteSaveTags');
        $this->AddEventPreg('/^favourite$/i', '/^topic$/', 'EventFavouriteTopic');
        $this->AddEventPreg('/^favourite$/i', '/^comment$/', 'EventFavouriteComment');
        $this->AddEventPreg('/^favourite$/i', '/^talk$/', 'EventFavouriteTalk');

        $this->AddEventPreg('/^stream$/i', '/^comment$/', 'EventStreamComment');
        $this->AddEventPreg('/^stream$/i', '/^topic$/', 'EventStreamTopic');

        $this->AddEventPreg('/^blogs$/i', '/^top$/', 'EventBlogsTop');
        $this->AddEventPreg('/^blogs$/i', '/^self$/', 'EventBlogsSelf');
        $this->AddEventPreg('/^blogs$/i', '/^join$/', 'EventBlogsJoin');

        $this->AddEventPreg('/^preview$/i', '/^text$/', 'EventPreviewText');
        $this->AddEventPreg('/^preview$/i', '/^topic/', 'EventPreviewTopic');

        $this->AddEventPreg('/^upload$/i', '/^image$/', 'EventUploadImage');

        $this->AddEventPreg('/^autocompleter$/i', '/^tag$/', 'EventAutocompleterTag');
        $this->AddEventPreg('/^autocompleter$/i', '/^user$/', 'EventAutocompleterUser');
        $this->AddEventPreg('/^render$/i', '/^users$/', 'EventRenderUsers');

        $this->AddEventPreg('/^comment$/i', '/^delete$/', 'EventCommentDelete');
        $this->AddEventPreg('/^comment$/i', '/^edit$/', 'EventCommentEdit');
        $this->AddEventPreg('/^comment$/i', '/^history$/', 'EventCommentHistory');
        $this->AddEventPreg('/^comment$/i', '/^source$/', 'EventCommentSource');

        $this->AddEventPreg('/^geo/i', '/^get/', '/^regions$/', 'EventGeoGetRegions');
        $this->AddEventPreg('/^geo/i', '/^get/', '/^cities/', 'EventGeoGetCities');

        $this->AddEventPreg('/^infobox/i', '/^info/', '/^blog/', 'EventInfoboxInfoBlog');
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Вывод информации о блоге
     */
    protected function EventInfoboxInfoBlog()
    {
        /**
         * Если блог существует и он не персональный
         */
        if (!is_string(getRequest('iBlogId'))) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }

        if (!($oBlog = $this->Blog()->GetBlogById(getRequest('iBlogId'))) or $oBlog->getType() == 'personal') {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }

        /**
         * Получаем локальный вьюер для рендеринга шаблона
         */
        $oViewer = $this->Viewer()->GetLocalViewer();

        $oViewer->Assign('oBlog', $oBlog);
        if ($oBlog->getType() != 'close' or $oBlog->getUserIsJoin()) {

            // Получаем последний топик
            $aResult = $this->Topic()->GetTopicsByFilter(['blog_id' => $oBlog->getId(), 'topic_publish' => 1], 1, 1);
            $oViewer->Assign('oTopicLast', reset($aResult['collection']));
        }
        $oViewer->Assign('oUserCurrent', $this->oUserCurrent);

        // Устанавливаем переменные для ajax ответа
        $this->Viewer()->AssignAjax('sText', $oViewer->Fetch("infobox.info.blog.tpl"));
    }

    /**
     * Получение списка регионов по стране
     */
    protected function EventGeoGetRegions()
    {
        $iCountryId = getRequestStr('country');
        $iLimit = 200;
        if (is_numeric(getRequest('limit')) and getRequest('limit') > 0) {
            $iLimit = getRequest('limit');
        }
        /**
         * Находим страну
         */
        if (!($oCountry = $this->Geo()->GetGeoObject('country', $iCountryId))) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Получаем список регионов
         */
        $aResult = $this->Geo()->GetRegions(array('country_id' => $oCountry->getId()), array('sort' => 'asc'), 1, $iLimit);
        $aRegions = array();
        foreach ($aResult['collection'] as $oObject) {
            $aRegions[] = array(
                'id' => $oObject->getId(),
                'name' => $oObject->getName(),
            );
        }
        /**
         * Устанавливаем переменные для ajax ответа
         */
        $this->Viewer()->AssignAjax('aRegions', $aRegions);
    }

    /**
     * Получение списка городов по региону
     */
    protected function EventGeoGetCities()
    {
        $iRegionId = getRequestStr('region');
        $iLimit = 500;
        if (is_numeric(getRequest('limit')) and getRequest('limit') > 0) {
            $iLimit = getRequest('limit');
        }
        /**
         * Находим регион
         */
        if (!($oRegion = $this->Geo()->GetGeoObject('region', $iRegionId))) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Получаем города
         */
        $aResult = $this->Geo()->GetCities(array('region_id' => $oRegion->getId()), array('sort' => 'asc'), 1, $iLimit);
        $aCities = array();
        foreach ($aResult['collection'] as $oObject) {
            $aCities[] = array(
                'id' => $oObject->getId(),
                'name' => $oObject->getName(),
            );
        }
        /**
         * Устанавливаем переменные для ajax ответа
         */
        $this->Viewer()->AssignAjax('aCities', $aCities);
    }

    /**
     * Проверяет допустимость значения голоса с учётом режима only_upvote.
     *
     * @param mixed $iValue
     * @return bool
     */
    protected function CheckVoteValueAllowed($iValue): bool
    {
        if ($this->Vote()->ValidateVoteValue($iValue, $this->oUserCurrent)) {
            return true;
        }
        Message::AddErrorSingle(Lang::get('vote_error_only_upvote'), Lang::get('attention'));
        return false;
    }

    /**
     * Голосование за комментарий
     *
     */
    protected function EventVoteComment()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }

        /**
         * Комментарий существует?
         */
        if (!($oComment = $this->Comment()->GetCommentById(getRequestStr('idComment', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('comment_vote_error_noexists'), Lang::get('error'));
            return;
        }

        /**
         * Голосует автор комментария?
         */
        if ($oComment->getUserId() == $this->oUserCurrent->getId()) {
            Message::AddErrorSingle(Lang::get('comment_vote_error_self'), Lang::get('attention'));
            return;
        }

        /**
         * Пользователь уже голосовал?
         */
        if ($oTopicCommentVote = $this->Vote()->GetVote($oComment->getId(), 'comment', $this->oUserCurrent->getId())) {
            Message::AddErrorSingle(Lang::get('comment_vote_error_already'), Lang::get('attention'));
            return;
        }

        /**
         * Время голосования истекло?
         */
        if (strtotime($oComment->getDate()) <= time() - Config::Get('acl.vote.comment.limit_time')) {
            Message::AddErrorSingle(Lang::get('comment_vote_error_time'), Lang::get('attention'));
            return;
        }

        /**
         * Пользователь имеет право голоса?
         */
        if (!$this->ACL()->CanVoteComment($this->oUserCurrent, $oComment)) {
            Message::AddErrorSingle(Lang::get('comment_vote_error_acl'), Lang::get('attention'));
            return;
        }

        /**
         * Как именно голосует пользователь
         */
        $iValue = getRequestStr('value', null, 'post');
        if (!in_array($iValue, array('1', '-1'))) {
            Message::AddErrorSingle(Lang::get('comment_vote_error_value'), Lang::get('attention'));
            return;
        }
        if (!$this->CheckVoteValueAllowed($iValue)) {
            return;
        }

        /**
         * Голосуем
         */
        $oTopicCommentVote = Engine::GetEntity('Vote');
        $oTopicCommentVote->setTargetId($oComment->getId());
        $oTopicCommentVote->setTargetType('comment');
        $oTopicCommentVote->setVoterId($this->oUserCurrent->getId());
        $oTopicCommentVote->setDirection($iValue);
        $oTopicCommentVote->setDate(date("Y-m-d H:i:s"));
        $iVal = (float)$this->Rating()->VoteComment($this->oUserCurrent, $oComment, $iValue);
        $oTopicCommentVote->setValue($iVal);

        $oComment->setCountVote($oComment->getCountVote() + 1);
        if ($this->Vote()->AddVote($oTopicCommentVote) and $this->Comment()->UpdateComment($oComment)) {
            Message::AddNoticeSingle(Lang::get('comment_vote_ok'), Lang::get('attention'));
            $this->Viewer()->AssignAjax('iRating', $oComment->getRating());
            /**
             * Добавляем событие в ленту
             */
            $this->Stream_write($oTopicCommentVote->getVoterId(), 'vote_comment', $oComment->getId());
        } else {
            Message::AddErrorSingle(Lang::get('comment_vote_error'), Lang::get('error'));
            return;
        }
    }

    /**
     * Голосование за топик
     *
     */
    protected function EventVoteTopic()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Топик существует?
         */
        if (!($oTopic = $this->Topic()->GetTopicById(getRequestStr('idTopic', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Голосует автор топика?
         */
        if ($oTopic->getUserId() == $this->oUserCurrent->getId()) {
            Message::AddErrorSingle(Lang::get('topic_vote_error_self'), Lang::get('attention'));
            return;
        }
        /**
         * Пользователь уже голосовал?
         */
        if ($oTopicVote = $this->Vote()->GetVote($oTopic->getId(), 'topic', $this->oUserCurrent->getId())) {
            Message::AddErrorSingle(Lang::get('topic_vote_error_already'), Lang::get('attention'));
            return;
        }
        /**
         * Время голосования истекло?
         */
        if (strtotime($oTopic->getDateAdd()) <= time() - Config::Get('acl.vote.topic.limit_time')) {
            Message::AddErrorSingle(Lang::get('topic_vote_error_time'), Lang::get('attention'));
            return;
        }
        /**
         * Как проголосовал пользователь
         */
        $iValue = getRequestStr('value', null, 'post');
        if (!in_array($iValue, array('1', '-1', '0'))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('attention'));
            return;
        }
        if (!$this->CheckVoteValueAllowed($iValue)) {
            return;
        }
        /**
         * Права на голосование
         */
        if (!$this->ACL()->CanVoteTopic($this->oUserCurrent, $oTopic) and $iValue) {
            Message::AddErrorSingle(Lang::get('topic_vote_error_acl'), Lang::get('attention'));
            return;
        }
        /**
         * Голосуем
         */
        $oTopicVote = Engine::GetEntity('Vote');
        $oTopicVote->setTargetId($oTopic->getId());
        $oTopicVote->setTargetType('topic');
        $oTopicVote->setVoterId($this->oUserCurrent->getId());
        $oTopicVote->setDirection($iValue);
        $oTopicVote->setDate(date("Y-m-d H:i:s"));
        $iVal = 0;
        if ($iValue != 0) {
            $iVal = (float)$this->Rating()->VoteTopic($this->oUserCurrent, $oTopic, $iValue);
        }
        $oTopicVote->setValue($iVal);
        $oTopic->setCountVote($oTopic->getCountVote() + 1);
        if ($iValue == 1) {
            $oTopic->setCountVoteUp($oTopic->getCountVoteUp() + 1);
        } elseif ($iValue == -1) {
            $oTopic->setCountVoteDown($oTopic->getCountVoteDown() + 1);
        } elseif ($iValue == 0) {
            $oTopic->setCountVoteAbstain($oTopic->getCountVoteAbstain() + 1);
        }
        if ($this->Vote()->AddVote($oTopicVote) and $this->Topic()->UpdateTopic($oTopic)) {
            if ($iValue) {
                Message::AddNoticeSingle(Lang::get('topic_vote_ok'), Lang::get('attention'));
            } else {
                Message::AddNoticeSingle(Lang::get('topic_vote_ok_abstain'), Lang::get('attention'));
            }
            $this->Viewer()->AssignAjax('iRating', $oTopic->getRating());
            /**
             * Добавляем событие в ленту
             */
            $this->Stream_write($oTopicVote->getVoterId(), 'vote_topic', $oTopic->getId());
        } else {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
    }

    /**
     * Голосование за блог
     *
     */
    protected function EventVoteBlog()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Блог существует?
         */
        if (!($oBlog = $this->Blog()->GetBlogById(getRequestStr('idBlog', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Голосует за свой блог?
         */
        if ($oBlog->getOwnerId() == $this->oUserCurrent->getId()) {
            Message::AddErrorSingle(Lang::get('blog_vote_error_self'), Lang::get('attention'));
            return;
        }
        /**
         * Уже голосовал?
         */
        if ($oBlogVote = $this->Vote()->GetVote($oBlog->getId(), 'blog', $this->oUserCurrent->getId())) {
            Message::AddErrorSingle(Lang::get('blog_vote_error_already'), Lang::get('attention'));
            return;
        }
        /**
         * Имеет право на голосование?
         */
        switch ($this->ACL()->CanVoteBlog($this->oUserCurrent, $oBlog)) {
            case ModuleACL::CAN_VOTE_BLOG_TRUE:
                $iValue = getRequestStr('value', null, 'post');
                if (in_array($iValue, array('1', '-1'))) {
                    if (!$this->CheckVoteValueAllowed($iValue)) {
                        return;
                    }
                    $oBlogVote = Engine::GetEntity('Vote');
                    $oBlogVote->setTargetId($oBlog->getId());
                    $oBlogVote->setTargetType('blog');
                    $oBlogVote->setVoterId($this->oUserCurrent->getId());
                    $oBlogVote->setDirection($iValue);
                    $oBlogVote->setDate(date("Y-m-d H:i:s"));
                    $iVal = (float)$this->Rating()->VoteBlog($this->oUserCurrent, $oBlog, $iValue);
                    $oBlogVote->setValue($iVal);
                    $oBlog->setCountVote($oBlog->getCountVote() + 1);
                    if ($this->Vote()->AddVote($oBlogVote) and $this->Blog()->UpdateBlog($oBlog)) {
                        $this->Viewer()->AssignAjax('iCountVote', $oBlog->getCountVote());
                        $this->Viewer()->AssignAjax('iRating', $oBlog->getRating());
                        Message::AddNoticeSingle(Lang::get('blog_vote_ok'), Lang::get('attention'));
                        /**
                         * Добавляем событие в ленту
                         */
                        $this->Stream_write($oBlogVote->getVoterId(), 'vote_blog', $oBlog->getId());
                    } else {
                        Message::AddErrorSingle(Lang::get('system_error'), Lang::get('attention'));
                        return;
                    }
                } else {
                    Message::AddErrorSingle(Lang::get('system_error'), Lang::get('attention'));
                    return;
                }
                break;
            case ModuleACL::CAN_VOTE_BLOG_ERROR_CLOSE:
                Message::AddErrorSingle(Lang::get('blog_vote_error_close'), Lang::get('attention'));
                return;
                break;

            default:
            case ModuleACL::CAN_VOTE_BLOG_FALSE:
                Message::AddErrorSingle(Lang::get('blog_vote_error_acl'), Lang::get('attention'));
                return;
                break;
        }
    }

    /**
     * Голосование за пользователя
     *
     */
    protected function EventVoteUser()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Пользователь существует?
         */
        if (!($oUser = $this->User()->GetUserById(getRequestStr('idUser', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Голосует за себя?
         */
        if ($oUser->getId() == $this->oUserCurrent->getId()) {
            Message::AddErrorSingle(Lang::get('user_vote_error_self'), Lang::get('attention'));
            return;
        }
        /**
         * Уже голосовал?
         */
        if ($oUserVote = $this->Vote()->GetVote($oUser->getId(), 'user', $this->oUserCurrent->getId())) {
            Message::AddErrorSingle(Lang::get('user_vote_error_already'), Lang::get('attention'));
            return;
        }
        /**
         * Имеет право на голосование?
         */
        if (!$this->ACL()->CanVoteUser($this->oUserCurrent, $oUser)) {
            Message::AddErrorSingle(Lang::get('user_vote_error_acl'), Lang::get('attention'));
            return;
        }
        /**
         * Как проголосовал
         */
        $iValue = getRequestStr('value', null, 'post');
        if (!in_array($iValue, array('1', '-1'))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('attention'));
            return;
        }
        if (!$this->CheckVoteValueAllowed($iValue)) {
            return;
        }
        /**
         * Голосуем
         */
        $oUserVote = Engine::GetEntity('Vote');
        $oUserVote->setTargetId($oUser->getId());
        $oUserVote->setTargetType('user');
        $oUserVote->setVoterId($this->oUserCurrent->getId());
        $oUserVote->setDirection($iValue);
        $oUserVote->setDate(date("Y-m-d H:i:s"));
        $iVal = (float)$this->Rating()->VoteUser($this->oUserCurrent, $oUser, $iValue);
        $oUserVote->setValue($iVal);
        //$oUser->setRating($oUser->getRating()+$iValue);
        $oUser->setCountVote($oUser->getCountVote() + 1);
        if ($this->Vote()->AddVote($oUserVote) and $this->User()->Update($oUser)) {
            Message::AddNoticeSingle(Lang::get('user_vote_ok'), Lang::get('attention'));
            $this->Viewer()->AssignAjax('iRating', $oUser->getRating());
            $this->Viewer()->AssignAjax('iSkill', $oUser->getSkill());
            $this->Viewer()->AssignAjax('iCountVote', $oUser->getCountVote());
            /**
             * Добавляем событие в ленту
             */

            //@todo: IMKA 2.0 - проверять настройку в конфиге
            $this->Stream_write($oUserVote->getVoterId(), 'vote_user', $oUser->getId());
        } else {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
    }

    /**
     * Голосование за вариант ответа в опросе
     *
     */
    protected function EventVoteQuestion()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Параметры голосования
         */
        $idAnswer = getRequestStr('idAnswer', null, 'post');
        $idTopic = getRequestStr('idTopic', null, 'post');
        /**
         * Топик существует?
         */
        if (!($oTopic = $this->Topic()->GetTopicById($idTopic))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Тип топика - опрос?
         */
        if ($oTopic->getType() != 'question') {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Уже голосовал?
         */
        if ($oTopicQuestionVote = $this->Topic()->GetTopicQuestionVote($oTopic->getId(), $this->oUserCurrent->getId())) {
            Message::AddErrorSingle(Lang::get('topic_question_vote_already'), Lang::get('error'));
            return;
        }
        /**
         * Вариант ответа
         */
        $aAnswer = $oTopic->getQuestionAnswers();
        if (!isset($aAnswer[$idAnswer]) and $idAnswer != -1) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }

        if ($idAnswer == -1) {
            $oTopic->setQuestionCountVoteAbstain($oTopic->getQuestionCountVoteAbstain() + 1);
        } else {
            $oTopic->increaseQuestionAnswerVote($idAnswer);
        }
        $oTopic->setQuestionCountVote($oTopic->getQuestionCountVote() + 1);
        /**
         * Голосуем(отвечаем на опрос)
         */
        $oTopicQuestionVote = Engine::GetEntity('Topic_TopicQuestionVote');
        $oTopicQuestionVote->setTopicId($oTopic->getId());
        $oTopicQuestionVote->setVoterId($this->oUserCurrent->getId());
        $oTopicQuestionVote->setAnswer($idAnswer);

        if ($this->Topic()->AddTopicQuestionVote($oTopicQuestionVote) and $this->Topic_updateTopic($oTopic)) {
            Message::AddNoticeSingle(Lang::get('topic_question_vote_ok'), Lang::get('attention'));
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('oTopic', $oTopic);
            $this->Viewer()->AssignAjax('sText', $oViewer->Fetch("question_result.tpl"));
        } else {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
    }

    /**
     * Сохраняет теги для избранного
     *
     */
    protected function EventFavouriteSaveTags()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Объект уже должен быть в избранном
         */
        if ($oFavourite = $this->Favourite()->GetFavourite(getRequestStr('target_id'), getRequestStr('target_type'), $this->oUserCurrent->getId())) {
            /**
             * Обрабатываем теги
             */
            $aTags = explode(',', trim(getRequestStr('tags'), "\r\n\t\0\x0B ."));
            $aTagsNew = array();
            $aTagsNewLow = array();
            $aTagsReturn = array();
            foreach ($aTags as $sTag) {
                $sTag = trim($sTag);
                if (func_check($sTag, 'text', 2, 50) and !in_array(mb_strtolower($sTag, 'UTF-8'), $aTagsNewLow)) {
                    $sTagEsc = htmlspecialchars($sTag);
                    $aTagsNew[] = $sTagEsc;
                    $aTagsReturn[] = array(
                        'tag' => $sTagEsc,
                        'url' => $this->oUserCurrent->getUserWebPath() . 'favourites/' . $oFavourite->getTargetType() . 's/tag/' . $sTagEsc . '/', // костыль для URL с множественным числом
                    );
                    $aTagsNewLow[] = mb_strtolower($sTag, 'UTF-8');
                }
            }
            if (!count($aTagsNew)) {
                $oFavourite->setTags('');
            } else {
                $oFavourite->setTags(join(',', $aTagsNew));
            }
            $this->Viewer()->AssignAjax('aTags', $aTagsReturn);
            $this->Favourite()->UpdateFavourite($oFavourite);
            return;
        }
        Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
    }

    /**
     * Обработка избранного - топик
     *
     */
    protected function EventFavouriteTopic()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Можно только добавить или удалить из избранного
         */
        $iType = getRequestStr('type', null, 'post');
        if (!in_array($iType, array('1', '0'))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Топик существует?
         */
        if (!($oTopic = $this->Topic()->GetTopicById(getRequestStr('idTopic', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Пропускаем топик из черновиков
         */
        if (!$oTopic->getPublish()) {
            Message::AddErrorSingle(Lang::get('error_favorite_topic_is_draft'), Lang::get('error'));
            return;
        }
        /**
         * Топик уже в избранном?
         */
        $oFavouriteTopic = $this->Topic()->GetFavouriteTopic($oTopic->getId(), $this->oUserCurrent->getId());
        if (!$oFavouriteTopic and $iType) {
            $oFavouriteTopicNew = Engine::GetEntity('Favourite',
                array(
                    'target_id' => $oTopic->getId(),
                    'user_id' => $this->oUserCurrent->getId(),
                    'target_type' => 'topic',
                    'target_publish' => $oTopic->getPublish()
                )
            );
            $oTopic->setCountFavourite($oTopic->getCountFavourite() + 1);
            if ($this->Topic()->AddFavouriteTopic($oFavouriteTopicNew) and $this->Topic()->UpdateTopic($oTopic)) {
                Message::AddNoticeSingle(Lang::get('topic_favourite_add_ok'), Lang::get('attention'));
                $this->Viewer()->AssignAjax('bState', true);
                $this->Viewer()->AssignAjax('iCount', $oTopic->getCountFavourite());
            } else {
                Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
                return;
            }
        }
        if (!$oFavouriteTopic and !$iType) {
            Message::AddErrorSingle(Lang::get('topic_favourite_add_no'), Lang::get('error'));
            return;
        }
        if ($oFavouriteTopic and $iType) {
            Message::AddErrorSingle(Lang::get('topic_favourite_add_already'), Lang::get('error'));
            return;
        }
        if ($oFavouriteTopic and !$iType) {
            $oTopic->setCountFavourite($oTopic->getCountFavourite() - 1);
            if ($this->Topic()->DeleteFavouriteTopic($oFavouriteTopic) and $this->Topic()->UpdateTopic($oTopic)) {
                Message::AddNoticeSingle(Lang::get('topic_favourite_del_ok'), Lang::get('attention'));
                $this->Viewer()->AssignAjax('bState', false);
                $this->Viewer()->AssignAjax('iCount', $oTopic->getCountFavourite());
            } else {
                Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
                return;
            }
        }
    }

    /**
     * Обработка избранного - комментарий
     *
     */
    protected function EventFavouriteComment()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Можно только добавить или удалить из избранного
         */
        $iType = getRequestStr('type', null, 'post');
        if (!in_array($iType, array('1', '0'))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Комментарий существует?
         */
        if (!($oComment = $this->Comment()->GetCommentById(getRequestStr('idComment', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Комментарий уже в избранном?
         */
        $oFavouriteComment = $this->Comment()->GetFavouriteComment($oComment->getId(), $this->oUserCurrent->getId());
        if (!$oFavouriteComment and $iType) {
            $oFavouriteCommentNew = Engine::GetEntity('Favourite',
                array(
                    'target_id' => $oComment->getId(),
                    'target_type' => 'comment',
                    'user_id' => $this->oUserCurrent->getId(),
                    'target_publish' => $oComment->getPublish()
                )
            );
            $oComment->setCountFavourite($oComment->getCountFavourite() + 1);
            if ($this->Comment()->AddFavouriteComment($oFavouriteCommentNew) and $this->Comment()->UpdateComment($oComment)) {
                Message::AddNoticeSingle(Lang::get('comment_favourite_add_ok'), Lang::get('attention'));
                $this->Viewer()->AssignAjax('bState', true);
                $this->Viewer()->AssignAjax('iCount', $oComment->getCountFavourite());
            } else {
                Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
                return;
            }
        }
        if (!$oFavouriteComment and !$iType) {
            Message::AddErrorSingle(Lang::get('comment_favourite_add_no'), Lang::get('error'));
            return;
        }
        if ($oFavouriteComment and $iType) {
            Message::AddErrorSingle(Lang::get('comment_favourite_add_already'), Lang::get('error'));
            return;
        }
        if ($oFavouriteComment and !$iType) {
            $oComment->setCountFavourite($oComment->getCountFavourite() - 1);
            if ($this->Comment()->DeleteFavouriteComment($oFavouriteComment) and $this->Comment()->UpdateComment($oComment)) {
                Message::AddNoticeSingle(Lang::get('comment_favourite_del_ok'), Lang::get('attention'));
                $this->Viewer()->AssignAjax('bState', false);
                $this->Viewer()->AssignAjax('iCount', $oComment->getCountFavourite());
            } else {
                Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
                return;
            }
        }
    }

    /**
     * Обработка избранного - личное сообщение
     *
     */
    protected function EventFavouriteTalk()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Можно только добавить или удалить из избранного
         */
        $iType = getRequestStr('type', null, 'post');
        if (!in_array($iType, array('1', '0'))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         *    Сообщение существует?
         */
        if (!($oTalk = $this->Talk()->GetTalkById(getRequestStr('idTalk', null, 'post')))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Сообщение уже в избранном?
         */
        $oFavouriteTalk = $this->Talk()->GetFavouriteTalk($oTalk->getId(), $this->oUserCurrent->getId());
        if (!$oFavouriteTalk and $iType) {
            $oFavouriteTalkNew = Engine::GetEntity('Favourite',
                array(
                    'target_id' => $oTalk->getId(),
                    'target_type' => 'talk',
                    'user_id' => $this->oUserCurrent->getId(),
                    'target_publish' => '1'
                )
            );
            if ($this->Talk()->AddFavouriteTalk($oFavouriteTalkNew)) {
                Message::AddNoticeSingle(Lang::get('talk_favourite_add_ok'), Lang::get('attention'));
                $this->Viewer()->AssignAjax('bState', true);
            } else {
                Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
                return;
            }
        }
        if (!$oFavouriteTalk and !$iType) {
            Message::AddErrorSingle(Lang::get('talk_favourite_add_no'), Lang::get('error'));
            return;
        }
        if ($oFavouriteTalk and $iType) {
            Message::AddErrorSingle(Lang::get('talk_favourite_add_already'), Lang::get('error'));
            return;
        }
        if ($oFavouriteTalk and !$iType) {
            if ($this->Talk()->DeleteFavouriteTalk($oFavouriteTalk)) {
                Message::AddNoticeSingle(Lang::get('talk_favourite_del_ok'), Lang::get('attention'));
                $this->Viewer()->AssignAjax('bState', false);
            } else {
                Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
                return;
            }
        }

    }

    /**
     * Обработка получения последних комментов
     * Используется в блоке "Прямой эфир"
     *
     */
    protected function EventStreamComment()
    {
        if ($aComments = $this->Comment()->GetCommentsOnline('topic', Config::Get('block.stream.row'))) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aComments', $aComments);
            $sTextResult = $oViewer->Fetch("blocks/block.stream_comment.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            Message::AddErrorSingle(Lang::get('block_stream_comments_no'), Lang::get('attention'));
            return;
        }
    }

    /**
     * Обработка получения последних топиков
     * Используется в блоке "Прямой эфир"
     *
     */
    protected function EventStreamTopic()
    {
        if ($oTopics = $this->Topic()->GetTopicsLast(Config::Get('block.stream.row'))) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('oTopics', $oTopics);
            $sTextResult = $oViewer->Fetch("blocks/block.stream_topic.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            Message::AddErrorSingle(Lang::get('block_stream_topics_no'), Lang::get('attention'));
            return;
        }
    }

    /**
     * Обработка получения TOP блогов
     * Используется в блоке "TOP блогов"
     *
     */
    protected function EventBlogsTop()
    {
        /**
         * Получаем список блогов и формируем ответ
         */
        if ($aResult = $this->Blog()->GetBlogsRating(1, Config::Get('block.blogs.row'))) {
            $aBlogs = $aResult['collection'];
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
    }

    /**
     * Обработка получения своих блогов
     * Используется в блоке "TOP блогов"
     *
     */
    protected function EventBlogsSelf()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Получаем список блогов и формируем ответ
         */
        if ($aBlogs = $this->Blog()->GetBlogsRatingSelf($this->oUserCurrent->getId(), Config::Get('block.blogs.row'))) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            Message::AddErrorSingle(Lang::get('block_blogs_self_error'), Lang::get('attention'));
            return;
        }
    }

    /**
     * Обработка получения подключенных блогов
     * Используется в блоке "TOP блогов"
     *
     */
    protected function EventBlogsJoin()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Получаем список блогов и формируем ответ
         */
        if ($aBlogs = $this->Blog()->GetBlogsRatingJoin($this->oUserCurrent->getId(), Config::Get('block.blogs.row'))) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            Message::AddErrorSingle(Lang::get('block_blogs_join_error'), Lang::get('attention'));
            return;
        }
    }

    /**
     * Предпросмотр топика
     *
     */
    protected function EventPreviewTopic()
    {
        /**
         * Т.к. используется обработка отправки формы, то устанавливаем тип ответа 'jsonIframe' (тот же JSON только обернутый в textarea)
         * Это позволяет избежать ошибок в некоторых браузерах, например, Opera
         */
        $this->Viewer()->SetResponseAjax('jsonIframe', false);
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Допустимый тип топика?
         */
        if (!$this->Topic()->IsAllowTopicType($sType = getRequestStr('topic_type'))) {
            Message::AddErrorSingle(Lang::get('topic_create_type_error'), Lang::get('error'));
            return;
        }
        /**
         * Создаем объект топика для валидации данных
         */
        $oTopic = Engine::GetEntity('ModuleTopic_EntityTopic');
        $oTopic->_setValidateScenario($sType); // зависит от типа топика

        $oTopic->setTitle(strip_tags(getRequestStr('topic_title')));
        $oTopic->setTextSource(getRequestStr('topic_text'));
        $oTopic->setTags(getRequestStr('topic_tags'));
        $oTopic->setDateAdd(date("Y-m-d H:i:s"));
        $oTopic->setUserId($this->oUserCurrent->getId());
        $oTopic->setType($sType);
        $oTopic->SetAllowEmptyTags(true);
        /**
         * Валидируем необходимые поля топика
         */
        $oTopic->_Validate(array('topic_title', 'topic_text', 'topic_tags', 'topic_type'), false);
        if ($oTopic->_hasValidateErrors()) {
            Message::AddErrorSingle($oTopic->_getValidateError());
            return false;
        }
        /**
         * Формируем текст топика
         */
        list($sTextShort, $sTextNew, $sTextCut) = $this->Text()->Cut($oTopic->getTextSource());
        $oTopic->setCutText($sTextCut);
        $oTopic->setText($this->Text()->Parser($sTextNew));
        $oTopic->setTextShort($this->Text()->Parser($sTextShort));
        /**
         * Рендерим шаблон для предпросмотра топика
         */
        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('oTopic', $oTopic);
        $sTemplate = "topic_preview_{$oTopic->getType()}.tpl";
        if (!$this->Viewer()->TemplateExists($sTemplate)) {
            $sTemplate = 'topic_preview_topic.tpl';
        }
        $sTextResult = $oViewer->Fetch($sTemplate);
        /**
         * Передаем результат в ajax ответ
         */
        $this->Viewer()->AssignAjax('sText', $sTextResult);
        return true;
    }

    /**
     * Предпросмотр текста
     *
     */
    protected function EventPreviewText()
    {
        $sText = getRequestStr('text', null, 'post');
        $bSave = getRequest('save', null, 'post');
        /**
         * Экранировать или нет HTML теги
         */
        if ($bSave) {
            $sTextResult = htmlspecialchars($sText);
        } else {
            $sTextResult = $this->Text()->Parser($sText);
        }
        /**
         * Передаем результат в ajax ответ
         */
        $this->Viewer()->AssignAjax('sText', $sTextResult);
    }

    /**
     * Загрузка изображения
     *
     */
    protected function EventUploadImage()
    {
        /**
         * Т.к. используется обработка отправки формы, то устанавливаем тип ответа 'jsonIframe' (тот же JSON только обернутый в textarea)
         * Это позволяет избежать ошибок в некоторых браузерах, например, Opera
         */
        $this->Viewer()->SetResponseAjax('jsonIframe', false);
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        $sFile = null;
        /**
         * Был выбран файл с компьютера и он успешно зугрузился?
         */
        if (is_uploaded_file($_FILES['img_file']['tmp_name'])) {
            if (!$sFile = $this->Topic()->UploadTopicImageFile($_FILES['img_file'], $this->oUserCurrent)) {
                Message::AddErrorSingle(Lang::get('uploadimg_file_error'), Lang::get('error'));
                return;
            }
        } elseif (isPost('img_url') && $_REQUEST['img_url'] != '' && $_REQUEST['img_url'] != 'http://') {
            /**
             * Загрузка файла по URl
             */
            $sFile = $this->Topic()->UploadTopicImageUrl($_REQUEST['img_url'], $this->oUserCurrent);
            switch (true) {
                case is_string($sFile):

                    break;

                case ($sFile == ModuleImage::UPLOAD_IMAGE_ERROR_READ):
                    Message::AddErrorSingle(Lang::get('uploadimg_url_error_read'), Lang::get('error'));
                    return;

                case ($sFile == ModuleImage::UPLOAD_IMAGE_ERROR_SIZE):
                    Message::AddErrorSingle(Lang::get('uploadimg_url_error_size'), Lang::get('error'));
                    return;

                case ($sFile == ModuleImage::UPLOAD_IMAGE_ERROR_TYPE):
                    Message::AddErrorSingle(Lang::get('uploadimg_url_error_type'), Lang::get('error'));
                    return;

                default:
                case ($sFile == ModuleImage::UPLOAD_IMAGE_ERROR):
                    Message::AddErrorSingle(Lang::get('uploadimg_url_error'), Lang::get('error'));
                    return;
            }
        }
        /**
         * Если файл успешно загружен, формируем HTML вставки и возвращаем в ajax ответе
         */
        if ($sFile) {
            $sText = $this->Image()->BuildHTML($sFile, $_REQUEST);
            $this->Viewer()->AssignAjax('sText', $sText);
        }
    }

    /**
     * Автоподставновка тегов
     *
     */
    protected function EventAutocompleterTag()
    {
        /**
         * Первые буквы тега переданы?
         */
        if (!($sValue = getRequest('value', null, 'post')) or !is_string($sValue)) {
            return;
        }
        $aItems = array();
        /**
         * Формируем список тегов
         */
        $aTags = $this->Topic()->GetTopicTagsByLike($sValue, 10);
        foreach ($aTags as $oTag) {
            $aItems[] = $oTag->getText();
        }
        /**
         * Передаем результат в ajax ответ
         */
        $this->Viewer()->AssignAjax('aItems', $aItems);
    }

    /**
     * Автоподставновка пользователей
     *
     */
    protected function EventAutocompleterUser()
    {
        /**
         * Первые буквы логина переданы?
         */
        if (!($sValue = getRequest('value', null, 'post')) or !is_string($sValue)) {
            return;
        }
        $aItems = array();
        /**
         * Формируем список пользователей
         */
        $aUsers = $this->User()->GetUsersByLoginLike($sValue, 10);
        foreach ($aUsers as $oUser) {
            $aItems[] = $oUser->getLogin();
        }
        /**
         * Передаем результат в ajax ответ
         */
        $this->Viewer()->AssignAjax('aItems', $aItems);
    }

    /**
     * Разрешение @username в ссылки на профили существующих пользователей.
     */
    protected function EventRenderUsers()
    {
        $mLogins = getRequest('logins', null, 'post');
        if (is_string($mLogins)) {
            $aLogins = json_decode($mLogins, true);
        } elseif (is_array($mLogins)) {
            $aLogins = $mLogins;
        } else {
            $aLogins = array();
        }

        $aClean = array();
        if (is_array($aLogins)) {
            foreach ($aLogins as $sLogin) {
                if (!is_string($sLogin)) {
                    continue;
                }
                $sLogin = trim($sLogin);
                if ($sLogin === '' || strlen($sLogin) > 30 || !preg_match('/^[A-Za-z0-9_-]+$/', $sLogin)) {
                    continue;
                }
                $aClean[strtolower($sLogin)] = $sLogin;
                if (count($aClean) >= 50) {
                    break;
                }
            }
        }

        $aUsers = array();
        foreach ($aClean as $sLogin) {
            $oUser = $this->User()->GetUserByLogin($sLogin);
            if ($oUser) {
                $aUsers[strtolower((string)$oUser->getLogin())] = array(
                    'login' => (string)$oUser->getLogin(),
                    'url' => (string)$oUser->getUserWebPath(),
                );
            }
        }

        $this->Viewer()->AssignAjax('aUsers', $aUsers);
    }

    /**
     * Удаление/восстановление комментария
     *
     */
    protected function EventCommentDelete()
    {
        /**
         * Есть права на удаление комментария?
         */
        if (!$this->ACL()->CanDeleteComment($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return;
        }
        /**
         * Комментарий существует?
         */
        $idComment = getRequestStr('idComment', null, 'post');
        if (!($oComment = $this->Comment()->GetCommentById($idComment))) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Устанавливаем пометку о том, что комментарий удален
         */
        $oComment->setDelete(($oComment->getDelete() + 1) % 2);
        $this->Hook()->Run('comment_delete_before', array('oComment' => $oComment));
        if (!$this->Comment()->UpdateCommentStatus($oComment)) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        $this->Hook()->Run('comment_delete_after', array('oComment' => $oComment));
        /**
         * Формируем текст ответа
         */
        if ($bState = (bool)$oComment->getDelete()) {
            $sMsg = Lang::get('comment_delete_ok');
            $sTextToggle = Lang::get('comment_repair');
        } else {
            $sMsg = Lang::get('comment_repair_ok');
            $sTextToggle = Lang::get('comment_delete');
        }
        /**
         * Обновление события в ленте активности
         */
        $this->Stream_write($oComment->getUserId(), 'add_comment', $oComment->getId(), !$oComment->getDelete());
        /**
         * Показываем сообщение и передаем переменные в ajax ответ
         */
        Message::AddNoticeSingle($sMsg, Lang::get('attention'));
        $this->Viewer()->AssignAjax('bState', $bState);
        $this->Viewer()->AssignAjax('sTextToggle', $sTextToggle);
    }

    /**
     * Проверяет права текущего пользователя на редактирование комментария.
     *
     * @param \Imaginaria\Module\Comment\Entity\Comment $oComment
     * @return bool
     */
    protected function CheckCommentEditAccess($oComment): bool
    {
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return false;
        }
        $mCheck = $this->ACL()->CanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX);
        if ($mCheck !== true) {
            Message::AddErrorSingle(is_string($mCheck) ? $mCheck : Lang::get('not_access'), Lang::get('error'));
            return false;
        }
        return true;
    }

    /**
     * Возвращает исходный текст комментария для редактирования.
     */
    protected function EventCommentSource()
    {
        $oComment = $this->Comment()->GetCommentById(getRequestStr('idComment', '', 'post'));
        if (!$oComment) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return;
        }
        if (!$this->CheckCommentEditAccess($oComment)) {
            return;
        }

        $aHistory = $this->Comment()->GetCommentEditHistory($oComment->getId());
        if ($aHistory) {
            $sSource = (string)$aHistory[0]->getCommentTextSource();
        } else {
            $sSource = (string)$oComment->getText();
            if (!Config::Get('view.tinymce')) {
                $sSource = str_replace(array('<br>', '<br/>', '<br />'), '', $sSource);
            }
        }
        $this->Viewer()->AssignAjax('sCommentSource', $sSource);
        $this->Viewer()->AssignAjax('bHasHistory', !empty($aHistory));
    }

    /**
     * Возвращает историю редактирования комментария.
     */
    protected function EventCommentHistory()
    {
        $oComment = $this->Comment()->GetCommentById(getRequestStr('idComment', '', 'post'));
        if (!$oComment) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return;
        }
        if (!$this->CheckCommentEditAccess($oComment)) {
            return;
        }

        $aHistory = $this->Comment()->GetCommentEditHistory($oComment->getId());
        foreach ($aHistory as $oHistoryItem) {
            $oHistoryItem->setText($this->Text()->Parser($oHistoryItem->getCommentTextSource()));
        }
        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aHistory', $aHistory);
        $this->Viewer()->AssignAjax('sContent', $oViewer->Fetch('comment_edit_history.tpl'));
    }

    /**
     * Редактирует комментарий и сохраняет версию в истории.
     */
    protected function EventCommentEdit()
    {
        $oComment = $this->Comment()->GetCommentById(getRequestStr('idComment', '', 'post'));
        if (!$oComment) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return;
        }
        if (!$this->CheckCommentEditAccess($oComment)) {
            return;
        }

        $sSource = getRequestStr('comment_text', '', 'post');
        $sText = $this->Text()->Parser($sSource);
        $iMaxLength = (int)$this->Comment()->GetEditConfig('max_comment_length', 10000);
        if ($iMaxLength > 0 && mb_strlen($sText, 'utf-8') > $iMaxLength) {
            Message::AddErrorSingle(
                Lang::get('comment_edit_err_max_comment_length', array('maxlength' => $iMaxLength)),
                Lang::get('error')
            );
            return;
        }

        $aHistory = $this->Comment()->GetCommentEditHistory($oComment->getId());
        $oLastData = $aHistory ? $aHistory[0] : null;
        if ($oLastData && (string)$oLastData->getCommentTextSource() === $sSource) {
            Message::AddNoticeSingle(Lang::get('comment_edit_notice_nothing_changed'));
            $this->Viewer()->AssignAjax('bEdited', false);
            $this->Viewer()->AssignAjax('bCanEditMore', $this->ACL()->CanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX) === true);
            return;
        }

        $sDate = date("Y-m-d H:i:s");
        $bChangeOnline = (bool)$this->Comment()->GetEditConfig('change_online', true);
        if ($bChangeOnline) {
            $oComment->setDate($sDate);
        }
        $oComment->setEditCount((int)$oComment->getEditCount() + 1);
        $oComment->setEditDate($sDate);

        $sCommentHtml = $sText;
        if ($this->Comment()->GetEditConfig('add_edit_date', true)) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('oComment', $oComment);
            $sCommentHtml .= $oViewer->Fetch('comment_edit_date.tpl');
        }
        $oComment->setText($sCommentHtml);
        $oComment->setTextHash(md5($sText));

        if (!$this->Comment()->UpdateComment($oComment)) {
            Message::AddErrorSingle(Lang::get('error'));
            $this->Viewer()->AssignAjax('bCanEditMore', false);
            return;
        }

        if ($bChangeOnline) {
            $oCommentOnline = Engine::GetEntity('Comment_CommentOnline');
            $oCommentOnline->setTargetId($oComment->getTargetId());
            $oCommentOnline->setTargetType($oComment->getTargetType());
            $oCommentOnline->setTargetParentId($oComment->getTargetParentId());
            $oCommentOnline->setCommentId($oComment->getId());
            $this->Comment()->AddCommentOnline($oCommentOnline);

            $this->oUserCurrent->setDateCommentLast($sDate);
            $this->User()->Update($this->oUserCurrent);
        }

        $this->Comment()->AddCommentEditHistory(
            $oComment->getId(),
            $this->oUserCurrent->getId(),
            $sSource,
            $sDate
        );
        $this->Comment()->TrimCommentEditHistory($oComment->getId());

        $this->Viewer()->AssignAjax('bEdited', true);
        $this->Viewer()->AssignAjax('sCommentText', $oComment->getText());
        $this->Viewer()->AssignAjax(
            'bCanEditMore',
            $this->ACL()->CanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX) === true
        );
    }
}
