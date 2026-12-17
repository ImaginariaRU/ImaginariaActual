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
 * Экшен обработки УРЛа вида /comments/
 *
 * @package actions
 * @since 1.0
 */
class Blogs extends Action
{
    /**
     * Инициализация
     */
    public function Init()
    {
        /**
         * Загружаем в шаблон JS текстовки
         */
        Lang::addJs(array(
            'blog_join', 'blog_leave'
        ));
    }

    /**
     * Регистрируем евенты
     */
    protected function RegisterEvent()
    {
        $this->AddEventPreg('/^(page([1-9]\d{0,5}))?$/i', 'EventShowBlogs');
        $this->AddEventPreg('/^ajax-search$/i', 'EventAjaxSearch');
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Поиск блогов по названию
     */
    protected function EventAjaxSearch()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Получаем из реквеста первые буквы блога
         */
        if ($sTitle = getRequestStr('blog_title')) {
            $sTitle = str_replace('%', '', $sTitle);
        }
        if (!$sTitle) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Ищем блоги
         */
        $aResult = $this->Blog()->GetBlogsByFilter(array('exclude_type' => 'personal', 'title' => "%{$sTitle}%"), array('blog_title' => 'asc'), 1, 100);
        /**
         * Формируем и возвращает ответ
         */
        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('aBlogs', $aResult['collection']);
        $oViewer->Assign('oUserCurrent', $this->User()->GetUserCurrent());
        $oViewer->Assign('sBlogsEmptyList', Lang::get('blogs_search_empty'));
        $this->Viewer()->AssignAjax('sText', $oViewer->Fetch("blog_list.tpl"));
    }

    /**
     * Отображение списка блогов
     */
    protected function EventShowBlogs()
    {
        /**
         * По какому полю сортировать
         */
        $sOrder = 'blog_rating';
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
        /**
         * Фильтр поиска блогов
         */
        $aFilter = array(
            'exclude_type' => 'personal'
        );
        /**
         * Передан ли номер страницы
         */
        $iPage = preg_match("/^\d+$/i", $this->GetEventMatch(2)) ? $this->GetEventMatch(2) : 1;
        /**
         * Получаем список блогов
         */
        $aResult = $this->Blog()->GetBlogsByFilter($aFilter, array($sOrder => $sOrderWay), $iPage, Config::Get('module.blog.per_page'));
        $aBlogs = $aResult['collection'];
        /**
         * Формируем постраничность
         */
        $aPaging = $this->Viewer()->MakePaging($aResult['count'], $iPage, Config::Get('module.blog.per_page'), Config::Get('pagination.pages.count'), Router::GetPath('blogs'), array('order' => $sOrder, 'order_way' => $sOrderWay));
        /**
         * Загружаем переменные в шаблон
         */
        $this->Viewer()->Assign('aPaging', $aPaging);
        $this->Viewer()->Assign("aBlogs", $aBlogs);
        $this->Viewer()->Assign("sBlogOrder", htmlspecialchars($sOrder));
        $this->Viewer()->Assign("sBlogOrderWay", htmlspecialchars($sOrderWay));
        $this->Viewer()->Assign("sBlogOrderWayNext", htmlspecialchars($sOrderWay == 'desc' ? 'asc' : 'desc'));
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('blog_menu_all_list'));
        /**
         * Устанавливаем шаблон вывода
         */
        $this->SetTemplateAction('index');
    }
}
