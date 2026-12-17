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

class PluginAceadminpanel_ActionAdmin_EventBlogs extends PluginAceadminpanel_Inherit_ActionAdmin_EventBlogs
{
    public function EventBlogs()
    {
        $this->sMenuSubItemSelect = 'list';
        $sMode = 'all';

        $sCmd = $this->GetParam(0);
        if ($sCmd == 'delete') {
            $this->_blogDelete();
        } else {
            // * Передан ли номер страницы
            if (preg_match("/^page(\d+)$/i", (string)$this->_getLastParam(), $aMatch)) {
                $iPage = $aMatch[1];
            } else {
                $iPage = 1;
            }
        }

        if ($this->GetParam(1) AND !strstr($this->GetParam(1), 'page')) $sMode = $this->GetParam(1);

        $aParams = array();
        if ($sMode AND $sMode != 'all') $aParams['type'] = $sMode;

        $iCount = 0;
        $aResult = $this->PluginAceadminpanel_Admin_GetBlogList($iCount, $iPage, $this->aConfig['items_per_page'], $aParams);
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, $this->aConfig['items_per_page'], 4,
            Config::Get('path.root.web') . '/admin/blogs/list' . ($sMode ? '/' . $sMode
                : ''));

        $aBlogTypes = $this->PluginAceadminpanel_Admin_GetBlogTypes();
        foreach ($aBlogTypes as $aRow) {
            $iCount += $aRow['blog_cnt'];
        }

        $this->Viewer()->Assign('iBlogsTotal', $iCount);
        $this->Viewer()->Assign('aBlogTypes', $aBlogTypes);
        $this->Viewer()->Assign('aBlogs', $aResult['collection']);
        $this->Viewer()->Assign('sMenuSubItemSelect', $this->sMenuSubItemSelect);
        $this->Viewer()->Assign('sMode', $sMode);
        $this->Viewer()->Assign('aPaging', $aPaging);

    }

    protected function _blogDelete()
    {
        $bOk = false;
        $nBlogId = $this->_GetRequestCheck('blog_id');
        if ($nBlogId AND ($oBlog = $this->Blog()->GetBlogById($nBlogId))) {
            $bOk = $this->PluginAceadminpanel_Admin_DelBlog($nBlogId);
        }
        if ($bOk) {
            $this->_messageNotice(Lang::get('adm_action_ok'), 'blog_del');
        } else {
            $this->_messageError(Lang::get('adm_action_err'), 'blog_del');
        }
        $this->_gotoBackPage();
    }

    protected function RegisterEvent()
    {
        parent::RegisterEvent();
        $this->AddEvent('blogs', 'EventBlogs');
    }


}

// EOF