<?php
require_once ('/../Models/Tipo_movdocumentos.php');
require_once ('/../conexion.php');

class TipoMovimientoControllerTesoController
{
    public $tipoMov = '';
    private $condiciones='';
    public function __construct()
    {
    }
    public function obtenerTipoMovimiento($codigo,$modulo)
    {
        $condiciones = ['codigo' => $codigo, 'modulo' => $modulo];
        $this->tipoMov = Tipo_movdocumentos::where($condiciones)->get(['id','codigo','descripcion']);
    }
    
}