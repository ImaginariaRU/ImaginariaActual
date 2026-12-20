<?php
namespace Imaginaria\Module\Topic\Entity;

use Imaginaria\Core\Engine;
use Imaginaria\Core\Entity;

/**
 * Объект сущности голосования в топике-опросе
 *
 * @package modules.topic
 * @since 1.0
 */
class TopicQuestionVote extends Entity
{
    /**
     * Возвращает ID топика
     *
     * @return int|null
     */
    public function getTopicId()
    {
        return $this->_getDataOne('topic_id');
    }

    /**
     * Возвращает ID проголосовавшего пользователя
     *
     * @return int|null
     */
    public function getVoterId()
    {
        return $this->_getDataOne('user_voter_id');
    }

    /**
     * Возвращает номер варианта
     *
     * @return int|null
     */
    public function getAnswer()
    {
        return $this->_getDataOne('answer');
    }

    /**
     * Устанавливает ID топика
     *
     * @param int $data
     */
    public function setTopicId($data)
    {
        $this->_aData['topic_id'] = $data;
    }

    /**
     * Устанавливает ID проголосовавшего пользователя
     *
     * @param int $data
     */
    public function setVoterId($data)
    {
        $this->_aData['user_voter_id'] = $data;
    }

    /**
     * Устанавливает номер варианта
     *
     * @param int $data
     */
    public function setAnswer($data)
    {
        $this->_aData['answer'] = $data;
    }
}
