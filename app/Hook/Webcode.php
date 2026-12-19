<?php

namespace Imaginaria\Hook;

use Imaginaria\Core\Hook;

/**
 * Вывод веб-кодов (бывший плагин newwebcode) в шаблонные хуки.
 */
class Webcode extends Hook
{
    public const PLUGIN = 'newwebcode';

    public function RegisterHook()
    {
        $this->AddHook('template_html_head_begin', 'HtmlHeadBegin', __CLASS__, 1);
        $this->AddHook('template_html_head_end', 'HtmlHeadEnd', __CLASS__, 1);
        $this->AddHook('template_body_begin', 'BodyBegin', __CLASS__, 1);
        $this->AddHook('template_body_end', 'BodyEnd', __CLASS__, 1);
        $this->AddHook('template_copyright', 'Copyright', __CLASS__, 1);
        $this->AddHook('template_footer_end', 'FooterEnd', __CLASS__, 1);
    }

    protected function RenderField(string $sField): string
    {
        $mValue = $this->PluginSettings()->Get(self::PLUGIN, $sField, '');
        return is_string($mValue) ? $mValue : '';
    }

    public function HtmlHeadBegin()
    {
        return $this->RenderField('html_head_begin');
    }

    public function HtmlHeadEnd()
    {
        return $this->RenderField('html_head_end');
    }

    public function BodyBegin()
    {
        return $this->RenderField('body_begin');
    }

    public function BodyEnd()
    {
        return $this->RenderField('body_end');
    }

    public function Copyright()
    {
        return $this->RenderField('copyright');
    }

    public function FooterEnd()
    {
        return $this->RenderField('footer_end');
    }
}
