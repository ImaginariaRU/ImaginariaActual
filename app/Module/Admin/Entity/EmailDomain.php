<?php

namespace Imaginaria\Module\Admin\Entity;

use Imaginaria\Core\Entity;

/**
 * Правило домена email для регистрации.
 */
class EmailDomain extends Entity
{
    public function getDomain()
    {
        return (string)$this->_getDataOne('domain');
    }

    public function setDomain($sDomain)
    {
        $this->_aData['domain'] = (string)$sDomain;
    }

    public function getIsAllowed()
    {
        return (int)$this->_getDataOne('is_allowed');
    }

    public function setAllowed($bAllowed)
    {
        $this->_aData['is_allowed'] = $bAllowed ? 1 : 0;
    }

    public function isAllowed(): bool
    {
        return $this->getIsAllowed() === 1;
    }

    public function getComment()
    {
        return (string)$this->_getDataOne('comment');
    }

    public function setComment($sComment)
    {
        $this->_aData['comment'] = (string)$sComment;
    }

    public function getDateAdd()
    {
        return $this->_aData['date_add'] ?? null;
    }

    public function setDateAdd($sDate)
    {
        $this->_aData['date_add'] = $sDate;
    }
}
