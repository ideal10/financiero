<?php
include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (MODELS_PATH.'Almtipomov.php');
require_once (ROOT_PATH.'conexion.php');

class TipoMovimientoController
{
    public $tipoMov;
    public function __construct(public $tipoEntrada)
    {
    }

    public function generarTiposDeEntrada()
    {
        $this->tipoMov = Almtipomov::where("tipom",$this->tipoEntrada)->get();
    }
}