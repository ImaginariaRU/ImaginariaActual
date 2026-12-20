<?php
namespace Imaginaria\Hook;

use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;

/**
 * Регистрация хука для вывода ссылки копирайта
 *
 * @package hooks
 * @since 1.0
 */
class Copyright extends Hook
{
    /**
     * Регистрируем хуки
     */
    public function RegisterHook()
    {
        $this->AddHook('template_copyright', 'CopyrightLink', __CLASS__, -100);
    }

    /**
     * Обработка хука копирайта
     *
     * @return string
     */
    public function CopyrightLink()
    {
        /**
         * Выводим везде, кроме страницы списка блогов и списка всех комментов
         */
        return '&copy; Powered by <a href="https://imaginaria.ru">Imaginaria Engine</a>';
    }
}

