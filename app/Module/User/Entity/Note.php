<?php

namespace Imaginaria\Module\User\Entity;

use Imaginaria\Config;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Entity;

use Imaginaria\Lang;
/*-------------------------------------------------------
*
*   LiveStreet Engine Social Networking
*   Copyright © 2008 Mzhelskiy Maxim
*
*--------------------------------------------------------
*
*   Official site: www.livestreet.ru
*   Contact e-mail: rus.engine@gmail.com
*
*   GNU General Public License, version 2:
*   http://www.gnu.org/licenses/old-licenses/gpl-2.0.html
*
---------------------------------------------------------
*/

/**
 * Сущность заметки о пользователе
 *
 * @package modules.user
 * @since 1.0
 */
class Note extends Entity
{
    /**
     * Определяем правила валидации
     *
     * @var array
     */
    protected $aValidateRules = array(
        array('target_user_id', 'target'),
    );

    /**
     * Инициализация
     */
    public function Init()
    {
        parent::Init();
        $this->aValidateRules[] = array('text', 'string', 'max' => Config::Get('module.user.usernote_text_max'), 'min' => 1, 'allowEmpty' => false);
    }

    /**
     * Валидация пользователя
     *
     * @param string $sValue Значение
     * @param array $aParams Параметры
     * @return bool
     */
    public function ValidateTarget($sValue, $aParams)
    {
        if ($oUserTarget = $this->User()->GetUserById($sValue) and $this->getUserId() != $oUserTarget->getId()) {
            return true;
        }
        return Lang::get('user_note_target_error');
    }
}
