<?php

namespace Imaginaria\Hook;

use Imaginaria\Core\Hook;

/**
 * Меню статических страниц.
 */
class Page extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('main_menu_item', 'Menu', __CLASS__, 2);
        $this->AddHook('template_main_menu_item', 'Menu', __CLASS__, 2);
    }

    public function Menu()
    {
        $aPages = $this->Page()->GetPages(array('pid' => null, 'main' => 1, 'active' => 1));
        $this->Viewer()->Assign('aPagesMain', $aPages);
        return $this->Viewer()->Fetch('page_main_menu.tpl');
    }
}
