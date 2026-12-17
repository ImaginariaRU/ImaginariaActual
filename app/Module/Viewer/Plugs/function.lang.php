<?php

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
 * Плагин для смарти: выводит текстовку по ключу.
 *
 *   {lang key='adm_title'}
 *   {lang key=$sConfigKey}
 *   {lang key='adm_blog_del_confirm' blog=$sBlogTitle}
 *
 * @param   array $aParams
 * @param   Smarty $oSmarty
 * @return  string
 */
function smarty_function_lang($aParams, &$oSmarty)
{
    if (empty($aParams['key'])) {
        trigger_error("lang: missing 'key' parameter", E_USER_WARNING);
        return '';
    }

    $sKey = $aParams['key'];
    $aReplace = $aParams;
    unset($aReplace['key'], $aReplace['assign']);

    $sText = Lang::find($sKey, $aReplace);

    if (!empty($aParams['assign'])) {
        $oSmarty->assign($aParams['assign'], $sText);
        return '';
    }

    return $sText;
}
