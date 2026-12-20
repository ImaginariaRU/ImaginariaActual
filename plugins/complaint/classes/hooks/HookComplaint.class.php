<?php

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
