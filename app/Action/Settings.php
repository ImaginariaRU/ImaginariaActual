<?php

namespace Imaginaria\Action;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
use Imaginaria\Module\User\Entity\User as ModuleUser_EntityUser;
use Imaginaria\Core\Router;

use Imaginaria\Lang;
use Imaginaria\Message;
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
 * Экшен обрабтки настроек профиля юзера (/settings/)
 *
 * @package actions
 * @since 1.0
 */
class Settings extends Action
{
    /**
     * Какое меню активно
     *
     * @var string
     */
    protected $sMenuItemSelect = 'settings';
    /**
     * Какое подменю активно
     *
     * @var string
     */
    protected $sMenuSubItemSelect = 'profile';
    /**
     * Текущий юзер
     *
     * @var ModuleUser_EntityUser|null
     */
    protected $oUserCurrent = null;

    /**
     * Инициализация
     *
     */
    public function Init()
    {
        /**
         * Проверяем авторизован ли юзер
         */
        if (!$this->User()->IsAuthorization()) {
            Message::AddErrorSingle(Lang::get('not_access'), Lang::get('error'));
            return Router::Action('error');
        }
        /**
         * Получаем текущего юзера
         */
        $this->oUserCurrent = $this->User()->GetUserCurrent();
        if (!$this->User()->CanWriteProfile($this->oUserCurrent)) {
            Message::AddErrorSingle(Lang::get('profile_write_activation_required'), Lang::get('error'));
            return Router::Action('error');
        }
        $this->SetDefaultEvent('profile');
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('settings_menu'));
    }

    /**
     * Выполняется при завершении работы экшена
     *
     */
    public function EventShutdown()
    {
        $iCountTopicFavourite = $this->Topic()->GetCountTopicsFavouriteByUserId($this->oUserCurrent->getId());
        $iCountTopicUser = $this->Topic()->GetCountTopicsPersonalByUser($this->oUserCurrent->getId(), 1);
        $iCountCommentUser = $this->Comment()->GetCountCommentsByUserId($this->oUserCurrent->getId(), 'topic');
        $iCountCommentFavourite = $this->Comment()->GetCountCommentsFavouriteByUserId($this->oUserCurrent->getId());
        $iCountNoteUser = $this->User()->GetCountUserNotesByUserId($this->oUserCurrent->getId());

        $this->Viewer()->Assign('oUserProfile', $this->oUserCurrent);
        $this->Viewer()->Assign('iCountWallUser', $this->Wall()->GetCountWall(array('wall_user_id' => $this->oUserCurrent->getId(), 'pid' => null)));
        /**
         * Общее число публикация и избранного
         */
        $this->Viewer()->Assign('iCountCreated', $iCountNoteUser + $iCountTopicUser + $iCountCommentUser);
        $this->Viewer()->Assign('iCountFavourite', $iCountCommentFavourite + $iCountTopicFavourite);
        $this->Viewer()->Assign('iCountFriendsUser', $this->User()->GetCountUsersFriend($this->oUserCurrent->getId()));

        /**
         * Загружаем в шаблон необходимые переменные
         */
        $this->Viewer()->Assign('sMenuItemSelect', $this->sMenuItemSelect);
        $this->Viewer()->Assign('sMenuSubItemSelect', $this->sMenuSubItemSelect);

        $this->Hook()->Run('action_shutdown_settings');
    }


    /**********************************************************************************
     ************************ РЕАЛИЗАЦИЯ ЭКШЕНА ***************************************
     **********************************************************************************
     */

    /**
     * Регистрация евентов
     */
    protected function RegisterEvent()
    {
        $this->AddEventPreg('/^profile$/i', '/^upload-avatar/i', '/^$/i', 'EventUploadAvatar');
        $this->AddEventPreg('/^profile$/i', '/^resize-avatar/i', '/^$/i', 'EventResizeAvatar');
        $this->AddEventPreg('/^profile$/i', '/^remove-avatar/i', '/^$/i', 'EventRemoveAvatar');
        $this->AddEventPreg('/^profile$/i', '/^cancel-avatar/i', '/^$/i', 'EventCancelAvatar');
        $this->AddEventPreg('/^profile$/i', '/^upload-foto/i', '/^$/i', 'EventUploadFoto');
        $this->AddEventPreg('/^profile$/i', '/^resize-foto/i', '/^$/i', 'EventResizeFoto');
        $this->AddEventPreg('/^profile$/i', '/^remove-foto/i', '/^$/i', 'EventRemoveFoto');
        $this->AddEventPreg('/^profile$/i', '/^cancel-foto/i', '/^$/i', 'EventCancelFoto');
        $this->AddEvent('profile', 'EventProfile');
        $this->AddEvent('invite', 'EventInvite');
        $this->AddEvent('tuning', 'EventTuning');
        $this->AddEvent('account', 'EventAccount');
    }

    /**
     * Загрузка временной картинки фото для последущего ресайза
     */
    protected function EventUploadFoto()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('jsonIframe', false);

        if (!isset($_FILES['foto']['tmp_name'])) {
            return false;
        }
        /**
         * Копируем загруженный файл
         */
        $sFileTmp = Config::Get('sys.cache.dir') . generateRandomString();
        if (!move_uploaded_file($_FILES['foto']['tmp_name'], $sFileTmp)) {
            return false;
        }
        /**
         * Ресайзим и сохраняем именьшенную копию
         * Храним две копии - мелкую для показа пользователю и крупную в качестве исходной для ресайза
         */
        $sDir = Config::Get('path.uploads.images') . "/tmp/fotos/{$this->oUserCurrent->getId()}";
        if ($sFile = $this->Image()->Resize($sFileTmp, $sDir, 'original', Config::Get('view.img_max_width'), Config::Get('view.img_max_height'), 1000, null, true)) {
            if ($sFilePreview = $this->Image()->Resize($sFileTmp, $sDir, 'preview', Config::Get('view.img_max_width'), Config::Get('view.img_max_height'), 200, null, true)) {
                /**
                 * Сохраняем в сессии временный файл с изображением
                 */
                $this->Session()->Set('sFotoFileTmp', $sFile);
                $this->Session()->Set('sFotoFilePreviewTmp', $sFilePreview);
                $this->Viewer()->AssignAjax('sTmpFile', $this->Image()->GetWebPath($sFilePreview));
                unlink($sFileTmp);
                return;
            }
        }
        Message::AddError($this->Image()->GetLastError(), Lang::get('error'));
        unlink($sFileTmp);
    }

    /**
     * Вырезает из временной фотки область нужного размера, ту что задал пользователь
     */
    protected function EventResizeFoto()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Достаем из сессии временный файл
         */
        $sFile = $this->Session()->Get('sFotoFileTmp');
        $sFilePreview = $this->Session()->Get('sFotoFilePreviewTmp');
        if (!file_exists($sFile)) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Определяем размер большого фото для подсчета множителя пропорции
         */
        $fRation = 1;
        if ($aSizeFile = getimagesize($sFile) and isset($aSizeFile[0])) {
            $fRation = $aSizeFile[0] / 200; // 200 - размер превью по которой пользователь определяет область для ресайза
            if ($fRation < 1) {
                $fRation = 1;
            }
        }
        /**
         * Получаем размер области из параметров
         */
        $aSize = array();
        $aSizeTmp = getRequest('size');
        if (isset($aSizeTmp['x']) and is_numeric($aSizeTmp['x'])
            and isset($aSizeTmp['y']) and is_numeric($aSizeTmp['y'])
            and isset($aSizeTmp['x2']) and is_numeric($aSizeTmp['x2'])
            and isset($aSizeTmp['y2']) and is_numeric($aSizeTmp['y2'])) {
            $aSize = array('x1' => round($fRation * $aSizeTmp['x']), 'y1' => round($fRation * $aSizeTmp['y']), 'x2' => round($fRation * $aSizeTmp['x2']), 'y2' => round($fRation * $aSizeTmp['y2']));
        }
        /**
         * Вырезаем аватарку
         */
        if ($sFileWeb = $this->User()->UploadFoto($sFile, $this->oUserCurrent, $aSize)) {
            /**
             * Удаляем старые аватарки
             */
            $this->oUserCurrent->setProfileFoto($sFileWeb);
            $this->User()->Update($this->oUserCurrent);

            $this->Image()->RemoveFile($sFilePreview);
            /**
             * Удаляем из сессии
             */
            $this->Session()->Drop('sFotoFileTmp');
            $this->Session()->Drop('sFotoFilePreviewTmp');
            $this->Viewer()->AssignAjax('sFile', $this->oUserCurrent->getProfileFoto());
            $this->Viewer()->AssignAjax('sTitleUpload', Lang::get('settings_profile_photo_change'));
        } else {
            Message::AddError(Lang::get('settings_profile_avatar_error'), Lang::get('error'));
        }
    }

    /**
     * Удаляет фото
     */
    protected function EventRemoveFoto()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Удаляем
         */
        $this->User()->DeleteFoto($this->oUserCurrent);
        $this->oUserCurrent->setProfileFoto(null);
        $this->User()->Update($this->oUserCurrent);
        /**
         * Возвращает дефолтную аватарку
         */
        $this->Viewer()->AssignAjax('sFile', $this->oUserCurrent->getProfileFotoDefault());
        $this->Viewer()->AssignAjax('sTitleUpload', Lang::get('settings_profile_photo_upload'));
    }

    /**
     * Отмена ресайза фотки, необходимо удалить временный файл
     */
    protected function EventCancelFoto()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Достаем из сессии файл и удаляем
         */
        $sFile = $this->Session()->Get('sFotoFileTmp');
        $this->Image()->RemoveFile($sFile);

        $sFile = $this->Session()->Get('sFotoFilePreviewTmp');
        $this->Image()->RemoveFile($sFile);
        /**
         * Удаляем из сессии
         */
        $this->Session()->Drop('sFotoFileTmp');
        $this->Session()->Drop('sFotoFilePreviewTmp');
    }

    /**
     * Загрузка временной картинки для аватара
     */
    protected function EventUploadAvatar()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('jsonIframe', false);

        if (!isset($_FILES['avatar']['tmp_name'])) {
            return false;
        }
        /**
         * Копируем загруженный файл
         */
        $sFileTmp = Config::Get('sys.cache.dir') . generateRandomString();
        if (!move_uploaded_file($_FILES['avatar']['tmp_name'], $sFileTmp)) {
            return false;
        }
        /**
         * Ресайзим и сохраняем уменьшенную копию
         */
        $sDir = Config::Get('path.uploads.images') . "/tmp/avatars/{$this->oUserCurrent->getId()}";
        if ($sFileAvatar = $this->Image()->Resize($sFileTmp, $sDir, 'original', Config::Get('view.img_max_width'), Config::Get('view.img_max_height'), 200, null, true)) {
            /**
             * Зписываем в сессию
             */
            $this->Session()->Set('sAvatarFileTmp', $sFileAvatar);
            $this->Viewer()->AssignAjax('sTmpFile', $this->Image()->GetWebPath($sFileAvatar));
        } else {
            Message::AddError($this->Image()->GetLastError(), Lang::get('error'));
        }
        unlink($sFileTmp);
    }

    /**
     * Вырезает из временной аватарки область нужного размера, ту что задал пользователь
     */
    protected function EventResizeAvatar()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Получаем файл из сессии
         */
        $sFileAvatar = $this->Session()->Get('sAvatarFileTmp');
        if (!file_exists($sFileAvatar)) {
            Message::AddErrorSingle(Lang::get('system_error'));
            return;
        }
        /**
         * Получаем размер области из параметров
         */
        $aSize = array();
        $aSizeTmp = getRequest('size');
        if (isset($aSizeTmp['x']) and is_numeric($aSizeTmp['x'])
            and isset($aSizeTmp['y']) and is_numeric($aSizeTmp['y'])
            and isset($aSizeTmp['x2']) and is_numeric($aSizeTmp['x2'])
            and isset($aSizeTmp['y2']) and is_numeric($aSizeTmp['y2'])) {
            $aSize = array('x1' => $aSizeTmp['x'], 'y1' => $aSizeTmp['y'], 'x2' => $aSizeTmp['x2'], 'y2' => $aSizeTmp['y2']);
        }
        /**
         * Вырезаем аватарку
         */
        if ($sFileWeb = $this->User()->UploadAvatar($sFileAvatar, $this->oUserCurrent, $aSize)) {
            /**
             * Удаляем старые аватарки
             */
            if ($sFileWeb != $this->oUserCurrent->getProfileAvatar()) {
                $this->User()->DeleteAvatar($this->oUserCurrent);
            }
            $this->oUserCurrent->setProfileAvatar($sFileWeb);

            $this->User()->Update($this->oUserCurrent);
            $this->Session()->Drop('sAvatarFileTmp');
            $this->Viewer()->AssignAjax('sFile', $this->oUserCurrent->getProfileAvatarPath(100));
            $this->Viewer()->AssignAjax('sTitleUpload', Lang::get('settings_profile_avatar_change'));
        } else {
            Message::AddError(Lang::get('settings_profile_avatar_error'), Lang::get('error'));
        }
    }

    /**
     * Удаляет аватар
     */
    protected function EventRemoveAvatar()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Удаляем
         */
        $this->User()->DeleteAvatar($this->oUserCurrent);
        $this->oUserCurrent->setProfileAvatar(null);
        $this->User()->Update($this->oUserCurrent);
        /**
         * Возвращает дефолтную аватарку
         */
        $this->Viewer()->AssignAjax('sFile', $this->oUserCurrent->getProfileAvatarPath(100));
        $this->Viewer()->AssignAjax('sTitleUpload', Lang::get('settings_profile_avatar_upload'));
    }

    /**
     * Отмена ресайза аватарки, необходимо удалить временный файл
     */
    protected function EventCancelAvatar()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');
        /**
         * Достаем из сессии файл и удаляем
         */
        $sFileAvatar = $this->Session()->Get('sAvatarFileTmp');
        $this->Image()->RemoveFile($sFileAvatar);
        $this->Session()->Drop('sAvatarFileTmp');
    }

    /**
     * Дополнительные настройки сайта
     */
    protected function EventTuning()
    {
        $this->sMenuItemSelect = 'settings';
        $this->sMenuSubItemSelect = 'tuning';

        $this->Viewer()->AddHtmlTitle(Lang::get('settings_menu_tuning'));
        $aTimezoneList = array('-12', '-11', '-10', '-9.5', '-9', '-8', '-7', '-6', '-5', '-4.5', '-4', '-3.5', '-3', '-2', '-1', '0', '1', '2', '3', '3.5', '4', '4.5', '5', '5.5', '5.75', '6', '6.5', '7', '8', '8.75', '9', '9.5', '10', '10.5', '11', '11.5', '12', '12.75', '13', '14');
        $this->Viewer()->Assign('aTimezoneList', $aTimezoneList);
        /**
         * Если отправили форму с настройками - сохраняем
         */
        if (isPost('submit_settings_tuning')) {
            $this->Security()->ValidateSendForm();

            if (in_array(getRequestStr('settings_general_timezone'), $aTimezoneList)) {
                $this->oUserCurrent->setSettingsTimezone(getRequestStr('settings_general_timezone'));
            }

            $this->oUserCurrent->setSettingsNoticeNewTopic(getRequest('settings_notice_new_topic') ? 1 : 0);
            $this->oUserCurrent->setSettingsNoticeNewComment(getRequest('settings_notice_new_comment') ? 1 : 0);
            $this->oUserCurrent->setSettingsNoticeNewTalk(getRequest('settings_notice_new_talk') ? 1 : 0);
            $this->oUserCurrent->setSettingsNoticeReplyComment(getRequest('settings_notice_reply_comment') ? 1 : 0);
            $this->oUserCurrent->setSettingsNoticeNewFriend(getRequest('settings_notice_new_friend') ? 1 : 0);
            $this->oUserCurrent->setProfileDate(date("Y-m-d H:i:s"));
            /**
             * Запускаем выполнение хуков
             */
            $this->Hook()->Run('settings_tuning_save_before', array('oUser' => $this->oUserCurrent));
            if ($this->User()->Update($this->oUserCurrent)) {
                Message::AddNoticeSingle(Lang::get('settings_tuning_submit_ok'));
                $this->Hook()->Run('settings_tuning_save_after', array('oUser' => $this->oUserCurrent));
            } else {
                Message::AddErrorSingle(Lang::get('system_error'));
            }
        } else {
            if (is_null($this->oUserCurrent->getSettingsTimezone())) {
                $_REQUEST['settings_general_timezone'] = (strtotime(date("Y-m-d H:i:s")) - strtotime(gmdate("Y-m-d H:i:s"))) / 3600 - date('I');
            } else {
                $_REQUEST['settings_general_timezone'] = $this->oUserCurrent->getSettingsTimezone();
            }
        }
    }

    /**
     * Показ и обработка формы приглаешний
     *
     */
    protected function EventInvite()
    {
        /**
         * Только при активном режиме инвайтов
         */
        if (!Config::Get('general.reg.invite')) {
            return parent::EventNotFound();
        }

        $this->sMenuItemSelect = 'invite';
        $this->sMenuSubItemSelect = '';
        $this->Viewer()->AddHtmlTitle(Lang::get('settings_menu_invite'));
        /**
         * Если отправили форму
         */
        if (isPost('submit_invite')) {
            $this->Security()->ValidateSendForm();

            $bError = false;
            /**
             * Есть права на отправку инфайтов?
             */
            if (!$this->ACL()->CanSendInvite($this->oUserCurrent) and !$this->oUserCurrent->isAdministrator()) {
                Message::AddError(Lang::get('settings_invite_available_no'), Lang::get('error'));
                $bError = true;
            }
            /**
             * Емайл корректен?
             */
            if (!func_check(getRequestStr('invite_mail'), 'mail')) {
                Message::AddError(Lang::get('settings_invite_mail_error'), Lang::get('error'));
                $bError = true;
            }
            /**
             * Запускаем выполнение хуков
             */
            $this->Hook()->Run('settings_invate_send_before', array('oUser' => $this->oUserCurrent));
            /**
             * Если нет ошибок, то отправляем инвайт
             */
            if (!$bError) {
                $oInvite = $this->User()->GenerateInvite($this->oUserCurrent);
                $this->Notify()->SendInvite($this->oUserCurrent, getRequestStr('invite_mail'), $oInvite);
                Message::AddNoticeSingle(Lang::get('settings_invite_submit_ok'));
                $this->Hook()->Run('settings_invate_send_after', array('oUser' => $this->oUserCurrent));
            }
        }

        $this->Viewer()->Assign('iCountInviteAvailable', $this->User()->GetCountInviteAvailable($this->oUserCurrent));
        $this->Viewer()->Assign('iCountInviteUsed', $this->User()->GetCountInviteUsed($this->oUserCurrent->getId()));
    }

    /**
     * Форма смены пароля, емайла
     */
    protected function EventAccount()
    {
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('settings_menu_profile'));
        $this->sMenuSubItemSelect = 'account';
        /**
         * Если нажали кнопку "Сохранить"
         */
        if (isPost('submit_account_edit')) {
            $this->Security()->ValidateSendForm();

            $bError = false;
            /**
             * Проверка мыла
             */
            if (func_check(getRequestStr('mail'), 'mail')) {
                if ($oUserMail = $this->User()->GetUserByMail(getRequestStr('mail')) and $oUserMail->getId() != $this->oUserCurrent->getId()) {
                    Message::AddError(Lang::get('settings_profile_mail_error_used'), Lang::get('error'));
                    $bError = true;
                }
            } else {
                Message::AddError(Lang::get('settings_profile_mail_error'), Lang::get('error'));
                $bError = true;
            }
            /**
             * Проверка на смену пароля
             */
            if (getRequestStr('password', '') != '') {
                if (func_check(getRequestStr('password'), 'password', 5)) {
                    if (getRequestStr('password') == getRequestStr('password_confirm')) {
                        if (func_encrypt(getRequestStr('password_now')) == $this->oUserCurrent->getPassword()) {
                            $this->oUserCurrent->setPassword(func_encrypt(getRequestStr('password')));
                        } else {
                            $bError = true;
                            Message::AddError(Lang::get('settings_profile_password_current_error'), Lang::get('error'));
                        }
                    } else {
                        $bError = true;
                        Message::AddError(Lang::get('settings_profile_password_confirm_error'), Lang::get('error'));
                    }
                } else {
                    $bError = true;
                    Message::AddError(Lang::get('settings_profile_password_new_error'), Lang::get('error'));
                }
            }
            /**
             * Ставим дату последнего изменения
             */
            $this->oUserCurrent->setProfileDate(date("Y-m-d H:i:s"));
            /**
             * Запускаем выполнение хуков
             */
            $this->Hook()->Run('settings_account_save_before', array('oUser' => $this->oUserCurrent, 'bError' => &$bError));
            /**
             * Сохраняем изменения
             */
            if (!$bError) {
                if ($this->User()->Update($this->oUserCurrent)) {
                    Message::AddNoticeSingle(Lang::get('settings_account_submit_ok'));
                    /**
                     * Подтверждение смены емайла
                     */
                    if (getRequestStr('mail') and getRequestStr('mail') != $this->oUserCurrent->getMail()) {
                        if ($oChangemail = $this->User()->MakeUserChangemail($this->oUserCurrent, getRequestStr('mail'))) {
                            if ($oChangemail->getMailFrom()) {
                                Message::AddNotice(Lang::get('settings_profile_mail_change_from_notice'));
                            } else {
                                Message::AddNotice(Lang::get('settings_profile_mail_change_to_notice'));
                            }
                        }
                    }

                    $this->Hook()->Run('settings_account_save_after', array('oUser' => $this->oUserCurrent));
                } else {
                    Message::AddErrorSingle(Lang::get('system_error'));
                }
            }
        }
    }

    /**
     * Выводит форму для редактирования профиля и обрабатывает её
     *
     */
    protected function EventProfile()
    {
        /**
         * Устанавливаем title страницы
         */
        $this->Viewer()->AddHtmlTitle(Lang::get('settings_menu_profile'));
        $this->Viewer()->Assign('aUserFields', $this->User_getUserFields(''));
        $this->Viewer()->Assign('aUserFieldsContact', $this->User_getUserFields(array('contact', 'social')));
        /**
         * Загружаем в шаблон JS текстовки
         */
        Lang::addJs(array(
            'settings_profile_field_error_max'
        ));
        /**
         * Если нажали кнопку "Сохранить"
         */
        if (isPost('submit_profile_edit')) {
            $this->Security()->ValidateSendForm();

            $bError = false;
            /**
             * Заполняем профиль из полей формы
             */
            /**
             * Определяем гео-объект
             */
            if (getRequest('geo_city')) {
                $oGeoObject = $this->Geo()->GetGeoObject('city', getRequestStr('geo_city'));
            } elseif (getRequest('geo_region')) {
                $oGeoObject = $this->Geo()->GetGeoObject('region', getRequestStr('geo_region'));
            } elseif (getRequest('geo_country')) {
                $oGeoObject = $this->Geo()->GetGeoObject('country', getRequestStr('geo_country'));
            } else {
                $oGeoObject = null;
            }
            /**
             * Проверяем имя
             */
            if (func_check(getRequestStr('profile_name'), 'text', 2, Config::Get('module.user.name_max'))) {
                $this->oUserCurrent->setProfileName(getRequestStr('profile_name'));
            } else {
                $this->oUserCurrent->setProfileName(null);
            }
            /**
             * Проверяем пол
             */
            if (in_array(getRequestStr('profile_sex'), array('man', 'woman', 'other'))) {
                $this->oUserCurrent->setProfileSex(getRequestStr('profile_sex'));
            } else {
                $this->oUserCurrent->setProfileSex('other');
            }
            /**
             * Проверяем дату рождения
             */
            if (func_check(getRequestStr('profile_birthday_day'), 'id', 1, 2) and func_check(getRequestStr('profile_birthday_month'), 'id', 1, 2) and func_check(getRequestStr('profile_birthday_year'), 'id', 4, 4)) {
                $this->oUserCurrent->setProfileBirthday(date("Y-m-d H:i:s", mktime(0, 0, 0, getRequestStr('profile_birthday_month'), getRequestStr('profile_birthday_day'), getRequestStr('profile_birthday_year'))));
            } else {
                $this->oUserCurrent->setProfileBirthday(null);
            }
            /**
             * Проверяем информацию о себе
             */
            if (func_check(getRequestStr('profile_about'), 'text', 1, 3000)) {
                $this->oUserCurrent->setProfileAbout($this->Text()->Parser(getRequestStr('profile_about')));
            } else {
                $this->oUserCurrent->setProfileAbout(null);
            }
            /**
             * Ставим дату последнего изменения профиля
             */
            $this->oUserCurrent->setProfileDate(date("Y-m-d H:i:s"));
            /**
             * Запускаем выполнение хуков
             */
            $this->Hook()->Run('settings_profile_save_before', array('oUser' => $this->oUserCurrent, 'bError' => &$bError));
            /**
             * Сохраняем изменения профиля
             */
            if (!$bError) {
                if ($this->User()->Update($this->oUserCurrent)) {
                    /**
                     * Создаем связь с гео-объектом
                     */
                    if ($oGeoObject) {
                        $this->Geo()->CreateTarget($oGeoObject, 'user', $this->oUserCurrent->getId());
                        if ($oCountry = $oGeoObject->getCountry()) {
                            $this->oUserCurrent->setProfileCountry($oCountry->getName());
                        } else {
                            $this->oUserCurrent->setProfileCountry(null);
                        }
                        if ($oRegion = $oGeoObject->getRegion()) {
                            $this->oUserCurrent->setProfileRegion($oRegion->getName());
                        } else {
                            $this->oUserCurrent->setProfileRegion(null);
                        }
                        if ($oCity = $oGeoObject->getCity()) {
                            $this->oUserCurrent->setProfileCity($oCity->getName());
                        } else {
                            $this->oUserCurrent->setProfileCity(null);
                        }
                    } else {
                        $this->Geo()->DeleteTargetsByTarget('user', $this->oUserCurrent->getId());
                        $this->oUserCurrent->setProfileCountry(null);
                        $this->oUserCurrent->setProfileRegion(null);
                        $this->oUserCurrent->setProfileCity(null);
                    }
                    $this->User()->Update($this->oUserCurrent);

                    /**
                     * Обрабатываем дополнительные поля, type = ''
                     */
                    $aFields = $this->User_getUserFields('');
                    $aData = array();
                    foreach ($aFields as $iId => $aField) {
                        if (isset($_REQUEST['profile_user_field_' . $iId])) {
                            $aData[$iId] = getRequestStr('profile_user_field_' . $iId);
                        }
                    }
                    $this->User_setUserFieldsValues($this->oUserCurrent->getId(), $aData);
                    /**
                     * Динамические поля контактов, type = array('contact','social')
                     */
                    $aType = array('contact', 'social');
                    $aFields = $this->User_getUserFields($aType);
                    /**
                     * Удаляем все поля с этим типом
                     */
                    $this->User()->DeleteUserFieldValues($this->oUserCurrent->getId(), $aType);
                    $aFieldsContactType = getRequest('profile_user_field_type');
                    $aFieldsContactValue = getRequest('profile_user_field_value');
                    if (is_array($aFieldsContactType)) {
                        foreach ($aFieldsContactType as $k => $v) {
                            $v = (string)$v;
                            if (isset($aFields[$v]) and isset($aFieldsContactValue[$k]) and is_string($aFieldsContactValue[$k])) {
                                $this->User_setUserFieldsValues($this->oUserCurrent->getId(), array($v => $aFieldsContactValue[$k]), Config::Get('module.user.userfield_max_identical'));
                            }
                        }
                    }
                    Message::AddNoticeSingle(Lang::get('settings_profile_submit_ok'));
                    $this->Hook()->Run('settings_profile_save_after', array('oUser' => $this->oUserCurrent));
                } else {
                    Message::AddErrorSingle(Lang::get('system_error'));
                }
            }
        }
        /**
         * Загружаем гео-объект привязки
         */
        $oGeoTarget = $this->Geo()->GetTargetByTarget('user', $this->oUserCurrent->getId());
        $this->Viewer()->Assign('oGeoTarget', $oGeoTarget);
        /**
         * Загружаем в шаблон список стран, регионов, городов
         */
        $aCountries = $this->Geo()->GetCountries(array(), array('sort' => 'asc'), 1, 300);
        $this->Viewer()->Assign('aGeoCountries', $aCountries['collection']);
        if ($oGeoTarget) {
            if ($oGeoTarget->getCountryId()) {
                $aRegions = $this->Geo()->GetRegions(array('country_id' => $oGeoTarget->getCountryId()), array('sort' => 'asc'), 1, 500);
                $this->Viewer()->Assign('aGeoRegions', $aRegions['collection']);
            }
            if ($oGeoTarget->getRegionId()) {
                $aCities = $this->Geo()->GetCities(array('region_id' => $oGeoTarget->getRegionId()), array('sort' => 'asc'), 1, 500);
                $this->Viewer()->Assign('aGeoCities', $aCities['collection']);
            }
        }

    }
}
