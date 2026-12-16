<?php

use Imaginaria\Lang;

class PluginSimplerating_ActionAjax extends PluginSimplerating_Inherit_ActionAjax
{
    protected $sOrderBlogsBy;


    public function Init()
    {
        parent::Init();

        $this->sOrderBlogsBy = Config::Get('plugin.simplerating.sort_blogs_by_count_user') ? 'blog_count_user' : 'blog_count_topic';
    }

    /**
     * Обработка получения TOP блогов
     * Используется в блоке "TOP блогов"
     *
     */
    protected function EventBlogsTop()
    {
        /**
         * Получаем список блогов и формируем ответ
         */
        if ($aResult = $this->Blog_GetBlogsByFilter(array('exclude_type' => 'personal'), array($this->sOrderBlogsBy => 'desc'), 1, Config::Get('block.blogs.row'))) {
            $aBlogs = $aResult['collection'];
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            $this->Message()->AddErrorSingle(Lang::get('system_error'), Lang::get('error'));
            return;
        }
    }


    /**
     * Обработка получения своих блогов
     * Используется в блоке "TOP блогов"
     *
     */
    protected function EventBlogsSelf()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            $this->Message()->AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Получаем список блогов и формируем ответ
         */

        if ($aBlogs = $this->Blog_GetBlogsByFilter(array('exclude_type' => 'personal', 'user_owner_id' => $this->oUserCurrent->getId()), array($this->sOrderBlogsBy => 'desc'), 1, Config::Get('block.blogs.row'))) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs['collection']);
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            $this->Message()->AddErrorSingle(Lang::get('block_blogs_self_error'), Lang::get('attention'));
            return;
        }
    }

    /**
     * Обработка получения подключенных блогов
     * Используется в блоке "TOP блогов"
     *
     */
    protected function EventBlogsJoin()
    {
        /**
         * Пользователь авторизован?
         */
        if (!$this->oUserCurrent) {
            $this->Message()->AddErrorSingle(Lang::get('need_authorization'), Lang::get('error'));
            return;
        }
        /**
         * Получаем список блогов и формируем ответ
         */
        if ($aBlogs = $this->Blog_GetBlogsJoin($this->oUserCurrent->getId(), Config::Get('block.blogs.row'), $this->sOrderBlogsBy)) {
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->AssignAjax('sText', $sTextResult);
        } else {
            $this->Message()->AddErrorSingle(Lang::get('block_blogs_join_error'), Lang::get('attention'));
            return;
        }
    }

}