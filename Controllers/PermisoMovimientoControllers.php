<?php
require_once ('/../Models/Permisos_movimientos.php');
require_once ('/../conexion.php');
require_once ('/../Interfaces/PermisosMovimientosInterface.php');

class PermisoMovimientoControllers implements PermisosMovimientosInterface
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
        $this->permisos = Permisos_movimientos::where("usuario",$this->cedulaUsuario)->first(['estado']);
    }
    public function setMensaje()
    {
        $this->mensaje = "No tiene permisos para trabajar en este documento.";
    }
}