# TODO: переход ядра Imaginaria на PSR-4

Статус: этапы 0–3 выполнены — ядро, модули, экшены/блоки/хуки/профайлер, функции и Smarty-плагины перенесены в `app/`. Legacy-имена сохранены через `app/bootstrap/compat.php`. Остался этап 4 (плагины).

## Текущее состояние

- Composer PSR-4: `"Imaginaria\\": "app/"`.
- На PSR-4 уже переведён слой `app/`: `Config`, `Lang`, `Message`, `Tools`, `Cache\*`.
- Ядро `engine/` остаётся на legacy-схеме: 142 класса, глобальные имена `ModuleTopic`, `ActionAdmin`, `PluginNiceurl`, суффикс `.class.php`, собственная автозагрузка `Engine::autoload()` и разбор имён в `Engine::GetClassInfo()` / `Engine::GetClassPath()`.
- На именах классов завязаны: наследование и делегирование плагинов (`Plugin::$aInherits`, `$aDelegates`, `ModulePlugin::Inherit/Delegate`), хуки, экшены, загрузка модулей по `module.autoLoad`, шаблоны и плагины, обращающиеся к глобальным именам классов.
- Активно 29 плагинов (`plugins/plugins.dat`); они пока используют legacy-имена и `.class.php`.
- В `config/loader.php`, `Engine.class.php`, `Router.class.php`, `Cron.class.php`, `ActionPlugin.class.php`, `Database.class.php`, `admin.tools/*`, `plugins/aceadminpanel/include/adm_helper.php` есть жёсткие `require_once` и glob-маски по старым путям.

## Целевая схема

| Слой | Namespace | Каталог | Пример |
|---|---|---|---|
| Ядро/база | `Imaginaria\Core\*` | `app/Core/` | `Imaginaria\Core\Engine` → `app/Core/Engine.php` |
| Экшены | `Imaginaria\Action\*` | `app/Action/` | `Imaginaria\Action\Admin` → `app/Action/Admin.php` |
| Блоки | `Imaginaria\Block\*` | `app/Block/` | `Imaginaria\Block\Blogs` → `app/Block/Blogs.php` |
| Хуки | `Imaginaria\Hook\*` | `app/Hook/` | `Imaginaria\Hook\Main` → `app/Hook/Main.php` |
| Профайлер | `Imaginaria\Profiler\*` | `app/Profiler/` | `Imaginaria\Profiler\ProfilerSimple` → `app/Profiler/ProfilerSimple.php` |
| Модуль | `Imaginaria\Module\<Name>` | `app/Module/<Name>/` | `Imaginaria\Module\Topic\Topic` → `app/Module/Topic/Topic.php` |
| Маппер модуля | `Imaginaria\Module\<Name>\Mapper` | `app/Module/<Name>/Mapper/` | `Imaginaria\Module\Topic\Mapper\Topic` |
| Сущность модуля | `Imaginaria\Module\<Name>\Entity` | `app/Module/<Name>/Entity/` | `Imaginaria\Module\Topic\Entity\Topic` |

Правила:

- Сохраняем публичные методы и поведение; меняем имена классов только по перечисленной карте.
- На переходный период для каждого класса сохраняем старое глобальное имя через `class_alias()` (или эквивалентный compatibility-слой), пока плагины и шаблоны не переведены.
- Имена модулей в namespace — CamelCase (`Acl`, `Ls`, `Userfeed`), классы — короткие имена (`ACL`, `Ls`, `Userfeed`).
- Суффиксы `.class.php`, `.entity.class.php`, `.mapper.class.php` уходят только после завершения переноса и проверки плагинов.
- Старый `Engine::autoload()` остаётся fallback-загрузчиком на время миграции; Composer-автозагрузка имеет приоритет.

## Этапы

### Этап 0. Совместимость и базовая инфраструктура

- [x] Добавить в `Engine`/bootstrap карту legacy-имён → новых FQCN и `class_alias()` для старых имён.
- [x] Научить `Engine::autoload()` сначала отдавать управление Composer/PSR-4, затем искать legacy-файл.
- [x] Централизовать разбор имён (`GetClassInfo`, `GetClassPath`, `GetPluginName`, `GetModuleName`, `GetClassType`) и не ломать `$aInherits`/`$aDelegates` плагинов.
- [x] Снять жёсткие `require_once` из `Engine.class.php`, `Router.class.php`, `Cron.class.php`, `ActionPlugin.class.php`, `Database.class.php`, `config/loader.php`.
- [x] Перенести базовые классы `Imaginaria\Core\*` (см. таблицу).
- [x] Проверить: CLI-бутстрап, главная, топик, комментарии, логин, админка, `admin.tools/admin.recalc.php --help`.

### Этап 1. Модули

Переносить модуль целиком: `<Name>` + `Mapper\*` + `Entity\*`. После каждого модуля — `class_alias` старых имён и smoke-проверка затронутых страниц/плагинов.

Порядок по зависимостям:

