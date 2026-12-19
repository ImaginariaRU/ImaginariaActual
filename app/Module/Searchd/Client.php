<?php

namespace Imaginaria\Module\Searchd;

use Arris\Toolkit\SphinxQL\FoolzWrapper;
use Foolz\SphinxQL\Drivers\Mysqli\Connection;
use Foolz\SphinxQL\SphinxQL;
use Imaginaria\Config;

/**
 * Фабрика подключений к Manticore/Searchd через Foolz SphinxQL wrapper.
 */
class Client
{
    /**
     * Параметры подключения из конфига searchd.params.
     */
    public static function GetParams(): array
    {
        return (array)Config::Get('searchd.params');
    }

    /**
     * Создаёт mysqli-соединение с Searchd с учётом host/port/user/password.
     */
    public static function CreateConnection(array $aParams = []): Connection
    {
        if (empty($aParams)) {
            $aParams = self::GetParams();
        }

        $oConnection = new Connection();
        $aConnectionParams = array(
            'host' => (string)($aParams['host'] ?? 'localhost'),
            'port' => (int)($aParams['port'] ?? 9306),
        );
        if (array_key_exists('user', $aParams)) {
            $aConnectionParams['username'] = (string)$aParams['user'];
        } elseif (array_key_exists('username', $aParams)) {
            $aConnectionParams['username'] = (string)$aParams['username'];
        }
        if (array_key_exists('password', $aParams)) {
            $aConnectionParams['password'] = (string)$aParams['password'];
        } elseif (array_key_exists('pass', $aParams)) {
            $aConnectionParams['password'] = (string)$aParams['pass'];
        }

        $oConnection->setParams($aConnectionParams);

        return $oConnection;
    }

    /**
     * Создаёт Foolz SphinxQL query builder поверх нового соединения.
     */
    public static function CreateQuery(array $aParams = []): SphinxQL
    {
        return FoolzWrapper::getInstance(self::CreateConnection($aParams));
    }

    /**
     * Возвращает имя RT-индекса по типу сущности.
     */
    public static function GetIndexName(string $sType): string
    {
        $sKey = $sType === 'comments' ? 'comments' : ($sType === 'topics' ? 'topics' : $sType);
        $sIndex = Config::Get('searchd.indexes.' . $sKey);
        if (is_string($sIndex) && $sIndex !== '') {
            return $sIndex;
        }
        return $sType . 'Index';
    }
}
