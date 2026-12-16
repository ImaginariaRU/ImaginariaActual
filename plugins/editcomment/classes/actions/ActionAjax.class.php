<?php

use Imaginaria\Lang;
/*-------------------------------------------------------
*
*   kEditComment.
*   Copyright © 2012 Alexei Lukin
*
*--------------------------------------------------------
*
*   Official site: http://kerbystudio.ru
*   Contact e-mail: kerby@kerbystudio.ru
*
---------------------------------------------------------
*/

class PluginEditcomment_ActionAjax extends PluginEditcomment_Inherit_ActionAjax
{

    protected function RegisterEvent()
    {
        $this->AddEvent('editcomment-gethistory', 'EventGetHistory');
        $this->AddEvent('editcomment-getsource', 'EventGetSource');
        $this->AddEvent('editcomment-edit', 'EventEdit');
        parent::RegisterEvent();
    }

    protected function EventGetHistory()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');

        if (!$this->oUserCurrent) {
            $this->Message()->AddErrorSingle(Lang::get('not_access'));
            return;
        }

        $oComment = $this->Comment_GetCommentById(getRequest('reply'));

        if (!$oComment) {
            $this->Message()->AddErrorSingle(Lang::get('not_access'));
            return;
        }

        $sCheckResult = $this->ACL_UserCanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX);
        if ($sCheckResult !== true) {
            $this->Message()->AddErrorSingle($sCheckResult);
            return;
        }

        $aData = $this->PluginEditcomment_Editcomment_GetDataItemsByCommentId($oComment->getId(), array('#order' => array('date_add' => 'desc')));

        foreach ($aData as $oData)
            $oData->setText($this->Text_Parser($oData->getCommentTextSource()));

        $oViewerLocal = $this->Viewer()->GetLocalViewer();
        $oViewerLocal->Assign('aHistory', $aData);
        $this->Viewer()->AssignAjax('sContent', $oViewerLocal->Fetch($this->PluginEditcomment_Editcomment_GetTemplateFilePath(__CLASS__, 'history.tpl')));
    }

    protected function EventGetSource()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');

        if (!$this->oUserCurrent) {
            $this->Message()->AddErrorSingle(Lang::get('not_access'));
            return;
        }

        $oComment = $this->Comment_GetCommentById(getRequest('idComment'));

        if (!$oComment) {
            $this->Message()->AddErrorSingle(Lang::get('not_access'));
            return;
        }

        $sCheckResult = $this->ACL_UserCanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX);
        if ($sCheckResult !== true) {
            $this->Message()->AddErrorSingle($sCheckResult);
            return;
        }

        $oEditData = $this->PluginEditcomment_Editcomment_GetLastEditData($oComment->getId());

        if ($oEditData)
            $sCommentSource = $oEditData->getCommentTextSource();
        else
            if (!Config::Get('view.tinymce'))
                $sCommentSource = str_replace(array("<br>", "<br/>"), array(""), $oComment->getText());
            else
                $sCommentSource = $oComment->getText();

        $this->Viewer()->AssignAjax('sCommentSource', $sCommentSource);
        $this->Viewer()->AssignAjax('bHasHistory', !is_null($oEditData));
    }

    protected function EventEdit()
    {
        /**
         * Устанавливаем формат Ajax ответа
         */
        $this->Viewer()->SetResponseAjax('json');

        if (!$this->oUserCurrent) {
            $this->Message()->AddErrorSingle(Lang::get('not_access'));
            return;
        }

        $oComment = $this->Comment_GetCommentById(getRequest('reply'));

        if (!$oComment) {
            $this->Message()->AddErrorSingle(Lang::get('not_access'));
            return;
        }

        $sCheckResult = $this->ACL_UserCanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX);
        if ($sCheckResult !== true) {
            $this->Message()->AddErrorSingle($sCheckResult);
            return;
        }

        $sText = $this->Text_Parser(getRequest('comment_text'));

        if (mb_strlen($sText, 'utf-8') > Config::Get('plugin.editcomment.max_comment_length')) {
            $this->Message()->AddErrorSingle(Lang::get('plugin.editcomment.err_max_comment_length', array('maxlength' => Config::Get('plugin.editcomment.max_comment_length'))));
            return;
        }

        $sDE = date("Y-m-d H:i:s");

        $oOldData = $this->PluginEditcomment_Editcomment_GetLastEditData($oComment->getId());

        if ($oOldData && $oOldData->getCommentTextSource() == getRequest('comment_text')) {
            $this->Message()->AddNoticeSingle(Lang::get('plugin.editcomment.notice_nothing_changed'));
            $this->Viewer()->AssignAjax('bEdited', false);
        } else {
            if (Config::Get('plugin.editcomment.change_online'))
                $oComment->setDate($sDE);
            $oComment->setEditCount($oComment->getEditCount() + 1);
            $oComment->setEditDate($sDE);
            $oViewerLocal = $this->Viewer()->GetLocalViewer();
            $oViewerLocal->Assign('oComment', $oComment);
            $oViewerLocal->Assign('oUserCurrent', $this->oUserCurrent);

            if (Config::Get('plugin.editcomment.add_edit_date'))
                $oComment->setText($sText . $oViewerLocal->Fetch($this->PluginEditcomment_Editcomment_GetTemplateFilePath(__CLASS__, 'inject_comment_edited.tpl')));
            else
                $oComment->setText($sText);
            $oComment->setTextHash(md5($sText));

            if ($this->Comment_UpdateComment($oComment)) {
                if (Config::Get('plugin.editcomment.change_online')) {
                    $oCommentOnline = Engine::GetEntity('Comment_CommentOnline');
                    $oCommentOnline->setTargetId($oComment->getTargetId());
                    $oCommentOnline->setTargetType($oComment->getTargetType());
                    $oCommentOnline->setTargetParentId($oComment->getTargetParentId());
                    $oCommentOnline->setCommentId($oComment->getId());

                    $this->Comment_AddCommentOnline($oCommentOnline);
                }

                $this->oUserCurrent->setDateCommentLast($sDE);
                $this->User_Update($this->oUserCurrent);

                $oData = Engine::GetEntity('PluginEditcomment_ModuleEditcomment_EntityData');
                $oData->setCommentTextSource(getRequest('comment_text'));
                $oData->setCommentId($oComment->getId());
                $oData->setUserId($this->oUserCurrent->getId());
                $oData->setDateAdd($sDE);

                if (!$oData->save()) {
                    $this->Message()->AddErrorSingle(Lang::get('error'));
                    return;
                } elseif (Config::Get('plugin.editcomment.max_history_depth') > 0) {
                    $aTemp = $this->PluginEditcomment_Editcomment_GetDataItemsByFilter(array('comment_id' => $oComment->getId(), '#page' => array(1, 0)));
                    if ($aTemp['count'] > Config::Get('plugin.editcomment.max_history_depth')) {
                        $aOldData = $this->PluginEditcomment_Editcomment_GetDataItemsByFilter(array('comment_id' => $oComment->getId(), '#order' => array('date_add' => 'asc'), '#limit' => array(0, $aTemp['count'] - Config::Get('plugin.editcomment.max_history_depth'))));
                        foreach ($aOldData as $oOldData)
                            $oOldData->delete();
                    }
                }

                $this->Viewer()->AssignAjax('bEdited', true);
                $this->Viewer()->AssignAjax('bCanEditMore', $this->ACL_UserCanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX) === true);
                $this->Viewer()->AssignAjax('sCommentText', $oComment->getText());
            } else
                $this->Message()->AddErrorSingle(Lang::get('error'));
        }
        $this->Viewer()->AssignAjax('bCanEditMore', $this->ACL_UserCanEditComment($this->oUserCurrent, $oComment, PHP_INT_MAX) === true);
    }
}

