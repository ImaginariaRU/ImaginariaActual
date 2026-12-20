<?php

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginMobiletpl extends Plugin
{

    /**
     * Активация плагина
     */
    public function Activate()
    {
        return true;
    }

    /**
     * Инициализация плагина
     */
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
          'menu_mobile_on' => 'Мобильная версия',
          'admin_not_allow' => 'Для доступа к админке используйте полную версию сайта',
        );
    }


    public static function GetConfig(): array
    {
        $config = array();
        /**
         * Название шаблона, который будет использоваться в мобильной версии
         */
        $config['template'] = 'mobile';

        return $config;
    }

}