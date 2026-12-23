<?php

/**
 * Настройки глобального поведения
 */
$config['global']['maintenance'] = false; // true — включить страницу обслуживания (templates/maintenance.html)

/**
 * Настройки HTML вида
 */
$config['view']['skin'] = 'synio';                                                              // шаблон(скин)
$config['view']['name'] = 'Your Site';                   // название сайта
$config['view']['description'] = 'Description your site'; // seo description
$config['view']['keywords'] = 'site, google, internet';      // seo keywords
$config['view']['tinymce'] = false;  // использовать или нет визуальный редактор TinyMCE

$config['view']['noindex'] = true;   // "прятать" или нет ссылки от поисковиков, оборачивая их в тег <noindex> и добавляя rel="nofollow"
$config['view']['img_resize_width'] = 570;    // до какого размера в пикселях ужимать картинку по щирине при загрузки её в топики и комменты
$config['view']['img_max_width'] = 5000;    // максимальная ширина загружаемых изображений в пикселях
$config['view']['img_max_height'] = 5000;    // максимальная высота загружаемых изображений в пикселях
$config['view']['img_max_size_url'] = 500;    // максимальный размер картинки в kB для загрузки по URL

// Левая панель «Наверх» (бывший плагин up)
$config['view']['scroll_up']['enabled'] = false;

// Автообновление блока «Прямой эфир»
$config['view']['broadcast']['live'] = false;
$config['view']['broadcast']['interval'] = 60;

/**
 * Настройки редактора постов (отдельная страница, не зависит от скина)
 */
$config['editor']['wysiwyg']['enabled'] = false;          // включить визуальный редактор
$config['editor']['wysiwyg']['editor'] = '';       // '' | 'medium' | 'tinymce'
$config['editor']['markdown']['enabled'] = false;        // Markdown-режим (пока резерв)

/**
 * Настройки СЕО для вывода топиков
 */
$config['seo']['description_words_count'] = 20;               // количество слов из топика для вывода в метатег description

/**
 * Настройка пагинации
 */
$config['pagination']['pages']['count'] = 4;                  // количество ссылок на другие страницы в пагинации

/**
 * Настройка путей
 */
if (isset($_SERVER['HTTP_HOST'])) {
    $config['path']['root']['web'] = 'https://' . $_SERVER['HTTP_HOST'];     // полный WEB адрес сайта
} else {
    $config['path']['root']['web'] = null;
}
$config['path']['root']['server'] = dirname(dirname(__FILE__));           // полный путь до сайта в файловой системе

/**
 * Для CLI режима использовать
 * $config['path']['root']['server']     = dirname(dirname(__FILE__));           // полный путь до сайта в файловой системе
 */
$config['path']['root']['engine'] = '___path.root.server___/engine';  // полный путь до сайта в файловой системе;
$config['path']['root']['engine_lib'] = '___path.root.web___/engine/lib'; // полный путь до сайта в файловой системе
$config['path']['root']['public'] = '___path.root.server___/public';  // серверный путь до публичного каталога
$config['path']['public']['web'] = '___path.root.web___/public';     // web-URL public; после перевода docroot на public: ___path.root.web___
$config['path']['static']['root'] = '___path.root.web___';            // чтоб можно было статику засунуть на отдельный сервер
$config['path']['static']['skin'] = '___path.static.root___/templates/skin/___view.skin___';
$config['path']['uploads']['root'] = '/uploads';                          // директория для загрузки файлов
$config['path']['uploads']['images'] = '___path.uploads.root___/images';
$config['path']['offset_request_url'] = 0;                                   // иногда помогает если сервер использует внутренние реврайты

/**
 * Настройки шаблонизатора Smarty
 */
$config['path']['smarty']['template'] = '___path.root.server___/templates/skin/___view.skin___';
$config['path']['smarty']['compiled'] = '___path.root.server___/templates/compiled';
$config['path']['smarty']['cache'] = '___path.root.server___/templates/cache';
$config['path']['smarty']['plug'] = '___path.root.server___/app/Module/Viewer/Plugs'; // смарти-плагины
$config['smarty']['compile_check'] = true; // Проверять или нет файлы шаблона на изменения перед компиляцией, false может значительно увеличить быстродействие, но потребует ручного удаления кеша при изменения шаблона

/**
 * Настройки плагинов
 */
$config['sys']['plugins']['activation_file'] = 'plugins.dat'; // файл со списком активных плагинов в каталоге /plugins/
$config['sys']['timezone'] = 'Europe/Moscow'; // часовой пояс сайта

/**
 * Настройки куков
 */
$config['sys']['cookie']['host'] = null;                    // хост для установки куков
$config['sys']['cookie']['path'] = '/';                     // путь для установки куков
$config['sys']['cookie']['time'] = 60 * 60 * 24 * 3;        // время жизни куки когда пользователь остается залогиненым на сайте, 3 дня

/**
 * Настройки сессий
 */
$config['sys']['session']['standart'] = true;                             // Использовать или нет стандартный механизм сессий
$config['sys']['session']['name'] = 'PHPSESSID';                      // название сессии
$config['sys']['session']['timeout'] = null;                             // Тайм-аут сессии в секундах
$config['sys']['session']['host'] = '___sys.cookie.host___'; // хост сессии в куках
$config['sys']['session']['path'] = '___sys.cookie.path___'; // путь сессии в куках

