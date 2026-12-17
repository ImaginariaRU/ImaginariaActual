<?php

use Imaginaria\Cache\Cache;

class PluginSimplerating_ModuleBlog extends PluginSimplerating_Inherit_ModuleBlog
{
    /**
     * Получает список подключенных блогов
     *
     * @param int $sUserId ID пользователя
     * @param int $iLimit Ограничение на количество в ответе
     * @param string $sOrderBy Сортировка
     * @return array
     */
    public function GetBlogsJoin($sUserId, $iLimit, $sOrderBy)
    {
        if (false === ($data = Cache::Get("Plugins:simplerating:blog_rating_join_{$sUserId}_{$iLimit}_{$sOrderBy}"))) {
            $data = $this->oMapperBlog->GetBlogsJoin($sUserId, $iLimit, $sOrderBy);
            Cache::Set($data, "Plugins:simplerating:blog_rating_join_{$sUserId}_{$iLimit}_{$sOrderBy}", array('blog_update', "blog_relation_change_{$sUserId}"), 60 * 60 * 24);
        }
        return $data;
    }
}