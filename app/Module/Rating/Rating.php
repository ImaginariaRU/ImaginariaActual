<?php
namespace Imaginaria\Module\Rating;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Module\Blog\Entity\Blog as ModuleBlog_EntityBlog;
use Imaginaria\Module\Comment\Entity\Comment as ModuleComment_EntityComment;
use Imaginaria\Module\Topic\Entity\Topic as ModuleTopic_EntityTopic;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

/**
 * Модуль управления рейтингами
 *
 * @package modules.rating
 * @since 1.0
 */
class Rating extends Module
{

    /**
     * Инициализация модуля
     *
     */
    public function Init()
    {

    }

    /**
     * Расчет рейтинга при голосовании за комментарий
     *
     * @param ModuleUser_EntityUser $oUser Объект пользователя, который голосует
     * @param ModuleComment_EntityComment $oComment Объект комментария
     * @param int $iValue
     * @return int
     */
    public function VoteComment(ModuleUser_EntityUser $oUser, ModuleComment_EntityComment $oComment, $iValue)
    {
        /**
         * Устанавливаем рейтинг комментария
         */
        $oComment->setRating($oComment->getRating() + $iValue);
        /**
         * Начисляем рейтинг автору комментария
         */
        $fUserValue = (float)Config::Get('module.rating.user_vote_comment_value');
        if ($fUserValue != 0) {
            $oUserComment = $this->User()->GetUserById($oComment->getUserId());
            if ($oUserComment) {
                $oUserComment->setRating($oUserComment->getRating() + $iValue * $fUserValue);
                $this->User()->Update($oUserComment);
            }
        }
        return $iValue;
    }

    /**
     * Расчет рейтинга при голосовании за топик
     *
     * @param ModuleUser_EntityUser $oUser Объект пользователя, который голосует
     * @param ModuleTopic_EntityTopic $oTopic Объект топика
     * @param int $iValue
     * @return int
     */
    public function VoteTopic(ModuleUser_EntityUser $oUser, ModuleTopic_EntityTopic $oTopic, $iValue)
    {
        /**
         * Устанавливаем рейтинг топика
         */
        $oTopic->setRating($oTopic->getRating() + $iValue);
        /**
         * Начисляем рейтинг автору топика
         */
        $fUserValue = (float)Config::Get('module.rating.user_vote_topic_value');
        if ($fUserValue != 0) {
            $oUserTopic = $this->User()->GetUserById($oTopic->getUserId());
            if ($oUserTopic) {
                $oUserTopic->setRating($oUserTopic->getRating() + $iValue * $fUserValue);
                $this->User()->Update($oUserTopic);
            }
        }
        return $iValue;
    }

    /**
     * Голосование за блог отключено в упрощённой системе рейтинга
     *
     * @param ModuleUser_EntityUser $oUser Объект пользователя, который голосует
     * @param ModuleBlog_EntityBlog $oBlog Объект блога
     * @param int $iValue
     * @return int
     */
    public function VoteBlog(ModuleUser_EntityUser $oUser, ModuleBlog_EntityBlog $oBlog, $iValue)
    {
        return 0;
    }

    /**
     * Голосование за пользователя отключено в упрощённой системе рейтинга
     *
     * @param ModuleUser_EntityUser $oUser
     * @param ModuleUser_EntityUser $oUserTarget
     * @param int $iValue
     * @return float
     */
    public function VoteUser(ModuleUser_EntityUser $oUser, ModuleUser_EntityUser $oUserTarget, $iValue)
    {
        return 0;
    }
}
