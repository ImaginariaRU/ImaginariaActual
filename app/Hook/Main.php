<?php
namespace Imaginaria\Hook;

use Imaginaria\Core\Action;
use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Hook;
use Imaginaria\Core\Router;

/**
 * Регистрация основных хуков
 *
 * @package hooks
 * @since 1.0
 */
class Main extends Hook
{
    /**
     * Регистрируем хуки
     */
    public function RegisterHook()
    {
        $this->AddHook('init_action', 'InitAction', __CLASS__, 1000);
    }

    /**
     * Обработка хука инициализации экшенов
     */
    public function InitAction()
    {
        /**
         * Проверка на закрытый режим
         */
        $oUserCurrent = $this->User()->GetUserCurrent();
        if (!$oUserCurrent and Config::Get('general.close') and Router::GetAction() != 'registration' and Router::GetAction() != 'login') {
            Router::Action('login');
        }
        /**
         * Запуск обработки сборщика
         */
        $this->Ls()->SenderRun();
    }
}

