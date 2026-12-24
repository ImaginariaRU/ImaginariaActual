<?php

namespace Imaginaria\Action;

use Arris\AppLogger;
use Imaginaria\Cache\CacheCleaner;
use Imaginaria\Config;
use Imaginaria\Core\Action;
use Imaginaria\Core\Router;
use Imaginaria\Message;
use Imaginaria\Module\Admin\EmailDomainPolicy;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;

/**
 * Новая административная панель (/admin/).
 */
class Admin extends Action
{
    /**
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;

    protected string $sAdminSection = 'dashboard';
    protected string $sAdminTitle = '';
    protected bool $bPluginAdminSection = false;

    public function Init()
    {
        if (!$this->User()->IsAuthorization()) {
            return parent::EventNotFound();
        }
        $oUser = $this->User()->GetUserCurrent();
        if (!$oUser || !$oUser->isAdministrator()) {
            return parent::EventNotFound();
        }
        $this->oUserCurrent = $oUser;
        $this->SetDefaultEvent('index');

        // Админские шаблоны лежат в templates/admin и не зависят от выбранного скина.
        $this->Viewer()->GetSmartyObject()->addTemplateDir(Config::Get('path.root.server') . '/templates');
    }

    public function EventShutdown()
    {
        $this->Viewer()->Assign('sMenuHeadItemSelect', 'admin');
        $this->Viewer()->Assign('sAdminSection', $this->sAdminSection);
        $this->Viewer()->Assign('sAdminTitle', $this->sAdminTitle);
        $this->Viewer()->Assign('oUserCurrent', $this->oUserCurrent);
    }

    protected function RegisterEvent()
    {
        $this->AddEvent('index', 'EventIndex');
        $this->AddEvent('cache', 'EventCache');
        $this->AddEvent('users', 'EventUsers');
        $this->AddEvent('topics', 'EventTopics');
        $this->AddEvent('wall', 'EventWall');
        $this->AddEvent('tags', 'EventTags');
        $this->AddEvent('bans', 'EventBans');
        $this->AddEvent('emails', 'EventEmailDomains');
        $this->AddEvent('blogs', 'EventBlogs');
        $this->AddEvent('invites', 'EventInvites');
        $this->AddEvent('pages', 'EventPages');
        $this->AddEvent('webcodes', 'EventWebcodes');
        $this->AddEvent('userfields', 'EventUserFields');
        $this->AddEvent('mailer', 'EventMailer');
        $this->AddEvent('mailqueue', 'EventMailQueueLegacy');
        $this->AddEventPreg('/^[a-z][a-z0-9_-]*$/i', 'EventPluginSection');
    }

    /**
     * Точка расширения для плагинов: добавить каталог шаблонов админки плагина.
     */
    public function AddAdminTemplateDir(string $sDir): void
    {
        $sDir = rtrim($sDir, '/\\');
        if ($sDir !== '' && is_dir($sDir)) {
            $this->Viewer()->GetSmartyObject()->addTemplateDir($sDir);
        }
    }

    /**
     * Точка расширения для плагинов: отобразить раздел админки из плагина.
     */
    public function RegisterPluginAdminSection(string $sSection, string $sTitle, string $sTemplate, array $aAssign = array()): void
    {
        $this->sAdminSection = $sSection;
        $this->sAdminTitle = $sTitle;
        $this->Viewer()->AddHtmlTitle($sTitle);
        foreach ($aAssign as $sKey => $mValue) {
            $this->Viewer()->Assign($sKey, $mValue);
        }
        $this->SetTemplate($sTemplate);
        $this->bPluginAdminSection = true;
    }

    /**
     * Пагинация для страниц плагинов в админке.
     */
    public function MakePluginAdminPaging(int $iCount, int $iPage, int $iPerPage, string $sBaseUrl, array $aQuery = array()): array
    {
        return $this->MakePaging($iCount, $iPage, $iPerPage, $sBaseUrl, $aQuery, true);
    }

    /**
     * Fallback-обработчик разделов админки, которые регистрируют плагины.
     */
    protected function EventPluginSection()
    {
        $sEvent = (string)Router::GetActionEvent();
        $this->Hook()->Run('admin_plugin_section', array('event' => $sEvent, 'action' => $this));
        if (!$this->bPluginAdminSection) {
            return parent::EventNotFound();
        }
        return null;
    }

    protected function EventIndex()
    {
        $this->sAdminSection = 'dashboard';
        $this->sAdminTitle = 'Панель управления';
        $this->Viewer()->AddHtmlTitle('Админка');
        $aDashboard = $this->Admin()->GetDashboardData();
        $aDashboard['runtime']['memory_current_h'] = \Imaginaria\Module\Admin\Admin::FormatBytes($aDashboard['runtime']['memory_current']);
        $aDashboard['runtime']['memory_peak_h'] = \Imaginaria\Module\Admin\Admin::FormatBytes($aDashboard['runtime']['memory_peak']);
        $this->Viewer()->Assign('aDashboard', $aDashboard);
        $this->SetTemplate('admin/index.tpl');
    }

    protected function EventCache()
    {
        $this->sAdminSection = 'cache';
        $this->sAdminTitle = 'Сброс кэшей';

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            try {
                if ($sAction === 'redis') {
                    $aResult = CacheCleaner::ClearRedisCache();
                    if ($aResult['redis_enabled']) {
                        $this->AdminNotice(sprintf(
                            'Кэш приложения и Redis DB #%d очищены (ключей удалено: %d).',
                            $aResult['database'],
                            $aResult['keys']
                        ));
                    } else {
                        $this->AdminNotice('Кэш приложения очищен. Redis в конфиге отключён.');
                    }
                } elseif ($sAction === 'smarty') {
                    $iRemoved = CacheCleaner::ClearSmartyCompiled();
                    $this->AdminNotice(sprintf('Smarty compiled очищен (удалено элементов: %d).', $iRemoved));
                } elseif ($sAction === 'assets') {
                    $iRemoved = CacheCleaner::ClearAssetsCache();
                    $this->AdminNotice(sprintf('Кэш минификации CSS/JS очищен (удалено элементов: %d).', $iRemoved));
                } else {
                    $this->AdminError('Неизвестное действие.');
                }
            } catch (\Throwable $e) {
                $this->AdminError('Ошибка очистки: ' . $e->getMessage());
            }
            $this->Redirect('cache');
        }

