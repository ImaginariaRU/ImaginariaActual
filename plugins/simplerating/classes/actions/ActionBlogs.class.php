<?php

use Imaginaria\Lang;

class PluginSimplerating_ActionBlogs extends PluginSimplerating_Inherit_ActionBlogs
{

    protected function EventShowBlogs()
    {
        /**
         * По какому полю сортировать
         */
        $sOrder = Config::Get('plugin.simplerating.sort_blogs_by_count_user') ? 'blog_count_user' : 'blog_count_topic';

        if (getRequest('order')) {
            $sOrder = (string)getRequest('order');
        }
        /**
         * В каком направлении сортировать
         */
        $sOrderWay = 'desc';
        if (getRequest('order_way')) {
            $sOrderWay = (string)getRequest('order_way');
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
        $event_match = $this->GetEventMatch(2);

        if ($event_match && preg_match("/^\d+$/i", (string)$event_match)) {
            $iPage = $event_match;
        } else {
            $iPage = 1;
        }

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