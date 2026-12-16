<?php

use Imaginaria\Lang;

/*-------------------------------------------------------
*
*   CMS LiveStreet (1.x)
*   Plugin Complaint v1.0.0
*   Сделано руками @ Сергей Сарафанов (sersar)
*   ВК: vk.com/sersar | E-mail: sersar@ukr.net
*
---------------------------------------------------------
*/

class PluginComplaint_ActionComplaint extends ActionPlugin
{
    protected $oUserCurrent = null;
    protected $sMenuHeadItemSelect = 'complaint';
    protected $sMenuItemSelect = 'complaint';

    public function Init()
    {
        $this->oUserCurrent = $this->User_GetUserCurrent();
        $this->SetTemplateAction('index');
    }

    /**
     * Обработка
     */
    public function EventAjaxComplaint()
    {
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            $this->Message()->AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Топик существует?
         */
        if (!($oTopic = $this->Topic_GetTopicById(getRequestStr('topic_id', null, 'post')))) {
            $this->Message()->AddErrorSingle(Lang::get('plugin.complaint.error.topic_not_found'), Lang::get('error'));
            return;
        }
        /**
         * Самому себе нельзя довалять жалобу
         */
        if ($oTopic->getUserId() == $this->oUserCurrent->getId()) {
            $this->Message()->AddErrorSingle(Lang::get('plugin.complaint.error.topic_user_user'), Lang::get('attention'));
            return;
        }
        /**
         * Проверяем была уже добавлена жалоба от данного пользователя
         */
        if ($this->PluginComplaint_Complaint_CheckComplaintByTarget($oTopic->getId(), $this->oUserCurrent->getId())) {
            $this->Message()->AddErrorSingle(Lang::get('plugin.complaint.error.already_send'), Lang::get('error'));
            return;
        }
        $sText = trim(strip_tags(getRequest('complaint_text', null, 'post')));
        $oComplaint = Engine::GetEntity('PluginComplaint_ModuleComplaint_EntityComplaint');
        $oComplaint->_setValidateScenario('complaint');
        $oComplaint->setTopicId($oTopic->getId());
        $oComplaint->setUserId($this->oUserCurrent->getId());
        $oComplaint->setText($sText);
        if (!$oComplaint->_Validate()) {
            $this->Message()->AddError($oComplaint->_getValidateError(), Lang::get('error'));
            return;
        }
        if ($this->PluginComplaint_Complaint_AddComplaint($oComplaint)) {
            if (Config::Get('plugin.complaint.send_admin_mail') and Config::Get('plugin.complaint.admin_mail')) {
                $this->PluginComplaint_Complaint_AddAdminNotice($oComplaint);
            }
            $this->Message()->AddNoticeSingle(Lang::get('plugin.complaint.add_ok'), Lang::get('attention'));
        } else {
            $this->Message()->AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
        }
    }

    /**
     * Админка
     */
    public function EventAdmin()
    {
        if (!$this->oUserCurrent or !$this->oUserCurrent->isAdministrator()) {
            return parent::EventNotFound();
        }
        $iPage = $this->GetParamEventMatch(0, 2) ? $this->GetParamEventMatch(0, 2) : 1;
        /**
         * Получаем список жалоб
         */
        $aResult = $this->PluginComplaint_Complaint_GetComplaintsByFilter(array(), $iPage, Config::Get('plugin.complaint.per_page'));
        $aComplaints = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('plugin.complaint.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('complaint') . 'admin');
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aComplaints', $aComplaints);
        $this->Viewer()->Assign('aPaging', $aPaging);
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('admin');
    }

    /**
     * Регистрируем евенты
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('ajax_complaint', 'EventAjaxComplaint');
        $this->AddEventPreg('/^admin$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventAdmin');
        $this->AddEvent('admin', 'EventAdmin');
    }
}