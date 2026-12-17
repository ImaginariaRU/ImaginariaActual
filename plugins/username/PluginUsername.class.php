<?php

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginUsername extends Plugin
{

    public function Activate()
    {
        return true;
    }

    public function Deactivate()
    {
        return true;
    }

    public function Init()
    {
        $this->Viewer()->AppendScript(Plugin::GetTemplatePath(__CLASS__) . "/js/jquery.ba-replacetext.min.js");
    }

    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'name' => 'text',
        );
    }


    public static function GetConfig(): array
    {
        $config = array();
        $config = array();

        $config['article'] = true; // применять замену только в статье, иначе - везде

        return $config;
    }

}

