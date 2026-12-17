<?php

use Imaginaria\Lang;
use Imaginaria\Cache\Cache;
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
 * Экшен обработки УРЛа вида /admin/
 *
 * @package actions
 * @since 1.0
 */
class ActionAdmin extends Action
{
    /**
     * Текущий пользователь
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;
    /**
     * Главное меню
     *
     * @var string
     */
    protected $sMenuHeadItemSelect = 'admin';

    /**
     * Инициализация
     *
     * @return string
     */
    public function Init()
    {
        /**
         * Если нет прав доступа - перекидываем на 404 страницу
         */
        if (!$this->User_IsAuthorization() or !$oUserCurrent = $this->User_GetUserCurrent() or !$oUserCurrent->isAdministrator()) {
            return parent::EventNotFound();
        }
        $this->SetDefaultEvent('index');

        $this->oUserCurrent = $oUserCurrent;
    }

    /**
     * Выполняется при завершении работы экшена
     *
     */
    public function EventShutdown()
    {
        /**
         * Загружаем в шаблон необходимые переменные
         */
        $this->Viewer()->Assign('sMenuHeadItemSelect', $this->sMenuHeadItemSelect);
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Регистрация евентов
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
        $this->AddEvent('plugins', 'EventPlugins');
        $this->AddEvent('restorecomment', 'EventRestoreComment');
        $this->AddEvent('userfields', 'EventUserfields');
        $this->AddEvent('recalcfavourite', 'EventRecalculateFavourite');
        $this->AddEvent('recalcvote', 'EventRecalculateVote');
        $this->AddEvent('recalctopic', 'EventRecalculateTopic');
    }

    /**
     * Отображение главной страницы админки
     * Нет никакой логики, просто отображение дефолтного шаблона евента index.tpl
     */
    protected function EventIndex()
    {

    }

    /**
     * Перестроение дерева комментариев, актуально при $config['module']['comment']['use_nested'] = true;
     *
     */
    protected function EventRestoreComment()
    {
        $this->Security_ValidateSendForm();
        set_time_limit(0);
        $this->Comment_RestoreTree();
        Cache::Clean();

        $this->Message()->AddNotice(Lang::get('admin_comment_restore_tree'), Lang::get('attention'));
        $this->SetTemplateAction('index');
    }

    /**
     * Пересчет счетчика избранных
     *
     */
    protected function EventRecalculateFavourite()
    {
        $this->Security_ValidateSendForm();
        set_time_limit(0);
        $this->Comment_RecalculateFavourite();
        $this->Topic_RecalculateFavourite();
        Cache::Clean();

        $this->Message()->AddNotice(Lang::get('admin_favourites_recalculated'), Lang::get('attention'));
        $this->SetTemplateAction('index');
    }

    /**
     * Пересчет счетчика голосований
     */
    protected function EventRecalculateVote()
    {
        $this->Security_ValidateSendForm();
        set_time_limit(0);
        $this->Topic_RecalculateVote();
        Cache::Clean();

        $this->Message()->AddNotice(Lang::get('admin_votes_recalculated'), Lang::get('attention'));
        $this->SetTemplateAction('index');
    }

    /**
     * Пересчет количества топиков в блогах
     */
    protected function EventRecalculateTopic()
    {
        $this->Security_ValidateSendForm();
        set_time_limit(0);
        $this->Blog_RecalculateCountTopic();
        Cache::Clean();

        $this->Message()->AddNotice(Lang::get('admin_topics_recalculated'), Lang::get('attention'));
        $this->SetTemplateAction('index');
    }

