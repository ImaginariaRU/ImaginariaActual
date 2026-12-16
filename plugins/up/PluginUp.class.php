<?php

use Imaginaria\Lang;

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}

class PluginUp extends Plugin
{
    /**
     * Активация плагина
     */
    public function Activate()
    {
        return true;
    }

    /**
     * Деактивация плагина
     */
    public function Deactivate()
    {
        return true;
    }

    /**
     * Инициализация плагина
     */
    public function Init()
    {
        Lang::addJs(array('plugin.up.button_up'));
        $this->Viewer()->AppendScript(Plugin::GetTemplateWebPath(__CLASS__) . 'js/up.js');//getTemplatePathPlugin()
        $this->Viewer()->AppendStyle(Plugin::GetTemplateWebPath(__CLASS__) . 'css/up.css');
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
          'button_up' => 'Наверх',
        );
    }

}
