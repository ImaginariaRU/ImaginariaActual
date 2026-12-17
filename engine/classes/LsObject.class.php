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
     * Явный аксессор модуля User.
     * Замена магическому вызову $this->User()->Method().
     *
     * @return ModuleUser
     */
    protected function User(): ModuleUser
    {
        return Engine::getInstance()->GetModuleObject('User');
    }

    /**
     * Явный аксессор модуля Blog.
     * Замена магическому вызову $this->Blog()->Method().
     *
     * @return ModuleBlog
     */
    protected function Blog(): ModuleBlog
    {
        return Engine::getInstance()->GetModuleObject('Blog');
    }

    /**
     * Явный аксессор модуля Topic.
     * Замена магическому вызову $this->Topic()->Method().
     *
     * @return ModuleTopic
     */
    protected function Topic(): ModuleTopic
    {
        return Engine::getInstance()->GetModuleObject('Topic');
    }

    /**
     * Явный аксессор модуля Hook.
     * Замена магическому вызову $this->Hook()->Method().
     *
     * @return ModuleHook
     */
    protected function Hook(): ModuleHook
    {
        return Engine::getInstance()->GetModuleObject('Hook');
    }

    /**
     * Явный аксессор модуля Comment.
     * Замена магическому вызову $this->Comment()->Method().
     *
     * @return ModuleComment
     */
    protected function Comment(): ModuleComment
    {
        return Engine::getInstance()->GetModuleObject('Comment');
    }

    /**
     * Явный аксессор модуля Talk.
     * Замена магическому вызову $this->Talk()->Method().
     *
     * @return ModuleTalk
     */
    protected function Talk(): ModuleTalk
    {
        return Engine::getInstance()->GetModuleObject('Talk');
    }

    /**
     * Явный аксессор модуля Image.
     * Замена магическому вызову $this->Image()->Method().
     *
     * @return ModuleImage
     */
    protected function Image(): ModuleImage
    {
        return Engine::getInstance()->GetModuleObject('Image');
    }

    /**
     * Явный аксессор модуля ACL.
     * Замена магическому вызову $this->ACL()->Method().
     *
     * @return ModuleACL
     */
    protected function ACL(): ModuleACL
    {
        return Engine::getInstance()->GetModuleObject('ACL');
    }

    /**
     * Явный аксессор модуля Text.
     * Замена магическому вызову $this->Text()->Method().
     *
     * @return ModuleText
     */
    protected function Text(): ModuleText
    {
        return Engine::getInstance()->GetModuleObject('Text');
    }

    /**
     * Явный аксессор модуля Security.
     * Замена магическому вызову $this->Security()->Method().
     *
     * @return ModuleSecurity
     */
    protected function Security(): ModuleSecurity
    {
        return Engine::getInstance()->GetModuleObject('Security');
    }

    /**
     * Явный аксессор модуля Session.
     * Замена магическому вызову $this->Session()->Method().
     *
     * @return ModuleSession
     */
    protected function Session(): ModuleSession
    {
        return Engine::getInstance()->GetModuleObject('Session');
    }

    /**
     * Явный аксессор модуля Notify.
     * Замена магическому вызову $this->Notify()->Method().
     *
     * @return ModuleNotify
     */
    protected function Notify(): ModuleNotify
    {
        return Engine::getInstance()->GetModuleObject('Notify');
    }

    /**
     * Явный аксессор модуля Favourite.
     * Замена магическому вызову $this->Favourite()->Method().
     *
     * @return ModuleFavourite
     */
    protected function Favourite(): ModuleFavourite
    {
        return Engine::getInstance()->GetModuleObject('Favourite');
    }

    /**
     * Явный аксессор модуля Geo.
     * Замена магическому вызову $this->Geo()->Method().
     *
     * @return ModuleGeo
     */
    protected function Geo(): ModuleGeo
    {
        return Engine::getInstance()->GetModuleObject('Geo');
    }

    /**
     * Явный аксессор модуля Wall.
     * Замена магическому вызову $this->Wall()->Method().
     *
     * @return ModuleWall
     */
    protected function Wall(): ModuleWall
    {
        return Engine::getInstance()->GetModuleObject('Wall');
    }

    /**
     * Явный аксессор модуля Vote.
     * Замена магическому вызову $this->Vote()->Method().
     *
     * @return ModuleVote
     */
    protected function Vote(): ModuleVote
    {
        return Engine::getInstance()->GetModuleObject('Vote');
    }

    /**
     * Явный аксессор модуля Subscribe.
     * Замена магическому вызову $this->Subscribe()->Method().
     *
     * @return ModuleSubscribe
     */
    protected function Subscribe(): ModuleSubscribe
    {
        return Engine::getInstance()->GetModuleObject('Subscribe');
    }

    /**
     * Явный аксессор модуля Mail.
     * Замена магическому вызову $this->Mail()->Method().
     *
     * @return ModuleMail
     */
    protected function Mail(): ModuleMail
    {
        return Engine::getInstance()->GetModuleObject('Mail');
    }

    /**
     * Явный аксессор модуля Logger.
     * Замена магическому вызову $this->Logger()->Method().
     *
     * @return ModuleLogger
     */
    protected function Logger(): ModuleLogger
    {
        return Engine::getInstance()->GetModuleObject('Logger');
    }

    /**
     * Явный аксессор модуля Stream.
     * Замена магическому вызову $this->Stream()->Method().
     *
     * @return ModuleStream
     */
    protected function Stream(): ModuleStream
    {
        return Engine::getInstance()->GetModuleObject('Stream');
    }

    /**
     * Явный аксессор модуля Rating.
     * Замена магическому вызову $this->Rating()->Method().
     *
     * @return ModuleRating
     */
    protected function Rating(): ModuleRating
    {
        return Engine::getInstance()->GetModuleObject('Rating');
    }

    /**
     * Явный аксессор модуля Validate.
     * Замена магическому вызову $this->Validator()->Method().
     *
     * @return ModuleValidate
     */
    protected function Validator(): ModuleValidate
    {
        return Engine::getInstance()->GetModuleObject('Validate');
    }

    /**
     * Явный аксессор модуля Plugin.
     * Замена магическому вызову $this->Plugin()->Method().
     *
     * @return ModulePlugin
     */
    protected function Plugin(): ModulePlugin
    {
        return Engine::getInstance()->GetModuleObject('Plugin');
    }

    /**
     * Явный аксессор модуля Database.
     * Замена магическому вызову $this->Database()->Method().
     *
     * @return ModuleDatabase
     */
    protected function Database(): ModuleDatabase
    {
        return Engine::getInstance()->GetModuleObject('Database');
    }

    /**
     * Явный аксессор модуля Sphinx.
     * Замена магическому вызову $this->Sphinx()->Method().
     *
     * @return ModuleSphinx
     */
    protected function Sphinx(): ModuleSphinx
    {
        return Engine::getInstance()->GetModuleObject('Sphinx');
    }

    /**
     * Явный аксессор модуля Ls.
     * Замена магическому вызову $this->Ls()->Method().
     *
     * @return ModuleLs
     */
    protected function Ls(): ModuleLs
    {
        return Engine::getInstance()->GetModuleObject('Ls');
    }
}