1. **Листовые/инфраструктурные:** `Validate`, `Text`, `Geo`, `Logger`, `ACL`, `Database`, `Session`, `Security`, `Mail`, `Notify`, `Image`, `Rating`, `Sphinx`, `Ls`.
2. **Предметные:** `User`, `Blog`, `Topic`, `Comment`, `Vote`, `Favourite`, `Wall`, `Talk`, `Stream`, `Subscribe`, `Userfeed`.
3. **Связующие:** `Hook`, `Plugin`, `Viewer`.

Для каждого модуля:
- [x] Перенести класс модуля, мапперы и сущности в `app/Module/<Name>/...`.
- [x] Добавить/обновить legacy-алиасы `ModuleX`, `ModuleX_MapperY`, `ModuleX_EntityY`.
- [x] Проверить вызовы через `Engine::GetModuleObject()`, `Config::Get('module.autoLoad')`, плагины с `$aInherits` на этот модуль.
- [x] Проверить `php -l` и вызвать затронутые страницы/хуки.

### Этап 2. Экшены, блоки, хуки, профайлер

- [x] Перенести `Action\*`, `Block\*`, `Hook\*`, `Profiler\*` по карте.
- [x] Обновить `Router` (поиск/загрузка экшенов), `Engine::InitHooks()`, `InitPluginHooks()`, загрузку блоков.
- [x] Сохранить legacy-алиасы `ActionX`, `BlockX`, `HookX`, `ProfilerSimple`.
- [x] Проверить все основные маршруты и админку; отдельно — `aceadminpanel` (`ActionAdmin_EventOther` / наследование экшенов).

### Этап 3. Функции и Smarty-плагины

- [x] Перенести `engine/functions.php` → `app/bootstrap/functions.php` (обновить `composer.json` `autoload.files`).
- [x] Перенести `engine/modules/viewer/plugs/*.php` → `app/Module/Viewer/Plugs/*.php` и обновить `path.smarty.plug` в конфиге/плейсхолдерах.
- [x] Проверить Smarty-шаблоны, `function.router`, `function.hook`, `modifier.declension`.

### Этап 4. Плагины

- [ ] Решить целевую схему namespace плагинов (например, `Imaginaria\Plugin\<Name>\...`) и оформить адаптер для legacy-имён `Plugin<Name>_Hook...`, `Plugin<Name>_Module...`.
- [ ] Перевести загрузку плагинов, `Plugin::GetPath()`, `MakeDelegateParams()`, `ModulePlugin::Inherit/Delegate` на карту имён.
- [ ] Постепенно перевести плагины; до завершения оставить старые алиасы.
- [ ] После проверки удалить legacy-карту и `.class.php`/старые каталоги `engine/classes`, `engine/modules` (только когда все ссылки обновлены).

## Критерии готовности

- `composer dump-autoload -o` проходит, все классы ядра находятся через PSR-4.
- `php -l` по всем изменённым файлам без ошибок.
- Проходят smoke-проверки: `/`, `/p/<title>.html`, топик с комментариями, логин/сессия, черновики, админка, `admin.tools/admin.recalc.php --help`.
- Конфиг-кэш Redis работает в режимах hit/miss/populated, `php admin.tools/postinst.php --reload:config` проходит.
- Ни один активный плагин не сломан; наследование/делегирование/хуки работают.
- Legacy-автозагрузка и старые имена сохранены до этапа 4 и удалены только после полной проверки.

## Карта классов ядра

Всего классов: 142. Формат: `Текущий класс` → `Целевой FQCN` / `Целевой путь`. Для переходного периода текущее имя остаётся глобальным алиасом.

### Core (17)

| Текущий класс | Текущий файл | Целевой namespace | Целевой класс | Целевой путь |
|---|---|---|---|---|
| `Action` | `engine/classes/Action.class.php` | `Imaginaria\Core` | `Action` | `app/Core/Action.php` |
| `ActionPlugin` | `engine/classes/ActionPlugin.class.php` | `Imaginaria\Core` | `ActionPlugin` | `app/Core/ActionPlugin.php` |
| `Block` | `engine/classes/Block.class.php` | `Imaginaria\Core` | `Block` | `app/Core/Block.php` |
| `Cron` | `engine/classes/Cron.class.php` | `Imaginaria\Core` | `Cron` | `app/Core/Cron.php` |
| `Engine` | `engine/classes/Engine.class.php` | `Imaginaria\Core` | `Engine` | `app/Core/Engine.php` |
| `LS` | `engine/classes/Engine.class.php` | `Imaginaria\Core` | `LS` | `app/Core/LS.php` |
| `Entity` | `engine/classes/Entity.class.php` | `Imaginaria\Core` | `Entity` | `app/Core/Entity.php` |
| `EntityORM` | `engine/classes/EntityORM.class.php` | `Imaginaria\Core` | `EntityORM` | `app/Core/EntityORM.php` |
| `Hook` | `engine/classes/Hook.class.php` | `Imaginaria\Core` | `Hook` | `app/Core/Hook.php` |
| `LsObject` | `engine/classes/LsObject.class.php` | `Imaginaria\Core` | `LsObject` | `app/Core/LsObject.php` |
| `LS_ManyToManyRelation` | `engine/classes/ManyToManyRelation.class.php` | `Imaginaria\Core` | `ManyToManyRelation` | `app/Core/ManyToManyRelation.php` |
| `Mapper` | `engine/classes/Mapper.class.php` | `Imaginaria\Core` | `Mapper` | `app/Core/Mapper.php` |
| `MapperORM` | `engine/classes/MapperORM.class.php` | `Imaginaria\Core` | `MapperORM` | `app/Core/MapperORM.php` |
| `Module` | `engine/classes/Module.class.php` | `Imaginaria\Core` | `Module` | `app/Core/Module.php` |
| `ModuleORM` | `engine/classes/ModuleORM.class.php` | `Imaginaria\Core` | `ModuleORM` | `app/Core/ModuleORM.php` |
| `Plugin` | `engine/classes/Plugin.class.php` | `Imaginaria\Core` | `Plugin` | `app/Core/Plugin.php` |
| `Router` | `engine/classes/Router.class.php` | `Imaginaria\Core` | `Router` | `app/Core/Router.php` |

