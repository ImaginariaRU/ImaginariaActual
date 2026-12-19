<?php

namespace Imaginaria\Module\Searchd\Mapper;

use Imaginaria\Config;
use Imaginaria\Core\Mapper;

/**
 * Маппер данных для RT-индексов Manticore.
 */
class Searchd extends Mapper
{
    /**
     * Строка топика для RT-индекса topicsIndex.
     */
    public function GetTopicIndexRow(int $iTopicId): ?array
    {
        $sTopic = Config::Get('db.table.topic');
        $sTopicContent = Config::Get('db.table.topic_content');
        $sUser = Config::Get('db.table.user');
        $sNiceUrl = Config::Get('module.topic.slug.table');

        $sql = "SELECT
                    t.topic_id AS id,
                    t.topic_title,
                    tc.topic_text,
                    u.user_login,
                    UNIX_TIMESTAMP(t.topic_date_add) AS topic_date_add,
                    t.topic_publish,
                    COALESCE(nt.title_lat, '') AS nice_url
                FROM {$sTopic} t
                INNER JOIN {$sTopicContent} tc ON tc.topic_id = t.topic_id
                INNER JOIN {$sUser} u ON u.user_id = t.user_id
                LEFT JOIN {$sNiceUrl} nt ON nt.id = t.topic_id
                WHERE t.topic_id = ?d";
        $aRow = $this->oDb->selectRow($sql, $iTopicId);
        if (!$aRow) {
            return null;
        }

        return array(
            'id' => (int)$aRow['id'],
            'topic_title' => (string)$aRow['topic_title'],
            'topic_text' => (string)$aRow['topic_text'],
            'user_login' => (string)$aRow['user_login'],
            'topic_date_add' => (int)$aRow['topic_date_add'],
            'topic_publish' => (int)$aRow['topic_publish'],
            'nice_url' => (string)$aRow['nice_url'],
            'tag' => $this->GetTopicTagIds($iTopicId),
        );
    }

    /**
     * Список ID тегов топика для MVA-атрибута tag.
     */
    public function GetTopicTagIds(int $iTopicId): array
    {
        $sTopicTag = Config::Get('db.table.topic_tag');
        $aRows = $this->oDb->select(
            "SELECT topic_tag_id FROM {$sTopicTag} WHERE topic_id = ?d ORDER BY topic_tag_id",
            $iTopicId
        );
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[] = (int)$aRow['topic_tag_id'];
            }
        }
        return $aResult;
    }

    /**
     * Строка комментария для RT-индекса commentsIndex.
     * Возвращает null для комментариев не к топикам и к неопубликованным топикам.
     */
    public function GetCommentIndexRow(int $iCommentId): ?array
    {
        $sComment = Config::Get('db.table.comment');
        $sTopic = Config::Get('db.table.topic');
        $sUser = Config::Get('db.table.user');
        $sNiceUrl = Config::Get('module.topic.slug.table');

        $sql = "SELECT
                    c.comment_id AS id,
                    c.comment_id,
                    c.comment_text,
                    c.comment_delete,
                    UNIX_TIMESTAMP(c.comment_date) AS comment_date,
                    u.user_login,
                    COALESCE(u.user_profile_avatar, '') AS user_profile_avatar,
                    COALESCE(nt.title_lat, '') AS nice_url
                FROM {$sComment} c
                INNER JOIN {$sTopic} t ON t.topic_id = c.target_id
                INNER JOIN {$sUser} u ON u.user_id = c.user_id
                LEFT JOIN {$sNiceUrl} nt ON nt.id = c.target_id
                WHERE c.comment_id = ?d
                    AND c.target_type = 'topic'
                    AND t.topic_publish = 1";
        $aRow = $this->oDb->selectRow($sql, $iCommentId);
        if (!$aRow) {
            return null;
        }

        return $this->NormalizeCommentRow($aRow);
    }

    /**
     * Строки комментариев топика для RT-индекса commentsIndex.
     */
    public function GetCommentIndexRowsByTopicId(int $iTopicId): array
    {
        $sComment = Config::Get('db.table.comment');
        $sTopic = Config::Get('db.table.topic');
        $sUser = Config::Get('db.table.user');
        $sNiceUrl = Config::Get('module.topic.slug.table');

        $sql = "SELECT
                    c.comment_id AS id,
                    c.comment_id,
                    c.comment_text,
                    c.comment_delete,
                    UNIX_TIMESTAMP(c.comment_date) AS comment_date,
                    u.user_login,
                    COALESCE(u.user_profile_avatar, '') AS user_profile_avatar,
                    COALESCE(nt.title_lat, '') AS nice_url
                FROM {$sComment} c
                INNER JOIN {$sTopic} t ON t.topic_id = c.target_id
                INNER JOIN {$sUser} u ON u.user_id = c.user_id
                LEFT JOIN {$sNiceUrl} nt ON nt.id = c.target_id
                WHERE c.target_type = 'topic'
                    AND c.target_id = ?d
                    AND t.topic_publish = 1
                ORDER BY c.comment_id";
        $aRows = $this->oDb->select($sql, $iTopicId);
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[] = $this->NormalizeCommentRow($aRow);
            }
        }
        return $aResult;
    }

    /**
     * Все ID комментариев топика (независимо от publish/delete).
     */
    public function GetCommentIdsByTopicId(int $iTopicId): array
    {
        $sComment = Config::Get('db.table.comment');
        $aRows = $this->oDb->select(
            "SELECT comment_id FROM {$sComment}
             WHERE target_type = 'topic' AND target_id = ?d",
            $iTopicId
        );
        $aResult = array();
        if (is_array($aRows)) {
            foreach ($aRows as $aRow) {
                $aResult[] = (int)$aRow['comment_id'];
            }
        }
        return $aResult;
    }

    /**
     * Нормализует строку комментария для REPLACE в RT-индекс.
     */
    protected function NormalizeCommentRow(array $aRow): array
    {
        return array(
            'id' => (int)$aRow['id'],
            'comment_id' => (int)$aRow['comment_id'],
            'comment_text' => (string)$aRow['comment_text'],
            'comment_delete' => (int)$aRow['comment_delete'],
            'comment_date' => (int)$aRow['comment_date'],
            'user_login' => (string)$aRow['user_login'],
            'user_profile_avatar' => (string)$aRow['user_profile_avatar'],
            'nice_url' => (string)$aRow['nice_url'],
        );
    }
}