/**
 * Настройки почтовых уведомлений
 */
$config['sys']['mail']['type'] = 'mail';                 // Какой тип отправки использовать
$config['sys']['mail']['from_email'] = 'noreply@example.com';      // Мыло с которого отправляются все уведомления
$config['sys']['mail']['from_name'] = 'Почтовик Your Site';  // Имя с которого отправляются все уведомления
$config['sys']['mail']['charset'] = 'UTF-8';                // Какую кодировку использовать в письмах
$config['sys']['mail']['smtp']['host'] = 'localhost';            // Настройки SMTP - хост
$config['sys']['mail']['smtp']['port'] = 25;                     // Настройки SMTP - порт
$config['sys']['mail']['smtp']['user'] = '';                     // Настройки SMTP - пользователь
$config['sys']['mail']['smtp']['password'] = '';                     // Настройки SMTP - пароль
$config['sys']['mail']['smtp']['secure'] = '';                     // Настройки SMTP - протокол шифрования: tls, ssl
$config['sys']['mail']['smtp']['auth'] = true;                   // Использовать авторизацию при отправке
$config['sys']['mail']['smtp']['timeout'] = 10;                  // Таймаут SMTP-соединения, секунд
$config['sys']['mail']['include_comment'] = true;                   // Включает в уведомление о новых комментах текст коммента
$config['sys']['mail']['include_talk'] = true;                   // Включает в уведомление о новых личных сообщениях текст сообщения

/**
 * Настройки кеширования
 */
$config['sys']['cache']['use'] = true;               // использовать кеширование или нет
$config['sys']['cache']['type'] = 'file';             // тип кеширования: file, memory (in-process), redis
$config['sys']['cache']['dir'] = '___path.root.server___/tmp/';       // каталог для файлового кеша, также используется для временных картинок. По умолчанию подставляем каталог для хранения сессий
$config['sys']['cache']['directory_level'] = 1;         // уровень вложенности директорий файлового кеша
$config['sys']['cache']['solid'] = true;               // Настройка использования раздельного и монолитного кеша для отдельных операций

/**
 * Настройки логирования
 */
$config['sys']['logs']['file'] = 'log.log';       // файл общего лога
$config['sys']['logs']['sql_query'] = false;           // логировать или нет SQL запросы
$config['sys']['logs']['sql_query_file'] = 'sql_query.log'; // файл лога SQL запросов
$config['sys']['logs']['sql_error'] = true;            // логировать или нет ошибки SQl
$config['sys']['logs']['sql_error_file'] = 'sql_error.log'; // файл лога ошибок SQL
$config['sys']['logs']['cron'] = true;            // логировать или нет cron скрипты
$config['sys']['logs']['cron_file'] = 'cron.log';      // файл лога запуска крон-процессов
$config['sys']['logs']['profiler'] = false;           // логировать или нет профилирование процессов
$config['sys']['logs']['profiler_file'] = 'profiler.log';  // файл лога профилирования процессов
$config['sys']['logs']['hacker_console'] = false;        // позволяет удобно выводить логи дебага через функцию hack_dump(), использя "хакерскую" консоль Дмитрия Котерова

/**
 * Общие настройки
 */
$config['general']['close'] = false; // использовать закрытый режим работы сайта, сайт будет доступен только авторизованным пользователям
$config['general']['rss_editor_mail'] = '___sys.mail.from_email___'; // мыло редактора РСС
$config['general']['reg']['invite'] = false; // использовать режим регистрации по приглашению или нет. Если использовать, то регистрация будет доступна ТОЛЬКО по приглашениям!
$config['general']['reg']['activation'] = false; // использовать активацию при регистрации или нет
$config['general']['reg']['restrictions'] = 'black'; // режим проверки доменов email при регистрации: black — запрещены домены из чёрного списка, white — разрешены только домены из белого списка
$config['general']['reg']['ip_limit'] = 5; // максимум регистраций с одного IP за период
$config['general']['reg']['ip_limit_period'] = 3600; // период лимита регистраций с IP, секунд

/**
 * Языковые настройки
 */
$config['lang']['current'] = 'russian';
$config['lang']['default'] = 'russian';

/**
 * Настройки локализации
 *
 * Сайт одноязычный (russian), словарь и сервис — app/Lang.php (Imaginaria\Lang).
 * Ключи lang.current / lang.default / lang.path / lang.load_to_js удалены.
 */

/**
 * Настройки ACL(Access Control List — список контроля доступа)
 */
