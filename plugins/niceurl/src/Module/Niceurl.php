<?php

namespace Imaginaria\Plugins\Niceurl\Module;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Plugins\Niceurl\Module\Niceurl\Entity\Topic as NiceurlTopic;
use Imaginaria\Plugins\Niceurl\Module\Niceurl\Mapper\Niceurl as NiceurlMapper;

class Niceurl extends Module
{
    protected NiceurlMapper $oMapper;
    protected $oUserCurrent = null;

    public function Init()
    {
        $this->oMapper = new NiceurlMapper($this->Database()->GetConnect());
        $this->oUserCurrent = $this->User()->GetUserCurrent();
    }

    /**
     * Получает топик по его латинсокму названию
     *
     * @param string $sTitle
     * @return \Imaginaria\Module\Topic\Entity\Topic
     */
    public function GetTopicByTitleLat($sTitle)
    {
        return $this->Topic()->GetTopicById($this->oMapper->GetTopicByTitleLat($sTitle));
    }

    /**
     * Обновление доп. информации о топике
     *
     * @param NiceurlTopic $oNiceurlTopic
     *
     * @return bool
     */
    public function UpdateTopic(NiceurlTopic $oNiceurlTopic)
    {
        //Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG,array('niceurl_topic_update'));
        return $this->oMapper->UpdateTopic($oNiceurlTopic);
    }

    /**
     * Удаляет доп. инфу о топике
     *
     * @param mixed $sId
     *
     * @return bool
     */
    public function DeleteTopicById($sId)
    {
        //Cache::Clean(\Imaginaria\Cache\CleanMode::MATCHING_TAG,array('niceurl_topic_update'));
        return $this->oMapper->DeleteTopicById($sId);
    }

    /**
     * Обновление URL топика
     *
     * @param mixed $oTopic
     */
    public function UpdateTopicUrl($oTopic)
    {
        $oNiceurlTopic = new NiceurlTopic();
        $oNiceurlTopic->setId($oTopic->getId());

        $i = 2;
        $sTitle = $sTitleSold = $this->translit($oTopic->getTitle());
        while (($oNiceurlTopicOld = $this->GetTopicByTitleLat($sTitle)) and $oNiceurlTopicOld->getId() != $oNiceurlTopic->getId()) {
            $sTitle = $sTitleSold . '_' . $i;
            $i++;
        }
        $oNiceurlTopic->setTitleLat($sTitle);
        $oTopic->setTitleLat($sTitle);

        $this->UpdateTopic($oNiceurlTopic);
    }

    /**
     * Транслитерация заголовка топика в URL.
     *
     * @param string $sText
     * @param bool $bLower
     * @return string
     */
    protected function translit($sText, $bLower = true)
    {
        $aConverter = array(
            'а' => 'a', 'б' => 'b', 'в' => 'v',
            'г' => 'g', 'д' => 'd', 'е' => 'e',
            'ё' => 'e', 'ж' => 'zh', 'з' => 'z',
            'и' => 'i', 'й' => 'y', 'к' => 'k',
            'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r',
            'с' => 's', 'т' => 't', 'у' => 'u',
            'ф' => 'f', 'х' => 'h', 'ц' => 'c',
            'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
            'ь' => "'", 'ы' => 'y', 'ъ' => "'",
            'э' => 'e', 'ю' => 'yu', 'я' => 'ya',

            'А' => 'A', 'Б' => 'B', 'В' => 'V',
            'Г' => 'G', 'Д' => 'D', 'Е' => 'E',
            'Ё' => 'E', 'Ж' => 'Zh', 'З' => 'Z',
            'И' => 'I', 'Й' => 'Y', 'К' => 'K',
            'Л' => 'L', 'М' => 'M', 'Н' => 'N',
            'О' => 'O', 'П' => 'P', 'Р' => 'R',
            'С' => 'S', 'Т' => 'T', 'У' => 'U',
            'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C',
            'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sch',
            'Ь' => "'", 'Ы' => 'Y', 'Ъ' => "'",
            'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya',

            ' ' => '-', '.' => '', '/' => '-'
        );
        $sRes = strtr($sText, $aConverter);
        if ($sResIconv = @iconv('UTF-8', 'ISO-8859-1//IGNORE//TRANSLIT', $sRes)) {
            $sRes = $sResIconv;
        }
        if (preg_match('/[^A-Za-z0-9_\-]/', $sRes)) {
            $sRes = preg_replace('/[^A-Za-z0-9_\-]/', '', $sRes);
            $sRes = preg_replace('/\-+/', '-', $sRes);
        }
        if ($bLower) {
            $sRes = strtolower($sRes);
        }
        return $sRes;
    }

    /**
     * Получает список доп. данных топика по массиву ID
     *
     * @param mixed $aTopicId
     *
     * @return array
     */
    public function GetTopicsByArrayId($aTopicId)
    {
        if (!is_array($aTopicId)) {
            $aTopicId = array($aTopicId);
        }
        $aTopicId = array_unique($aTopicId);

        return $this->oMapper->GetTopicsByArrayId($aTopicId);
    }

    public function GetTopicsHeadAll($iCurrPage, $iPerPage)
    {
        return $this->oMapper->GetTopicsHeadAll($iCurrPage, $iPerPage);
    }

    public function BuildUrlForTopic($oTopic)
    {
        $sUrlSource = Config::Get('plugin.niceurl.url') . Config::Get('plugin.niceurl.url_postfix');

        $ts = strtotime($oTopic->GetDateAdd());
        $aPreg = [
            '%year%' => date("Y", $ts),
            '%month%' => date("m", $ts),
            '%day%' => date("d", $ts),
            '%hour%' => date("H", $ts),
            '%minute%' => date("i", $ts),
            '%second%' => date("s", $ts),
            //'%login%' => $oTopic->GetUser()->getLogin(),
            //'%blog%' => $oTopic->GetBlog()->getUrl(),
            '%id%' => $oTopic->GetId(),
            '%title%' => $oTopic->GetTitleLat(),
        ];

        $sBlogUrl = $oTopic->GetBlog()->getUrl();

        if ($oTopic->GetBlog()->getType() == 'personal') {
            $sBlogUrl = Config::Get('plugin.niceurl.url_personal_blog');
            $sUrlSource = str_replace('%blog%', Config::Get('plugin.niceurl.url_personal_blog'), $sUrlSource);
        }

        $aPreg['%blog%'] = $sBlogUrl;

        if (str_contains($sUrlSource, '%login%')) {
            if (!($oUser = $oTopic->GetUser())) {
                $oUser = $this->User()->GetUserById($oTopic->getUserId());
            }
            $aPreg['%login%'] = $oUser->getLogin();
        }

        $sUrl = strtr($sUrlSource, $aPreg);

        return Config::Get('path.root.web') . $sUrl;
    }
}
