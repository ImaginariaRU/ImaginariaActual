<?php

namespace Imaginaria\Module\Admin;

use Arris\Toolkit\RedisClient;
use Imaginaria\Cache\Cache;
use Imaginaria\Cache\CleanMode;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;
use Imaginaria\Module\Admin\Entity\EmailDomain;

/**
 * Служебный модуль новой админки: статистика, баны, домены email.
 */
class Admin extends Module
{
    public const CACHE_ALLOWED = 'Admin:emails_allowed';
    public const CACHE_DENIED = 'Admin:emails_denied';
    public const CACHE_TAG = 'admin_emails';

    /**
     * @var Mapper\Admin
     */
    protected $oMapper;

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    /* ---------------------------------------------------------------------
     * Домены email
     * ------------------------------------------------------------------- */

    /**
     * Нормализует домен: нижний регистр, без @, без пробелов.
     */
    public function NormalizeDomain($sDomain): string
    {
        $sDomain = trim((string)$sDomain);
        $sDomain = ltrim($sDomain, '@');
        $sDomain = strtolower(rtrim($sDomain, '.'));
        if ($sDomain !== '' && function_exists('idn_to_ascii') && preg_match('/[^\x20-\x7E]/', $sDomain)) {
            $sAscii = idn_to_ascii($sDomain, IDNA_DEFAULT, INTL_IDNA_VARIANT_UTS46);
            if (is_string($sAscii) && $sAscii !== '') {
                $sDomain = strtolower($sAscii);
            }
        }
        return $sDomain;
    }

    /**
     * Возвращает домен из email или пустую строку.
     */
    public function ExtractEmailDomain($sEmail): string
    {
        $sEmail = trim((string)$sEmail);
        $iPos = strrpos($sEmail, '@');
        if ($iPos === false) {
            return '';
        }
        return $this->NormalizeDomain(substr($sEmail, $iPos + 1));
    }

