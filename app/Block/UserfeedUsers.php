<?php
namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Core\Engine;

/**
 * Блок настройки списка пользователей в ленте
 *
 * @package blocks
 * @since 1.0
 */
class UserfeedUsers extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Пользователь авторизован?
         */
        if ($oUserCurrent = $this->User_getUserCurrent()) {
            /**
             * Получаем необходимые переменные и прогружаем в шаблон
             */
            $aUserSubscribes = $this->Userfeed_getUserSubscribes($oUserCurrent->getId());
            $aFriends = $this->User_getUsersFriend($oUserCurrent->getId());
            $this->Viewer()->Assign('aUserfeedSubscribedUsers', $aUserSubscribes['users']);
            $this->Viewer()->Assign('aUserfeedFriends', $aFriends['collection']);
        }
    }
}