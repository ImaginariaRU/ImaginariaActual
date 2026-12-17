<?php

declare(strict_types=1);

namespace Imaginaria;

/**
 * Системные сообщения пользователю (ранее ModuleMessage):
 * ошибки и уведомления, в том числе отложенные через сессию.
 */
final class Message
{
    /**
     * Массив сообщений со статусом ОШИБКА
     *
     * @var array
     */
    private static array $aMsgError = array();

    /**
     * Массив сообщений со статусом СООБЩЕНИЕ
     *
     * @var array
     */
    private static array $aMsgNotice = array();

    /**
     * Массив сообщений, которые будут показаны на СЛЕДУЮЩЕЙ странице
     *
     * @var array
     */
    private static array $aMsgNoticeSession = array();

    /**
     * Массив ошибок, которые будут показаны на СЛЕДУЮЩЕЙ странице
     *
     * @var array
     */
    private static array $aMsgErrorSession = array();

    private function __construct()
    {
    }

    /**
     * Инициализация: забираем сообщения из сессии.
     * Вызывается из Engine::Init() после инициализации модуля Session.
     */
    public static function init(): void
    {
        $oSession = \Engine::getInstance()->GetModuleObject('Session');

        $aNoticeSession = $oSession->Get('message_notice_session');
        if (is_array($aNoticeSession) && count($aNoticeSession)) {
            self::$aMsgNotice = $aNoticeSession;
        }
        $aErrorSession = $oSession->Get('message_error_session');
        if (is_array($aErrorSession) && count($aErrorSession)) {
            self::$aMsgError = $aErrorSession;
        }
    }

    /**
     * Завершение работы: сохраняем сессионные сообщения и передаём списки в Smarty.
     * Вызывается из Engine::Shutdown().
     */
    public static function shutdown(): void
    {
        $oEngine = \Engine::getInstance();
        $oSession = $oEngine->GetModuleObject('Session');

        $oSession->Set('message_notice_session', self::GetNoticeSession());
        $oSession->Set('message_error_session', self::GetErrorSession());

        $oViewer = $oEngine->GetModuleObject('Viewer');
        $oViewer->Assign('aMsgError', self::GetError());
        $oViewer->Assign('aMsgNotice', self::GetNotice());
    }

    /**
     * Добавляет новое сообщение об ошибке
     *
     * @param string $sMsg        Сообщение
     * @param string $sTitle      Заголовок
     * @param bool   $bUseSession Показать сообщение при следующем обращении к сайту
     */
    public static function AddError($sMsg, $sTitle = null, $bUseSession = false): void
    {
        if (!$bUseSession) {
            self::$aMsgError[] = array('msg' => $sMsg, 'title' => $sTitle);
        } else {
            self::$aMsgErrorSession[] = array('msg' => $sMsg, 'title' => $sTitle);
        }
    }

    /**
     * Создаёт единственное сообщение об ошибке (очищает все предыдущие)
     *
     * @param string $sMsg
     * @param string $sTitle
     * @param bool   $bUseSession
     */
    public static function AddErrorSingle($sMsg, $sTitle = null, $bUseSession = false): void
    {
        self::ClearError();
        self::AddError($sMsg, $sTitle, $bUseSession);
    }

    /**
     * Добавляет новое сообщение
     *
     * @param string $sMsg
     * @param string $sTitle
     * @param bool   $bUseSession
     */
    public static function AddNotice($sMsg, $sTitle = null, $bUseSession = false): void
    {
        if (!$bUseSession) {
            self::$aMsgNotice[] = array('msg' => $sMsg, 'title' => $sTitle);
        } else {
            self::$aMsgNoticeSession[] = array('msg' => $sMsg, 'title' => $sTitle);
        }
    }

    /**
     * Создаёт единственное сообщение, удаляя предыдущие
     *
     * @param string $sMsg
     * @param string $sTitle
     * @param bool   $bUseSession
     */
    public static function AddNoticeSingle($sMsg, $sTitle = null, $bUseSession = false): void
    {
        self::ClearNotice();
        self::AddNotice($sMsg, $sTitle, $bUseSession);
    }

    /**
     * Очищает стек сообщений
     */
    public static function ClearNotice(): void
    {
        self::$aMsgNotice = array();
        self::$aMsgNoticeSession = array();
    }

    /**
     * Очищает стек ошибок
     */
    public static function ClearError(): void
    {
        self::$aMsgError = array();
        self::$aMsgErrorSession = array();
    }

    /**
     * Получает список сообщений об ошибке
     *
     * @return array
     */
    public static function GetError(): array
    {
        return self::$aMsgError;
    }

    /**
     * Получает список сообщений
     *
     * @return array
     */
    public static function GetNotice(): array
    {
        return self::$aMsgNotice;
    }

    /**
     * Возвращает список сообщений, которые необходимо поместить в сессию
     *
     * @return array
     */
    public static function GetNoticeSession(): array
    {
        return self::$aMsgNoticeSession;
    }

    /**
     * Возвращает список ошибок, которые необходимо поместить в сессию
     *
     * @return array
     */
    public static function GetErrorSession(): array
    {
        return self::$aMsgErrorSession;
    }
}
