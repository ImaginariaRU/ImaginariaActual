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
                    (mail_to, mail_to_name, mail_subject, mail_body, mail_is_html, mail_kind, run_at, status, attempts, date_created, date_updated)
                VALUES
                    (?, ?, ?, ?, ?d, ?, ?, ?, 0, ?, ?)";
        $iId = $this->oDb->query(
            $sql,
            $oMail->getMailTo(),
            $oMail->getMailToName(),
            $oMail->getMailSubject(),
            $oMail->getMailBody(),
            (int)$oMail->getMailIsHtml(),
            $oMail->getMailKind(),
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
        $sTable = $this->table();
        $aWhere = array('1=1');
        $aArgs = array();

        $aAllowedStatuses = array('pending', 'running', 'sent', 'failed', 'cancelled');
        if (!empty($aFilter['status']) && in_array($aFilter['status'], $aAllowedStatuses, true)) {
            $aWhere[] = 'm.status = ?';
            $aArgs[] = $aFilter['status'];
        }
        if (!empty($aFilter['to'])) {
            $aWhere[] = '(m.mail_to LIKE ? OR m.mail_to_name LIKE ?)';
            $aArgs[] = '%' . $aFilter['to'] . '%';
            $aArgs[] = '%' . $aFilter['to'] . '%';
        }
        if (!empty($aFilter['type'])) {
            if ($aFilter['type'] === '__none__') {
                $aWhere[] = "(m.mail_kind = '' OR m.mail_kind IS NULL)";
            } else {
                $aWhere[] = 'm.mail_kind = ?';
                $aArgs[] = $aFilter['type'];
            }
        }

        $aSortMap = array(
            'id' => 'm.mail_id',
            'to' => 'm.mail_to',
            'status' => 'm.status',
            'attempts' => 'm.attempts',
        );
        $sOrderExpr = $aSortMap[$sSortKey] ?? 'm.mail_id';
        $sOrderDir = strtolower($sSortDir) === 'asc' ? 'ASC' : 'DESC';
        $sWhere = implode(' AND ', $aWhere);

        $iPage = max(1, $iPage);
        $iPerPage = max(1, $iPerPage);
        $sql = "SELECT m.mail_id, m.mail_to, m.mail_to_name, m.mail_is_html, m.mail_kind,
                       m.run_at, m.status, m.attempts, m.last_error,
                       m.date_created, m.date_updated, m.date_sent
                FROM {$sTable} m
                WHERE {$sWhere}
                ORDER BY {$sOrderExpr} {$sOrderDir}, m.mail_id DESC
                LIMIT ?d, ?d";
        $aArgs[] = ($iPage - 1) * $iPerPage;
        $aArgs[] = $iPerPage;
        $aRows = $this->oDb->selectPage($iCount, $sql, ...$aArgs);
        return is_array($aRows) ? $aRows : array();
    }

    /**
     * Количество писем по статусам.
     */
    public function GetAdminStatusCounts(): array
    {
        $sTable = $this->table();
        $aRows = $this->oDb->select("SELECT status, COUNT(*) AS cnt FROM {$sTable} GROUP BY status");
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[(string)$aRow['status']] = (int)$aRow['cnt'];
            }
        }
        return $aResult;
    }

    /**
     * Количество писем по типам (источникам).
     */
    public function GetAdminKindCounts(): array
    {
        $sTable = $this->table();
        $aRows = $this->oDb->select("SELECT mail_kind, COUNT(*) AS cnt FROM {$sTable} GROUP BY mail_kind");
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $sKind = trim((string)($aRow['mail_kind'] ?? ''));
                $aResult[$sKind] = ($aResult[$sKind] ?? 0) + (int)$aRow['cnt'];
            }
        }
        return $aResult;
    }
}
