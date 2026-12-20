<?php

namespace Imaginaria\Core;


/**
 * Абстрактный класс мапера
 * Вся задача маппера сводится в выполнению запроса к базе данных (или либому другому источнику данных) и возвращения результата в модуль.
 *
 * @package engine
 * @since 1.0
 */
abstract class Mapper extends LsObject
{
    /**
     * Объект подключения к базе данных
     */
    protected $oDb;

    /**
     * Передаем коннект к БД
     *
     * @param object $oDb
     */
    public function __construct($oDb)
    {
        $this->oDb = $oDb;
    }

}
