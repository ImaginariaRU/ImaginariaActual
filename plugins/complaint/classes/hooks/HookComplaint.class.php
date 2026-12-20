<?php

use Arris\AppLogger;
use Imaginaria\Message;

/*-------------------------------------------------------
*
*   CMS LiveStreet (1.x)
*   Plugin Complaint v1.0.0
*   Сделано руками @ Сергей Сарафанов (sersar)
*   ВК: vk.com/sersar | E-mail: sersar@ukr.net
*
---------------------------------------------------------
*/

class PluginComplaint_HookComplaint extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_admin_nav_items', 'InjectAdminNav');
        $this->AddHook('admin_plugin_section', 'AdminPluginSection');
        $this->AddHook('template_topic_show_info', 'TplTopicFooterComplaint');
        $this->AddHook('template_body_end', 'RenderComplaintModal');
    }

    /**
     * Выводим модальное окно жалобы в конце body на странице топика.
     * @return string
     */
    public function RenderComplaintModal()
    {
        if (Router::GetAction() != 'blog') {
            return '';
        }
        if (!$this->User()->GetUserCurrent()) {
            return '';
        }
        return $this->Viewer()->Fetch(Plugin::GetTemplatePath('complaint') . 'complaint_modal.tpl');
    }

    /**
     * Добавляем в новую админку ссылку на раздел жалоб.
     * @return string
     */
    public function InjectAdminNav()
    {
        return $this->Viewer()->Fetch(Plugin::GetTemplatePath('complaint') . 'admin_nav_item.tpl');
    }

    /**
     * Отображаем список жалоб в новой админке (/admin/complaints/).
     * @param array $aVars
     */
    public function AdminPluginSection($aVars)
    {
        if (($aVars['event'] ?? '') !== 'complaints') {
            return;
        }
        $oAction = $aVars['action'] ?? null;
        if (!$oAction || !method_exists($oAction, 'RegisterPluginAdminSection')) {
            return;
        }

        $iPage = max(1, (int)getRequest('page', 1, 'get'));
        $iPostPage = (int)getRequest('page', 0, 'post');
        if ($iPostPage > 0) {
            $iPage = max(1, $iPostPage);
        }

        if (isPost('action')) {
            $this->Security()->ValidateSendForm();
            $sAction = getRequestStr('action', '', 'post');
            $aIds = getRequest('ids', array(), 'post');
            if (!is_array($aIds)) {
                $aIds = array();
            }
            $aIds = array_values(array_unique(array_filter(array_map('intval', $aIds))));

            if (!$aIds) {
                $this->LogAdminAction('warning', 'admin.complaint.bulk.no_selection', array(
                    'action' => $sAction,
                ));
                Message::AddError('Не выбрано ни одной жалобы.', null, true);
            } else {
                if ($sAction === 'viewed') {
                    $iAffected = $this->PluginComplaint_Complaint_MarkComplaintsViewed($aIds);
                    $this->LogAdminAction('info', 'admin.complaint.bulk.viewed', array(
                        'action' => $sAction,
                        'complaint_ids' => $aIds,
                        'affected' => $iAffected,
                    ));
                    Message::AddNotice("Отмечено жалоб как учтённые: {$iAffected}.", null, true);
                } elseif ($sAction === 'delete_complaint') {
                    $iDeleted = 0;
                    foreach ($aIds as $iComplaintId) {
                        if ($this->PluginComplaint_Complaint_DeleteComplaint($iComplaintId)) {
                            $iDeleted++;
                        }
                    }
                    $this->LogAdminAction('info', 'admin.complaint.bulk.delete_complaint', array(
                        'action' => $sAction,
                        'complaint_ids' => $aIds,
                        'deleted' => $iDeleted,
                    ));
                    Message::AddNotice("Удалено жалоб: {$iDeleted}.", null, true);
                } elseif ($sAction === 'delete_topic') {
                    $iDeletedTopics = 0;
                    $iDeletedComplaints = 0;
                    $aProcessedTopics = array();
                    $aDeletedTopicIds = array();
                    $aDeletedComplaintIds = array();
                    foreach ($this->PluginComplaint_Complaint_GetComplaintsByIds($aIds) as $oComplaint) {
                        $iTopicId = (int)$oComplaint->getTopicId();
                        $oTopic = $iTopicId > 0 ? $this->Topic()->GetTopicById($iTopicId) : null;
                        if (!$oTopic) {
                            if ($this->PluginComplaint_Complaint_DeleteComplaint($oComplaint->getId())) {
                                $iDeletedComplaints++;
                                $aDeletedComplaintIds[] = (int)$oComplaint->getId();
                            }
                            continue;
                        }
                        if (isset($aProcessedTopics[$iTopicId])) {
                            continue;
                        }
                        $aProcessedTopics[$iTopicId] = true;
                        $this->Hook()->Run('topic_delete_before', array('oTopic' => $oTopic));
                        $bResult = $this->Topic()->DeleteTopic($oTopic);
                        $this->Hook()->Run('topic_delete_after', array('oTopic' => $oTopic));
                        if ($bResult) {
                            $iDeletedTopics++;
                            $aDeletedTopicIds[] = $iTopicId;
                        }
                    }
                    $this->LogAdminAction('info', 'admin.complaint.bulk.delete_topic', array(
                        'action' => $sAction,
                        'complaint_ids' => $aIds,
                        'deleted_topic_ids' => $aDeletedTopicIds,
                        'deleted_complaint_ids_without_topic' => $aDeletedComplaintIds,
                        'deleted_topics' => $iDeletedTopics,
                        'deleted_complaints_without_topic' => $iDeletedComplaints,
                    ));
                    Message::AddNotice(
                        "Удалено топиков: {$iDeletedTopics}. Удалено жалоб без топика: {$iDeletedComplaints}.",
                        null,
                        true
                    );
                } else {
                    $this->LogAdminAction('warning', 'admin.complaint.bulk.unknown_action', array(
                        'action' => $sAction,
                        'complaint_ids' => $aIds,
                    ));
                    Message::AddError('Неизвестное действие.', null, true);
                }
            }

            $sUrl = Router::GetPath('admin') . 'complaints/';
            if ($iPage > 1) {
                $sUrl .= '?page=' . $iPage;
            }
            Router::Location($sUrl);
        }

        $iPerPage = max(1, (int)(Config::Get('plugin.complaint.per_page') ?: 20));
        $aResult = $this->PluginComplaint_Complaint_GetComplaintsByFilter(array(), $iPage, $iPerPage);
        $aComplaints = is_array($aResult['collection'] ?? null) ? $aResult['collection'] : array();
        $iCount = (int)($aResult['count'] ?? 0);

        $oAction->AddAdminTemplateDir(Plugin::GetTemplatePath('complaint'));
        $oAction->RegisterPluginAdminSection(
            'complaints',
            'Жалобы',
            'admin_complaints.tpl',
            array(
                'aComplaints' => $aComplaints,
                'iCount' => $iCount,
                'iPage' => $iPage,
                'aPaging' => $oAction->MakePluginAdminPaging(
                    $iCount,
                    $iPage,
                    $iPerPage,
                    Router::GetPath('admin') . 'complaints/'
                ),
            )
        );
    }

    /**
     * Логирует административное действие в канал admin.
     */
    protected function LogAdminAction(string $sLevel, string $sEvent, array $aContext = array()): void
    {
        $oAdmin = $this->User()->GetUserCurrent();
        $aContext = array(
            'admin_id' => $oAdmin ? (int)$oAdmin->getId() : 0,
            'admin_login' => $oAdmin ? (string)$oAdmin->getLogin() : '',
        ) + $aContext;

        $oLogger = AppLogger::scope('admin');
        if ($sLevel === 'error') {
            $oLogger->error($sEvent, $aContext);
        } elseif ($sLevel === 'warning') {
            $oLogger->warning($sEvent, $aContext);
        } else {
            $oLogger->info($sEvent, $aContext);
        }
    }

    /**
     * Добавляем в футер топика кнопку
     * @param array $aVars
     * @return string
     */
    public function TplTopicFooterComplaint($aVars)
    {
        // Проверяем, что страница топика
        if (Router::GetAction() != 'blog') return '';

        $oTopic = $aVars['topic'];
        $oUserCurrent = $this->User()->GetUserCurrent();

        // Проверяем авторизован ли пользователь
        if ($oUserCurrent) {

            // Жаловаться на себя нельзя
            if ($oTopic->getUserId() == $oUserCurrent->getId()) {
                return '';
            }

            //  Проверка, разрешено ли подавать жалобу
            if (!$this->PluginComplaint_Complaint_CheckAbusingAvailable()) {
                return '';
            }

            // Проверяем была уже добавлена жалоба от данного пользователя?
            if ($this->PluginComplaint_Complaint_CheckComplaintByTarget($oTopic->getId(), $oUserCurrent->getId())) {
                return '';
            }

            //  Всё хорошо. Выводим.
            $this->Viewer()->Assign("oTopic", $oTopic);
            return $this->Viewer()->Fetch(Plugin::GetTemplatePath('complaint') . 'hook.topic.complaint.tpl');
        }
        return '';
    }
}
