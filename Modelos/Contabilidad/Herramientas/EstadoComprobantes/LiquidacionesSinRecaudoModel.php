<?php
	class LiquidacionesSinRecaudoModel extends Mysql {

		public function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);
			$intTipoReporte = strClean($data['tipo_reporte']);

			switch ($intTipoReporte) {
				case '1': $infoReporte = $this->selectICA($strFechaInicial,$strFechaFinal);break;
				case '2': $infoReporte = $this->selectOtrosTributos($strFechaInicial,$strFechaFinal);break;
				case '3': $infoReporte = $this->selectIngresosInternos($strFechaInicial,$strFechaFinal);break;
				case '4': $infoReporte = $this->selectRecaudoTreansferencia($strFechaInicial,$strFechaFinal);break;
				case '5': $infoReporte = $this->selectBienesyServicios($strFechaInicial,$strFechaFinal);break;
			}
			return $infoReporte;
		}

		public function selectICA(string $strFechaInicial,string $strFechaFinal){
			$sql = "SELECT liq.id_industria AS codigo, liq.fecha, liq.ageliquidado, liq.tercero, liq.valortotal AS valor
			FROM tesoindustria AS liq 
			WHERE liq.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND liq.estado NOT IN ('N', 'R')
			AND NOT EXISTS (
				SELECT 1 
				FROM tesoreciboscaja AS rec 
				WHERE rec.id_recaudo = liq.id_industria 
				AND rec.estado = 'S' AND rec.tipo = '2'
			) ORDER BY liq.id_industria DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['tercero']);
				$row['detalle'] = "{$row['tercero']} - {$row['nombretercero']} Vigencia Liquidada {$row['ageliquidado']}";
			}
			return $request;
		}

		public function selectOtrosTributos(string $strFechaInicial,string $strFechaFinal){
			$sql = "SELECT liq.id_recaudo AS codigo, liq.fecha, liq.vigencia, liq.tercero, liq.valortotal AS valor, liq.concepto
			FROM tesorecaudos AS liq 
			WHERE liq.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND liq.estado NOT IN ('N', 'R')
			AND NOT EXISTS (
				SELECT 1 
				FROM tesoreciboscaja AS rec 
				WHERE rec.id_recaudo = liq.id_recaudo 
				AND rec.estado = 'S' AND rec.tipo = '3'
			) ORDER BY liq.id_recaudo DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['tercero']);
				$row['detalle'] = "{$row['tercero']} - {$row['nombretercero']} - {$row['concepto']}";
			}
			return $request;
		}

		public function selectIngresosInternos(string $strFechaInicial,string $strFechaFinal){
			$sql = "SELECT liq.id_recaudo AS codigo, liq.fecha, liq.vigencia, liq.tercero, liq.valortotal AS valor, liq.concepto
			FROM tesosinrecaudos AS liq 
			WHERE liq.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND liq.estado NOT IN ('N', 'R')
			AND NOT EXISTS (
				SELECT 1 
				FROM tesosinreciboscaja AS rec 
				WHERE rec.id_recaudo = liq.id_recaudo 
				AND rec.estado = 'S' AND rec.tipo = '3'
			) ORDER BY liq.id_recaudo DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['tercero']);
				$row['detalle'] = "{$row['tercero']} - {$row['nombretercero']} - {$row['concepto']}";
			}
			return $request;
		}

		public function selectRecaudoTreansferencia(string $strFechaInicial,string $strFechaFinal){
			$sql = "SELECT liq.id_recaudo AS codigo, liq.fecha, liq.vigencia, liq.tercero, liq.valortotal AS valor, liq.concepto
			FROM tesorecaudotransferencialiquidar AS liq 
			WHERE liq.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND liq.estado NOT IN ('N', 'R')
			AND NOT EXISTS (
				SELECT 1 
				FROM tesorecaudotransferencia AS rec 
				WHERE rec.idcomp = liq.id_recaudo 
				AND rec.estado = 'S'
			) ORDER BY liq.id_recaudo DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['tercero']);
				$row['detalle'] = "{$row['tercero']} - {$row['nombretercero']} - {$row['concepto']}";
			}
			return $request;
		}

		public function selectBienesyServicios(string $strFechaInicial,string $strFechaFinal){
			$sql = "SELECT liq.id_recaudo AS codigo, liq.fecha, liq.vigencia, liq.tercero, liq.valortotal AS valor, liq.concepto
			FROM tesobienesservicios AS liq 
			WHERE liq.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND liq.estado NOT IN ('N', 'R')
			AND NOT EXISTS (
				SELECT 1 
				FROM teso_ingreso_bienes_servicios AS rec 
				WHERE rec.id_recaudo = liq.id_recaudo 
				AND rec.estado = 'S'
			) ORDER BY liq.id_recaudo DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['tercero']);
				$row['detalle'] = "{$row['tercero']} - {$row['nombretercero']} - {$row['concepto']}";
			}
			return $request;
		}

	}
?>
