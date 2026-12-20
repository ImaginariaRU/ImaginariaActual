<?php

namespace Imaginaria\Hook;

use Imaginaria\Config;
use Imaginaria\Core\Hook;

/**
 * Статистика активности пользователя в коллективных блогах
 * в блоке «Активность» на странице профиля (бывший плагин skubs).
 */
class ProfileActivityBlogs extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_profile_whois_activity_item', 'Render', __CLASS__, 10);
    }

    public function Render($aParam)
    {
        if (!(bool)Config::Get('module.profile.activity_blogs.enabled')) {
            return '';
        }
        $oUser = $aParam['oUserProfile'] ?? null;
        if (!$oUser) {
            return '';
        }
        $iLimit = (int)Config::Get('module.profile.activity_blogs.limit');
        if ($iLimit < 1) {
            return '';
        }

        $aActivityBlogs = $this->Blog()->GetUserActivityBlogs($oUser->getId(), $iLimit);
        if (!$aActivityBlogs) {
            return '';
        }

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aActivityBlogs', $aActivityBlogs);
        $oViewer->Assign('bTableLayout', in_array((string)Config::Get('view.skin'), array('onetouch', 'developer'), true));
        return $oViewer->Fetch('core/profile_activity_blogs.tpl');
    }
}
