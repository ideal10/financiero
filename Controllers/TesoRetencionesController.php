<?php
require_once ('/../Models/TesoRetenciones.php');
require_once ('/../conexion.php');

class TesoRetencionesController
{
    public $retenciones;
    public function __construct()
    {
    }

    public function generarRetenciones($terceros)
    {
        $condiciones = ['estado' => 'S', 'terceros' => $terceros];
        $this->retenciones = TesoRetenciones::where($condiciones)->get(['id','codigo','nombre']);
    }
}