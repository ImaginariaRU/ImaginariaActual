<?php

namespace Imaginaria\Module\Mail;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Entity;
use Exception;
use Imaginaria\Core\Module;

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

use Arris\Entity\Path;
use PHPMailer\PHPMailer\PHPMailer;

/**
 * Модуль для отправки почты(e-mail) через phpMailer
 * <pre>
 * $this->Mail()->SetAdress('claus@mail.ru','Claus');
 * $this->Mail()->SetSubject('Hi!');
 * $this->Mail()->SetBody('How are you?');
 * $this->Mail_setHTML();
 * $this->Mail()->Send();
 * </pre>
 *
 * @package engine.modules
 * @since 1.0
 */
class Mail extends Module
{
    /**
     * Основной объект рассылбщика
     *
     * @var PHPMailer
     */
    protected $oMailer;
    /**
     * Настройки SMTP сервера для отправки писем
     *
     */
    /**
     * Хост smtp
     *
     * @var string
     */
    protected $sHost;
    /**
     * Порт smtp
     *
     * @var int
     */
    protected $iPort;
    /**
     * Логин smtp
     *
     * @var string
     */
    protected $sUsername;
    /**
     * Пароль smtp
     *
     * @var string
     */
    protected $sPassword;
    /**
     * Треубется или нет авторизация на smtp
     *
     * @var bool
     */
    protected $bSmtpAuth;
    /**
     * Префикс соединения к smtp - "", "ssl" или "tls"
     *
     * @var string
     */
    protected $sSmtpSecure;
    /**
     * Метод отправки почты
     *
     * @var string
     */
    protected $sMailerType;
    /**
     * Кодировка писем
     *
     * @var string
     */
    protected $sCharSet;
    /**
     * Делать или нет перенос строк в письме
     *
     * @var int
     */
    protected $iWordWrap = 0;

    /**
     * Мыло от кого отправляется вся почта
     *
     * @var string
     */
    protected $sFrom;
    /**
     * Имя от кого отправляется вся почта
     *
     * @var string
     */
    protected $sFromName;
    /**
     * Тема письма
     *
     * @var string
     */
    protected $sSubject = '';
    /**
     * Текст письма
     *
     * @var string
     */
    protected $sBody = '';
    /**
     * Тип (источник) письма, например comment_new или reminder_code
     *
     * @var string
     */
    protected $sKind = '';
    /**
     * Строка последней ошибки
     *
     * @var string
     */
    protected $sError;
    /**
     * HTML-режим письма
     *
     * @var bool
     */
    protected $bIsHtml = false;

    /**
     * Инициализация модуля
     *
     */
    public function Init()
    {
        /**
         * Настройки SMTP сервера для отправки писем
         */
        $this->sHost = Config::Get('sys.mail.smtp.host');
        $this->iPort = Config::Get('sys.mail.smtp.port');
        $this->sUsername = Config::Get('sys.mail.smtp.user');
        $this->sPassword = Config::Get('sys.mail.smtp.password');
        $this->bSmtpAuth = Config::Get('sys.mail.smtp.auth');
        $this->sSmtpSecure = Config::Get('sys.mail.smtp.secure');
        /**
         * Метод отправки почты
         */
        $this->sMailerType = Config::Get('sys.mail.type');
        /**
         * Кодировка писем
         */
        $this->sCharSet = Config::Get('sys.mail.charset');
        /**
         * Мыло от кого отправляется вся почта
         */
        $this->sFrom = Config::Get('sys.mail.from_email');
        /**
         * Имя от кого отправляется вся почта
         */
        $this->sFromName = Config::Get('sys.mail.from_name');

        /**
         * Создаём объект phpMailer и устанвливаем ему необходимые настройки
         */
        $this->oMailer = new PHPMailer();
        $this->oMailer->Host = $this->sHost;
        $this->oMailer->Port = $this->iPort;
        $this->oMailer->Username = $this->sUsername;
        $this->oMailer->Password = $this->sPassword;
        $this->oMailer->SMTPAuth = $this->bSmtpAuth;
        $this->oMailer->SMTPSecure = $this->sSmtpSecure;
        $this->oMailer->Mailer = $this->sMailerType;
        $this->oMailer->WordWrap = $this->iWordWrap;
        $this->oMailer->CharSet = $this->sCharSet;

        $this->oMailer->From = $this->sFrom;
        $this->oMailer->FromName = $this->sFromName;
        $this->oMailer->Timeout = max(1, (int)(Config::Get('sys.mail.smtp.timeout') ?: 10));
    }

