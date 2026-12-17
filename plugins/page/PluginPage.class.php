<?php
/*-------------------------------------------------------
*
*   LiveStreet Engine Social Networking
*   Copyright © 2008 Mzhelskiy Maxim
*
*--------------------------------------------------------
*
*   Official site: www.livestreet.ru
*   Contact e-mail: rus.engine@gmail.com
*
*   GNU General Public License, version 2:
*   http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*
---------------------------------------------------------
*/

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginPage extends Plugin
{

    protected $aInherits = array(
        'module' => array(
            'PluginSitemap_ModuleSitemap' => 'PluginPage_ModuleSitemap',
        ),
    );


    /**
     * Активация плагина "Статические страницы".
     * Создание таблицы в базе данных при ее отсутствии.
     */
    public function Activate()
    {
        if (!$this->isTableExists('prefix_page')) {
            /**
             * При активации выполняем SQL дамп
             */
            $this->ExportSQL(dirname(__FILE__) . '/dump.sql');
        }
        return true;
    }

    /**
     * Инициализация плагина
     */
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
          'about' => 'О проекте',
          'download' => 'Скачать',
          'admin' => 'Управление статическими страницами',
          'create' => 'Создание новой страницы',
          'edit' => 'Редактирование страницы',
          'new' => 'добавить страницу',
          'create_parent_page' => 'Вложить в',
          'create_parent_page_error' => 'Неверно выбрана страница для вложения',
          'create_title' => 'Название',
          'create_title_error' => 'Название страницы должно быть от 2 до 200 символов',
          'create_url' => 'URL',
          'create_url_error' => 'URL должен быть от 1 до 50 символов и только на латинице + цифры и знаки "-", "_"',
          'create_url_error_bad' => 'URL должен отличаться от:',
          'create_text' => 'Текст',
          'create_text_error' => 'Текст страницы должен быть от 1 до 50000 символов',
          'create_seo_keywords' => 'SEO keywords',
          'create_seo_keywords_notice' => 'Ключевые слова для SEO-оптимизации',
          'create_seo_description' => 'SEO description',
          'create_seo_description_notice' => 'Описание для SEO-оптимизации',
          'create_sort' => 'Сортировка',
          'create_sort_notice' => 'Устанавливает сортировку при отображении',
          'create_sort_error' => 'Сортировка должна быть числом',
          'create_active' => 'показывать страницу',
          'create_auto_br' => 'автоматические переносы строк',
          'create_main' => 'отображать на главной странице',
          'create_submit_save' => 'сохранить',
          'create_submit_save_ok' => 'Новая страница добавлена',
          'create_submit_cancel' => 'отмена',
          'edit_notfound' => 'Страница для редактирования не найдена',
          'edit_submit_save_ok' => 'Страница обновлена',
          'admin_title' => 'Название',
          'admin_url' => 'URL',
          'admin_active' => 'Активна',
          'admin_main' => 'На главной',
          'admin_sort_up' => 'Переместить выше',
          'admin_sort_down' => 'Переместить ниже',
          'admin_active_yes' => 'да',
          'admin_active_no' => 'нет',
          'admin_action' => 'Действие',
          'admin_action_edit' => 'Редактировать',
          'admin_action_delete' => 'Удалить',
          'admin_action_delete_ok' => 'Страница удалена',
          'admin_action_delete_error' => 'Возникла ошибка при удалении страницы',
          'admin_action_delete_confirm' => 'Вы действительно хотите удалить эту страницу со всеми вложенными страницами?',
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'table' => array(
                'page' => '___db.table.prefix___page',
            ),
            'sitemap' => array(
                'cache_lifetime' => 60 * 60 * 24,
                'sitemap_priority' => '0.8',
                'sitemap_changefreq' => 'monthly',
            ),
        );
    }

    public static function Configure(): void
    {
        Config::Set('router.page.page', 'PluginPage_ActionPage');
    }

}
