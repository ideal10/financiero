<?php
	class InformeLiquidacionContratosModel extends Mysql {

		function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);
			$infoReporte = $this->selectContratos($strFechaInicial,$strFechaFinal);
			
			return $infoReporte;
		}
		public function selectContratos(string $strFechaInicial,string $strFechaFinal){

			$tipoRetencion = $this->getTipoRetencion();

			if ($tipoRetencion == '2') {
				$cteEgresos = ",
					egresos AS (
						SELECT eg.id_egreso, eg.id_orden, eg.fecha,
							ROW_NUMBER() OVER (
								PARTITION BY eg.id_orden
								ORDER BY eg.fecha ASC, eg.id_egreso ASC
							) AS rn
						FROM tesoegresos eg
						WHERE eg.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
					)";

				$joinEgreso = "INNER JOIN egresos eg ON eg.id_orden = ord.id_orden AND eg.rn = 1";

				$selectFecha  = "eg.fecha AS fechaVer";
				$selectCodigo = "eg.id_egreso AS idCodigo";
				$orderBy      = "ORDER BY eg.fecha DESC, ord.id_orden DESC";
				$whereFecha   = "";
			} else {
				$cteEgresos = "";
				$joinEgreso = "";

				$selectFecha  = "ord.fecha AS fechaVer";
				$selectCodigo = "ord.id_orden AS idCodigo";
				$orderBy      = "ORDER BY ord.fecha DESC, ord.id_orden DESC";
				$whereFecha   = " AND ord.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
			}

			$sql = "WITH contratos AS (
						SELECT con.*,
							ROW_NUMBER() OVER (
								PARTITION BY con.contrato
								ORDER BY con.fecha ASC, con.id ASC
							) AS rn
						FROM ccp_registro_contrato AS con
						WHERE con.estado <> 'N'
						AND con.tipo_contrato_gobernacion <> 1
					)$cteEgresos
					SELECT
						c.secop_codigo,
						ord.vigencia,
						ord.base AS valorpagar,
						$selectCodigo,
						$selectFecha,
						CASE WHEN c.rn = 1 THEN 'NO' ELSE 'SI' END AS tipo_pago,
						CASE WHEN c.rn = 1 THEN 0 ELSE 1 END AS es_adicion
					FROM tesoordenpago AS ord
					INNER JOIN ccpetrp AS rp
							ON rp.vigencia = ord.vigencia AND rp.consvigencia = ord.id_rp
					INNER JOIN contratos AS c
							ON c.vigencia = rp.vigencia AND c.cdp = rp.idcdp
					$joinEgreso
					WHERE ord.estado = 'P' AND c.estado <> 'N' AND rp.tipo_mov = '201'
					$whereFecha
					$orderBy;";

			$request = $this->select_all($sql);
			return $request;
		}

		public function getTipoRetencion(): string {
			$sql = "SELECT conta_pago FROM tesoparametros";
			$request = $this->select($sql);
			$tipoRetencion = $request['conta_pago'] ?? '1';
			return $tipoRetencion;
		}
		public function getTipoPersona(string $tipo): string {
			$tiposPersona = [
				'1' => '2 - Jurídica',
				'2' => '1 - Natural'
			];
			return $tiposPersona[$tipo] ?? '';
		}

		public function getMunicipioEntidad(): string {
			$sql = "SELECT CONCAT(depto, mnpio) AS MunicipioEntidad FROM configbasica";
			$request = $this->select($sql);
			$municipio = $request['MunicipioEntidad'] ?? '';
			return $municipio;
		}

		public function getTipoSecop(string $tipo): string {
			$tiposSecop = [
				'1' => '1=SECOP I',
				'2' => '2=SECOP II',
				'3' => '3=TVEC',
				'4' => '4=NO APLICA'
			];
			return $tiposSecop[$tipo] ?? '';
		}
		public function getTipoContrato(string $tipo): string {
			$sql = "SELECT CONCAT(codigo, ' - ', nombre) AS TipoContrato 
            FROM ccp_contratos_gobernacion 
            WHERE id = ?";
			$request = $this->select($sql, [$tipo]);
			return $request['TipoContrato'] ?? '';
		}
	}
?>
