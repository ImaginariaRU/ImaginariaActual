<?php
/**
 * User: Karel Wintersky <karel.wintersky@gmail.com>
 * Date: 22.02.2019, time: 11:14
 */
error_reporting(E_ALL);
ini_set('display_errors', 1);

$LIVESTREET_INSTALL_PATH = getenv('LIVESTREET_INSTALL_PATH');
if (false === $LIVESTREET_INSTALL_PATH) {
    $LIVESTREET_INSTALL_PATH = dirname(__FILE__);
}

set_include_path(get_include_path() . PATH_SEPARATOR . $LIVESTREET_INSTALL_PATH);
chdir($LIVESTREET_INSTALL_PATH);

require_once __DIR__ . '/vendor/autoload.php';

// Получаем объект конфигурации
require_once './config/loader.php';

// Проверяем авторизацию через штатный механизм сессий/пользователей
require_once __DIR__ . '/app/Core/Engine.php';
$oEngine = \Imaginaria\Core\Engine::getInstance();
$oEngine->Init();
if (!$oEngine->GetModuleObject('User')->IsAuthorization()) {
    http_response_code(401);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Требуется авторизация');
}

// Проверяем, что переход пришёл со страницы этого же сайта
$sReferer = trim((string)($_SERVER['HTTP_REFERER'] ?? ''));
if ($sReferer === '') {
    http_response_code(402);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Требуется Referer');
}

$aReferer = parse_url($sReferer);
$sRefererHost = is_array($aReferer) && !empty($aReferer['host']) ? strtolower((string)$aReferer['host']) : '';
if ($sRefererHost === '') {
    http_response_code(402);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Требуется Referer');
}

$sRequestHost = strtolower((string)($_SERVER['HTTP_HOST'] ?? ''));
$sRootHost = strtolower((string)(parse_url((string)Config::Get('path.root.web'), PHP_URL_HOST) ?: ''));
$sCookieHost = strtolower((string)(Config::Get('sys.cookie.host') ?? ''));
$aAllowedHosts = array_values(array_unique(array_filter(array($sRequestHost, $sRootHost, $sCookieHost))));
$bRefererAllowed = false;
if ($sRefererHost !== '') {
    foreach ($aAllowedHosts as $sAllowedHost) {
        if (
            $sRefererHost === $sAllowedHost
            || $sRefererHost === 'www.' . $sAllowedHost
            || 'www.' . $sRefererHost === $sAllowedHost
        ) {
            $bRefererAllowed = true;
            break;
        }
    }
}
if (!$bRefererAllowed) {
    http_response_code(403);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Доступ запрещён: недопустимый Referer');
}

$iCommentId = isset($_GET['comment_id']) ? (int)$_GET['comment_id'] : 0;
if ($iCommentId <= 0) {
    http_response_code(400);
    header('Content-Type: text/plain; charset=utf-8');
    exit('Required comment_id');
}

