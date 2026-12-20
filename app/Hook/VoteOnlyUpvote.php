<?php

namespace Imaginaria\Hook;

use Imaginaria\Core\Hook;

/**
 * Скрывает кнопку минуса, когда включён режим module.vote.only_upvote
 * и текущему пользователю голос в минус запрещён.
 */
class VoteOnlyUpvote extends Hook
{
    public function RegisterHook()
    {
        $this->AddHook('template_html_head_end', 'HeadEnd', __CLASS__, 10);
    }

    public function HeadEnd()
    {
        $oUser = $this->User()->GetUserCurrent();
        if ($this->Vote()->IsDownvoteAllowed($oUser)) {
            return '';
        }
        return '<style>.vote-down { display: none !important; }</style>' . PHP_EOL;
    }
}