### Actions (25)

| Текущий класс | Текущий файл | Целевой namespace | Целевой класс | Целевой путь |
|---|---|---|---|---|
| `ActionAdmin` | `engine/classes/actions/ActionAdmin.class.php` | `Imaginaria\Action` | `Admin` | `app/Action/Admin.php` |
| `ActionAjax` | `engine/classes/actions/ActionAjax.class.php` | `Imaginaria\Action` | `Ajax` | `app/Action/Ajax.php` |
| `ActionBlog` | `engine/classes/actions/ActionBlog.class.php` | `Imaginaria\Action` | `Blog` | `app/Action/Blog.php` |
| `ActionBlogs` | `engine/classes/actions/ActionBlogs.class.php` | `Imaginaria\Action` | `Blogs` | `app/Action/Blogs.php` |
| `ActionComments` | `engine/classes/actions/ActionComments.class.php` | `Imaginaria\Action` | `Comments` | `app/Action/Comments.php` |
| `ActionError` | `engine/classes/actions/ActionError.class.php` | `Imaginaria\Action` | `Error` | `app/Action/Error.php` |
| `ActionIndex` | `engine/classes/actions/ActionIndex.class.php` | `Imaginaria\Action` | `Index` | `app/Action/Index.php` |
| `ActionLink` | `engine/classes/actions/ActionLink.class.php` | `Imaginaria\Action` | `Link` | `app/Action/Link.php` |
| `ActionLogin` | `engine/classes/actions/ActionLogin.class.php` | `Imaginaria\Action` | `Login` | `app/Action/Login.php` |
| `ActionMy` | `engine/classes/actions/ActionMy.class.php` | `Imaginaria\Action` | `My` | `app/Action/My.php` |
| `ActionPeople` | `engine/classes/actions/ActionPeople.class.php` | `Imaginaria\Action` | `People` | `app/Action/People.php` |
| `ActionPersonalBlog` | `engine/classes/actions/ActionPersonalBlog.class.php` | `Imaginaria\Action` | `PersonalBlog` | `app/Action/PersonalBlog.php` |
| `ActionPhotoset` | `engine/classes/actions/ActionPhotoset.class.php` | `Imaginaria\Action` | `Photoset` | `app/Action/Photoset.php` |
| `ActionProfile` | `engine/classes/actions/ActionProfile.class.php` | `Imaginaria\Action` | `Profile` | `app/Action/Profile.php` |
| `ActionQuestion` | `engine/classes/actions/ActionQuestion.class.php` | `Imaginaria\Action` | `Question` | `app/Action/Question.php` |
| `ActionRegistration` | `engine/classes/actions/ActionRegistration.class.php` | `Imaginaria\Action` | `Registration` | `app/Action/Registration.php` |
| `ActionRss` | `engine/classes/actions/ActionRss.class.php` | `Imaginaria\Action` | `Rss` | `app/Action/Rss.php` |
| `ActionSearch` | `engine/classes/actions/ActionSearch.class.php` | `Imaginaria\Action` | `Search` | `app/Action/Search.php` |
| `ActionSettings` | `engine/classes/actions/ActionSettings.class.php` | `Imaginaria\Action` | `Settings` | `app/Action/Settings.php` |
| `ActionStream` | `engine/classes/actions/ActionStream.class.php` | `Imaginaria\Action` | `Stream` | `app/Action/Stream.php` |
| `ActionSubscribe` | `engine/classes/actions/ActionSubscribe.class.php` | `Imaginaria\Action` | `Subscribe` | `app/Action/Subscribe.php` |
| `ActionTag` | `engine/classes/actions/ActionTag.class.php` | `Imaginaria\Action` | `Tag` | `app/Action/Tag.php` |
| `ActionTalk` | `engine/classes/actions/ActionTalk.class.php` | `Imaginaria\Action` | `Talk` | `app/Action/Talk.php` |
| `ActionTopic` | `engine/classes/actions/ActionTopic.class.php` | `Imaginaria\Action` | `Topic` | `app/Action/Topic.php` |
| `ActionUserfeed` | `engine/classes/actions/ActionUserfeed.class.php` | `Imaginaria\Action` | `Userfeed` | `app/Action/Userfeed.php` |

