<?php

namespace Imaginaria\Module\Scheduler;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Module\Scheduler\Entity\Task;
use Imaginaria\Module\Scheduler\Mapper\Scheduler as MapperScheduler;
use RuntimeException;
use Throwable;

/**
 * Очередь отложенных задач и их выполнение по крону.
 *
 * Задача — это запись «выполнить action над entity в run_at».
 * Обработчики действий идемпотентны; крон запускается раз в минуту.
 */
class Scheduler extends Module
{
    const STATUS_PENDING = 'pending';
    const STATUS_RUNNING = 'running';
    const STATUS_DONE = 'done';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

    const ACTION_TOPIC_PUBLISH = 'topic.publish';

    /** @var MapperScheduler */
    protected $oMapper = null;

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    public function Schedule(
        string $sAction,
        string $sEntityType,
        int $iEntityId,
        string $sRunAt,
        ?int $iUserId = null,
        array $aPayload = array()
    ): bool {
        $sNow = date('Y-m-d H:i:s');
        $sPayload = $this->EncodePayload($aPayload);

        $oTask = $this->oMapper->GetPendingByEntity($sAction, $sEntityType, $iEntityId);
        if ($oTask) {
            $oTask->setRunAt($sRunAt);
            $oTask->setUserId($iUserId);
            $oTask->setPayload($sPayload);
            $oTask->setStatus(self::STATUS_PENDING);
            $oTask->setDateUpdated($sNow);
            return $this->oMapper->UpdatePending($oTask);
        }

        $oTask = Engine::GetEntity('Scheduler_Task');
        $oTask->setTaskAction($sAction);
        $oTask->setEntityType($sEntityType);
        $oTask->setEntityId($iEntityId);
        $oTask->setUserId($iUserId);
        $oTask->setRunAt($sRunAt);
        $oTask->setStatus(self::STATUS_PENDING);
        $oTask->setAttempts(0);
        $oTask->setPayload($sPayload);
        $oTask->setDateCreated($sNow);
        $oTask->setDateUpdated($sNow);

        return (bool)$this->oMapper->Add($oTask);
    }

    public function CancelPending(string $sAction, string $sEntityType, int $iEntityId): bool
    {
        return $this->oMapper->CancelPending(
            $sAction,
            $sEntityType,
            $iEntityId,
            date('Y-m-d H:i:s')
        );
    }

    public function GetPendingTask(string $sAction, string $sEntityType, int $iEntityId)
    {
        return $this->oMapper->GetPendingByEntity($sAction, $sEntityType, $iEntityId);
    }

    public function GetPendingTasksByEntityIds(string $sAction, string $sEntityType, array $aEntityId): array
    {
        return $this->oMapper->GetPendingByEntityIds($sAction, $sEntityType, $aEntityId);
    }

    public function GetPendingTasksByUser(
        int $iUserId,
        string $sAction,
        string $sEntityType,
        int $iPage = 1,
        int $iPerPage = 10
    ): array {
        $iPage = max(1, $iPage);
        $iPerPage = max(1, $iPerPage);
        return array(
            'collection' => $this->oMapper->GetPendingByUser($iUserId, $sAction, $sEntityType, $iPage, $iPerPage),
            'count' => $this->oMapper->GetCountPendingByUser($iUserId, $sAction, $sEntityType),
        );
    }

    public function GetCountPendingTasksByUser(int $iUserId, string $sAction, string $sEntityType): int
    {
        return $this->oMapper->GetCountPendingByUser($iUserId, $sAction, $sEntityType);
    }

    /**
     * Выполняет все задачи, время которых наступило.
     *
     * @return array{found:int,done:int,retried:int,failed:int,skipped:int}
     */
    public function RunDueTasks(?int $iLimit = null): array
    {
        $iLimit = $iLimit !== null && $iLimit > 0
            ? $iLimit
            : max(1, (int)(Config::Get('module.scheduler.batch_size') ?: 50));
        $iMaxAttempts = max(1, (int)(Config::Get('module.scheduler.max_attempts') ?: 3));
        $iRetryDelay = max(0, (int)Config::Get('module.scheduler.retry_delay'));
        if (Config::Get('module.scheduler.retry_delay') === null) {
            $iRetryDelay = 60;
        }
        $iLockTtl = max(60, (int)(Config::Get('module.scheduler.lock_ttl') ?: 900));

        $sNow = date('Y-m-d H:i:s');
        $this->oMapper->RecoverStale(date('Y-m-d H:i:s', time() - $iLockTtl), $sNow);

        $aTasks = $this->oMapper->GetDue($sNow, $iLimit);
        $aSummary = array(
            'found' => count($aTasks),
            'done' => 0,
            'retried' => 0,
            'failed' => 0,
            'skipped' => 0,
        );

        foreach ($aTasks as $oTask) {
            $iTaskId = (int)$oTask->getTaskId();
            if (!$this->oMapper->Claim($iTaskId, $sNow)) {
                $aSummary['skipped']++;
                continue;
            }

            $oTask = $this->oMapper->GetById($iTaskId);
            if (!$oTask || $oTask->getStatus() !== self::STATUS_RUNNING) {
                $aSummary['skipped']++;
                continue;
            }

            try {
                $this->Dispatch($oTask);
                $this->oMapper->MarkDone($iTaskId, date('Y-m-d H:i:s'));
                $aSummary['done']++;
            } catch (Throwable $e) {
                $sError = get_class($e) . ': ' . $e->getMessage();
                $iAttempts = (int)$oTask->getAttempts();
                if ($iAttempts < $iMaxAttempts) {
                    $sNextRun = date('Y-m-d H:i:s', time() + $iRetryDelay * $iAttempts);
                    $this->oMapper->MarkRetry($iTaskId, $sNextRun, $sError, date('Y-m-d H:i:s'));
                    $aSummary['retried']++;
                } else {
                    $this->oMapper->MarkFailed($iTaskId, $sError, date('Y-m-d H:i:s'));
                    $aSummary['failed']++;
                }
            }
        }

        return $aSummary;
    }

    protected function Dispatch(Task $oTask): void
    {
        switch ($oTask->getTaskAction()) {
            case self::ACTION_TOPIC_PUBLISH:
                if (!$this->Topic()->PublishScheduledTopic($oTask)) {
                    throw new RuntimeException('Topic publish handler returned false');
                }
                return;
            default:
                throw new RuntimeException('Unknown scheduler action: ' . $oTask->getTaskAction());
        }
    }

    protected function EncodePayload(array $aPayload): ?string
    {
        if (empty($aPayload)) {
            return null;
        }
        $sJson = json_encode($aPayload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        return $sJson !== false ? $sJson : null;
    }
}