$config['acl']['create']['blog']['rating'] = 1;  // порог рейтинга при котором юзер может создать коллективный блог
$config['acl']['create']['comment']['rating'] = -10; // порог рейтинга при котором юзер может добавлять комментарии
$config['acl']['create']['comment']['limit_time'] = 10; // время в секундах между постингом комментариев, если 0 то ограничение по времени не будет работать
$config['acl']['create']['comment']['limit_time_rating'] = -1;  // рейтинг, выше которого перестаёт действовать ограничение по времени на постинг комментов. Не имеет смысла при $config['acl']['create']['comment']['limit_time']=0
$config['acl']['create']['topic']['limit_time'] = 240;// время в секундах между созданием записей, если 0 то ограничение по времени не будет работать
$config['acl']['create']['topic']['limit_time_rating'] = 5;  // рейтинг, выше которого перестаёт действовать ограничение по времени на создание записей
$config['acl']['create']['topic']['limit_rating'] = -20;// порог рейтинга при котором юзер может создавать топики (учитываются любые блоги, включая персональные), как дополнительная защита от спама/троллинга
$config['acl']['create']['talk']['limit_time'] = 300; // время в секундах между отправкой инбоксов, если 0 то ограничение по времени не будет работать
$config['acl']['create']['talk']['limit_time_rating'] = 1;   // рейтинг, выше которого перестаёт действовать ограничение по времени на отправку инбоксов
$config['acl']['create']['talk_comment']['limit_time'] = 10; // время в секундах между отправкой инбоксов, если 0 то ограничение по времени не будет работать
$config['acl']['create']['talk_comment']['limit_time_rating'] = 5;   // рейтинг, выше которого перестаёт действовать ограничение по времени на отправку инбоксов
$config['acl']['create']['wall']['limit_time'] = 20;   // рейтинг, выше которого перестаёт действовать ограничение по времени на отправку сообщений на стену
$config['acl']['create']['wall']['limit_time_rating'] = 0;   // рейтинг, выше которого перестаёт действовать ограничение по времени на отправку сообщений на стену
$config['acl']['vote']['comment']['rating'] = -3;  // порог рейтинга при котором юзер может голосовать за комментарии
$config['acl']['vote']['blog']['rating'] = -5;  // порог рейтинга при котором юзер может голосовать за блог
$config['acl']['vote']['topic']['rating'] = -7;  // порог рейтинга при котором юзер может голосовать за топик
$config['acl']['vote']['user']['rating'] = -1;  // порог рейтинга при котором юзер может голосовать за пользователя
$config['acl']['vote']['topic']['limit_time'] = 60 * 60 * 24 * 32; // ограничение времени голосования за топик
$config['acl']['vote']['comment']['limit_time'] = 60 * 60 * 24 * 7;  // ограничение времени голосования за комментарий

/**
 * Настройки модулей
 */
// Модуль "админка"
$config['module']['admin']['users_per_page'] = 30; // число пользователей на страницу в админке
$config['module']['admin']['blogs_per_page'] = 30; // число блогов на страницу в админке
$config['module']['admin']['topics_per_page'] = 20; // число топиков на страницу в админке
$config['module']['admin']['walls_per_page'] = 20; // число записей на стене на страницу в админке
$config['module']['admin']['tags_per_page'] = 30; // число тегов на страницу в админке
$config['module']['admin']['mail_queue_per_page'] = 30; // число писем очереди на страницу в админке

// Модуль Blog
$config['module']['blog']['per_page'] = 20;   // Число блогов на страницу
$config['module']['blog']['users_per_page'] = 20;   // Число пользователей блога на страницу
$config['module']['blog']['personal_good'] = -5;   // Рейтинг топика в персональном блоге ниже которого он считается плохим
$config['module']['blog']['collective_good'] = -3;   // рейтинг топика в коллективных блогах ниже которого он считается плохим
$config['module']['blog']['index_good'] = 8;   // Рейтинг топика выше которого(включительно) он попадает на главную
$config['module']['blog']['encrypt'] = 'livestreet'; // Ключ XXTEA шифрования идентификаторов в ссылках приглашения в блоги
$config['module']['blog']['avatar_size'] = array(100, 64, 48, 24, 0); // Список размеров аватаров у блога. 0 - исходный размер
$config['module']['blog']['sort_by_count_user'] = true; // Популярность блогов: true — по числу читателей, false — по числу топиков

// Модуль Rating (упрощённая система рейтинга)
$config['module']['rating']['user_vote_topic_value'] = 1; // На сколько меняется рейтинг автора топика за голос (±1 * значение)
$config['module']['rating']['user_vote_comment_value'] = 0.1; // На сколько меняется рейтинг автора комментария за голос (±1 * значение)

// Профиль: статистика активности в блогах (перенос функциональности плагина skubs).
// Показывает в блоке «Активность» профиля список коллективных блогов, где пользователь создал больше всего топиков,
// с количеством публикаций. По умолчанию выключено, включается в config/config.local.php.
$config['module']['profile']['activity_blogs']['enabled'] = false;
$config['module']['profile']['activity_blogs']['limit'] = 10;

// Модуль Topic
$config['module']['topic']['new_time'] = 60 * 60 * 24 * 1;  // Время в секундах в течении которого топик считается новым
$config['module']['topic']['per_page'] = 10;          // Число топиков на одну страницу
$config['module']['topic']['max_length'] = 50000;       // Максимальное количество символов в одном топике
$config['module']['topic']['link_max_length'] = 1000;    // Максимальное количество символов в одном топике-ссылке
$config['module']['topic']['question_max_length'] = 1000;// Максимальное количество символов в одном топике-опросе
$config['module']['topic']['allow_empty_tags'] = false; // Разрешать или нет не заполнять теги

// URL-слаги топиков (ранее плагин niceurl)
$config['module']['topic']['slug']['table'] = '___db.table.prefix___niceurl_topic';
$config['module']['topic']['slug']['url'] = '/%blog%/%title%';
$config['module']['topic']['slug']['url_postfix'] = '.html';
$config['module']['topic']['slug']['url_personal_blog'] = 'p';

