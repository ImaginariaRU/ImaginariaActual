<?php

namespace Imaginaria\Action;

use Imaginaria\Cache\CacheCleaner;
use Imaginaria\Config;
use Imaginaria\Core\Action;
use Imaginaria\Core\Router;
use Imaginaria\Message;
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
        $this->AddEvent('cache', 'EventCache');
    }

    protected function EventIndex()
    {
        $this->sAdminSection = 'dashboard';
        $this->sAdminTitle = 'Панель управления';
        $this->Viewer()->AddHtmlTitle('Админка');
        $aDashboard = $this->Admin()->GetDashboardData();
        $aDashboard['runtime']['memory_current_h'] = \Imaginaria\Module\Admin\Admin::FormatBytes($aDashboard['runtime']['memory_current']);
        $aDashboard['runtime']['memory_peak_h'] = \Imaginaria\Module\Admin\Admin::FormatBytes($aDashboard['runtime']['memory_peak']);
        $this->Viewer()->Assign('aDashboard', $aDashboard);
        $this->SetTemplate('admin/index.tpl');
    }

    protected function EventCache()
    {
        $this->sAdminSection = 'cache';
        $this->sAdminTitle = 'Сброс кэшей';

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            try {
                if ($sAction === 'redis') {
                    $aResult = CacheCleaner::ClearRedisCache();
                    if ($aResult['redis_enabled']) {
                        Message::AddNotice(sprintf(
                            'Кэш приложения и Redis DB #%d очищены (ключей удалено: %d).',
                            $aResult['database'],
                            $aResult['keys']
                        ));
                    } else {
                        Message::AddNotice('Кэш приложения очищен. Redis в конфиге отключён.');
                    }
                } elseif ($sAction === 'smarty') {
                    $iRemoved = CacheCleaner::ClearSmartyCompiled();
                    Message::AddNotice(sprintf('Smarty compiled очищен (удалено элементов: %d).', $iRemoved));
                } elseif ($sAction === 'assets') {
                    $iRemoved = CacheCleaner::ClearAssetsCache();
                    Message::AddNotice(sprintf('Кэш минификации CSS/JS очищен (удалено элементов: %d).', $iRemoved));
                } else {
                    Message::AddError('Неизвестное действие.');
                }
            } catch (\Throwable $e) {
                Message::AddError('Ошибка очистки: ' . $e->getMessage());
            }
            $this->Redirect('cache');
        }

        $this->Viewer()->AddHtmlTitle('Сброс кэшей');
        $this->Viewer()->Assign('aCachePaths', array(
            'redis_enabled' => (bool)Config::Get('redis.enabled'),
            'redis_database' => (int)Config::Get('redis.database'),
            'smarty_compiled' => (string)Config::Get('path.smarty.compiled'),
            'assets_cache' => (string)Config::Get('path.smarty.cache'),
            'cache_type' => \Imaginaria\Cache\Cache::GetBackendType(),
        ));
        $this->SetTemplate('admin/cache.tpl');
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
