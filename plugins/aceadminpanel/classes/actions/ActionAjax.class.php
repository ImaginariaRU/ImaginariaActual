<?php

use Imaginaria\Lang;
/*---------------------------------------------------------------------------
 * @Plugin Name: aceAdminPanel
 * @Plugin Id: aceadminpanel
 * @Plugin URI: 
 * @Description: Advanced Administrator's Panel for LiveStreet/ACE
 * @Version: 2.0.382
 * @Author: Vadim Shemarov (aka aVadim)
 * @Author URI: 
 * @LiveStreet Version: 1.0.1
 * @File Name: %%filename%%
 * @License: GNU GPL v2, http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
 *----------------------------------------------------------------------------
 */

/**
 * Обработка УРЛа вида /topic/ - управление своими топиками
 *
 */
class PluginAceadminpanel_ActionAjax extends PluginAceadminpanel_Inherit_ActionAjax
{
    private $sPlugin = 'aceadminpanel';

    public function EventAdminUserFields()
    {
        switch (getRequest('action')) {
            // * Создание нового поля
            case 'add':
                if (!$this->_checkUserField()) {
                    return;
                }
                $oField = Engine::GetEntity('User_Field');
                $oField->setName(getRequest('name'));
                $oField->setTitle(getRequest('title'));
                $oField->setPattern(getRequest('pattern'));

                $iId = $this->User_addUserField($oField);
                if (!$iId) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                // * Прогружаем переменные в ajax ответ
                $this->Viewer()->AssignAjax('id', $iId);
                $this->Viewer()->AssignAjax('lang_delete', Lang::get('user_field_delete'));
                $this->Viewer()->AssignAjax('lang_edit', Lang::get('user_field_update'));
                $this->Message()->AddNotice(Lang::get('user_field_added'), Lang::get('attention'));
                break;
            // * Удаление поля
            case 'delete':
                if (!getRequest('id')) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                $this->User_deleteUserField(getRequest('id'));
                $this->Message()->AddNotice(Lang::get('user_field_deleted'), Lang::get('attention'));
                break;
            // * Изменение поля
            case 'update':
                if (!getRequest('id')) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                if (!$this->User_userFieldExistsById(getRequest('id'))) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return false;
                }
                if (!$this->_checkUserField()) {
                    return;
                }
                $oField = Engine::GetEntity('User_Field');
                $oField->setId(getRequest('id'));
                $oField->setName(getRequest('name'));
                $oField->setTitle(getRequest('title'));
                $oField->setPattern(getRequest('pattern'));

                if ($this->User_updateUserField($oField)) {
                    $this->Message()->AddError(Lang::get('system_error'), Lang::get('error'));
                    return;
                }
                $this->Message()->AddNotice(Lang::get('user_field_updated'), Lang::get('attention'));
                break;
        }
    }

    /**
     * Проверка поля на корректность
     *
     * @return unknown
     */
    protected function _checkUserField()
    {
        if (!getRequest('title')) {
            $this->Message()->AddError(Lang::get('user_field_error_add_no_title'), Lang::get('error'));
            return false;
        }
        if (!getRequest('name')) {
            $this->Message()->AddError(Lang::get('user_field_error_add_no_name'), Lang::get('error'));
            return false;
        }
        // * Не допускаем дубликатов по имени
        if ($this->User_userFieldExistsByName(getRequest('name'), getRequest('id'))) {
            $this->Message()->AddError(Lang::get('user_field_error_name_exists'), Lang::get('error'));
            return false;
        }
        return true;
    }

    protected function RegisterEvent()
    {
        parent::RegisterEvent();
        $this->AddEventPreg('/^admin$/i', '/^vote$/i', '/^user$/i', 'EventAdminVoteUser');
        $this->AddEventPreg('/^admin$/i', '/^userfields$/i', 'EventAdminUserFields');
        $this->AddEventPreg('/^admin$/i', '/^setprofile$/i', 'EventAdminSetprofile');
        $this->AddEventPreg('/^admin$/i', '/^gettalk$/i', 'EventAdminGettalk');
    }

    protected function EventAdminVoteUser()
    {
        if (!$this->oUserCurrent OR !$this->oUserCurrent->isAdministrator()) {
            return parent::EventVoteUser();
        }

        if (!($oUser = $this->User_GetUserById(getRequest('idUser', null, 'post')))) {
            $this->Message()->AddErrorSingle(Lang::get('user_not_found'), Lang::get('error'));
            return;
        }

        $iValue = getRequest('value', null, 'post');

        if ($this->oUserCurrent AND $this->oUserCurrent->isAdministrator()) {
            // первичное голосование
            if (!($oUserVote = $this->Vote_GetVote($oUser->getId(), 'user', $this->oUserCurrent->getId()))) {
                $oUserVote = Engine::GetEntity('Vote');
                $oUserVote->setTargetId($oUser->getId());
                $oUserVote->setTargetType('user');
                $oUserVote->setVoterId($this->oUserCurrent->getId());
                $oUserVote->setDirection($iValue);
                $oUserVote->setDate(date('Y-m-d H:i:s'));
                $iVal = (float)$this->Rating_VoteUser($this->oUserCurrent, $oUser, $iValue);
                $oUserVote->setValue($iVal);
                $oUser->setCountVote($oUser->getCountVote() + 1);
                if ($this->Vote_AddVote($oUserVote) AND $this->User_Update($oUser)) {
                    $this->Message()->AddNoticeSingle(Lang::get('user_vote_ok'), Lang::get('attention'));
                    $this->Viewer()->AssignAjax('iRating', $oUser->getRating());
                    $this->Viewer()->AssignAjax('iSkill', $oUser->getSkill());
                    $this->Viewer()->AssignAjax('iCountVote', $oUser->getCountVote());
                    // * Добавляем событие в ленту
                    $this->Stream_write($oUserVote->getVoterId(), 'vote_user', $oUser->getId());
                } else {
                    $this->Message()->AddErrorSingle(Lang::get('adm_vote_error'), Lang::get('error'));
                }
            } // повторное голосование
            else {
                if (Config::Get('plugin.aceadminpanel.admin_many_votes')) {
                    // * Повторное голосование админа
                    $iNewValue = $oUserVote->getValue() + $iValue;
                    $oUserVote->setDirection($iNewValue);
                    $oUserVote->setDate(date('Y-m-d H:i:s'));
                    $iVal = (float)$this->Rating_VoteUser($this->oUserCurrent, $oUser, $iValue);
                    $oUserVote->setValue($oUserVote->getValue() + $iVal);
                    $oUser->setCountVote($oUser->getCountVote() + 1);
                    if ($this->Vote_UpdateVote($oUserVote) AND $this->User_Update($oUser)) {
                        $this->Message()->AddNoticeSingle(Lang::get('user_vote_ok'), Lang::get('attention'));
                        $this->Viewer()->AssignAjax('iRating', $oUser->getRating());
                        $this->Viewer()->AssignAjax('iSkill', $oUser->getSkill());
                        $this->Viewer()->AssignAjax('iCountVote', $oUser->getCountVote());
                    } else {
                        $this->Message()->AddErrorSingle(Lang::get('adm_repeat_vote_error'), Lang::get('error'));
                    }
                } else {
                    $this->Message()->AddErrorSingle(Lang::get('user_vote_error_already'), Lang::get('attention'));
                }
            }
        } else {
            $this->Message()->AddErrorSingle(Lang::get('adm_action_for_admin_only'), Lang::get('attention'));
        }

    }

    protected function EventAdminSetprofile()
    {
        $nUserId = intval(getRequest('user_id'));
        if (($oUser = $this->User_GetUserById($nUserId))) {
            if (isset($_REQUEST['profile_about'])) $oUser->setProfileAbout(getRequest('profile_about'));
            if (isset($_REQUEST['profile_site'])) $oUser->setUserProfileSite(trim(getRequest('profile_site')));
            //if (isset($_REQUEST['profile_site_name'])) $oUser->setUserProfileSiteName(trim(getRequest('profile_site_name')));
            if (isset($_REQUEST['profile_email'])) $oUser->setMail(trim(getRequest('profile_email')));
            /* контроль не работает!!!
            if ($this->User_Update($oUser) !== false) {
                $this->Message()->AddNoticeSingle(Lang::get('adm_saved_ok'), 'aceAdminPanel');
            } else {
                $this->Message()->AddErrorSingle(Lang::get('adm_saved_err'), 'aceAdminPanel');
            }
            */
            $this->User_Update($oUser); // контроль не работает, поэтому пока так
            $this->Message()->AddNoticeSingle(Lang::get('adm_saved_ok'), 'aceAdminPanel');
        } else {
            $this->Message()->AddErrorSingle(Lang::get('user_not_found'), Lang::get('error'));
        }
    }

    protected function EventAdminGettalk()
    {
        $sTalkId = getRequest('talk_id');
        if ($oTalk = $this->Talk_GetTalkById($sTalkId)) {
            $bStateError = false;
            $sTitle = $oTalk->GetTitle();
            $sText = $oTalk->GetText();
            if ((substr($sText, 0, 4) == 'To: ') && $n = strpos($sText, 'Msg: ')) {
                $sText = trim(substr($sText, $n + 5));
            }
            $this->Viewer()->AssignAjax('sTitle', $sTitle);
            $this->Viewer()->AssignAjax('sText', $sText);
        } else {
            $this->Viewer()->AssignAjax('sTitle', Lang::get('error'));
            $this->Viewer()->AssignAjax('sText', 'Message not found');
        }
        $this->Viewer()->AssignAjax('bStateError', $bStateError);
    }

}

// EOF