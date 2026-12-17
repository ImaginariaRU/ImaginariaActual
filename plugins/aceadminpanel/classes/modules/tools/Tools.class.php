<?php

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

class PluginAceadminpanel_ModuleTools extends Module
{

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    public function ClearComments()
    {
        if ($this->oMapper->ClearComments()) {
            Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array("comment_update"));
            return true;
        }
        return false;
    }
}

// EOF