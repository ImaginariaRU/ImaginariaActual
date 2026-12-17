<?php
/*
  Fontsize plugin
  (P) PSNet, 2008 - 2013
  http://psnet.lookformp3.net/
  http://livestreet.ru/profile/PSNet/
  http://livestreetcms.com/profile/PSNet/
  http://livestreetguide.com/developer/PSNet/
*/

if (!class_exists('Plugin')) {
    die ('Kokobubble!');
}

class PluginFontsize extends Plugin
{

    public function Activate()
    {
        return true;
    }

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
          'up' => 'Увеличить размер шрифта на пункт',
          'down' => 'Уменьшить размер шрифта на пункт',
        );
    }


    public static function GetConfig(): array
    {
        $config = array();
        /*
          Fontsize plugin
          (P) PSNet, 2008 - 2013
          http://psnet.lookformp3.net/
          http://livestreet.ru/profile/PSNet/
          http://livestreetcms.com/profile/PSNet/
          http://livestreetguide.com/developer/PSNet/
        */

        $config = array();

        // Шаг изменения размера шрифта
        $config['step'] = 1;

        return $config;
    }

}