        $this->Viewer()->AddHtmlTitle('Сброс кэшей');
        $this->Viewer()->Assign('aCachePaths', array(
            'redis_enabled' => (bool)Config::Get('redis.enabled'),
            'redis_database' => (int)Config::Get('redis.database'),
            'smarty_compiled' => (string)Config::Get('path.smarty.compiled'),
            'assets_cache' => (string)Config::Get('path.smarty.cache'),
            'cache_type' => \Imaginaria\Cache\Cache::GetBackendType(),
        ));
        $this->SetTemplate('admin/cache.tpl');
    }

    /* ---------------------------------------------------------------------
     * Очередь писем
     * ------------------------------------------------------------------- */

    protected function GetMailQueueStatusMeta(): array
    {
        return array(
            'pending' => array('label' => 'Запланировано', 'class' => 'adm-badge-info'),
            'running' => array('label' => 'Отправляется', 'class' => 'adm-badge-warning'),
            'sent' => array('label' => 'Отправлено', 'class' => 'adm-badge-success'),
            'failed' => array('label' => 'Ошибка', 'class' => 'adm-badge-danger'),
            'cancelled' => array('label' => 'Отменено', 'class' => 'adm-badge-muted'),
        );
    }

    /**
     * Человекочитаемые названия источников (типов) писем.
     */
    protected function GetMailKindLabels(): array
    {
        return array(
            'comment_new' => 'Комментарий к топику',
            'comment_reply' => 'Ответ на комментарий',
            'topic_new' => 'Новый топик в блоге',
            'registration' => 'Регистрация',
            'registration_activate' => 'Регистрация (активация)',
            'reactivation' => 'Повторная активация',
            'invite' => 'Приглашение',
            'talk_new' => 'Личное сообщение',
            'talk_comment_new' => 'Комментарий в личном сообщении',
            'user_friend_new' => 'Заявка в друзья',
            'blog_invite_new' => 'Приглашение в блог',
            'reminder_code' => 'Сброс пароля (код)',
            'reminder_password' => 'Сброс пароля (новый пароль)',
            'wall_new' => 'Сообщение на стене',
            'wall_reply' => 'Ответ на стене',
            'user_changemail_from' => 'Смена email (подтверждение старого)',
            'user_changemail_to' => 'Смена email (подтверждение нового)',
            'changemail.changemail' => 'Смена email (плагин)',
            'castuser.comment' => 'Упоминание в комментарии',
            'castuser.topic' => 'Упоминание в топике',
            'complaint.complaint' => 'Жалоба',
        );
    }

    protected function EventMailQueueLegacy(): void
    {
        $aParams = array_map('strval', $this->GetParams());
        $sQuery = (string)($_SERVER['QUERY_STRING'] ?? '');
        $sUrl = Router::GetPath('admin') . 'mailer/';
        if ($aParams) {
            $sUrl .= implode('/', array_map('rawurlencode', $aParams)) . '/';
        }
        if ($sQuery !== '') {
            $sUrl .= '?' . $sQuery;
        }
        Router::Location($sUrl);
    }

    protected function EventMailer()
    {
        $this->sAdminSection = 'mailer';
        $this->sAdminTitle = 'Очередь писем';
        $this->Viewer()->AddHtmlTitle('Очередь писем');

        $aStatusMeta = $this->GetMailQueueStatusMeta();
        $aKindLabels = $this->GetMailKindLabels();

        $sMailParam = trim((string)$this->GetParam(0));
        if ($sMailParam !== '' && ctype_digit($sMailParam)) {
            $oMail = $this->MailQueue()->GetById((int)$sMailParam);
            if (!$oMail) {
                $this->AdminError('Письмо не найдено.');
                $this->Redirect('mailer');
            }
            $sStatus = (string)$oMail->getStatus();
            $aMeta = $aStatusMeta[$sStatus] ?? array('label' => $sStatus, 'class' => 'adm-badge-muted');
            $sKind = trim((string)$oMail->getMailKind());
            $this->Viewer()->Assign('oMail', $oMail);
            $this->Viewer()->Assign('sMailStatusLabel', $aMeta['label']);
            $this->Viewer()->Assign('sMailStatusClass', $aMeta['class']);
            $this->Viewer()->Assign('sMailKindLabel', $sKind !== '' ? ($aKindLabels[$sKind] ?? $sKind) : '—');
            $this->SetTemplate('admin/mailer_item.tpl');
            return;
        }

        $aFilter = array(
            'status' => (string)getRequestStr('status', '', 'get'),
            'to' => trim((string)getRequestStr('to', '', 'get')),
            'type' => trim((string)getRequestStr('type', '', 'get')),
        );
        if (!isset($aStatusMeta[$aFilter['status']])) {
            $aFilter['status'] = '';
        }
        $aRawKindCounts = $this->MailQueue()->GetAdminKindCounts();
        $aAllowedKinds = array();
        foreach (array_keys($aRawKindCounts) as $sKindKey) {
            if ((string)$sKindKey !== '') {
                $aAllowedKinds[] = (string)$sKindKey;
            }
        }
        if ($aFilter['type'] === '__none__') {
            if (!array_key_exists('', $aRawKindCounts)) {
                $aFilter['type'] = '';
            }
        } elseif ($aFilter['type'] !== '' && !in_array($aFilter['type'], $aAllowedKinds, true)) {
            $aFilter['type'] = '';
        }

        $aSortAllowed = array('id', 'to', 'status', 'attempts');
        $sSort = getRequestStr('sort', 'id', 'get');
        if (!in_array($sSort, $aSortAllowed, true)) {
            $sSort = 'id';
        }
        $sOrder = strtolower((string)getRequestStr('order', 'desc', 'get')) === 'asc' ? 'asc' : 'desc';
        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage('mail_queue_per_page', 30);

        $iCount = 0;
        $aMails = $this->MailQueue()->GetAdminList($iCount, $aFilter, $sSort, $sOrder, $iPage, $iPerPage);
        foreach ($aMails as &$aMail) {
            $sStatus = (string)($aMail['status'] ?? '');
            $aMeta = $aStatusMeta[$sStatus] ?? array('label' => $sStatus, 'class' => 'adm-badge-muted');
            $aMail['status_label'] = $aMeta['label'];
            $aMail['status_class'] = $aMeta['class'];
            $sKind = trim((string)($aMail['mail_kind'] ?? ''));
            $aMail['kind_key'] = $sKind;
            $aMail['kind_label'] = $sKind !== '' ? ($aKindLabels[$sKind] ?? $sKind) : '—';

            if ($sStatus === 'sent') {
                $aMail['when_kind'] = 'sent';
                $aMail['when_label'] = 'Отправлено';
                $aMail['when_value'] = (string)($aMail['date_sent'] ?: $aMail['date_updated']);
            } elseif ($sStatus === 'failed' || $sStatus === 'cancelled') {
                $aMail['when_kind'] = $sStatus;
                $aMail['when_label'] = $aMeta['label'];
                $aMail['when_value'] = (string)($aMail['date_updated'] ?: $aMail['date_created']);
            } elseif ($sStatus === 'running') {
                $aMail['when_kind'] = 'running';
                $aMail['when_label'] = 'Отправляется';
                $aMail['when_value'] = (string)($aMail['run_at'] ?: $aMail['date_created']);
            } else {
                $aMail['when_kind'] = 'scheduled';
                $aMail['when_label'] = 'Запланировано';
                $aMail['when_value'] = (string)($aMail['run_at'] ?: $aMail['date_created']);
            }
        }
        unset($aMail);

        $aRawCounts = $this->MailQueue()->GetAdminStatusCounts();
        $aStatusCounts = array('total' => array_sum($aRawCounts));
        $aStatusLabels = array();
        foreach ($aStatusMeta as $sKey => $aMeta) {
            $aStatusCounts[$sKey] = (int)($aRawCounts[$sKey] ?? 0);
            $aStatusLabels[$sKey] = $aMeta['label'];
        }

        $aQuery = array_filter($aFilter, static fn($v) => $v !== '' && $v !== null);
        $aQuery['sort'] = $sSort;
        $aQuery['order'] = $sOrder;
        $aSortUrls = array();
        foreach ($aSortAllowed as $sKey) {
            $aQ = $aQuery;
            $aQ['sort'] = $sKey;
            $aQ['order'] = ($sSort === $sKey && $sOrder === 'asc') ? 'desc' : 'asc';
            $aSortUrls[$sKey] = Router::GetPath('admin') . 'mailer/?' . http_build_query($aQ);
        }

        $aStatusTabs = array();
        foreach (array('' => 'Все') + $aStatusLabels as $sKey => $sLabel) {
            $aQ = $aQuery;
            if ($sKey === '') {
                unset($aQ['status']);
            } else {
                $aQ['status'] = $sKey;
            }
            $aStatusTabs[] = array(
                'key' => $sKey,
                'label' => $sLabel,
                'count' => $sKey === '' ? $aStatusCounts['total'] : $aStatusCounts[$sKey],
                'active' => $aFilter['status'] === $sKey,
                'url' => Router::GetPath('admin') . 'mailer/?' . http_build_query($aQ),
            );
        }

        $aKindOptions = array();
        foreach ($aKindLabels as $sKindKey => $sKindLabel) {
            if (!empty($aRawKindCounts[$sKindKey])) {
                $aKindOptions[] = array('key' => $sKindKey, 'label' => $sKindLabel);
            }
        }
        $aUnknownKindKeys = array();
        foreach ($aRawKindCounts as $sKindKey => $iKindCount) {
            if ($sKindKey !== '' && !isset($aKindLabels[$sKindKey]) && $iKindCount > 0) {
                $aUnknownKindKeys[] = $sKindKey;
            }
        }
        sort($aUnknownKindKeys);
        foreach ($aUnknownKindKeys as $sKindKey) {
            $aKindOptions[] = array('key' => $sKindKey, 'label' => $sKindKey);
        }
        if (!empty($aRawKindCounts[''])) {
            $aKindOptions[] = array('key' => '__none__', 'label' => 'Без типа');
        }

        $this->Viewer()->Assign('aMails', $aMails);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('aFilter', $aFilter);
        $this->Viewer()->Assign('aStatusTabs', $aStatusTabs);
        $this->Viewer()->Assign('aStatusCounts', $aStatusCounts);
        $this->Viewer()->Assign('aKindOptions', $aKindOptions);
        $this->Viewer()->Assign('sSort', $sSort);
        $this->Viewer()->Assign('sOrder', $sOrder);
        $this->Viewer()->Assign('aSortUrls', $aSortUrls);
        $this->Viewer()->Assign('aPaging', $this->MakePaging(
            $iCount,
            $iPage,
            $iPerPage,
            Router::GetPath('admin') . 'mailer/',
            $aQuery,
            true
        ));
        $this->SetTemplate('admin/mailer.tpl');
    }

    /* ---------------------------------------------------------------------
     * Пользователи
     * ------------------------------------------------------------------- */

    protected function EventUsers()
    {
        $this->sAdminSection = 'users';
        $this->sAdminTitle = 'Пользователи';

        $sParam = trim((string)$this->GetParam(0));
        if ($sParam === 'add') {
            $this->sAdminTitle = 'Создать пользователя';
            $this->Viewer()->AddHtmlTitle('Создать пользователя');
            $this->RunUserCreate();
            return;
        }
        if ($sParam !== '' && ctype_digit($sParam)) {
            $this->Viewer()->AddHtmlTitle('Пользователи');
            $this->RunUserProfile((int)$sParam);
            return;
        }
        $this->Viewer()->AddHtmlTitle('Пользователи');

        if (isPost('bulk_action')) {
            $this->HandleUsersBulk();
        }

        $aFilter = $this->GetUsersAdminFilter('get');
        $aSortAllowed = array('id', 'login', 'register', 'activate', 'mail', 'last', 'topics', 'comments', 'votes');
        list($sSort, $sOrder) = $this->GetUsersAdminSort('get', $aSortAllowed);
        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage();

        $iCount = 0;
        $aUsers = $this->Admin()->GetUsersAdmin($iCount, $aFilter, $sSort, $sOrder, $iPage, $iPerPage);
        $aQuery = $this->MakeUsersAdminQuery($aFilter, $sSort, $sOrder);
        $aSortUrls = array();
        foreach ($aSortAllowed as $sKey) {
            $aQ = $aQuery;
            $aQ['sort'] = $sKey;
            $aQ['order'] = ($sSort === $sKey && $sOrder === 'asc') ? 'desc' : 'asc';
            $aSortUrls[$sKey] = Router::GetPath('admin') . 'users/?' . http_build_query($aQ);
        }

        $iNow = time();
        $aDatePresets = array(
            'today' => array('label' => 'За сегодня', 'from' => date('Y-m-d', $iNow), 'to' => date('Y-m-d', $iNow)),
            '3d' => array('label' => 'За 3 дня', 'from' => date('Y-m-d', $iNow - 86400 * 2), 'to' => date('Y-m-d', $iNow)),
            'week' => array('label' => 'За неделю', 'from' => date('Y-m-d', $iNow - 86400 * 6), 'to' => date('Y-m-d', $iNow)),
            'month' => array('label' => 'За месяц', 'from' => date('Y-m-d', $iNow - 86400 * 29), 'to' => date('Y-m-d', $iNow)),
        );
        $this->Viewer()->Assign('aDatePresets', $aDatePresets);
        $this->Viewer()->Assign('aSortUrls', $aSortUrls);
        $this->Viewer()->Assign('aUsers', $aUsers);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('aFilter', $aFilter);
        $this->Viewer()->Assign('sSort', $sSort);
        $this->Viewer()->Assign('sOrder', $sOrder);
        $this->Viewer()->Assign('aPaging', $this->MakePaging($iCount, $iPage, $iPerPage, Router::GetPath('admin') . 'users/', $aQuery, true));
        $this->SetTemplate('admin/users.tpl');
    }

    /**
     * Фильтры списка пользователей из GET (страница) или POST (bulk-форма).
     *
     * @return array<string,string>
     */
    protected function GetUsersAdminFilter(string $sType = 'get'): array
    {
        return array(
            'login' => trim((string)getRequestStr('login', '', $sType)),
            'email' => trim((string)getRequestStr('email', '', $sType)),
            'activate' => getRequestStr('activate', '', $sType),
            'admin' => getRequestStr('admin', '', $sType),
            'banned' => getRequestStr('banned', '', $sType),
            'dead_souls' => getRequestStr('dead_souls', '', $sType),
            'date_from' => trim((string)getRequestStr('date_from', '', $sType)),
            'date_to' => trim((string)getRequestStr('date_to', '', $sType)),
        );
    }

    /**
     * Сортировка списка пользователей из GET или POST.
     *
     * @param array<int,string> $aSortAllowed
     * @return array{0:string,1:string}
     */
    protected function GetUsersAdminSort(string $sType = 'get', array $aSortAllowed = array()): array
    {
        if (!$aSortAllowed) {
            $aSortAllowed = array('id', 'login', 'register', 'activate', 'mail', 'last', 'topics', 'comments', 'votes');
        }
        $sSort = getRequestStr('sort', 'id', $sType);
        if (!in_array($sSort, $aSortAllowed, true)) {
            $sSort = 'id';
        }
        $sOrder = strtolower((string)getRequestStr('order', 'asc', $sType)) === 'desc' ? 'desc' : 'asc';
        return array($sSort, $sOrder);
    }

    /**
     * Query-параметры фильтра/сортировки/страницы для ссылок пагинации и редиректа.
     *
     * @param array<string,string> $aFilter
     * @return array<string,string|int>
     */
    protected function MakeUsersAdminQuery(array $aFilter, string $sSort, string $sOrder, int $iPage = 0): array
    {
        $aQuery = array_filter($aFilter, static fn($v) => $v !== '' && $v !== null);
        $aQuery['sort'] = $sSort;
        $aQuery['order'] = $sOrder;
        if ($iPage > 1) {
            $aQuery['page'] = $iPage;
        }
        return $aQuery;
    }

    protected function HandleUsersBulk(): void
    {
        $this->Security()->ValidateSendForm();
        $aFilter = $this->GetUsersAdminFilter('post');
        list($sSort, $sOrder) = $this->GetUsersAdminSort('post');
        $sAction = getRequestStr('bulk_action', '', 'post');
        $aIds = getRequest('ids', array(), 'post');
        if (!is_array($aIds)) {
            $aIds = array();
        }
        $aIds = array_values(array_unique(array_filter(array_map('intval', $aIds))));
        if (!$aIds) {
            $this->AdminError('Не выбрано ни одного пользователя.');
            $aQuery = $this->MakeUsersAdminQuery($aFilter, $sSort, $sOrder);
            $this->Redirect('users', $aQuery ? '?' . http_build_query($aQuery) : '');
        }

        $iSelfId = (int)$this->oUserCurrent->getId();
        $iDays = max(0, (int)getRequestStr('ban_days', '0', 'post'));
        $sComment = trim((string)getRequestStr('ban_comment', '', 'post'));
        $iDone = 0;
        $aErrors = array();
        $aAffectedIds = array();
        $aDeletedIds = array();
        $aAffectedLogins = array();

        foreach ($aIds as $iUserId) {
            $oUser = $this->User()->GetUserById($iUserId);
            if (!$oUser) {
                continue;
            }
            switch ($sAction) {
                case 'ban':
                    if ($iUserId === $iSelfId || $oUser->isAdministrator()) {
                        $aErrors[] = "Нельзя банить администратора или себя ({$oUser->getLogin()}).";
                        break;
                    }
                    if ($this->Admin()->SetUserBan($iUserId, $iDays, $sComment)) {
                        $iDone++;
                        $aAffectedIds[] = $iUserId;
                        $aAffectedLogins[] = $oUser->getLogin();
                    }
                    break;
                case 'unban':
                    if ($this->Admin()->ClearUserBan($iUserId)) {
                        $iDone++;
                        $aAffectedIds[] = $iUserId;
                        $aAffectedLogins[] = $oUser->getLogin();
                    }
                    break;
                case 'activate':
                    if ($this->Admin()->ActivateUser($iUserId)) {
                        $iDone++;
                        $aAffectedIds[] = $iUserId;
                        $aAffectedLogins[] = $oUser->getLogin();
                    }
                    break;
                case 'admin_add':
                    if ($this->Admin()->IsUserBanned($iUserId)) {
                        $aErrors[] = "Нельзя выдать права администратора забаненному ({$oUser->getLogin()}).";
                        break;
                    }
                    if ($this->Admin()->SetAdministrator($iUserId, true, $iSelfId)) {
                        $iDone++;
                        $aAffectedIds[] = $iUserId;
                        $aAffectedLogins[] = $oUser->getLogin();
                    }
                    break;
                case 'admin_remove':
                    if ($iUserId === $iSelfId) {
                        $aErrors[] = 'Нельзя снять права администратора с себя.';
                        break;
                    }
                    if ($this->Admin()->SetAdministrator($iUserId, false, $iSelfId)) {
                        $iDone++;
                        $aAffectedIds[] = $iUserId;
                        $aAffectedLogins[] = $oUser->getLogin();
                    } else {
                        $aErrors[] = "Не удалось снять права администратора ({$oUser->getLogin()}); возможно, это последний администратор.";
                    }
                    break;
                case 'delete':
                    if ($iUserId === $iSelfId || $oUser->isAdministrator()) {
                        $aErrors[] = "Нельзя удалить администратора или себя ({$oUser->getLogin()}).";
                        break;
                    }
                    if ($this->Admin()->DeleteUser($iUserId, $iSelfId)) {
                        $iDone++;
                        $aAffectedIds[] = $iUserId;
                        $aDeletedIds[] = $iUserId;
                        $aAffectedLogins[] = $oUser->getLogin();
                    }
                    break;
            }
        }

        if ($aAffectedLogins) {
            $iAffected = count($aAffectedLogins);
            $sLogins = implode(', ', $aAffectedLogins);
            switch ($sAction) {
                case 'ban':
                    $sMessage = $iAffected === 1 ? "Забанен пользователь {$sLogins}" : "Забанены пользователи: {$sLogins}";
                    break;
                case 'unban':
                    $sMessage = $iAffected === 1 ? "Разбанен пользователь {$sLogins}" : "Разбанены пользователи: {$sLogins}";
                    break;
                case 'activate':
                    $sMessage = $iAffected === 1 ? "Активирован пользователь {$sLogins}" : "Активированы пользователи: {$sLogins}";
                    break;
                case 'admin_add':
                    $sMessage = "Выданы права администратора: {$sLogins}";
                    break;
                case 'admin_remove':
                    $sMessage = "Сняты права администратора: {$sLogins}";
                    break;
                case 'delete':
                    $sMessage = $iAffected === 1 ? "Удалён пользователь {$sLogins}" : "Удалены пользователи: {$sLogins}";
                    break;
                default:
                    $sMessage = "Выполнено действий: {$iAffected}.";
                    break;
            }
            $this->AdminNotice($sMessage);

            if (in_array($sAction, array('ban', 'unban', 'delete', 'admin_add', 'admin_remove'), true)) {
                $aLogContext = array(
                    'source' => 'users_bulk',
                    'action' => $sAction,
                    'target_user_ids' => $aAffectedIds,
                    'target_logins' => $aAffectedLogins,
                    'count' => $iAffected,
                );
                if ($sAction === 'ban') {
                    $aLogContext['days'] = $iDays;
                    $aLogContext['unlimited'] = $iDays <= 0;
                    $aLogContext['comment'] = $sComment;
                }
                $this->LogAdminAction('info', 'admin.user.' . $sAction, $aLogContext);
            }
        }
        foreach ($aErrors as $sError) {
            $this->AdminError($sError);
        }

        $iPerPage = $this->GetAdminPerPage();
        if ($sAction === 'delete') {
            if ($aDeletedIds) {
                $iPrevId = $this->Admin()->GetPreviousUserId(min($aDeletedIds), $aFilter);
                $iTargetPage = $iPrevId ? $this->Admin()->GetUsersPageByUserId($iPrevId, $iPerPage, $aFilter) : 1;
            } else {
                $iTargetPage = $this->Admin()->GetUsersPageByUserId(min($aIds), $iPerPage, $aFilter);
            }
        } else {
            $aAnchorIds = $aAffectedIds ?: $aIds;
            $iTargetPage = $this->Admin()->GetUsersPageByUserId(min($aAnchorIds), $iPerPage, $aFilter);
        }
        $aQuery = $this->MakeUsersAdminQuery($aFilter, $sSort, $sOrder, $iTargetPage);
        $this->Redirect('users', $aQuery ? '?' . http_build_query($aQuery) : '');
    }

    protected function RunUserCreate(): void
    {
        $aCreate = array(
            'login' => '',
            'mail' => '',
            'profile_name' => '',
            'password' => '',
            'profile_sex' => 'other',
            'profile_birthday' => '',
            'profile_country' => '',
            'profile_region' => '',
            'profile_city' => '',
            'profile_about' => '',
            'activate' => false,
            'with_blog' => false,
            'send_email' => false,
        );

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $aCreate = array(
                'login' => trim((string)getRequestStr('login', '', 'post')),
                'mail' => trim((string)getRequestStr('mail', '', 'post')),
                'profile_name' => trim((string)getRequestStr('profile_name', '', 'post')),
                'password' => (string)getRequestStr('password', '', 'post'),
                'profile_sex' => (string)getRequestStr('profile_sex', 'other', 'post'),
                'profile_birthday' => trim((string)getRequestStr('profile_birthday', '', 'post')),
                'profile_country' => trim((string)getRequestStr('profile_country', '', 'post')),
                'profile_region' => trim((string)getRequestStr('profile_region', '', 'post')),
                'profile_city' => trim((string)getRequestStr('profile_city', '', 'post')),
                'profile_about' => trim((string)getRequestStr('profile_about', '', 'post')),
                'activate' => isPost('activate'),
                'with_blog' => isPost('with_blog'),
                'send_email' => isPost('send_email'),
            );

            if (!in_array($aCreate['profile_sex'], array('man', 'woman', 'other'), true)) {
                $aCreate['profile_sex'] = 'other';
            }

            $aErrors = array();
            if ($aCreate['login'] === '' || !$this->User()->CheckLogin($aCreate['login'])) {
                $aErrors[] = 'Некорректный логин.';
            } elseif ($this->User()->GetUserByLogin($aCreate['login'])) {
                $aErrors[] = 'Логин уже занят.';
            }
            if ($aCreate['mail'] === '' || !filter_var($aCreate['mail'], FILTER_VALIDATE_EMAIL)) {
                $aErrors[] = 'Некорректный email.';
            } elseif ($this->User()->GetUserByMail($aCreate['mail'])) {
                $aErrors[] = 'Email уже используется.';
            }
            if (mb_strlen($aCreate['profile_name'], 'UTF-8') > 50) {
                $aErrors[] = 'Имя не должно превышать 50 символов.';
            }
            if (mb_strlen($aCreate['password'], 'UTF-8') < 5) {
                $aErrors[] = 'Пароль должен быть не короче 5 символов.';
            }

            if (!$aErrors) {
                $oUser = Engine::GetEntity('User');
                $oUser->setLogin($aCreate['login']);
                $oUser->setPassword(func_encrypt($aCreate['password']));
                $oUser->setMail($aCreate['mail']);
                $oUser->setDateRegister(date('Y-m-d H:i:s'));
                $oUser->setIpRegister(func_getIp());
                $oUser->setActivate($aCreate['activate'] ? 1 : 0);
                $oUser->setActivateKey($aCreate['activate'] ? null : md5(generateRandomString() . time()));

                $oCreated = $this->User()->Add($oUser);
                if ($oCreated) {
                    $iNewUserId = (int)$oCreated->getId();
                    $oNewUser = $this->User()->GetUserById($iNewUserId);
                    if ($oNewUser) {
                        $oNewUser->setProfileName($aCreate['profile_name'] !== '' ? $aCreate['profile_name'] : null);
                        $oNewUser->setProfileSex($aCreate['profile_sex']);
                        $oNewUser->setProfileBirthday(
                            $aCreate['profile_birthday'] !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $aCreate['profile_birthday'])
                                ? $aCreate['profile_birthday'] . ' 00:00:00'
                                : null
                        );
                        $oNewUser->setProfileCountry($aCreate['profile_country'] !== '' ? $aCreate['profile_country'] : null);
                        $oNewUser->setProfileRegion($aCreate['profile_region'] !== '' ? $aCreate['profile_region'] : null);
                        $oNewUser->setProfileCity($aCreate['profile_city'] !== '' ? $aCreate['profile_city'] : null);
                        $oNewUser->setProfileAbout($aCreate['profile_about'] !== '' ? $aCreate['profile_about'] : null);
                        $oNewUser->setProfileDate(date('Y-m-d H:i:s'));
                        if ($aCreate['activate']) {
                            $oNewUser->setDateActivate(date('Y-m-d H:i:s'));
                        }
                        $this->User()->Update($oNewUser);

                        if ($aCreate['with_blog']) {
                            $this->Blog()->EnsurePersonalBlog($oNewUser);
                        }
                        if ($aCreate['send_email']) {
                            if ($aCreate['activate']) {
                                $this->Notify()->SendRegistration($oNewUser, $aCreate['password']);
                            } else {
                                $this->Notify()->SendRegistrationActivate($oNewUser, $aCreate['password']);
                            }
                        }

                        $this->LogAdminAction('info', 'admin.user.create', array(
                            'target_user_id' => $iNewUserId,
                            'target_login' => $aCreate['login'],
                            'target_email' => $aCreate['mail'],
                            'activated' => $aCreate['activate'],
                            'with_blog' => $aCreate['with_blog'],
                            'send_email' => $aCreate['send_email'],
                        ));
                        $this->AdminNotice('Пользователь создан.');
                        Router::Location(Router::GetPath('admin') . 'users/' . $iNewUserId . '/');
                    }
                    $aErrors[] = 'Пользователь создан, но не удалось загрузить профиль.';
                } else {
                    $aErrors[] = 'Не удалось создать пользователя.';
                }
            }

            foreach ($aErrors as $sError) {
                Message::AddError($sError);
            }
        }

        $this->Viewer()->Assign('aCreate', $aCreate);
        $this->SetTemplate('admin/user_create.tpl');
    }

    protected function RunUserProfile(int $iUserId): void
    {
        $oUser = $this->User()->GetUserById($iUserId);
        if (!$oUser) {
            $this->EventNotFound();
            return;
        }

        if (isPost('action')) {
            $this->HandleUserAction($oUser);
            return;
        }

        $sTab = trim((string)$this->GetParam(1));
        if ($sTab === '') {
            $sTab = 'info';
        }
        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage();

        $this->Viewer()->Assign('oUserProfile', $oUser);
        $this->Viewer()->Assign('aUserBan', $this->Admin()->GetUserBan($iUserId));
        $this->Viewer()->Assign('bUserIsAdmin', $this->Admin()->IsAdministrator($iUserId));
        $this->Viewer()->Assign('aVoteStat', $this->Admin()->GetUserVoteStat($iUserId));
        $this->Viewer()->Assign('sTab', $sTab);
        $this->Viewer()->Assign('sProfileBaseUrl', Router::GetPath('admin') . 'users/' . $iUserId . '/');
        $this->Viewer()->Assign('sGeneratedPassword', generateRandomString(10));
        $this->Viewer()->Assign('sBirthdayValue', substr((string)$oUser->getProfileBirthday(), 0, 10));

        if ($sTab === 'edit') {
            $aFields = $this->User()->getUserFields(null);
            $aValues = array();
            foreach ($this->User()->getUserFieldsValues($iUserId, true, null) as $oField) {
                $aValues[$oField->getId()] = $oField->getValue();
            }
            $this->Viewer()->Assign('aFields', $aFields);
            $this->Viewer()->Assign('aFieldValues', $aValues);
            $this->SetTemplate('admin/user_edit.tpl');
            return;
        }

        if ($sTab === 'blogs') {
            $aBlogs = $this->Blog()->GetBlogsByOwnerId($iUserId);
            if (!is_array($aBlogs)) {
                $aBlogs = array();
            }
            $oPersonal = $this->Blog()->GetPersonalBlogByUserId($iUserId);
            if ($oPersonal) {
                array_unshift($aBlogs, $oPersonal);
            }
            $this->Viewer()->Assign('aBlogs', $aBlogs);
        } elseif ($sTab === 'topics') {
            $aResult = $this->Topic()->GetTopicsByFilter(array('user_id' => $iUserId), $iPage, $iPerPage);
            $this->Viewer()->Assign('aTopics', $aResult['collection'] ?? array());
            $this->Viewer()->Assign('iItemsCount', (int)($aResult['count'] ?? 0));
            $this->Viewer()->Assign('aPaging', $this->MakePaging((int)($aResult['count'] ?? 0), $iPage, $iPerPage, Router::GetPath('admin') . 'users/' . $iUserId . '/topics/'));
        } elseif ($sTab === 'comments') {
            $aResult = $this->Comment()->GetCommentsByUserId($iUserId, 'topic', $iPage, $iPerPage);
            $this->Viewer()->Assign('aComments', $aResult['collection'] ?? array());
            $this->Viewer()->Assign('iItemsCount', (int)($aResult['count'] ?? 0));
            $this->Viewer()->Assign('aPaging', $this->MakePaging((int)($aResult['count'] ?? 0), $iPage, $iPerPage, Router::GetPath('admin') . 'users/' . $iUserId . '/comments/'));
        } elseif ($sTab === 'voted') {
            $this->Viewer()->Assign('aVoted', $this->Admin()->GetVotedByUser($iUserId, 100));
        } elseif ($sTab === 'votes') {
            $this->Viewer()->Assign('aVoted', $this->Admin()->GetVotesForUser($iUserId, 100));
        } else {
            $sTab = 'info';
            $this->Viewer()->Assign('sTab', 'info');
            $aFields = $this->User()->getUserFields(null);
            $aValues = array();
            foreach ($this->User()->getUserFieldsValues($iUserId, true, null) as $oField) {
                $aValues[$oField->getId()] = $oField->getValue();
            }
            $this->Viewer()->Assign('aFields', $aFields);
            $this->Viewer()->Assign('aFieldValues', $aValues);
            $this->Viewer()->Assign('iCountTopics', (int)$this->Topic()->GetCountTopicsPersonalByUser($iUserId, 1));
            $this->Viewer()->Assign('iCountComments', (int)$this->Comment()->GetCountCommentsByUserId($iUserId, 'topic'));
        }

        $this->SetTemplate('admin/user_profile.tpl');
    }

    protected function HandleUserAction(ModuleUser_EntityUser $oUser): void
    {
        $this->Security()->ValidateSendForm();
        $sAction = getRequestStr('action', '', 'post');
        $iUserId = (int)$oUser->getId();
        $iSelfId = (int)$this->oUserCurrent->getId();
        $sBack = Router::GetPath('admin') . 'users/' . $iUserId . '/';

        if ($sAction === 'ban') {
            if ($iUserId === $iSelfId || $oUser->isAdministrator()) {
                $this->AdminError('Нельзя банить администратора или себя.');
            } else {
                $iDays = max(0, (int)getRequestStr('ban_days', '0', 'post'));
                $sComment = trim((string)getRequestStr('ban_comment', '', 'post'));
                if ($this->Admin()->SetUserBan($iUserId, $iDays, $sComment)) {
                    $this->LogAdminAction('info', 'admin.user.ban', array(
                        'source' => 'user_profile',
                        'target_user_id' => $iUserId,
                        'target_login' => (string)$oUser->getLogin(),
                        'days' => $iDays,
                        'unlimited' => $iDays <= 0,
                        'comment' => $sComment,
                    ));
                    $this->AdminNotice('Пользователь забанен.');
                } else {
                    $this->AdminError('Не удалось забанить пользователя.');
                }
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'unban') {
            if ($this->Admin()->ClearUserBan($iUserId)) {
                $this->LogAdminAction('info', 'admin.user.unban', array(
                    'source' => 'user_profile',
                    'target_user_id' => $iUserId,
                    'target_login' => (string)$oUser->getLogin(),
                ));
                $this->AdminNotice('Бан снят.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'admin_add') {
            if ($this->Admin()->IsUserBanned($iUserId)) {
                $this->AdminError('Нельзя выдать права администратора забаненному пользователю.');
            } elseif ($this->Admin()->SetAdministrator($iUserId, true, $iSelfId)) {
                $this->LogAdminAction('info', 'admin.user.admin_add', array(
                    'source' => 'user_profile',
                    'target_user_id' => $iUserId,
                    'target_login' => (string)$oUser->getLogin(),
                ));
                $this->AdminNotice('Права администратора выданы.');
            } else {
                $this->AdminError('Не удалось выдать права администратора.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'admin_remove') {
            if ($this->Admin()->SetAdministrator($iUserId, false, $iSelfId)) {
                $this->LogAdminAction('info', 'admin.user.admin_remove', array(
                    'source' => 'user_profile',
                    'target_user_id' => $iUserId,
                    'target_login' => (string)$oUser->getLogin(),
                ));
                $this->AdminNotice('Права администратора сняты.');
            } else {
                $this->AdminError('Не удалось снять права администратора.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'activate') {
            if ($this->Admin()->ActivateUser($iUserId)) {
                $this->AdminNotice('Пользователь активирован.');
            } else {
                $this->AdminError('Не удалось активировать пользователя.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'reset_password') {
            if ($this->Admin()->SendPasswordReset($oUser)) {
                $this->AdminNotice('Письмо со ссылкой для сброса пароля отправлено.');
            } else {
                $this->AdminError('Не удалось создать сброс пароля.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'set_password') {
            $sPassword = (string)getRequestStr('new_password', '', 'post');
            if (mb_strlen($sPassword, 'UTF-8') < 5) {
                $this->AdminError('Пароль должен быть не короче 5 символов.');
                $this->Redirect('users', $iUserId . '/');
            }
            $oUser->setPassword(func_encrypt($sPassword));
            if ($this->User()->Update($oUser)) {
                if ($iUserId !== $iSelfId) {
                    $this->Admin()->DropUserSessions($iUserId);
                }
                $this->AdminNotice('Пароль установлен.');
            } else {
                $this->AdminError('Не удалось установить пароль.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'send_message') {
            $sTitle = trim((string)getRequestStr('message_title', '', 'post'));
            $sText = trim((string)getRequestStr('message_text', '', 'post'));
            if ($sTitle === '' || $sText === '') {
                $this->AdminError('Укажите тему и текст сообщения.');
            } elseif ($this->Talk()->SendTalk($sTitle, $sText, $this->oUserCurrent, array($oUser), true, false)) {
                $this->AdminNotice('Сообщение отправлено.');
            } else {
                $this->AdminError('Не удалось отправить сообщение.');
            }
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'save_profile') {
            $this->SaveUserProfile($oUser);
            $this->Redirect('users', $iUserId . '/');
        } elseif ($sAction === 'delete') {
            if ($this->Admin()->DeleteUser($iUserId, $iSelfId)) {
                $this->LogAdminAction('info', 'admin.user.delete', array(
                    'source' => 'user_profile',
                    'target_user_id' => $iUserId,
                    'target_login' => (string)$oUser->getLogin(),
                ));
                $this->AdminNotice('Пользователь удалён.');
                $iPrevId = $this->Admin()->GetPreviousUserId($iUserId);
                $iTargetPage = $iPrevId ? $this->Admin()->GetUsersPageByUserId($iPrevId, $this->GetAdminPerPage()) : 1;
                $this->Redirect('users', $iTargetPage > 1 ? '?page=' . $iTargetPage : '');
            }
            $this->AdminError('Нельзя удалить администратора, себя или пользователя не удалось удалить.');
            $this->Redirect('users', $iUserId . '/');
        }

        $this->Redirect('users', $iUserId . '/');
    }

    protected function SaveUserProfile(ModuleUser_EntityUser $oUser): void
    {
        $iUserId = (int)$oUser->getId();
        $sLogin = trim((string)getRequestStr('login', '', 'post'));
        $sMail = trim((string)getRequestStr('mail', '', 'post'));

        if ($sLogin === '' || !$this->User()->CheckLogin($sLogin)) {
            $this->AdminError('Некорректный логин.');
            return;
        }
        $oLoginUser = $this->User()->GetUserByLogin($sLogin);
        if ($oLoginUser && (int)$oLoginUser->getId() !== $iUserId) {
            $this->AdminError('Логин уже занят.');
            return;
        }
        if ($sMail === '' || !filter_var($sMail, FILTER_VALIDATE_EMAIL)) {
            $this->AdminError('Некорректный email.');
            return;
        }
        $oMailUser = $this->User()->GetUserByMail($sMail);
        if ($oMailUser && (int)$oMailUser->getId() !== $iUserId) {
            $this->AdminError('Email уже используется.');
            return;
        }
        $sOldLogin = (string)$oUser->getLogin();
        $oUser->setMail($sMail);
        $oUser->setProfileName(trim((string)getRequestStr('profile_name', '', 'post')) ?: null);
        $sSex = (string)getRequestStr('profile_sex', 'other', 'post');
        $oUser->setProfileSex(in_array($sSex, array('man', 'woman', 'other'), true) ? $sSex : 'other');
        $sBirthday = trim((string)getRequestStr('profile_birthday', '', 'post'));
        $oUser->setProfileBirthday($sBirthday !== '' && preg_match('/^\d{4}-\d{2}-\d{2}$/', $sBirthday) ? $sBirthday . ' 00:00:00' : null);
        $oUser->setProfileCountry(trim((string)getRequestStr('profile_country', '', 'post')) ?: null);
        $oUser->setProfileRegion(trim((string)getRequestStr('profile_region', '', 'post')) ?: null);
        $oUser->setProfileCity(trim((string)getRequestStr('profile_city', '', 'post')) ?: null);
        $oUser->setProfileAbout(trim((string)getRequestStr('profile_about', '', 'post')) ?: null);
        $oUser->setProfileDate(date('Y-m-d H:i:s'));

        if (!$this->User()->Update($oUser)) {
            $this->AdminError('Не удалось сохранить профиль.');
            return;
        }
        if ($sLogin !== $sOldLogin) {
            $this->Admin()->UpdateUserLogin($iUserId, $sLogin);
        }

        $aData = array();
        foreach ($this->User()->getUserFields(null) as $iFieldId => $oField) {
            $aData[$iFieldId] = (string)getRequestStr('user_field_' . $iFieldId, '', 'post');
        }
        if ($aData) {
            $this->User()->setUserFieldsValues($iUserId, $aData);
        }
        $this->AdminNotice('Профиль сохранён.');
    }

    /* ---------------------------------------------------------------------
     * Топики
     * ------------------------------------------------------------------- */

    protected function EventTopics()
    {
        $this->sAdminSection = 'topics';
        $this->sAdminTitle = 'Посты';
        $this->Viewer()->AddHtmlTitle('Посты');

        $iPage = $this->GetPage();
        $iPerPage = max(1, (int)(Config::Get('module.admin.topics_per_page') ?: 20));
        $aFilter = array(
            'topic_id' => trim((string)getRequestStr('topic_id', '', 'get')),
            'author' => trim((string)getRequestStr('author', '', 'get')),
        );
        $aFilterSql = array();
        if ($aFilter['topic_id'] !== '') {
            $aFilterSql['topic_id'] = ctype_digit($aFilter['topic_id']) ? (int)$aFilter['topic_id'] : -1;
        }
        if ($aFilter['author'] !== '') {
            $aFilterSql['author'] = $aFilter['author'];
        }
        $iCount = 0;
        $aTopics = $this->Admin()->GetTopicsAdmin($iCount, $iPage, $iPerPage, $aFilterSql);
        $aQuery = array_filter($aFilter, static fn($v) => $v !== '');

        $this->Viewer()->Assign('aTopics', $aTopics);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('aFilter', $aFilter);
        $this->Viewer()->Assign('aPaging', $this->MakePaging($iCount, $iPage, $iPerPage, Router::GetPath('admin') . 'topics/', $aQuery, true));
        $this->SetTemplate('admin/topics.tpl');
    }

    /* ---------------------------------------------------------------------
     * Стена
     * ------------------------------------------------------------------- */

    protected function EventWall()
    {
        $this->sAdminSection = 'wall';
        $this->sAdminTitle = 'Стена';
        $this->Viewer()->AddHtmlTitle('Стена');

        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage('walls_per_page', 20);
        $iCount = 0;
        $aWallPosts = $this->Admin()->GetWallPostsAdmin($iCount, $iPage, $iPerPage);

        $this->Viewer()->Assign('aWallPosts', $aWallPosts);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('aPaging', $this->MakePaging($iCount, $iPage, $iPerPage, Router::GetPath('admin') . 'wall/', array(), true));
        $this->SetTemplate('admin/wall.tpl');
    }

    /* ---------------------------------------------------------------------
     * Теги
     * ------------------------------------------------------------------- */

    protected function EventTags()
    {
        $this->sAdminSection = 'tags';
        $this->sAdminTitle = 'Теги';
        $this->Viewer()->AddHtmlTitle('Теги');

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            if ($sAction === 'delete') {
                $sTag = trim((string)getRequestStr('tag', '', 'post'));
                if ($sTag === '') {
                    $this->AdminError('Не указан тег для удаления.');
                } else {
                    $iAffected = $this->Admin()->DeleteTag($sTag);
                    if ($iAffected < 0) {
                        $this->AdminError("Не удалось удалить тег «{$sTag}».");
                    } elseif ($iAffected > 0) {
                        $this->AdminNotice("Тег «{$sTag}» удалён (очищен у {$iAffected} топиков).");
                    } else {
                        $this->AdminNotice("Тег «{$sTag}» удалён.");
                    }
                }
            }

            $sBackMode = getRequestStr('mode', 'most', 'post') === 'latest' ? 'latest' : 'most';
            $iBackPage = max(1, (int)getRequestStr('page', '1', 'post'));
            $aQuery = array('mode' => $sBackMode);
            if ($iBackPage > 1) {
                $aQuery['page'] = $iBackPage;
            }
            Router::Location(Router::GetPath('admin') . 'tags/?' . http_build_query($aQuery));
        }

        $sMode = (string)getRequestStr('mode', 'most', 'get');
        $sMode = $sMode === 'latest' ? 'latest' : 'most';
        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage('tags_per_page', 30);
        $iCount = 0;
        $aTags = $this->Admin()->GetTagsAdmin($iCount, $sMode, $iPage, $iPerPage);

        $this->Viewer()->Assign('aTags', $aTags);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('sMode', $sMode);
        $this->Viewer()->Assign('iPage', $iPage);
        $this->Viewer()->Assign('aPaging', $this->MakePaging(
            $iCount,
            $iPage,
            $iPerPage,
            Router::GetPath('admin') . 'tags/',
            array('mode' => $sMode),
            true
        ));
        $this->SetTemplate('admin/tags.tpl');
    }

    /* ---------------------------------------------------------------------
     * Бан-лист
     * ------------------------------------------------------------------- */

    protected function EventBans()
    {
        $this->sAdminSection = 'bans';
        $this->sAdminTitle = 'Бан-лист';
        $this->Viewer()->AddHtmlTitle('Бан-лист');

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            if ($sAction === 'ban') {
                $sIdentity = trim((string)getRequestStr('identity', '', 'post'));
                $oUser = $this->FindUserByIdentity($sIdentity);
                if (!$oUser) {
                    $this->AdminError('Пользователь не найден по логину или email.');
                } elseif ((int)$oUser->getId() === (int)$this->oUserCurrent->getId()) {
                    $this->AdminError('Нельзя забанить себя.');
                } elseif ($oUser->isAdministrator()) {
                    $this->AdminError('Нельзя забанить администратора.');
                } else {
                    $sPeriod = getRequestStr('ban_period', 'unlim', 'post');
                    $iDays = $sPeriod === 'days' ? max(0, (int)getRequestStr('ban_days', '0', 'post')) : 0;
                    $sComment = trim((string)getRequestStr('ban_comment', '', 'post'));
                    if ($sPeriod === 'days' && $iDays <= 0) {
                        $this->AdminError('Укажите количество дней или выберите бессрочный бан.');
                    } elseif ($this->Admin()->SetUserBan($oUser->getId(), $iDays, $sComment)) {
                        $this->LogAdminAction('info', 'admin.user.ban', array(
                            'source' => 'ban_list',
                            'target_user_id' => (int)$oUser->getId(),
                            'target_login' => (string)$oUser->getLogin(),
                            'period' => $sPeriod,
                            'days' => $iDays,
                            'unlimited' => $iDays <= 0,
                            'comment' => $sComment,
                        ));
                        $this->AdminNotice('Пользователь забанен.');
                    } else {
                        $this->AdminError('Не удалось забанить пользователя.');
                    }
                }
            } elseif ($sAction === 'unban') {
                $iUserId = (int)getRequestStr('user_id', '0', 'post');
                if ($iUserId > 0 && $this->Admin()->ClearUserBan($iUserId)) {
                    $oBanUser = $this->User()->GetUserById($iUserId);
                    $this->LogAdminAction('info', 'admin.user.unban', array(
                        'source' => 'ban_list',
                        'target_user_id' => $iUserId,
                        'target_login' => $oBanUser ? (string)$oBanUser->getLogin() : '',
                    ));
                    $this->AdminNotice('Бан снят.');
                } else {
                    $this->AdminError('Не удалось снять бан.');
                }
            }
            $this->Redirect('bans');
        }

        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage();
        $iCount = 0;
        $aBans = $this->Admin()->GetBanList($iCount, $iPage, $iPerPage);
        $this->Viewer()->Assign('aBans', $aBans);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('aPaging', $this->MakePaging($iCount, $iPage, $iPerPage, Router::GetPath('admin') . 'bans/', array(), true));
        $this->SetTemplate('admin/bans.tpl');
    }

    /* ---------------------------------------------------------------------
     * Домены email
     * ------------------------------------------------------------------- */

    protected function EventEmailDomains()
    {
        $this->sAdminSection = 'emails';
        $this->sAdminTitle = 'Домены регистрации';
        $this->Viewer()->AddHtmlTitle('Домены регистрации');

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            if ($sAction === 'save') {
                $sDomain = (string)getRequestStr('domain', '', 'post');
                $sMode = getRequestStr('mode', 'allowed', 'post') === 'denied' ? 'denied' : 'allowed';
                $sComment = trim((string)getRequestStr('comment', '', 'post'));
                if ($this->Admin()->SaveEmailDomain($sDomain, $sMode === 'allowed', $sComment)) {
                    $this->AdminNotice('Домен сохранён.');
                } else {
                    $this->AdminError('Некорректный домен. Укажите домен после @, например mail.ru.');
                }
            } elseif ($sAction === 'delete') {
                $sDomain = (string)getRequestStr('domain', '', 'post');
                if ($this->Admin()->DeleteEmailDomain($sDomain)) {
                    $this->AdminNotice('Домен удалён.');
                } else {
                    $this->AdminError('Не удалось удалить домен.');
                }
            }
            $this->Redirect('emails');
        }

        $this->Viewer()->Assign('aDomains', $this->Admin()->GetEmailDomains());
        $this->Viewer()->Assign('sRestrictionsMode', EmailDomainPolicy::GetMode());
        $this->SetTemplate('admin/emails.tpl');
    }

    /* ---------------------------------------------------------------------
     * Блоги
     * ------------------------------------------------------------------- */

    protected function EventBlogs()
    {
        $this->sAdminSection = 'blogs';
        $this->sAdminTitle = 'Блоги';
        $this->Viewer()->AddHtmlTitle('Блоги');

        $bNonEmpty = getRequestStr('nonempty', '1', 'get') !== '0';
        $aTypes = $this->Admin()->GetBlogTypes($bNonEmpty);
        $iTotal = 0;
        $aTypeCounts = array();
        foreach ($aTypes as $aRow) {
            $iTotal += (int)$aRow['blog_cnt'];
            $aTypeCounts[(string)$aRow['blog_type']] = (int)$aRow['blog_cnt'];
        }
        $sType = (string)getRequestStr('type', 'all', 'get');
        if ($sType === '' || ($sType !== 'all' && !isset($aTypeCounts[$sType]))) {
            $sType = 'all';
        }
        $aSortAllowed = array('id', 'title', 'owner', 'last_post', 'type', 'users', 'votes', 'rating', 'topics');
        $sSort = getRequestStr('sort', 'last_post', 'get');
        if (!in_array($sSort, $aSortAllowed, true)) {
            $sSort = 'last_post';
        }
        $sOrder = strtolower((string)getRequestStr('order', 'desc', 'get')) === 'asc' ? 'asc' : 'desc';
        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage('blogs_per_page');
        $iCount = 0;
        $aBlogs = $this->Admin()->GetBlogsAdmin($iCount, $sType, $bNonEmpty, $sSort, $sOrder, $iPage, $iPerPage);

        $aQuery = array('type' => $sType, 'sort' => $sSort, 'order' => $sOrder);
        if (!$bNonEmpty) {
            $aQuery['nonempty'] = '0';
        }
        $aSortUrls = array();
        foreach ($aSortAllowed as $sKey) {
            $aQ = $aQuery;
            $aQ['sort'] = $sKey;
            $aQ['order'] = ($sSort === $sKey && $sOrder === 'asc') ? 'desc' : 'asc';
            $aSortUrls[$sKey] = Router::GetPath('admin') . 'blogs/?' . http_build_query($aQ);
        }

        $this->Viewer()->Assign('aBlogs', $aBlogs);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('iBlogsTotal', $iTotal);
        $this->Viewer()->Assign('aTypeCounts', $aTypeCounts);
        $this->Viewer()->Assign('sType', $sType);
        $this->Viewer()->Assign('bNonEmpty', $bNonEmpty);
        $this->Viewer()->Assign('sSort', $sSort);
        $this->Viewer()->Assign('sOrder', $sOrder);
        $this->Viewer()->Assign('aSortUrls', $aSortUrls);
        $this->Viewer()->Assign('aPaging', $this->MakePaging($iCount, $iPage, $iPerPage, Router::GetPath('admin') . 'blogs/', $aQuery, true));
        $this->SetTemplate('admin/blogs.tpl');
    }

    /* ---------------------------------------------------------------------
     * Инвайты
     * ------------------------------------------------------------------- */

    protected function EventInvites()
    {
        $this->sAdminSection = 'invites';
        $this->sAdminTitle = 'Инвайты';
        $this->Viewer()->AddHtmlTitle('Инвайты');

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            if ($sAction === 'delete') {
                $aIds = getRequest('ids', array(), 'post');
                if (!is_array($aIds)) {
                    $aIds = array();
                }
                $aLogIds = array_values(array_unique(array_filter(array_map('intval', $aIds))));
                $iDeleted = $this->Admin()->DeleteInvites($aIds);
                $this->LogAdminAction('info', 'admin.invite.delete', array(
                    'invite_ids' => $aLogIds,
                    'deleted' => $iDeleted,
                ));
                $this->AdminNotice("Удалено неиспользованных инвайтов: {$iDeleted}.");
                $this->Redirect('invites');
            } elseif ($sAction === 'create') {
                $sMode = getRequestStr('mode', 'count', 'post');
                $aCreated = array();
                if ($sMode === 'mail') {
                    $sRaw = (string)getRequestStr('emails', '', 'post');
                    $aEmails = preg_split('/[\s,;]+/', trim($sRaw)) ?: array();
                    $iSent = 0;
                    foreach ($aEmails as $sEmail) {
                        $sEmail = trim($sEmail);
                        if ($sEmail === '') {
                            continue;
                        }
                        if (!filter_var($sEmail, FILTER_VALIDATE_EMAIL)) {
                            $this->AdminError("Некорректный email: " . htmlspecialchars($sEmail, ENT_QUOTES, 'UTF-8'));
                            continue;
                        }
                        $oInvite = $this->User()->GenerateInvite($this->oUserCurrent);
                        if ($oInvite) {
                            $this->Notify()->SendInvite($this->oUserCurrent, $sEmail, $oInvite);
                            $aCreated[] = array('label' => $sEmail, 'code' => $oInvite->getCode());
                            $iSent++;
                        }
                    }
                    if ($iSent > 0) {
                        $this->AdminNotice("Отправлено инвайтов: {$iSent}.");
                    }
                } else {
                    $iCount = max(1, min(100, (int)getRequestStr('count', '1', 'post')));
                    for ($i = 0; $i < $iCount; $i++) {
                        $oInvite = $this->User()->GenerateInvite($this->oUserCurrent);
                        if ($oInvite) {
                            $aCreated[] = array('label' => '#' . ($i + 1), 'code' => $oInvite->getCode());
                        }
                    }
                    if ($aCreated) {
                        $this->AdminNotice(sprintf('Создано инвайтов: %d.', count($aCreated)));
                    }
                }
                if ($aCreated) {
                    $this->LogAdminAction('info', 'admin.invite.create', array(
                        'mode' => $sMode,
                        'count' => count($aCreated),
                        'codes' => array_map(static fn($aInvite) => $aInvite['code'] ?? '', $aCreated),
                        'targets' => array_map(static fn($aInvite) => $aInvite['label'] ?? '', $aCreated),
                    ));
                }
                $this->Session()->Set('admin_new_invites', $aCreated);
                $this->Redirect('invites', 'new/');
            }
        }

        if ((string)$this->GetParam(0) === 'new') {
            $aNewInvites = $this->Session()->Get('admin_new_invites');
            $this->Session()->Drop('admin_new_invites');
            $this->Viewer()->Assign('aNewInvites', is_array($aNewInvites) ? $aNewInvites : array());
            $this->SetTemplate('admin/invites_new.tpl');
            return;
        }

        $aFilter = array(
            'used' => getRequestStr('used', '', 'get'),
            'code' => trim((string)getRequestStr('code', '', 'get')),
            'from' => trim((string)getRequestStr('from', '', 'get')),
            'to' => trim((string)getRequestStr('to', '', 'get')),
        );
        $aSortAllowed = array('id', 'code', 'from', 'date_add', 'to', 'date_used');
        $sSort = getRequestStr('sort', 'id', 'get');
        if (!in_array($sSort, $aSortAllowed, true)) {
            $sSort = 'id';
        }
        $sOrder = strtolower((string)getRequestStr('order', 'desc', 'get')) === 'asc' ? 'asc' : 'desc';
        $iPage = $this->GetPage();
        $iPerPage = $this->GetAdminPerPage();
        $iCount = 0;
        $aInvites = $this->Admin()->GetInvitesAdmin($iCount, $aFilter, $sSort, $sOrder, $iPage, $iPerPage);
        $aQuery = array_filter($aFilter, static fn($v) => $v !== '' && $v !== null);
        $aQuery['sort'] = $sSort;
        $aQuery['order'] = $sOrder;
        $aSortUrls = array();
        foreach ($aSortAllowed as $sKey) {
            $aQ = $aQuery;
            $aQ['sort'] = $sKey;
            $aQ['order'] = ($sSort === $sKey && $sOrder === 'asc') ? 'desc' : 'asc';
            $aSortUrls[$sKey] = Router::GetPath('admin') . 'invites/?' . http_build_query($aQ);
        }
        $this->Viewer()->Assign('aInvites', $aInvites);
        $this->Viewer()->Assign('iCount', $iCount);
        $this->Viewer()->Assign('aFilter', $aFilter);
        $this->Viewer()->Assign('aSortUrls', $aSortUrls);
        $this->Viewer()->Assign('aPaging', $this->MakePaging($iCount, $iPage, $iPerPage, Router::GetPath('admin') . 'invites/', $aQuery));
        $this->SetTemplate('admin/invites.tpl');
    }

    /* ---------------------------------------------------------------------
     * Статические страницы
     * ------------------------------------------------------------------- */

    protected function EventPages()
    {
        $this->sAdminSection = 'pages';
        $this->sAdminTitle = 'Статические страницы';
        $this->Viewer()->AddHtmlTitle('Статические страницы');

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            if ($sAction === 'save') {
                $this->SavePage();
                $this->Redirect('pages');
            } elseif ($sAction === 'delete') {
                $iPageId = (int)getRequestStr('page_id', '0', 'post');
                $oPageToDelete = $iPageId > 0 ? $this->Page()->GetPageById($iPageId) : null;
                if ($iPageId > 0 && $this->Page()->deletePageById($iPageId)) {
                    $this->LogAdminAction('info', 'admin.page.delete', array(
                        'page_id' => $iPageId,
                        'title' => $oPageToDelete ? (string)$oPageToDelete->getTitle() : '',
                        'url_full' => $oPageToDelete ? (string)$oPageToDelete->getUrlFull() : '',
                    ));
                    $this->AdminNotice('Страница удалена.');
                } else {
                    $this->AdminError('Не удалось удалить страницу.');
                }
                $this->Redirect('pages');
            } elseif ($sAction === 'sort') {
                $iPageId = (int)getRequestStr('page_id', '0', 'post');
                $sWay = getRequestStr('direction', 'up', 'post') === 'down' ? 'down' : 'up';
                $this->SortPage($iPageId, $sWay);
                $this->Redirect('pages');
            }
        }

        $sMode = (string)$this->GetParam(0);
        $aPages = $this->Page()->GetPages();
        if (!count($aPages) && $this->Page()->GetCountPage()) {
            $this->Page()->SetPagesPidToNull();
            $aPages = $this->Page()->GetPages();
        }

        if ($sMode === 'new' || $sMode === 'edit') {
            $oPageEdit = null;
            if ($sMode === 'edit') {
                $iPageId = (int)$this->GetParam(1);
                $oPageEdit = $this->Page()->GetPageById($iPageId);
                if (!$oPageEdit) {
                    $this->AdminError('Страница не найдена.');
                    $this->Redirect('pages');
                }
            }
            $this->Viewer()->Assign('aPages', $aPages);
            $this->Viewer()->Assign('oPageEdit', $oPageEdit);
            $this->SetTemplate('admin/page_form.tpl');
            return;
        }

        $this->Viewer()->Assign('aPages', $aPages);
        $this->SetTemplate('admin/pages.tpl');
    }

    protected function SavePage(): void
    {
        $iPageId = (int)getRequestStr('page_id', '0', 'post');
        $sTitle = trim((string)getRequestStr('page_title', '', 'post'));
        $bExternal = (bool)getRequest('page_external');
        $sExternalUrl = trim((string)getRequestStr('page_url_external', '', 'post'));
        $sUrl = preg_replace('/\s+/u', '_', trim((string)getRequestStr('page_url', '', 'post')));
        $sText = (string)getRequestStr('page_text', '', 'post');
        $sSeoKeywords = trim((string)getRequestStr('page_seo_keywords', '', 'post'));
        $sSeoDescription = trim((string)getRequestStr('page_seo_description', '', 'post'));
        $iPid = max(0, (int)getRequestStr('page_pid', '0', 'post'));
        $sSort = trim((string)getRequestStr('page_sort', '', 'post'));

        if (!func_check($sTitle, 'text', 2, 200)) {
            $this->AdminError('Название страницы должно быть от 2 до 200 символов.');
            return;
        }
        if ($sSort !== '' && !is_numeric($sSort)) {
            $this->AdminError('Сортировка должна быть числом.');
            return;
        }

        $oPage = null;
        if ($iPageId > 0) {
            $oPage = $this->Page()->GetPageById($iPageId);
            if (!$oPage) {
                $this->AdminError('Страница не найдена.');
                return;
            }
        }

        $oParent = null;
        if ($bExternal) {
            if ($sExternalUrl === '' || mb_strlen($sExternalUrl, 'UTF-8') > 255 || !filter_var($sExternalUrl, FILTER_VALIDATE_URL)) {
                $this->AdminError('Укажите корректную внешнюю ссылку (не длиннее 255 символов).');
                return;
            }
            $sScheme = strtolower((string)parse_url($sExternalUrl, PHP_URL_SCHEME));
            if (!in_array($sScheme, array('http', 'https'), true)) {
                $this->AdminError('Внешняя ссылка должна начинаться с http:// или https://');
                return;
            }
            if ($oPage && (string)$oPage->getUrl() !== '') {
                $sUrl = (string)$oPage->getUrl();
            } else {
                $sUrl = 'external-' . strtolower(bin2hex(random_bytes(6)));
            }
            $sUrlFull = $sUrl;
            $sText = '';
            $sSeoKeywords = '';
            $sSeoDescription = '';
            $iPid = 0;
            $sAutoBr = 0;
        } else {
            $sExternalUrl = null;
            $sAutoBr = getRequest('page_auto_br') ? 1 : 0;
            if (!func_check($sUrl, 'login', 1, 50) || $sUrl === 'admin') {
                $this->AdminError('URL должен быть от 1 до 50 символов, латиница/цифры/-/_ и не равен admin.');
                return;
            }
            if (!func_check($sText, 'text', 1, 50000)) {
                $this->AdminError('Текст страницы должен быть от 1 до 50000 символов.');
                return;
            }
            if ($iPid > 0) {
                $oParent = $this->Page()->GetPageById($iPid);
                if (!$oParent) {
                    $this->AdminError('Неверно выбрана родительская страница.');
                    return;
                }
                if ($iPageId > 0 && $this->PageParentCreatesCycle($iPageId, $iPid)) {
                    $this->AdminError('Нельзя вложить страницу в саму себя или в собственный подраздел.');
                    return;
                }
            }
            $sUrlFull = $oParent ? $oParent->getUrlFull() . '/' . $sUrl : $sUrl;
        }

        if ($oPage) {
            $oPage->setDateEdit(date('Y-m-d H:i:s'));
        } else {
            $oPage = new \Imaginaria\Module\Page\Entity\Page();
            $oPage->setDateAdd(date('Y-m-d H:i:s'));
        }

        $oPage->setPid($iPid > 0 ? $iPid : null);
        $oPage->setUrl($sUrl);
        $oPage->setUrlFull($sUrlFull);
        $oPage->setUrlExternal($bExternal ? $sExternalUrl : null);
        $oPage->setTitle($sTitle);
        $oPage->setText($sText);
        $oPage->setSeoKeywords($sSeoKeywords !== '' ? $sSeoKeywords : null);
        $oPage->setSeoDescription($sSeoDescription !== '' ? $sSeoDescription : null);
        $oPage->setActive(getRequest('page_active') ? 1 : 0);
        $oPage->setMain(getRequest('page_main') ? 1 : 0);
        $oPage->setAutoBr($sAutoBr);
        if ($sSort === '') {
            if ($iPageId > 0) {
                $sSort = (int)$oPage->getSort();
            } else {
                $sSort = $this->Page()->GetMaxSortByPid($iPid > 0 ? $iPid : null) + 1;
            }
        }
        $oPage->setSort((int)$sSort);

        if ($iPageId > 0) {
            if ($this->Page()->UpdatePage($oPage)) {
                $this->Page()->RebuildUrlFull($oPage);
                $this->LogAdminAction('info', 'admin.page.update', array(
                    'page_id' => (int)$oPage->getId(),
                    'title' => (string)$oPage->getTitle(),
                    'url_full' => (string)$oPage->getUrlFull(),
                    'url_external' => (string)$oPage->getUrlExternal(),
                ));
                $this->AdminNotice('Страница обновлена.');
            } else {
                $this->AdminError('Не удалось обновить страницу.');
            }
        } else {
            if ($this->Page()->AddPage($oPage)) {
                $this->LogAdminAction('info', 'admin.page.create', array(
                    'page_id' => (int)$oPage->getId(),
                    'title' => (string)$oPage->getTitle(),
                    'url_full' => (string)$oPage->getUrlFull(),
                    'url_external' => (string)$oPage->getUrlExternal(),
                ));
                $this->AdminNotice('Страница добавлена.');
            } else {
                $this->AdminError('Не удалось добавить страницу.');
            }
        }
    }

    protected function PageParentCreatesCycle(int $iPageId, int $iParentId): bool
    {
        $iGuard = 0;
        $iCurrent = $iParentId;
        while ($iCurrent > 0 && $iGuard < 1000) {
            if ($iCurrent === $iPageId) {
                return true;
            }
            $oPage = $this->Page()->GetPageById($iCurrent);
            if (!$oPage) {
                break;
            }
            $iCurrent = (int)$oPage->getPid();
            $iGuard++;
        }
        return false;
    }

    protected function SortPage(int $iPageId, string $sWay): void
    {
        $oPage = $this->Page()->GetPageById($iPageId);
        if (!$oPage) {
            return;
        }
        $iSortOld = (int)$oPage->getSort();
        if ($oNeighbor = $this->Page()->GetNextPageBySort($iSortOld, $oPage->getPid(), $sWay)) {
            $iSortNew = (int)$oNeighbor->getSort();
            $oNeighbor->setSort($iSortOld);
            $this->Page()->UpdatePage($oNeighbor);
        } else {
            $iSortNew = $sWay === 'down' ? $iSortOld - 1 : $iSortOld + 1;
        }
        $oPage->setSort($iSortNew);
        $this->Page()->UpdatePage($oPage);
    }

    /* ---------------------------------------------------------------------
     * Веб-коды
     * ------------------------------------------------------------------- */

    protected function EventWebcodes()
    {
        $this->sAdminSection = 'webcodes';
        $this->sAdminTitle = 'Веб-коды';
        $this->Viewer()->AddHtmlTitle('Веб-коды');

        $aFields = array(
            'html_head_begin',
            'html_head_end',
            'body_begin',
            'body_end',
            'copyright',
            'footer_end',
        );

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            if (getRequestStr('action', '', 'post') === 'save_code') {
                $sField = getRequestStr('field', '', 'post');
                if (!in_array($sField, $aFields, true)) {
                    $this->AdminError('Неизвестный хук для веб-кода.');
                } else {
                    $mCode = $_POST['code'] ?? '';
                    $sCode = is_string($mCode) ? $mCode : '';
                    if (trim($sCode) === '') {
                        $this->AdminError("Пустое значение для хука {$sField} не сохранено.");
                    } else {
                        $mCurrent = $this->PluginSettings()->Get('newwebcode', $sField, '');
                        $sCurrent = is_string($mCurrent) ? $mCurrent : '';
                        if ($sCode === $sCurrent) {
                            $this->AdminNotice('Контент идентичен.');
                        } elseif ($this->PluginSettings()->Set('newwebcode', $sField, $sCode, $this->oUserCurrent->getId())) {
                            $this->LogAdminAction('info', 'admin.webcode.save', array(
                                'field' => $sField,
                                'code' => $sCode,
                            ));
                            $this->AdminNotice("Код для хука {$sField} сохранён.");
                        } else {
                            $this->AdminError("Не удалось сохранить код для хука {$sField}.");
                        }
                    }
                }
            }
            $this->Redirect('webcodes');
        }

        $aValues = $this->PluginSettings()->GetAll('newwebcode');
        $aWebcodeFields = array();
        foreach ($aFields as $sField) {
            $aWebcodeFields[$sField] = isset($aValues[$sField]) && is_string($aValues[$sField])
                ? $aValues[$sField]
                : '';
        }
        $this->Viewer()->Assign('aWebcodeFields', $aWebcodeFields);
        $this->SetTemplate('admin/webcodes.tpl');
    }

    /* ---------------------------------------------------------------------
     * Поля контактов пользователей
     * ------------------------------------------------------------------- */

    protected function EventUserFields()
    {
        $this->sAdminSection = 'userfields';
        $this->sAdminTitle = 'Поля контактов';
        $this->Viewer()->AddHtmlTitle('Поля контактов');

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            if ($sAction === 'save') {
                $iId = (int)getRequestStr('id', '0', 'post');
                $sName = trim((string)getRequestStr('name', '', 'post'));
                $sTitle = trim((string)getRequestStr('title', '', 'post'));
                $sPattern = trim((string)getRequestStr('pattern', '', 'post'));
                $sType = (string)getRequestStr('type', '', 'post');
                if ($sTitle === '') {
                    $this->AdminError('Необходимо указать заголовок поля.');
                } elseif ($sName === '') {
                    $this->AdminError('Необходимо указать название поля.');
                } elseif ($this->User()->userFieldExistsByName($sName, $iId ?: null)) {
                    $this->AdminError('Поле с таким названием уже существует.');
                } else {
                    if (!in_array($sType, $this->User()->GetUserFieldTypes(), true)) {
                        $sType = '';
                    }
                    $oField = \Imaginaria\Core\Engine::GetEntity('User_Field');
                    $oField->setName($sName);
                    $oField->setTitle($sTitle);
                    $oField->setPattern($sPattern);
                    $oField->setType($sType);
                    if ($iId > 0) {
                        $oField->setId($iId);
                        $this->User()->updateUserField($oField);
                        $this->AdminNotice('Поле обновлено.');
                    } else {
                        $this->User()->addUserField($oField);
                        $this->AdminNotice('Поле добавлено.');
                    }
                }
                $this->Redirect('userfields');
            } elseif ($sAction === 'delete') {
                $iId = (int)getRequestStr('id', '0', 'post');
                if ($iId > 0) {
                    $this->User()->deleteUserField($iId);
                    $this->AdminNotice('Поле удалено.');
                }
                $this->Redirect('userfields');
            }
        }

        $aFields = $this->User()->getUserFields(null);
        $oFieldEdit = null;
        if ((string)$this->GetParam(0) === 'edit') {
            $iEditId = (int)$this->GetParam(1);
            foreach ($aFields as $iId => $oField) {
                if ((int)$iId === $iEditId) {
                    $oFieldEdit = $oField;
                    break;
                }
            }
        }
        $this->Viewer()->Assign('aFields', $aFields);
        $this->Viewer()->Assign('aUserFieldTypes', $this->User()->GetUserFieldTypes());
        $this->Viewer()->Assign('oFieldEdit', $oFieldEdit);
        $this->SetTemplate('admin/userfields.tpl');
    }

    /* ---------------------------------------------------------------------
     * Вспомогательные методы
     * ------------------------------------------------------------------- */

    protected function FindUserByIdentity(string $sIdentity)
    {
        $sIdentity = trim($sIdentity);
        if ($sIdentity === '') {
            return null;
        }
        if (strpos($sIdentity, '@') !== false) {
            return $this->User()->GetUserByMail($sIdentity);
        }
        $oUser = $this->User()->GetUserByLogin($sIdentity);
        if (!$oUser) {
            $oUser = $this->User()->GetUserByMail($sIdentity);
        }
        return $oUser;
    }

    /**
     * Логирует административное действие в канал admin.
     */
    protected function LogAdminAction(string $sLevel, string $sEvent, array $aContext = array()): void
    {
        $aContext = array(
            'admin_id' => $this->oUserCurrent ? (int)$this->oUserCurrent->getId() : 0,
            'admin_login' => $this->oUserCurrent ? (string)$this->oUserCurrent->getLogin() : '',
        ) + $aContext;

        $oLogger = AppLogger::scope('admin');
        if ($sLevel === 'error') {
            $oLogger->error($sEvent, $aContext);
        } elseif ($sLevel === 'warning') {
            $oLogger->warning($sEvent, $aContext);
        } else {
            $oLogger->info($sEvent, $aContext);
        }
    }

    protected function AdminNotice(string $sMessage): void
    {
        Message::AddNotice($sMessage, null, true);
    }

    protected function AdminError(string $sMessage): void
    {
        Message::AddError($sMessage, null, true);
    }

    protected function Redirect($sSection = '', $sSuffix = ''): void
    {
        $sUrl = Router::GetPath('admin');
        if ($sSection !== '') {
            $sUrl .= $sSection . '/';
        }
        if ($sSuffix !== '') {
            $sUrl .= ltrim($sSuffix, '/');
        }
        Router::Location($sUrl);
    }

    protected function GetAdminPerPage(string $sKey = 'users_per_page', int $iDefault = 30): int
    {
        $iValue = (int)(Config::Get('module.admin.' . $sKey) ?: $iDefault);
        return max(10, $iValue);
    }

    protected function GetPage(): int
    {
        $iPage = (int)getRequest('page', 1, 'get');
        return max(1, $iPage);
    }

    protected function MakePaging(int $iCount, int $iPage, int $iPerPage, string $sBaseUrl, array $aQuery = array(), bool $bCompact = false): array
    {
        $iPages = (int)ceil($iCount / max(1, $iPerPage));
        $fnPageUrl = static function (int $iNum) use ($sBaseUrl, $aQuery): string {
            $aQ = $aQuery;
            $aQ['page'] = $iNum;
            return $sBaseUrl . '?' . http_build_query($aQ);
        };

        $aPrev = $iPage > 1 ? $fnPageUrl($iPage - 1) : null;
        $aNext = $iPage < $iPages ? $fnPageUrl($iPage + 1) : null;

        if (!$bCompact) {
            $aPages = array();
            for ($i = 1; $i <= $iPages; $i++) {
                $aPages[] = array(
                    'num' => $i,
                    'url' => $fnPageUrl($i),
                    'current' => $i === $iPage,
                );
            }
            return array('pages' => $aPages, 'current' => $iPage, 'total' => $iPages, 'prev' => $aPrev, 'next' => $aNext, 'compact' => false);
        }

        $aItems = array();
        $aShownPages = array();
        $fnAddPage = static function (int $iNum) use (&$aItems, &$aShownPages, $iPage, $fnPageUrl): void {
            if ($iNum < 1 || isset($aShownPages[$iNum])) {
                return;
            }
            $aShownPages[$iNum] = true;
            $aItems[] = array(
                'type' => 'page',
                'label' => (string)$iNum,
                'url' => $iNum === $iPage ? null : $fnPageUrl($iNum),
                'current' => $iNum === $iPage,
                'disabled' => false,
            );
        };

        if ($iPages > 1) {
            $fnAddPage(1);
            $fnAddPage(2);
            $aItems[] = array('type' => 'control', 'label' => '← предыдущая', 'url' => $aPrev, 'current' => false, 'disabled' => $aPrev === null);
            if ($iPage > 2 && $iPage < $iPages - 1) {
                $fnAddPage($iPage);
            }
            $aItems[] = array('type' => 'control', 'label' => 'следующая →', 'url' => $aNext, 'current' => false, 'disabled' => $aNext === null);
            if ($iPages - 1 > 2) {
                $fnAddPage($iPages - 1);
            }
            $fnAddPage($iPages);
        }

        return array('pages' => array(), 'current' => $iPage, 'total' => $iPages, 'prev' => $aPrev, 'next' => $aNext, 'compact' => true, 'items' => $aItems);
    }
}
