<?php

/* -------------------------------------------------------
 *
 *   LiveStreet (v1.x)
 *   Plugin Show hide sidebar (v.0.2)
 *   Copyright © 2013 Bishovec Nikolay
 *
 * --------------------------------------------------------
 *
 *   Plugin Page: http://netlanc.net
 *   Contact e-mail: netlanc@yandex.ru
 *
 ---------------------------------------------------------
 */

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginShowhidesidebar extends Plugin
{
    public $aDelegates = array(
        'template' => array(
            'toolbar_showhidesidebar.tpl' => '_toolbar_showhidesidebar.tpl',
        ),
    );

    public function Activate()
    {
        return true;
    }

    public function Init()
    {
        $this->Viewer()->AppendStyle(Plugin::GetTemplateWebPath('showhidesidebar') . 'css/style.css');
        $this->Viewer()->AppendScript(Plugin::GetTemplateWebPath('showhidesidebar') . 'js/showhidesidebar.js');
    }


    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'show' => 'Показать сайдбар',
          'hide' => 'Скрыть сайдбар',
        );
    }


    public static function GetConfig(): array
    {
        $config = array();
        /* -------------------------------------------------------
         *
         *   LiveStreet (v1.x)
         *   Plugin Show hide sidebar (v.0.2)
         *   Copyright © 2013 Bishovec Nikolay
         *
         * --------------------------------------------------------
         *
         *   Plugin Page: http://netlanc.net
         *   Contact e-mail: netlanc@yandex.ru
         *
         ---------------------------------------------------------
         */

        $config = array();

        $config['action_off'] = array('admin', 'error', 'search'); // экшены на которых не использовать скрытие сайдбара
        $config['speed'] = 1000; // скорость анимации движения при открытии/закрытии сайдбара в микросекундах
        $config['direction'] = 'right'; // направление сворачивания

        $config['hook_priority'] = [
            'template_body_begin'       =>  201,
            'template_wrapper_class'    =>  201
        ];

        return $config;
    }

}

