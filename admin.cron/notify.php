<?php

require_once __DIR__ . "/../config/loader.php";
require_once __DIR__ . "/../engine/classes/Cron.class.php";

class NotifyCron extends Cron
{
    /**
     * Выбираем пул заданий и рассылаем по ним e-mail
     */
    public function Client()
    {
        $aNotifyTasks = $this->Notify()->GetTasksDelayed(Config::Get('module.notify.per_process'));

        if (empty($aNotifyTasks)) {
            $this->Log("No tasks are found.");
            return;
        }
        /**
         * Последовательно загружаем задания на публикацию
         */
        $aArrayId = array();
        foreach ($aNotifyTasks as $oTask) {
            $this->Notify()->SendTask($oTask);
            $aArrayId[] = $oTask->getTaskId();
        }
        $this->Log("Send notify: " . count($aArrayId));
        /**
         * Удаляем отработанные задания
         */
        $this->Notify()->DeleteTaskByArrayId($aArrayId);
    }
}

$sLockFilePath = rtrim(Config::Get('sys.cache.dir'), '/\\') . DIRECTORY_SEPARATOR . 'notify.lock';

/**
 * Создаем объект крон-процесса,
 * передавая параметром путь к лок-файлу
 */
$app = new NotifyCron($sLockFilePath);
print $app->Exec();