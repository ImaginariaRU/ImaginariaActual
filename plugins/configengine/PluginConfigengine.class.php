<?php
/*
	Configengine plugin
	(P) PSNet, 2008 - 2013
	http://psnet.lookformp3.net/
	http://livestreet.ru/profile/PSNet/
	https://catalog.livestreetcms.com/profile/PSNet/
	http://livestreetguide.com/developer/PSNet/
*/

if (!class_exists('Plugin')) {
    die ('Kokobubble!');
}

class PluginConfigengine extends Plugin
{

    public function Activate()
    {
        if (!$this->isTableExists('prefix_plugins_settings')) {
            $this->ExportSQL(dirname(__FILE__) . '/plugins_settings.sql');
        }
        return true;
    }

    // ---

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
          'Title' => 'Хранилище данных для плагинов',
          'Plugins_List' => 'Список плагинов, которые хранят конфиги в БД',
          'Plugins_List_Empty' => 'Хранящихся конфигов плагинов в БД нету.',
          'Plugins_List_Plugin_Name' => 'Имя плагина',
          'Plugins_List_Plugin_Autoload' => 'Конфиг загружается вместе с ядром',
          'Plugins_List_Plugin_Controls' => 'Управление',
          'Plugins_List_Plugin_Autoload_Yes' => 'Да',
          'Plugins_List_Plugin_Autoload_No' => 'Нет',
          'Plugins_List_Plugin_Delete_Config' => 'Удалить хранилище из БД',
          'Plugins_List_Plugin_Export_Config' => 'Экспорт настроек плагина в файл',
          'Plugins_List_Plugin_Delete_Question' => 'Удалить конфиг?',
          'Plugins_List_Plugin_Name_Storage' => 'Это хранилище-ключ для плагина',
          'Import_Settings' => 'Импорт настроек плагина из файла экспорта',
          'Import_Field_Tip' => 'Кликните сюда и выберите файл для импорта настроек плагина',
          'Import_Submit' => 'Загрузить файл и выполнить импорт в базу',
          'Wrong_File' => 'Указанный файл не является файлом настроек плагина или поврежден. Файл также не должен быть в архиве и обязан иметь расширение <i>.ces</i>',
          'Import_Was_Successful' => 'Импорт файла настроек плагина <b>%%pluginname%%</b> прошел успешно.',
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'Plugins_Count_Per_Page' => 20,
            'table' => array(
                'config' => '___db.table.prefix___plugins_settings',
            ),
            'url' => 'configengine',
            'plugins_data_signature_prefix' => '_data_',
            'AC_Exclude_Config_Keys' => array(
                'table.config',
                'plugins_data_signature_prefix',
                'url',
            ),
            'hook_priority' => array(
                'lang_init_start' => PHP_INT_MAX,
            ),
        );
    }

    public function Configure(): void
    {
        Config::Set('router.page.' . Config::Get('plugin.configengine.url'), 'PluginConfigengine_ActionConfigengine');
    }

}

?>