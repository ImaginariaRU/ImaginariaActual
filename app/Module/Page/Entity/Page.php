<?php

namespace Imaginaria\Module\Page\Entity;

use Imaginaria\Core\Entity;

/**
 * Статическая страница.
 */
class Page extends Entity
{
    public function getId()
    {
        return $this->_getDataOne('page_id');
    }

    public function setId($data)
    {
        $this->_aData['page_id'] = $data;
    }

    public function getPid()
    {
        return $this->_getDataOne('page_pid');
    }

    public function setPid($data)
    {
        $this->_aData['page_pid'] = $data;
    }

    public function getUrl()
    {
        return $this->_getDataOne('page_url');
    }

    public function setUrl($data)
    {
        $this->_aData['page_url'] = $data;
    }

    public function getUrlFull()
    {
        return $this->_getDataOne('page_url_full');
    }

    public function setUrlFull($data)
    {
        $this->_aData['page_url_full'] = $data;
    }

    public function getUrlExternal()
    {
        return $this->_getDataOne('page_url_external');
    }

    public function setUrlExternal($data)
    {
        $this->_aData['page_url_external'] = $data;
    }

    public function getTitle()
    {
        return $this->_getDataOne('page_title');
    }

    public function setTitle($data)
    {
        $this->_aData['page_title'] = $data;
    }

    public function getText()
    {
        return $this->_getDataOne('page_text');
    }

    public function setText($data)
    {
        $this->_aData['page_text'] = $data;
    }

    public function getDateAdd()
    {
        return $this->_getDataOne('page_date_add');
    }

    public function setDateAdd($data)
    {
        $this->_aData['page_date_add'] = $data;
    }

    public function getDateEdit()
    {
        return $this->_getDataOne('page_date_edit');
    }

    public function setDateEdit($data)
    {
        $this->_aData['page_date_edit'] = $data;
    }

    public function getSeoKeywords()
    {
        return $this->_getDataOne('page_seo_keywords');
    }

    public function setSeoKeywords($data)
    {
        $this->_aData['page_seo_keywords'] = $data;
    }

    public function getSeoDescription()
    {
        return $this->_getDataOne('page_seo_description');
    }

    public function setSeoDescription($data)
    {
        $this->_aData['page_seo_description'] = $data;
    }

    public function getActive()
    {
        return $this->_getDataOne('page_active');
    }

    public function setActive($data)
    {
        $this->_aData['page_active'] = $data;
    }

    public function getMain()
    {
        return $this->_getDataOne('page_main');
    }

    public function setMain($data)
    {
        $this->_aData['page_main'] = $data;
    }

    public function getSort()
    {
        return $this->_getDataOne('page_sort');
    }

    public function setSort($data)
    {
        $this->_aData['page_sort'] = $data;
    }

    public function getAutoBr()
    {
        return $this->_getDataOne('page_auto_br');
    }

    public function setAutoBr($data)
    {
        $this->_aData['page_auto_br'] = $data;
    }

    public function getLevel()
    {
        return $this->_getDataOne('level');
    }

    public function setLevel($data)
    {
        $this->_aData['level'] = $data;
    }
}
