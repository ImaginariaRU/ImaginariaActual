<?php

use Imaginaria\Lang;

/**
 * Загружает список языковых текстовок в шаблон
 *
 * @param array $params
 * @param object $smarty
 * @return mixed
 */
function smarty_function_lang_load($params, &$smarty)
{

    if (!array_key_exists('name', $params)) {
        trigger_error("lang_load: missing 'name' parameter", E_USER_WARNING);
        return '';
    }

    $aLangName = explode(',', $params['name']);

    $aLangMsg = array();
    foreach ($aLangName as $sName) {
        $aLangMsg[$sName] = Lang::get(trim($sName), array(), false);
    }

    if (!isset($params['json']) or $params['json'] !== false) {
        $aLangMsg = json_encode($aLangMsg);
    }

    if (!empty($params['assign'])) {
        $smarty->assign($params['assign'], $aLangMsg);
    } else {
        return $aLangMsg;
    }
}

