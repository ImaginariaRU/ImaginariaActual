<?php
namespace Imaginaria\Module\Acl;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Lang;
use Imaginaria\Module\Blog\Blog as ModuleBlog;
use Imaginaria\Module\Blog\Entity\Blog as ModuleBlog_EntityBlog;
use Imaginaria\Module\Comment\Entity\Comment as ModuleComment_EntityComment;
use Imaginaria\Module\Topic\Entity\Topic as ModuleTopic_EntityTopic;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;
use Imaginaria\Module\Wall\Entity\Wall as ModuleWall_EntityWall;

/**
 * ACL(Access Control List)
 * Модуль для разруливания ограничений по карме/рейтингу юзера
 *
 * @package modules.acl
 * @since 1.0
 */
class ACL extends Module
{
    /**
     * Коды ответов на запрос о возможности
     * пользователя голосовать за блог
     */
    const CAN_VOTE_BLOG_FALSE = 0;
    const CAN_VOTE_BLOG_TRUE = 1;
    const CAN_VOTE_BLOG_ERROR_CLOSE = 2;
    /**
     * Коды механизма удаления блога
     */
    const CAN_DELETE_BLOG_EMPTY_ONLY = 1;
    const CAN_DELETE_BLOG_WITH_TOPICS = 2;

    /**
     * Маска проверок прав на редактирование комментария
     */
    const CAN_EDIT_COMMENT_NO_CHECK = 0;
    const CAN_EDIT_COMMENT_BASIC = 1;
    const CAN_EDIT_COMMENT_MAX_EDIT_COUNT = 2;
    const CAN_EDIT_COMMENT_MAX_EDIT_PERIOD = 4;
    const CAN_EDIT_COMMENT_DENY_WITH_ANSWERS = 8;
    const CAN_EDIT_COMMENT_USER_RATING = 16;

    /**
     * Инициализация модуля
     *
     */
    public function Init()
    {

    }

    /**
     * Проверяет может ли пользователь создавать блоги
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanCreateBlog(ModuleUser_EntityUser $oUser)
    {
        if ($oUser->getRating() >= Config::Get('acl.create.blog.rating')) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет может ли пользователь создавать топики в определенном блоге
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @param ModuleBlog_EntityBlog $oBlog Блог
     * @return bool
     */
    public function CanAddTopic(ModuleUser_EntityUser $oUser, ModuleBlog_EntityBlog $oBlog)
    {
        /**
         * Если юзер является создателем блога то разрешаем ему постить
         */
        if ($oUser->getId() == $oBlog->getOwnerId()) {
            return true;
        }
        /**
         * Если рейтинг юзера больше либо равен порогу постинга в блоге то разрешаем постинг
         */
        if ($oUser->getRating() >= $oBlog->getLimitRatingTopic()) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет может ли пользователь создавать комментарии
     *
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanPostComment(ModuleUser_EntityUser $oUser)
    {
        if ($oUser->getRating() >= Config::Get('acl.create.comment.rating')) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет может ли пользователь создавать комментарии по времени(например ограничение максимум 1 коммент в 5 минут)
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanPostCommentTime(ModuleUser_EntityUser $oUser)
    {
        if (Config::Get('acl.create.comment.limit_time') > 0 and $oUser->getDateCommentLast()) {
            $sDateCommentLast = strtotime($oUser->getDateCommentLast());
            if ($oUser->getRating() < Config::Get('acl.create.comment.limit_time_rating') and ((time() - $sDateCommentLast) < Config::Get('acl.create.comment.limit_time'))) {
                return false;
            }
        }
        return true;
    }

    /**
     * Проверяет может ли пользователь создавать топик по времени
     *
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanPostTopicTime(ModuleUser_EntityUser $oUser)
    {
        // Для администраторов ограничение по времени не действует
        if ($oUser->isAdministrator()
            or Config::Get('acl.create.topic.limit_time') == 0
            or $oUser->getRating() >= Config::Get('acl.create.topic.limit_time_rating'))
            return true;

        /**
         * Проверяем, если топик опубликованный меньше чем acl.create.topic.limit_time секунд назад
         */
        $aTopics = $this->Topic()->GetLastTopicsByUserId($oUser->getId(), Config::Get('acl.create.topic.limit_time'));
        if (isset($aTopics['count']) and $aTopics['count'] > 0) {
            return false;
        }
        return true;
    }

    /**
     * Проверяет может ли пользователь отправить инбокс по времени
     *
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanSendTalkTime(ModuleUser_EntityUser $oUser)
    {
        // Для администраторов ограничение по времени не действует
        if ($oUser->isAdministrator()
            or Config::Get('acl.create.talk.limit_time') == 0
            or $oUser->getRating() >= Config::Get('acl.create.talk.limit_time_rating'))
            return true;

        /**
         * Проверяем, если топик опубликованный меньше чем acl.create.topic.limit_time секунд назад
         */
        $aTalks = $this->Talk()->GetLastTalksByUserId($oUser->getId(), Config::Get('acl.create.talk.limit_time'));
        if (isset($aTalks['count']) and $aTalks['count'] > 0) {
            return false;
        }
        return true;
    }