    /**
     * Страница со списком плагинов
     *
     */
    protected function EventPlugins()
    {
        $this->sMenuHeadItemSelect = 'plugins';
        /**
         * Обработка удаления плагинов
         */
        if (isPost('submit_plugins_del')) {
            $this->Security_ValidateSendForm();

            $aPluginsDelete = getRequest('plugin_del');
            if (is_array($aPluginsDelete)) {
                $this->Plugin_Delete(array_keys($aPluginsDelete));
            }
        }
        /**
         * Получаем название плагина и действие
         */
        if ($sPlugin = getRequestStr('plugin', null, 'get') and $sAction = getRequestStr('action', null, 'get')) {
            return $this->SubmitManagePlugin($sPlugin, $sAction);
        }
        /**
         * Получаем список блогов
         */
        $aPlugins = $this->Plugin_GetList(array('order' => 'name'));
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign("aPlugins", $aPlugins);
        $this->Viewer()->AddHtmlTitle(Lang::get('plugins_administartion_title'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('plugins');
    }

    /**
     * Активация\деактивация плагина
     *
     * @param string $sPlugin Имя плагина
     * @param string $sAction Действие
     */
    protected function SubmitManagePlugin($sPlugin, $sAction)
    {
        $this->Security_ValidateSendForm();
        if (!in_array($sAction, array('activate', 'deactivate'))) {
            $this->Message()->AddError(Lang::get('plugins_unknown_action'), Lang::get('error'), true);
            Router::Location(Router::GetPath('plugins'));
        }
        /**
         * Активируем\деактивируем плагин
         */
        if ($bResult = $this->Plugin_Toggle($sPlugin, $sAction)) {
            $this->Message()->AddNotice(Lang::get('plugins_action_ok'), Lang::get('attention'), true);
        } else {
            if (!($aMessages = $this->Message()->GetErrorSession()) or !count($aMessages)) $this->Message()->AddErrorSingle(Lang::get('system_error'), Lang::get('error'), true);
        }
        /**
         * Возвращаем на страницу управления плагинами
         */
        Router::Location(Router::GetPath('admin') . 'plugins/');
    }

    /**
     * Управление полями пользователя
     *
     */
    protected function EventUserFields()
    {
        switch (getRequestStr('action')) {
            /**
             * Создание нового поля
             */
            case 'add':
                /**
                 * Обрабатываем как ajax запрос (json)
                 */
                $this->Viewer()->SetResponseAjax('json');
                if (!$this->checkUserField()) {
                    return;
                }
                $oField = Engine::GetEntity('User_Field');
                $oField->setName(getRequestStr('name'));
                $oField->setTitle(getRequestStr('title'));
                $oField->setPattern(getRequestStr('pattern'));
                if (in_array(getRequestStr('type'), $this->User_GetUserFieldTypes())) {
                    $oField->setType(getRequestStr('type'));
                } else {
                    $oField->setType('');
                }

                $iId = $this->User_addUserField($oField);
                if (!$iId) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                /**
                 * Прогружаем переменные в ajax ответ
                 */
                $this->Viewer()->AssignAjax('id', $iId);
                $this->Viewer()->AssignAjax('lang_delete', Lang::get('user_field_delete'));
                $this->Viewer()->AssignAjax('lang_edit', Lang::get('user_field_update'));
                $this->Message()->AddNotice(Lang::get('user_field_added'), Lang::get('attention'));
                break;
            /**
             * Удаление поля
             */
            case 'delete':
                /**
                 * Обрабатываем как ajax запрос (json)
                 */
                $this->Viewer()->SetResponseAjax('json');
                if (!getRequestStr('id')) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                $this->User_deleteUserField(getRequestStr('id'));
                $this->Message()->AddNotice(Lang::get('user_field_deleted'), Lang::get('attention'));
                break;
            /**
             * Изменение поля
             */
            case 'update':
                /**
                 * Обрабатываем как ajax запрос (json)
                 */
                $this->Viewer()->SetResponseAjax('json');
                if (!getRequestStr('id')) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                if (!$this->User_userFieldExistsById(getRequestStr('id'))) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return false;
                }
                if (!$this->checkUserField()) {
                    return;
                }
                $oField = Engine::GetEntity('User_Field');
                $oField->setId(getRequestStr('id'));
                $oField->setName(getRequestStr('name'));
                $oField->setTitle(getRequestStr('title'));
                $oField->setPattern(getRequestStr('pattern'));
                if (in_array(getRequestStr('type'), $this->User_GetUserFieldTypes())) {
                    $oField->setType(getRequestStr('type'));
                } else {
                    $oField->setType('');
                }

                if ($this->User_updateUserField($oField)) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                $this->Message()->AddNotice(Lang::get('user_field_updated'), Lang::get('attention'));
                break;
            /**
             * Показываем страницу со списком полей
             */
            default:
                /**
                 * Загружаем в шаблон JS текстовки
                 */
                Lang::addJs(array('user_field_delete_confirm'));
                /**
                 * Получаем список всех полей
                 */
                $this->Viewer()->Assign('aUserFields', $this->User_getUserFields());
                $this->Viewer()->Assign('aUserFieldTypes', $this->User_GetUserFieldTypes());
                $this->SetTemplateAction('user_fields');
        }
    }

    /**
     * Проверка поля пользователя на корректность из реквеста
     *
     * @return bool
     */
    public function checkUserField()
    {
        if (!getRequestStr('title')) {
            $this->Message()->AddError(Lang::get('user_field_error_add_no_title'), Lang::get('error'));
            return false;
        }
        if (!getRequestStr('name')) {
            $this->Message()->AddError(Lang::get('user_field_error_add_no_name'), Lang::get('error'));
            return false;
        }
        /**
         * Не допускаем дубликатов по имени
         */
        if ($this->User_userFieldExistsByName(getRequestStr('name'), getRequestStr('id'))) {
            $this->Message()->AddError(Lang::get('user_field_error_name_exists'), Lang::get('error'));
            return false;
        }
        return true;
    }
}
