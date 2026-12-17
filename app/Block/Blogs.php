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
 * Обработка блока с рейтингом блогов
 *
 * @package blocks
 * @since 1.0
 */
class Blogs extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Получаем список блогов
         */
        if ($aResult = $this->Blog()->GetBlogsRating(1, Config::Get('block.blogs.row'))) {
            $aBlogs = $aResult['collection'];
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            /**
             * Формируем результат в виде шаблона и возвращаем
             */
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->Assign('sBlogsTop', $sTextResult);
        }
    }
}
