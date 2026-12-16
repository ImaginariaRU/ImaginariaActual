<?php


/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginExtentedimage extends Plugin
{

    public $aInherits = array(
        'module' => array(
            'ModuleImage' => '_ModuleImage',
        ),
    );

    public function Activate()
    {
        return true;
    }

    /**
     * Инициализация плагина
     */
    public function Init()
    {

        $this->Viewer()->AppendScript(
            Plugin::GetTemplatePath(__CLASS__) . '/js/script.js'
        );
        $this->Viewer()->AppendStyle(
            Plugin::GetTemplatePath(__CLASS__) . "/css/jquery.fancybox.css"
        );
        $this->Viewer()->AppendScript(
            Plugin::GetTemplatePath(__CLASS__) . '/js/jquery.fancybox.pack.js'
        );


    }
}
