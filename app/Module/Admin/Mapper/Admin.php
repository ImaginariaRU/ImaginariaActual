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
        $mResult = $this->oDb->query($sql, $sDomain, $iAllowed, $sComment, date('Y-m-d H:i:s'));
        return $mResult !== false;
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
        $sBlog = Config::Get('db.table.blog');
        $sTopic = Config::Get('db.table.topic');
        $sComment = Config::Get('db.table.comment');
        $sBan = Config::Get('db.table.adminban');
        $sEmails = Config::Get('db.table.admin_emails');

        $sql = "SELECT
                    (SELECT COUNT(*) FROM {$sUser}) AS users,
                    (SELECT COUNT(*) FROM {$sBlog}) AS blogs,
                    (SELECT COUNT(*) FROM {$sTopic}) AS topics,
                    (SELECT COUNT(*) FROM {$sComment}) AS comments,
                    (SELECT COUNT(*) FROM {$sBan} WHERE banactive = 1 AND (banunlim = 1 OR banline > NOW())) AS bans,
                    (SELECT COUNT(*) FROM {$sEmails}) AS email_domains";
        $aRow = $this->oDb->selectRow($sql);
        $aResult = array();
        foreach (array('users', 'blogs', 'topics', 'comments', 'bans', 'email_domains') as $sKey) {
            $aResult[$sKey] = (int)($aRow[$sKey] ?? 0);
        }
        return $aResult;
    }

    public function GetDatabaseVersion()
    {
        return (string)$this->oDb->selectCell('SELECT VERSION()');
    }

    /**
     * Строит WHERE/аргументы для админского списка пользователей.
     * Ожидает алиас таблицы пользователей `u`.
     *
     * @param array<string,string> $aFilter
     * @return array{0:string,1:array<int,mixed>}
     */
    protected function buildUsersAdminWhere(array $aFilter): array
    {
        $sAdmin = Config::Get('db.table.user_administrator');
        $sTopic = Config::Get('db.table.topic');
        $sComment = Config::Get('db.table.comment');
        $sVote = Config::Get('db.table.vote');
        $sBan = Config::Get('db.table.adminban');

        $aWhere = array('1=1');
        $aArgs = array();

        if (!empty($aFilter['login'])) {
            $aWhere[] = 'u.user_login LIKE ?';
            $aArgs[] = '%' . $aFilter['login'] . '%';
        }
        if (!empty($aFilter['email'])) {
            $aWhere[] = 'u.user_mail LIKE ?';
            $aArgs[] = '%' . $aFilter['email'] . '%';
        }
        if (isset($aFilter['activate']) && $aFilter['activate'] !== '') {
            $aWhere[] = 'u.user_activate = ?d';
            $aArgs[] = (int)$aFilter['activate'];
        }
        if (isset($aFilter['admin']) && $aFilter['admin'] !== '') {
            $aWhere[] = (int)$aFilter['admin'] === 1
                ? 'EXISTS (SELECT 1 FROM ' . $sAdmin . ' ua1 WHERE ua1.user_id = u.user_id)'
                : 'NOT EXISTS (SELECT 1 FROM ' . $sAdmin . ' ua1 WHERE ua1.user_id = u.user_id)';
        }
        if (isset($aFilter['banned']) && $aFilter['banned'] !== '') {
            $sBanExists = 'EXISTS (SELECT 1 FROM ' . $sBan . ' ab1 WHERE ab1.user_id = u.user_id AND ab1.banactive = 1 AND (ab1.banunlim = 1 OR ab1.banline > NOW()))';
            $aWhere[] = (int)$aFilter['banned'] === 1 ? $sBanExists : 'NOT ' . $sBanExists;
        }
        if (isset($aFilter['dead_souls']) && $aFilter['dead_souls'] !== '') {
            $sDeadSouls = '(NOT EXISTS (SELECT 1 FROM ' . $sTopic . ' t WHERE t.user_id = u.user_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM ' . $sComment . ' c WHERE c.user_id = u.user_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM ' . $sVote . ' v WHERE v.user_voter_id = u.user_id)'
                . ' AND NOT EXISTS (SELECT 1 FROM ' . $sVote . ' vr WHERE vr.target_type = \'user\' AND vr.target_id = u.user_id))';
            $aWhere[] = (int)$aFilter['dead_souls'] === 1 ? $sDeadSouls : 'NOT ' . $sDeadSouls;
        }
        if (!empty($aFilter['date_from'])) {
            $aWhere[] = 'u.user_date_register >= ?';
            $aArgs[] = $aFilter['date_from'] . ' 00:00:00';
        }
        if (!empty($aFilter['date_to'])) {
            $aWhere[] = 'u.user_date_register <= ?';
            $aArgs[] = $aFilter['date_to'] . ' 23:59:59';
        }

        return array(implode(' AND ', $aWhere), $aArgs);
    }

    public function GetUsersAdmin(&$iCount, array $aFilter, string $sSortKey, string $sSortDir, int $iPage, int $iPerPage)
    {
        $sUser = Config::Get('db.table.user');
        $sAdmin = Config::Get('db.table.user_administrator');
        $sSession = Config::Get('db.table.session');
        $sTopic = Config::Get('db.table.topic');
        $sComment = Config::Get('db.table.comment');
        $sVote = Config::Get('db.table.vote');

        list($sWhere, $aArgs) = $this->buildUsersAdminWhere($aFilter);

        $aSortMap = array(
            'id' => 'u.user_id',
            'login' => 'u.user_login',
            'register' => 'u.user_date_register',
            'activate' => 'u.user_date_activate',
            'mail' => 'u.user_mail',
            'last' => "(SELECT MAX(s2.session_date_last) FROM {$sSession} s2 WHERE s2.user_id = u.user_id)",
            'topics' => "(SELECT COUNT(*) FROM {$sTopic} t WHERE t.user_id = u.user_id)",
            'comments' => "(SELECT COUNT(*) FROM {$sComment} c WHERE c.user_id = u.user_id)",
            'votes' => "(SELECT COUNT(*) FROM {$sVote} v WHERE v.user_voter_id = u.user_id)",
        );
        $sOrderExpr = $aSortMap[$sSortKey] ?? 'u.user_id';
        $sOrderDir = strtolower($sSortDir) === 'asc' ? 'ASC' : 'DESC';

        // Отдельный лёгкий COUNT без SQL_CALC_FOUND_ROWS и без тяжёлых джойнов.
        $sqlCount = "SELECT COUNT(*) FROM {$sUser} u WHERE {$sWhere}";
        $iCount = (int)$this->oDb->selectCell($sqlCount, ...$aArgs);

        $sql = "SELECT u.user_id, u.user_login, u.user_mail, u.user_date_register, u.user_date_activate,
                       u.user_activate, u.user_ip_register, u.user_rating, u.user_skill,
                       IF(ua.user_id IS NULL, 0, 1) AS user_is_administrator
                FROM {$sUser} u
                LEFT JOIN {$sAdmin} ua ON ua.user_id = u.user_id
                WHERE {$sWhere}
                ORDER BY {$sOrderExpr} {$sOrderDir}, u.user_id DESC
                LIMIT ?d, ?d";
        $aDataArgs = $aArgs;
        $aDataArgs[] = ($iPage - 1) * $iPerPage;
        $aDataArgs[] = $iPerPage;
        $aRows = $this->oDb->select($sql, ...$aDataArgs);
        return is_array($aRows) ? $aRows : array();
    }

    public function GetLatestSessionsByUserIds(array $aUserIds): array
    {
        $aUserIds = array_values(array_filter(array_map('intval', $aUserIds)));
        if (!$aUserIds) {
            return array();
        }
        $sSession = Config::Get('db.table.session');
        $sql = "SELECT s.user_id, s.session_date_last, s.session_ip_last
                FROM {$sSession} s
                INNER JOIN (
                    SELECT user_id, MAX(session_date_last) AS max_date
                    FROM {$sSession}
                    WHERE user_id IN (?a)
                    GROUP BY user_id
                ) m ON m.user_id = s.user_id AND s.session_date_last = m.max_date
                ORDER BY s.user_id ASC";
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

    public function GetTopicsCountByUserIds(array $aUserIds): array
    {
        return $this->getCountMapByUserIds(Config::Get('db.table.topic'), 'user_id', $aUserIds);
    }

    public function GetCommentsCountByUserIds(array $aUserIds): array
    {
        return $this->getCountMapByUserIds(Config::Get('db.table.comment'), 'user_id', $aUserIds);
    }

    protected function getCountMapByUserIds(string $sTable, string $sColumn, array $aUserIds): array
    {
        $aUserIds = array_values(array_filter(array_map('intval', $aUserIds)));
        if (!$aUserIds) {
            return array();
        }
        $sql = "SELECT {$sColumn} AS user_id, COUNT(*) AS cnt
                FROM {$sTable}
                WHERE {$sColumn} IN (?a)
                GROUP BY {$sColumn}";
        $aRows = $this->oDb->select($sql, $aUserIds);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[(int)$aRow['user_id']] = (int)$aRow['cnt'];
            }
        }
        return $aResult;
    }

    public function GetVotesStatsByUserIds(array $aUserIds): array
    {
        $aUserIds = array_values(array_filter(array_map('intval', $aUserIds)));
        if (!$aUserIds) {
            return array();
        }
        $sVote = Config::Get('db.table.vote');
        $sql = "SELECT user_voter_id,
                       COUNT(*) AS cnt,
                       SUM(target_type = 'topic') AS cnt_topic,
                       SUM(target_type = 'comment') AS cnt_comment
                FROM {$sVote}
                WHERE user_voter_id IN (?a)
                GROUP BY user_voter_id";
        $aRows = $this->oDb->select($sql, $aUserIds);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[(int)$aRow['user_voter_id']] = array(
                    'count_votes' => (int)$aRow['cnt'],
                    'count_votes_topic' => (int)$aRow['cnt_topic'],
                    'count_votes_comment' => (int)$aRow['cnt_comment'],
                );
            }
        }
        return $aResult;
    }

    /**
     * Удаляет тег из всех топиков и из таблицы тегов.
     *
     * @return array{affected:int,topic_ids:array<int,int>}
     */
    public function DeleteTag(string $sTag): array
    {
        $sTag = trim($sTag);
        if ($sTag === '') {
            return array('affected' => -1, 'topic_ids' => array());
        }

        $sTopicTag = Config::Get('db.table.topic_tag');
        $sTopic = Config::Get('db.table.topic');
        $sTagNorm = mb_strtolower($sTag, 'UTF-8');
        $aTopicIds = array();
        $aUpdates = array();

        $aRows = $this->oDb->select(
            "SELECT topic_id, topic_tags FROM {$sTopic}
             WHERE topic_tags IS NOT NULL AND topic_tags <> ''"
        );
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aParts = explode(',', (string)$aRow['topic_tags']);
                $aRemain = array();
                $bMatched = false;
                foreach ($aParts as $sPart) {
                    $sPart = trim($sPart);
                    if ($sPart === '') {
                        continue;
                    }
                    if (mb_strtolower($sPart, 'UTF-8') === $sTagNorm) {
                        $bMatched = true;
                        continue;
                    }
                    $aRemain[] = $sPart;
                }
                if (!$bMatched) {
                    continue;
                }
                $sNewTags = $aRemain ? implode(',', $aRemain) : '_untagged_';
                $iTopicId = (int)$aRow['topic_id'];
                $aTopicIds[] = $iTopicId;
                $aUpdates[$iTopicId] = $sNewTags;
            }
        }

        try {
            $this->oDb->transaction();
            foreach ($aUpdates as $iTopicId => $sNewTags) {
                $mResult = $this->oDb->query(
                    "UPDATE {$sTopic} SET topic_tags = ? WHERE topic_id = ?d",
                    $sNewTags,
                    $iTopicId
                );
                if ($mResult === false) {
                    throw new \RuntimeException('Failed to update topic tags');
                }
            }
            $mDelete = $this->oDb->query(
                "DELETE FROM {$sTopicTag} WHERE topic_tag_text = ?",
                $sTag
            );
            if ($mDelete === false) {
                throw new \RuntimeException('Failed to delete tag rows');
            }
            $this->oDb->commit();
        } catch (\Throwable $e) {
            $this->oDb->rollback();
            return array('affected' => -1, 'topic_ids' => array());
        }

        return array(
            'affected' => count($aUpdates),
            'topic_ids' => $aTopicIds,
        );
    }

    public function GetTagsAdmin(&$iCount, string $sMode, int $iPage, int $iPerPage): array
    {
        $sTag = Config::Get('db.table.topic_tag');
        $sTopic = Config::Get('db.table.topic');

        $iCount = (int)$this->oDb->selectCell(
            "SELECT COUNT(DISTINCT tt.topic_tag_text)
             FROM {$sTag} tt
             INNER JOIN {$sTopic} t ON t.topic_id = tt.topic_id
             WHERE t.topic_publish = 1"
        );

        $bLatest = $sMode === 'latest';
        $sOrder = $bLatest
            ? 'last_used DESC, usage_count DESC, tag ASC'
            : 'usage_count DESC, last_used DESC, tag ASC';

        $sql = "SELECT MIN(tt.topic_tag_text) AS tag,
                       COUNT(*) AS usage_count,
                       MAX(t.topic_date_add) AS last_used
                FROM {$sTag} tt
                INNER JOIN {$sTopic} t ON t.topic_id = tt.topic_id
                WHERE t.topic_publish = 1
                GROUP BY tt.topic_tag_text
                ORDER BY {$sOrder}
                LIMIT ?d, ?d";
        $aRows = $this->oDb->select($sql, max(0, ($iPage - 1) * $iPerPage), $iPerPage);
        return is_array($aRows) ? $aRows : array();
    }

    public function GetWallPostsAdmin(int $iPage, int $iPerPage): array
    {
        $sWall = Config::Get('db.table.wall');
        $sUser = Config::Get('db.table.user');
        $sql = "SELECT w.id, w.wall_user_id, w.user_id, w.count_reply, w.date_add, w.text,
                       u.user_login, wu.user_login AS wall_user_login
                FROM {$sWall} w
                LEFT JOIN {$sUser} u ON u.user_id = w.user_id
                LEFT JOIN {$sUser} wu ON wu.user_id = w.wall_user_id
                WHERE w.pid IS NULL
                ORDER BY w.date_add DESC, w.id DESC
                LIMIT ?d, ?d";
        $aRows = $this->oDb->select($sql, max(0, ($iPage - 1) * $iPerPage), $iPerPage);
        return is_array($aRows) ? $aRows : array();
    }

    public function GetWallPostsCount(): int
    {
        $sWall = Config::Get('db.table.wall');
        return (int)$this->oDb->selectCell("SELECT COUNT(*) FROM {$sWall} WHERE pid IS NULL");
    }

    /**
     * Строит фильтр по опубликованным топикам для админской таблицы.
     *
     * @param array $aFilter
     * @return array{0:string,1:array,2:string}
     */
    protected function buildPublishedTopicsFilter(array $aFilter): array
    {
        $sUser = Config::Get('db.table.user');
        $sWhere = 't.topic_publish = 1';
        $aParams = array();

        if (isset($aFilter['topic_id']) && $aFilter['topic_id'] !== '' && $aFilter['topic_id'] !== null) {
            $sWhere .= ' AND t.topic_id = ?d';
            $aParams[] = (int)$aFilter['topic_id'];
        }

        $sAuthor = trim((string)($aFilter['author'] ?? ''));
        if ($sAuthor !== '') {
            $sLike = '%' . addcslashes($sAuthor, '%_\\') . '%';
            $sWhere .= ' AND (u.user_login LIKE ? OR u.user_profile_name LIKE ?)';
            $aParams[] = $sLike;
            $aParams[] = $sLike;
        }

        return array($sWhere, $aParams, $sUser);
    }

    public function GetPublishedTopicsCount(array $aFilter = array()): int
    {
        $sTopic = Config::Get('db.table.topic');
        list($sWhere, $aParams, $sUser) = $this->buildPublishedTopicsFilter($aFilter);
        $sql = "SELECT COUNT(*)
                FROM {$sTopic} t
                INNER JOIN {$sUser} u ON u.user_id = t.user_id
                WHERE {$sWhere}";
        return (int)$this->oDb->selectCell($sql, ...$aParams);
    }

    public function GetPublishedTopicIds(int $iPage, int $iPerPage, array $aFilter = array()): array
    {
        $sTopic = Config::Get('db.table.topic');
        list($sWhere, $aParams, $sUser) = $this->buildPublishedTopicsFilter($aFilter);
        $aParams[] = max(0, ($iPage - 1) * $iPerPage);
        $aParams[] = $iPerPage;
        $aRows = $this->oDb->select(
            "SELECT t.topic_id
             FROM {$sTopic} t
             INNER JOIN {$sUser} u ON u.user_id = t.user_id
             WHERE {$sWhere}
             ORDER BY t.topic_id DESC
             LIMIT ?d, ?d",
            ...$aParams
        );
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[] = (int)$aRow['topic_id'];
            }
        }
        return $aResult;
    }

    public function GetUsersPageByUserId(int $iUserId, int $iPerPage = 30, array $aFilter = array()): int
    {
        $sUser = Config::Get('db.table.user');
        list($sWhere, $aArgs) = $this->buildUsersAdminWhere($aFilter);
        $aArgs[] = $iUserId;
        $iCount = (int)$this->oDb->selectCell(
            "SELECT COUNT(*) FROM {$sUser} u WHERE {$sWhere} AND u.user_id <= ?d",
            ...$aArgs
        );
        return max(1, (int)ceil($iCount / max(1, $iPerPage)));
    }

    public function GetPreviousUserId(int $iUserId, array $aFilter = array())
    {
        $sUser = Config::Get('db.table.user');
        list($sWhere, $aArgs) = $this->buildUsersAdminWhere($aFilter);
        $aArgs[] = $iUserId;
        $iPrev = $this->oDb->selectCell(
            "SELECT MAX(u.user_id) FROM {$sUser} u WHERE {$sWhere} AND u.user_id < ?d",
            ...$aArgs
        );
        return $iPrev ? (int)$iPrev : null;
    }

    public function IsAdministrator(int $iUserId): bool
    {
        $sTable = Config::Get('db.table.user_administrator');
        return (bool)$this->oDb->selectCell("SELECT user_id FROM {$sTable} WHERE user_id = ?d LIMIT 1", $iUserId);
    }

    public function CountAdministrators(): int
    {
        $sTable = Config::Get('db.table.user_administrator');
        return (int)$this->oDb->selectCell("SELECT COUNT(*) FROM {$sTable}");
    }

    public function SetAdministrator(int $iUserId, bool $bAdmin): bool
    {
        $sTable = Config::Get('db.table.user_administrator');
        if ($bAdmin) {
            return (bool)$this->oDb->query("INSERT IGNORE INTO {$sTable} (user_id) VALUES (?d)", $iUserId);
        }
        return (bool)$this->oDb->query("DELETE FROM {$sTable} WHERE user_id = ?d", $iUserId);
    }

    public function ActivateUser(int $iUserId): bool
    {
        $sTable = Config::Get('db.table.user');
        return (bool)$this->oDb->query(
            "UPDATE {$sTable} SET user_activate = 1, user_activate_key = NULL, user_date_activate = NOW() WHERE user_id = ?d",
            $iUserId
        );
    }

    public function UpdateUserLogin(int $iUserId, string $sLogin): bool
    {
        $sTable = Config::Get('db.table.user');
        return (bool)$this->oDb->query("UPDATE {$sTable} SET user_login = ? WHERE user_id = ?d", $sLogin, $iUserId);
    }

    public function GetUserVoteStat($iUserId): array
    {
        $aResult = array(
            'cnt_topics_m' => 0, 'cnt_topics_p' => 0, 'sum_topics_m' => 0.0, 'sum_topics_p' => 0.0,
            'cnt_users_m' => 0, 'cnt_users_p' => 0, 'sum_users_m' => 0.0, 'sum_users_p' => 0.0,
            'cnt_comments_m' => 0, 'cnt_comments_p' => 0, 'sum_comments_m' => 0.0, 'sum_comments_p' => 0.0,
        );
        $sTable = Config::Get('db.table.vote');
        $sql = "SELECT
                SUM(CASE WHEN vote_value < 0 AND target_type = 'topic' THEN 1 ELSE 0 END) AS cnt_topics_m,
                SUM(CASE WHEN vote_value > 0 AND target_type = 'topic' THEN 1 ELSE 0 END) AS cnt_topics_p,
                SUM(CASE WHEN vote_value < 0 AND target_type = 'topic' THEN vote_value ELSE 0 END) AS sum_topics_m,
                SUM(CASE WHEN vote_value > 0 AND target_type = 'topic' THEN vote_value ELSE 0 END) AS sum_topics_p,
                SUM(CASE WHEN vote_value < 0 AND target_type = 'user' THEN 1 ELSE 0 END) AS cnt_users_m,
                SUM(CASE WHEN vote_value > 0 AND target_type = 'user' THEN 1 ELSE 0 END) AS cnt_users_p,
                SUM(CASE WHEN vote_value < 0 AND target_type = 'user' THEN vote_value ELSE 0 END) AS sum_users_m,
                SUM(CASE WHEN vote_value > 0 AND target_type = 'user' THEN vote_value ELSE 0 END) AS sum_users_p,
                SUM(CASE WHEN vote_value < 0 AND target_type = 'comment' THEN 1 ELSE 0 END) AS cnt_comments_m,
                SUM(CASE WHEN vote_value > 0 AND target_type = 'comment' THEN 1 ELSE 0 END) AS cnt_comments_p,
                SUM(CASE WHEN vote_value < 0 AND target_type = 'comment' THEN vote_value ELSE 0 END) AS sum_comments_m,
                SUM(CASE WHEN vote_value > 0 AND target_type = 'comment' THEN vote_value ELSE 0 END) AS sum_comments_p
            FROM {$sTable}
            WHERE user_voter_id = ?d";
        $aRow = $this->oDb->selectRow($sql, $iUserId);
        if (is_array($aRow)) {
            foreach (array('cnt_topics_m', 'cnt_topics_p', 'cnt_users_m', 'cnt_users_p', 'cnt_comments_m', 'cnt_comments_p') as $sKey) {
                $aResult[$sKey] = (int)($aRow[$sKey] ?? 0);
            }
            foreach (array('sum_topics_m', 'sum_topics_p', 'sum_users_m', 'sum_users_p', 'sum_comments_m', 'sum_comments_p') as $sKey) {
                $aResult[$sKey] = round((float)($aRow[$sKey] ?? 0), 3);
            }
        }
        return $aResult;
    }

    public function GetVotedByUserId($iUserId, int $iLimit = 100): array
    {
        $sVote = Config::Get('db.table.vote');
        $sTopic = Config::Get('db.table.topic');
        $sBlog = Config::Get('db.table.blog');
        $sComment = Config::Get('db.table.comment');
        $sUser = Config::Get('db.table.user');

        $aResult = array();
        $aResult['topics'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value, t.topic_title AS title, u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sTopic} t ON t.topic_id = v.target_id
             LEFT JOIN {$sUser} u ON u.user_id = t.user_id
             WHERE v.target_type = 'topic' AND v.user_voter_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        $aResult['blogs'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value, b.blog_title AS title, u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sBlog} b ON b.blog_id = v.target_id
             LEFT JOIN {$sUser} u ON u.user_id = b.user_owner_id
             WHERE v.target_type = 'blog' AND v.user_voter_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        $aResult['comments'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value,
                    IF(LENGTH(c.comment_text) > 200, CONCAT(LEFT(c.comment_text, 197), '...'), c.comment_text) AS title,
                    u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sComment} c ON c.comment_id = v.target_id AND c.target_type = 'topic'
             LEFT JOIN {$sUser} u ON u.user_id = c.user_id
             WHERE v.target_type = 'comment' AND v.user_voter_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        $aResult['users'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value, u.user_profile_name AS title, u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sUser} u ON u.user_id = v.target_id
             WHERE v.target_type = 'user' AND v.user_voter_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        return $aResult;
    }

    public function GetVotesForUserId($iUserId, int $iLimit = 100): array
    {
        $sVote = Config::Get('db.table.vote');
        $sTopic = Config::Get('db.table.topic');
        $sBlog = Config::Get('db.table.blog');
        $sComment = Config::Get('db.table.comment');
        $sUser = Config::Get('db.table.user');

        $aResult = array();
        $aResult['topics'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value, t.topic_title AS title, u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sTopic} t ON t.topic_id = v.target_id
             LEFT JOIN {$sUser} u ON u.user_id = v.user_voter_id
             WHERE v.target_type = 'topic' AND t.user_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        $aResult['blogs'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value, b.blog_title AS title, u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sBlog} b ON b.blog_id = v.target_id
             LEFT JOIN {$sUser} u ON u.user_id = v.user_voter_id
             WHERE v.target_type = 'blog' AND b.user_owner_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        $aResult['comments'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value,
                    IF(LENGTH(c.comment_text) > 200, CONCAT(LEFT(c.comment_text, 197), '...'), c.comment_text) AS title,
                    u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sComment} c ON c.comment_id = v.target_id AND c.target_type = 'topic'
             LEFT JOIN {$sUser} u ON u.user_id = v.user_voter_id
             WHERE v.target_type = 'comment' AND c.user_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        $aResult['users'] = $this->oDb->select(
            "SELECT v.target_id, v.target_type, v.vote_value, u2.user_profile_name AS title, u.user_login, v.vote_date
             FROM {$sVote} v
             LEFT JOIN {$sUser} u ON u.user_id = v.user_voter_id
             LEFT JOIN {$sUser} u2 ON u2.user_id = v.target_id
             WHERE v.target_type = 'user' AND v.target_id = ?d
             ORDER BY v.vote_date DESC LIMIT ?d",
            $iUserId, $iLimit
        ) ?: array();
        return $aResult;
    }

    public function GetUserTopicIds(int $iUserId): array
    {
        $sTable = Config::Get('db.table.topic');
        $aRows = $this->oDb->select("SELECT topic_id FROM {$sTable} WHERE user_id = ?d", $iUserId) ?: array();
        $aResult = array();
        foreach ($aRows as $aRow) {
            $aResult[] = (int)$aRow['topic_id'];
        }
        return $aResult;
    }

    public function DeleteUserComments(int $iUserId): array
    {
        $sComment = Config::Get('db.table.comment');
        $sTopic = Config::Get('db.table.topic');
        $sTalk = Config::Get('db.table.talk');

        $aTargets = array();
        $aDeletedTopicCommentIds = array();
        while (true) {
            $aComments = $this->oDb->select(
                "SELECT comment_id, comment_pid, target_type, target_id FROM {$sComment} WHERE user_id = ?d LIMIT 100",
                $iUserId
            );
            if (!$aComments) {
                break;
            }
            foreach ($aComments as $aComment) {
                $this->oDb->query(
                    "UPDATE {$sComment} SET comment_pid = ?d WHERE comment_pid = ?d",
                    (int)$aComment['comment_pid'],
                    (int)$aComment['comment_id']
                );
                $this->oDb->query("DELETE FROM {$sComment} WHERE comment_id = ?d", (int)$aComment['comment_id']);
                if (($aComment['target_type'] ?? '') === 'topic') {
                    $aDeletedTopicCommentIds[] = (int)$aComment['comment_id'];
                }
                $aTargets[$aComment['target_type'] . '_' . $aComment['target_id']] = $aComment;
            }
        }
        foreach ($aTargets as $aTarget) {
            if ($aTarget['target_type'] === 'topic') {
                $this->oDb->query(
                    "UPDATE {$sTopic} SET topic_count_comment = (SELECT COUNT(*) FROM {$sComment} c WHERE c.target_type = 'topic' AND c.target_id = ?d) WHERE topic_id = ?d",
                    (int)$aTarget['target_id'],
                    (int)$aTarget['target_id']
                );
            } else {
                $this->oDb->query(
                    "UPDATE {$sTalk} SET talk_count_comment = (SELECT COUNT(*) FROM {$sComment} c WHERE c.target_type = 'talk' AND c.target_id = ?d) WHERE talk_id = ?d",
                    (int)$aTarget['target_id'],
                    (int)$aTarget['target_id']
                );
            }
        }
        return $aDeletedTopicCommentIds;
    }

    public function DeleteUserResidualData(int $iUserId): bool
    {
        $sSession = Config::Get('db.table.session');
        $sBan = Config::Get('db.table.adminban');
        $sAdmin = Config::Get('db.table.user_administrator');
        $sVote = Config::Get('db.table.vote');
        $sBlogUser = Config::Get('db.table.blog_user');
        $sTalkUser = Config::Get('db.table.talk_user');
        $sFieldValue = Config::Get('db.table.user_field_value');
        $sUser = Config::Get('db.table.user');

        $this->oDb->query("DELETE FROM {$sSession} WHERE user_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sBan} WHERE user_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sAdmin} WHERE user_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sVote} WHERE user_voter_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sBlogUser} WHERE user_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sTalkUser} WHERE user_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sFieldValue} WHERE user_id = ?d", $iUserId);
        $this->oDb->query("DELETE FROM {$sUser} WHERE user_id = ?d", $iUserId);
        return true;
    }

    public function AdminBanLogAdd(int $iUserId, string $sAction, string $sComment = ''): void
    {
        // Reserved for future audit log.
    }

    public function GetBlogTypes(bool $bNonEmpty = true): array
    {
        $sBlog = Config::Get('db.table.blog');
        $sTopic = Config::Get('db.table.topic');
        if ($bNonEmpty) {
            $sql = "SELECT b.blog_type, COUNT(*) AS blog_cnt
                    FROM {$sBlog} b
                    WHERE EXISTS (
                        SELECT 1 FROM {$sTopic} t
                        WHERE t.blog_id = b.blog_id AND t.topic_publish = 1
                    )
                    GROUP BY b.blog_type
                    ORDER BY b.blog_type";
        } else {
            $sql = "SELECT blog_type, COUNT(*) AS blog_cnt FROM {$sBlog} GROUP BY blog_type ORDER BY blog_type";
        }
        $aRows = $this->oDb->select($sql);
        return is_array($aRows) ? $aRows : array();
    }

    public function GetBlogsAdmin(&$iCount, string $sType, bool $bNonEmpty, string $sSortKey, string $sSortDir, int $iPage, int $iPerPage): array
    {
        $sBlog = Config::Get('db.table.blog');
        $sUser = Config::Get('db.table.user');
        $sTopic = Config::Get('db.table.topic');

        $aWhere = array('1=1');
        $aArgs = array();
        if ($sType !== '' && $sType !== 'all') {
            $aWhere[] = 'b.blog_type = ?';
            $aArgs[] = $sType;
        }
        if ($bNonEmpty) {
            $aWhere[] = "EXISTS (SELECT 1 FROM {$sTopic} tne WHERE tne.blog_id = b.blog_id AND tne.topic_publish = 1)";
        }
        $sWhere = implode(' AND ', $aWhere);

        $iCount = (int)$this->oDb->selectCell(
            "SELECT COUNT(*) FROM {$sBlog} b WHERE {$sWhere}",
            ...$aArgs
        );

        $aSortMap = array(
            'id' => 'b.blog_id',
            'title' => 'b.blog_title',
            'owner' => 'u.user_login',
            'last_post' => 't.blog_last_topic_date',
            'type' => 'b.blog_type',
            'users' => 'b.blog_count_user',
            'votes' => 'b.blog_count_vote',
            'rating' => 'b.blog_rating',
            'topics' => 't.blog_topic_count',
        );
        $sOrderExpr = $aSortMap[$sSortKey] ?? 't.blog_last_topic_date';
        $sOrderDir = strtolower($sSortDir) === 'asc' ? 'ASC' : 'DESC';

        $sql = "SELECT b.blog_id, b.blog_title, b.blog_url, b.blog_type,
                       b.blog_rating, b.blog_count_vote, b.blog_count_user,
                       COALESCE(t.blog_topic_count, 0) AS blog_topic_count,
                       t.blog_last_topic_date,
                       b.user_owner_id, u.user_login
                FROM {$sBlog} b
                LEFT JOIN {$sUser} u ON u.user_id = b.user_owner_id
                LEFT JOIN (
                    SELECT blog_id, COUNT(*) AS blog_topic_count, MAX(topic_date_add) AS blog_last_topic_date
                    FROM {$sTopic}
                    WHERE topic_publish = 1
                    GROUP BY blog_id
                ) t ON t.blog_id = b.blog_id
                WHERE {$sWhere}
                ORDER BY {$sOrderExpr} {$sOrderDir}, b.blog_id DESC
                LIMIT ?d, ?d";
        $aDataArgs = $aArgs;
        $aDataArgs[] = ($iPage - 1) * $iPerPage;
        $aDataArgs[] = $iPerPage;
        $aRows = $this->oDb->select($sql, ...$aDataArgs);
        return is_array($aRows) ? $aRows : array();
    }

    public function GetInvitesAdmin(&$iCount, array $aFilter, string $sSortKey, string $sSortDir, int $iPage, int $iPerPage): array
    {
        $sInvite = Config::Get('db.table.invite');
        $sUser = Config::Get('db.table.user');
        $aWhere = array('1=1');
        $aArgs = array();
        if (isset($aFilter['used']) && $aFilter['used'] !== '') {
            $aWhere[] = 'i.invite_used = ?d';
            $aArgs[] = (int)$aFilter['used'];
        }
        if (!empty($aFilter['code'])) {
            $aWhere[] = 'i.invite_code LIKE ?';
            $aArgs[] = '%' . $aFilter['code'] . '%';
        }
        if (!empty($aFilter['from'])) {
            $aWhere[] = 'uf.user_login LIKE ?';
            $aArgs[] = '%' . $aFilter['from'] . '%';
        }
        if (!empty($aFilter['to'])) {
            $aWhere[] = 'ut.user_login LIKE ?';
            $aArgs[] = '%' . $aFilter['to'] . '%';
        }
        $aSortMap = array(
            'id' => 'i.invite_id',
            'code' => 'i.invite_code',
            'from' => 'uf.user_login',
            'date_add' => 'i.invite_date_add',
            'to' => 'ut.user_login',
            'date_used' => 'i.invite_date_used',
        );
        $sOrderExpr = $aSortMap[$sSortKey] ?? 'i.invite_id';
        $sOrderDir = strtolower($sSortDir) === 'asc' ? 'ASC' : 'DESC';
        $sWhere = implode(' AND ', $aWhere);
        $sql = "SELECT i.invite_id, i.invite_code, i.user_from_id, i.user_to_id, i.invite_date_add,
                       i.invite_date_used, i.invite_used,
                       uf.user_login AS from_login, ut.user_login AS to_login
                FROM {$sInvite} i
                LEFT JOIN {$sUser} uf ON uf.user_id = i.user_from_id
                LEFT JOIN {$sUser} ut ON ut.user_id = i.user_to_id
                WHERE {$sWhere}
                ORDER BY {$sOrderExpr} {$sOrderDir}, i.invite_id DESC
                LIMIT ?d, ?d";
        $aArgs[] = ($iPage - 1) * $iPerPage;
        $aArgs[] = $iPerPage;
        $aRows = $this->oDb->selectPage($iCount, $sql, ...$aArgs);
        return is_array($aRows) ? $aRows : array();
    }

    public function DeleteInvites(array $aIds): int
    {
        $aIds = array_values(array_filter(array_map('intval', $aIds)));
        if (!$aIds) {
            return 0;
        }
        $sInvite = Config::Get('db.table.invite');
        $aRows = $this->oDb->select(
            "SELECT invite_id FROM {$sInvite} WHERE invite_id IN (?a) AND invite_used = 0",
            $aIds
        );
        $iCount = is_array($aRows) ? count($aRows) : 0;
        if ($iCount > 0) {
            $this->oDb->query("DELETE FROM {$sInvite} WHERE invite_id IN (?a) AND invite_used = 0", $aIds);
        }
        return $iCount;
    }
}
