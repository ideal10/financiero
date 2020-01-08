<?php
require ('/../vendor/autoload.php');
use Illuminate\Database\Eloquent\Model;

class Transaccion extends Model
{
    public static function beginTransaction()
    {
        self::getConnectionResolver()->connection()->beginTransaction();
    }

    public static function commit()
    {
        self::getConnectionResolver()->connection()->commit();
    }

    public static function rollBack()
    {
        self::getConnectionResolver()->connection()->rollBack();
    }

}