// Модуль Scheduler (очередь отложенных задач, запускается кроном раз в минуту)
$config['module']['scheduler']['batch_size'] = 50;      // Максимум задач за один запуск крона
$config['module']['scheduler']['max_attempts'] = 3;     // Максимум попыток выполнения задачи
$config['module']['scheduler']['retry_delay'] = 60;     // Базовая задержка повтора, секунд (умножается на номер попытки)
$config['module']['scheduler']['lock_ttl'] = 900;       // Через сколько секунд возвращать зависшую running-задачу в очередь

// Модуль User
$config['module']['user']['per_page'] = 15;          // Число юзеров на страницу на странице статистики и в профиле пользователя
$config['module']['user']['friend_on_profile'] = 15;          // Ограничение на вывод числа друзей пользователя на странице его профиля
$config['module']['user']['friend_notice']['delete'] = false; // Отправить talk-сообщение в случае удаления пользователя из друзей
$config['module']['user']['friend_notice']['accept'] = false; // Отправить talk-сообщение в случае одобрения заявки на добавление в друзья
$config['module']['user']['friend_notice']['reject'] = false; // Отправить talk-сообщение в случае отклонения заявки на добавление в друзья
$config['module']['user']['avatar_size'] = array(100, 64, 48, 24, 0); // Список размеров аватаров у пользователя. 0 - исходный размер
$config['module']['user']['login']['min_size'] = 3; // Минимальное количество символов в логине
$config['module']['user']['login']['max_size'] = 30; // Максимальное количество символов в логине
$config['module']['user']['login']['charset'] = '0-9a-z_\-'; // Допустимые в имени пользователя символы
$config['module']['user']['time_active'] = 60 * 60 * 24 * 7;    // Число секунд с момента последнего посещения пользователем сайта, в течение которых он считается активным
$config['module']['user']['usernote_text_max'] = 250;        // Максимальный размер заметки о пользователе
$config['module']['user']['usernote_per_page'] = 20;          // Число заметок на одну страницу
$config['module']['user']['userfield_max_identical'] = 2;    // Максимальное число контактов одного типа
$config['module']['user']['profile_photo_width'] = 250;      // ширина квадрата фотографии в профиле, px
$config['module']['user']['name_max'] = 30;              // максимальная длинна имени в профиле пользователя
$config['module']['user']['captcha_use_registration'] = true;  // проверять поле капчи при регистрации пользователя
$config['module']['user']['changemail']['mode'] = 'double'; // double — подтверждение старого и нового email; single — подтверждение только по ссылке на старый email

// Модуль Comment
$config['module']['comment']['per_page'] = 20;          // Число комментариев на одну страницу(это касается только полного списка комментариев прямого эфира)
$config['module']['comment']['bad'] = -5;          // Рейтинг комментария, начиная с которого он будет скрыт
$config['module']['comment']['max_tree'] = 7;           // Максимальная вложенность комментов при отображении
$config['module']['comment']['use_nested'] = false;    // Использовать или нет nested set при выборке комментов, увеличивает производительность при большом числе комментариев + позволяет делать постраничное разбиение комментов
$config['module']['comment']['nested_per_page'] = 0;    // Число комментов на одну страницу в топике, актуально только при use_nested = true
$config['module']['comment']['nested_page_reverse'] = true;    // Определяет порядок вывода страниц. true - последние комментарии на первой странице, false - последние комментарии на последней странице
$config['module']['comment']['favourite_target_allow'] = array('topic');    // Список типов комментов, которые разрешено добавлять в избранное
$config['module']['comment']['edit'] = array(
    'enabled' => true,                        // разрешить редактирование комментариев
    'max_edit_count' => 5,                    // максимум правок комментария; 0 — без ограничения
    'max_edit_period' => 30 * 60,             // сколько секунд после последней правки разрешено редактировать; 0 — без ограничения
    'deny_with_answers' => true,              // запрещать правку комментариев, на которые уже есть ответы
    'min_user_rating' => 0,                   // минимальный рейтинг пользователя для правки
    'max_comment_length' => 10000,            // максимальная длина комментария после парсинга
    'max_history_depth' => 0,                 // сколько версий истории хранить; 0 — без ограничения
    'add_edit_date' => true,                  // добавлять к комментарию дату последней правки
    'change_online' => true,                  // обновлять дату комментария и ленту активности при правке
    'template_check_edit_rights' => 1,        // маска проверки прав для показа ссылки «Редактировать»
    'show_history_button' => 1,               // 0 — никому, 1 — всем, 2 — редакторам, 3 — админам
    'show_cancel_button' => true,             // показывать кнопку отмены при редактировании
    'comment_editors' => array(),             // ID пользователей, которым можно редактировать любые комментарии
);

// Модуль Talk
$config['module']['talk']['per_page'] = 30;           // Число приватных сообщений на одну страницу
$config['module']['talk']['encrypt'] = 'livestreet'; // Ключ XXTEA шифрования идентификаторов в ссылках
$config['module']['talk']['max_users'] = 15; // Максимальное число адресатов в одном личном сообщении

