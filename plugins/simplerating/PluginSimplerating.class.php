<?php
/*-------------------------------------------------------
*
*   Simple Rating
*   Copyright  2012 Denis Shakhov
*
*--------------------------------------------------------
*
*   Contact e-mail: work@deniart.ru
*
---------------------------------------------------------
*/

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginSimplerating extends Plugin
{

    protected $aInherits = array(
        'action' => array('ActionBlogs', 'ActionAjax'),
        'module' => array('ModuleRating', 'ModuleBlog', 'ModuleStream'),
        'mapper' => array('ModuleBlog_MapperBlog'),
        'block' => array('BlockBlogs'),
    );

    protected $aDelegates = array(
        'template' => array(
            'blog_list.tpl',
            'user_list.tpl',
            'blocks/block.blogs_top.tpl',
            'actions/ActionProfile/profile_top.tpl',
        ),
    );


    /**
     * Активация плагина
     */
    public function Activate()
    {
        return true;
    }


    /**
     * Инициализация плагина
     */
    public function Init()
    {
        $this->Viewer()->AppendStyle(Plugin::GetTemplateWebPath(__CLASS__) . 'css/simplerating.css');
    }

    public static function GetConfig(): array
    {
        $config = array();
        // Значение на которое увеличивается рейтинг пользователя
        // при голосовании за его комментариий
        $config['user_vote_comment_value'] = 0.1;

        // Значение на которое увеличивается рейтинг пользователя
        // при голосовании за его топик
        $config['user_vote_topic_value'] = 1;

        // Сортировать блоги по кол-ву читателей.
        // Если установлено в false, то блоги будут сортироваться
        // по кол-ву топиков
        $config['sort_blogs_by_count_user'] = true;


        return $config;
    }

}

?>