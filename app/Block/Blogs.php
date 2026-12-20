<?php
namespace Imaginaria\Block;

use Imaginaria\Core\Block;
use Imaginaria\Config;
use Imaginaria\Core\Engine;

/**
 * Обработка блока с популярными блогами
 *
 * @package blocks
 * @since 1.0
 */
class Blogs extends Block
{
    /**
     * Запуск обработки
     */
    public function Exec()
    {
        /**
         * Получаем список блогов
         */
        if ($aResult = $this->Blog()->GetBlogsTop(1, Config::Get('block.blogs.row'))) {
            $aBlogs = $aResult['collection'];
            $oViewer = $this->Viewer()->GetLocalViewer();
            $oViewer->Assign('aBlogs', $aBlogs);
            /**
             * Формируем результат в виде шаблона и возвращаем
             */
            $sTextResult = $oViewer->Fetch("blocks/block.blogs_top.tpl");
            $this->Viewer()->Assign('sBlogsTop', $sTextResult);
        }
    }
}
