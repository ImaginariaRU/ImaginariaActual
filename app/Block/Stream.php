<?php
namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Config;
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
 * Обработка блока с комментариями (прямой эфир)
 *
 * @package blocks
 * @since 1.0
 */
class Stream extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Получаем комментарии
         */
        if ($aComments = $this->Comment()->GetCommentsOnline('topic', Config::Get('block.stream.row'))) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aComments', $aComments);
            /**
             * Формируем результат в виде шаблона и возвращаем
             */
            $sTextResult = $oViewer->Fetch("blocks/block.stream_comment.tpl");
            $this->Viewer()->Assign('sStreamComments', $sTextResult);
        }
    }
}
