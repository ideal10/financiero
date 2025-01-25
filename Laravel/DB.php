<?php

namespace Laravel;

use \mysqli;
use \mysqli_result;

class DB
{
    public static function getCredentials(): array
    {
        if (strstr($_SERVER['HTTP_HOST'], 'localhost') !== false) {
            return [
                'hostname' => 'localhost',
                'username' => 'ams',
                'password' => 'localamssecret',
                'database' => 'ams'
            ];
        } else {
            return [
                'hostname' => '147.93.44.25',
                'username' => 'ams',
                'password' => base64_decode('UEhWOFhoYnJCR0Q1Yl4='),
                'database' => 'ams'
            ];
        }
    }

    public static function connect(string $tenant_id): mysqli
    {
        $credentials = static::getCredentials();

        $central = new mysqli();

        if (! $central->connect(
            $credentials['hostname'],
            $credentials['username'],
            $credentials['password'],
            $credentials['database']
        )) {
            throw new \Exception('No se pudo conectar a la base de datos central');
        }

        $result = $central->execute_query("SELECT JSON_VALUE(`data`, '$.tenancy_db_name') FROM `tenants` WHERE `id` = '{$tenant_id}' LIMIT 1");

        if ((! $result instanceof mysqli_result) || $result->num_rows === 0) {
            throw new \Exception('No se pudo obtener el nombre de la base de datos del tenant');
        }

        $tenancy_db_name = $result->fetch_column();

        $central->close();

        $tenant = new mysqli();

        if (! $tenant->connect(
            $credentials['hostname'],
            $credentials['username'],
            $credentials['password'],
            $tenancy_db_name
        )) {
            throw new \Exception('No se pudo conectar a la base de datos del tenant');
        }

        return $tenant;
    }

    public static function connectWithDomain(string $dominio): mysqli
    {
        $credentials = static::getCredentials();

        $central = new mysqli();

        if (! $central->connect(
            $credentials['hostname'],
            $credentials['username'],
            $credentials['password'],
            $credentials['database']
        )) {
            throw new \Exception('No se pudo conectar a la base de datos central');
        }

        $result = $central->execute_query("SELECT `tenant_id` FROM `domains` WHERE `domain` = '{$dominio}' LIMIT 1");

        if ((! $result instanceof mysqli_result) || $result->num_rows === 0) {
            throw new \Exception('No se pudo obtener el ID del tenant');
        }

        $tenant_id = $result->fetch_column();

        $central->close();

        return static::connect($tenant_id);
    }
}
