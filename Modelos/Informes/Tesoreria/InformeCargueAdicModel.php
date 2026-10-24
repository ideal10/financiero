<?php
	class InformeCargueAdicModel extends Mysql {

		public function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);
			$infoReporte = $this->selectContratos($strFechaInicial,$strFechaFinal);
			
			return $infoReporte;
		}
		public function selectContratos(string $strFechaInicial,string $strFechaFinal){
			$sql ="SELECT 
				secop_codigo,
				vigencia,
				valor,
				fecha_terminacion,
				codigo,
				objeto
			FROM (
				SELECT 
					secop_codigo,
					vigencia,
					valor,
					fecha_terminacion,
					codigo,
					objeto,
					contrato,
					fecha,
					ROW_NUMBER() OVER (
						PARTITION BY contrato
						ORDER BY fecha ASC, secop_codigo ASC
					) AS rn
				FROM ccp_registro_contrato
				WHERE estado = 'A'
				AND tipo_contrato_gobernacion <> 1
				AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			) t
			WHERE rn > 1
			ORDER BY contrato DESC, fecha DESC";

			$request = $this->select_all($sql);
			return $request;
		}
	}
?>
