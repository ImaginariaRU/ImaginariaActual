#!/usr/bin/env php
<?php
declare(strict_types=1);

use Arris\Toolkit\CLIConsole;
use Arris\Toolkit\CLIRunner;
use Arris\Toolkit\CLI\OptionType;
use Imaginaria\Cache\Cache;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit(1);
}

// CLI не имеет HTTP-окружения, а config.local.php и некоторые плагины его читают.
$_SERVER['HTTP_HOST'] = $_SERVER['HTTP_HOST'] ?? (getenv('APP_HOST') ?: 'localhost');
$_SERVER['SERVER_NAME'] = $_SERVER['SERVER_NAME'] ?? $_SERVER['HTTP_HOST'];
$_SERVER['SERVER_PORT'] = $_SERVER['SERVER_PORT'] ?? 80;
$_SERVER['REQUEST_URI'] = $_SERVER['REQUEST_URI'] ?? '/';
$_SERVER['SCRIPT_NAME'] = '/admin.tools/admin.wall_to_post.php';
$_SERVER['REMOTE_ADDR'] = $_SERVER['REMOTE_ADDR'] ?? '127.0.0.1';

$sRoot = dirname(__DIR__);
chdir($sRoot);

require_once $sRoot . '/vendor/autoload.php';
require_once $sRoot . '/config/loader.php';
require_once $sRoot . '/engine/classes/Engine.class.php';

// Чтобы SQL-ошибки не делали exit() из CallbackError при display_errors=1.
ini_set('display_errors', '0');
error_reporting(E_ALL);

$oEngine = Engine::getInstance();
$oEngine->Init();

/**
 * Конвертация записи на стене в топик.
 *
 * wall-текст уже прошёл Text_Parser при добавлении на стену, поэтому он
 * переносится как HTML и не прогоняется через Jevix второй раз.
 */
final class WallToPost
{
    private Engine $oEngine;
    private string $sPrefix;

    public function __construct(Engine $oEngine)
    {
        $this->oEngine = $oEngine;
        $this->sPrefix = (string)Config::Get('db.table.prefix');
    }

    /**
     * Последние корневые записи стены.
     *
     * @return ModuleWall_EntityWall[]
     */
    public function listWalls(int $iLimit): array
    {
        $iLimit = max(1, min(100, $iLimit));

        $aResult = $this->oEngine->GetModuleObject('Wall')->GetWall(
            ['pid' => null],
            ['id' => 'desc'],
            1,
            $iLimit,
            ['user' => [], 'wall_user' => []]
        );

        return array_values($aResult['collection'] ?? []);
    }

    /**
     * План без записи в БД.
     */
    public function plan(int $iWallId, array $aOptions): array
    {
        $oWall = $this->loadWall($iWallId);
        $oBlog = $this->resolveBlog($oWall, $aOptions);
        $aReplies = $aOptions['no_comments'] ? [] : $this->getReplies($iWallId);
        $aExisting = $this->findExport($iWallId);

        return [
            'wall_id' => $iWallId,
            'blog_id' => (int)$oBlog->getId(),
            'blog_title' => $oBlog->getTitle(),
            'title' => $this->makeTitle($oWall, $aOptions),
            'tags' => $this->normalizeTags((string)($aOptions['tags'] ?? 'стена, экспорт')),
            'date' => $this->makeDate($oWall, $aOptions),
            'comments' => count($aReplies),
            'existing' => $aExisting,
        ];
    }

