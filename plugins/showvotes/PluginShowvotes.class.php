<?php
/**
 * ShowVotes
 * by Stanislav Nevolin, stanislav@nevolin.info
 */

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginShowvotes extends Plugin
{
    /**
     * Plugin Activation
     */
    public function Activate()
    {
        return true;
    }

    /**
     * Plugin Initialization
     */
    public function Init()
    {
        if ($this->PluginShowvotes_ModuleVote_IsAllowed()) {
            $this->Viewer()->AppendScript(Plugin::GetTemplatePath(__CLASS__) . "js/poshytip_tooltip.js");
        }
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
          'shv_positive' => 'Количество проголосовавших положительно',
          'shv_negative' => 'Количество проголосовавших отрицательно',
          'shv_neutral' => 'Количество проголосовавших нейтрально',
        );
    }


    public static function GetConfig(): array
    {
        $config = array();
        /**
         * ShowVotes
         * by Stanislav Nevolin, stanislav@nevolin.info
         */
        $config = array();

        /**
         * Who can see voters:
         * "admin" — only admins
         * "author" — only topic author and admins
         * "user" — only all registered users and admins
         * "all" or any other value — all users including guests
         */
        $config['can_see'] = "user";

        /**
         * positive voters display limit
         * -1 = no limit
         */
        $config['positive_display_limit'] = 10;

        /**
         * negative voters display limit
         * -1 = no limit
         */
        $config['negative_display_limit'] = 10;

        /**
         * abstaining voters display limit
         * -1 = no limit
         */
        $config['neutral_display_limit'] = 10;

        /**
         * Enables topic_add date restriction.
         */
        $config['topic_add_date_restriction'] = false;

        /**
         * Voters will be displayed only in topics which date_add will be later than this value.
         * To disable it set $config['topic_add_date_restriction'] to false;
         */
        $config['available_from_date'] = '2014-10-19 00:00:00';


        return $config;
    }

}
