<?php
/* include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (MODELS_PATH.'Permisos_movimientos.php');
require_once (INTERFACE_PATH.'PermisosMovimientosInterface.php');
require_once (ROOT_PATH.'conexion.php'); */

//require_once '../comun.inc';
//require_once '../funciones.inc';

session_start();

$out = array('error' => false);

class PermisoMovimientoControllers
{
    protected $cedulaUsuario = 0;
    public $permisos = '';
    public $mensaje = '';
    public function __construct($user)
    {
        $this->cedulaUsuario = $user;
    }
    public function getPermisos()
    {
        $detalles = [];

        $linkbd = conectar_v7();
        $linkbd -> set_charset("utf8");

        $sqlrD = "SELECT * FROM permisos_movimientos WHERE usuario = ".$this->cedulaUsuario."";
        $resD = mysqli_query($linkbd, $sqlrD);
        while($rowD = mysqli_fetch_assoc($resD)){
            array_push($detalles, $rowD);
        }

        $this->permisos = $detalles[0];
    }
    public function setMensaje()
    {
        $this->mensaje = "No tiene permisos para trabajar en este documento.";
    }
}
