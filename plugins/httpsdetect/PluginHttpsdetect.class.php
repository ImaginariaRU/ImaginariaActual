<?php
/**
 * HTTPS Detect - отслеживание HTTP / HTTPS входа на сайт
 *
 * Версия:    1.0.1
 * Автор:    Александр Вереник
 * Профиль:    http://livestreet.ru/profile/Wasja/
 * GitHub:    https://github.com/wasja1982/livestreet_httpsdetect
 *
 **/

/**
 * Запрещаем напрямую через браузер обращение к этому файлу.
 */
if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginHttpsdetect extends Plugin
{

    protected $aInherits = array(
        'action' => array('ActionAjax'),
        'entity' => array(
            'ModuleUser_EntityUser',
            'ModuleTopic_EntityTopic',
            'ModuleTopic_EntityTopicPhoto',
            'ModuleComment_EntityComment',
            'ModuleBlog_EntityBlog',
            'ModuleTalk_EntityTalk',
            'ModuleWall_EntityWall',
            'PluginPage_ModulePage_EntityPage' => 'PluginHttpsdetect_ModulePage_EntityPage'
        ),
        'module' => array('ModuleViewer')
    );

    static public function CorrectUrl($sUrl, $bBidirect = true)
    {
        $sUrl = (string)$sUrl;

        $bHttps = Config::Get('plugin.httpsdetect.https');
        if ($bHttps) {
            $sUrl = str_replace('http://', 'https://', $sUrl);
        } elseif ($bBidirect) {
            $sUrl = str_replace('https://', 'http://', $sUrl);
        }
        return $sUrl;
    }

    static public function CorrectImages($sText, $bBidirect = true)
    {
        $sText = (string)$sText;

        $bHttps = Config::Get('plugin.httpsdetect.https');
        if (Config::Get('plugin.httpsdetect.correct_img_src')) {
            $aServers = array(parse_url(Config::Get('path.root.web'), PHP_URL_HOST));
            if (Config::Get('plugin.httpsdetect.staticdomain')) {
                $aServers[] = parse_url(Config::Get('plugin.staticdomain.static_web'), PHP_URL_HOST);
            }
            $sServers = count($aServers) > 1 ? ('[' . implode('|', $aServers) . ']') : $aServers[0];
            if ($bHttps) {
                $sText = preg_replace('~(src\s*=\s*["|\'])http:\/\/(' . $sServers . ')~musi', '$1https://$2', $sText);
            } elseif ($bBidirect) {
                $sText = preg_replace('~(src\s*=\s*["|\'])https:\/\/(' . $sServers . ')~musi', '$1http://$2', $sText);
            }
        }
        if (Config::Get('plugin.httpsdetect.correct_video_src') && $bHttps) {
            $sText = str_replace('http://www.youtube.com/embed/', 'https://www.youtube.com/embed/', $sText);
            $sText = str_replace('http://player.vimeo.com/video/', 'https://player.vimeo.com/video/', $sText);
            $sText = str_replace('http://video.rutube.ru/', 'https://video.rutube.ru/', $sText);
            $sText = str_replace('http://video.yandex.ru/users/', 'https://video.yandex.ru/users/', $sText);
        }
        return $sText;
    }

    /**
     * Активация плагина
     */
    public function Activate()
    {
        return true;
    }

    /**
     * Инициализация плагина
     */
    public function Init()
    {
        $bStaticDomain = false;
        if (class_exists('PluginStaticdomain')) {
            $plugins = $this->Plugin()->GetActivePlugins();
            if (in_array('staticdomain', $plugins)) {
                $bStaticDomain = true;
            }
        }
        Config::Set('plugin.httpsdetect.staticdomain', $bStaticDomain);
        return true;
    }

    public static function GetConfig(): array
    {
        return array(
            'correct_js_link' => true,
            'correct_css_link' => true,
            'correct_img_src' => true,
            'correct_video_src' => true,
            'separate_path' => false,
            'https' => false,
        );
    }

    public static function Configure(): void
    {
        $bHttps = ((isset($_SERVER['HTTP_SCHEME']) && strtolower($_SERVER['HTTP_SCHEME']) == 'https') ||
            (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] != 'off') ||
            (isset($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower($_SERVER['HTTP_X_FORWARDED_PROTO']) == 'https') ||
            (($_SERVER['SERVER_PORT'] ?? 80) == 443));

        $sUrl = Config::Get('path.root.web');
        Config::Set('path.root.web',
            $bHttps ? str_replace('http://', 'https://', $sUrl) : str_replace('https://', 'http://', $sUrl)
        );

        $sUrl = Config::Get('path.static.root');
        Config::Set('path.static.root',
            $bHttps ? str_replace('http://', 'https://', $sUrl) : str_replace('https://', 'http://', $sUrl)
        );

        Config::Set('plugin.httpsdetect.https', $bHttps);

        if (Config::Get('plugin.httpsdetect.separate_path')) {
            Config::Set('path.smarty.cache', Config::Get('path.smarty.cache') . ($bHttps ? DIRECTORY_SEPARATOR . 'https' : ''));
            @mkdir(Config::Get('path.smarty.cache'), 0755, true);
        }
    }

}