    /**
     * Экспорт. Возвращает массив с результатом.
     */
    public function export(int $iWallId, array $aOptions): array
    {
        $oWall = $this->loadWall($iWallId);
        $oBlog = $this->resolveBlog($oWall, $aOptions);

        $aExisting = $this->findExport($iWallId);
        if ($aExisting) {
            if (empty($aOptions['force'])) {
                return [
                    'already' => true,
                    'wall_id' => $iWallId,
                    'topic_id' => (int)$aExisting['topic_id'],
                ];
            }

            $this->removeExistingExport($aExisting);
        }

        if (!empty($aOptions['dry_run'])) {
            return $this->plan($iWallId, $aOptions);
        }

        $this->ensureTables();

        $aReplies = !empty($aOptions['no_comments']) ? [] : $this->getReplies($iWallId);
        $sTitle = $this->makeTitle($oWall, $aOptions);
        $sTags = $this->normalizeTags((string)($aOptions['tags'] ?? 'стена, экспорт'));
        $sDate = $this->makeDate($oWall, $aOptions);

        $oDb = $this->db();
        $oDb->query('START TRANSACTION');

        try {
            $oTopic = $this->createTopic($oWall, $oBlog, $sTitle, $sTags, $sDate);
            $iComments = $this->createComments((int)$oTopic->getId(), $aReplies);
            $this->saveExport($iWallId, (int)$oTopic->getId(), (int)$oBlog->getId(), $iComments);
            $oDb->query('COMMIT');
        } catch (Throwable $e) {
            $oDb->query('ROLLBACK');
            throw $e;
        }

        $this->oEngine->GetModuleObject('Blog')->RecalculateCountTopicByBlogId($oBlog->getId());
        Cache::Clean();

        $oTopicFull = $this->oEngine->GetModuleObject('Topic')->GetTopicById((int)$oTopic->getId());
        $sUrl = $oTopicFull
            ? $oTopicFull->getUrl()
            : Router::GetPath('blog') . $oTopic->getId() . '.html';

        return [
            'wall_id' => $iWallId,
            'topic_id' => (int)$oTopic->getId(),
            'url' => $sUrl,
            'comments' => $iComments,
            'blog_id' => (int)$oBlog->getId(),
        ];
    }

    private function loadWall(int $iWallId): ModuleWall_EntityWall
    {
        $oWall = $this->oEngine->GetModuleObject('Wall')->GetWallById($iWallId);

        if (!$oWall) {
            throw new RuntimeException("Запись стены #{$iWallId} не найдена.");
        }
        if ($oWall->getPid()) {
            throw new RuntimeException(
                "Запись #{$iWallId} является ответом (pid={$oWall->getPid()}); экспортировать нужно корневую запись."
            );
        }
        if (trim((string)$oWall->getText()) === '') {
            throw new RuntimeException("У записи #{$iWallId} пустой текст.");
        }

        return $oWall;
    }

    private function resolveBlog(ModuleWall_EntityWall $oWall, array $aOptions): ModuleBlog_EntityBlog
    {
        $iBlogId = isset($aOptions['blog_id']) && $aOptions['blog_id'] !== ''
            ? (int)$aOptions['blog_id']
            : 0;

        if ($iBlogId > 0) {
            $oBlog = $this->oEngine->GetModuleObject('Blog')->GetBlogById($iBlogId);
            if (!$oBlog) {
                throw new RuntimeException("Блог #{$iBlogId} не найден.");
            }
            return $oBlog;
        }

        $sBlogMode = (string)($aOptions['blog'] ?? 'author');
        if (!in_array($sBlogMode, ['owner', 'author'], true)) {
            throw new RuntimeException("--blog должен быть owner или author.");
        }

        $iOwnerId = $sBlogMode === 'author'
            ? (int)$oWall->getUserId()
            : (int)$oWall->getWallUserId();

        $oBlog = $this->oEngine->GetModuleObject('Blog')->GetPersonalBlogByUserId($iOwnerId);
        if (!$oBlog) {
            throw new RuntimeException(
                "У пользователя #{$iOwnerId} нет личного блога. Укажите --blog-id."
            );
        }

        return $oBlog;
    }

    private function makeTitle(ModuleWall_EntityWall $oWall, array $aOptions): string
    {
        $sTitle = trim((string)($aOptions['title'] ?? ''));
        if ($sTitle === '') {
            $sDate = substr((string)$oWall->getDateAdd(), 0, 10);
            $sTitle = "Экспорт со стены #{$oWall->getId()}" . ($sDate !== '' ? " от {$sDate}" : '');
        }

        $sTitle = trim(strip_tags($sTitle));
        $sTitle = mb_substr($sTitle, 0, 200, 'UTF-8');

        return $sTitle !== '' ? $sTitle : "Экспорт со стены #{$oWall->getId()}";
    }

