<?php
/*
  Delayed post plugin
  (P) Rafrica.net Studio, 2010 - 2012
  http://we.rafrica.net/
*/

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginDelayedpost extends Plugin
{

    protected $aInherits = array(
        'mapper' => array('ModuleTopic_MapperTopic', 'ModuleStream_MapperStream'),
        'module' => array('ModuleStream', 'ModuleTopic'),
    );

    public function Activate()
    {
        return true;
    }

    //*********************************************************************************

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
          'sidebar_title' => 'Время публикации',
          'sidebar_title_not_active' => '(время не задано)',
          'sidebar_clear_date_select_title' => 'Очистить изменение даты',
          'sidebar_time_on_server' => 'Время на сервере:',
          'sidebar_time_on_server_not_auto' => '(не обновляется)',
          'new_topic_action_timeshifted' => 'Отложенные',
        );
    }

}
