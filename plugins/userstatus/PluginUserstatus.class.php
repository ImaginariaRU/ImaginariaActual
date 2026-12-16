<?php
/*---------------------------------------------------------------------------
* @Module Name: UserStatus
* @Description: UserStatus for LiveStreet
* @Version: 1.0
* @Author: Chiffa
* @LiveStreet version: 1.X
* @File Name: PluginUserstatus.class.php
* @License: CC BY-NC, http://creativecommons.org/licenses/by-nc/3.0/
*----------------------------------------------------------------------------
*/

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginUserstatus extends Plugin
{

    protected $aInherits = array(
        'action' => array(
            'ActionAjax'
        )
    );
    protected $aDelegates = array(
        // вызывает баг "непонятная хуйня"
        //	'template' => array(
        //		'actions/ActionProfile/status_item.tpl'
        //	)
    );


    /**
     * Активация плагина
     */
    public function Activate()
    {
        if (!$this->isTableExists('prefix_user_status')) {
            $this->ExportSQL(dirname(__FILE__) . '/sql/install.sql');
        }
        return true;
    }

    /**
     * Инициализация плагина
     */
    public function Init()
    {
        /**
         * Подключаем CSS
         */
        $this->Viewer()->AppendStyle(Plugin::GetTemplatePath(__CLASS__) . 'css/userstatus.css');
        /**
         * Подключаем JS
         */
        $this->Viewer()->AppendScript(Plugin::GetPath(__CLASS__) . 'templates/framework/js/userstatus.js');
        $this->Viewer()->Assign('sTemplatePathStatus', rtrim(Plugin::GetTemplatePath(__CLASS__), '/'));
    }

    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'user_status_setup' => 'Изменить статус',
          'user_status_update' => 'Обновлен',
          'user_status_change_ok' => 'Статус сохранен',
          'user_status_save' => 'Сохранить',
          'user_status_cancel' => 'Отменить',
        );
    }

}

?>