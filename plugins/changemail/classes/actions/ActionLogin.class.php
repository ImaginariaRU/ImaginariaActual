<?php

use Imaginaria\Lang;
use Imaginaria\Message;
/*-------------------------------------------------------
*
*	Plugin "Changemail"
*	Author: Vladimir Yuriev (extravert)
*	Site: lsmods.ru
*	Contact e-mail: support@lsmods.ru
*
---------------------------------------------------------
*/

class PluginChangemail_ActionLogin extends PluginChangemail_Inherit_ActionLogin
{


    protected function RegisterEvent()
    {
        parent::RegisterEvent();
        $this->AddEvent('changemail', 'EventChangemail');
    }

    /**
     * Обработка напоминания пароля
     *
     */
    protected function EventChangemail()
    {
        $this->Viewer()->AddHtmlTitle(Lang::get('plugin.changemail.changemail'));

        /**
         * Проверка кода на восстановление пароля и генерация нового пароля
         */
        if (func_check($this->GetParam(0), 'md5')) {
            if ($oChangeMail = $this->User()->GetChangemailByCode($this->GetParam(0))) {
                if (!$oChangeMail->getIsUsed() and strtotime($oChangeMail->getDateExpire()) > time() and $oUser = $this->User()->GetUserById($oChangeMail->getUserId())) {
                    $oUser->setMail($oChangeMail->getChangeMailTo());
                    if ($this->User()->Update($oUser)) {
                        $oChangeMail->setDateUsed(date("Y-m-d H:i:s"));
                        $oChangeMail->setIsUsed(1);
                        $this->User()->UpdateChangemail($oChangeMail);
                        $this->Viewer()->Assign('bRefreshToHome', true);
                        Message::AddNotice(Lang::get('plugin.changemail.setting_email_change_succes'));

                        return;
                    }
                }
            }
            Message::AddErrorSingle(Lang::get('plugin.changemail.changemail_bad_code'), Lang::get('error'));
            return Router::Action('error');
        }

    }

}
