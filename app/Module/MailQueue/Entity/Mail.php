<?php

namespace Imaginaria\Module\MailQueue\Entity;

use Imaginaria\Core\Entity;

/**
 * Письмо в очереди отправки.
 */
class Mail extends Entity
{
    public function getMailId()
    {
        return $this->_getDataOne('mail_id');
    }

    public function getMailTo()
    {
        return $this->_getDataOne('mail_to');
    }

    public function getMailToName()
    {
        return $this->_getDataOne('mail_to_name');
    }

    public function getMailSubject()
    {
        return $this->_getDataOne('mail_subject');
    }

    public function getMailBody()
    {
        return $this->_getDataOne('mail_body');
    }

    public function getMailIsHtml()
    {
        return $this->_getDataOne('mail_is_html');
    }

    public function getMailKind()
    {
        return $this->_getDataOne('mail_kind');
    }

    public function getRunAt()
    {
        return $this->_getDataOne('run_at');
    }

    public function getStatus()
    {
        return $this->_getDataOne('status');
    }

    public function getAttempts()
    {
        return $this->_getDataOne('attempts');
    }

    public function getLockedAt()
    {
        return $this->_getDataOne('locked_at');
    }

    public function getLastError()
    {
        return $this->_getDataOne('last_error');
    }

    public function getDateCreated()
    {
        return $this->_getDataOne('date_created');
    }

    public function getDateUpdated()
    {
        return $this->_getDataOne('date_updated');
    }

    public function getDateSent()
    {
        return $this->_getDataOne('date_sent');
    }

    public function setMailId($iMailId)
    {
        $this->_aData['mail_id'] = $iMailId;
    }

    public function setMailTo($sMailTo)
    {
        $this->_aData['mail_to'] = $sMailTo;
    }

    public function setMailToName($sMailToName)
    {
        $this->_aData['mail_to_name'] = $sMailToName;
    }

    public function setMailSubject($sMailSubject)
    {
        $this->_aData['mail_subject'] = $sMailSubject;
    }

    public function setMailBody($sMailBody)
    {
        $this->_aData['mail_body'] = $sMailBody;
    }

    public function setMailIsHtml($iMailIsHtml)
    {
        $this->_aData['mail_is_html'] = $iMailIsHtml;
    }

    public function setMailKind($sMailKind)
    {
        $this->_aData['mail_kind'] = $sMailKind;
    }

    public function setRunAt($sRunAt)
    {
        $this->_aData['run_at'] = $sRunAt;
    }

    public function setStatus($sStatus)
    {
        $this->_aData['status'] = $sStatus;
    }

    public function setAttempts($iAttempts)
    {
        $this->_aData['attempts'] = $iAttempts;
    }

    public function setLockedAt($sLockedAt)
    {
        $this->_aData['locked_at'] = $sLockedAt;
    }

    public function setLastError($sLastError)
    {
        $this->_aData['last_error'] = $sLastError;
    }

    public function setDateCreated($sDateCreated)
    {
        $this->_aData['date_created'] = $sDateCreated;
    }

    public function setDateUpdated($sDateUpdated)
    {
        $this->_aData['date_updated'] = $sDateUpdated;
    }

    public function setDateSent($sDateSent)
    {
        $this->_aData['date_sent'] = $sDateSent;
    }
}
