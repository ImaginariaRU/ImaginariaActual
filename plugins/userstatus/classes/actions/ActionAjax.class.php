<?php

use Imaginaria\Lang;
use Imaginaria\Message;
/*---------------------------------------------------------------------------
* @Module Name: UserStatus
* @Description: UserStatus for LiveStreet
* @Version: 1.0
* @Author: Chiffa
* @LiveStreet version: 1.X
* @File Name: ActionAjax.class.php
* @License: CC BY-NC, http://creativecommons.org/licenses/by-nc/3.0/
*----------------------------------------------------------------------------
*/


/**
 * Экшен обработки ajax запросов
 * Ответ отдает в JSON фомате
 *
 */
class PluginUserstatus_ActionAjax extends PluginUserstatus_Inherit_ActionAjax
{

    /**
     * Регистрация евентов
     */
    protected function RegisterEvent()
    {
        parent::RegisterEvent();
        $this->AddEventPreg('/^user$/i', '/^status$/', 'EventUserStatus');
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Устанавливает статус пользователя
     */
    protected function EventUserStatus()
    {
        if (!$this->oUserCurrent) {
            Message::AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        if (!$this->User()->CanWriteProfile($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('profile_write_activation_required'), Lang::get('error'));
            return;
        }
        if (!$oUserStatus = $this->PluginUserstatus_User_GetStatusByUserId($this->oUserCurrent->getId())) {
            $oUserStatus = Engine::GetEntity('PluginUserstatus_User_Status');
            $oUserStatus->setUserId($this->oUserCurrent->getId());
        }
        $oUserStatus->setText(getRequest('user_status', null, 'post'));
        $oUserStatus->setDate(date('Y-m-d H:i:s'));
        /**
         * Сохраняем
         */
        if (!$this->PluginUserstatus_User_SaveStatus($oUserStatus)) {
            Message::AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
        /**
         * Показываем сообщение и передаем переменные в ajax ответ
         */
        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('oUserProfile', $this->oUserCurrent);
        $oViewer->Assign('oUserCurrent', $this->oUserCurrent);
        $oViewer->Assign('oUserStatus', $oUserStatus);
        $sText = $oViewer->Fetch(Plugin::GetTemplatePath(__CLASS__) . 'actions/ActionProfile/status_item.tpl');
        $this->Viewer()->AssignAjax('sText', $sText);
        Message::AddNoticeSingle(Lang::get('plugin.userstatus.user_status_change_ok'));
        return;
    }

}
