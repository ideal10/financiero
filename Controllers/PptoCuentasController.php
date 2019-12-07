<?php
require_once ('/../Models/PptoCuentas.php');
require_once ('/../Models/PptoCuentasPos.php');
require_once ('/../conexion.php');

class  PptoCuentasController{

	public $maxPptoCuentasPos;
	public function __construct(){}

	public function guardarCuentas($datos){
		$cuentas = $datos['cuenta'];
		$fecha = [];
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha'],$fecha);
		$existe = $this->validarExitenciaCuenta($cuentas,$fecha[3]);
	}

	public function validarExitenciaCuenta($cuentas, $vigencia){
		for ($i=0; $i < sizeof($cuentas); $i++) {
			$valExistenciaCuenta = PptoCuentas::find($cuentas[$i])
		}
	}
}
?>