// Модуль Lang
$config['module']['lang']['delete_undefined'] = true;   // Если установлена true, то модуль будет автоматически удалять из языковых конструкций переменные вида %%var%%, по которым не была произведена замена

// Модуль MailQueue (очередь исходящих писем, отправляется кроном admin.cron/mailer.php)
$config['module']['mail_queue']['batch_size'] = 20;      // Максимум писем за один запуск крона
$config['module']['mail_queue']['max_attempts'] = 5;     // Максимум попыток отправки письма
$config['module']['mail_queue']['retry_delay'] = 60;     // Базовая задержка повтора, секунд (умножается на номер попытки)
$config['module']['mail_queue']['lock_ttl'] = 900;       // Через сколько секунд возвращать зависшее running-письмо в очередь

// Модуль Image
$config['module']['image']['default']['watermark_use'] = false;
$config['module']['image']['default']['watermark_type'] = 'text';
$config['module']['image']['default']['watermark_position'] = '0,24';
$config['module']['image']['default']['watermark_text'] = '(c) Imaginaria';
$config['module']['image']['default']['watermark_font'] = 'arial';
$config['module']['image']['default']['watermark_font_color'] = '255,255,255';
$config['module']['image']['default']['watermark_font_size'] = '10';
$config['module']['image']['default']['watermark_font_alfa'] = '0';
$config['module']['image']['default']['watermark_back_color'] = '0,0,0';
$config['module']['image']['default']['watermark_back_alfa'] = '40';
$config['module']['image']['default']['watermark_image'] = false;
$config['module']['image']['default']['watermark_min_width'] = 200;
$config['module']['image']['default']['watermark_min_height'] = 130;
$config['module']['image']['default']['round_corner'] = false;
$config['module']['image']['default']['round_corner_radius'] = '18';
$config['module']['image']['default']['round_corner_rate'] = '40';
$config['module']['image']['default']['path']['watermarks'] = '___path.root.server___/engine/lib/external/LiveImage/watermarks/';
$config['module']['image']['default']['path']['fonts'] = '___path.root.server___/engine/lib/external/LiveImage/fonts/';
$config['module']['image']['default']['jpg_quality'] = 95;  // Число от 0 до 100

$config['module']['image']['foto']['watermark_use'] = false;
$config['module']['image']['foto']['round_corner'] = false;

$config['module']['image']['topic']['watermark_use'] = false;
$config['module']['image']['topic']['round_corner'] = false;

// Модуль Security
$config['module']['security']['hash'] = "livestreet_security_key"; // "примесь" к строке, хешируемой в качестве security-кода

$config['module']['userfeed']['count_default'] = 10; // Число топиков в ленте по умолчанию

$config['module']['stream']['count_default'] = 20; // Число топиков в ленте по умолчанию
$config['module']['stream']['disable_vote_events'] = false;

// Модуль Vote
$config['module']['vote']['only_upvote']['enabled'] = false; // запрещать отрицательные голоса (включается в config.local.php)
$config['module']['vote']['only_upvote']['admin_allow_downvote'] = true; // администраторам разрешено минусовать при включённом only_upvote

// Модуль Ls
$config['module']['ls']['send_general'] = false;    // Отправка на сервер LS общей информации о сайте (домен, версия LS и плагинов)
$config['module']['ls']['use_counter'] = true;    // Использование счетчика GA

// Модуль Wall - стена
$config['module']['wall']['count_last_reply'] = 3;    // Число последних ответов на сообщени на стене для отображения в ленте
$config['module']['wall']['per_page'] = 10;                // Число сообщений на стене на одну страницу
$config['module']['wall']['text_max'] = 250;            // Ограничение на максимальное количество символов в одном сообщении на стене
$config['module']['wall']['text_min'] = 1;              // Ограничение на минимальное количество символов в одном сообщении на стене

// Модуль RSS
$config['module']['rss']['enabled'] = false;            // Генерация RSS-лент отключена по умолчанию
$config['module']['rss']['sufficient_rating'] = 3;      // Порог рейтинга для попадания в RSS-ленту (в config.php дефолта нет)

/**
 * Настройка топика-фотосета
 */
$config['module']['image']['photoset']['jpg_quality'] = 100;        // настройка модуля Image, качество обработки фото
$config['module']['topic']['photoset']['enabled'] = false;         // создание/редактирование фотосетов отключено; старые фотосеты продолжают отображаться
$config['module']['topic']['photoset']['photo_max_size'] = 6 * 1024;  // максимально допустимый размер фото, Kb
$config['module']['topic']['photoset']['count_photos_min'] = 2;     // минимальное количество фоток
$config['module']['topic']['photoset']['count_photos_max'] = 30;    // максимальное количество фоток
$config['module']['topic']['photoset']['per_page'] = 20;            // число фоток для одновременной загрузки
$config['module']['topic']['photoset']['size'] = array(             // список размеров превью, которые необходимо делать при загрузке фото
    array(
        'w' => 1000,
        'h' => null,
        'crop' => false,
    ),
    array(
        'w' => 500,
        'h' => null,
        'crop' => false,
    ),
    array(
        'w' => 100,
        'h' => 65,
        'crop' => true,
    ),
    array(
        'w' => 50,
        'h' => 50,
        'crop' => true,
    )
);