    /**
     * Проверяет корректность домена.
     */
    public function IsValidDomain(string $sDomain): bool
    {
        if ($sDomain === '' || strlen($sDomain) > 253) {
            return false;
        }
        if (strpos($sDomain, '.') === false) {
            return false;
        }
        return (bool)preg_match('/^(?=.{3,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $sDomain);
    }

    /**
     * Список разрешённых доменов из кеша/БД.
     *
     * @return string[]
     */
    public function GetAllowedEmailDomains(): array
    {
        if (false === ($aDomains = Cache::Get(self::CACHE_ALLOWED))) {
            $aDomains = $this->oMapper->GetEmailDomainValues(1);
            Cache::Set($aDomains, self::CACHE_ALLOWED, array(self::CACHE_TAG), 60 * 60 * 24 * 7);
        }
        return is_array($aDomains) ? $aDomains : array();
    }

    /**
     * Список запрещённых доменов из кеша/БД.
     *
     * @return string[]
     */
    public function GetDeniedEmailDomains(): array
    {
        if (false === ($aDomains = Cache::Get(self::CACHE_DENIED))) {
            $aDomains = $this->oMapper->GetEmailDomainValues(0);
            Cache::Set($aDomains, self::CACHE_DENIED, array(self::CACHE_TAG), 60 * 60 * 24 * 7);
        }
        return is_array($aDomains) ? $aDomains : array();
    }

    /**
     * Все записи для админки.
     *
     * @return EmailDomain[]
     */
    public function GetEmailDomains(): array
    {
        $aRows = $this->oMapper->GetEmailDomains();
        $aResult = array();
        foreach ($aRows as $aRow) {
            $aResult[] = new EmailDomain($aRow);
        }
        return $aResult;
    }

    /**
     * Разрешён ли домен email для регистрации.
     * Правила проверяются от более-specific (поддомен) к родительскому домену.
     */
    public function IsEmailDomainAllowed($sEmail): bool
    {
        $sDomain = $this->ExtractEmailDomain($sEmail);
        if ($sDomain === '') {
            return false;
        }

        $aAllowed = array_flip($this->GetAllowedEmailDomains());
        $aDenied = array_flip($this->GetDeniedEmailDomains());

        $aParts = explode('.', $sDomain);
        while (count($aParts) >= 2) {
            $sCandidate = implode('.', $aParts);
            if (isset($aDenied[$sCandidate])) {
                return false;
            }
            if (isset($aAllowed[$sCandidate])) {
                return true;
            }
            array_shift($aParts);
        }

        return (bool)Config::Get('general.reg.open');
    }

    /**
     * Добавляет или обновляет правило домена.
     */
    public function SaveEmailDomain($sDomain, $bAllowed, $sComment = ''): bool
    {
        $sDomain = $this->NormalizeDomain($sDomain);
        if (!$this->IsValidDomain($sDomain)) {
            return false;
        }
        $bResult = $this->oMapper->SaveEmailDomain(
            $sDomain,
            $bAllowed ? 1 : 0,
            trim((string)$sComment)
        );
        if ($bResult) {
            $this->ClearEmailDomainCache();
        }
        return (bool)$bResult;
    }

    public function DeleteEmailDomain($sDomain): bool
    {
        $sDomain = $this->NormalizeDomain($sDomain);
        if ($sDomain === '') {
            return false;
        }
        $bResult = $this->oMapper->DeleteEmailDomain($sDomain);
        if ($bResult) {
            $this->ClearEmailDomainCache();
        }
        return (bool)$bResult;
    }

    public function ClearEmailDomainCache(): void
    {
        Cache::Delete(self::CACHE_ALLOWED);
        Cache::Delete(self::CACHE_DENIED);
        Cache::Clean(CleanMode::MATCHING_TAG, array(self::CACHE_TAG));
    }

    /* ---------------------------------------------------------------------
     * Баны пользователей
     * ------------------------------------------------------------------- */

    /**
     * Ставит бан пользователю. $iDays <= 0 — бессрочный.
     */
    public function SetUserBan($iUserId, $iDays = 0, $sComment = ''): bool
    {
        $iUserId = (int)$iUserId;
        if ($iUserId <= 0 || $this->IsAdministrator($iUserId)) {
            return false;
        }
        $iDays = (int)$iDays;
        if ($iDays > 0) {
            $sBanLine = date('Y-m-d H:i:s', time() + 86400 * $iDays);
            $iUnlim = 0;
        } else {
            $sBanLine = null;
            $iUnlim = 1;
        }

        $bResult = $this->oMapper->SetUserBan($iUserId, $sBanLine, $iUnlim, trim((string)$sComment));
        if ($bResult) {
            $this->oMapper->DeleteUserSessions($iUserId);
            Cache::Clean(CleanMode::MATCHING_TAG, array('admin_ban', 'user_update', 'user_session_update'));
        }
        return (bool)$bResult;
    }

    public function DropUserSessions($iUserId): bool
    {
        $bResult = $this->oMapper->DeleteUserSessions((int)$iUserId);
        Cache::Clean(CleanMode::MATCHING_TAG, array('user_session_update'));
        return (bool)$bResult;
    }

    public function ClearUserBan($iUserId): bool
    {
        $iUserId = (int)$iUserId;
        if ($iUserId <= 0) {
            return false;
        }
        $bResult = $this->oMapper->ClearUserBan($iUserId);
        if ($bResult) {
            Cache::Clean(CleanMode::MATCHING_TAG, array('admin_ban', 'user_update'));
        }
        return (bool)$bResult;
    }

    /**
     * Активная запись бана пользователя или null.
     */
    public function GetUserBan($iUserId)
    {
        $iUserId = (int)$iUserId;
        if ($iUserId <= 0) {
            return null;
        }
        $aBan = $this->oMapper->GetUserBan($iUserId);
        if (!$aBan) {
            return null;
        }
        $bActive = (int)$aBan['banactive'] === 1
            && ((int)$aBan['banunlim'] === 1 || (!empty($aBan['banline']) && $aBan['banline'] > date('Y-m-d H:i:s')));
        if (!$bActive) {
            return null;
        }
        return $aBan;
    }

    public function IsUserBanned($iUserId): bool
    {
        return $this->GetUserBan($iUserId) !== null;
    }

    /**
     * Активные баны для списка пользователей (user_id => ban row).
     */
    public function GetActiveBansByUserIds(array $aUserIds): array
    {
        $aUserIds = array_values(array_filter(array_map('intval', $aUserIds)));
        if (!$aUserIds) {
            return array();
        }
        return $this->oMapper->GetActiveBansByUserIds($aUserIds);
    }

    /**
     * Список активных банов.
     */
    public function GetBanList(&$iCount, $iPage = 1, $iPerPage = 30): array
    {
        $iPage = max(1, (int)$iPage);
        $iPerPage = max(1, (int)$iPerPage);
        $aRows = $this->oMapper->GetBanList($iCount, $iPage, $iPerPage);
        return is_array($aRows) ? $aRows : array();
    }

    /* ---------------------------------------------------------------------
     * Dashboard
     * ------------------------------------------------------------------- */

    /**
     * Данные для панели управления.
     */
    public function GetDashboardData(): array
    {
        $aCounts = $this->oMapper->GetDashboardCounts();
        $aDbVersion = $this->oMapper->GetDatabaseVersion();
        $oEngine = Engine::getInstance();
        $aStats = $oEngine->getStats();

        $sSmartyVersion = '';
        if (class_exists('Smarty')) {
            $sSmartyVersion = defined('Smarty::SMARTY_VERSION') ? (string)constant('Smarty::SMARTY_VERSION') : '';
        }

        $aPlugins = function_exists('func_list_plugins') ? func_list_plugins() : array();

        return array(
            'counts' => $aCounts,
            'database' => array('version' => (string)$aDbVersion),
            'redis' => $this->GetRedisInfo(),
            'versions' => array(
                'php' => PHP_VERSION,
                'smarty' => $sSmartyVersion,
                'ls' => defined('LS_VERSION') ? (string)LS_VERSION : '',
                'mariadb' => (string)$aDbVersion,
            ),
            'site' => array(
                'name' => (string)Config::Get('view.name'),
                'url' => (string)Config::Get('path.root.web'),
                'skin' => (string)Config::Get('view.skin'),
                'plugins' => array_values($aPlugins),
                'plugins_count' => count($aPlugins),
            ),
            'runtime' => array(
                'memory_current' => memory_get_usage(true),
                'memory_peak' => memory_get_peak_usage(true),
                'time_init' => microtime(true) - (float)$oEngine->GetTimeInit(),
                'sql_count' => (int)($aStats['sql']['count'] ?? 0),
                'sql_time' => (float)($aStats['sql']['time'] ?? 0),
                'cache_stats' => $aStats['cache'] ?? array(),
                'cache_type' => Cache::GetBackendType(),
                'time_load_module' => (float)($aStats['engine']['time_load_module'] ?? 0),
            ),
        );
    }

    /**
     * Информация о Redis: статус, версия, выбранная БД и количество ключей.
     */
    public function GetRedisInfo(): array
    {
        $aRedisConfig = Config::Get('redis');
        if (!is_array($aRedisConfig) || !(bool)($aRedisConfig['enabled'] ?? false)) {
            return array(
                'enabled' => false,
                'connected' => false,
                'version' => '',
                'database' => 0,
                'keys' => 0,
                'keys_available' => false,
                'error' => '',
            );
        }

        $sHost = (string)($aRedisConfig['host'] ?? '127.0.0.1');
        $iPort = (int)($aRedisConfig['port'] ?? 6379);
        $iDatabase = (int)($aRedisConfig['database'] ?? 0);
        $sPassword = isset($aRedisConfig['password']) && $aRedisConfig['password'] !== null && $aRedisConfig['password'] !== ''
            ? (string)$aRedisConfig['password']
            : null;

        $aResult = array(
            'enabled' => true,
            'connected' => false,
            'version' => '',
            'database' => $iDatabase,
            'keys' => 0,
            'keys_available' => false,
            'error' => '',
        );

        try {
            $oRedis = new RedisClient($sHost, $iPort, $iDatabase, $sPassword, true);
            $oRedis->connect();
            $iActualDatabase = (int)$oRedis->getClient()->getDbNum();
            if ($iActualDatabase !== $iDatabase) {
                throw new \RuntimeException(sprintf(
                    'selected database #%d instead of configured #%d',
                    $iActualDatabase,
                    $iDatabase
                ));
            }
            $aResult['connected'] = true;

            try {
                $aInfo = $oRedis->getClient()->info('server');
                if (is_array($aInfo) && isset($aInfo['redis_version'])) {
                    $aResult['version'] = (string)$aInfo['redis_version'];
                }
            } catch (\Throwable $e) {
                $aResult['version'] = '';
            }

            try {
                $aResult['keys'] = (int)$oRedis->getClient()->dbSize();
                $aResult['keys_available'] = true;
            } catch (\Throwable $e) {
                $aResult['keys_available'] = false;
            }
        } catch (\Throwable $e) {
            $aResult['error'] = $e->getMessage();
        }

        return $aResult;
    }

    /**
     * Форматирует размер в человекочитаемый вид.
     */
    public static function FormatBytes($iBytes): string
    {
        $iBytes = (float)$iBytes;
        $aUnits = array('Б', 'КБ', 'МБ', 'ГБ');
        $i = 0;
        while ($iBytes >= 1024 && $i < count($aUnits) - 1) {
            $iBytes /= 1024;
            $i++;
        }
        return ($i === 0 ? (string)(int)$iBytes : number_format($iBytes, 1, '.', ' ')) . ' ' . $aUnits[$i];
    }

    /* ---------------------------------------------------------------------
     * Пользователи
     * ------------------------------------------------------------------- */

    public function GetUsersAdmin(&$iCount, array $aFilter, string $sSortKey, string $sSortDir, int $iPage, int $iPerPage): array
    {
        $aRows = $this->oMapper->GetUsersAdmin($iCount, $aFilter, $sSortKey, $sSortDir, $iPage, $iPerPage);
        if (!$aRows) {
            return array();
        }
        $aIds = array_map('intval', array_column($aRows, 'user_id'));
        $aBans = $this->GetActiveBansByUserIds($aIds);
        $aSessions = $this->oMapper->GetLatestSessionsByUserIds($aIds);
        $aTopics = $this->oMapper->GetTopicsCountByUserIds($aIds);
        $aComments = $this->oMapper->GetCommentsCountByUserIds($aIds);
        $aVotes = $this->oMapper->GetVotesStatsByUserIds($aIds);

        foreach ($aRows as &$aRow) {
            $iUserId = (int)$aRow['user_id'];
            $aRow['ban'] = $aBans[$iUserId] ?? null;
            $aRow['session_date_last'] = $aSessions[$iUserId]['session_date_last'] ?? null;
            $aRow['session_ip_last'] = $aSessions[$iUserId]['session_ip_last'] ?? null;
            $aRow['count_topics'] = $aTopics[$iUserId] ?? 0;
            $aRow['count_comments'] = $aComments[$iUserId] ?? 0;
            $aRow['count_votes'] = $aVotes[$iUserId]['count_votes'] ?? 0;
            $aRow['count_votes_topic'] = $aVotes[$iUserId]['count_votes_topic'] ?? 0;
            $aRow['count_votes_comment'] = $aVotes[$iUserId]['count_votes_comment'] ?? 0;
        }
        unset($aRow);
        return $aRows;
    }

    /**
     * Список корневых записей на стене для обзорной таблицы админки.
     */
    /**
     * Список тегов топиков для обзорной таблицы админки.
     */
    /**
     * Удаляет тег глобально и сбрасывает связанные кеши.
     * Возвращает количество затронутых топиков или -1 при ошибке.
     */
    public function DeleteTag(string $sTag): int
    {
        $sTag = trim($sTag);
        if ($sTag === '') {
            return -1;
        }
        $aResult = $this->oMapper->DeleteTag($sTag);
        $iAffected = (int)($aResult['affected'] ?? -1);
        if ($iAffected < 0) {
            return -1;
        }
        Cache::Clean(CleanMode::MATCHING_TAG, array('topic_update', 'topic_new'));
        foreach (($aResult['topic_ids'] ?? array()) as $iTopicId) {
            Cache::Delete('Topic:' . (int)$iTopicId);
        }
        return $iAffected;
    }

    public function GetTagsAdmin(&$iCount, string $sMode = 'most', $iPage = 1, $iPerPage = 30): array
    {
        $iPage = max(1, (int)$iPage);
        $iPerPage = max(1, (int)$iPerPage);
        $sMode = $sMode === 'latest' ? 'latest' : 'most';
        return $this->oMapper->GetTagsAdmin($iCount, $sMode, $iPage, $iPerPage);
    }

    public function GetWallPostsAdmin(&$iCount, $iPage = 1, $iPerPage = 20): array
    {
        $iPage = max(1, (int)$iPage);
        $iPerPage = max(1, (int)$iPerPage);
        $iCount = $this->oMapper->GetWallPostsCount();
        return $this->oMapper->GetWallPostsAdmin($iPage, $iPerPage);
    }

    /**
     * Список последних опубликованных топиков для обзорной таблицы админки.
     */
    public function GetTopicsAdmin(&$iCount, $iPage = 1, $iPerPage = 20): array
    {
        $iPage = max(1, (int)$iPage);
        $iPerPage = max(1, (int)$iPerPage);
        $iCount = $this->oMapper->GetPublishedTopicsCount();
        $aIds = $this->oMapper->GetPublishedTopicIds($iPage, $iPerPage);
        if (!$aIds) {
            return array();
        }
        $aTopics = $this->Topic()->GetTopicsAdditionalData($aIds, array(
            'user' => array(),
            'blog' => array('owner' => array()),
        ));
        return is_array($aTopics) ? array_values($aTopics) : array();
    }

    public function GetUsersPageByUserId($iUserId, $iPerPage = 30): int
    {
        return $this->oMapper->GetUsersPageByUserId((int)$iUserId, (int)$iPerPage);
    }

    public function GetPreviousUserId($iUserId)
    {
        return $this->oMapper->GetPreviousUserId((int)$iUserId);
    }

    public function IsAdministrator($iUserId): bool
    {
        return $this->oMapper->IsAdministrator((int)$iUserId);
    }

    public function CountAdministrators(): int
    {
        return $this->oMapper->CountAdministrators();
    }

    public function SetAdministrator($iUserId, bool $bAdmin, $iActorId = 0): bool
    {
        $iUserId = (int)$iUserId;
        if ($iUserId <= 0) {
            return false;
        }
        if ($bAdmin && $this->IsUserBanned($iUserId)) {
            return false;
        }
        $bIsAdmin = $this->IsAdministrator($iUserId);
        if ($bAdmin) {
            if ($bIsAdmin) {
                return true;
            }
            $bResult = $this->oMapper->SetAdministrator($iUserId, true);
        } else {
            if (!$bIsAdmin) {
                return true;
            }
            if ($iActorId && (int)$iActorId === $iUserId) {
                return false;
            }
            if ($this->CountAdministrators() <= 1) {
                return false;
            }
            $bResult = $this->oMapper->SetAdministrator($iUserId, false);
        }
        if ($bResult) {
            Cache::Clean(CleanMode::MATCHING_TAG, array('user_update', 'permission'));
        }
        return (bool)$bResult;
    }

    public function ActivateUser($iUserId): bool
    {
        $bResult = $this->oMapper->ActivateUser((int)$iUserId);
        if ($bResult) {
            Cache::Clean(CleanMode::MATCHING_TAG, array('user_update'));
        }
        return (bool)$bResult;
    }

    public function UpdateUserLogin($iUserId, $sLogin): bool
    {
        return (bool)$this->oMapper->UpdateUserLogin((int)$iUserId, $sLogin);
    }

    public function GetUserVoteStat($iUserId): array
    {
        return $this->oMapper->GetUserVoteStat((int)$iUserId);
    }

    public function GetVotedByUser($iUserId, int $iLimit = 100): array
    {
        return $this->oMapper->GetVotedByUserId((int)$iUserId, $iLimit);
    }

    public function GetVotesForUser($iUserId, int $iLimit = 100): array
    {
        return $this->oMapper->GetVotesForUserId((int)$iUserId, $iLimit);
    }

    /**
     * Удаляет пользователя (не администратора) и его данные.
     */
    public function DeleteUser($iUserId, $iActorId = 0): bool
    {
        $iUserId = (int)$iUserId;
        $iActorId = (int)$iActorId;
        if ($iUserId <= 0 || ($iActorId && $iUserId === $iActorId)) {
            return false;
        }
        if ($this->IsAdministrator($iUserId)) {
            return false;
        }
        $oUser = $this->User()->GetUserById($iUserId);
        if (!$oUser) {
            return false;
        }

        // Удаляем блоги владельца (вместе с их топиками), включая персональный.
        $aBlogIds = $this->Blog()->GetBlogsByOwnerId($iUserId, true);
        if (!is_array($aBlogIds)) {
            $aBlogIds = array();
        }
        $oPersonalBlog = $this->Blog()->GetPersonalBlogByUserId($iUserId);
        if ($oPersonalBlog) {
            $aBlogIds[] = $oPersonalBlog->getId();
        }
        foreach (array_unique($aBlogIds) as $iBlogId) {
            $this->Blog()->DeleteBlog($iBlogId);
        }
        // Удаляем оставшиеся топики пользователя в чужих блогах.
        foreach ($this->oMapper->GetUserTopicIds($iUserId) as $iTopicId) {
            $this->Topic()->DeleteTopic($iTopicId);
        }
        // Удаляем комментарии с переподвязкой детей и пересчётом счётчиков.
        $aDeletedCommentIds = $this->oMapper->DeleteUserComments($iUserId);
        if (!empty($aDeletedCommentIds)) {
            $this->Searchd()->DeleteCommentsByIds($aDeletedCommentIds);
        }
        // Удаляем остальные связанные записи и самого пользователя.
        $this->oMapper->DeleteUserResidualData($iUserId);
        Cache::Clean(CleanMode::ALL);
        return true;
    }

    /**
     * Создаёт reminder и отправляет письмо со ссылкой на сброс пароля.
     */
    public function SendPasswordReset($oUser): bool
    {
        if (!$oUser) {
            return false;
        }
        $oReminder = Engine::GetEntity('User_Reminder');
        $oReminder->setCode(generateRandomString(32));
        $oReminder->setDateAdd(date('Y-m-d H:i:s'));
        $oReminder->setDateExpire(date('Y-m-d H:i:s', time() + 60 * 60 * 24 * 7));
        $oReminder->setDateUsed(null);
        $oReminder->setIsUsed(0);
        $oReminder->setUserId($oUser->getId());
        if (!$this->User()->AddReminder($oReminder)) {
            return false;
        }
        $this->Notify()->SendReminderCode($oUser, $oReminder);
        return true;
    }

    /* ---------------------------------------------------------------------
     * Блоги и инвайты
     * ------------------------------------------------------------------- */

    public function GetBlogTypes(bool $bNonEmpty = true): array
    {
        return $this->oMapper->GetBlogTypes($bNonEmpty);
    }

    public function GetBlogsAdmin(&$iCount, string $sType, bool $bNonEmpty, string $sSortKey, string $sSortDir, int $iPage, int $iPerPage): array
    {
        return $this->oMapper->GetBlogsAdmin($iCount, $sType, $bNonEmpty, $sSortKey, $sSortDir, $iPage, $iPerPage);
    }

    public function GetInvitesAdmin(&$iCount, array $aFilter, string $sSortKey, string $sSortDir, int $iPage, int $iPerPage): array
    {
        return $this->oMapper->GetInvitesAdmin($iCount, $aFilter, $sSortKey, $sSortDir, $iPage, $iPerPage);
    }

    public function DeleteInvites(array $aIds): int
    {
        return $this->oMapper->DeleteInvites($aIds);
    }
}
