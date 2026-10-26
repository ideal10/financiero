<?php
	class ReportePredialReciboCajaModel extends Mysql {

		function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);
			$infoReporte = $this->selectLiquidacionPredial($strFechaInicial,$strFechaFinal);
			
			return $infoReporte;
		}

		public function selectLiquidacionPredial(string $strFechaInicial,string $strFechaFinal){
			$sql = 
			"SELECT t.idpredial, t.fecha, t.codigocatastral, t.concepto, t.totaliquida, t.tercero
			FROM tesoliquidapredial t
			WHERE t.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND t.estado = 'P'
			AND NOT EXISTS (
				SELECT 1
				FROM tesoreciboscaja r2
				WHERE r2.id_recaudo = t.idpredial
					AND r2.estado = 'S'
					AND r2.tipo = '1'
			)
			ORDER BY t.idpredial DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['tercero']);
			}
			return $request;
		}

	}
?>
