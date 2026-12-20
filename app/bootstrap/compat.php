<?php

declare(strict_types=1);

/**
 * Compatibility layer for legacy global class names of the core.
 *
 * Legacy names (ModuleTopic, ActionAdmin, PluginNiceurl's parent classes, etc.)
 * are lazy-aliased to their PSR-4 targets. Remove this file only after all
 * plugins, templates, scripts and tests use namespaced classes directly.
 */

if (!function_exists('imaginaria_legacy_class_map')) {
    /**
     * @return array<string, string> legacy class name => PSR-4 FQCN
     */
    function imaginaria_legacy_class_map(): array
    {
        static $aMap = null;
        if ($aMap === null) {
            $aMap = array(
            'Action' => 'Imaginaria\Core\Action',
            'ActionAdmin' => 'Imaginaria\Action\Admin',
            'ActionAjax' => 'Imaginaria\Action\Ajax',
            'ActionBlog' => 'Imaginaria\Action\Blog',
            'ActionBlogs' => 'Imaginaria\Action\Blogs',
            'ActionComments' => 'Imaginaria\Action\Comments',
            'ActionError' => 'Imaginaria\Action\Error',
            'ActionIndex' => 'Imaginaria\Action\Index',
            'ActionLink' => 'Imaginaria\Action\Link',
            'ActionLogin' => 'Imaginaria\Action\Login',
            'ActionMy' => 'Imaginaria\Action\My',
            'ActionPeople' => 'Imaginaria\Action\People',
            'ActionPage' => 'Imaginaria\Action\Page',
            'ActionPersonalBlog' => 'Imaginaria\Action\PersonalBlog',
            'ActionPhotoset' => 'Imaginaria\Action\Photoset',
            'ActionPlugin' => 'Imaginaria\Core\ActionPlugin',
            'ActionProfile' => 'Imaginaria\Action\Profile',
            'ActionQuestion' => 'Imaginaria\Action\Question',
            'ActionRegistration' => 'Imaginaria\Action\Registration',
            'ActionRss' => 'Imaginaria\Action\Rss',
            'ActionSearch' => 'Imaginaria\Action\Search',
            'ActionSettings' => 'Imaginaria\Action\Settings',
            'ActionStream' => 'Imaginaria\Action\Stream',
            'ActionSubscribe' => 'Imaginaria\Action\Subscribe',
            'ActionTag' => 'Imaginaria\Action\Tag',
            'ActionTalk' => 'Imaginaria\Action\Talk',
            'ActionTopic' => 'Imaginaria\Action\Topic',
            'ActionUserfeed' => 'Imaginaria\Action\Userfeed',
            'Block' => 'Imaginaria\Core\Block',
            'BlockBlogs' => 'Imaginaria\Block\Blogs',
            'BlockStream' => 'Imaginaria\Block\Stream',
            'BlockStreamConfig' => 'Imaginaria\Block\StreamConfig',
            'BlockTags' => 'Imaginaria\Block\Tags',
            'BlockTagsCity' => 'Imaginaria\Block\TagsCity',
            'BlockTagsCountry' => 'Imaginaria\Block\TagsCountry',
            'BlockTagsFavouriteTopic' => 'Imaginaria\Block\TagsFavouriteTopic',
            'BlockUserfeedBlogs' => 'Imaginaria\Block\UserfeedBlogs',
            'BlockUserfeedUsers' => 'Imaginaria\Block\UserfeedUsers',
            'Cron' => 'Imaginaria\Core\Cron',
            'Engine' => 'Imaginaria\Core\Engine',
            'Entity' => 'Imaginaria\Core\Entity',
            'EntityORM' => 'Imaginaria\Core\EntityORM',
            'Hook' => 'Imaginaria\Core\Hook',
            'HookCopyright' => 'Imaginaria\Hook\Copyright',
            'HookMain' => 'Imaginaria\Hook\Main',
            'HookStatisticsPerformance' => 'Imaginaria\Hook\StatisticsPerformance',
            'LS' => 'Imaginaria\Core\LS',
            'LS_ManyToManyRelation' => 'Imaginaria\Core\ManyToManyRelation',
            'LsObject' => 'Imaginaria\Core\LsObject',
            'Mapper' => 'Imaginaria\Core\Mapper',
            'MapperORM' => 'Imaginaria\Core\MapperORM',
            'Module' => 'Imaginaria\Core\Module',
            'ModuleAdmin' => 'Imaginaria\Module\Admin\Admin',
            'ModuleAdmin_EntityEmailDomain' => 'Imaginaria\Module\Admin\Entity\EmailDomain',
            'ModuleAdmin_MapperAdmin' => 'Imaginaria\Module\Admin\Mapper\Admin',
            'ModuleACL' => 'Imaginaria\Module\Acl\ACL',
            'ModuleBlog' => 'Imaginaria\Module\Blog\Blog',
            'ModuleBlog_EntityBlog' => 'Imaginaria\Module\Blog\Entity\Blog',
            'ModuleBlog_EntityBlogUser' => 'Imaginaria\Module\Blog\Entity\BlogUser',
            'ModuleBlog_MapperBlog' => 'Imaginaria\Module\Blog\Mapper\Blog',
            'ModuleComment' => 'Imaginaria\Module\Comment\Comment',
            'ModuleComment_EntityComment' => 'Imaginaria\Module\Comment\Entity\Comment',
            'ModuleComment_EntityCommentEdit' => 'Imaginaria\Module\Comment\Entity\CommentEdit',
            'ModuleComment_EntityCommentOnline' => 'Imaginaria\Module\Comment\Entity\CommentOnline',
            'ModuleComment_MapperComment' => 'Imaginaria\Module\Comment\Mapper\Comment',
            'ModuleDatabase' => 'Imaginaria\Module\Database\Database',
            'ModuleDatabase_DbSimpleWrapper' => 'Imaginaria\Module\Database\DbSimpleWrapper',
            'ModuleFavourite' => 'Imaginaria\Module\Favourite\Favourite',
            'ModuleFavourite_EntityFavourite' => 'Imaginaria\Module\Favourite\Entity\Favourite',
            'ModuleFavourite_EntityTag' => 'Imaginaria\Module\Favourite\Entity\Tag',
            'ModuleFavourite_MapperFavourite' => 'Imaginaria\Module\Favourite\Mapper\Favourite',
            'ModuleGeo' => 'Imaginaria\Module\Geo\Geo',
            'ModuleGeo_EntityCity' => 'Imaginaria\Module\Geo\Entity\City',
            'ModuleGeo_EntityCountry' => 'Imaginaria\Module\Geo\Entity\Country',
            'ModuleGeo_EntityGeo' => 'Imaginaria\Module\Geo\Entity\Geo',
            'ModuleGeo_EntityRegion' => 'Imaginaria\Module\Geo\Entity\Region',
            'ModuleGeo_EntityTarget' => 'Imaginaria\Module\Geo\Entity\Target',
            'ModuleGeo_MapperGeo' => 'Imaginaria\Module\Geo\Mapper\Geo',
            'ModuleHook' => 'Imaginaria\Module\Hook\Hook',
            'ModuleImage' => 'Imaginaria\Module\Image\Image',
            'ModuleLogger' => 'Imaginaria\Module\Logger\Logger',
            'ModuleLs' => 'Imaginaria\Module\Ls\Ls',
            'ModuleMail' => 'Imaginaria\Module\Mail\Mail',
            'ModuleMailQueue' => 'Imaginaria\Module\MailQueue\MailQueue',
            'ModuleMailQueue_EntityMail' => 'Imaginaria\Module\MailQueue\Entity\Mail',
            'ModuleMailQueue_MapperMailQueue' => 'Imaginaria\Module\MailQueue\Mapper\MailQueue',
            'ModuleNotify' => 'Imaginaria\Module\Notify\Notify',
            'ModuleNotify_EntityTask' => 'Imaginaria\Module\Notify\Entity\Task',
            'ModuleNotify_MapperNotify' => 'Imaginaria\Module\Notify\Mapper\Notify',
            'ModuleORM' => 'Imaginaria\Core\ModuleORM',
            'ModulePage' => 'Imaginaria\Module\Page\Page',
            'ModulePage_EntityPage' => 'Imaginaria\Module\Page\Entity\Page',
            'ModulePage_MapperPage' => 'Imaginaria\Module\Page\Mapper\Page',
            'ModulePlugin' => 'Imaginaria\Module\Plugin\Plugin',
            'ModulePluginSettings' => 'Imaginaria\Module\PluginSettings\PluginSettings',
            'ModulePluginSettings_MapperPluginSettings' => 'Imaginaria\Module\PluginSettings\Mapper\PluginSettings',
            'ModuleRating' => 'Imaginaria\Module\Rating\Rating',
            'ModuleSecurity' => 'Imaginaria\Module\Security\Security',
            'ModuleSession' => 'Imaginaria\Module\Session\Session',
            'ModuleScheduler' => 'Imaginaria\Module\Scheduler\Scheduler',
            'ModuleScheduler_EntityTask' => 'Imaginaria\Module\Scheduler\Entity\Task',
            'ModuleScheduler_MapperScheduler' => 'Imaginaria\Module\Scheduler\Mapper\Scheduler',
            'ModuleSearchd' => 'Imaginaria\Module\Searchd\Searchd',
            'ModuleSearchd_MapperSearchd' => 'Imaginaria\Module\Searchd\Mapper\Searchd',
            'ModuleStream' => 'Imaginaria\Module\Stream\Stream',
            'ModuleStream_EntityEvent' => 'Imaginaria\Module\Stream\Entity\Event',
            'ModuleStream_MapperStream' => 'Imaginaria\Module\Stream\Mapper\Stream',
            'ModuleSubscribe' => 'Imaginaria\Module\Subscribe\Subscribe',
            'ModuleSubscribe_EntitySubscribe' => 'Imaginaria\Module\Subscribe\Entity\Subscribe',
            'ModuleSubscribe_MapperSubscribe' => 'Imaginaria\Module\Subscribe\Mapper\Subscribe',
            'ModuleTalk' => 'Imaginaria\Module\Talk\Talk',
            'ModuleTalk_EntityTalk' => 'Imaginaria\Module\Talk\Entity\Talk',
            'ModuleTalk_EntityTalkUser' => 'Imaginaria\Module\Talk\Entity\TalkUser',
            'ModuleTalk_MapperTalk' => 'Imaginaria\Module\Talk\Mapper\Talk',
            'ModuleText' => 'Imaginaria\Module\Text\Text',
            'ModuleTopic' => 'Imaginaria\Module\Topic\Topic',
            'ModuleTopic_EntityTopic' => 'Imaginaria\Module\Topic\Entity\Topic',
            'ModuleTopic_EntityTopicPhoto' => 'Imaginaria\Module\Topic\Entity\TopicPhoto',
            'ModuleTopic_EntityTopicQuestionVote' => 'Imaginaria\Module\Topic\Entity\TopicQuestionVote',
            'ModuleTopic_EntityTopicRead' => 'Imaginaria\Module\Topic\Entity\TopicRead',
            'ModuleTopic_EntityTopicTag' => 'Imaginaria\Module\Topic\Entity\TopicTag',
            'ModuleTopic_MapperTopic' => 'Imaginaria\Module\Topic\Mapper\Topic',
            'ModuleUser' => 'Imaginaria\Module\User\User',
            'ModuleUser_EntityChangemail' => 'Imaginaria\Module\User\Entity\Changemail',
            'ModuleUser_EntityField' => 'Imaginaria\Module\User\Entity\Field',
            'ModuleUser_EntityFriend' => 'Imaginaria\Module\User\Entity\Friend',
            'ModuleUser_EntityInvite' => 'Imaginaria\Module\User\Entity\Invite',
            'ModuleUser_EntityNote' => 'Imaginaria\Module\User\Entity\Note',
            'ModuleUser_EntityReminder' => 'Imaginaria\Module\User\Entity\Reminder',
            'ModuleUser_EntitySession' => 'Imaginaria\Module\User\Entity\Session',
            'ModuleUser_EntityUser' => 'Imaginaria\Module\User\Entity\User',
            'ModuleUser_MapperUser' => 'Imaginaria\Module\User\Mapper\User',
            'ModuleUserfeed' => 'Imaginaria\Module\Userfeed\Userfeed',
            'ModuleUserfeed_MapperUserfeed' => 'Imaginaria\Module\Userfeed\Mapper\Userfeed',
            'ModuleValidate' => 'Imaginaria\Module\Validate\Validate',
            'ModuleValidate_EntityValidator' => 'Imaginaria\Module\Validate\Entity\Validator',
            'ModuleValidate_EntityValidatorBoolean' => 'Imaginaria\Module\Validate\Entity\ValidatorBoolean',
            'ModuleValidate_EntityValidatorCaptcha' => 'Imaginaria\Module\Validate\Entity\ValidatorCaptcha',
            'ModuleValidate_EntityValidatorCompare' => 'Imaginaria\Module\Validate\Entity\ValidatorCompare',
            'ModuleValidate_EntityValidatorDate' => 'Imaginaria\Module\Validate\Entity\ValidatorDate',
            'ModuleValidate_EntityValidatorEmail' => 'Imaginaria\Module\Validate\Entity\ValidatorEmail',
            'ModuleValidate_EntityValidatorInline' => 'Imaginaria\Module\Validate\Entity\ValidatorInline',
            'ModuleValidate_EntityValidatorNumber' => 'Imaginaria\Module\Validate\Entity\ValidatorNumber',
            'ModuleValidate_EntityValidatorRegexp' => 'Imaginaria\Module\Validate\Entity\ValidatorRegexp',
            'ModuleValidate_EntityValidatorRequired' => 'Imaginaria\Module\Validate\Entity\ValidatorRequired',
            'ModuleValidate_EntityValidatorString' => 'Imaginaria\Module\Validate\Entity\ValidatorString',
            'ModuleValidate_EntityValidatorTags' => 'Imaginaria\Module\Validate\Entity\ValidatorTags',
            'ModuleValidate_EntityValidatorType' => 'Imaginaria\Module\Validate\Entity\ValidatorType',
            'ModuleValidate_EntityValidatorUrl' => 'Imaginaria\Module\Validate\Entity\ValidatorUrl',
            'ModuleViewer' => 'Imaginaria\Module\Viewer\Viewer',
            'ModuleVote' => 'Imaginaria\Module\Vote\Vote',
            'ModuleVote_EntityVote' => 'Imaginaria\Module\Vote\Entity\Vote',
            'ModuleVote_MapperVote' => 'Imaginaria\Module\Vote\Mapper\Vote',
            'ModuleWall' => 'Imaginaria\Module\Wall\Wall',
            'ModuleWall_EntityWall' => 'Imaginaria\Module\Wall\Entity\Wall',
            'ModuleWall_MapperWall' => 'Imaginaria\Module\Wall\Mapper\Wall',
            'PluginPage_ActionPage' => 'Imaginaria\Action\Page',
            'PluginPage_ModulePage' => 'Imaginaria\Module\Page\Page',
            'PluginPage_ModulePage_EntityPage' => 'Imaginaria\Module\Page\Entity\Page',
            'PluginPage_ModulePage_MapperPage' => 'Imaginaria\Module\Page\Mapper\Page',
            'Plugin' => 'Imaginaria\Core\Plugin',
            'ProfilerSimple' => 'Imaginaria\Profiler\ProfilerSimple',
            'Router' => 'Imaginaria\Core\Router',
            );
        }
        return $aMap;
    }
}

