<?php

namespace Imaginaria\Module\PluginSettings\Mapper;

use Imaginaria\Config;
use Imaginaria\Core\Mapper;

/**
 * Маппер versioned-хранилища настроек плагинов/веб-кодов.
 */
class PluginSettings extends Mapper
{
    public function GetLatestByPlugin(string $sPlugin): array
    {
        $sTable = Config::Get('db.table.plugins_settings');
        $sql = "SELECT ps.field, ps.serialized, ps.raw, ps.id_editor, ps.dt_insert
                FROM {$sTable} ps
                WHERE ps.plugin = ?
                  AND NOT EXISTS (
                      SELECT 1
                      FROM {$sTable} ps2
                      WHERE ps2.plugin = ps.plugin
                        AND ps2.field = ps.field
                        AND (
                            ps2.dt_insert > ps.dt_insert
                            OR (ps2.dt_insert = ps.dt_insert AND ps2.id > ps.id)
                        )
                  )";
        $aRows = $this->oDb->select($sql, $sPlugin);
        return is_array($aRows) ? $aRows : array();
    }

    public function Insert(string $sPlugin, string $sField, ?string $sSerialized, ?string $sRaw, $iEditor = null)
    {
        $sTable = Config::Get('db.table.plugins_settings');
        $sql = "INSERT INTO {$sTable} (plugin, field, serialized, raw, id_editor)
                VALUES (?, ?, ?, ?, ?)";
        $iEditorValue = $iEditor !== null && $iEditor !== '' ? (int)$iEditor : null;
        return $this->oDb->query($sql, $sPlugin, $sField, $sSerialized, $sRaw, $iEditorValue);
    }
}