// Какие модули должны быть загружены на старте
$config['module']['autoLoad'] = array('Hook', 'Security', 'Session', 'User');

/**
 * Настройка файлового логгера приложения (Arris\AppLogger)
 */
$config['logger']['enabled'] = true;
$config['logger']['path'] = 'logs';
$config['logger']['level'] = 'debug';

/**
 * Настройка подключения к Manticore/Searchd (SphinxQL)
 */
$config['searchd']['params']['host'] = '127.0.0.1';
$config['searchd']['params']['port'] = 9306;
$config['searchd']['params']['user'] = 'root';
$config['searchd']['params']['password'] = '';
$config['searchd']['params']['type'] = 'searchd';
$config['searchd']['indexes']['topics'] = 'topicsIndex';
$config['searchd']['indexes']['comments'] = 'commentsIndex';

/**
 * Настройка базы данных
 */
$config['db']['params']['host'] = 'localhost';
$config['db']['params']['port'] = '3306';
$config['db']['params']['user'] = 'root';
$config['db']['params']['pass'] = '';
$config['db']['params']['type'] = 'mysql';
$config['db']['params']['dbname'] = 'social';

/**
 * Настройка таблиц базы данных
 */
$config['db']['table']['prefix'] = 'prefix_';

$config['db']['table']['user'] = '___db.table.prefix___user';
$config['db']['table']['blog'] = '___db.table.prefix___blog';
$config['db']['table']['topic'] = '___db.table.prefix___topic';
$config['db']['table']['topic_tag'] = '___db.table.prefix___topic_tag';
$config['db']['table']['comment'] = '___db.table.prefix___comment';
$config['db']['table']['comment_edit_history'] = '___db.table.prefix___editcomment_data';
$config['db']['table']['vote'] = '___db.table.prefix___vote';
$config['db']['table']['topic_read'] = '___db.table.prefix___topic_read';
$config['db']['table']['blog_user'] = '___db.table.prefix___blog_user';
$config['db']['table']['favourite'] = '___db.table.prefix___favourite';
$config['db']['table']['favourite_tag'] = '___db.table.prefix___favourite_tag';
$config['db']['table']['talk'] = '___db.table.prefix___talk';
$config['db']['table']['talk_user'] = '___db.table.prefix___talk_user';
$config['db']['table']['talk_blacklist'] = '___db.table.prefix___talk_blacklist';
$config['db']['table']['friend'] = '___db.table.prefix___friend';
$config['db']['table']['topic_content'] = '___db.table.prefix___topic_content';
$config['db']['table']['topic_question_vote'] = '___db.table.prefix___topic_question_vote';
$config['db']['table']['user_administrator'] = '___db.table.prefix___user_administrator';
$config['db']['table']['adminban'] = '___db.table.prefix___adminban';
$config['db']['table']['admin_emails'] = '___db.table.prefix___admin_emails';
$config['db']['table']['comment_online'] = '___db.table.prefix___comment_online';
$config['db']['table']['invite'] = '___db.table.prefix___invite';
$config['db']['table']['page'] = '___db.table.prefix___page';
$config['db']['table']['city'] = '___db.table.prefix___city';
$config['db']['table']['city_user'] = '___db.table.prefix___city_user';
$config['db']['table']['country'] = '___db.table.prefix___country';
$config['db']['table']['country_user'] = '___db.table.prefix___country_user';
$config['db']['table']['reminder'] = '___db.table.prefix___reminder';
$config['db']['table']['session'] = '___db.table.prefix___session';
$config['db']['table']['notify_task'] = '___db.table.prefix___notify_task'; // DEPRECATED since 2.43.0
$config['db']['table']['scheduler_mails'] = '___db.table.prefix___scheduler_mails';
$config['db']['table']['scheduler_task'] = '___db.table.prefix___scheduler_task';
$config['db']['table']['userfeed_subscribe'] = '___db.table.prefix___userfeed_subscribe';
$config['db']['table']['stream_subscribe'] = '___db.table.prefix___stream_subscribe';
$config['db']['table']['stream_event'] = '___db.table.prefix___stream_event';
$config['db']['table']['stream_user_type'] = '___db.table.prefix___stream_user_type';
$config['db']['table']['user_field'] = '___db.table.prefix___user_field';
$config['db']['table']['user_field_value'] = '___db.table.prefix___user_field_value';
$config['db']['table']['topic_photo'] = '___db.table.prefix___topic_photo';
$config['db']['table']['subscribe'] = '___db.table.prefix___subscribe';
$config['db']['table']['wall'] = '___db.table.prefix___wall';
$config['db']['table']['user_note'] = '___db.table.prefix___user_note';
$config['db']['table']['geo_country'] = '___db.table.prefix___geo_country';
$config['db']['table']['geo_region'] = '___db.table.prefix___geo_region';
$config['db']['table']['geo_city'] = '___db.table.prefix___geo_city';
$config['db']['table']['geo_target'] = '___db.table.prefix___geo_target';
$config['db']['table']['user_changemail'] = '___db.table.prefix___user_changemail';
$config['db']['table']['plugins_settings'] = '___db.table.prefix___plugins_settings';

$config['db']['tables']['engine'] = 'InnoDB';  // InnoDB или MyISAM

/**
 * Настройка Redis (бэкенд кеша)
 */
