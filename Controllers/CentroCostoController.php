<?php
include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (MODELS_PATH.'CentroCosto.php');
require_once (ROOT_PATH.'conexion.php');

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
