<?php

namespace Imaginaria\Module\Validate\Entity;

use Imaginaria\Core\Engine;
use Imaginaria\Module\Validate\Entity\Validator as ModuleValidate_EntityValidator;

use Imaginaria\Lang;

/**
 * Валидатор каптчи (число с картинки)
 *
 * @package engine.modules.validate
 * @since 1.0
 */
class ValidatorCaptcha extends ModuleValidate_EntityValidator
{
    /**
     * Допускать или нет пустое значение
     *
     * @var bool
     */
    public $allowEmpty = false;

    /**
     * Запуск валидации
     *
     * @param mixed $sValue Данные для валидации
     *
     * @return bool|string
     */
    public function validate($sValue)
    {
        if (is_array($sValue)) {
            return $this->getMessage(Lang::get('validate_captcha_not_valid', null, false), 'msg');
        }
        if ($this->allowEmpty && $this->isEmpty($sValue)) {
            return true;
        }

        if (!isset($_SESSION['captcha_keystring']) or $_SESSION['captcha_keystring'] != strtolower($sValue)) {
            return $this->getMessage(Lang::get('validate_captcha_not_valid', null, false), 'msg');
        }
        return true;
    }
}
