<?php
/*-------------------------------------------------------
*
*   LiveStreet Engine Social Networking
*   Copyright © 2008 Mzhelskiy Maxim
*
*--------------------------------------------------------
*
*   Official site: www.livestreet.ru
*   Contact e-mail: rus.engine@gmail.com
*
*   GNU General Public License, version 2:
*   http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*
---------------------------------------------------------
*/

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginNiceurl extends Plugin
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
            $this->ExportSQL(dirname(__FILE__) . '/dump.sql');
        }
        set_time_limit(0);
        require_once(Config::Get('path.root.server') . '/plugins/niceurl/include/function.php');
        /**
         * Пересохраняем все топики
         * Получаем топики порциями
         */
        $iCurrPage = 1;
        while ($aTopics = $this->PluginNiceurl_Niceurl_GetTopicsHeadAll($iCurrPage, 20)) {
            foreach ($aTopics as $oTopic) {
                $this->PluginNiceurl_Niceurl_UpdateTopicUrl($oTopic);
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
