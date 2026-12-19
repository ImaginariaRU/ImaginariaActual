<?php

namespace Imaginaria\Module\Scheduler\Mapper;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Mapper;
use Imaginaria\Module\Scheduler\Entity\Task;

/**
 * Маппер очереди задач планировщика.
 */
class Scheduler extends Mapper
{
    protected function table(): string
    {
        return (string)Config::Get('db.table.scheduler_task');
    }

    public function Add(Task $oTask)
    {
        $sTable = $this->table();
        $sql = "INSERT INTO {$sTable}
                    (task_action, entity_type, entity_id, user_id, run_at, status, attempts, payload, date_created, date_updated)
                VALUES
                    (?, ?, ?d, ?d, ?, ?, 0, ?, ?, ?)";
        $iId = $this->oDb->query(
            $sql,
            $oTask->getTaskAction(),
            $oTask->getEntityType(),
            (int)$oTask->getEntityId(),
            $oTask->getUserId() !== null ? (int)$oTask->getUserId() : null,
            $oTask->getRunAt(),
            $oTask->getStatus(),
            $oTask->getPayload(),
            $oTask->getDateCreated(),
            $oTask->getDateUpdated()
        );
        if ($iId) {
            $oTask->setTaskId($iId);
            return $iId;
        }
        return false;
    }

    public function UpdatePending(Task $oTask): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET run_at = ?, user_id = ?d, payload = ?, date_updated = ?
                WHERE task_id = ?d AND status = ?";
        $this->oDb->query(
            $sql,
            $oTask->getRunAt(),
            $oTask->getUserId() !== null ? (int)$oTask->getUserId() : null,
            $oTask->getPayload(),
            $oTask->getDateUpdated(),
            (int)$oTask->getTaskId(),
            $oTask->getStatus()
        );
        return true;
    }

    public function GetById(int $iTaskId)
    {
        $sTable = $this->table();
        $sql = "SELECT * FROM {$sTable} WHERE task_id = ?d LIMIT 1";
        $aRow = $this->oDb->selectRow($sql, $iTaskId);
        if ($aRow) {
            return Engine::GetEntity('Scheduler_Task', $aRow);
        }
        return null;
    }

    public function GetPendingByEntity(string $sAction, string $sEntityType, int $iEntityId)
    {
        $sTable = $this->table();
        $sql = "SELECT * FROM {$sTable}
                WHERE task_action = ? AND entity_type = ? AND entity_id = ?d AND status = ?
                ORDER BY task_id DESC
                LIMIT 1";
        $aRow = $this->oDb->selectRow($sql, $sAction, $sEntityType, $iEntityId, 'pending');
        if ($aRow) {
            return Engine::GetEntity('Scheduler_Task', $aRow);
        }
        return null;
    }

    public function GetPendingByEntityIds(string $sAction, string $sEntityType, array $aEntityId): array
    {
        $aEntityId = array_values(array_unique(array_map('intval', $aEntityId)));
        if (empty($aEntityId)) {
            return array();
        }
        $sTable = $this->table();
        $sql = "SELECT * FROM {$sTable}
                WHERE task_action = ? AND entity_type = ? AND status = ? AND entity_id IN (?a)
                ORDER BY run_at ASC, task_id ASC";
        $aRows = $this->oDb->select($sql, $sAction, $sEntityType, 'pending', $aEntityId);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $oTask = Engine::GetEntity('Scheduler_Task', $aRow);
                $aResult[(int)$oTask->getEntityId()] = $oTask;
            }
        }
        return $aResult;
    }

    public function GetPendingByUser(int $iUserId, string $sAction, string $sEntityType, int $iPage, int $iPerPage): array
    {
        $sTable = $this->table();
        $iOffset = max(0, ($iPage - 1) * $iPerPage);
        $sql = "SELECT * FROM {$sTable}
                WHERE task_action = ? AND entity_type = ? AND user_id = ?d AND status = ?
                ORDER BY run_at ASC, task_id ASC
                LIMIT ?d, ?d";
        $aRows = $this->oDb->select($sql, $sAction, $sEntityType, $iUserId, 'pending', $iOffset, $iPerPage);
        $aTasks = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aTasks[] = Engine::GetEntity('Scheduler_Task', $aRow);
            }
        }
        return $aTasks;
    }

    public function GetCountPendingByUser(int $iUserId, string $sAction, string $sEntityType): int
    {
        $sTable = $this->table();
        $sql = "SELECT COUNT(*) FROM {$sTable}
                WHERE task_action = ? AND entity_type = ? AND user_id = ?d AND status = ?";
        return (int)$this->oDb->selectCell($sql, $sAction, $sEntityType, $iUserId, 'pending');
    }

    public function GetDue(string $sNow, int $iLimit): array
    {
        $sTable = $this->table();
        $sql = "SELECT * FROM {$sTable}
                WHERE status = ? AND run_at <= ?
                ORDER BY run_at ASC, task_id ASC
                LIMIT ?d";
        $aRows = $this->oDb->select($sql, 'pending', $sNow, $iLimit);
        $aTasks = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aTasks[] = Engine::GetEntity('Scheduler_Task', $aRow);
            }
        }
        return $aTasks;
    }

    public function Claim(int $iTaskId, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = ?, attempts = attempts + 1, date_updated = ?
                WHERE task_id = ?d AND status = ?";
        $iAffected = $this->oDb->query($sql, 'running', $sNow, $sNow, $iTaskId, 'pending');
        return (int)$iAffected === 1;
    }

    public function MarkDone(int $iTaskId, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = NULL, last_error = NULL, date_updated = ?
                WHERE task_id = ?d AND status = ?";
        $this->oDb->query($sql, 'done', $sNow, $iTaskId, 'running');
        return true;
    }

    public function MarkRetry(int $iTaskId, string $sRunAt, string $sError, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, run_at = ?, locked_at = NULL, last_error = ?, date_updated = ?
                WHERE task_id = ?d AND status = ?";
        $this->oDb->query($sql, 'pending', $sRunAt, $sError, $sNow, $iTaskId, 'running');
        return true;
    }

    public function MarkFailed(int $iTaskId, string $sError, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = NULL, last_error = ?, date_updated = ?
                WHERE task_id = ?d AND status = ?";
        $this->oDb->query($sql, 'failed', $sError, $sNow, $iTaskId, 'running');
        return true;
    }

    public function CancelPending(string $sAction, string $sEntityType, int $iEntityId, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, date_updated = ?
                WHERE task_action = ? AND entity_type = ? AND entity_id = ?d AND status = ?";
        $this->oDb->query($sql, 'cancelled', $sNow, $sAction, $sEntityType, $iEntityId, 'pending');
        return true;
    }

    public function RecoverStale(string $sThreshold, string $sNow): int
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = NULL, date_updated = ?
                WHERE status = ? AND locked_at IS NOT NULL AND locked_at < ?";
        return (int)$this->oDb->query($sql, 'pending', $sNow, 'running', $sThreshold);
    }
}
