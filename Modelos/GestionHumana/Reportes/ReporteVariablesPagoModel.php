<?php
	class ReporteVariablesPagoModel extends Mysql {

		function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);

			$sql = 
			"SELECT
				c.seccionPresu,
				c.centroCosto,
				c.cuentaPresu,
				c.proyecto,
				c.programatico,
				c.fuente,
				c.meta,
				c.tipoPago,
				SUM(c.valor) AS total_valor
			FROM ccpetcdp_proyecto_aux AS c
			WHERE EXISTS (
				SELECT 1 
				FROM humnomina_aprobado AS h
				WHERE h.id_cdp = c.consvigencia 
				AND h.vigencia = c.vigencia
				AND h.estado = 'S' 
				AND h.fecha BETWEEN '2026-01-01' AND '2026-02-28'
			)
			GROUP BY
				c.seccionPresu,
				c.centroCosto,
				c.cuentaPresu,
				c.proyecto,
				c.programatico,
				c.fuente,
				c.meta,
				c.tipoPago
			ORDER BY c.proyecto, c.programatico, c.seccionPresu, c.centroCosto, c.cuentaPresu";
			$params = [
				$strFechaInicial,
				$strFechaFinal
			];
			$request = $this->select_all($sql, $params);
			foreach ($request as &$row) {
				if (strlen($row['tipoPago']) === 3) {
					$auxCodigo = substr($row['tipoPago'], -2);
					$row['auxCodigo'] = $auxCodigo;
					$row['nombretipopago'] = $this->selectNombreParafiscal($auxCodigo);
				} else {
					$row['auxCodigo'] = $row['tipoPago'];
					$row['nombretipopago'] = $this->selectNombrePago($row['tipoPago']);
				}

				if (strlen($row['programatico']) != ''){
					$auxCodigo = substr($row['programatico'], 0, 2);
					$row['nombreSector'] = $this->selectNombreSector($auxCodigo);
				}else{
					$row['nombreSector'] = '';
				}
				
			}

			return $request;
		}

		private function selectNombrePago($codigo){
			$sql ="SELECT nombre FROM ccpethumvariables WHERE codigo = ?";
			$params = [$codigo];
			$request = $this->select($sql, $params);
			return $this->extraerNombre($request);
		}

		private function selectNombreParafiscal($codigo){
			
			$sql ="SELECT nombre FROM humparafiscalesccpet WHERE codigo = ?";
			$params = [$codigo];
			$request = $this->select($sql, $params);
			
			return $this->extraerNombre($request);
		}

		private function selectNombreSector($codigo){
			$sql ="SELECT nombre FROM ccpetsectores WHERE codigo = ?";
			$params = [$codigo];
			$request = $this->select($sql, $params);
			return $this->extraerNombre($request);
		}

		private function extraerNombre($request): string
		{
			// 1) Sin resultado
			if ($request === false || !is_array($request) || !isset($request['nombre'])) {
				return '';
			}

			$nombre = $request['nombre'];

			// 2) Si el campo contiene JSON tipo {"nombre":"..."}, extraer el valor
			$decoded = json_decode($nombre, true);
			if (json_last_error() === JSON_ERROR_NONE
				&& is_array($decoded)
				&& isset($decoded['nombre'])) {
				return (string) $decoded['nombre'];
			}

			// 3) Texto plano normal
			return (string) $nombre;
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
