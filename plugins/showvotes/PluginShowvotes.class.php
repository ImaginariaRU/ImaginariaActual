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

}
