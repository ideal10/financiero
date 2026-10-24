<?php
	class ReporteDescuentosGlobalizadoModel extends Mysql {

		public function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);

			$sql = "SELECT det.cedulanit, SUM(det.salud) AS descuento_salud, SUM(det.pension) AS descuento_pension, SUM(det.fondosolid) AS descuento_fondo, SUM(det.retefte) AS descuento_retencion, SUM(det.otrasdeduc) AS otros_descuentos
			FROM (SELECT DISTINCT id_nom, estado, fecha FROM humnomina_aprobado) AS cab
			INNER JOIN humnomina_det AS det
			ON cab.id_nom = det.id_nom
			WHERE cab.estado = ? AND cab.fecha BETWEEN ? AND ?
			GROUP BY det.cedulanit
			ORDER BY cab.id_nom DESC";
			$params = [
				'S',
				$strFechaInicial,
				$strFechaFinal
			];

			$request = $this->select_all($sql, $params);
			foreach ($request as &$row) {
				$row['nombretercero'] = getNombreTercero($row['cedulanit']);
			}

			return $request;
		}

	

		


		public function buscarAcuerdos(string $strFechaInicial,string $strFechaFinal, string $strBusqueda){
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

	}
?>
