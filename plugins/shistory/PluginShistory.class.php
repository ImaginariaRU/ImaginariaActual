<?php

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginSHistory extends Plugin
{

    protected $aInherits = array(
        'module' => array('Sessions')
    );

    public function Init()
    {
        if ($this->User()->IsAuthorization()) {
            $this->oUserCurrent = $this->User()->GetUserCurrent();
            $this->PluginSHistory_Sessions_update($this->oUserCurrent);
        }
        return true;
    }

    public function Activate()
    {
        $this->ExportSQL(dirname(__FILE__) . '/install.sql');
        return true;
    }

    public function Deactivate()
    {
        $this->ExportSQL(dirname(__FILE__) . '/delete.sql');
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
          'title' => 'История сессий',
          'date' => 'Дата авторизации',
          'ip' => 'IP адрес',
          'os' => 'ОС',
          'agent' => 'Браузер',
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'hook_priority' => array(
                'template_menu_settings_settings_item' => -10,
            ),
        );
    }

    public static function Configure(): void
    {
        Config::Set('shistoryLimit', 10);

        Config::Set('block.rule_sessions', array(
            'action' => array(
                'sessions',
            ),
            'blocks' => array(
                'right' => array('actions/ActionProfile/sidebar.tpl')
            )
        ));

        Config::Set('router.page.sessions', 'PluginSHistory_ActionSessions');
        Config::Set('db.table.shistory', '___db.table.prefix___shistory');
    }

}
