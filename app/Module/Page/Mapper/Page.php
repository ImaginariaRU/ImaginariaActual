<?php

namespace Imaginaria\Module\Page\Mapper;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Mapper;

/**
 * Маппер статических страниц.
 */
class Page extends Mapper
{
    public function AddPage(\Imaginaria\Module\Page\Entity\Page $oPage)
    {
        $table = Config::Get('db.table.page');
        $sql = "INSERT INTO {$table}
            (page_pid, page_url, page_url_full, page_url_external, page_title, page_text, page_date_add,
             page_seo_keywords, page_seo_description, page_active, page_main, page_sort, page_auto_br)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?d, ?d, ?d, ?d)";
        return $this->oDb->query(
            $sql,
            $oPage->getPid(),
            $oPage->getUrl(),
            $oPage->getUrlFull(),
            $oPage->getUrlExternal(),
            $oPage->getTitle(),
            $oPage->getText(),
            $oPage->getDateAdd(),
            $oPage->getSeoKeywords(),
            $oPage->getSeoDescription(),
            $oPage->getActive(),
            $oPage->getMain(),
            $oPage->getSort(),
            $oPage->getAutoBr()
        );
    }

    public function UpdatePage(\Imaginaria\Module\Page\Entity\Page $oPage)
    {
        $table = Config::Get('db.table.page');
        $sql = "UPDATE {$table}
                SET page_pid = ?, page_url = ?, page_url_full = ?, page_url_external = ?, page_title = ?, page_text = ?,
                    page_date_edit = ?, page_seo_keywords = ?, page_seo_description = ?,
                    page_active = ?d, page_main = ?d, page_sort = ?d, page_auto_br = ?d
                WHERE page_id = ?d";
        return $this->oDb->query(
            $sql,
            $oPage->getPid(),
            $oPage->getUrl(),
            $oPage->getUrlFull(),
            $oPage->getUrlExternal(),
            $oPage->getTitle(),
            $oPage->getText(),
            $oPage->getDateEdit(),
            $oPage->getSeoKeywords(),
            $oPage->getSeoDescription(),
            $oPage->getActive(),
            $oPage->getMain(),
            $oPage->getSort(),
            $oPage->getAutoBr(),
            $oPage->getId()
        );
    }

    public function SetPagesPidToNull()
    {
        $table = Config::Get('db.table.page');
        return $this->oDb->query("UPDATE {$table} SET page_pid = NULL, page_url_full = page_url");
    }

    public function GetPageByUrlFull($sUrlFull, $iActive)
    {
        $table = Config::Get('db.table.page');
        $aRow = $this->oDb->selectRow("SELECT * FROM {$table} WHERE page_url_full = ? AND page_active = ?d", $sUrlFull, $iActive);
        return $aRow ? Engine::GetEntity('Page', $aRow) : null;
    }

    public function GetPageById($iId)
    {
        $table = Config::Get('db.table.page');
        $aRow = $this->oDb->selectRow("SELECT * FROM {$table} WHERE page_id = ?d", $iId);
        return $aRow ? Engine::GetEntity('Page', $aRow) : null;
    }

    public function DeletePageById($iId)
    {
        $table = Config::Get('db.table.page');
        return (bool)$this->oDb->query("DELETE FROM {$table} WHERE page_id = ?d", $iId);
    }

    public function GetPages($aFilter = array())
    {
        $table = Config::Get('db.table.page');
        $sPidNull = '';
        if (array_key_exists('pid', $aFilter) && is_null($aFilter['pid'])) {
            $sPidNull = 'AND page_pid IS NULL';
        }
        $sql = "SELECT *, page_id AS ARRAY_KEY, page_pid AS PARENT_KEY
                FROM {$table}
                WHERE 1=1
                    { AND page_active = ?d }
                    { AND page_main = ?d }
                    { AND page_pid = ?d } {$sPidNull}
                ORDER BY page_sort DESC";
        $aRows = $this->oDb->select(
            $sql,
            isset($aFilter['active']) ? $aFilter['active'] : DBSIMPLE_SKIP,
            isset($aFilter['main']) ? $aFilter['main'] : DBSIMPLE_SKIP,
            (array_key_exists('pid', $aFilter) && !is_null($aFilter['pid'])) ? $aFilter['pid'] : DBSIMPLE_SKIP
        );
        return is_array($aRows) ? $aRows : array();
    }

    public function GetCountPage()
    {
        $table = Config::Get('db.table.page');
        return (int)$this->oDb->selectCell("SELECT COUNT(*) FROM {$table}");
    }

    public function GetPagesByPid($iPid)
    {
        $table = Config::Get('db.table.page');
        $aRows = $this->oDb->select("SELECT * FROM {$table} WHERE page_pid = ?d", $iPid);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[] = Engine::GetEntity('Page', $aRow);
            }
        }
        return $aResult;
    }

    public function GetNextPageBySort($iSort, $iPid, $sWay)
    {
        $table = Config::Get('db.table.page');
        if ($sWay === 'up') {
            $sWay = '>';
            $sOrder = 'asc';
        } else {
            $sWay = '<';
            $sOrder = 'desc';
        }
        $sPidNull = '';
        if (is_null($iPid)) {
            $sPidNull = 'page_pid IS NULL AND';
        }
        $sql = "SELECT * FROM {$table}
                WHERE { page_pid = ?d AND } {$sPidNull} page_sort {$sWay} ?d
                ORDER BY page_sort {$sOrder} LIMIT 1";
        $aRow = $this->oDb->selectRow($sql, is_null($iPid) ? DBSIMPLE_SKIP : $iPid, $iSort);
        return $aRow ? Engine::GetEntity('Page', $aRow) : null;
    }

    public function GetMaxSortByPid($iPid)
    {
        $table = Config::Get('db.table.page');
        $sPidNull = '';
        if (is_null($iPid)) {
            $sPidNull = 'AND page_pid IS NULL';
        }
        $iMax = $this->oDb->selectCell(
            "SELECT MAX(page_sort) FROM {$table} WHERE 1=1 { AND page_pid = ?d } {$sPidNull}",
            is_null($iPid) ? DBSIMPLE_SKIP : $iPid
        );
        return (int)$iMax;
    }

    public function GetListOfActivePages(&$iCount, $iCurrPage, $iPerPage)
    {
        $table = Config::Get('db.table.page');
        $sql = "SELECT * FROM {$table}
                WHERE page_active = 1
                ORDER BY page_id ASC
                LIMIT ?d, ?d";
        $aRows = $this->oDb->selectPage($iCount, $sql, ($iCurrPage - 1) * $iPerPage, $iPerPage);
        $aPages = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aPages[] = Engine::GetEntity('Page', $aRow);
            }
        }
        return $aPages;
    }

    public function GetCountOfActivePages()
    {
        $table = Config::Get('db.table.page');
        return (int)$this->oDb->selectCell("SELECT COUNT(page_id) FROM {$table} WHERE page_active = 1");
    }
}
