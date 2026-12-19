<?php

namespace Imaginaria\Module\Searchd;

use Arris\Toolkit\SphinxQL\FoolzWrapper;
use Foolz\SphinxQL\Drivers\ConnectionInterface;
use Foolz\SphinxQL\SphinxQL;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Throwable;

/**
 * Модуль полнотекстового поиска Manticore/Searchd.
 *
 * Поиск и подсветка выполняются через Foolz SphinxQL wrapper,
 * инкрементальное обновление RT-индексов — через REPLACE/DELETE.
 */
class Searchd extends Module
{
    /**
     * @var Mapper\Searchd
     */
    protected $oMapper;

    protected ?ConnectionInterface $oConnection = null;
    protected ?SphinxQL $oSphinx = null;

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    /**
     * Возвращает соединение с Manticore (создаётся лениво).
     */
    protected function GetConnection(): ConnectionInterface
    {
        if ($this->oConnection === null) {
            $this->oConnection = Client::CreateConnection();
        }
        return $this->oConnection;
    }

    /**
     * Возвращает SphinxQL query builder поверх соединения модуля.
     */
    protected function GetSphinx(): SphinxQL
    {
        if ($this->oSphinx === null) {
            $this->oSphinx = FoolzWrapper::getInstance($this->GetConnection());
        }
        return $this->oSphinx;
    }

    /**
     * Сбрасывает соединение после ошибки.
     */
    protected function ResetConnection(): void
    {
        $this->oConnection = null;
        $this->oSphinx = null;
    }

    protected function LogError(string $sContext, Throwable $e): void
    {
        error_log('[searchd] ' . $sContext . ': ' . $e->getMessage());
        $this->ResetConnection();
    }

    /**
     * Поля, по которым идёт MATCH для типа сущности.
     */
    protected function GetMatchFields(string $sObjType): array
    {
        if ($sObjType === 'topics') {
            return array('topic_title', 'topic_text');
        }
        if ($sObjType === 'comments') {
            return array('comment_text');
        }
        return array();
    }

    protected function GetOrderField(string $sObjType): string
    {
        return $sObjType === 'comments' ? 'comment_date' : 'topic_date_add';
    }

    /**
     * Выражение SELECT с highlight() для FindContent.
     */
    protected function GetFindExpression(string $sObjType): string
    {
        if ($sObjType === 'comments') {
            return implode(', ', array(
                'id',
                'comment_id',
                'comment_date',
                "highlight({before_match='<span class=\"searched-item\">', after_match='</span>', around=8}, 'comment_text') AS comment_text",
                'user_login',
                'user_profile_avatar',
                'nice_url',
                'yearmonthday(comment_date) AS comment_date_ymd',
            ));
        }

        return implode(', ', array(
            'id',
            'topic_date_add',
            'topic_publish',
            'tag',
            'nice_url',
            "highlight({before_match='<span class=\"searched-item\">', after_match='</span>', around=8}, 'topic_title') AS topic_title",
            "highlight({before_match='<span class=\"searched-item\">', after_match='</span>', around=8}, 'topic_text') AS topic_text",
            'user_login',
            'yearmonthday(topic_date_add) AS topic_date_ymd',
        ));
    }

    protected function ApplyFilters(SphinxQL $oQuery, $aExtraFilters): void
    {
        if (!is_array($aExtraFilters) || empty($aExtraFilters)) {
            return;
        }
        foreach ($aExtraFilters as $sAttribName => $mAttribValue) {
            $oQuery->where($sAttribName, '=', $mAttribValue);
        }
    }

    /**
     * Количество результатов по типу.
     *
     * @param string $sTerms
     * @param string $sObjType
     * @param array|null $aExtraFilters
     * @return int
     */
    public function GetNumResultsByType($sTerms, $sObjType = 'topics', $aExtraFilters = array())
    {
        try {
            $oQuery = $this->GetSphinx()
                ->select(SphinxQL::expr('count(*) AS count'))
                ->from(Client::GetIndexName($sObjType))
                ->match($this->GetMatchFields($sObjType), (string)$sTerms);
            $this->ApplyFilters($oQuery, $aExtraFilters);

            $aResult = $oQuery->execute()->fetchAssoc();
            return empty($aResult) ? 0 : (int)$aResult['count'];
        } catch (Throwable $e) {
            $this->LogError('count ' . $sObjType, $e);
            return 0;
        }
    }

    /**
     * Поиск с подсветкой и постраничной выборкой.
     *
     * @param string $sTerms
     * @param string $sObjType
     * @param int $iOffset
     * @param int $iLimit
     * @param array|null $aExtraFilters
     * @return array|false
     */
    public function FindContent($sTerms, $sObjType, $iOffset = 0, $iLimit = 1, $aExtraFilters = array())
    {
        try {
            $oQuery = $this->GetSphinx()
                ->select(SphinxQL::expr($this->GetFindExpression($sObjType)))
                ->from(Client::GetIndexName($sObjType))
                ->offset((int)$iOffset)
                ->orderBy($this->GetOrderField($sObjType), 'DESC')
                ->match($this->GetMatchFields($sObjType), (string)$sTerms)
                ->limit((int)$iLimit);
            $this->ApplyFilters($oQuery, $aExtraFilters);

            $oResult = $oQuery->execute();
            $aDataset = array();
            while ($aRow = $oResult->fetchAssoc()) {
                if ($sObjType === 'topics') {
                    $iDateAdd = (int)$aRow['topic_date_add'];
                    $aRow['cdate'] = date('H:i / d.m.Y', $iDateAdd);
                    $aRow['cdate_time'] = date('H:i', $iDateAdd);
                    $aRow['cdate_date'] = date('d.m.Y', $iDateAdd);
                } elseif ($sObjType === 'comments') {
                    $iDate = (int)$aRow['comment_date'];
                    $aRow['cdate'] = date('d M Y H:i', $iDate);
                    $aRow['cdate_time'] = date('H:i', $iDate);
                    $aRow['cdate_date'] = date('d.m.Y', $iDate);
                }
                $aDataset[$aRow['id']] = $aRow;
            }

            return array(
                'total_found' => $this->GetMetaTotalFound(count($aDataset)),
                'matches' => $aDataset,
            );
        } catch (Throwable $e) {
            $this->LogError('find ' . $sObjType, $e);
            return false;
        }
    }

