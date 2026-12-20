<?php

use Imaginaria\Cache\Cache;

class PluginMobiletpl_ModuleMain extends Module
{

    protected $oMapper;

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    /**
     * Проверяет является ли текущий шаблон мобильным
     *
     * @return bool
     */
    public function IsMobileTemplate()
    {
        return MobileDetect::IsMobileTemplate(false);
    }

    public function GetTopicLastbyUserId($iUserId)
    {
        $aTopicTypes = $this->Topic()->GetTopicTypes();
        $aFilter = array(
            'blog_type' => array(
                'personal',
                'open'
            ),
            'topic_publish' => 1,
            'user_id' => $iUserId
        );
        if ($aTopicTypes) {
            $aFilter['topic_type'] = $aTopicTypes;
        }
        $aResult = $this->Topic()->GetTopicsByFilter($aFilter, 1, 1);
        if ($aResult['collection']) {
            return array_shift($aResult['collection']);
        }
        return null;
    }

    public function IncTopicCountRead($oTopic)
    {
        $this->oMapper->IncTopicCountRead($oTopic->getId());
        //чистим зависимые кеши
        Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG, array('topic_update', "topic_update_user_{$oTopic->getUserId()}"));
        Cache::Delete("Topic:{$oTopic->getId()}");
    }

}
