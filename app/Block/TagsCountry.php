<?php

namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Core\Engine;

use Imaginaria\Tools;

/**
 * Обрабатывает блок облака тегов стран юзеров
 *
 * @package blocks
 * @since 1.0
 */
class TagsCountry extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Получаем страны
         */
        $aCountries = $this->Geo()->GetGroupCountriesByTargetType('user', 20);
        /**
         * Формируем облако тегов
         */
        Tools::MakeCloud($aCountries);
        /**
         * Выводим в шаблон
         */
        $this->Viewer()->Assign("aCountryList", $aCountries);
    }
}

