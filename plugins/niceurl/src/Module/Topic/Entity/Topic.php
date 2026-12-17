<?php

namespace Imaginaria\Plugins\Niceurl\Module\Topic\Entity;

use Imaginaria\Core\Engine;
use Imaginaria\Plugins\Niceurl\Module\Niceurl as NiceurlModule;

class Topic extends \PluginNiceurl_Inherit_ModuleTopic_EntityTopic
{
    public function getUrl()
    {
        return Engine::getInstance()->GetModuleObject(NiceurlModule::class)->BuildUrlForTopic($this);
    }
}
