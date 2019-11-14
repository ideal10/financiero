<?php
require_once ('/../Models/Almginventario.php');
require_once ('/../conexion.php');

class AlmginventarioController extends TipoMovimientoController
{
    public $consecutivo;
    private $condiciones;
    public function __construct()
    {

    }

    public function generarConsecutivo($tipoMov, $tipoEntrada)
    {
        $condiciones = ['tipo_mov' => $tipoMov, 'tipo_reg' => $tipoEntrada];
        $this->consecutivo = Almginventario::where($condiciones)->max('consecutivo');
    }
}