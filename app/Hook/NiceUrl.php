<?php

namespace Imaginaria\Hook;

use Imaginaria\Config;
use Imaginaria\Core\Hook;
use Imaginaria\Core\Router;
use Imaginaria\Module\Topic\Slug;

class NiceUrl extends Hook
{
    protected $bNeedRedirect = false;

    public function RegisterHook()
    {
        $this->AddHook('init_action', 'InitAction', __CLASS__, (int)Slug::Get('hook_priority.init_action', 1));
    }

    public function InitAction()
    {
        /**
         * Подхватываем обработку URL вида /title_topic.html
         */
        if (Router::GetAction() == 'error') {
            $sEvent = $sActionReal = Router::GetActionEvent();

            $aParamsNew = $aParamsReal = Router::GetParams();
            $sEventReal = array_shift($aParamsReal);
            $aParamsNew = array_pad($aParamsNew, -(count($aParamsNew) + 1), $sEvent);
            $sUrlRequest = implode('/', $aParamsNew);

            if (preg_match(Slug::Get('url_preg'), $sUrlRequest, $aMatch)) {
                /**
                 * Проверяем корректность
                 */
                $sUrlEscape = preg_quote(Slug::Get('url', '/%blog%/%title%'));

                $bError = true;
                $aRule = array();
                $aRuleRequire = array();
                if (preg_match_all('#%(\w+)%#', $sUrlEscape, $aMatch2)) {
                    foreach ($aMatch2[1] as $k => $sFind) {
                        if (in_array($sFind, array('id', 'title'))) {
                            if (isset($aMatch[$k + 1])) {
                                $aRuleRequire[$sFind] = $aMatch[$k + 1];
                            }
                            $bError = false;
                        }
                        $aRule[$k + 1] = $sFind;
                    }
                }
                if ($bError) {
                    Router::Action($sActionReal, $sEventReal, $aParamsReal);
                    return;
                }

                /**
                 * Получаем топик
                 */
                $oTopic = null;
                if (isset($aRuleRequire['id'])) {
                    $oTopic = $this->Topic()->GetTopicById($aRuleRequire['id']);
                } elseif (isset($aRuleRequire['title'])) {
                    $oTopic = $this->Topic()->GetTopicByTitleLat($aRuleRequire['title']);
                }
                if (!$oTopic) {
                    Router::Action($sActionReal, $sEventReal, $aParamsReal);
                    return;
                }

                $sUrlForRedirect = Slug::Get('url', '/%blog%/%title%') . Slug::Get('url_postfix', '.html');
                $this->bNeedRedirect = false;
                foreach ($aMatch as $k => $v) {
                    if ($k > 0) {
                        $this->CheckRule($aRule[$k], $v, $oTopic);
                        $sUrlForRedirect = str_replace('%' . $aRule[$k] . '%', $v, $sUrlForRedirect);
                    }
                }

                /**
                 * Редирект на правльный URL
                 */
                if ($this->bNeedRedirect) {
                    Router::Location(Config::Get('path.root.web') . $sUrlForRedirect);
                }

                $sActionRewrite = 'blog';
                /**
                 * Прогружаем блоки
                 */
                $this->AddBlocks();

                if ($oTopic->getBlog()->getType() == 'personal') {
                    Router::Action($sActionRewrite, $oTopic->getId() . '.html', array());
                } else {
                    Router::Action($sActionRewrite, $oTopic->getBlog()->getUrl(), array($oTopic->getId() . '.html'));
                }
            }
        }
    }

    protected function CheckRule($sRule, &$sValue, $oTopic)
    {
        $ts_topic_add = strtotime($oTopic->GetDateAdd());

        switch ($sRule) {
            case 'year':
                if ($sValue == date("Y", $ts_topic_add)) {
                    return true;
                } else {
                    $sValue = date("Y", $ts_topic_add);
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'month':
                if ($sValue == date("m", $ts_topic_add)) {
                    return true;
                } else {
                    $sValue = date("m", $ts_topic_add);
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'day':
                if ($sValue == date("d", $ts_topic_add)) {
                    return true;
                } else {
                    $sValue = date("d", $ts_topic_add);
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'hour':
                if ($sValue == date("H", $ts_topic_add)) {
                    return true;
                } else {
                    $sValue = date("H", $ts_topic_add);
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'minute':
                if ($sValue == date("i", $ts_topic_add)) {
                    return true;
                } else {
                    $sValue = date("i", $ts_topic_add);
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'second':
                if ($sValue == date("s", $ts_topic_add)) {
                    return true;
                } else {
                    $sValue = date("s", $ts_topic_add);
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'login':
                if ($sValue == $oTopic->GetUser()->getLogin()) {
                    return true;
                } else {
                    $sValue = $oTopic->GetUser()->getLogin();
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'blog':
                $sBlogUrl = $oTopic->GetBlog()->getUrl();
                if ($oTopic->GetBlog()->getType() == 'personal') {
                    $sBlogUrl = Slug::Get('url_personal_blog', 'p');
                    // проверка на логин
                    if ($sBlogUrl == '%login%') {
                        $sBlogUrl = $oTopic->GetUser()->getLogin();
                    }
                }

                if ($sValue == $sBlogUrl) {
                    return true;
                } else {
                    $sValue = $sBlogUrl;
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'id':
                if ($sValue == $oTopic->GetId()) {
                    return true;
                } else {
                    $sValue = $oTopic->GetId();
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            case 'title':
                if ($sValue == $oTopic->GetTitleLat()) {
                    return true;
                } else {
                    $sValue = $oTopic->GetTitleLat();
                    $this->bNeedRedirect = true;
                    return false;
                }
                break;

            default:
                break;
        }
        return true;
    }

    protected function AddBlocks()
    {
        $aBlocks = Slug::Get('topic_blocks');
        if ($aBlocks) {
            foreach ($aBlocks as $aBlock) {
                $this->Viewer()->AddBlock($aBlock['group'], $aBlock['name'], $aBlock['params'], $aBlock['priority']);
            }
        }
    }
}
