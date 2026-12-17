<?php

/* ---------------------------------------------------------------------------
 * @Plugin Name: changemail
 * @Description: Change mail plugin
 * @Author URI: http://lsmods.ru
 * @LiveStreet Version: 0.5.1
 * @Plugin Version:	1.0.0
 * ----------------------------------------------------------------------------
 */

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class Pluginchangemail extends Plugin
{

    protected $aInherits = array(
        'action' => array('ActionSettings', 'ActionLogin'),
        'module' => array('ModuleUser'),
        'mapper' => array('ModuleUser_MapperUser' => '_ModuleUser_MapperUser')
    );

    public function Activate()
    {
        if (file_exists($file = dirname(__FILE__) . "/install.sql"))
            $this->ExportSQL($file);
        return true;
    }

    public function Deactivate()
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
          'changemail' => 'Смена почтового адреса',
          'settings_profile_mail_change_need_continue' => '<b> На email <u>%%mail%%</u> выслано письмо для смены адреса почты, перейдите по ссылке из письма!</b>',
          'setting_email_change_succes' => 'Ваш емайл успешно изменен',
          'changemail_bad_code' => 'Неверный код на изменение почтового адреса.',
          'notify_changemail_report_title' => 'Запрос на изменение почтового ящика',
        );
    }


    public static function Configure(): void
    {
        Config::Set('db.table.changemail', '___db.table.prefix___changemail');
    }

}
