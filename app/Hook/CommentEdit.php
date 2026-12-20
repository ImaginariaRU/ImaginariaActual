<?php

namespace Imaginaria\Hook;

use Imaginaria\Core\Hook;

/**
 * Редактирование комментариев и история правок: ссылка в меню комментария
 * и модальное окно истории.
 */
class CommentEdit extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_comment_action', 'EditLink', __CLASS__, 10);
        $this->AddHook('template_body_end', 'HistoryModal', __CLASS__, 10);
    }

    public function EditLink($aParam)
    {
        if (!$this->Comment()->GetEditConfig('enabled', true)) {
            return '';
        }
        $oComment = $aParam['comment'] ?? null;
        $oUser = $this->User()->GetUserCurrent();
        if (!$oComment || !$oUser || $oComment->getDelete()) {
            return '';
        }
        $iMask = (int)$this->Comment()->GetEditConfig('template_check_edit_rights', 1);
        if ($this->ACL()->CanEditComment($oUser, $oComment, $iMask) !== true) {
            return '';
        }

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('iCommentId', (int)$oComment->getId());
        $oViewer->Assign('iTargetId', (int)$oComment->getTargetId());
        $oViewer->Assign('sTargetType', (string)$oComment->getTargetType());
        return $oViewer->Fetch('core/comment_edit_link.tpl');
    }

    public function HistoryModal()
    {
        if (!$this->Comment()->GetEditConfig('enabled', true)) {
            return '';
        }
        $oUser = $this->User()->GetUserCurrent();
        if (!$oUser) {
            return '';
        }
        $iShow = (int)$this->Comment()->GetEditConfig('show_history_button', 1);
        $aEditors = array_map('intval', (array)$this->Comment()->GetEditConfig('comment_editors', array()));
        $bShowHistory = ($iShow === 1)
            || ($iShow !== 0 && $oUser->isAdministrator())
            || ($iShow === 2 && in_array((int)$oUser->getId(), $aEditors, true));

        $oViewer = $this->Viewer()->GetLocalViewer();
        $oViewer->Assign('bCommentEditShowHistory', $bShowHistory);
        $oViewer->Assign('bCommentEditShowCancel', (bool)$this->Comment()->GetEditConfig('show_cancel_button', true));
        return $oViewer->Fetch('core/comment_edit_history_modal.tpl');
    }
}
