<?php

class ACE_Config
{
    static function Init()
    {
        ACE_Config::CheckTmpDirs();
    }

    static protected function _getVal($sKey, $sPlugin = 'aceadminpanel')
    {
        return Config::Get('plugin.' . $sPlugin . '.' . $sKey);
    }

    static function CheckTmpDirs()
    {
        if (self::_getVal('tmp.path.use')) {
            $sTmpPath = ACE::FilePath(self::_getVal('tmp.path.root'));
            if (!$sTmpPath) $sTmpPath = Config::Get('sys.cache.dir');

            if (!is_dir($sTmpPath)) {
                $bOk = false;
                $sContent = 'Order Deny,Allow' . PHP_EOL . 'Deny from all';
                if (ACE::MakeDir($sTmpPath, 0777, true) AND file_put_contents($sTmpPath . '.htaccess', $sContent)) {
                    $bOk = chmod($sTmpPath . '.htaccess', 0644);
                }
            } else {
                $bOk = true;
            }
            if ($bOk) {
                self::_makeTmpDir($sTmpPath, 'tmp.dir.sys', 'sys.cache.dir');
                self::_makeTmpDir($sTmpPath, 'tmp.dir.tpl.compiled', 'path.smarty.compiled');
                self::_makeTmpDir($sTmpPath, 'tmp.dir.tpl.cache', 'path.smarty.cache');
                self::_makeTmpDir($sTmpPath, 'tmp.dir.log', 'sys.logs.path');
            }
        }
    }

    static protected function _makeTmpDir($sTmpPath, $sDirKey, $sConfigKey)
    {
        if ($sDir = self::_getVal($sDirKey)) {
            if (is_dir($sPath = $sTmpPath . '/' . $sDir) OR ACE::MakeDir($sPath, 0777, true)) {
                Config::Set($sConfigKey, $sPath);
                return true;
            }
        }
    }
}

// EOF
