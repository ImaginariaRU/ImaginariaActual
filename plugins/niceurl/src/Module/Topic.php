<?php

namespace Imaginaria\Plugins\Niceurl\Module;

use Imaginaria\Core\Engine;
use Imaginaria\Module\Topic\Entity\Topic as ModuleTopic_EntityTopic;
use Imaginaria\Plugins\Niceurl\Module\Niceurl as NiceurlModule;

class Topic extends \PluginNiceurl_Inherit_ModuleTopic
{
    /**
     * Дополнительная обработка топиков
     *
     * @return unknown
     */
    public function GetTopicsAdditionalData($aTopicId, $aAllowData = array('user' => array(), 'blog' => array('owner' => array(), 'relation_user'), 'vote', 'favourite', 'comment_new'))
    {
        $aTopics = parent::GetTopicsAdditionalData($aTopicId, $aAllowData);

        $aNiceurlTopics = Engine::getInstance()->GetModuleObject(NiceurlModule::class)->GetTopicsByArrayId($aTopicId);
        foreach ($aTopics as $oTopic) {
            if (isset($aNiceurlTopics[$oTopic->getId()])) {
                $oTopic->setTitleLat($aNiceurlTopics[$oTopic->getId()]->getTitleLat());
            } else {
                $oTopic->setTitleLat(null);
            }
        }

        return $aTopics;
    }

    /**
     * Дополнительная обработка удаления топика
     *
     * @param mixed $oTopicId
     * @return mixed
     */
    public function DeleteTopic($oTopicId)
    {
        $bResult = parent::DeleteTopic($oTopicId);

        if ($oTopicId instanceof ModuleTopic_EntityTopic) {
            $sTopicId = $oTopicId->getId();
        } else {
            $sTopicId = $oTopicId;
        }

        if ($bResult) {
            Engine::getInstance()->GetModuleObject(NiceurlModule::class)->DeleteTopicById($sTopicId);
        }
        return $bResult;
    }
}
