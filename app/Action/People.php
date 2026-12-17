<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Router;

use Imaginaria\Lang;
use Imaginaria\Message;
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
 * Экшен обработки статистики юзеров, т.е. УРЛа вида /people/
 *
 * @package actions
 * @since 1.0
 */
class People extends Action
{
    /**
     * Главное меню
     *
     * @var string
     */
    protected $sMenuHeadItemSelect = 'people';
    /**
     * Меню
     *
     * @var string
     */
    protected $sMenuItemSelect = 'all';

    /**
     * Инициализация
     *
     */
    public function Init()
    {
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('people'));
    }

    /**
     * Выполняется при завершении работы экшена
     *
     */
    public function EventShutdown()
    {
        /**
         * Загружаем в шаблон необходимые переменные
         */
        $this->Viewer()->Assign('sMenuHeadItemSelect', $this->sMenuHeadItemSelect);
        $this->Viewer()->Assign('sMenuItemSelect', $this->sMenuItemSelect);
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Регистрируем евенты
     *
     */
    protected function RegisterEvent()
    {
        $this->AddEvent('online', 'EventOnline');
        $this->AddEvent('new', 'EventNew');
        $this->AddEventPreg('/^(index)?$/i', '/^(page([1-9]\d{0,5}))?$/i', '/^$/i', 'EventIndex');
        $this->AddEventPreg('/^ajax-search$/i', 'EventAjaxSearch');

        $this->AddEventPreg('/^country$/i', '/^\d+$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventCountry');
        $this->AddEventPreg('/^city$/i', '/^\d+$/i', '/^(page([1-9]\d{0,5}))?$/i', 'EventCity');
    }

    /**
     * Поиск пользователей по логину
     */
    protected function EventAjaxSearch()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Получаем из реквеста первые быквы для поиска пользователей по логину
         */
        $sTitle = getRequest('user_login');
        if (is_string($sTitle) and mb_strlen($sTitle, 'utf-8')) {
            $sTitle = str_replace(array('_', '%'), array('\_', '\%'), $sTitle);
        } else {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Как именно искать: совпадение в любой частилогина, или только начало или конец логина
         */
        if (getRequest('isPrefix')) {
            $sTitle .= '%';
        } elseif (getRequest('isPostfix')) {
            $sTitle = '%' . $sTitle;
        } else {
            $sTitle = '%' . $sTitle . '%';
        }
        /**
         * Ищем пользователей
         */
        $aResult = $this->User()->GetUsersByFilter(array('activate' => 1, 'login' => $sTitle), array('user_rating' => 'desc'), 1, 50);
        /**
         * Формируем ответ
         */
        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aUsersList', $aResult['collection']);
        $oViewer->Assign('oUserCurrent', $this->User()->GetUserCurrent());
        $oViewer->Assign('sUserListEmpty', Lang::get('user_search_empty'));
        $this->Viewer()->AssignAjax('sText', $oViewer->Fetch("user_list.tpl"));
    }

    /**
     * Показывает юзеров по стране
     *
     */
    protected function EventCountry()
    {
        $this->sMenuItemSelect = 'country';
        /**
         * Страна существует?
         */
        if (!($oCountry = $this->Geo()->GetCountryById($this->getParam(0)))) {
            return parent::EventNotFound();
        }
        /**
         * Получаем статистику
         */
        $this->GetStats();
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(1, 2) ? $this->GetParamEventMatch(1, 2) : 1;
        /**
         * Получаем список вязей пользователей со страной
         */
        $aResult = $this->Geo()->GetTargets(array('country_id' => $oCountry->getId(), 'target_type' => 'user'), $iPage, Config::Get('module.user.per_page'));
        $aUsersId = array();
        foreach ($aResult['collection'] as $oTarget) {
            $aUsersId[] = $oTarget->getTargetId();
        }
        $aUsersCountry = $this->User()->GetUsersAdditionalData($aUsersId);
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.user.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('people') . $this->sCurrentEvent . '/' . $oCountry->getId());
        /**
         * Загружаем переменные в шаблон
         */
        if ($aUsersCountry) {
            $this->Viewer()->Assign('aPaging', $aPaging);
        }
        $this->Viewer()->Assign('oCountry', $oCountry);
        $this->Viewer()->Assign('aUsersCountry', $aUsersCountry);
    }

    /**
     * Получение статистики
     *
     */
    protected function GetStats()
    {
        /**
         * Статистика кто, где и т.п.
         */
        $aStat = $this->User()->GetStatUsers();
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aStat', $aStat);
    }

    /**
     * Показывает юзеров по городу
     *
     */
    protected function EventCity()
    {
        $this->sMenuItemSelect = 'city';
        /**
         * Город существует?
         */
        if (!($oCity = $this->Geo()->GetCityById($this->getParam(0)))) {
            return parent::EventNotFound();
        }
        /**
         * Получаем статистику
         */
        $this->GetStats();
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(1, 2) ? $this->GetParamEventMatch(1, 2) : 1;
        /**
         * Получаем список юзеров
         */
        $aResult = $this->Geo()->GetTargets(array('city_id' => $oCity->getId(), 'target_type' => 'user'), $iPage, Config::Get('module.user.per_page'));
        $aUsersId = array();
        foreach ($aResult['collection'] as $oTarget) {
            $aUsersId[] = $oTarget->getTargetId();
        }
        $aUsersCity = $this->User()->GetUsersAdditionalData($aUsersId);
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.user.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('people') . $this->sCurrentEvent . '/' . $oCity->getId());
        /**
         * Загружаем переменные в шаблон
         */
        if ($aUsersCity) {
            $this->Viewer()->Assign('aPaging', $aPaging);
        }
        $this->Viewer()->Assign('oCity', $oCity);
        $this->Viewer()->Assign('aUsersCity', $aUsersCity);
    }

    /**
     * Показываем последних на сайте
     *
     */
    protected function EventOnline()
    {
        $this->sMenuItemSelect = 'online';
        /**
         * Последние по визиту на сайт
         */
        $aUsersLast = $this->User()->GetUsersByDateLast(15);
        $this->Viewer()->Assign('aUsersLast', $aUsersLast);
        /**
         * Получаем статистику
         */
        $this->GetStats();
    }

    /**
     * Показываем новых на сайте
     *
     */
    protected function EventNew()
    {
        $this->sMenuItemSelect = 'new';
        /**
         * Последние по регистрации
         */
        $aUsersRegister = $this->User()->GetUsersByDateRegister(15);
        $this->Viewer()->Assign('aUsersRegister', $aUsersRegister);
        /**
         * Получаем статистику
         */
        $this->GetStats();
    }

    /**
     * Показываем юзеров
     *
     */
    protected function EventIndex()
    {
        /**
         * Получаем статистику
         */
        $this->GetStats();
        /**
         * По какому полю сортировать
         */
        $sOrder = 'user_rating';
        if (getRequest('order')) {
            $sOrder = getRequestStr('order');
        }
        /**
         * В каком направлении сортировать
         */
        $sOrderWay = 'desc';
        if (getRequest('order_way')) {
            $sOrderWay = getRequestStr('order_way');
        }
        $aFilter = array(
            'activate' => 1
        );
        /**
         * Передан ли номер страницы
         */
        $iPage = $this->GetParamEventMatch(0, 2) ? $this->GetParamEventMatch(0, 2) : 1;
        /**
         * Получаем список юзеров
         */
        $aResult = $this->User()->GetUsersByFilter($aFilter, array($sOrder => $sOrderWay), $iPage, Config::Get('module.user.per_page'));
        $aUsers = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.user.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('people') . 'index', array('order' => $sOrder, 'order_way' => $sOrderWay));
        /**
         * Получаем алфавитный указатель на список пользователей
         */
        $aPrefixUser = $this->User()->GetGroupPrefixUser(1);
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign('aUsersRating', $aUsers);
        $this->Viewer()->Assign('aPrefixUser', $aPrefixUser);
        $this->Viewer()->Assign("sUsersOrder", htmlspecialchars($sOrder));
        $this->Viewer()->Assign("sUsersOrderWay", htmlspecialchars($sOrderWay));
        $this->Viewer()->Assign("sUsersOrderWayNext", htmlspecialchars($sOrderWay == 'desc' ? 'asc' : 'desc'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('index');
    }
}