    private function makeDate(ModuleWall_EntityWall $oWall, array $aOptions): string
    {
        $sMode = (string)($aOptions['date'] ?? 'wall');
        if (!in_array($sMode, ['wall', 'now'], true)) {
            throw new RuntimeException("--date должен быть wall или now.");
        }

        if ($sMode === 'now') {
            return date('Y-m-d H:i:s');
        }

        return $oWall->getDateAdd() ?: date('Y-m-d H:i:s');
    }

    private function normalizeTags(string $sTags): string
    {
        $aResult = [];
        $aSeen = [];
        $aTags = explode(',', $sTags);

        foreach ($aTags as $sTag) {
            $sTag = trim($sTag);
            $sLen = mb_strlen($sTag, 'UTF-8');
            $sLow = mb_strtolower($sTag, 'UTF-8');

            if ($sLen < 2 || $sLen > 50 || isset($aSeen[$sLow])) {
                continue;
            }

            $aSeen[$sLow] = true;
            $aResult[] = $sTag;

            if (count($aResult) >= 15) {
                break;
            }
        }

        if (!$aResult) {
            $aResult = ['стена'];
        }

        return implode(',', $aResult);
    }

    /**
     * @return ModuleWall_EntityWall[]
     */
    private function getReplies(int $iWallId): array
    {
        $aResult = [];
        $iPage = 1;
        $iPerPage = 500;
        $iTotal = 0;

        do {
            $aPage = $this->oEngine->GetModuleObject('Wall')->GetWall(
                ['pid' => $iWallId],
                ['id' => 'asc'],
                $iPage,
                $iPerPage,
                []
            );

            $aCollection = array_values($aPage['collection'] ?? []);
            $iTotal = (int)($aPage['count'] ?? 0);

            if (!$aCollection) {
                break;
            }

            $aResult = array_merge($aResult, $aCollection);
            $iPage++;

            if ($iPage > 1000) {
                break;
            }
        } while (count($aResult) < $iTotal);

        return $aResult;
    }

    private function createTopic(
        ModuleWall_EntityWall $oWall,
        ModuleBlog_EntityBlog $oBlog,
        string $sTitle,
        string $sTags,
        string $sDate
    ): ModuleTopic_EntityTopic {
        $sText = (string)$oWall->getText();

        $oTopic = Engine::GetEntity('Topic');
        $oTopic->setBlogId((int)$oBlog->getId());
        $oTopic->setUserId((int)$oWall->getUserId());
        $oTopic->setType('topic');
        $oTopic->setTitle($sTitle);
        $oTopic->setText($sText);
        $oTopic->setTextShort($sText);
        $oTopic->setTextSource($sText);
        $oTopic->setTags($sTags);
        $oTopic->setDateAdd($sDate);
        $oTopic->setUserIp((string)$oWall->getIp());
        $oTopic->setPublish(1);
        $oTopic->setPublishDraft(1);
        $oTopic->setPublishIndex(0);
        $oTopic->setForbidComment(0);
        $oTopic->setCutText(null);
        $oTopic->setExtra([]);
        $oTopic->setTextHash(md5('topic' . $sText . $sTitle));

        $oResult = $this->oEngine->GetModuleObject('Topic')->AddTopic($oTopic);
        if (!$oResult) {
            throw new RuntimeException('Не удалось создать топик.');
        }

        return $oResult;
    }

