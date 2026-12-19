<?php

namespace Imaginaria\Action;

use Imaginaria\Config;
use Imaginaria\Core\Action;
use Imaginaria\Core\Router;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

/**
 * Новая административная панель (/admin/).
 */
class Admin extends Action
{
    /**
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;

    protected string $sAdminSection = 'dashboard';
    protected string $sAdminTitle = '';

    public function Init()
    {
        if (!$this->User()->IsAuthorization()) {
            return parent::EventNotFound();
        }
        $oUser = $this->User()->GetUserCurrent();
        if (!$oUser || !$oUser->isAdministrator()) {
            return parent::EventNotFound();
        }
        $this->oUserCurrent = $oUser;
        $this->SetDefaultEvent('index');

        // Админские шаблоны лежат в templates/admin и не зависят от выбранного скина.
        $this->Viewer()->GetSmartyObject()->addTemplateDir(Config::Get('path.root.server') . '/templates');
    }

    public function EventShutdown()
    {
        $this->Viewer()->Assign('sMenuHeadItemSelect', 'admin');
        $this->Viewer()->Assign('sAdminSection', $this->sAdminSection);
        $this->Viewer()->Assign('sAdminTitle', $this->sAdminTitle);
        $this->Viewer()->Assign('oUserCurrent', $this->oUserCurrent);
    }

    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
    }

    protected function EventIndex()
    {
        $this->sAdminSection = 'dashboard';
        $this->sAdminTitle = 'Панель управления';
        $this->Viewer()->AddHtmlTitle('Админка');
        $this->SetTemplate('admin/index.tpl');
    }

    protected function Redirect($sSection = '', $sSuffix = ''): void
    {
        $sUrl = Router::GetPath('admin');
        if ($sSection !== '') {
            $sUrl .= $sSection . '/';
        }
        if ($sSuffix !== '') {
            $sUrl .= ltrim($sSuffix, '/');
        }
        Router::Location($sUrl);
    }

    protected function GetPage(): int
    {
        $iPage = (int)getRequest('page', 1, 'get');
        return max(1, $iPage);
    }
}
