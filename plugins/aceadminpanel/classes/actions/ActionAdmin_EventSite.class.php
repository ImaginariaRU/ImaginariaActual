<?php

use Imaginaria\Lang;
use Imaginaria\Cache\Cache;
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

class PluginAceadminpanel_ActionAdmin_EventSite extends PluginAceadminpanel_Inherit_ActionAdmin_EventSite
{
    protected $sPlugin = 'aceadminpanel';

    public function Init()
    {
        return parent::Init();
    }

    public function EventSite()
    {
        if ($this->GetParam(0) == 'reset') {
            $this->SetTemplateAction('site_reset');
            return $this->EventSiteReset();
        }
        ACE::HeaderLocation(Router::GetPath('admin') . 'site/reset/');
    }

    public function EventSiteReset()
    {
        if (isPost('adm_reset_submit')) {
            $this->_EventSiteResetSubmit();
            $this->Viewer()->Assign('submit_cache_save', 1);
        }
    }

    protected function _EventSiteResetSubmit()
    {
        $this->Security()->ValidateSendForm();
        if (isPost('adm_cache_clear_data')) Cache::Clean();
        if (isPost('adm_cache_clear_headfiles')) ACE::ClearHeadfilesCache();
        if (isPost('adm_cache_clear_smarty')) ACE::ClearSmartyCache();
        $this->AdminMessage('notice', Lang::get('adm_action_ok'), null, true);
        ACE::HeaderLocation(Router::GetPath('admin') . 'site/reset/');
    }

    protected function RegisterEvent()
    {
        parent::RegisterEvent();
        $this->AddEvent('site', 'EventSite');
    }
}

// EOF