    /**
     * @param ModuleWall_EntityWall[] $aReplies
     */
    private function createComments(int $iTopicId, array $aReplies): int
    {
        // Маппинг нужен только в памяти — для возможных вложенных ответов стены.
        $aMap = [];
        $iCount = 0;

        foreach ($aReplies as $oReply) {
            $iParentId = null;
            $iReplyPid = (int)$oReply->getPid();
            if ($iReplyPid && isset($aMap[$iReplyPid])) {
                $iParentId = $aMap[$iReplyPid];
            }

            $sText = (string)$oReply->getText();

            $oComment = Engine::GetEntity('Comment');
            $oComment->setTargetId($iTopicId);
            $oComment->setTargetType('topic');
            $oComment->setTargetParentId(0);
            $oComment->setPid($iParentId);
            $oComment->setUserId((int)$oReply->getUserId());
            $oComment->setText($sText);
            $oComment->setDate($oReply->getDateAdd());
            $oComment->setUserIp((string)$oReply->getIp());
            $oComment->setPublish(1);
            $oComment->setDelete(0);
            $oComment->setTextHash(md5($sText));

            $oAdded = $this->oEngine->GetModuleObject('Comment')->AddComment($oComment);
            if (!$oAdded) {
                throw new RuntimeException("Не удалось добавить комментарий из ответа #{$oReply->getId()}.");
            }

            $aMap[(int)$oReply->getId()] = (int)$oAdded->getId();
            $iCount++;
        }

        return $iCount;
    }

    private function db(): ModuleDatabase_DbSimpleWrapper
    {
        return $this->oEngine->GetModuleObject('Database')->GetConnect();
    }