    /**
     * Читает total_found из SHOW META последнего запроса.
     */
    protected function GetMetaTotalFound(int $iFallback): int
    {
        try {
            $aMeta = FoolzWrapper::showMeta($this->GetConnection());
            foreach ($aMeta as $aRow) {
                $sName = $aRow['Variable_name'] ?? ($aRow['Variable'] ?? '');
                if ($sName === 'total_found') {
                    return (int)($aRow['Value'] ?? $iFallback);
                }
            }
        } catch (Throwable $e) {
            error_log('[searchd] show meta: ' . $e->getMessage());
        }
        return $iFallback;
    }

    /* ---------------------------------------------------------------------
     * Инкрементальное обновление RT-индексов
     * ------------------------------------------------------------------- */

    /**
     * Обновляет строку топика в topicsIndex.
     */
    public function UpdateTopicIndex($iTopicId): bool
    {
        $iTopicId = (int)$iTopicId;
        if ($iTopicId <= 0) {
            return false;
        }
        try {
            $aRow = $this->oMapper->GetTopicIndexRow($iTopicId);
            if (!$aRow) {
                return $this->DeleteTopicIndex($iTopicId);
            }
            if (empty($aRow['tag'])) {
                unset($aRow['tag']);
            }
            $this->GetSphinx()
                ->replace()
                ->into(Client::GetIndexName('topics'))
                ->set($aRow)
                ->execute();
            return true;
        } catch (Throwable $e) {
            $this->LogError('update topic ' . $iTopicId, $e);
            return false;
        }
    }

    /**
     * Удаляет топик из topicsIndex.
     */
    public function DeleteTopicIndex($iTopicId): bool
    {
        $iTopicId = (int)$iTopicId;
        if ($iTopicId <= 0) {
            return false;
        }
        try {
            $this->GetSphinx()
                ->delete()
                ->from(Client::GetIndexName('topics'))
                ->where('id', '=', $iTopicId)
                ->execute();
            return true;
        } catch (Throwable $e) {
            $this->LogError('delete topic ' . $iTopicId, $e);
            return false;
        }
    }

    /**
     * Обновляет строку комментария в commentsIndex.
     * Комментарии не к топикам и к скрытым топикам из индекса удаляются.
     */
    public function UpdateCommentIndex($iCommentId): bool
    {
        $iCommentId = (int)$iCommentId;
        if ($iCommentId <= 0) {
            return false;
        }
        try {
            $aRow = $this->oMapper->GetCommentIndexRow($iCommentId);
            if (!$aRow) {
                return $this->DeleteCommentsByIds(array($iCommentId));
            }
            $this->GetSphinx()
                ->replace()
                ->into(Client::GetIndexName('comments'))
                ->set($aRow)
                ->execute();
            return true;
        } catch (Throwable $e) {
            $this->LogError('update comment ' . $iCommentId, $e);
            return false;
        }
    }

    /**
     * Удаляет комментарии из commentsIndex по списку ID.
     */
    public function DeleteCommentsByIds(array $aCommentIds): bool
    {
        $aIds = array_values(array_unique(array_filter(array_map('intval', $aCommentIds))));
        if (empty($aIds)) {
            return true;
        }
        try {
            $oQuery = $this->GetSphinx()
                ->delete()
                ->from(Client::GetIndexName('comments'));
            if (count($aIds) === 1) {
                $oQuery->where('id', '=', $aIds[0]);
            } else {
                $oQuery->where('id', 'IN', $aIds);
            }
            $oQuery->execute();
            return true;
        } catch (Throwable $e) {
            $this->LogError('delete comments ' . implode(',', $aIds), $e);
            return false;
        }
    }

    /**
     * Синхронизирует комментарии топика с commentsIndex:
     * для опубликованного топика переиндексирует их, для скрытого — удаляет.
     */
    public function SyncTopicComments($iTopicId): bool
    {
        $iTopicId = (int)$iTopicId;
        if ($iTopicId <= 0) {
            return false;
        }
        try {
            $aTopic = $this->oMapper->GetTopicIndexRow($iTopicId);
            if (!$aTopic || (int)$aTopic['topic_publish'] !== 1) {
                return $this->DeleteCommentsByIds($this->oMapper->GetCommentIdsByTopicId($iTopicId));
            }

            $aRows = $this->oMapper->GetCommentIndexRowsByTopicId($iTopicId);
            if (empty($aRows)) {
                return true;
            }
            foreach ($aRows as $aRow) {
                $this->GetSphinx()
                    ->replace()
                    ->into(Client::GetIndexName('comments'))
                    ->set($aRow)
                    ->execute();
            }
            return true;
        } catch (Throwable $e) {
            $this->LogError('sync topic comments ' . $iTopicId, $e);
            return false;
        }
    }
}