    /**
     * Проверяет может ли пользователь создавать комментарии к инбоксу по времени
     *
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanPostTalkCommentTime(ModuleUser_EntityUser $oUser)
    {
        /**
         * Для администраторов ограничение по времени не действует
         */
        if ($oUser->isAdministrator()
            or Config::Get('acl.create.talk_comment.limit_time') == 0
            or $oUser->getRating() >= Config::Get('acl.create.talk_comment.limit_time_rating'))
            return true;
        /**
         * Проверяем, если топик опубликованный меньше чем acl.create.topic.limit_time секунд назад
         */
        $aTalkComments = $this->Comment()->GetCommentsByUserId($oUser->getId(), 'talk', 1, 1);
        /**
         * Если комментариев не было
         */
        if (!is_array($aTalkComments) or $aTalkComments['count'] == 0) {
            return true;
        }
        /**
         * Достаем последний комментарий
         */
        $oComment = array_shift($aTalkComments['collection']);
        $sDate = strtotime($oComment->getDate());

        if ($sDate and ((time() - $sDate) < Config::Get('acl.create.talk_comment.limit_time'))) {
            return false;
        }
        return true;
    }

    /**
     * Проверяет может ли пользователь создавать комментарии используя HTML
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanUseHtmlInComment(ModuleUser_EntityUser $oUser)
    {
        return true;
    }

    /**
     * Проверяет может ли пользователь голосовать за конкретный комментарий
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @param ModuleComment_EntityComment $oComment Комментарий
     * @return bool
     */
    public function CanVoteComment(ModuleUser_EntityUser $oUser, ModuleComment_EntityComment $oComment)
    {
        if ($oUser->getRating() >= Config::Get('acl.vote.comment.rating')) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет может ли пользователь голосовать за конкретный блог
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @param ModuleBlog_EntityBlog $oBlog Блог
     * @return bool
     */
    public function CanVoteBlog(ModuleUser_EntityUser $oUser, ModuleBlog_EntityBlog $oBlog)
    {
        /**
         * Если блог закрытый, проверяем является ли пользователь его читателем
         */
        if ($oBlog->getType() == 'close') {
            $oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oBlog->getId(), $oUser->getId());
            if (!$oBlogUser || $oBlogUser->getUserRole() < ModuleBlog::BLOG_USER_ROLE_GUEST) {
                return self::CAN_VOTE_BLOG_ERROR_CLOSE;
            }
        }
        if ($oUser->getRating() >= Config::Get('acl.vote.blog.rating')) {
            return self::CAN_VOTE_BLOG_TRUE;
        }
        return self::CAN_VOTE_BLOG_FALSE;
    }

    /**
     * Проверяет может ли пользователь голосовать за конкретный топик
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @param ModuleTopic_EntityTopic $oTopic Топик
     * @return bool
     */
    public function CanVoteTopic(ModuleUser_EntityUser $oUser, ModuleTopic_EntityTopic $oTopic)
    {
        if ($oUser->getRating() >= Config::Get('acl.vote.topic.rating')) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет может ли пользователь голосовать за конкретного пользователя
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @param ModuleUser_EntityUser $oUserTarget Пользователь за которого голосуем
     * @return bool
     */
    public function CanVoteUser(ModuleUser_EntityUser $oUser, ModuleUser_EntityUser $oUserTarget)
    {
        if ($oUser->getRating() >= Config::Get('acl.vote.user.rating')) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет можно ли юзеру слать инвайты
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanSendInvite(ModuleUser_EntityUser $oUser)
    {
        if ($this->User()->GetCountInviteAvailable($oUser) == 0) {
            return false;
        }
        return true;
    }

    /**
     * Проверяет можно или нет юзеру постить в данный блог
     *
     * @param ModuleBlog_EntityBlog $oBlog Блог
     * @param ModuleUser_EntityUser $oUser Пользователь
     */
    public function IsAllowBlog($oBlog, $oUser)
    {
        if ($oUser->isAdministrator()) {
            return true;
        }
        if ($oUser->getRating() <= Config::Get('acl.create.topic.limit_rating')) {
            return false;
        }
        if ($oBlog->getOwnerId() == $oUser->getId()) {
            return true;
        }
        if ($oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oBlog->getId(), $oUser->getId())) {
            if ($this->ACL()->CanAddTopic($oUser, $oBlog) or $oBlogUser->getIsAdministrator() or $oBlogUser->getIsModerator()) {
                return true;
            }
        }
        return false;
    }

    /**
     * Проверяет можно или нет пользователю редактировать данный топик
     *
     * @param  ModuleTopic_EntityTopic $oTopic Топик
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function IsAllowEditTopic($oTopic, $oUser)
    {
        /**
         * Разрешаем если это админ сайта или автор топика
         */
        if ($oTopic->getUserId() == $oUser->getId() or $oUser->isAdministrator()) {
            return true;
        }
        /**
         * Если автор(смотритель) блога
         */
        if ($oTopic->getBlog()->getOwnerId() == $oUser->getId()) {
            return true;
        }
        /**
         * Если модер или админ блога
         */
        if ($this->User()->GetUserCurrent() and $this->User()->GetUserCurrent()->getId() == $oUser->getId()) {
            /**
             * Для авторизованного пользователя данный код будет работать быстрее
             */
            if ($oTopic->getBlog()->getUserIsAdministrator() or $oTopic->getBlog()->getUserIsModerator()) {
                return true;
            }
        } else {
            $oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oTopic->getBlogId(), $oUser->getId());
            if ($oBlogUser and ($oBlogUser->getIsModerator() or $oBlogUser->getIsAdministrator())) {
                return true;
            }
        }

        return false;
    }

    /**
     * Проверяет можно или нет пользователю удалять данный топик
     *
     * @param ModuleTopic_EntityTopic $oTopic Топик
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function IsAllowDeleteTopic($oTopic, $oUser)
    {
        /**
         * Разрешаем если это админ сайта или автор топика
         */
        if ($oTopic->getUserId() == $oUser->getId() or $oUser->isAdministrator()) {
            return true;
        }
        /**
         * Если автор(смотритель) блога
         */
        if ($oTopic->getBlog()->getOwnerId() == $oUser->getId()) {
            return true;
        }
        /**
         * Если модер или админ блога
         */
        if ($this->User()->GetUserCurrent() and $this->User()->GetUserCurrent()->getId() == $oUser->getId()) {
            /**
             * Для авторизованного пользователя данный код будет работать быстрее
             */
            if ($oTopic->getBlog()->getUserIsAdministrator() or $oTopic->getBlog()->getUserIsModerator()) {
                return true;
            }
        } else {
            $oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oTopic->getBlogId(), $oUser->getId());
            if ($oBlogUser and ($oBlogUser->getIsModerator() or $oBlogUser->getIsAdministrator())) {
                return true;
            }
        }
        return false;
    }

    /**
     * Проверяет можно или нет пользователю удалять данный блог
     *
     * @param ModuleBlog_EntityBlog $oBlog Блог
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function IsAllowDeleteBlog($oBlog, $oUser)
    {
        /**
         * Разрешаем если это админ сайта или автор блога
         */
        if ($oUser->isAdministrator()) {
            return self::CAN_DELETE_BLOG_WITH_TOPICS;
        }
        /**
         * Разрешаем удалять администраторам блога и автору, но только пустой
         */
        if ($oBlog->getOwnerId() == $oUser->getId()) {
            return self::CAN_DELETE_BLOG_EMPTY_ONLY;
        }

        $oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oBlog->getId(), $oUser->getId());
        if ($oBlogUser and $oBlogUser->getIsAdministrator()) {
            return self::CAN_DELETE_BLOG_EMPTY_ONLY;
        }
        return false;
    }

    /**
     * Проверяет может ли пользователь удалить комментарий
     *
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function CanDeleteComment($oUser)
    {
        if (!$oUser || !$oUser->isAdministrator()) {
            return false;
        }
        return true;
    }

    /**
     * Проверяет может ли пользователь редактировать комментарий.
     *
     * @param ModuleUser_EntityUser $oUser
     * @param ModuleComment_EntityComment $oComment
     * @param int $iCheckMask Битовая маска дополнительных проверок
     * @return bool|string true или текст ошибки
     */
    public function CanEditComment($oUser, $oComment, $iCheckMask = self::CAN_EDIT_COMMENT_BASIC)
    {
        if (!$this->Comment()->GetEditConfig('enabled', true)) {
            return Lang::get('comment_edit_no_edit_rights');
        }
        if (!$iCheckMask) {
            return true;
        }
        if (!$oUser || !$oComment) {
            return Lang::get('not_access');
        }
        if ($oUser->isAdministrator()) {
            return true;
        }
        $aEditors = (array)$this->Comment()->GetEditConfig('comment_editors', array());
        if (in_array((int)$oUser->getId(), array_map('intval', $aEditors), true)) {
            return true;
        }
        if (!$this->User()->CanWriteProfile($oUser)) {
            return Lang::get('profile_write_activation_required');
        }
        if ((int)$oUser->getId() !== (int)$oComment->getUserId()) {
            return Lang::get('not_access');
        }
        if (($iCheckMask & self::CAN_EDIT_COMMENT_BASIC) == 0) {
            return Lang::get('not_access');
        }

        $iMaxEditCount = (int)$this->Comment()->GetEditConfig('max_edit_count', 5);
        if (($iCheckMask & self::CAN_EDIT_COMMENT_MAX_EDIT_COUNT)
            && $iMaxEditCount > 0
            && (int)$oComment->getEditCount() >= $iMaxEditCount
        ) {
            return Lang::get('comment_edit_err_max_edit_count');
        }

        $iMaxEditPeriod = (int)$this->Comment()->GetEditConfig('max_edit_period', 1800);
        if (($iCheckMask & self::CAN_EDIT_COMMENT_MAX_EDIT_PERIOD) && $iMaxEditPeriod > 0) {
            $sEditDate = (string)$oComment->getEditDate();
            if ($sEditDate === '' || strpos($sEditDate, '0000-00-00') === 0) {
                $sEditDate = (string)$oComment->getDate();
            }
            $iEditTs = $sEditDate !== '' ? strtotime($sEditDate) : false;
            if ($iEditTs !== false && ($iEditTs + $iMaxEditPeriod) < time()) {
                return Lang::get('comment_edit_err_max_edit_period');
            }
        }

        if (($iCheckMask & self::CAN_EDIT_COMMENT_DENY_WITH_ANSWERS)
            && $this->Comment()->GetEditConfig('deny_with_answers', true)
            && $this->Comment()->HasCommentAnswers($oComment->getId())
        ) {
            return Lang::get('comment_edit_err_deny_with_answers');
        }

        if ($iCheckMask & self::CAN_EDIT_COMMENT_USER_RATING) {
            $iMinRating = (float)$this->Comment()->GetEditConfig('min_user_rating', 0);
            if ((float)$oUser->getRating() < $iMinRating) {
                return Lang::get('comment_edit_err_min_user_rating');
            }
        }

        return true;
    }

    /**
     * Проверяет может ли пользователь публиковать на главной
     *
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function IsAllowPublishIndex(ModuleUser_EntityUser $oUser)
    {
        if ($oUser->isAdministrator()) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет можно или нет пользователю редактировать данный блог
     *
     * @param  ModuleBlog_EntityBlog $oBlog Блог
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function IsAllowEditBlog($oBlog, $oUser)
    {
        if ($oUser->isAdministrator()) {
            return true;
        }
        /**
         * Разрешаем если это создатель блога
         */
        if ($oBlog->getOwnerId() == $oUser->getId()) {
            return true;
        }
        /**
         * Явлется ли авторизованный пользователь администратором блога
         */
        $oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oBlog->getId(), $oUser->getId());

        if ($oBlogUser && $oBlogUser->getIsAdministrator()) {
            return true;
        }
        return false;
    }

    /**
     * Проверяет можно или нет пользователю управлять пользователями блога
     *
     * @param  ModuleBlog_EntityBlog $oBlog Блог
     * @param  ModuleUser_EntityUser $oUser Пользователь
     * @return bool
     */
    public function IsAllowAdminBlog($oBlog, $oUser)
    {
        if ($oUser->isAdministrator()) {
            return true;
        }
        /**
         * Разрешаем если это создатель блога
         */
        if ($oBlog->getOwnerId() == $oUser->getId()) {
            return true;
        }
        /**
         * Явлется ли авторизованный пользователь администратором блога
         */
        $oBlogUser = $this->Blog()->GetBlogUserByBlogIdAndUserId($oBlog->getId(), $oUser->getId());
        if ($oBlogUser && $oBlogUser->getIsAdministrator()) {
            return true;
        }
        return false;
    }

    /**
     * Проверка на ограничение по времени на постинг на стене
     *
     * @param ModuleUser_EntityUser $oUser Пользователь
     * @param ModuleWall_EntityWall $oWall Объект сообщения на стене
     * @return bool
     */
    public function CanAddWallTime($oUser, $oWall)
    {
        /**
         * Для администраторов ограничение по времени не действует
         */
        if ($oUser->isAdministrator()
            or Config::Get('acl.create.wall.limit_time') == 0
            or $oUser->getRating() >= Config::Get('acl.create.wall.limit_time_rating')) {
            return true;
        }
        if ($oWall->getUserId() == $oWall->getWallUserId()) {
            return true;
        }
        /**
         * Получаем последнее сообщение
         */
        $aWall = $this->Wall()->GetWall(array('user_id' => $oWall->getUserId()), array('id' => 'desc'), 1, 1, array());
        /**
         * Если сообщений нет
         */
        if ($aWall['count'] == 0) {
            return true;
        }

        $oWallLast = array_shift($aWall['collection']);
        $sDate = strtotime($oWallLast->getDateAdd());
        if ($sDate and ((time() - $sDate) < Config::Get('acl.create.wall.limit_time'))) {
            return false;
        }
        return true;
    }
}