$e = static function ($mValue): string {
    return htmlspecialchars((string)$mValue, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
};

$sSiteName = (string)(Config::Get('view.name') ?: 'Имажинария');
$sRootWeb = rtrim((string)Config::Get('path.root.web'), '/');
$sProfileBase = rtrim(\Imaginaria\Core\Router::GetPath('profile'), '/') . '/';
$sCss = <<<'CSS'
:root {
    --bg: #f4f6f7;
    --surface: #ffffff;
    --text: #252a2f;
    --muted: #7d8791;
    --border: #dfe4e8;
    --link: #3f8ad7;
    --up: #3f8f4f;
    --up-bg: #eaf6ec;
    --down: #c94b4b;
    --down-bg: #fbecec;
    --abstain: #557b96;
    --abstain-bg: #eef4f8;
    --radius: 12px;
    --shadow: 0 1px 2px rgba(20, 30, 40, .05), 0 8px 24px rgba(20, 30, 40, .06);
}
* { box-sizing: border-box; }
html { -webkit-text-size-adjust: 100%; }
body {
    margin: 0;
    font-family: Verdana, "Helvetica Neue", Helvetica, Arial, sans-serif;
    font-size: 14px;
    line-height: 1.5;
    color: var(--text);
    background: var(--bg);
}
a { color: var(--link); text-decoration: none; }
a:hover { text-decoration: underline; }
.page { max-width: 860px; margin: 0 auto; padding: 24px 16px 48px; }
.topbar { display: flex; align-items: center; justify-content: space-between; gap: 16px; flex-wrap: wrap; margin-bottom: 18px; }
.back-link {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 8px 12px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: var(--surface);
    color: var(--text);
    font-family: inherit;
    font-size: 13px;
    line-height: 1.5;
    cursor: pointer;
}
.back-link:hover { color: var(--link); text-decoration: none; border-color: #c9d3db; }
.site-name { color: var(--muted); font-size: 12px; }
.card {
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
}
.comment-card { padding: 20px; margin-bottom: 16px; }
.comment-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 16px; flex-wrap: wrap; }
.comment-author { min-width: 0; }
.author-name { font-size: 15px; font-weight: 700; overflow-wrap: anywhere; }
.author-login { margin-top: 2px; color: var(--muted); font-size: 12px; }
.comment-side { display: flex; align-items: center; gap: 10px; flex-wrap: wrap; }
.rating {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    min-width: 42px;
    padding: 3px 10px;
    border-radius: 999px;
    font-weight: 700;
    font-size: 14px;
}
.rating.is-positive { color: var(--up); background: var(--up-bg); }
.rating.is-negative { color: var(--down); background: var(--down-bg); }
.rating.is-neutral { color: var(--abstain); background: var(--abstain-bg); }
.comment-date { color: var(--muted); font-size: 12px; }
.comment-text {
    margin-top: 14px;
    padding-top: 14px;
    border-top: 1px solid var(--border);
    font-size: 15px;
    line-height: 1.65;
    overflow-wrap: anywhere;
}
.comment-text img { max-width: 100%; height: auto; }
.comment-text > :first-child { margin-top: 0; }
.comment-text > :last-child { margin-bottom: 0; }
.summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 12px;
    margin-bottom: 16px;
}
.stat {
    padding: 14px 16px;
    border-top: 3px solid var(--border);
}
.stat.is-up { border-top-color: var(--up); }
.stat.is-down { border-top-color: var(--down); }
.stat.is-abstain { border-top-color: var(--abstain); }
.stat-label { color: var(--muted); font-size: 12px; }
.stat-value { margin-top: 4px; font-size: 24px; font-weight: 700; line-height: 1.1; }
.stat.is-up .stat-value { color: var(--up); }
.stat.is-down .stat-value { color: var(--down); }
.stat.is-abstain .stat-value { color: var(--abstain); }
.votes-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(230px, 1fr));
    gap: 16px;
    align-items: start;
}
.vote-group { padding: 16px; }
.vote-group.is-up { border-top: 3px solid var(--up); }
.vote-group.is-down { border-top: 3px solid var(--down); }
.vote-group.is-abstain { border-top: 3px solid var(--abstain); }
.vote-group h2 {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    margin: 0 0 12px;
    font-size: 14px;
}
.group-title { display: inline-flex; align-items: center; gap: 8px; }
.group-dot { width: 8px; height: 8px; border-radius: 50%; background: var(--abstain); }
.vote-group.is-up .group-dot { background: var(--up); }
.vote-group.is-down .group-dot { background: var(--down); }
.vote-group.is-up .group-count { color: var(--up); }
.vote-group.is-down .group-count { color: var(--down); }
.vote-group.is-abstain .group-count { color: var(--abstain); }
.group-count {
    min-width: 26px;
    padding: 1px 8px;
    border-radius: 999px;
    background: var(--bg);
    color: var(--abstain);
    font-size: 12px;
    text-align: center;
}
.vote-list { list-style: none; margin: 0; padding: 0; display: flex; flex-direction: column; gap: 8px; }
.vote-item {
    padding: 8px 10px;
    border: 1px solid var(--border);
    border-radius: 8px;
    background: #fafbfc;
}
.vote-name { font-weight: 600; overflow-wrap: anywhere; }
.vote-login { margin-top: 1px; color: var(--muted); font-size: 11px; }
.vote-meta { margin-top: 3px; color: var(--muted); font-size: 11px; }
.empty-state { padding: 30px 20px; color: var(--muted); text-align: center; }
.error-page { max-width: 560px; margin: 10vh auto; padding: 28px; text-align: center; }
.error-code { color: var(--down); font-size: 42px; font-weight: 700; line-height: 1; }
.error-title { margin: 10px 0 6px; font-size: 18px; }
.error-message { margin: 0; color: var(--muted); }
@media (max-width: 640px) {
    .page { padding: 16px 12px 32px; }
    .comment-card { padding: 16px; }
    .stat { padding: 10px 12px; }
    .stat-value { font-size: 20px; }
    .votes-grid { grid-template-columns: 1fr; }
}
@media (max-width: 420px) {
    .summary { grid-template-columns: 1fr; }
}
CSS;

