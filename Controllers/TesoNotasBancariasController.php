<?php
include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (CONTROLLERS_PATH.'CentroCostoController.php');
require_once (MODELS_PATH.'TesoGastosBancarios.php');
require_once (MODELS_PATH.'Transaccion.php');
require_once (ROOT_PATH.'conexion.php');

/**
 * Clase controlador con funciones para las notas bancarias
 * Importa modelos relacionados a las notas bancarias
 */
class  TesoNotasBancariasController{
	public function __construct(){}

	/**
	 * Función para buscar parametros para las notas bancarias
	 * Se retronar información los parametros
	 * @param Array $datos
	*/
	public function buscarParametrosNotas($datos=''){
		$resParametrosNotas = array();
		if(is_array($datos)){
			array_shift($datos);
			$CCosto = new CentroCostoController();
			$CCosto->generarCentroCosto();
			$condiciones = [
				'estado' => 'S'
			];
			$resParametrosNotas['ccosto'] = $CCosto->cc;
			$resParametrosNotas['gastobanca'] = TesoGastosBancarios::where($condiciones)->get();
		}
		return $resParametrosNotas;
	}

	public function guardarNotasBanca($datos=''){

	}
}
