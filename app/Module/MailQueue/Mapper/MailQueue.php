<?php

namespace Imaginaria\Module\MailQueue\Mapper;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Mapper;
use Imaginaria\Module\MailQueue\Entity\Mail;

/**
 * Маппер очереди писем.
 */
class MailQueue extends Mapper
{
    protected function table(): string
    {
        return (string)Config::Get('db.table.scheduler_mails');
    }

    public function Add(Mail $oMail)
    {
        $sTable = $this->table();
        $sql = "INSERT INTO {$sTable}
                    (mail_to, mail_to_name, mail_subject, mail_body, mail_is_html, run_at, status, attempts, date_created, date_updated)
                VALUES
                    (?, ?, ?, ?, ?d, ?, ?, 0, ?, ?)";
        $iId = $this->oDb->query(
            $sql,
            $oMail->getMailTo(),
            $oMail->getMailToName(),
            $oMail->getMailSubject(),
            $oMail->getMailBody(),
            (int)$oMail->getMailIsHtml(),
            $oMail->getRunAt(),
            $oMail->getStatus(),
            $oMail->getDateCreated(),
            $oMail->getDateUpdated()
        );
        if ($iId) {
            $oMail->setMailId($iId);
            return $iId;
        }
        return false;
    }

    public function GetById(int $iMailId)
    {
        $sTable = $this->table();
        $sql = "SELECT * FROM {$sTable} WHERE mail_id = ?d LIMIT 1";
        $aRow = $this->oDb->selectRow($sql, $iMailId);
        if ($aRow) {
            return Engine::GetEntity('MailQueue_Mail', $aRow);
        }
        return null;
    }

    public function GetDue(string $sNow, int $iLimit): array
    {
        $sTable = $this->table();
        $sql = "SELECT * FROM {$sTable}
                WHERE status = ? AND run_at <= ?
                ORDER BY run_at ASC, mail_id ASC
                LIMIT ?d";
        $aRows = $this->oDb->select($sql, 'pending', $sNow, $iLimit);
        $aMails = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aMails[] = Engine::GetEntity('MailQueue_Mail', $aRow);
            }
        }
        return $aMails;
    }

    public function Claim(int $iMailId, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = ?, attempts = attempts + 1, date_updated = ?
                WHERE mail_id = ?d AND status = ?";
        $iAffected = $this->oDb->query($sql, 'running', $sNow, $sNow, $iMailId, 'pending');
        return (int)$iAffected === 1;
    }

    public function MarkSent(int $iMailId, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = NULL, last_error = NULL, date_sent = ?, date_updated = ?
                WHERE mail_id = ?d AND status = ?";
        $this->oDb->query($sql, 'sent', $sNow, $sNow, $iMailId, 'running');
        return true;
    }

    public function MarkRetry(int $iMailId, string $sRunAt, string $sError, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, run_at = ?, locked_at = NULL, last_error = ?, date_updated = ?
                WHERE mail_id = ?d AND status = ?";
        $this->oDb->query($sql, 'pending', $sRunAt, $sError, $sNow, $iMailId, 'running');
        return true;
    }

    public function MarkFailed(int $iMailId, string $sError, string $sNow): bool
    {
        $sTable = $this->table();
        $sql = "UPDATE {$sTable}
                SET status = ?, locked_at = NULL, last_error = ?, date_updated = ?
                WHERE mail_id = ?d AND status = ?";
        $this->oDb->query($sql, 'failed', $sError, $sNow, $iMailId, 'running');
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
