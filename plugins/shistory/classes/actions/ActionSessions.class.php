<?php

use Imaginaria\Lang;
use Imaginaria\Message;

class PluginSHistory_ActionSessions extends ActionSettings
{

    protected $sMenuSubItemSelect = 'sessions';

    public function Init()
    {
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        $this->Viewer()->Assign('sTemplateWebPathPlugin', Plugin::GetTemplateWebPath(__CLASS__));
        $this->SetDefaultEvent('index');
    }

    function EventIndex()
    {
        $this->Viewer()->AddHtmlTitle('История сессий');

        $userBrowser = $this->PluginSHistory_Sessions_getUserBrowser();
        $userOs = $this->PluginSHistory_Sessions_getUserOs();

        $gTest = '';
        $this->Viewer()->Assign('gTest', $gTest);

        $this->Viewer()->Assign('aHistoryRows', $this->PluginSHistory_Sessions_getSessionsRows($this->oUserCurrent->getId()));
    }

    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
    }

}
