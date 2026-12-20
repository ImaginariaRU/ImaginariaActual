<?php

namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Core\Engine;

use Imaginaria\Tools;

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

