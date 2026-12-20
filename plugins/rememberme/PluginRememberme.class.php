<?php

use Imaginaria\Cache\Cache;

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginRememberme extends Plugin
{

    protected $aInherits = array(
        'module' => array('ModuleUser'),
        'mapper' => array('ModuleUser_MapperUser'),
        'entity' => array('ModuleUser_EntitySession'),
    );


    /**
     * Активация плагина.
     */
    public function Activate()
    {
        Cache::Clean();
        $this->ExportSQL(dirname(__FILE__) . '/sql.sql');
        return true;
    }

    /**
     * Деактивация плагина.
     */
    public function Deactivate()
    {
        Cache::Clean();
        $this->ExportSQL(dirname(__FILE__) . '/deactivate.sql');
        return true;
    }

    /**
     * Инициализация плагина
     */
    public function Init()
    {
    }
}
