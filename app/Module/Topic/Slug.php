<?php

namespace Imaginaria\Module\Topic;

use Imaginaria\Config;
use Imaginaria\Core\Engine;

/**
 * Генерация и разбор URL-слагов топиков (ранее функциональность плагина niceurl).
 */
class Slug
{
    const CONFIG_PREFIX = 'module.topic.slug';

    public static function Get(string $sKey, $mDefault = null)
    {
        $mValue = Config::Get(self::CONFIG_PREFIX . '.' . $sKey);
        if ($mValue === null) {
            $mValue = Config::Get('plugin.niceurl.' . $sKey);
        }
        return $mValue ?? $mDefault;
    }

    public static function Table(): string
    {
        return (string)self::Get('table', '___db.table.prefix___niceurl_topic');
    }

    /**
     * Добавляет правило разбора niceurl в router.uri. Вызывается из config/loader.php
     * до создания Router.
     */
    public static function ConfigureRouter(): void
    {
        $aRouterUri = (array)Config::Get('router.uri');
        unset($aRouterUri['~^(\d+)\.html~i']);

        $sUrl = trim((string)self::Get('url', '/%blog%/%title%'), '/ ');
        $sUrlPostfix = (string)self::Get('url_postfix', '.html');
        $aUrlPreg = self::urlToPreg($sUrl);
        $sUrlPreg = '~^' . $aUrlPreg['search'] . preg_quote($sUrlPostfix) . '~i';

        Config::Set(self::CONFIG_PREFIX . '.url_preg', $sUrlPreg);
        $aRouterUri[$sUrlPreg] = 'error/' . $aUrlPreg['replace'] . $sUrlPostfix;
        Config::Set('router.uri', $aRouterUri);
    }

    public static function BuildUrlForTopic($oTopic): string
    {
        $sUrlSource = self::Get('url', '/%blog%/%title%') . self::Get('url_postfix', '.html');

        $iTimestamp = strtotime($oTopic->GetDateAdd());
        $aPreg = array(
            '%year%' => date('Y', $iTimestamp),
            '%month%' => date('m', $iTimestamp),
            '%day%' => date('d', $iTimestamp),
            '%hour%' => date('H', $iTimestamp),
            '%minute%' => date('i', $iTimestamp),
            '%second%' => date('s', $iTimestamp),
            '%id%' => $oTopic->GetId(),
            '%title%' => $oTopic->getTitleLat(),
        );

        $sBlogUrl = $oTopic->getBlog()->getUrl();
        if ($oTopic->getBlog()->getType() == 'personal') {
            $sBlogUrl = self::Get('url_personal_blog', 'p');
            $sUrlSource = str_replace('%blog%', $sBlogUrl, $sUrlSource);
        }
        $aPreg['%blog%'] = $sBlogUrl;

        if (str_contains($sUrlSource, '%login%')) {
            if (!($oUser = $oTopic->getUser())) {
                $oUser = Engine::getInstance()->GetModuleObject('User')->GetUserById($oTopic->getUserId());
            }
            $aPreg['%login%'] = $oUser->getLogin();
        }

        $sUrl = strtr($sUrlSource, $aPreg);
        return Config::Get('path.root.web') . $sUrl;
    }

    public static function Translit($sText, $bLower = true): string
    {
        $aConverter = array(
            'а' => 'a', 'б' => 'b', 'в' => 'v',
            'г' => 'g', 'д' => 'd', 'е' => 'e',
            'ё' => 'e', 'ж' => 'zh', 'з' => 'z',
            'и' => 'i', 'й' => 'y', 'к' => 'k',
            'л' => 'l', 'м' => 'm', 'н' => 'n',
            'о' => 'o', 'п' => 'p', 'р' => 'r',
            'с' => 's', 'т' => 't', 'у' => 'u',
            'ф' => 'f', 'х' => 'h', 'ц' => 'c',
            'ч' => 'ch', 'ш' => 'sh', 'щ' => 'sch',
            'ь' => "'", 'ы' => 'y', 'ъ' => "'",
            'э' => 'e', 'ю' => 'yu', 'я' => 'ya',

            'А' => 'A', 'Б' => 'B', 'В' => 'V',
            'Г' => 'G', 'Д' => 'D', 'Е' => 'E',
            'Ё' => 'E', 'Ж' => 'Zh', 'З' => 'Z',
            'И' => 'I', 'Й' => 'Y', 'К' => 'K',
            'Л' => 'L', 'М' => 'M', 'Н' => 'N',
            'О' => 'O', 'П' => 'P', 'Р' => 'R',
            'С' => 'S', 'Т' => 'T', 'У' => 'U',
            'Ф' => 'F', 'Х' => 'H', 'Ц' => 'C',
            'Ч' => 'Ch', 'Ш' => 'Sh', 'Щ' => 'Sch',
            'Ь' => "'", 'Ы' => 'Y', 'Ъ' => "'",
            'Э' => 'E', 'Ю' => 'Yu', 'Я' => 'Ya',

            ' ' => '-', '.' => '', '/' => '-',
        );
        $sRes = strtr($sText, $aConverter);
        if ($sResIconv = @iconv('UTF-8', 'ISO-8859-1//IGNORE//TRANSLIT', $sRes)) {
            $sRes = $sResIconv;
        }
        if (preg_match('/[^A-Za-z0-9_\-]/', $sRes)) {
            $sRes = preg_replace('/[^A-Za-z0-9_\-]/', '', $sRes);
            $sRes = preg_replace('/\-+/', '-', $sRes);
        }
        if ($bLower) {
            $sRes = strtolower($sRes);
        }
        return $sRes;
    }

    protected static function urlToPreg($sUrl): array
    {
        $aPreg = array(
            '%year%' => '(\d{4})',
            '%month%' => '(\d{2})',
            '%day%' => '(\d{2})',
            '%hour%' => '(\d{2})',
            '%minute%' => '(\d{2})',
            '%second%' => '(\d{2})',
            '%login%' => '([\da-z\s\_\-]+)',
            '%blog%' => '([\da-z\_\-]+)',
            '%id%' => '(\d+)',
            '%title%' => '([\w_\-]+)',
        );

        $sUrl = trim($sUrl, '/ ');
        $sUrlEscape = $sUrlEscapeReplace = preg_quote($sUrl);

        if (preg_match_all('#%\w+%#', $sUrlEscape, $aMatch)) {
            foreach ($aMatch[0] as $k => $sFind) {
                $sReplace = '\\' . ($k + 1);
                $sUrlEscapeReplace = str_replace($sFind, $sReplace, $sUrlEscapeReplace);
            }
        }

        $sUrlEscape = strtr($sUrlEscape, $aPreg);
        return array('search' => $sUrlEscape, 'replace' => $sUrlEscapeReplace);
    }
}
