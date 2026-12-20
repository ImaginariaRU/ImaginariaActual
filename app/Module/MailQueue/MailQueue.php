<?php

namespace Imaginaria\Module\MailQueue;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Module\MailQueue\Entity\Mail;
use Imaginaria\Module\MailQueue\Mapper\MailQueue as MapperMailQueue;
use RuntimeException;
use Throwable;

/**
 * Очередь исходящих писем.
 *
 * Веб-запросы только добавляют письма в ls_scheduler_mails.
 * Отправку выполняет admin.cron/mailer.php через Mail::SendNow().
 */
class MailQueue extends Module
{
    const STATUS_PENDING = 'pending';
    const STATUS_RUNNING = 'running';
    const STATUS_SENT = 'sent';
    const STATUS_FAILED = 'failed';
    const STATUS_CANCELLED = 'cancelled';

    /** @var MapperMailQueue */
    protected $oMapper = null;

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    public function GetById(int $iMailId)
    {
        return $iMailId > 0 ? $this->oMapper->GetById($iMailId) : null;
    }

    /**
     * Список писем для админской страницы очереди.
     */
    public function GetAdminList(
        &$iCount,
        array $aFilter = array(),
        string $sSortKey = 'id',
        string $sSortDir = 'desc',
        int $iPage = 1,
        int $iPerPage = 30
    ): array {
        return $this->oMapper->GetAdminList($iCount, $aFilter, $sSortKey, $sSortDir, $iPage, $iPerPage);
    }

    public function GetAdminStatusCounts(): array
    {
        return $this->oMapper->GetAdminStatusCounts();
    }

    public function GetAdminKindCounts(): array
    {
        return $this->oMapper->GetAdminKindCounts();
    }

    public function Enqueue(
        string $sTo,
        ?string $sToName,
        string $sSubject,
        string $sBody,
        bool $bIsHtml = true,
        ?string $sRunAt = null,
        string $sKind = ''
    ): bool {
        $sTo = trim($sTo);
        if ($sTo === '') {
            return false;
        }
        $sNow = date('Y-m-d H:i:s');
        if ($sRunAt === null || trim($sRunAt) === '') {
            $sRunAt = $sNow;
        }

        $oMail = Engine::GetEntity('MailQueue_Mail');
        $oMail->setMailTo($sTo);
        $oMail->setMailToName($sToName !== null ? (string)$sToName : null);
        $oMail->setMailSubject((string)$sSubject);
        $oMail->setMailBody((string)$sBody);
        $oMail->setMailIsHtml($bIsHtml ? 1 : 0);
        $oMail->setMailKind(trim($sKind));
        $oMail->setRunAt($sRunAt);
        $oMail->setStatus(self::STATUS_PENDING);
        $oMail->setAttempts(0);
        $oMail->setDateCreated($sNow);
        $oMail->setDateUpdated($sNow);

        return (bool)$this->oMapper->Add($oMail);
    }

    /**
     * Отправляет пачку писем, время которых наступило.
     *
     * @return array{found:int,sent:int,retried:int,failed:int,skipped:int}
     */
    public function SendPending(?int $iLimit = null): array
    {
        $iLimit = $iLimit !== null && $iLimit > 0
            ? $iLimit
            : max(1, (int)(Config::Get('module.mail_queue.batch_size') ?: 20));
        $iMaxAttempts = max(1, (int)(Config::Get('module.mail_queue.max_attempts') ?: 5));
        $iRetryDelay = max(0, (int)Config::Get('module.mail_queue.retry_delay'));
        if (Config::Get('module.mail_queue.retry_delay') === null) {
            $iRetryDelay = 60;
        }
        $iLockTtl = max(60, (int)(Config::Get('module.mail_queue.lock_ttl') ?: 900));

        $sNow = date('Y-m-d H:i:s');
        $this->oMapper->RecoverStale(date('Y-m-d H:i:s', time() - $iLockTtl), $sNow);

        $aMails = $this->oMapper->GetDue($sNow, $iLimit);
        $aSummary = array(
            'found' => count($aMails),
            'sent' => 0,
            'retried' => 0,
            'failed' => 0,
            'skipped' => 0,
        );

        foreach ($aMails as $oMail) {
            $iMailId = (int)$oMail->getMailId();
            if (!$this->oMapper->Claim($iMailId, $sNow)) {
                $aSummary['skipped']++;
                continue;
            }

            $oMail = $this->oMapper->GetById($iMailId);
            if (!$oMail || $oMail->getStatus() !== self::STATUS_RUNNING) {
                $aSummary['skipped']++;
                continue;
            }

            try {
                $this->Mail()->SetAdress($oMail->getMailTo(), $oMail->getMailToName());
                $this->Mail()->SetSubject($oMail->getMailSubject());
                $this->Mail()->SetBody($oMail->getMailBody());
                if ((int)$oMail->getMailIsHtml() === 1) {
                    $this->Mail()->setHTML();
                } else {
                    $this->Mail()->setPlain();
                }
                if (!$this->Mail()->SendNow()) {
                    $sError = (string)$this->Mail()->GetError();
                    throw new RuntimeException($sError !== '' ? $sError : 'Mail send failed');
                }

                $this->oMapper->MarkSent($iMailId, date('Y-m-d H:i:s'));
                $aSummary['sent']++;
            } catch (Throwable $e) {
                $sError = get_class($e) . ': ' . $e->getMessage();
                $sError = mb_substr($sError, 0, 1000, 'UTF-8');
                $iAttempts = (int)$oMail->getAttempts();
                if ($iAttempts < $iMaxAttempts) {
                    $sNextRun = date('Y-m-d H:i:s', time() + $iRetryDelay * $iAttempts);
                    $this->oMapper->MarkRetry($iMailId, $sNextRun, $sError, date('Y-m-d H:i:s'));
                    $aSummary['retried']++;
                } else {
                    $this->oMapper->MarkFailed($iMailId, $sError, date('Y-m-d H:i:s'));
                    $aSummary['failed']++;
                }
            }
        }

        return $aSummary;
    }
}