$sRootWebHtml = $e($sRootWeb);
$sSiteNameHtml = $e($sSiteName);

$dbname = Config::Get('db.params.dbname');
$dbuser = Config::Get('db.params.user');
$dbpass = Config::Get('db.params.pass');
$dbhost = Config::Get('db.params.host') ?: 'localhost';
$dbport = Config::Get('db.params.port') ?: '3306';

$dsl = "mysql:host={$dbhost};port={$dbport};dbname={$dbname}";
$dbh = new \PDO($dsl, $dbuser, $dbpass);
$dbh->exec("SET NAMES UTF8;");
$dbh->setAttribute(\PDO::ATTR_ERRMODE, \PDO::ERRMODE_EXCEPTION);
$dbh->setAttribute(\PDO::ATTR_DEFAULT_FETCH_MODE, \PDO::FETCH_ASSOC);

$sCommentTable = (string)Config::Get('db.table.comment');
$sUserTable = (string)Config::Get('db.table.user');
$sVoteTable = (string)Config::Get('db.table.vote');

// ----
$sql = "SELECT
            c.user_id,
            c.comment_text,
            c.comment_date,
            c.comment_rating,
            u.user_login,
            u.user_profile_name
        FROM {$sCommentTable} c
        INNER JOIN {$sUserTable} u ON u.user_id = c.user_id
        WHERE c.comment_id = :comment_id
        LIMIT 1";

$sth = $dbh->prepare($sql);
$sth->execute(array('comment_id' => $iCommentId));
$comment_data = $sth->fetch();

if (!$comment_data) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'
        . '<meta name="robots" content="noindex,nofollow"><title>Комментарий не найден — ' . $sSiteNameHtml . '</title>'
        . '<style>' . $sCss . '</style></head><body><div class="page"><div class="card error-page">'
        . '<div class="error-code">404</div><h1 class="error-title">Комментарий не найден</h1>'
        . '<p class="error-message">Возможно, он был удалён или ссылка устарела.</p>'
        . '<p><button type="button" class="back-link" onclick="window.close()">Закрыть вкладку</button></p>'
        . '</div></div></body></html>';
    exit;
}

