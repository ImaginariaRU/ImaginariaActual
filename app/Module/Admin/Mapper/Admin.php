<?php

namespace Imaginaria\Module\Admin\Mapper;

use Imaginaria\Config;
use Imaginaria\Core\Mapper;

/**
 * Маппер админки.
 */
class Admin extends Mapper
{
    public function GetEmailDomains()
    {
        $sTable = Config::Get('db.table.admin_emails');
        $sql = "SELECT domain, is_allowed, comment, date_add FROM {$sTable} ORDER BY is_allowed DESC, domain ASC";
        $aRows = $this->oDb->select($sql);
        return is_array($aRows) ? $aRows : array();
    }

    public function GetEmailDomainValues($iAllowed)
    {
        $sTable = Config::Get('db.table.admin_emails');
        $sql = "SELECT domain FROM {$sTable} WHERE is_allowed = ?d ORDER BY domain ASC";
        $aRows = $this->oDb->select($sql, (int)$iAllowed);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[] = (string)$aRow['domain'];
            }
        }
        return $aResult;
    }

    public function SaveEmailDomain(string $sDomain, int $iAllowed, string $sComment = '')
    {
        $sTable = Config::Get('db.table.admin_emails');
        $sql = "INSERT INTO {$sTable} (domain, is_allowed, comment, date_add)
                VALUES (?, ?d, ?, ?)
                ON DUPLICATE KEY UPDATE is_allowed = VALUES(is_allowed), comment = VALUES(comment), date_add = VALUES(date_add)";
        return $this->oDb->query($sql, $sDomain, $iAllowed, $sComment, date('Y-m-d H:i:s'));
    }

    public function DeleteEmailDomain(string $sDomain)
    {
        $sTable = Config::Get('db.table.admin_emails');
        $sql = "DELETE FROM {$sTable} WHERE domain = ?";
        return $this->oDb->query($sql, $sDomain);
    }

    public function SetUserBan(int $iUserId, $sBanLine, int $iUnlim, string $sComment = '')
    {
        $sTable = Config::Get('db.table.adminban');
        $sqlCheck = "SELECT id FROM {$sTable} WHERE user_id = ?d LIMIT 1";
        $iId = $this->oDb->selectCell($sqlCheck, $iUserId);
        $sNow = date('Y-m-d H:i:s');
        if ($iId) {
            $sql = "UPDATE {$sTable}
                    SET bandate = ?, banline = ?, banunlim = ?d, bancomment = ?, banactive = 1
                    WHERE id = ?d";
            return $this->oDb->query($sql, $sNow, $sBanLine, $iUnlim, $sComment, $iId);
        }
        $sql = "INSERT INTO {$sTable} (user_id, bandate, banline, banunlim, bancomment, banactive)
                VALUES (?d, ?, ?, ?d, ?, 1)";
        return $this->oDb->query($sql, $iUserId, $sNow, $sBanLine, $iUnlim, $sComment);
    }

    public function ClearUserBan(int $iUserId)
    {
        $sTable = Config::Get('db.table.adminban');
        $sql = "UPDATE {$sTable} SET banactive = 0, banunlim = 0 WHERE user_id = ?d";
        return $this->oDb->query($sql, $iUserId);
    }

    public function GetUserBan(int $iUserId)
    {
        $sTable = Config::Get('db.table.adminban');
        $sql = "SELECT * FROM {$sTable} WHERE user_id = ?d ORDER BY id DESC LIMIT 1";
        $aRow = $this->oDb->selectRow($sql, $iUserId);
        return is_array($aRow) ? $aRow : null;
    }

    public function GetActiveBansByUserIds(array $aUserIds)
    {
        $sTable = Config::Get('db.table.adminban');
        $sql = "SELECT *
                FROM {$sTable}
                WHERE user_id IN (?a)
                  AND banactive = 1
                  AND (banunlim = 1 OR banline > NOW())
                ORDER BY id DESC";
        $aRows = $this->oDb->select($sql, $aUserIds);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $iUserId = (int)$aRow['user_id'];
                if (!isset($aResult[$iUserId])) {
                    $aResult[$iUserId] = $aRow;
                }
            }
        }
        return $aResult;
    }

    public function GetBanList(&$iCount, int $iPage = 1, int $iPerPage = 30)
    {
        $sTableBan = Config::Get('db.table.adminban');
        $sTableUser = Config::Get('db.table.user');
        $sql = "SELECT b.id AS ban_id, b.user_id, b.bandate, b.banline, b.banunlim, b.bancomment,
                       u.user_login, u.user_mail, u.user_date_register
                FROM {$sTableBan} AS b
                INNER JOIN {$sTableUser} AS u ON u.user_id = b.user_id
                WHERE b.banactive = 1
                  AND (b.banunlim = 1 OR b.banline > NOW())
                ORDER BY b.bandate DESC, b.id DESC
                LIMIT ?d, ?d";
        $aRows = $this->oDb->selectPage($iCount, $sql, ($iPage - 1) * $iPerPage, $iPerPage);
        return is_array($aRows) ? $aRows : array();
    }

    public function DeleteUserSessions(int $iUserId)
    {
        $sTable = Config::Get('db.table.session');
        $sql = "DELETE FROM {$sTable} WHERE user_id = ?d";
        return $this->oDb->query($sql, $iUserId);
    }

    public function GetDashboardCounts()
    {
        $sUser = Config::Get('db.table.user');
        $sAdmin = Config::Get('db.table.user_administrator');
        $sBlog = Config::Get('db.table.blog');
        $sTopic = Config::Get('db.table.topic');
        $sComment = Config::Get('db.table.comment');
        $sBan = Config::Get('db.table.adminban');
        $sEmails = Config::Get('db.table.admin_emails');

        $sql = "SELECT
                    (SELECT COUNT(*) FROM {$sUser}) AS users,
                    (SELECT COUNT(*) FROM {$sUser} WHERE user_activate = 1) AS users_active,
                    (SELECT COUNT(*) FROM {$sAdmin}) AS admins,
                    (SELECT COUNT(*) FROM {$sBlog}) AS blogs,
                    (SELECT COUNT(*) FROM {$sTopic}) AS topics,
                    (SELECT COUNT(*) FROM {$sComment}) AS comments,
                    (SELECT COUNT(*) FROM {$sBan} WHERE banactive = 1 AND (banunlim = 1 OR banline > NOW())) AS bans,
                    (SELECT COUNT(*) FROM {$sEmails}) AS email_domains";
        $aRow = $this->oDb->selectRow($sql);
        $aResult = array();
        foreach (array('users', 'users_active', 'admins', 'blogs', 'topics', 'comments', 'bans', 'email_domains') as $sKey) {
            $aResult[$sKey] = (int)($aRow[$sKey] ?? 0);
        }
        return $aResult;
    }

    public function GetDatabaseVersion()
    {
        return (string)$this->oDb->selectCell('SELECT VERSION()');
    }
}
