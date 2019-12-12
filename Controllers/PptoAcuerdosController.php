<?php
require_once ('/../Models/PptoAcuerdos.php');

class PptoAcuerdosController{

	public function __construct(){}

	public function buscarAcuerdos($datos){
		$condiciones=[
			'consecutivo' => intval($datos['numero']),
			'tipo_acto_adm' => intval($datos['tipo_acto_adm'])
		];
		$valExistenciaAcuerdo = PptoAcuerdos::where($condiciones)->get();
		return $valExistenciaAcuerdo;
	}

	public function guardarAcuerdos($datos){
		$fecha = [];
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha'],$fecha);

		$almPptoAcuerdos = new PptoAcuerdos();
		$almPptoAcuerdos -> consecutivo = $datos['consecutivo'];
		$almPptoAcuerdos -> numero_acuerdo = $datos['acuerdo'];
		$almPptoAcuerdos -> fecha = "$fecha[3]-$fecha[2]-$fecha[1]";
		$almPptoAcuerdos -> vigencia = $fecha[3];
		$almPptoAcuerdos -> estado = $datos['estado'];
		$almPptoAcuerdos -> tipo = $datos['tipo'];
		$almPptoAcuerdos -> tipo_acto_adm = $datos['tipo_acto_adm'];
		$almPptoAcuerdos -> valorinicial = $datos['valor_inicial'];
		$almPptoAcuerdos -> valoradicion = $datos['valor_adicion'];
		$almPptoAcuerdos -> valorreduccion = $datos['valor_reduccion'];
		$almPptoAcuerdos -> valortraslado = $datos['valor_traslado'];
		//var_dump($almPptoAcuerdos);
		$verifPptoAcuerdos = $almPptoAcuerdos -> save();
		if($verifPptoAcuerdos == 1)
			return 0;
	}
}
?>