$config['redis']['enabled'] = false;
$config['redis']['host'] = '127.0.0.1';
$config['redis']['port'] = 6379;
$config['redis']['database'] = 8;
$config['redis']['password'] = null;
$config['redis']['key_prefix'] = '';

/**
 * Настройки роутинга
 */
$config['router']['rewrite'] = array();
// Правила реврайта для REQUEST_URI
$config['router']['uri'] = array(
    // короткий вызов топиков из личных блогов
    '~^(\d+)\.html~i' => "blog/\\1.html",
);

// Распределение action
$config['router']['page']['error'] = 'ActionError';
$config['router']['page']['registration'] = 'ActionRegistration';
$config['router']['page']['profile'] = 'ActionProfile';
$config['router']['page']['my'] = 'ActionMy';
$config['router']['page']['blog'] = 'ActionBlog';
$config['router']['page']['personal_blog'] = 'ActionPersonalBlog';
$config['router']['page']['index'] = 'ActionIndex';
$config['router']['page']['topic'] = 'ActionTopic';
$config['router']['page']['login'] = 'ActionLogin';
$config['router']['page']['people'] = 'ActionPeople';
$config['router']['page']['settings'] = 'ActionSettings';
$config['router']['page']['tag'] = 'ActionTag';
$config['router']['page']['talk'] = 'ActionTalk';
$config['router']['page']['comments'] = 'ActionComments';
$config['router']['page']['rss'] = 'ActionRss';
$config['router']['page']['link'] = 'ActionLink';
$config['router']['page']['question'] = 'ActionQuestion';
$config['router']['page']['blogs'] = 'ActionBlogs';
$config['router']['page']['search'] = 'ActionSearch';
$config['router']['page']['admin'] = 'ActionAdmin';
$config['router']['page']['page'] = 'ActionPage';
$config['router']['page']['ajax'] = 'ActionAjax';
$config['router']['page']['feed'] = 'ActionUserfeed';
$config['router']['page']['stream'] = 'ActionStream';
$config['router']['page']['photoset'] = 'ActionPhotoset';
$config['router']['page']['subscribe'] = 'ActionSubscribe';
// Глобальные настройки роутинга
$config['router']['config']['action_default'] = 'index';
$config['router']['config']['action_not_found'] = 'error';


/**
 * Настройка основных блоков
 */
$config['block']['stream']['row'] = 10;                       // сколько записей выводить в блоке "Прямой эфир"
$config['block']['stream']['show_tip'] = true;                // выводить или нет всплывающие сообщения в блоке "Прямой эфир"
$config['block']['blogs']['row'] = 10;                       // сколько записей выводить в блоке "Блоги"
$config['block']['tags']['tags_count'] = 50;                  // сколько тегов выводить в блоке "теги"
$config['block']['tags']['personal_tags_count'] = 20;         // сколько тегов пользователя выводить в блоке "теги"

/**
 * Настройки вывода блоков
 */
$config['block']['rule_index_blog'] = array(
    'action' => array(
        'index', 'blog' => array('{topics}', '{topic}', '{blog}')
    ),
    'blocks' => array(
        'right' => array(
            'stream' => array('priority' => 100),
            'tags' => array('priority' => 50),
            'blogs' => array('params' => array(), 'priority' => 1)
        )
    ),
    'clear' => false,
);

$config['block']['rule_topic_type'] = array(
    'action' => array(
        'link' => array('add', 'edit'),
        'question' => array('add', 'edit'),
        'topic' => array('add', 'edit'),
        'photoset' => array('add', 'edit')
    ),
    'blocks' => array('right' => array('blocks/block.blogInfo.tpl', 'blocks/block.topicOptions.tpl')),
);

$config['block']['rule_people'] = array(
    'action' => array('people'),
    'blocks' => array('right' => array('actions/ActionPeople/sidebar.tpl')),
);

$config['block']['rule_personal_blog'] = array(
    'action' => array('personal_blog'),
    'blocks' => array('right' => array('stream', 'tags')),
);

$config['block']['rule_profile'] = array(
    'action' => array('profile', 'talk', 'settings'),
    'blocks' => array('right' => array('actions/ActionProfile/sidebar.tpl')),
);

$config['block']['rule_tag'] = array(
    'action' => array('tag'),
    'blocks' => array('right' => array('tags', 'stream')),
);

$config['block']['rule_blogs'] = array(
    'action' => array('blogs'),
    'blocks' => array('right' => array('stream')),
);

$config['block']['userfeedBlogs'] = array(
    'action' => array('feed'),
    'blocks' => array(
        'right' => array(
            'userfeedBlogs' => array()
        )
    )
);

$config['block']['userfeedUsers'] = array(
    'action' => array('feed'),
    'blocks' => array(
        'right' => array(
            'userfeedUsers' => array()
        )
    )
);

$config['block']['rule_blog_info'] = array(
    'action' => array(
        'blog' => array('{topic}')
    ),
    'blocks' => array(
        'right' => array('blocks/block.blog.tpl' => array('priority' => 300))
    ),
    'clear' => false,
);


/* ================================================================== */

