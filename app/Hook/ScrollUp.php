<?php

namespace Imaginaria\Hook;

use Imaginaria\Config;
use Imaginaria\Core\Hook;

/**
 * Левая панель «Наверх» (бывший плагин up), включается через view.scroll_up.enabled.
 */
class ScrollUp extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_html_head_end', 'HeadEnd', __CLASS__, 1);
    }

    public function HeadEnd()
    {
        if (!(bool)Config::Get('view.scroll_up.enabled')) {
            return '';
        }

        $sWebRoot = rtrim((string)Config::Get('path.root.web'), '/');
        $sSrc = $sWebRoot . '/engine/assets/template/js/scrollup.js';

        return '<script type="text/javascript" src="' . htmlspecialchars($sSrc, ENT_QUOTES) . '"></script>' . PHP_EOL;
    }
}
