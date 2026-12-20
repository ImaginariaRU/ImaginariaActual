<?php
namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Core\Engine;

/**
 * Блок настройки ленты активности
 *
 * @package blocks
 * @since 1.0
 */
class StreamConfig extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * пользователь авторизован?
         */
        if ($oUserCurrent = $this->User_getUserCurrent()) {
            /**
             * Получаем и прогружаем необходимые переменные в шаблон
             */
            $aTypesList = $this->Stream_getTypesList($oUserCurrent->getId());
            $this->Viewer()->Assign('aStreamTypesList', $aTypesList);
            $aUserSubscribes = $this->Stream_getUserSubscribes($oUserCurrent->getId());
            $aFriends = $this->User_getUsersFriend($oUserCurrent->getId());
            $this->Viewer()->Assign('aStreamSubscribedUsers', $aUserSubscribes);
            $this->Viewer()->Assign('aStreamFriends', $aFriends['collection']);
        }
    }
}