<?php

namespace Imaginaria\Action;

use Imaginaria\Config;
use Imaginaria\Core\Action;
use Imaginaria\Core\Router;
use Imaginaria\Lang;
use Imaginaria\Message;
use Imaginaria\Module\Topic\Slug;

/**
 * Поиск по сайту через Manticore/Searchd.
 */
class Search extends Action
{
    const DEFAULT_LIMIT = 100;
    const MAX_LIMIT = 500;

    /**
     * Инициализация
     */
    public function Init()
    {
        $this->SetDefaultEvent('index');
        $this->Viewer()->AddHtmlTitle(Lang::get('search'));
    }

    /**
     * Страница поиска: форма и результаты (посты и/или комментарии).
     */
    public function EventIndex()
    {
        $sQuery = trim((string)getRequestStr('q', '', 'get'));
        $iLimit = (int)getRequestStr('limit', (string)self::DEFAULT_LIMIT, 'get');
        if ($iLimit <= 0) {
            $iLimit = self::DEFAULT_LIMIT;
        }
        $iLimit = min($iLimit, self::MAX_LIMIT);

        $bInTopics = getRequestStr('in_topics', '', 'get') !== '';
        $bInComments = getRequestStr('in_comments', '', 'get') !== '';

        $bSearched = false;
        $bSearchError = false;
        $aTopics = array();
        $aComments = array();

        if ($sQuery !== '') {
            if (!$bInTopics && !$bInComments) {
                $bInTopics = true;
            }
            $bSearched = true;

            if ($bInTopics) {
                $aResult = $this->Searchd()->FindContent(
                    $sQuery,
                    'topics',
                    0,
                    $iLimit,
                    array('topic_publish' => 1)
                );
                if (false === $aResult) {
                    $bSearchError = true;
                } else {
                    $aTopics = $this->PrepareTopicResults((array)($aResult['matches'] ?? array()));
                }
            }

            if ($bInComments) {
                $aResult = $this->Searchd()->FindContent(
                    $sQuery,
                    'comments',
                    0,
                    $iLimit,
                    array('comment_delete' => 0)
                );
                if (false === $aResult) {
                    $bSearchError = true;
                } else {
                    $aComments = $this->PrepareCommentResults((array)($aResult['matches'] ?? array()));
                }
            }

            if ($bSearchError) {
                Message::AddError(Lang::get('system_error'));
                $bSearched = false;
            }
        }

        $this->Viewer()->Assign('sQuery', $sQuery);
        $this->Viewer()->Assign('iLimit', $iLimit);
        $this->Viewer()->Assign('bInTopics', $bInTopics);
        $this->Viewer()->Assign('bInComments', $bInComments);
        $this->Viewer()->Assign('bSearched', $bSearched);
        $this->Viewer()->Assign('aSearchTopics', $aTopics);
        $this->Viewer()->Assign('aSearchComments', $aComments);
        $this->Viewer()->Assign('iSearchTopicsCount', count($aTopics));
        $this->Viewer()->Assign('iSearchCommentsCount', count($aComments));
        if ($sQuery !== '') {
            $this->Viewer()->AddHtmlTitle($sQuery);
        }
        $this->SetTemplate('search/index.tpl');
    }

    /**
     * Обработка стандарта для браузеров Open Search
     */
    public function EventOpenSearch()
    {
        Router::SetIsShowStats(false);
        $this->Viewer()->Assign('sAdminMail', Config::Get('sys.mail.from_email'));
    }

    /**
     * Совместимость со старыми ссылками /search/topics/.
     */
    public function EventTopics()
    {
        $this->RedirectLegacySearch('topics');
    }

    /**
     * Совместимость со старыми ссылками /search/comments/.
     */
    public function EventComments()
    {
        $this->RedirectLegacySearch('comments');
    }

    protected function RedirectLegacySearch(string $sType): void
    {
        $aQuery = array();
        $sQuery = trim((string)getRequestStr('q', '', 'get'));
        if ($sQuery !== '') {
            $aQuery['q'] = $sQuery;
        }
        $iLimit = (int)getRequestStr('limit', '0', 'get');
        if ($iLimit > 0) {
            $aQuery['limit'] = min($iLimit, self::MAX_LIMIT);
        }
        if ($sType === 'comments') {
            $aQuery['in_comments'] = '1';
        } else {
            $aQuery['in_topics'] = '1';
        }
        Router::Location(Router::GetPath('search') . '?' . http_build_query($aQuery));
    }

    /**
     * Подготовка результатов по постам.
     */
    protected function PrepareTopicResults(array $aMatches): array
    {
        $aResult = array();
        foreach ($aMatches as $aRow) {
            $aRow['topic_title_html'] = $this->FormatHighlightSnippet((string)($aRow['topic_title'] ?? ''));
            $aRow['topic_text_html'] = $this->FormatHighlightSnippet((string)($aRow['topic_text'] ?? ''));
            $aRow['topic_url'] = $this->BuildTopicUrl((string)($aRow['nice_url'] ?? ''));
            $aResult[] = $aRow;
        }
        return $aResult;
    }

    /**
     * Подготовка результатов по комментариям.
     */
    protected function PrepareCommentResults(array $aMatches): array
    {
        $aResult = array();
        foreach ($aMatches as $aRow) {
            $aRow['comment_text_html'] = $this->FormatHighlightSnippet((string)($aRow['comment_text'] ?? ''));
            $sTopicUrl = $this->BuildTopicUrl((string)($aRow['nice_url'] ?? ''));
            $iCommentId = (int)($aRow['id'] ?? ($aRow['comment_id'] ?? 0));
            $aRow['comment_url'] = ($sTopicUrl !== '' && $iCommentId > 0)
                ? $sTopicUrl . '#comment' . $iCommentId
                : '';
            $aResult[] = $aRow;
        }
        return $aResult;
    }

    protected function BuildTopicUrl(string $sNiceUrl): string
    {
        $sNiceUrl = trim($sNiceUrl);
        if ($sNiceUrl === '') {
            return '';
        }
        $sPostfix = (string)Slug::Get('url_postfix', '.html');
        $sPersonalBlog = trim((string)Slug::Get('url_personal_blog', 'p'), '/');
        return rtrim((string)Config::Get('path.root.web'), '/')
            . '/' . $sPersonalBlog
            . '/' . rawurlencode($sNiceUrl)
            . $sPostfix;
    }

    /**
     * Экранирует сниппет Manticore, сохраняя только служебные теги подсветки.
     */
    protected function FormatHighlightSnippet(string $sText): string
    {
        $sText = htmlspecialchars($sText, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $sText = str_replace(
            array(
                '&lt;span class=&quot;searched-item&quot;&gt;',
                '&lt;/span&gt;',
            ),
            array(
                '<span class="searched-item">',
                '</span>',
            ),
            $sText
        );
        return $sText;
    }

    /**
     * Регистрация евентов
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
        $this->AddEvent('topics', 'EventTopics');
        $this->AddEvent('comments', 'EventComments');
        $this->AddEvent('opensearch', 'EventOpenSearch');
    }
}
