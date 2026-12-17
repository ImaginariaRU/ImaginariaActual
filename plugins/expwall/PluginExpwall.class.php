<?php

/* -------------------------------------------------------
 *
 *   LiveStreet (v1.x)
 *   Plugin Expanded wall (v.0.3)
 *   Copyright © 2011 Bishovec Nikolay
 *
 * --------------------------------------------------------
 *
 *   Plugin Page: http://netlanc.net
 *   Contact e-mail: netlanc@yandex.ru
 *
  ---------------------------------------------------------
 */

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginExpwall extends Plugin
{

    public $aDelegates = array(
        'template' => array(
            'actions/ActionProfile/wall.tpl' => '_actions/ActionWall/wall.tpl',
        ),
    );

    // Активация плагина
    public function Activate()
    {
        return true;
    }


    public function Deactivate()
    {
        return true;
    }


    // Инициализация плагина
    public function Init()
    {
        $this->Viewer()->AppendStyle(Plugin::GetTemplatePath(__CLASS__) . "/css/style.css"); // Добавление своего CSS
        $this->Viewer()->Assign('sTPWall', rtrim(Plugin::GetTemplatePath('expwall'), '/'));
        $this->Viewer()->Assign('sTWWall', rtrim(Plugin::GetTemplateWebPath('expwall'), '/'));
    }

    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'title_block' => 'Стена',
          'comments' => 'Комментарии',
        );
    }


    public static function GetConfig(): array
    {
        return array();
    }

    public static function Configure(): void
    {
        Config::Set('router.page.wall', 'PluginExpwall_ActionWall');

        Config::Set('block.rule_wall', array(
            'action' => 'index',
            'blocks' => array(
                'right' => array(
                    'wall' => array(
                        'params' => array(
                            'plugin' => 'expwall',
                        ),
                        'priority' => 100,
                    ),
                )
            )
        ));
    }

}