    /**
     * Устанавливает тему сообщения
     *
     * @param string $sText Тема сообщения
     */
    public function SetSubject($sText)
    {
        $this->sSubject = $sText;
    }

    /**
     * Устанавливает текст сообщения
     *
     * @param string $sText Текст сообщения
     */
    public function SetBody($sText)
    {
        $this->sBody = $sText;
    }

    /**
     * Устанавливает тип (источник) письма
     *
     * @param string $sKind
     */
    public function SetKind($sKind)
    {
        $this->sKind = trim((string)$sKind);
    }

    /**
     * Добавляем новый адрес получателя
     *
     * @param string $sMail Емайл
     * @param string $sName Имя
     */
    public function AddAdress($sMail, $sName = null)
    {
        ob_start();
        $this->oMailer->AddAddress($sMail, $sName);
        $this->sError = ob_get_clean();
    }

    /**
     * Ставит письмо в очередь отправки.
     * Реальная SMTP-отправка выполняется только из крона через SendNow().
     *
     * @return bool
     */
    public function Send()
    {
        $aRecipients = $this->oMailer->getToAddresses();
        if (empty($aRecipients)) {
            return false;
        }
        $bResult = true;
        foreach ($aRecipients as $aRecipient) {
            $sMail = isset($aRecipient[0]) ? (string)$aRecipient[0] : '';
            $sName = isset($aRecipient[1]) ? (string)$aRecipient[1] : null;
            if (!$this->MailQueue()->Enqueue($sMail, $sName, $this->sSubject, $this->sBody, $this->bIsHtml, null, $this->sKind)) {
                $bResult = false;
            }
        }
        $this->sKind = '';
        return $bResult;
    }

    /**
     * Реальная отправка письма через PHPMailer (только для крона).
     *
     * @return bool
     */
    public function SendNow()
    {
        $this->oMailer->Subject = $this->sSubject;
        $this->oMailer->Body = $this->sBody;
        $this->oMailer->IsHTML($this->bIsHtml);
        $this->oMailer->SMTPDebug = (int)Config::Get('sys.mail.smtp.debug') ? 2 : 0;

        ob_start();
        $this->sError = '';
        try {
            $bResult = $this->oMailer->Send();
        } catch (\Throwable $e) {
            $bResult = false;
            $this->sError = $e->getMessage();
        }
        $sLog = ob_get_clean();
        if ($sLog !== '') {
            $this->sError = trim($this->sError . "\n" . $sLog);
        }
        if (!$bResult && trim($this->sError) === '' && !empty($this->oMailer->ErrorInfo)) {
            $this->sError = (string)$this->oMailer->ErrorInfo;
        }
        if (!$bResult) {
            $sLogDir = rtrim((string)Config::Get('path.root.server'), '/\\') . '/logs';
            if (is_dir($sLogDir) && is_writable($sLogDir)) {
                @file_put_contents(
                    $sLogDir . '/mail_' . date('Y-m-d_H-i-s') . '.txt',
                    $this->sError
                );
            }
        }
        return (bool)$bResult;
    }

    /**
     * Очищает все адреса получателей
     *
     */
    public function ClearAddresses()
    {
        $this->oMailer->ClearAddresses();
    }

    /**
     * Устанавливает единственный адрес получателя
     *
     * @param string $sMail Емайл
     * @param string $sName Имя
     * @throws \PHPMailer\PHPMailer\Exception
     */
    public function SetAdress($sMail, $sName = null)
    {
        $this->ClearAddresses();
        ob_start();
        $this->oMailer->AddAddress($sMail, $sName);
        $this->sError = ob_get_clean();
    }

    /**
     * Устанавливает режим отправки письма как HTML
     *
     */
    public function setHTML()
    {
        $this->bIsHtml = true;
        $this->oMailer->IsHTML(true);
    }

    /**
     * Устанавливает режим отправки письма как Text(Plain)
     *
     */
    public function setPlain()
    {
        $this->bIsHtml = false;
        $this->oMailer->IsHTML(false);
    }

    /**
     * Возвращает строку последней ошибки
     *
     * @return string
     */
    public function GetError()
    {
        return $this->sError;
    }
}

