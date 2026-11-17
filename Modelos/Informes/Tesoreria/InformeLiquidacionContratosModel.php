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
				$filtroFecha = "AND EXISTS (
									SELECT 1
									FROM tesoegresos eg
									WHERE eg.id_orden = ord.id_orden
									AND eg.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
								)";
			} else {
				$filtroFecha = "AND ord.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'";
			}

			$sql="WITH contratos AS (
					SELECT con.*,
						ROW_NUMBER() OVER (
							PARTITION BY con.contrato
							ORDER BY con.fecha ASC, con.id ASC
						) AS rn
					FROM ccp_registro_contrato AS con
					WHERE con.estado <> 'N'
					AND con.tipo_contrato_gobernacion <> 1
				)
				SELECT
					c.secop_codigo,
					ord.vigencia,
					ord.base AS valorpagar,
					ord.fecha,
					ord.id_orden,
					CASE WHEN c.rn = 1 THEN 'NO' ELSE 'SI' END AS tipo_pago,
					CASE WHEN c.rn = 1 THEN 0 ELSE 1 END AS es_adicion
				FROM tesoordenpago AS ord
				INNER JOIN ccpetrp AS rp
						ON rp.vigencia = ord.vigencia AND rp.consvigencia = ord.id_rp
				INNER JOIN contratos AS c
						ON c.vigencia = rp.vigencia AND c.cdp = rp.idcdp
				WHERE ord.estado = 'P' AND c.estado <> 'N' AND rp.tipo_mov = '201'
				$filtroFecha
				ORDER BY ord.id_orden DESC, ord.fecha DESC;";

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
