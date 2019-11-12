<?php
require_once ('/../Models/Almtipomov.php');
require_once ('/../conexion.php');

class TipoMovimientoController
{
    public $tipoEntrada;
    public $tipoMov;
    public function __construct($tipoMovimiento)
    {
        $this->tipoEntrada = $tipoMovimiento;
    }

    public function generarTiposDeEntrada()
    {
        $this->tipoMov = Almtipomov::where("tipom",$this->tipoEntrada)->get();
    }
}