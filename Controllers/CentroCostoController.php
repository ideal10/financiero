<?php
require_once ('/../Models/CentroCosto.php');
require_once ('/../conexion.php');

class CentroCostoController
{
    public $cc;
    public function __construct()
    {
    }

    public function generarCentroCosto()
    {
        $this->cc = CentroCosto::where("estado",'S')->get();
    }
}