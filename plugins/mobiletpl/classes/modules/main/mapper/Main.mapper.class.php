<?php

class PluginMobiletpl_ModuleMain_MapperMain extends Mapper
{


    public function IncTopicCountRead($iId)
    {
        $table = Config::Get('db.table.topic');

        $sql = "update {$table} SET topic_count_read=topic_count_read+1 WHERE topic_id = ?d ";
        return $aRow = $this->oDb->query($sql, $iId);
    }
}