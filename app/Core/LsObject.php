<?php
namespace Imaginaria\Core;

use AllowDynamicProperties;
use Imaginaria\Module\Acl\ACL as ModuleACL;
use Imaginaria\Module\Admin\Admin as ModuleAdmin;
use Imaginaria\Module\Blog\Blog as ModuleBlog;
use Imaginaria\Module\Comment\Comment as ModuleComment;
use Imaginaria\Module\Database\Database as ModuleDatabase;
use Imaginaria\Module\Favourite\Favourite as ModuleFavourite;
use Imaginaria\Module\Geo\Geo as ModuleGeo;
use Imaginaria\Module\Hook\Hook as ModuleHook;
use Imaginaria\Module\Image\Image as ModuleImage;
use Imaginaria\Module\Logger\Logger as ModuleLogger;
use Imaginaria\Module\Ls\Ls as ModuleLs;
use Imaginaria\Module\Mail\Mail as ModuleMail;
use Imaginaria\Module\MailQueue\MailQueue as ModuleMailQueue;
use Imaginaria\Module\Notify\Notify as ModuleNotify;
use Imaginaria\Module\Page\Page as ModulePage;
use Imaginaria\Module\PluginSettings\PluginSettings as ModulePluginSettings;
use Imaginaria\Module\Plugin\Plugin as ModulePlugin;
use Imaginaria\Module\Rating\Rating as ModuleRating;
use Imaginaria\Module\Scheduler\Scheduler as ModuleScheduler;
use Imaginaria\Module\Security\Security as ModuleSecurity;
use Imaginaria\Module\Session\Session as ModuleSession;
use Imaginaria\Module\Searchd\Searchd as ModuleSearchd;
use Imaginaria\Module\Stream\Stream as ModuleStream;
use Imaginaria\Module\Subscribe\Subscribe as ModuleSubscribe;
use Imaginaria\Module\Talk\Talk as ModuleTalk;
use Imaginaria\Module\Text\Text as ModuleText;
use Imaginaria\Module\Topic\Topic as ModuleTopic;
use Imaginaria\Module\User\User as ModuleUser;
use Imaginaria\Module\Validate\Validate as ModuleValidate;
use Imaginaria\Module\Viewer\Viewer as ModuleViewer;
use Imaginaria\Module\Vote\Vote as ModuleVote;
use Imaginaria\Module\Wall\Wall as ModuleWall;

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
     * Явный аксессор модуля PluginSettings.
     *
     * @return ModulePluginSettings
     */
    protected function PluginSettings(): ModulePluginSettings
    {
        /** @var ModulePluginSettings $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('PluginSettings');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Page.
     *
     * @return ModulePage
     */
    protected function Page(): ModulePage
    {
        /** @var ModulePage $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Page');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Admin.
     *
     * @return ModuleAdmin
     */
    protected function Admin(): ModuleAdmin
    {
        /** @var ModuleAdmin $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Admin');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Viewer.
     * Замена магическому вызову $this->Viewer()->Method().
     *
     * @return ModuleViewer
     */
    protected function Viewer(): ModuleViewer
    {
        /** @var ModuleViewer $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Viewer');

        return $oModule;
    }

    /**
     * Явный аксессор модуля User.
     * Замена магическому вызову $this->User()->Method().
     *
     * @return ModuleUser
     */
    protected function User(): ModuleUser
    {
        /** @var ModuleUser $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('User');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Blog.
     * Замена магическому вызову $this->Blog()->Method().
     *
     * @return ModuleBlog
     */
    protected function Blog(): ModuleBlog
    {
        /** @var ModuleBlog $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Blog');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Topic.
     * Замена магическому вызову $this->Topic()->Method().
     *
     * @return ModuleTopic
     */
    protected function Topic(): ModuleTopic
    {
        /** @var ModuleTopic $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Topic');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Hook.
     * Замена магическому вызову $this->Hook()->Method().
     *
     * @return ModuleHook
     */
    protected function Hook(): ModuleHook
    {
        /** @var ModuleHook $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Hook');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Comment.
     * Замена магическому вызову $this->Comment()->Method().
     *
     * @return ModuleComment
     */
    protected function Comment(): ModuleComment
    {
        /** @var ModuleComment $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Comment');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Talk.
     * Замена магическому вызову $this->Talk()->Method().
     *
     * @return ModuleTalk
     */
    protected function Talk(): ModuleTalk
    {
        /** @var ModuleTalk $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Talk');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Image.
     * Замена магическому вызову $this->Image()->Method().
     *
     * @return ModuleImage
     */
    protected function Image(): ModuleImage
    {
        /** @var ModuleImage $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Image');

        return $oModule;
    }

    /**
     * Явный аксессор модуля ACL.
     * Замена магическому вызову $this->ACL()->Method().
     *
     * @return ModuleACL
     */
    protected function ACL(): ModuleACL
    {
        /** @var ModuleACL $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('ACL');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Text.
     * Замена магическому вызову $this->Text()->Method().
     *
     * @return ModuleText
     */
    protected function Text(): ModuleText
    {
        /** @var ModuleText $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Text');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Security.
     * Замена магическому вызову $this->Security()->Method().
     *
     * @return ModuleSecurity
     */
    protected function Security(): ModuleSecurity
    {
        /** @var ModuleSecurity $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Security');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Session.
     * Замена магическому вызову $this->Session()->Method().
     *
     * @return ModuleSession
     */
    protected function Session(): ModuleSession
    {
        /** @var ModuleSession $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Session');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Notify.
     * Замена магическому вызову $this->Notify()->Method().
     *
     * @return ModuleNotify
     */
    protected function Notify(): ModuleNotify
    {
        /** @var ModuleNotify $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Notify');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Favourite.
     * Замена магическому вызову $this->Favourite()->Method().
     *
     * @return ModuleFavourite
     */
    protected function Favourite(): ModuleFavourite
    {
        /** @var ModuleFavourite $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Favourite');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Geo.
     * Замена магическому вызову $this->Geo()->Method().
     *
     * @return ModuleGeo
     */
    protected function Geo(): ModuleGeo
    {
        /** @var ModuleGeo $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Geo');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Wall.
     * Замена магическому вызову $this->Wall()->Method().
     *
     * @return ModuleWall
     */
    protected function Wall(): ModuleWall
    {
        /** @var ModuleWall $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Wall');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Vote.
     * Замена магическому вызову $this->Vote()->Method().
     *
     * @return ModuleVote
     */
    protected function Vote(): ModuleVote
    {
        /** @var ModuleVote $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Vote');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Subscribe.
     * Замена магическому вызову $this->Subscribe()->Method().
     *
     * @return ModuleSubscribe
     */
    protected function Subscribe(): ModuleSubscribe
    {
        /** @var ModuleSubscribe $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Subscribe');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Mail.
     * Замена магическому вызову $this->Mail()->Method().
     *
     * @return ModuleMail
     */
    protected function Mail(): ModuleMail
    {
        /** @var ModuleMail $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Mail');

        return $oModule;
    }

    /**
     * Явный аксессор модуля MailQueue.
     *
     * @return ModuleMailQueue
     */
    protected function MailQueue(): ModuleMailQueue
    {
        /** @var ModuleMailQueue $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('MailQueue');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Logger.
     * Замена магическому вызову $this->Logger()->Method().
     *
     * @return ModuleLogger
     */
    protected function Logger(): ModuleLogger
    {
        /** @var ModuleLogger $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Logger');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Stream.
     * Замена магическому вызову $this->Stream()->Method().
     *
     * @return ModuleStream
     */
    protected function Stream(): ModuleStream
    {
        /** @var ModuleStream $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Stream');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Rating.
     * Замена магическому вызову $this->Rating()->Method().
     *
     * @return ModuleRating
     */
    protected function Rating(): ModuleRating
    {
        /** @var ModuleRating $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Rating');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Validate.
     * Замена магическому вызову $this->Validator()->Method().
     *
     * @return ModuleValidate
     */
    protected function Validator(): ModuleValidate
    {
        /** @var ModuleValidate $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Validate');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Plugin.
     * Замена магическому вызову $this->Plugin()->Method().
     *
     * @return ModulePlugin
     */
    protected function Plugin(): ModulePlugin
    {
        /** @var ModulePlugin $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Plugin');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Database.
     * Замена магическому вызову $this->Database()->Method().
     *
     * @return ModuleDatabase
     */
    protected function Database(): ModuleDatabase
    {
        /** @var ModuleDatabase $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Database');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Scheduler.
     *
     * @return ModuleScheduler
     */
    protected function Scheduler(): ModuleScheduler
    {
        /** @var ModuleScheduler $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Scheduler');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Searchd.
     * Замена магическому вызову $this->Searchd()->Method().
     *
     * @return ModuleSearchd
     */
    protected function Searchd(): ModuleSearchd
    {
        /** @var ModuleSearchd $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Searchd');

        return $oModule;
    }

    /**
     * Явный аксессор модуля Ls.
     * Замена магическому вызову $this->Ls()->Method().
     *
     * @return ModuleLs
     */
    protected function Ls(): ModuleLs
    {
        /** @var ModuleLs $oModule */
        $oModule = Engine::getInstance()->GetModuleObject('Ls');

        return $oModule;
    }
}
