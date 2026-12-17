<?php
/*
  Delayed post plugin
  (P) Rafrica.net Studio, 2010 - 2012
  http://we.rafrica.net/
*/

if (!class_exists('Plugin')) {
    die(__FILE__ . ' : Hacking attemp!');
}


class PluginDelayedpost extends Plugin
{

    protected $aInherits = array(
        'mapper' => array('ModuleTopic_MapperTopic', 'ModuleStream_MapperStream'),
        'module' => array('ModuleStream', 'ModuleTopic'),
    );

    public function Activate()
    {
        return true;
    }

    //*********************************************************************************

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
          'sidebar_title' => 'Время публикации',
          'sidebar_title_not_active' => '(время не задано)',
          'sidebar_clear_date_select_title' => 'Очистить изменение даты',
          'sidebar_time_on_server' => 'Время на сервере:',
          'sidebar_time_on_server_not_auto' => '(не обновляется)',
          'new_topic_action_timeshifted' => 'Отложенные',
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'UserAllowed' => true,
            'PossibleYears' => array(
                'Текущего года' => date("Y"),
                'Следующего года' => date("Y") + 1,
            ),
            'PossibleMonths' => array(
                'Января' => '01',
                'Февраля' => '02',
                'Марта' => '03',
                'Апреля' => '04',
                'Мая' => '05',
                'Июня' => '06',
                'Июля' => '07',
                'Августа' => '08',
                'Сентября' => '09',
                'Октября' => '10',
                'Ноября' => '11',
                'Декабря' => '12',
            ),
            'PossibleDays' => array(
                '01' => '01', '02' => '02', '03' => '03', '04' => '04', '05' => '05',
                '06' => '06', '07' => '07', '08' => '08', '09' => '09', '10' => '10',
                '11' => '11', '12' => '12', '13' => '13', '14' => '14', '15' => '15',
                '16' => '16', '17' => '17', '18' => '18', '19' => '19', '20' => '20',
                '21' => '21', '22' => '22', '23' => '23', '24' => '24', '25' => '25',
                '26' => '26', '27' => '27', '28' => '28', '29' => '29', '30' => '30',
                '31' => '31',
            ),
            'TimeHours' => array(
                '00', '01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11',
                '12', '13', '14', '15', '16', '17', '18', '19', '20', '21', '22', '23',
            ),
            'TimeMinutes' => array(
                '00', '01', '02', '03', '04', '05', '06', '07', '08', '09', '10', '11', '12', '13', '14', '15', '16', '17', '18', '19',
                '20', '21', '22', '23', '24', '25', '26', '27', '28', '29', '30', '31', '32', '33', '34', '35', '36', '37', '38', '39',
                '40', '41', '42', '43', '44', '45', '46', '47', '48', '49', '50', '51', '52', '53', '54', '55', '56', '57', '58', '59',
            ),
            'url' => 'delayedpost',
        );
    }

    public static function Configure(): void
    {
        Config::Set('block.rule_topic_delayedpost', array(
            'action' => array(
                'link' => array('add', 'edit'),
                'question' => array('add', 'edit'),
                'topic' => array('add', 'edit'),
                'photoset' => array('add', 'edit'),
            ),
            'blocks' => array(
                'right' => array(
                    'datechange' => array(
                        'params' => array('plugin' => 'delayedpost')
                    )
                )
            )
        ));

        Config::Set('router.page.' . Config::Get('plugin.delayedpost.url'), 'PluginDelayedpost_ActionDelayedpost');
    }

}
