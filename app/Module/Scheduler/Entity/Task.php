<?php

namespace Imaginaria\Module\Scheduler\Entity;

use Imaginaria\Core\Entity;

/**
 * Задача планировщика (очередь отложенных действий).
 */
class Task extends Entity
{
    public function getTaskId()
    {
        return $this->_getDataOne('task_id');
    }

    public function getTaskAction()
    {
        return $this->_getDataOne('task_action');
    }

    public function getEntityType()
    {
        return $this->_getDataOne('entity_type');
    }

    public function getEntityId()
    {
        return $this->_getDataOne('entity_id');
    }

    public function getUserId()
    {
        return $this->_getDataOne('user_id');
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

    public function getPayload()
    {
        return $this->_getDataOne('payload');
    }

    public function getDateCreated()
    {
        return $this->_getDataOne('date_created');
    }

    public function getDateUpdated()
    {
        return $this->_getDataOne('date_updated');
    }

    public function setTaskId($iTaskId)
    {
        $this->_aData['task_id'] = $iTaskId;
    }

    public function setTaskAction($sTaskAction)
    {
        $this->_aData['task_action'] = $sTaskAction;
    }

    public function setEntityType($sEntityType)
    {
        $this->_aData['entity_type'] = $sEntityType;
    }

    public function setEntityId($iEntityId)
    {
        $this->_aData['entity_id'] = $iEntityId;
    }

    public function setUserId($iUserId)
    {
        $this->_aData['user_id'] = $iUserId;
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

    public function setPayload($sPayload)
    {
        $this->_aData['payload'] = $sPayload;
    }

    public function setDateCreated($sDateCreated)
    {
        $this->_aData['date_created'] = $sDateCreated;
    }

    public function setDateUpdated($sDateUpdated)
    {
        $this->_aData['date_updated'] = $sDateUpdated;
    }
}
