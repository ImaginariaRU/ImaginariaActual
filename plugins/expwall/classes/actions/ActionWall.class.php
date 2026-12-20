<?php

use Imaginaria\Lang;
use Imaginaria\Message;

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

class PluginExpwall_ActionWall extends ActionPlugin
{

    /**
     * Текущий юзер
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;
    protected $sMenuHeadItemSelect = 'wall';

    /**
     * Инициализация экшена
     */
    public function Init()
    {

        /**
         * Инициализация текущего юзера
         */
        $this->oUserCurrent = $this->User()->GetUserCurrent();

        $this->SetDefaultEvent('index');
    }

    public function EventAdd()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');

        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        if (!$this->User()->CanWriteProfile($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('profile_write_activation_required'), Lang::get('error'));
            return;
        }

        $iUserId = getRequest('iuser');

        if (!$oUser = $this->User()->GetUserById($iUserId)) {
            return parent::EventNotFound();
        }
        
        /**
         * Создаем запись
         */
        $oWall = Engine::GetEntity('Wall');
        $oWall->_setValidateScenario('add');
        $oWall->setWallUserId($oUser->getId());
        $oWall->setUserId($this->oUserCurrent->getId());
        $oWall->setText(getRequest('sText'));
        $oWall->setPid(getRequest('iPid'));
        // print_r($_POST);
        $this->Hook()->Run('wall_add_validate_before', array('oWall' => $oWall));
        if ($oWall->_Validate()) {
            /**
             * Экранируем текст и добавляем запись в БД
             */
            $oWall->setText($this->Text()->Parser($oWall->getText()));
            $this->Hook()->Run('wall_add_before', array('oWall' => $oWall));
            if ($this->Wall()->AddWall($oWall)) {
                $this->Hook()->Run('wall_add_after', array('oWall' => $oWall));
                /**
                 * Отправляем уведомления
                 */
                
                if ($oWallParent = $oWall->GetPidWall() and $oWallParent->getUserId() != $oWall->getUserId()) {

                    // Ответ на ваше сообщение на стене
                    $this->Notify()->SendWallReply($oWallParent, $oWall, $this->oUserCurrent);
                    
                } elseif ($oWall->getWallUserId() != $oWall->getUserId()) {

                    // Новое сообщение на вашей стене
                    $this->Notify()->SendWallNew($oWall, $this->oUserCurrent);
                }
                
                // Новое сообщение на вашей стене
/*
                if ($oWall->getWallUserId() != $oWall->getUserId()) {
                    $this->Notify()->SendWallNew($oWall, $this->oUserCurrent);
                }
                
                // Ответ на ваше сообщение на стене
                if ($oWallParent = $oWall->GetPidWall() and $oWallParent->getUserId() != $oWall->getUserId()) {
                    $this->Notify()->SendWallReply($oWallParent, $oWall, $this->oUserCurrent);
                }
*/
                /**
                 * Добавляем событие в ленту
                 */
                $this->Stream()->Write($oWall->getUserId(), 'add_wall', $oWall->getId());
            } else {
                Message::AddError(Lang::get('wall_add_error'), Lang::get('error'));
            }
        } else {
            Message::AddError($oWall->_getValidateError(), Lang::get('error'));
        }
    }

    /**
     * Ajax подгрузка сообщений стены
     */
    public function EventLoad()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        $iPage = getRequest('ipage');
        /**
         * Формируем фильтр для запроса к БД
         */
        $aFilter = array(
            'pid' => null
        );
        if (is_numeric(getRequest('iIdLess'))) {
            $aFilter['id_less'] = getRequest('iIdLess');
        } elseif (is_numeric(getRequest('iIdMore'))) {
            $aFilter['id_more'] = getRequest('iIdMore');
        }
        /**
         * Получаем сообщения и формируем ответ
         */
        $aWall = $this->Wall()->GetWall($aFilter, array(), $iPage, Config::Get('module.wall.per_page'));
        $this->Viewer()->Assign('aWall', $aWall['collection']);
        $this->Viewer()->Assign('oUserCurrent', $this->oUserCurrent); // хак, т.к. к этому моменту текущий юзер не загружен в шаблон
        $this->Viewer()->AssignAjax('sText', $this->Viewer()->Fetch(Plugin::GetTemplatePath('expwall') . '/wall_items.tpl'));
        $this->Viewer()->AssignAjax('iCountWall', $aWall['count']);
        $this->Viewer()->AssignAjax('iCountWallReturn', count($aWall['collection']));
    }

    /**
     * Завершение работы экшена
     */
    public function EventShutdown()
    {
        $this->Viewer()->Assign('sMenuHeadItemSelect', $this->sMenuHeadItemSelect);
    }

    /**
     * Регистрируем евенты
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
        $this->AddEventPreg('/^ajax$/i', '/^load-reply$/i', 'EventReply');
        $this->AddEventPreg('/^ajax$/i', '/^load$/i', 'EventLoad');
        $this->AddEventPreg('/^ajax$/i', '/^add$/i', 'EventAdd');
    }

    protected function EventReply()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        $iId = getRequest('iId');
        if (!($oWall = $this->Wall()->GetWallById($iId)) or $oWall->getPid()) {
            return parent::EventNotFound();
        }

        $aFilter = array(
            'pid' => $oWall->getId()
        );
        $aWall = $this->Wall()->GetWall($aFilter, array('id' => 'asc'), 1, 300);
        $this->Viewer()->Assign('aReplyWall', $aWall['collection']);

        /**
         * Внимание, вопрос, почему здесь грузится шаблон из \templates\skin\synio\actions\ActionProfile\wall_items_reply.tpl
         * А не из <plugin>\templates\skin\default\wall_items_reply.tpl ???
         */

        $this->Viewer()->AssignAjax('sText', $this->Viewer()->Fetch('actions/ActionProfile/wall_items_reply.tpl'));
        $this->Viewer()->AssignAjax('iCountWall', $aWall['count']);
        $this->Viewer()->AssignAjax('iCountWallReturn', count($aWall['collection']));
    }

    protected function EventIndex()
    {
        $iPage = $this->GetEventMatch(2) ? $this->GetEventMatch(2) : 1;

        $aResult = $this->Wall()->GetWall(array('pid' => null), array(), $iPage, Config::Get('module.wall.per_page'));
        $aWall = $aResult['collection'];
        $this->Viewer()->Assign('iCountWall', $aResult['count']);
        $this->Viewer()->Assign('iCountWallReturn', count($aResult['collection']));

        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.wall.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('index'));
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aWall', $aWall);
        $this->Viewer()->Assign('aPaging', $aPaging);
    }
}
