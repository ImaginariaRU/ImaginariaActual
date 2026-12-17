<?php

namespace Imaginaria\Plugins\Niceurl;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Plugin as CorePlugin;
use Imaginaria\Plugins\Niceurl\Module\Niceurl as NiceurlModule;

class Plugin extends CorePlugin
{
    protected $aInherits = array(
        'module' => array('ModuleTopic'),
        'entity' => array('ModuleTopic_EntityTopic'),
    );

    /**
     * Активация плагина
     */
    public function Activate()
    {
        if (!$this->isTableExists('prefix_niceurl_topic')) {
            /**
             * При активации выполняем SQL дамп
             */
            $this->ExportSQL(dirname(__DIR__) . '/dump.sql');
        }
        set_time_limit(0);
        /**
         * Пересохраняем все топики
         * Получаем топики порциями
         */
        $oNiceurl = Engine::getInstance()->GetModuleObject(NiceurlModule::class);
        $iCurrPage = 1;
        while ($aTopics = $oNiceurl->GetTopicsHeadAll($iCurrPage, 20)) {
            foreach ($aTopics as $oTopic) {
                $oNiceurl->UpdateTopicUrl($oTopic);
            }
            $iCurrPage++;
        }
        return true;
    }

    /**
     * Инициализация плагина
     */
    public function Init()
    {
    }

    public static function GetConfig(): array
    {
        return array(
            'table' => array(
                'topic' => '___db.table.prefix___niceurl_topic',
            ),
            'url' => '/%blog%/%title%',
            'url_postfix' => '.html',
            'url_personal_blog' => 'p',
        );
    }

    public static function Configure(): void
    {
        $aRouterUri = Config::Get('router.uri');
        unset($aRouterUri['~^(\d+)\.html~i']);

        $sUrl = Config::Get('plugin.niceurl.url');
        $sUrlPostfix = Config::Get('plugin.niceurl.url_postfix');
        $aUrlPreg = self::urlToPreg($sUrl);
        $sUrlPreg = '~^' . $aUrlPreg['search'] . preg_quote($sUrlPostfix) . '~i';

        Config::Set('plugin.niceurl.url_preg', $sUrlPreg);
        $aRouterUri[$sUrlPreg] = 'error/' . $aUrlPreg['replace'] . $sUrlPostfix;
        Config::Set('router.uri', $aRouterUri);
    }

    private static function urlToPreg($sUrl): array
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
