<?php

namespace Imaginaria\Module\PluginSettings;

use Imaginaria\Cache\Cache;
use Imaginaria\Cache\CleanMode;
use Imaginaria\Core\Engine;
use Imaginaria\Core\Module;

/**
 * Versioned-хранилище настроек и веб-кодов.
 *
 * Значение читается из последней версии по (dt_insert, id).
 */
class PluginSettings extends Module
{
    /**
     * @var Mapper\PluginSettings
     */
    protected $oMapper;

    /** @var array<string, array<string, mixed>> */
    protected array $aLocalCache = array();

    public function Init()
    {
        $this->oMapper = Engine::GetMapper(__CLASS__);
    }

    public function GetAll(string $sPlugin): array
    {
        $sPlugin = trim($sPlugin);
        if ($sPlugin === '') {
            return array();
        }
        if (array_key_exists($sPlugin, $this->aLocalCache)) {
            return $this->aLocalCache[$sPlugin];
        }

        $sCacheKey = 'PluginSettings:' . $sPlugin;
        if (false === ($aValues = Cache::Get($sCacheKey))) {
            $aValues = array();
            foreach ($this->oMapper->GetLatestByPlugin($sPlugin) as $aRow) {
                $aValues[(string)$aRow['field']] = $this->DecodeValue($aRow);
            }
            Cache::Set(
                $aValues,
                $sCacheKey,
                array('plugin_settings', 'plugin_settings_' . $sPlugin),
                60 * 60 * 24 * 7
            );
        }
        $this->aLocalCache[$sPlugin] = is_array($aValues) ? $aValues : array();
        return $this->aLocalCache[$sPlugin];
    }

    public function Get(string $sPlugin, string $sField, $mDefault = null)
    {
        $aValues = $this->GetAll($sPlugin);
        return array_key_exists($sField, $aValues) ? $aValues[$sField] : $mDefault;
    }

    public function Set(string $sPlugin, string $sField, $mValue, $iEditor = null): bool
    {
        $sPlugin = trim($sPlugin);
        $sField = trim($sField);
        if ($sPlugin === '' || $sField === '') {
            return false;
        }

        $sSerialized = serialize($mValue);
        $sRaw = null;
        if (is_string($mValue)) {
            $sRaw = $mValue;
        } elseif ($mValue !== null) {
            $sJson = json_encode($mValue, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            if ($sJson !== false) {
                $sRaw = $sJson;
            }
        }

        $mResult = $this->oMapper->Insert($sPlugin, $sField, $sSerialized, $sRaw, $iEditor);
        if ($mResult === false) {
            return false;
        }

        unset($this->aLocalCache[$sPlugin]);
        $sCacheKey = 'PluginSettings:' . $sPlugin;
        Cache::Delete($sCacheKey);
        Cache::Clean(CleanMode::MATCHING_TAG, array('plugin_settings', 'plugin_settings_' . $sPlugin));
        return true;
    }

    protected function DecodeValue(array $aRow)
    {
        $mValue = null;
        $mSerialized = $aRow['serialized'] ?? null;
        if ($mSerialized !== null) {
            $mUnserialized = @unserialize((string)$mSerialized, array('allowed_classes' => false));
            if ($mUnserialized !== false || $mSerialized === serialize(false)) {
                $mValue = $mUnserialized;
            }
        }
        if ($mValue === null && array_key_exists('raw', $aRow) && $aRow['raw'] !== null) {
            $mValue = $aRow['raw'];
        }
        return $mValue;
    }
}