$sVotesCacheKey = 'Votes:comment:' . $iCommentId;
$votes = \Imaginaria\Cache\Cache::Get($sVotesCacheKey);
if (!is_array($votes)) {
    $sql = "SELECT
                v.vote_direction,
                v.vote_date,
                u.user_login,
                u.user_profile_name
            FROM {$sVoteTable} v
            INNER JOIN {$sUserTable} u ON u.user_id = v.user_voter_id
            WHERE v.target_type = 'comment'
              AND v.target_id = :comment_id
            ORDER BY v.vote_date DESC, u.user_login ASC";

    $sth = $dbh->prepare($sql);
    $sth->execute(array('comment_id' => $iCommentId));

    $votes = $sth->fetchAll();
    \Imaginaria\Cache\Cache::Set($votes, $sVotesCacheKey, array(), 3600);
}

$votes_up = array();
$votes_down = array();
$votes_abstain = array();

foreach ($votes as $vote) {
    if (!is_array($vote)) {
        continue;
    }
    $iDirection = (int)($vote['vote_direction'] ?? 0);
    if ($iDirection === 1) {
        $votes_up[] = $vote;
    } elseif ($iDirection === -1) {
        $votes_down[] = $vote;
    } else {
        $votes_abstain[] = $vote;
    }
}

$fnSortVotes = static function (array $aVotes): array {
    usort($aVotes, static function (array $a, array $b): int {
        $sDateA = (string)($a['vote_date'] ?? '');
        $sDateB = (string)($b['vote_date'] ?? '');
        if ($sDateA !== $sDateB) {
            return strcmp($sDateB, $sDateA);
        }
        return strcasecmp((string)($a['user_login'] ?? ''), (string)($b['user_login'] ?? ''));
    });
    return $aVotes;
};
$votes_up = $fnSortVotes($votes_up);
$votes_down = $fnSortVotes($votes_down);
$votes_abstain = $fnSortVotes($votes_abstain);

$iVotesUp = count($votes_up);
$iVotesDown = count($votes_down);
$iVotesAbstain = count($votes_abstain);
$iVotesTotal = $iVotesUp + $iVotesDown + $iVotesAbstain;

$aGroups = array(
    array('title' => 'За', 'class' => 'is-up', 'votes' => $votes_up),
    array('title' => 'Против', 'class' => 'is-down', 'votes' => $votes_down),
    array('title' => 'Воздержались', 'class' => 'is-abstain', 'votes' => $votes_abstain),
);

$fnFormatDate = static function ($sDate): string {
    $sDate = trim((string)$sDate);
    if ($sDate === '') {
        return '';
    }
    $iTimestamp = strtotime($sDate);
    return $iTimestamp !== false ? date('d.m.Y H:i', $iTimestamp) : '';
};

$sCommentAuthorLogin = trim((string)($comment_data['user_login'] ?? ''));
$sCommentAuthorName = trim((string)($comment_data['user_profile_name'] ?? ''));
if ($sCommentAuthorName === '') {
    $sCommentAuthorName = $sCommentAuthorLogin !== '' ? $sCommentAuthorLogin : 'Пользователь';
}
$sCommentDate = (string)($comment_data['comment_date'] ?? '');
$sCommentDateFormatted = $fnFormatDate($sCommentDate);

$fRating = (float)($comment_data['comment_rating'] ?? 0);
$sRatingText = ($fRating > 0 ? '+' : '') . (floor($fRating) == $fRating ? (string)(int)$fRating : rtrim(rtrim(number_format($fRating, 2, '.', ''), '0'), '.'));
$sRatingClass = $fRating > 0 ? 'is-positive' : ($fRating < 0 ? 'is-negative' : 'is-neutral');

$fnUserLink = static function ($sLogin, $sName) use ($sProfileBase, $e): string {
    $sLogin = trim((string)$sLogin);
    $sName = trim((string)$sName);
    if ($sName === '') {
        $sName = $sLogin !== '' ? $sLogin : 'Пользователь';
    }
    if ($sLogin === '') {
        return $e($sName);
    }
    return '<a href="' . $e($sProfileBase . rawurlencode($sLogin) . '/') . '">' . $e($sName) . '</a>';
};

$sCommentAuthorHtml = $fnUserLink($sCommentAuthorLogin, $sCommentAuthorName);
$sCommentText = (string)($comment_data['comment_text'] ?? '');

