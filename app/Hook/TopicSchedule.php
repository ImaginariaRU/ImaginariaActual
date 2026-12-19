<?php

namespace Imaginaria\Hook;

use Imaginaria\Config;
use Imaginaria\Core\Hook;
use Imaginaria\Core\Router;
use Imaginaria\Lang;

/**
 * Интерфейс отложенной публикации топиков:
 * поле даты в форме и уведомление на странице запланированного топика.
 */
class TopicSchedule extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_topic_schedule_form', 'ScheduleForm', __CLASS__, 10);
        $this->AddHook('template_topic_scheduled_notice', 'ScheduledNotice', __CLASS__, 10);
    }

    public function ScheduleForm()
    {
        $sAction = strtolower((string)Router::GetActionEvent());
        if (!in_array($sAction, array('add', 'edit'), true)) {
            return '';
        }

        $bEnabled = (bool)getRequest('topic_schedule_publish', '', 'post');
        $sScheduleAt = getRequestStr('topic_schedule_at', '', 'post');

        if ($sAction === 'edit') {
            $iTopicId = (int)Router::GetParam(0);
            $oTopic = $this->Topic()->GetTopicById($iTopicId);
            if (!$oTopic || (int)$oTopic->getPublish() === 1) {
                return '';
            }
            if (!isPost('security_ls_key')) {
                $bEnabled = false;
                $sScheduleAt = '';
                $sScheduled = $this->Topic()->GetScheduledPublishAt($iTopicId);
                if ($sScheduled) {
                    $bEnabled = true;
                    $sScheduleAt = $sScheduled;
                }
            }
        }

        $sScheduleAtInput = '';
        if ($sScheduleAt !== '') {
            $iTimestamp = strtotime(str_replace('T', ' ', $sScheduleAt));
            if ($iTimestamp) {
                $sScheduleAtInput = date('Y-m-d\TH:i', $iTimestamp);
            }
        }

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('bScheduleEnabled', $bEnabled);
        $oViewer->Assign('sScheduleAt', $sScheduleAtInput);
        $oViewer->Assign('sScheduleMin', date('Y-m-d\TH:i'));
        $oViewer->Assign('sScheduleNow', date('Y-m-d H:i'));
        $bStandalone = (bool)Config::Get('editor.wysiwyg.enabled')
            && in_array((string)Config::Get('editor.wysiwyg.editor'), array('medium', 'tinymce'), true);
        return $oViewer->Fetch($bStandalone ? 'editor/schedule.form.tpl' : 'topic_schedule.form.tpl');
    }

    public function ScheduledNotice($aParams)
    {
        $oTopic = $aParams['topic'] ?? null;
        if (!$oTopic) {
            return '';
        }
        $oUserCurrent = $this->User()->GetUserCurrent();
        if (!$oUserCurrent
            || ((int)$oUserCurrent->getId() !== (int)$oTopic->getUserId() && !$oUserCurrent->isAdministrator())) {
            return '';
        }
        $sScheduled = $this->Topic()->GetScheduledPublishAt($oTopic->getId());
        if (!$sScheduled) {
            return '';
        }

        $sText = Lang::get('topic_scheduled_notice', array(
            'date' => htmlspecialchars($sScheduled, ENT_QUOTES, 'UTF-8'),
        ));
        $sUrl = Router::GetPath('topic') . 'scheduled/';

        return '<div class="topic-scheduled-notice" style="margin: 0 0 15px; padding: 10px 12px; border: 1px solid #d9c27a; background: #fff8df;">'
            . $sText
            . ' <a href="' . htmlspecialchars($sUrl, ENT_QUOTES, 'UTF-8') . '">'
            . htmlspecialchars(Lang::get('topic_menu_scheduled'), ENT_QUOTES, 'UTF-8')
            . '</a></div>';
    }
}