if (!function_exists('imaginaria_legacy_name')) {
    /**
     * Converts a PSR-4 core class name back to its legacy global name.
     * Unknown names are returned unchanged.
     */
    function imaginaria_legacy_name($sClass): string
    {
        static $aInverse = null;
        if ($aInverse === null) {
            $aInverse = array_flip(imaginaria_legacy_class_map());
        }
        $sClass = ltrim((string)$sClass, '\\');
        return $aInverse[$sClass] ?? $sClass;
    }
}

spl_autoload_register(static function (string $sClass): void {
    $aMap = imaginaria_legacy_class_map();
    $sTarget = $aMap[$sClass] ?? null;
    if ($sTarget === null && strpos($sClass, 'Plugin') === 0) {
        if (class_exists(\Imaginaria\Core\PluginRegistry::class)) {
            $sTarget = \Imaginaria\Core\PluginRegistry::resolveLegacyClass($sClass);
        }
    }
    if ($sTarget === null || $sTarget === '') {
        return;
    }
    if (class_exists($sClass, false) || interface_exists($sClass, false) || trait_exists($sClass, false)) {
        return;
    }
    if (class_exists($sTarget) || interface_exists($sTarget) || trait_exists($sTarget)) {
        class_alias($sTarget, $sClass);
    }
});
