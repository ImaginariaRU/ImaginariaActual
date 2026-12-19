<?php

namespace Imaginaria\Module\Page;

use Imaginaria\Cache\Cache;
use Imaginaria\Cache\CleanMode;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Module\Page\Entity\Page as PageEntity;

/**
 * Модуль статических страниц (бывший плагин page).
 */
class Page extends Module
{
    /**
     * @var Mapper\Page
     */
    protected $oMapper;
    protected array $aRebuildIds = array();

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    public function AddPage(PageEntity $oPage)
    {
        if ($sId = $this->oMapper->AddPage($oPage)) {
            $oPage->setId($sId);
            Cache::Clean(CleanMode::MATCHING_TAG, array('page_change', "page_change_{$oPage->getId()}", "page_change_urlfull_{$oPage->getUrlFull()}"));
            return true;
        }
        return false;
    }

    public function GetPageByUrlFull($sUrlFull, $iActive = 1)
    {
        if (false === ($data = Cache::Get("Page:urlfull_{$sUrlFull}_{$iActive}"))) {
            $data = $this->oMapper->GetPageByUrlFull($sUrlFull, $iActive);
            if ($data) {
                Cache::Set($data, "Page:urlfull_{$sUrlFull}_{$iActive}", array("page_change_{$data->getId()}"), 60 * 60 * 24 * 5);
            } else {
                Cache::Set($data, "Page:urlfull_{$sUrlFull}_{$iActive}", array("page_change_urlfull_{$sUrlFull}"), 60 * 60 * 24 * 5);
            }
        }
        return $data;
    }

    public function GetPageById($iId)
    {
        return $this->oMapper->GetPageById($iId);
    }

    public function GetPages($aFilter = array())
    {
        $aRows = $this->oMapper->GetPages($aFilter);
        if (!count($aRows)) {
            return array();
        }
        return $this->BuildPagesRecursive($aRows);
    }

    protected function BuildPagesRecursive($aPages, $bBegin = true): array
    {
        static $aResultPages = array();
        static $iLevel = 0;
        if ($bBegin) {
            $aResultPages = array();
            $iLevel = 0;
        }
        foreach ($aPages as $aPage) {
            $aTemp = $aPage;
            $aTemp['level'] = $iLevel;
            unset($aTemp['childNodes']);
            $aResultPages[] = Engine::GetEntity('Page', $aTemp);
            if (isset($aPage['childNodes']) && count($aPage['childNodes']) > 0) {
                $iLevel++;
                $this->BuildPagesRecursive($aPage['childNodes'], false);
                $iLevel--;
            }
        }
        return $bBegin ? $aResultPages : array();
    }

    public function RebuildUrlFull(PageEntity $oPageStart): void
    {
        $aPages = $this->GetPagesByPid($oPageStart->getId());
        foreach ($aPages as $oPage) {
            if ($oPage->getId() == $oPageStart->getId()) {
                continue;
            }
            if (in_array($oPage->getId(), $this->aRebuildIds)) {
                continue;
            }
            $this->aRebuildIds[] = $oPage->getId();
            $oPage->setUrlFull($oPageStart->getUrlFull() . '/' . $oPage->getUrl());
            $this->UpdatePage($oPage);
            $this->RebuildUrlFull($oPage);
        }
    }

    public function GetPagesByPid($iPid)
    {
        return $this->oMapper->GetPagesByPid($iPid);
    }

    public function UpdatePage(PageEntity $oPage)
    {
        if ($this->oMapper->UpdatePage($oPage)) {
            Cache::Clean(CleanMode::MATCHING_TAG, array('page_change', "page_change_{$oPage->getId()}", "page_change_urlfull_{$oPage->getUrlFull()}"));
            return true;
        }
        return false;
    }

    public function deletePageById($iId)
    {
        if ($this->oMapper->DeletePageById($iId)) {
            Cache::Clean(CleanMode::MATCHING_TAG, array('page_change', "page_change_{$iId}"));
            return true;
        }
        return false;
    }

    public function GetCountPage()
    {
        return $this->oMapper->GetCountPage();
    }

    public function SetPagesPidToNull()
    {
        return $this->oMapper->SetPagesPidToNull();
    }

    public function GetNextPageBySort($iSort, $sPid, $sWay = 'up')
    {
        return $this->oMapper->GetNextPageBySort($iSort, $sPid, $sWay);
    }

    public function GetMaxSortByPid($sPid)
    {
        return $this->oMapper->GetMaxSortByPid($sPid);
    }

    public function getCountOfActivePages()
    {
        return $this->oMapper->GetCountOfActivePages();
    }

    public function getListOfActivePages(&$iCount, $iCurrPage, $iPerPage)
    {
        return $this->oMapper->GetListOfActivePages($iCount, $iCurrPage, $iPerPage);
    }
}
