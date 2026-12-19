<?php

namespace Imaginaria\Hook;

use Imaginaria\Core\Hook;
use Imaginaria\Core\Router;

/**
 * Конфигурация базового клиентского рендера текста:
 * @username → ссылка на профиль, %username% → ссылка на профиль читателя.
 */
class TextRender extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_html_head_end', 'InjectConfig', __CLASS__, 10);
    }

    public function InjectConfig()
    {
        $aConfig = array(
            'resolveUrl' => '',
            'currentUser' => null,
        );

        $sAjaxPath = (string)parse_url(Router::GetPath('ajax'), PHP_URL_PATH);
        if ($sAjaxPath !== '') {
            $aConfig['resolveUrl'] = rtrim($sAjaxPath, '/') . '/render/users/';
        }

        if ($this->User()->IsAuthorization()) {
            $oUser = $this->User()->GetUserCurrent();
            if ($oUser) {
                $aConfig['currentUser'] = array(
                    'login' => (string)$oUser->getLogin(),
                    'webPath' => (string)$oUser->getUserWebPath(),
                );
            }
        }

        $sJson = json_encode($aConfig, JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT);

        return '<script type="text/javascript">window.ImaginariaTextRender = ' . $sJson . ';</script>' . PHP_EOL;
    }
}
