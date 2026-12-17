<?php

namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Config;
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
 * Обрабатывает блок облака тегов
 *
 * @package blocks
 * @since 1.0
 */
class Tags extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Получаем список тегов
         */
        $aTags = $this->oEngine->GetModuleObject('Topic')->GetOpenTopicTags(Config::Get('block.tags.tags_count'));
        /**
         * Расчитываем логарифмическое облако тегов
         */
        if ($aTags) {
            Tools::MakeCloud($aTags);
            /**
             * Устанавливаем шаблон вывода
             */
            $this->Viewer()->Assign("aTags", $aTags);
        }
        /**
         * Теги пользователя
         */
        if ($oUserCurrent = $this->User_getUserCurrent()) {
            $aTags = $this->oEngine->GetModuleObject('Topic')->GetOpenTopicTags(Config::Get('block.tags.personal_tags_count'), $oUserCurrent->getId());
            /**
             * Расчитываем логарифмическое облако тегов
             */
            if ($aTags) {
                Tools::MakeCloud($aTags);
                /**
                 * Устанавливаем шаблон вывода
                 */
                $this->Viewer()->Assign("aTagsUser", $aTags);
            }
        }
    }
}

