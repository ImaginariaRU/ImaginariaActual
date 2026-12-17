<?php

use Imaginaria\Cache\Cache;

/*-------------------------------------------------------
*
*   CMS LiveStreet (1.x)
*   Plugin Complaint v1.1.0
*   Сделано руками @ Сергей Сарафанов (sersar)
*   ВК: vk.com/sersar | E-mail: sersar@ukr.net
*
---------------------------------------------------------
*/

if (!class_exists('Plugin')) {
    die('Hacking attemp!');
}

class PluginComplaint extends Plugin
{
    public function Activate()
    {
        Cache::Clean();
        if (!$this->isTableExists('prefix_complaint')) {
            $resutls = $this->ExportSQL(dirname(__FILE__) . '/sql/install.sql');
        }
        return true;
    }

    public function Init()
    {
        $this->Viewer()->AppendScript(Plugin::GetTemplatePath(__CLASS__) . 'js/script.js');
        $this->Viewer()->AppendStyle(Plugin::GetTemplateWebPath(__CLASS__) . 'css/style.css');
    }

    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'complaint' => 'Жалоба',
          'complaints' => 'Жалобы',
          'admin_list' => 'Страница со списком жалоб',
          'list' => 
          array (
            'date_add' => 'Жалоба добавлена',
            'user' => 'От пользователя',
            'topic' => 'Дискуссия',
            'text' => 'Текст',
            'author' => 'Автор',
            'empty' => 'Список пуст',
            'user_not_found' => 'Пользователь удалён',
            'topic_not_found' => 'Дискуссия удалёна',
          ),
          'button' => 
          array (
            'complaint' => 'Пожаловаться',
            'submit' => 'Отправить',
            'cancel' => 'Отмена',
          ),
          'notify_admin' => 'Новая жалоба',
          'dialog_title' => 'Пожаловаться',
          'dialog_text' => 'Текст',
          'add_ok' => 'Жалоба принята',
          'error' => 
          array (
            'topic_not_found' => 'Дискуссия не найдена',
            'topic_user_user' => 'Нельзя подавать жалобу на свою дискуссию',
            'complaint_text_limit' => 'текста',
            'already_send' => 'Жалоба уже принята',
          ),
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'send_admin_mail' => true,
            'admin_mail' => 'admin@admin.adm',
            'text' => array(
                'max_length' => 250,
                'min_length' => 3,
            ),
            'per_page' => 20,
        );
    }

    public static function Configure(): void
    {
        Config::Set('db.table.complaint.complaint', '___db.table.prefix___complaint');
        Config::Set('router.page.complaint', 'PluginComplaint_ActionComplaint');
    }

}