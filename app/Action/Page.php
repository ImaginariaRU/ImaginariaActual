<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Core\Router;

/**
 * Публичные статические страницы /page/... (бывший плагин page).
 */
class Page extends Action
{
    public function Init()
    {
    }

    protected function RegisterEvent()
    {
        $this->AddEvent('admin', 'EventAdminRedirect');
        $this->AddEventPreg('/^[\w\-\_]*$/i', 'EventShowPage');
    }

    protected function EventShowPage()
    {
        $aParams = $this->GetParams();
        $sUrlFull = (string)$this->sCurrentEvent;
        if ($sUrlFull === '') {
            $sUrlFull = (string)Router::GetActionEvent();
        }
        if ($aParams) {
            $sUrlFull .= '/' . implode('/', $aParams);
        }
        $sUrlFull = trim($sUrlFull, '/');

        if ($sUrlFull === '' || !($oPage = $this->Page()->GetPageByUrlFull($sUrlFull, 1))) {
            return $this->EventNotFound();
        }

        if ($oPage->getUrlExternal()) {
            Router::Location($oPage->getUrlExternal());
            return;
        }

        $this->Viewer()->AddHtmlTitle($oPage->getTitle());
        if ($oPage->getSeoKeywords()) {
            $this->Viewer()->SetHtmlKeywords($oPage->getSeoKeywords());
        }
        if ($oPage->getSeoDescription()) {
            $this->Viewer()->SetHtmlDescription($oPage->getSeoDescription());
        }
        $this->Viewer()->Assign('oPage', $oPage);
        $this->SetTemplateAction('page');
    }

    protected function EventAdminRedirect()
    {
        $oUser = $this->User()->GetUserCurrent();
        if (!$oUser || !$oUser->isAdministrator()) {
            return $this->EventNotFound();
        }
        Router::Location(Router::GetPath('admin') . 'pages/');
    }
}