$config['head']['default']['js'] = array(
    "___path.public.web___/assets/html5shiv.js" => array('browser' => 'lt IE 9'),
    "___path.public.web___/assets/jquery/jquery-1.7.2.js",
    "___path.public.web___/assets/jquery/jquery-ui-1.8.18.js",
// советуют подключать для совместисти свежего jQUI
//    "___path.public.web___/assets/jquery/jquery.easing.js",
    "___path.public.web___/assets/jquery/jquery.notifier.js",
    "___path.public.web___/assets/jquery/jquery.jqmodal.js",
    "___path.public.web___/assets/jquery/jquery.scrollto.js",
    "___path.public.web___/assets/jquery/jquery.rich-array.min.js",
    "___path.public.web___/assets/jquery/markitup/jquery.markitup.js",
    "___path.public.web___/assets/jquery/jquery.form.js",
    "___path.public.web___/assets/jquery/jquery.jqplugin.js",
    "___path.public.web___/assets/jquery/jquery.cookie.js",
    "___path.public.web___/assets/jquery/jquery.serializejson.js",
    "___path.public.web___/assets/jquery/jquery.file.js",
    "___path.public.web___/assets/jquery/jcrop/jquery.Jcrop.js",
    "___path.public.web___/assets/jquery/poshytip/jquery.poshytip.js",
    "___path.public.web___/assets/jquery/jquery.placeholder.min.js",
    "___path.public.web___/assets/jquery/jquery.charcount.js",
    "___path.public.web___/assets/prettify/prettify.js",
    "___path.public.web___/assets/template/js/main.js",
    "___path.public.web___/assets/template/js/favourite.js",
    "___path.public.web___/assets/template/js/blocks.js",
    "___path.public.web___/assets/template/js/broadcast.js",
    "___path.public.web___/assets/template/js/talk.js",
    "___path.public.web___/assets/template/js/vote.js",
    "___path.public.web___/assets/template/js/poll.js",
    "___path.public.web___/assets/template/js/subscribe.js",
    "___path.public.web___/assets/template/js/infobox.js",
    "___path.public.web___/assets/template/js/geo.js",
    "___path.public.web___/assets/template/js/wall.js",
    "___path.public.web___/assets/template/js/usernote.js",
    "___path.public.web___/assets/template/js/comments.js",
    "___path.public.web___/assets/template/js/comments_editable.js",
    "___path.public.web___/assets/template/js/blog.js",
    "___path.public.web___/assets/template/js/user.js",
    "___path.public.web___/assets/template/js/userfeed.js",
    "___path.public.web___/assets/template/js/userfield.js",
    "___path.public.web___/assets/template/js/stream.js",
    "___path.public.web___/assets/template/js/photoset.js",
    "___path.public.web___/assets/template/js/toolbar.js",
    "___path.public.web___/assets/template/js/settings.js",
    "___path.public.web___/assets/template/js/topic.js",
    "___path.public.web___/assets/template/js/hook.js",
    "___path.public.web___/assets/template/js/render.js",
    "http://yandex.st/share/share.js" => array('merge' => false),
);
$config['head']['default']['css'] = array(
    "___path.static.skin___/css/reset.css",
    "___path.public.web___/assets/jquery/markitup/skins/simple/style.css",
    "___path.public.web___/assets/jquery/markitup/sets/default/style.css",
    "___path.public.web___/assets/jquery/jcrop/jquery.Jcrop.css",
    "___path.public.web___/assets/prettify/prettify.css",
    "___path.static.skin___/css/main.css",
    "___path.static.skin___/css/grid.css",
    "___path.static.skin___/css/common.css",
    "___path.static.skin___/css/forms.css",
    "___path.static.skin___/css/popups.css",
    "___path.static.skin___/css/topic.css",
    "___path.static.skin___/css/comments.css",
    "___path.static.skin___/css/blocks.css",
    "___path.static.skin___/css/infobox.css",
    "___path.static.skin___/css/jquery.jqmodal.css",
    "___path.static.skin___/css/jquery.notifier.css",
    "___path.static.skin___/css/smoothness/jquery-ui.css",
    "___path.public.web___/assets/template/css/comments_editable.css",
    "___path.public.web___/assets/template/css/profile_activity_blogs.css",
    "___path.public.web___/assets/template/css/simple_rating.css",
);

/**
 * Параметры компрессии css-файлов
 */
$config['compress']['css']['merge'] = true;       // указывает на необходимость слияния файлов по указанным блокам.
$config['compress']['css']['use'] = false;       // указывает на необходимость компрессии файлов. Компрессия используется только в активированном режиме слияния файлов.
$config['compress']['css']['case_properties'] = 1;
$config['compress']['css']['merge_selectors'] = 0;
$config['compress']['css']['optimise_shorthands'] = 1;
$config['compress']['css']['remove_last_;'] = true;
$config['compress']['css']['css_level'] = 'CSS2.1';
$config['compress']['css']['template'] = "highest_compression";
/**
 * Параметры компрессии js-файлов
 */
$config['compress']['js']['merge'] = true;    // указывает на необходимость слияния файлов по указанным блокам.
$config['compress']['js']['use'] = true;    // указывает на необходимость компрессии файлов. Компрессия используется только в активированном режиме слияния файлов.

/**
 * Настройки типографа текста Jevix
 */
$config['jevix'] = require(dirname(__FILE__) . '/jevix.php');

return $config;