### Blocks (9)

| Текущий класс | Текущий файл | Целевой namespace | Целевой класс | Целевой путь |
|---|---|---|---|---|
| `BlockBlogs` | `engine/blocks/BlockBlogs.class.php` | `Imaginaria\Block` | `Blogs` | `app/Block/Blogs.php` |
| `BlockStream` | `engine/blocks/BlockStream.class.php` | `Imaginaria\Block` | `Stream` | `app/Block/Stream.php` |
| `BlockStreamConfig` | `engine/blocks/BlockStreamConfig.class.php` | `Imaginaria\Block` | `StreamConfig` | `app/Block/StreamConfig.php` |
| `BlockTags` | `engine/blocks/BlockTags.class.php` | `Imaginaria\Block` | `Tags` | `app/Block/Tags.php` |
| `BlockTagsCity` | `engine/blocks/BlockTagsCity.class.php` | `Imaginaria\Block` | `TagsCity` | `app/Block/TagsCity.php` |
| `BlockTagsCountry` | `engine/blocks/BlockTagsCountry.class.php` | `Imaginaria\Block` | `TagsCountry` | `app/Block/TagsCountry.php` |
| `BlockTagsFavouriteTopic` | `engine/blocks/BlockTagsFavouriteTopic.class.php` | `Imaginaria\Block` | `TagsFavouriteTopic` | `app/Block/TagsFavouriteTopic.php` |
| `BlockUserfeedBlogs` | `engine/blocks/BlockUserfeedBlogs.class.php` | `Imaginaria\Block` | `UserfeedBlogs` | `app/Block/UserfeedBlogs.php` |
| `BlockUserfeedUsers` | `engine/blocks/BlockUserfeedUsers.class.php` | `Imaginaria\Block` | `UserfeedUsers` | `app/Block/UserfeedUsers.php` |

### Hooks (3)

| Текущий класс | Текущий файл | Целевой namespace | Целевой класс | Целевой путь |
|---|---|---|---|---|
| `HookCopyright` | `engine/hooks/HookCopyright.class.php` | `Imaginaria\Hook` | `Copyright` | `app/Hook/Copyright.php` |
| `HookMain` | `engine/hooks/HookMain.class.php` | `Imaginaria\Hook` | `Main` | `app/Hook/Main.php` |
| `HookStatisticsPerformance` | `engine/hooks/HookStatisticsPerformance.class.php` | `Imaginaria\Hook` | `StatisticsPerformance` | `app/Hook/StatisticsPerformance.php` |

### Profiler (1)

| Текущий класс | Текущий файл | Целевой namespace | Целевой класс | Целевой путь |
|---|---|---|---|---|
| `ProfilerSimple` | `engine/lib/ProfilerSimple/Profiler.class.php` | `Imaginaria\Profiler` | `ProfilerSimple` | `app/Profiler/ProfilerSimple.php` |

### Modules (87)