    private function ensureTables(): void
    {
        $sExport = $this->tableName('wall_export');

        $this->db()->query("
            CREATE TABLE IF NOT EXISTS `{$sExport}` (
                `wall_id` INT UNSIGNED NOT NULL,
                `topic_id` INT UNSIGNED NOT NULL,
                `blog_id` INT UNSIGNED NOT NULL,
                `comments_count` INT UNSIGNED NOT NULL DEFAULT 0,
                `created_at` DATETIME NOT NULL,
                PRIMARY KEY (`wall_id`),
                KEY `topic_id` (`topic_id`)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8
        ");
    }

    private function tableName(string $sName): string
    {
        return $this->sPrefix . $sName;
    }

    private function tableExists(string $sTable): bool
    {
        $aRow = $this->db()->selectRow("SHOW TABLES LIKE ?", $sTable);

        return !empty($aRow);
    }

    private function findExport(int $iWallId): ?array
    {
        $sTable = $this->tableName('wall_export');
        if (!$this->tableExists($sTable)) {
            return null;
        }

        $aRow = $this->db()->selectRow(
            "SELECT * FROM `{$sTable}` WHERE `wall_id` = ?d",
            $iWallId
        );

        return $aRow ?: null;
    }

    private function saveExport(int $iWallId, int $iTopicId, int $iBlogId, int $iComments): void
    {
        $sTable = $this->tableName('wall_export');

        $this->db()->query(
            "INSERT INTO `{$sTable}` (`wall_id`, `topic_id`, `blog_id`, `comments_count`, `created_at`)
             VALUES (?d, ?d, ?d, ?d, NOW())",
            $iWallId,
            $iTopicId,
            $iBlogId,
            $iComments
        );
    }

    private function removeExistingExport(array $aExisting): void
    {
        $iTopicId = (int)$aExisting['topic_id'];
        $oExistingTopic = $this->oEngine->GetModuleObject('Topic')->GetTopicById($iTopicId);

        if ($oExistingTopic) {
            if ((int)$oExistingTopic->getCountComment() > (int)$aExisting['comments_count']) {
                throw new RuntimeException(
                    "В топике #{$iTopicId} уже есть комментарии сверх импортированных. --force отменён."
                );
            }
            if ((int)$oExistingTopic->getCountVote() > 0 || (int)$oExistingTopic->getCountFavourite() > 0) {
                throw new RuntimeException(
                    "В топике #{$iTopicId} уже есть голоса/избранное. --force отменён."
                );
            }

            $this->oEngine->GetModuleObject('Topic')->DeleteTopic($iTopicId);
        }

        $sExport = $this->tableName('wall_export');
        $this->db()->query("DELETE FROM `{$sExport}` WHERE `wall_id` = ?d", (int)$aExisting['wall_id']);
    }
}

/**
 * CLIRunner::has() видит default-значения, поэтому для --list нужен сырой argv.
 */
function cli_has_raw_option(array $aArgv, string $sLong, ?string $sShort = null): bool
{
    foreach ($aArgv as $sArg) {
        if ($sArg === "--{$sLong}" || str_starts_with($sArg, "--{$sLong}=")) {
            return true;
        }
        if ($sShort !== null && ($sArg === "-{$sShort}" || str_starts_with($sArg, "-{$sShort}="))) {
            return true;
        }
    }

    return false;
}

/**
 * Выравнивание с учётом UTF-8 (для кириллических логинов).
 */
function cli_pad(string $sValue, int $iWidth): string
{
    $sValue = mb_substr($sValue, 0, $iWidth, 'UTF-8');

    return $sValue . str_repeat(' ', max(0, $iWidth - mb_strlen($sValue, 'UTF-8')));
}

$argv = $GLOBALS['argv'] ?? [];

// Парсер CLIRunner требует значение для --list; --list без =N трактуем как 10.
foreach ($argv as $i => $sArg) {
    if ($sArg === '--list' || $sArg === '-l') {
        $argv[$i] = '--list=10';
    }
}
$GLOBALS['argv'] = $argv;

$cli = new CLIRunner("<font color='cyan'>Imaginaria: wall → post</font>");
$cli->setHelpGroupOrder([
    'Inspect' => 'Что посмотреть',
    'Export' => 'Параметры экспорта',
    'Behavior' => 'Поведение',
]);

$cli->register(
    option: 'list',
    short: 'l',
    description: 'Показать последние N корневых записей стены (по умолчанию 10)',
    type: OptionType::WithValue,
    group: 'Inspect'
);

$cli->register(
    option: 'wall-id',
    short: 'w',
    description: 'ID корневой записи стены',
    type: OptionType::WithValue,
    group: 'Export'
);

$cli->register(
    option: 'title',
    short: 't',
    description: 'Заголовок топика (по умолчанию генерируется)',
    type: OptionType::WithValue,
    group: 'Export'
);

$cli->register(
    option: 'tags',
    description: 'Теги через запятую (по умолчанию: стена, экспорт)',
    type: OptionType::WithValue,
    group: 'Export'
);

$cli->register(
    option: 'blog',
    description: 'Блог: author (автор записи) или owner (хозяин стены)',
    type: OptionType::WithValue,
    group: 'Export'
);

$cli->register(
    option: 'blog-id',
    description: 'Явный ID блога (перекрывает --blog)',
    type: OptionType::WithValue,
    group: 'Export'
);

$cli->register(
    option: 'date',
    description: 'Дата топика: wall (из стены) или now',
    type: OptionType::WithValue,
    group: 'Export'
);

$cli->register(
    option: 'no-comments',
    description: 'Не переносить ответы стены в комментарии',
    type: OptionType::Flag,
    group: 'Export'
);

$cli->register(
    option: 'dry-run',
    short: 'n',
    description: 'Показать план, ничего не записывать',
    type: OptionType::Flag,
    group: 'Behavior'
);

$cli->register(
    option: 'force',
    description: 'Пересоздать уже экспортированный топик, если в нём нет новых комментариев/голосов',
    type: OptionType::Flag,
    group: 'Behavior'
);


$bNoArgs = count($argv) <= 1;

// Без аргументов CLIRunner печатает help; после него показываем список постов.
if (!$cli->run() && !$bNoArgs) {
    exit(0);
}

$bListRequested = $bNoArgs || cli_has_raw_option($argv, 'list', 'l');

if ($bListRequested && $cli->has('wall-id')) {
    CLIConsole::say("<font color='red'>Укажите что-то одно: --list или --wall-id.</font>");
    exit(2);
}

$oService = new WallToPost($oEngine);

try {
    if ($bListRequested) {
        $iLimitRaw = $cli->get('list');
        $iLimit = is_numeric($iLimitRaw) ? (int)$iLimitRaw : 10;
        if ($iLimit < 1) {
            $iLimit = 10;
        }

        $aWalls = $oService->listWalls($iLimit);
        CLIConsole::say("<font color='green'>Последние {$iLimit} корневых записей стены:</font>");
        printf("%-8s %s %s %-8s %s %s\n", 'ID', cli_pad('AUTHOR', 20), cli_pad('DATE', 20), 'REPLIES', cli_pad('WALL OWNER', 20), 'TEXT');

        foreach ($aWalls as $oWall) {
            $sAuthor = $oWall->getUser() ? $oWall->getUser()->getLogin() : '#' . $oWall->getUserId();
            $sOwner = $oWall->getWallUser() ? $oWall->getWallUser()->getLogin() : '#' . $oWall->getWallUserId();
            $sText = strip_tags(html_entity_decode((string)$oWall->getText(), ENT_QUOTES, 'UTF-8'));
            $sText = trim(preg_replace('/\s+/u', ' ', $sText));
            $sText = mb_substr($sText, 0, 60, 'UTF-8');

            printf(
                "%-8d %s %s %-8d %s %s\n",
                (int)$oWall->getId(),
                cli_pad($sAuthor, 20),
                cli_pad((string)$oWall->getDateAdd(), 20),
                (int)$oWall->getCountReply(),
                cli_pad($sOwner, 20),
                $sText
            );
        }

        exit(0);
    }

    $iWallId = (int)($cli->get('wall-id') ?? 0);
    if ($iWallId <= 0) {
        CLIConsole::say("<font color='red'>Укажите --wall-id=<id> или --list[=N].</font>");
        exit(2);
    }

    $aOptions = [
        'title' => $cli->has('title') ? (string)$cli->get('title') : '',
        'tags' => $cli->has('tags') ? (string)$cli->get('tags') : 'стена, экспорт',
        'blog' => $cli->has('blog') ? (string)$cli->get('blog') : 'author',
        'blog_id' => $cli->has('blog-id') ? (string)$cli->get('blog-id') : '',
        'date' => $cli->has('date') ? (string)$cli->get('date') : 'wall',
        'no_comments' => $cli->has('no-comments'),
        'dry_run' => $cli->has('dry-run'),
        'force' => $cli->has('force'),
    ];

    if ($aOptions['dry_run']) {
        $aPlan = $oService->plan($iWallId, $aOptions);

        CLIConsole::say("<font color='yellow'>DRY RUN, запись в БД не выполняется.</font>");
        CLIConsole::say("Wall:       #{$aPlan['wall_id']}");
        CLIConsole::say("Blog:       #{$aPlan['blog_id']} «{$aPlan['blog_title']}»");
        CLIConsole::say("Title:      {$aPlan['title']}");
        CLIConsole::say("Tags:       {$aPlan['tags']}");
        CLIConsole::say("Date:       {$aPlan['date']}");
        CLIConsole::say("Comments:   {$aPlan['comments']}");

        if ($aPlan['existing']) {
            CLIConsole::say("<font color='yellow'>Уже экспортировано: topic #{$aPlan['existing']['topic_id']}</font>");
        }

        exit(0);
    }

    $aResult = $oService->export($iWallId, $aOptions);

    if (!empty($aResult['already'])) {
        CLIConsole::say("<font color='yellow'>Уже экспортировано: wall #{$iWallId} → topic #{$aResult['topic_id']}</font>");
        exit(0);
    }

    CLIConsole::say("<font color='green'>OK</font>");
    CLIConsole::say("Topic:    #{$aResult['topic_id']}");
    CLIConsole::say("URL:      {$aResult['url']}");
    CLIConsole::say("Comments: {$aResult['comments']}");
    exit(0);
} catch (Throwable $e) {
    CLIConsole::say("<font color='red'>Ошибка: {$e->getMessage()}</font>");
    exit(1);
}
