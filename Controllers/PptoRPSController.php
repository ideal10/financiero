<?php
require_once '/../Models/PptoRP.php';
require_once '/../Models/PptoCDP.php';
require '../validaciones.inc';

class PptoRPSController{

	public function __construct(){}

	public function buscarRPS($datos=''){
		if(is_array($datos)){
			$condicones = [
				'pptorp.tipo_mov' => '201',
				'pptocdp.tipo_mov' => '201',
				'pptorp.vigencia' => 2019,
				'pptocdp.vigencia' => 2019,
			];
			$almPptoRPS = PptoRp::join('pptocdp','idcdp','=','pptocdp.consvigencia')
			->select('pptorp.vigencia','pptorp.consvigencia','pptocdp.objeto','pptorp.estado','pptocdp.consvigencia','pptorp.valor','pptorp.saldo','pptorp.tercero')
			->where($condicones)
			->get();

			return $almPptoRPS;
		}
	}
}
?>