| Модуль | Текущий класс | Текущий файл | Целевой namespace | Целевой класс | Целевой путь |
|---|---|---|---|---|---|
| Acl | `ModuleACL` | `engine/modules/acl/ACL.class.php` | `Imaginaria\Module\Acl` | `ACL` | `app/Module/Acl/ACL.php` |
| Blog | `ModuleBlog` | `engine/modules/blog/Blog.class.php` | `Imaginaria\Module\Blog` | `Blog` | `app/Module/Blog/Blog.php` |
| Blog | `ModuleBlog_MapperBlog` | `engine/modules/blog/mapper/Blog.mapper.class.php` | `Imaginaria\Module\Blog\Mapper` | `Blog` | `app/Module/Blog/Mapper/Blog.php` |
| Blog | `ModuleBlog_EntityBlog` | `engine/modules/blog/entity/Blog.entity.class.php` | `Imaginaria\Module\Blog\Entity` | `Blog` | `app/Module/Blog/Entity/Blog.php` |
| Blog | `ModuleBlog_EntityBlogUser` | `engine/modules/blog/entity/BlogUser.entity.class.php` | `Imaginaria\Module\Blog\Entity` | `BlogUser` | `app/Module/Blog/Entity/BlogUser.php` |
| Comment | `ModuleComment` | `engine/modules/comment/Comment.class.php` | `Imaginaria\Module\Comment` | `Comment` | `app/Module/Comment/Comment.php` |
| Comment | `ModuleComment_MapperComment` | `engine/modules/comment/mapper/Comment.mapper.class.php` | `Imaginaria\Module\Comment\Mapper` | `Comment` | `app/Module/Comment/Mapper/Comment.php` |
| Comment | `ModuleComment_EntityComment` | `engine/modules/comment/entity/Comment.entity.class.php` | `Imaginaria\Module\Comment\Entity` | `Comment` | `app/Module/Comment/Entity/Comment.php` |
| Comment | `ModuleComment_EntityCommentOnline` | `engine/modules/comment/entity/CommentOnline.entity.class.php` | `Imaginaria\Module\Comment\Entity` | `CommentOnline` | `app/Module/Comment/Entity/CommentOnline.php` |
| Database | `ModuleDatabase` | `engine/modules/database/Database.class.php` | `Imaginaria\Module\Database` | `Database` | `app/Module/Database/Database.php` |
| Database | `ModuleDatabase_DbSimpleWrapper` | `engine/modules/database/DbSimpleWrapper.class.php` | `Imaginaria\Module\Database` | `DbSimpleWrapper` | `app/Module/Database/DbSimpleWrapper.php` |
| Favourite | `ModuleFavourite` | `engine/modules/favourite/Favourite.class.php` | `Imaginaria\Module\Favourite` | `Favourite` | `app/Module/Favourite/Favourite.php` |
| Favourite | `ModuleFavourite_MapperFavourite` | `engine/modules/favourite/mapper/Favourite.mapper.class.php` | `Imaginaria\Module\Favourite\Mapper` | `Favourite` | `app/Module/Favourite/Mapper/Favourite.php` |
| Favourite | `ModuleFavourite_EntityFavourite` | `engine/modules/favourite/entity/Favourite.entity.class.php` | `Imaginaria\Module\Favourite\Entity` | `Favourite` | `app/Module/Favourite/Entity/Favourite.php` |
| Favourite | `ModuleFavourite_EntityTag` | `engine/modules/favourite/entity/Tag.entity.class.php` | `Imaginaria\Module\Favourite\Entity` | `Tag` | `app/Module/Favourite/Entity/Tag.php` |
| Geo | `ModuleGeo` | `engine/modules/geo/Geo.class.php` | `Imaginaria\Module\Geo` | `Geo` | `app/Module/Geo/Geo.php` |
| Geo | `ModuleGeo_MapperGeo` | `engine/modules/geo/mapper/Geo.mapper.class.php` | `Imaginaria\Module\Geo\Mapper` | `Geo` | `app/Module/Geo/Mapper/Geo.php` |
| Geo | `ModuleGeo_EntityCity` | `engine/modules/geo/entity/City.entity.class.php` | `Imaginaria\Module\Geo\Entity` | `City` | `app/Module/Geo/Entity/City.php` |
| Geo | `ModuleGeo_EntityCountry` | `engine/modules/geo/entity/Country.entity.class.php` | `Imaginaria\Module\Geo\Entity` | `Country` | `app/Module/Geo/Entity/Country.php` |
| Geo | `ModuleGeo_EntityGeo` | `engine/modules/geo/entity/Geo.entity.class.php` | `Imaginaria\Module\Geo\Entity` | `Geo` | `app/Module/Geo/Entity/Geo.php` |
| Geo | `ModuleGeo_EntityRegion` | `engine/modules/geo/entity/Region.entity.class.php` | `Imaginaria\Module\Geo\Entity` | `Region` | `app/Module/Geo/Entity/Region.php` |
| Geo | `ModuleGeo_EntityTarget` | `engine/modules/geo/entity/Target.entity.class.php` | `Imaginaria\Module\Geo\Entity` | `Target` | `app/Module/Geo/Entity/Target.php` |
| Hook | `ModuleHook` | `engine/modules/hook/Hook.class.php` | `Imaginaria\Module\Hook` | `Hook` | `app/Module/Hook/Hook.php` |
| Image | `ModuleImage` | `engine/modules/image/Image.class.php` | `Imaginaria\Module\Image` | `Image` | `app/Module/Image/Image.php` |
| Logger | `ModuleLogger` | `engine/modules/logger/Logger.class.php` | `Imaginaria\Module\Logger` | `Logger` | `app/Module/Logger/Logger.php` |
| Ls | `ModuleLs` | `engine/modules/ls/Ls.class.php` | `Imaginaria\Module\Ls` | `Ls` | `app/Module/Ls/Ls.php` |
| Mail | `ModuleMail` | `engine/modules/mail/Mail.class.php` | `Imaginaria\Module\Mail` | `Mail` | `app/Module/Mail/Mail.php` |
| Notify | `ModuleNotify` | `engine/modules/notify/Notify.class.php` | `Imaginaria\Module\Notify` | `Notify` | `app/Module/Notify/Notify.php` |
| Notify | `ModuleNotify_MapperNotify` | `engine/modules/notify/mapper/Notify.mapper.class.php` | `Imaginaria\Module\Notify\Mapper` | `Notify` | `app/Module/Notify/Mapper/Notify.php` |
| Notify | `ModuleNotify_EntityTask` | `engine/modules/notify/entity/Task.entity.class.php` | `Imaginaria\Module\Notify\Entity` | `Task` | `app/Module/Notify/Entity/Task.php` |
| Plugin | `ModulePlugin` | `engine/modules/plugin/Plugin.class.php` | `Imaginaria\Module\Plugin` | `Plugin` | `app/Module/Plugin/Plugin.php` |
| Rating | `ModuleRating` | `engine/modules/rating/Rating.class.php` | `Imaginaria\Module\Rating` | `Rating` | `app/Module/Rating/Rating.php` |
| Security | `ModuleSecurity` | `engine/modules/security/Security.class.php` | `Imaginaria\Module\Security` | `Security` | `app/Module/Security/Security.php` |
| Session | `ModuleSession` | `engine/modules/session/Session.class.php` | `Imaginaria\Module\Session` | `Session` | `app/Module/Session/Session.php` |
| Sphinx | `ModuleSphinx` | `engine/modules/sphinx/Sphinx.class.php` | `Imaginaria\Module\Sphinx` | `Sphinx` | `app/Module/Sphinx/Sphinx.php` |
| Stream | `ModuleStream` | `engine/modules/stream/Stream.class.php` | `Imaginaria\Module\Stream` | `Stream` | `app/Module/Stream/Stream.php` |
| Stream | `ModuleStream_MapperStream` | `engine/modules/stream/mapper/Stream.mapper.class.php` | `Imaginaria\Module\Stream\Mapper` | `Stream` | `app/Module/Stream/Mapper/Stream.php` |
| Stream | `ModuleStream_EntityEvent` | `engine/modules/stream/entity/Event.entity.class.php` | `Imaginaria\Module\Stream\Entity` | `Event` | `app/Module/Stream/Entity/Event.php` |
| Subscribe | `ModuleSubscribe` | `engine/modules/subscribe/Subscribe.class.php` | `Imaginaria\Module\Subscribe` | `Subscribe` | `app/Module/Subscribe/Subscribe.php` |
| Subscribe | `ModuleSubscribe_MapperSubscribe` | `engine/modules/subscribe/mapper/Subscribe.mapper.class.php` | `Imaginaria\Module\Subscribe\Mapper` | `Subscribe` | `app/Module/Subscribe/Mapper/Subscribe.php` |
| Subscribe | `ModuleSubscribe_EntitySubscribe` | `engine/modules/subscribe/entity/Subscribe.entity.class.php` | `Imaginaria\Module\Subscribe\Entity` | `Subscribe` | `app/Module/Subscribe/Entity/Subscribe.php` |
| Talk | `ModuleTalk` | `engine/modules/talk/Talk.class.php` | `Imaginaria\Module\Talk` | `Talk` | `app/Module/Talk/Talk.php` |
| Talk | `ModuleTalk_MapperTalk` | `engine/modules/talk/mapper/Talk.mapper.class.php` | `Imaginaria\Module\Talk\Mapper` | `Talk` | `app/Module/Talk/Mapper/Talk.php` |
| Talk | `ModuleTalk_EntityTalk` | `engine/modules/talk/entity/Talk.entity.class.php` | `Imaginaria\Module\Talk\Entity` | `Talk` | `app/Module/Talk/Entity/Talk.php` |
| Talk | `ModuleTalk_EntityTalkUser` | `engine/modules/talk/entity/TalkUser.entity.class.php` | `Imaginaria\Module\Talk\Entity` | `TalkUser` | `app/Module/Talk/Entity/TalkUser.php` |
| Text | `ModuleText` | `engine/modules/text/Text.class.php` | `Imaginaria\Module\Text` | `Text` | `app/Module/Text/Text.php` |
| Topic | `ModuleTopic` | `engine/modules/topic/Topic.class.php` | `Imaginaria\Module\Topic` | `Topic` | `app/Module/Topic/Topic.php` |
| Topic | `ModuleTopic_MapperTopic` | `engine/modules/topic/mapper/Topic.mapper.class.php` | `Imaginaria\Module\Topic\Mapper` | `Topic` | `app/Module/Topic/Mapper/Topic.php` |
| Topic | `ModuleTopic_EntityTopic` | `engine/modules/topic/entity/Topic.entity.class.php` | `Imaginaria\Module\Topic\Entity` | `Topic` | `app/Module/Topic/Entity/Topic.php` |
| Topic | `ModuleTopic_EntityTopicPhoto` | `engine/modules/topic/entity/TopicPhoto.entity.class.php` | `Imaginaria\Module\Topic\Entity` | `TopicPhoto` | `app/Module/Topic/Entity/TopicPhoto.php` |
| Topic | `ModuleTopic_EntityTopicQuestionVote` | `engine/modules/topic/entity/TopicQuestionVote.entity.class.php` | `Imaginaria\Module\Topic\Entity` | `TopicQuestionVote` | `app/Module/Topic/Entity/TopicQuestionVote.php` |
| Topic | `ModuleTopic_EntityTopicRead` | `engine/modules/topic/entity/TopicRead.entity.class.php` | `Imaginaria\Module\Topic\Entity` | `TopicRead` | `app/Module/Topic/Entity/TopicRead.php` |
| Topic | `ModuleTopic_EntityTopicTag` | `engine/modules/topic/entity/TopicTag.entity.class.php` | `Imaginaria\Module\Topic\Entity` | `TopicTag` | `app/Module/Topic/Entity/TopicTag.php` |
| User | `ModuleUser` | `engine/modules/user/User.class.php` | `Imaginaria\Module\User` | `User` | `app/Module/User/User.php` |
| User | `ModuleUser_MapperUser` | `engine/modules/user/mapper/User.mapper.class.php` | `Imaginaria\Module\User\Mapper` | `User` | `app/Module/User/Mapper/User.php` |
| User | `ModuleUser_EntityChangemail` | `engine/modules/user/entity/Changemail.entity.class.php` | `Imaginaria\Module\User\Entity` | `Changemail` | `app/Module/User/Entity/Changemail.php` |
| User | `ModuleUser_EntityField` | `engine/modules/user/entity/Field.entity.class.php` | `Imaginaria\Module\User\Entity` | `Field` | `app/Module/User/Entity/Field.php` |
| User | `ModuleUser_EntityFriend` | `engine/modules/user/entity/Friend.entity.class.php` | `Imaginaria\Module\User\Entity` | `Friend` | `app/Module/User/Entity/Friend.php` |
| User | `ModuleUser_EntityInvite` | `engine/modules/user/entity/Invite.entity.class.php` | `Imaginaria\Module\User\Entity` | `Invite` | `app/Module/User/Entity/Invite.php` |
| User | `ModuleUser_EntityNote` | `engine/modules/user/entity/Note.entity.class.php` | `Imaginaria\Module\User\Entity` | `Note` | `app/Module/User/Entity/Note.php` |
| User | `ModuleUser_EntityReminder` | `engine/modules/user/entity/Reminder.entity.class.php` | `Imaginaria\Module\User\Entity` | `Reminder` | `app/Module/User/Entity/Reminder.php` |
| User | `ModuleUser_EntitySession` | `engine/modules/user/entity/Session.entity.class.php` | `Imaginaria\Module\User\Entity` | `Session` | `app/Module/User/Entity/Session.php` |
| User | `ModuleUser_EntityUser` | `engine/modules/user/entity/User.entity.class.php` | `Imaginaria\Module\User\Entity` | `User` | `app/Module/User/Entity/User.php` |
| Userfeed | `ModuleUserfeed` | `engine/modules/userfeed/Userfeed.class.php` | `Imaginaria\Module\Userfeed` | `Userfeed` | `app/Module/Userfeed/Userfeed.php` |
| Userfeed | `ModuleUserfeed_MapperUserfeed` | `engine/modules/userfeed/mapper/Userfeed.mapper.class.php` | `Imaginaria\Module\Userfeed\Mapper` | `Userfeed` | `app/Module/Userfeed/Mapper/Userfeed.php` |
| Validate | `ModuleValidate` | `engine/modules/validate/Validate.class.php` | `Imaginaria\Module\Validate` | `Validate` | `app/Module/Validate/Validate.php` |
| Validate | `ModuleValidate_EntityValidator` | `engine/modules/validate/entity/Validator.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `Validator` | `app/Module/Validate/Entity/Validator.php` |
| Validate | `ModuleValidate_EntityValidatorBoolean` | `engine/modules/validate/entity/ValidatorBoolean.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorBoolean` | `app/Module/Validate/Entity/ValidatorBoolean.php` |
| Validate | `ModuleValidate_EntityValidatorCaptcha` | `engine/modules/validate/entity/ValidatorCaptcha.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorCaptcha` | `app/Module/Validate/Entity/ValidatorCaptcha.php` |
| Validate | `ModuleValidate_EntityValidatorCompare` | `engine/modules/validate/entity/ValidatorCompare.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorCompare` | `app/Module/Validate/Entity/ValidatorCompare.php` |
| Validate | `ModuleValidate_EntityValidatorDate` | `engine/modules/validate/entity/ValidatorDate.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorDate` | `app/Module/Validate/Entity/ValidatorDate.php` |
| Validate | `ModuleValidate_EntityValidatorEmail` | `engine/modules/validate/entity/ValidatorEmail.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorEmail` | `app/Module/Validate/Entity/ValidatorEmail.php` |
| Validate | `ModuleValidate_EntityValidatorInline` | `engine/modules/validate/entity/ValidatorInline.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorInline` | `app/Module/Validate/Entity/ValidatorInline.php` |
| Validate | `ModuleValidate_EntityValidatorNumber` | `engine/modules/validate/entity/ValidatorNumber.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorNumber` | `app/Module/Validate/Entity/ValidatorNumber.php` |
| Validate | `ModuleValidate_EntityValidatorRegexp` | `engine/modules/validate/entity/ValidatorRegexp.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorRegexp` | `app/Module/Validate/Entity/ValidatorRegexp.php` |
| Validate | `ModuleValidate_EntityValidatorRequired` | `engine/modules/validate/entity/ValidatorRequired.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorRequired` | `app/Module/Validate/Entity/ValidatorRequired.php` |
| Validate | `ModuleValidate_EntityValidatorString` | `engine/modules/validate/entity/ValidatorString.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorString` | `app/Module/Validate/Entity/ValidatorString.php` |
| Validate | `ModuleValidate_EntityValidatorTags` | `engine/modules/validate/entity/ValidatorTags.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorTags` | `app/Module/Validate/Entity/ValidatorTags.php` |
| Validate | `ModuleValidate_EntityValidatorType` | `engine/modules/validate/entity/ValidatorType.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorType` | `app/Module/Validate/Entity/ValidatorType.php` |
| Validate | `ModuleValidate_EntityValidatorUrl` | `engine/modules/validate/entity/ValidatorUrl.entity.class.php` | `Imaginaria\Module\Validate\Entity` | `ValidatorUrl` | `app/Module/Validate/Entity/ValidatorUrl.php` |
| Viewer | `ModuleViewer` | `engine/modules/viewer/Viewer.class.php` | `Imaginaria\Module\Viewer` | `Viewer` | `app/Module/Viewer/Viewer.php` |
| Vote | `ModuleVote` | `engine/modules/vote/Vote.class.php` | `Imaginaria\Module\Vote` | `Vote` | `app/Module/Vote/Vote.php` |
| Vote | `ModuleVote_MapperVote` | `engine/modules/vote/mapper/Vote.mapper.class.php` | `Imaginaria\Module\Vote\Mapper` | `Vote` | `app/Module/Vote/Mapper/Vote.php` |
| Vote | `ModuleVote_EntityVote` | `engine/modules/vote/entity/Vote.entity.class.php` | `Imaginaria\Module\Vote\Entity` | `Vote` | `app/Module/Vote/Entity/Vote.php` |
| Wall | `ModuleWall` | `engine/modules/wall/Wall.class.php` | `Imaginaria\Module\Wall` | `Wall` | `app/Module/Wall/Wall.php` |
| Wall | `ModuleWall_MapperWall` | `engine/modules/wall/mapper/Wall.mapper.class.php` | `Imaginaria\Module\Wall\Mapper` | `Wall` | `app/Module/Wall/Mapper/Wall.php` |
| Wall | `ModuleWall_EntityWall` | `engine/modules/wall/entity/Wall.entity.class.php` | `Imaginaria\Module\Wall\Entity` | `Wall` | `app/Module/Wall/Entity/Wall.php` |

## Файлы без классов

### Глобальные функции

| Текущий файл | Целевой путь | Примечание |
|---|---|---|
| `engine/functions.php` | `app/bootstrap/functions.php` | Глобальные helper-функции, подключаются через `autoload.files`; имена функций сохраняем |

### Smarty-плагины Viewer

| Текущий файл | Целевой путь |
|---|---|
| `engine/modules/viewer/plugs/block.hookb.php` | `app/Module/Viewer/Plugs/block.hookb.php` |
| `engine/modules/viewer/plugs/function.add_block.php` | `app/Module/Viewer/Plugs/function.add_block.php` |
| `engine/modules/viewer/plugs/function.cfg.php` | `app/Module/Viewer/Plugs/function.cfg.php` |
| `engine/modules/viewer/plugs/function.date_format.php` | `app/Module/Viewer/Plugs/function.date_format.php` |
| `engine/modules/viewer/plugs/function.get_blocks.php` | `app/Module/Viewer/Plugs/function.get_blocks.php` |
| `engine/modules/viewer/plugs/function.hook.php` | `app/Module/Viewer/Plugs/function.hook.php` |
| `engine/modules/viewer/plugs/function.json.php` | `app/Module/Viewer/Plugs/function.json.php` |
| `engine/modules/viewer/plugs/function.lang_load.php` | `app/Module/Viewer/Plugs/function.lang_load.php` |
| `engine/modules/viewer/plugs/function.lang.php` | `app/Module/Viewer/Plugs/function.lang.php` |
| `engine/modules/viewer/plugs/function.router.php` | `app/Module/Viewer/Plugs/function.router.php` |
| `engine/modules/viewer/plugs/insert.block.php` | `app/Module/Viewer/Plugs/insert.block.php` |
| `engine/modules/viewer/plugs/modifier.cfg.php` | `app/Module/Viewer/Plugs/modifier.cfg.php` |
| `engine/modules/viewer/plugs/modifier.declension.php` | `app/Module/Viewer/Plugs/modifier.declension.php` |
| `engine/modules/viewer/plugs/modifier.ls_lang.php` | `app/Module/Viewer/Plugs/modifier.ls_lang.php` |
