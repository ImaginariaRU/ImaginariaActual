<?php
namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Core\Engine;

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