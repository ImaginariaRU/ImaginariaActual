<?php

namespace Imaginaria\Hook;

use Imaginaria\Config;
use Imaginaria\Core\Hook;
use Imaginaria\Core\Router;

/**
 * Конфигурация клиентского обновления блока «Прямой эфир».
 */
class Broadcast extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_html_head_end', 'HeadEnd', __CLASS__, 1);
    }

    public function HeadEnd()
    {
        $iInterval = (int)Config::Get('view.broadcast.interval');
        if ($iInterval < 1) {
            $iInterval = 60;
        }

        $sAjaxPath = (string)parse_url(Router::GetPath('ajax'), PHP_URL_PATH);
        if ($sAjaxPath === '') {
            $sAjaxPath = '/ajax/';
        }
        $sAjaxPath = rtrim($sAjaxPath, '/') . '/';

        $aConfig = array(
            'live' => (bool)Config::Get('view.broadcast.live'),
            'interval' => $iInterval,
            'urls' => array(
                'comment' => $sAjaxPath . 'stream/comment/',
                'topic' => $sAjaxPath . 'stream/topic/',
            ),
        );

        $sJson = json_encode($aConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return '<script type="text/javascript">window.ImaginariaBroadcast = ' . $sJson . ';</script>' . PHP_EOL;
    }
}
