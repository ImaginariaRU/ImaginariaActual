<?php

use Imaginaria\Core\Hook;
use Imaginaria\Core\Plugin;

class PluginFontsize_HookFontsize extends Hook
{
    const ConfigKey = 'fontsize';
    const HooksArray = [
        'engine_init_complete'          =>  'EngineInitComplete',
        'template_topic_content_begin'  =>  'TopicContent',
        'template_topic_content_end'    =>  'TopicContent',
        'template_footer_end'           =>  'FooterEnd',
    ];

    public function RegisterHook()
    {
        $plugin_config_key = $this::ConfigKey;
        foreach ($this::HooksArray as $hook => $callback) {
            $this->AddHook(
                $hook,
                $callback,
                __CLASS__,
                Config::Get("plugin.{$plugin_config_key}.hook_priority.{$hook}") ?? 1
            );
        }
    }

    // ---

    public function EngineInitComplete()
    {
        // add CSS and JS
        $sTemplateWebPath = Plugin::GetTemplateWebPath(__CLASS__);
        $this->Viewer()->AppendStyle($sTemplateWebPath . 'css/style.css');
        $this->Viewer()->AppendScript($sTemplateWebPath . 'js/init.js');
    }

    // ---

    public function TopicContent()
    {
        return $this->Viewer()->Fetch(Plugin::GetTemplatePath(__CLASS__) . 'topic_content.tpl');
    }

    // ---

    public function FooterEnd()
    {
        return $this->Viewer()->Fetch(Plugin::GetTemplatePath(__CLASS__) . 'footer_end.tpl');
    }

}
