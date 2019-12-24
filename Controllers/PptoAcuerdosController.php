<?php
require_once ('/../Models/PptoAcuerdos.php');

class PptoAcuerdosController{

	public function __construct(){}

	public function buscarAcuerdos($datos=''){
		$resAcuerdos = null;
		if(is_array($datos)){
			if(intval(@$datos['consecutivo']) == -1)
				$resAcuerdos = PptoAcuerdos::where('estado','!=','A')
				->orderBy('fecha','desc')->orderBy('vigencia','desc')->get();
				//->offset($datos['sql']['limit'][0])->limit($datos['sql']['limit'][1])->get();
			else{
				array_shift($datos);
				$resAcuerdos = PptoAcuerdos::where($datos)->get();
			}
		}
		return $resAcuerdos;
	}

	public function guardarAcuerdos($datos){
		$fecha = [];
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha'],$fecha);
		var_dump($datos['proceso']);
		if ($datos['proceso'] == 'PPTOCUENTAS_GUARDAR'){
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
			$verifPptoAcuerdos = $almPptoAcuerdos -> save();
		} else {
			var_dump('editar');
			$almPptoAcuerdos = PptoAcuerdos::find($datos['id_acuerdo']);
			var_dump($datos['id_acuerdo']);
			var_dump($almPptoAcuerdos);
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
			$verifPptoAcuerdos = $almPptoAcuerdos -> save();
		}
		if($verifPptoAcuerdos == 1)
			return 0;
	}
}
?>
