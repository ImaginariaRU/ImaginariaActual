<?php

namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Core\Engine;

use Imaginaria\Tools;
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
 * Обрабатывает блок облака тегов городов юзеров
 *
 * @package blocks
 * @since 1.0
 */
class TagsCity extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Получаем города
         */
        $aCities = $this->Geo()->GetGroupCitiesByTargetType('user', 20);
        /**
         * Формируем облако тегов
         */
        Tools::MakeCloud($aCities);
        /**
         * Выводим в шаблон
         */
        $this->Viewer()->Assign("aCityList", $aCities);
    }
}

