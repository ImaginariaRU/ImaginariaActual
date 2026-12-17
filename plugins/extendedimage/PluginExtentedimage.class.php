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

    public static function GetConfig(): array
    {
        return array(
            'topic_preview_width' => 600,
            'comment_preview_width' => 100,
            'topic_preview_enable' => true,
            'comment_preview_enable' => false,
        );
    }

    public static function Configure(): void
    {
        $acfgAllowTagParams = Config::Get('jevix.default.cfgAllowTagParams');
        foreach ($acfgAllowTagParams as $sKey => $aItem) {
            if ($aItem[0] == 'a') {
                $acfgAllowTagParams[$sKey][1] = array_merge(
                    $aItem[1],
                    array('target' => array('_blank'), 'class' => array('clickable_img'))
                );
            }
        }
        Config::Set('jevix.default.cfgAllowTagParams', $acfgAllowTagParams);
    }

}
