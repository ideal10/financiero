<?php

abstract class Migration{

    /**
     * @var Mysql
     */
    protected $con;

    public function __construct(Mysql $con){
    
        $this->con = $con;
    }

    /**
     * Ejecuta los cambios de la migración (crear/alterar tablas,insert, etc.).
     *
     * @return void
     */
    abstract public function up();

    /**
     * Revierte los cambios de la migración.
     *
     * @return void
     */
    abstract public function down();
}

?>