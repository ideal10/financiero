<?php
include_once ($_SERVER['DOCUMENT_ROOT'].'/financiero/dirs.php');
require_once (CONTROLLERS_PATH.'CentroCostoController.php');
require_once (CONTROLLERS_PATH.'FunctionsController.php');
require_once (CONTROLLERS_PATH.'ConceptosContablesDetController.php');
require_once (MODELS_PATH.'PptoRpDetalle.php');
require_once (MODELS_PATH.'ComprobanteCab.php');
require_once (MODELS_PATH.'ComprobanteDet.php');
require_once (MODELS_PATH.'TesoGastosBancarios.php');
require_once (MODELS_PATH.'TesoGastosBancariosDet.php');
//require_once (MODELS_PATH.'PptoNotasBanPpto.php');
//require_once (MODELS_PATH.'TesoNotasBancariasDet.php');
require_once (MODELS_PATH.'Transaccion.php');
require_once (ROOT_PATH.'conexion.php');
require_once (ROOT_PATH.'comun.inc');
require_once (ROOT_PATH.'validaciones.inc');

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
			$resParametrosNotas['gasto_banca'] = TesoGastosBancarios::where($condiciones)->get();
		}
		return $resParametrosNotas;
	}

	/**
	 * Función para buscar parametros para las notas bancarias
	 * Se retronar información los parametros
	 * @param Array $datos
	*/
	public function buscarDetallesRpNotas($datos=''){
		$resDetallesRp = null;
		if(is_array($datos)){
			array_shift($datos);
			$resDetallesRp = PptoRpDetalle::where($datos)->get();
			foreach ($resDetallesRp as $pos => $detalleRp) {
				$functions = new FunctionsController();
				$detalleRp['saldo'] = generaSaldoRPxcuenta($detalleRp['consvigencia'], $detalleRp['cuenta'], $detalleRp['vigencia']);
				$detalleRp['ncuenta'] = $functions->buscaCuentaPres($detalleRp['cuenta'],$detalleRp['vigencia']);
			}
		}
		return $resDetallesRp;
	}

	/**
	 * Función para guardar información de los parametros del control activos físico
	 * Se evalua si existe parametros
	 * Se retorna valor para validación de la operación
	 * @param Array $datos
	 */
	public function guardarNotasBanca($datos=''){
		$verifCompCab = null;
		if(is_array($datos)){
			array_shift($datos);
			$fecha = [];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$datos['fecha'],$fecha);
			$fecha_reg = "$fecha[3]-$fecha[2]-$fecha[1]";
			/*$almCompCab = new ComprobanteCab();
			$almCompCab -> fecha = $fecha_reg;
			$almCompCab -> numerotipo = $datos['id_comp'];
			$almCompCab -> tipo_comp = 9;
			$almCompCab -> concepto = $datos['concepto'];
			$almCompCab -> total = 0;
			$almCompCab -> total_debito = $datos['valor_rubro'];
			$almCompCab -> total_credito = $datos['valor_rubro'];
			$almCompCab -> diferencia = 0;
			$almCompCab -> estado = '1';
			$verifCompCab = $almCompCab -> save();*/

			$condiciones =[
				'tesogastosbancarios_det.tipoconce'=> 'GB',
				'tesogastosbancarios_det.modulo' => '4',
				'tesogastosbancarios_det.codigo' => $datos['gasto_banca'],
				'tesogastosbancarios_det.estado' => $datos['estado'],
				'tesogastosbancarios_det.vigencia' => $fecha[3]
			];
			$resTesoGastosBanca = TesoGastosBancariosDet::join('tesogastosbancarios','tesogastosbancarios_det.codigo','=','tesogastosbancarios.codigo')
			->where($condiciones)
			->select('concepto','cuentapres','tipo')
			->get();

			$ConceptosContablesDetalles = new ConceptosContablesDetController();
			$resConceptoConta = $ConceptosContablesDetalles->generarCuentaContable($resTesoGastosBanca[0]['concepto'],'GB',$datos['ccosto'],'4',$fecha_reg);
			$resConceptoConta = $ConceptosContablesDetalles->cuentaContable;

			var_dump(json_encode($resTesoGastosBanca));
			var_dump(json_encode($resConceptoConta));

			if($resTesoGastosBanca['tipo'] == 'G' && $resConceptoConta['tipocuenta'] == 'N'){//GASTO & NOTA BANCARIA DETALLE CONTABLE
				$almCompDet = new ComprobanteDet();
				$almCompDet -> id_comp = '9'.$datos['id_comp'];
				$almCompDet -> cuenta = $resConceptoConta['cuenta'];
				//$almCompDet -> tercero =

			} else if($resTesoGastosBanca['tipo']=='I' && $resConceptoConta['tipocuenta'] == 'N'){//INGRESO & NOTA BANCARIA DETALLE CONTABLE

			}
		}
	}
}