<?php

namespace Imaginaria\Module\Admin;

use Imaginaria\Config;

/**
 * Политика проверки доменов email при регистрации.
 *
 * Режимы:
 *   white — разрешены только домены из белого списка;
 *   black — запрещены домены из чёрного списка, остальные разрешены.
 */
class EmailDomainPolicy
{
    public const MODE_WHITE = 'white';
    public const MODE_BLACK = 'black';

    public static function NormalizeDomain($sDomain): string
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

    public static function ExtractDomain($sEmail): string
    {
        $sEmail = trim((string)$sEmail);
        $iPos = strrpos($sEmail, '@');
        if ($iPos === false) {
            return '';
        }
        return self::NormalizeDomain(substr($sEmail, $iPos + 1));
    }

    public static function IsValidDomain(string $sDomain): bool
    {
        if ($sDomain === '' || strlen($sDomain) > 253) {
            return false;
        }
        if (strpos($sDomain, '.') === false) {
            return false;
        }
        return (bool)preg_match('/^(?=.{3,253}$)(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?$/', $sDomain);
    }

    public static function NormalizeMode($sMode): string
    {
        return strtolower(trim((string)$sMode)) === self::MODE_BLACK ? self::MODE_BLACK : self::MODE_WHITE;
    }

    /**
     * Возвращает режим из конфига или переданного массива конфигурации.
     */
    public static function GetMode(?array $aConfig = null): string
    {
        if ($aConfig !== null) {
            $mMode = $aConfig['general']['reg']['restrictions'] ?? null;
        } else {
            $mMode = Config::Get('general.reg.restrictions');
        }
        return self::NormalizeMode($mMode);
    }

    /**
     * Проверяет email по спискам доменов с учётом режима.
     *
     * @param string $sEmail
     * @param string[] $aAllowedDomains
     * @param string[] $aDeniedDomains
     * @param string $sMode
     * @return bool
     */
    public static function IsAllowed(
        string $sEmail,
        array $aAllowedDomains,
        array $aDeniedDomains,
        string $sMode = self::MODE_BLACK
    ): bool {
        $sDomain = self::ExtractDomain($sEmail);
        if ($sDomain === '') {
            return false;
        }

        $aAllowed = array_flip(array_map(array(self::class, 'NormalizeDomain'), $aAllowedDomains));
        $aDenied = array_flip(array_map(array(self::class, 'NormalizeDomain'), $aDeniedDomains));
        $sMode = self::NormalizeMode($sMode);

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

        return $sMode === self::MODE_BLACK;
    }
}
