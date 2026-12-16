<?php
/*
  Urlredirect plugin
  (P) PSNet, 2008 - 2012
  http://psnet.lookformp3.net/
  http://livestreet.ru/profile/PSNet/
  http://livestreetcms.com/profile/PSNet/
*/

if (!class_exists('Plugin')) {
    die ('Kokobubble!');
}

class PluginUrlredirect extends Plugin
{

    protected $aInherits = array(
        'module' => array('ModuleText')
    );

    // ---

    public function Activate()
    {
        return true;
    }

    // ---

    public function Init()
    {
    }


    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'you_wanna_go' => 'Переход по внешней ссылке',
          'and_leave_this_site' => 'И этим действием вы покидаете сайт. Нажмите ниже на линк, если хотите перейти. Администрация сайта ответственности за это не несет.',
          'maybe_stay_here' => 'А может вернемся?..',
          'this_can_be_dangerous' => 'Переход по этой внешней ссылке значится как опасный. Рекомендуется не посещать этот сайт.',
          'referer_protection_caution' => 'В целях защиты ссылка на внешний сайт деактивирована. Вам нужно нажать на ссылку на нашем сайте снова.',
          'you_will_be_forwarded_in_N_sec' => 'Вы будете автоматически перенаправлены на запрашиваемую вами страницу через <b>%%seconds%%</b> секунд.',
        );
    }

}

?>