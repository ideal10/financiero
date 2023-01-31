<?php
/* include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (MODELS_PATH.'Tipo_movdocumentos.php');
require_once (ROOT_PATH.'conexion.php'); */

class TipoMovimientoControllerTesoController
{
    public $tipoMov = '';
    public function __construct()
    {
    }

    public function obtenerTipoMovimiento($codigo,$modulo)
    {
        $detalles = [];

        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");

        $sqlrD = "SELECT id, codigo, descripcion FROM tipo_movdocumentos WHERE codigo = '$codigo' AND modulo = '$modulo'";
        $resD = mysqli_query($linkbd, $sqlrD);
        while($rowD = mysqli_fetch_assoc($resD)){
            array_push($detalles, $rowD);
        }

        $this->tipoMov = $detalles;
    }

}
