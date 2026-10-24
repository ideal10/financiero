<?php
	class InformeCargueContratosModel extends Mysql {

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

			/* $sql ="SELECT tercero, fecha, secop_codigo, valor, fecha_inicio, fecha_terminacion, tipo_secop, objeto, tipo_contrato_gobernacion
			FROM ccp_registro_contrato
			WHERE estado = 'A' AND tipo_contrato_gobernacion <> 1 AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			ORDER BY codigo DESC, fecha DESC"; */

			$sql ="SELECT tercero,
				fecha,
				secop_codigo,
				valor,
				fecha_inicio,
				fecha_terminacion,
				tipo_secop,
				objeto,
				tipo_contrato_gobernacion
			FROM (
				SELECT tercero,
					fecha,
					secop_codigo,
					valor,
					fecha_inicio,
					fecha_terminacion,
					tipo_secop,
					objeto,
					tipo_contrato_gobernacion,
					contrato,
					ROW_NUMBER() OVER (
						PARTITION BY contrato
						ORDER BY fecha ASC, secop_codigo ASC
					) AS rn
				FROM ccp_registro_contrato
				WHERE estado <> 'N'
				AND tipo_contrato_gobernacion <> 1
			) t
			WHERE rn = 1 AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			ORDER BY contrato DESC, fecha DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {
				$infoTercero = getTercero($row['tercero']);
				$row['tipo_persona'] = $this->getTipoPersona($infoTercero['persona']);
				$row['nombre_contratista'] = $infoTercero['nombre'];
				$row['direccion_contratista'] = $infoTercero['direccion'];
				$row['telefono_contratista'] = implode(' - ', array_filter([$infoTercero['telefono'], $infoTercero['celular']], fn($v) => $v !== null && $v !== ''));
				$row['email_contratista'] = $infoTercero['email'] ?? '';
				$row['municipo_contratista'] = $infoTercero['depto'].$infoTercero['mnpio'];
				$row['municipo_Entidad'] = $this->getMunicipioEntidad();
				$row['Clasificacion_Contrato'] = "1-Contratos";
				$row['Tipo_Secop'] = $this->getTipoSecop($row['tipo_secop']);
				$row['Tipo_Contrato'] = $this->getTipoContrato($row['tipo_contrato_gobernacion']);
			}
			return $request;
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
