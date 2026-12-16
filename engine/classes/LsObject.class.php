<?php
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
 * От этого класса наследуются все остальные
 *
 * @package engine
 * @since 1.0
 */
#[AllowDynamicProperties]
abstract class LsObject
{
    /**
     * Явный аксессор модуля Viewer.
     * Замена магическому вызову $this->Viewer()->Method().
     *
     * @return ModuleViewer
     */
    protected function Viewer(): ModuleViewer
    {
        return Engine::getInstance()->GetModuleObject('Viewer');
    }

    /**
     * Явный аксессор модуля Message.
     * Замена магическому вызову $this->Message()->Method().
     *
     * @return ModuleMessage
     */
    protected function Message(): ModuleMessage
    {
        return Engine::getInstance()->GetModuleObject('Message');
    }
}
