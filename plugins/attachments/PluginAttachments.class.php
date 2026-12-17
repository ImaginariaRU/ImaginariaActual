<?php

use Imaginaria\Message;
/**
 * Attachments plugin
 * (P) Rafrica.net Studio, 2010 - 2012
 *
 * (C) Rewrite by Karel Wintersky
 */

/**
 * Class PluginAttachments
 */
class PluginAttachments extends Plugin
{

    protected $aInherits = array(
        'entity' => array('ModuleTopic_EntityTopic' => '_ModuleAttachments_EntityTopic')
    );

    public function Activate()
    {
        if (!$this->isTableExists('attachments')) {
            $this->ExportSQL(dirname(__FILE__) . '/dump.sql');
        }

        // check up php settings
        $PostMaxSize = ini_get('post_max_size');
        $UploadMaxFilesize = ini_get('upload_max_filesize');
        $MaxInputTime = ini_get('max_input_time');
        
        $strings_to_inform = [];
        if ($PostMaxSize)
            $strings_to_inform[] = "- Maximum post file size : <strong>{$PostMaxSize} b</strong> (post_max_size)";
        if ($UploadMaxFilesize)
            $strings_to_inform[] = "- Maximum uploaded file size : <strong>{$UploadMaxFilesize}b</strong> (upload_max_filesize)";
        if ($MaxInputTime)
            $strings_to_inform[] = "- Maximum execution time : <strong>{$MaxInputTime} seconds</strong> (max_input_time)";
        
        $strings_to_inform[] = 'Change your server configuration as you need in your <strong>php.ini</strong> file or contact your hoster for more info.';
        $strings_to_inform[] = 'Plugin "Attachments" controls file size after server check up, so first you need to config correctly your php.ini.';
        
        $StringToInform = implode('<br />', $strings_to_inform);

        /*        
        $StringToInform = '';
        $StringToInform .= ($PostMaxSize ? "<br />- Maximum post file size : <strong>{$PostMaxSize} b</strong> (post_max_size)" : '');
        $StringToInform .= ($UploadMaxFilesize ? "<br />- Maximum uploaded file size : <strong>{$UploadMaxFilesize}b</strong> (upload_max_filesize)" : '');
        $StringToInform .= ($MaxInputTime ? "<br />- Maximum execution time : <strong>{$MaxInputTime} seconds</strong> (max_input_time)" : '');

        $StringToInform .= '<br />Change your server configuration as you need in your <strong>php.ini</strong> file or contact your hoster for more info.';
        $StringToInform .= '<br />Plugin "Attachments" controls file size after server check up, so first you need to config correctly your php.ini.';
*/

        if ($StringToInform) {
            Message::AddNoticeSingle($StringToInform, 'Attention! Your server configuration allows ', true);
        }

        return true;
    }

    public function Deactivate()
    {
        return true;
    }

    public function Init()
    {
    }


    /**
     * Текстовки плагина (перенесены из templates/language/russian*.php)
     *
     * @return array
     */
    public static function GetLangDictionary(): array
    {
        return array (
          'new_topic_error_not_allowed_file_types' => 'Недопустимый формат файла. Разрешено загружать файлы типов: ',
          'do_you_really_want_to_delete_this_file' => 'Вы действительно хотите удалить этот файл?',
          'new_topic_add_file_msg' => '<span>Прикрепить файл:</span>',
          'new_topic_first_message' => 'Выберите файл',
          'new_topic_uploading_file_now' => 'Файл загружается...',
          'new_topic_file_upload_done' => 'Файл добавлен',
          'element_title_download_file' => 'Скачать файл',
          'element_title_delete_file' => 'Удалить файл',
          'file_was_deleted' => 'Файл удален',
          'not_attached_files' => 'Неприкрепленные файлы:',
          'not_attached_files_title' => 'Файлы, загруженные вами в публикацию, которая не была сохранена (опубликована)',
          'attach_file_to_new_topic' => 'Привязать файл к этой публикации',
          'cant_attach_file_to_saved_topic' => 'Привязать файл можно только к новой публикации. К существующей - никак',
          'there_is_no_unattached_files' => 'Нет непривязанных файлов.',
          'topic_files_attached' => 'Прикреплено ',
          'topic_N_files' => ' файлов.',
          'files_in_topics' => 'Прикрепленные файлы: ',
          'sidebar_detection_general_error' => 'Ошибка в вёрстке шаблона для сайдбара плагина Attachments. Сохраняйте классы обьектов для корректной работы',
          'wrong_parameter_file_form_place' => 'Неверный параметр положения формы для загрузки файлов в конфиге для плагина Attachments',
          'upload_not_logged_in' => 'Пользователь не вошел в систему',
          'upload_rating_to_low' => 'Недостаточно рейтинга для загрузки файла',
          'upload_file_to_big' => 'Размер файла больше установленного лимита',
          'upload_universal_answer' => 'Go away!',
          'upload_error_creating_subfolder' => 'Ошибка создания папки файла для пользователя. Проверьте права',
          'upload_error_moving_to_subfolder' => 'Ошибка перемещения файла',
          'upload_error_topic_if_full' => 'Достигнут лимит количества файлов на одну публикацию',
          'upload_unattached_limit' => 'Слишком много неприсоединенных файлов. Удалите файлы из списка справа или присоедините к текущей публикации',
          'upload_err_ini_size' => 'The uploaded file exceeds the upload_max_filesize directive in php.ini',
          'upload_err_form_size' => 'The uploaded file exceeds the MAX_FILE_SIZE directive that was specified in the HTML form',
          'upload_err_partial' => 'The uploaded file was only partially uploaded',
          'upload_err_no_file' => 'No file was uploaded',
          'upload_err_no_tmp_dir' => 'Missing a temporary folder',
          'upload_err_cant_write' => 'Failed to write file to disk',
          'upload_err_extension' => 'File upload stopped by extension',
          'upload_err_unknown' => 'Unknown upload error',
        );
    }


    public static function GetConfig(): array
    {
        return array(
            'AttachmentsFileFormPlace' => 'before_text',
            'valid_extensions' => 'jpg png gif mp3 pdf zip rar flv 7z torrent txt svg',
            'ShowAttachedFiles' => true,
            'ShowAttachedFilesForAdmins' => true,
            'uploads_dir' => '/uploads/files',
            'max_filesize_limit' => 40 * 1024 * 1024,
            'max_files_per_topic' => 12,
            'max_unattached_files_per_user' => 12,
            'min_rating_to_post_files' => 0,
            'debug_mode' => false,
            'url' => 'attachments',
        );
    }

    public static function Configure(): void
    {
        Config::Set('router.page.' . Config::Get('plugin.attachments.url'), 'PluginAttachments_ActionAttachments');

        Config::Set('block.rule_topic_attachments', array(
            'action' => array(
                'link' => array('add', 'edit'),
                'question' => array('add', 'edit'),
                'topic' => array('add', 'edit'),
                'photoset' => array('add', 'edit')
            ),
            'blocks' => array(
                'right' => array(
                    'attachments' => array(
                        'params' => array(
                            'plugin' => 'attachments'
                        )
                    ),
                    'unlinked' => array(
                        'params' => array(
                            'plugin' => 'attachments')
                    )
                )
            ),
        ));
    }

}