header('Content-Type: text/html; charset=utf-8');
header('X-Powered-By: LiveStreet CMS');
?>
<!doctype html>
<html lang="ru">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex,nofollow">
    <title>Голоса за комментарий — <?= $sSiteNameHtml ?></title>
    <style><?= $sCss ?></style>
</head>
<body>
<div class="page">
    <div class="topbar">
        <button type="button" class="back-link" onclick="window.close()">Закрыть вкладку</button>
        <span class="site-name"><a href="<?= $sRootWebHtml ?>/"><?= $sSiteNameHtml ?></a></span>
    </div>

    <article class="card comment-card">
        <div class="comment-head">
            <div class="comment-author">
                <div class="author-name"><?= $sCommentAuthorHtml ?></div>
                <?php if ($sCommentAuthorLogin !== '' && strcasecmp($sCommentAuthorName, $sCommentAuthorLogin) !== 0): ?>
                    <div class="author-login">@<?= $e($sCommentAuthorLogin) ?></div>
                <?php endif; ?>
            </div>
            <div class="comment-side">
                <span class="rating <?= $sRatingClass ?>" title="Рейтинг комментария"><?= $e($sRatingText) ?></span>
                <?php if ($sCommentDateFormatted !== ''): ?>
                    <time class="comment-date" datetime="<?= $e($sCommentDate) ?>"><?= $e($sCommentDateFormatted) ?></time>
                <?php endif; ?>
            </div>
        </div>
        <div class="comment-text"><?= $sCommentText ?></div>
    </article>

    <div class="summary">
        <div class="card stat is-up">
            <div class="stat-label">За</div>
            <div class="stat-value"><?= $iVotesUp ?></div>
        </div>
        <div class="card stat is-down">
            <div class="stat-label">Против</div>
            <div class="stat-value"><?= $iVotesDown ?></div>
        </div>
        <div class="card stat is-abstain">
            <div class="stat-label">Воздержались</div>
            <div class="stat-value"><?= $iVotesAbstain ?></div>
        </div>
    </div>

    <?php if ($iVotesTotal === 0): ?>
        <div class="card empty-state">За этот комментарий ещё не голосовали.</div>
    <?php else: ?>
        <div class="votes-grid">
            <?php foreach ($aGroups as $aGroup): ?>
                <?php if (empty($aGroup['votes'])) { continue; } ?>
                <section class="card vote-group <?= $aGroup['class'] ?>">
                    <h2>
                        <span class="group-title"><span class="group-dot"></span><?= $e($aGroup['title']) ?></span>
                        <span class="group-count"><?= count($aGroup['votes']) ?></span>
                    </h2>
                    <ul class="vote-list">
                        <?php foreach ($aGroup['votes'] as $aVote): ?>
                            <?php
                            $sVoteLogin = trim((string)($aVote['user_login'] ?? ''));
                            $sVoteName = trim((string)($aVote['user_profile_name'] ?? ''));
                            $sVoteDate = (string)($aVote['vote_date'] ?? '');
                            $sVoteDateFormatted = $fnFormatDate($sVoteDate);
                            ?>
                            <li class="vote-item">
                                <div class="vote-name"><?= $fnUserLink($sVoteLogin, $sVoteName) ?></div>
                                <?php if ($sVoteLogin !== '' && $sVoteName !== '' && strcasecmp($sVoteName, $sVoteLogin) !== 0): ?>
                                    <div class="vote-login">@<?= $e($sVoteLogin) ?></div>
                                <?php endif; ?>
                                <?php if ($sVoteDateFormatted !== ''): ?>
                                    <div class="vote-meta"><time datetime="<?= $e($sVoteDate) ?>"><?= $e($sVoteDateFormatted) ?></time></div>
                                <?php endif; ?>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                </section>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</div>
</body>
</html>
