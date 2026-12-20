<?php

namespace Imaginaria\Module\Comment\Entity;

use Imaginaria\Core\Entity;

/**
 * Запись истории редактирования комментария.
 */
class CommentEdit extends Entity
{
    public function getId()
    {
        return $this->_getDataOne('id');
    }

    public function getCommentId()
    {
        return $this->_getDataOne('comment_id');
    }

    public function getUserId()
    {
        return $this->_getDataOne('user_id');
    }

    public function getDateAdd()
    {
        return $this->_getDataOne('date_add');
    }

    public function getCommentTextSource()
    {
        return $this->_getDataOne('comment_text_source');
    }

    public function getText()
    {
        $sText = $this->_getDataOne('text');
        return $sText !== null ? $sText : $this->getCommentTextSource();
    }

    public function setId($data)
    {
        $this->_aData['id'] = $data;
    }

    public function setCommentId($data)
    {
        $this->_aData['comment_id'] = $data;
    }

    public function setUserId($data)
    {
        $this->_aData['user_id'] = $data;
    }

    public function setDateAdd($data)
    {
        $this->_aData['date_add'] = $data;
    }

    public function setCommentTextSource($data)
    {
        $this->_aData['comment_text_source'] = $data;
    }

    public function setText($data)
    {
        $this->_aData['text'] = $data;
    }
}
