<?php

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginAtuser extends Plugin
{

    // Активация плагина
    public function Activate()
    {
        return true;
    }

    // Деактивация плагина
    public function Deactivate()
    {
        return true;
    }

    // Инициализация плагина
    public function Init()
    {
    }

    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'notify_title' => 'Упоминание на сайте',
        );
    }

}

