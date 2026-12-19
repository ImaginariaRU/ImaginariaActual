<?php

namespace Imaginaria\Hook;

use Imaginaria\Core\Hook;
use Imaginaria\Core\Router;
use Imaginaria\Lang;
use Imaginaria\Message;

/**
 * Проверка активного бана пользователя.
 */
class Ban extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('init_action', 'InitAction', __CLASS__, 500);
    }

    public function InitAction()
    {
        if (!$this->User()->IsAuthorization()) {
            return;
        }
        $oUser = $this->User()->GetUserCurrent();
        if (!$oUser || $oUser->isAdministrator()) {
            return;
        }

        $aBan = $this->Admin()->GetUserBan($oUser->getId());
        if (!$aBan) {
            return;
        }

        $sText = !empty($aBan['banunlim'])
            ? Lang::get('admin_ban_denied_unlim')
            : Lang::get('admin_ban_denied_until', array('date' => $aBan['banline']));
        Message::AddErrorSingle($sText, Lang::get('admin_ban_denied_title'));

        $this->User()->Logout();
        Router::Action('error');
    }
}
