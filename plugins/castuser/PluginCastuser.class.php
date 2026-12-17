<?php

use Imaginaria\Cache\Cache;

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}

class PluginCastuser extends Plugin {

    public function Activate() {
        Cache::Clean();
        if (!$this->isTableExists('prefix_user_cast_history')) {
            $resutls = $this->ExportSQL(dirname(__FILE__) . '/activate.sql');
            return $resutls['result'];
        }

        return true;
    }

    public function Deactivate(){
    	Cache::Clean();
    	return true;
    }

    public function Init() {    	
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
          'lsgallery_title' => 'Галерея',
          'notify_title' => 
          array (
            'topic' => 'Вас упомянули в топике',
            'comment' => 'Вас упомянули в комментарии',
          ),
        );
    }


    public static function GetConfig(): array
    {
        $config = array();
        /**
         * Конфиг
         */

        $config = array();

        $config['db']['table']['user_cast_history'] = '___db.table.prefix___user_cast_history';

        return $config;
    }

}
