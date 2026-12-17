<?php

use Imaginaria\Cache\Cache;

/* ---------------------------------------------------------------------------
 * @Plugin Name: Greeting
 * @Plugin Id: greeting
 * @Plugin URI:
 * @Description:
 * @Author: stfalcon-studio
 * @Author URI: http://stfalcon.com
 * @LiveStreet Version: 0.4.2
 * @License: GNU GPL v2, http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 * ----------------------------------------------------------------------------
 */

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginGreeting extends Plugin
{


    /**
     * Активация плагина
     *
     * @return boolean
     */
    public function Activate()
    {
        Cache::Clean();
        return true;
    }

    /**
     * Инициализация плагина
     *
     * @return void
     */
    public function Init()
    {
    }

    /**
     * Деактивация плагина
     *
     * @return boolean
     */
    public function Deactivate()
    {
        Cache::Clean();
        return true;
    }


    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'greeting_title' => 'Добро пожаловать на наш сайт!',
          'greeting_text' => 'Здравствуйте, %%name%%.<br/>Рады приветствовать вас на нашем сайте!<br/> На странице <a href=\'%%url%%\'>этой странице</a> рассказано о нашей площадке.',
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'from_user_id' => 1,
            'page_name' => 'about',
        );
    }

    public static function Configure(): void
    {
        if (!Config::Get('IP_SENDER')) {
            Config::Set('IP_SENDER', '255.255.255.255');
        }
    }

}
