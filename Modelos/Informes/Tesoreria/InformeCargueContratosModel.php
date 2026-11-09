<?php
	class InformeCargueContratosModel extends Mysql {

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
				WHERE estado = 'A'
				AND tipo_contrato_gobernacion <> 1
				AND fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			) t
			WHERE rn = 1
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
		/* public function getTipoContrato(string $tipo): string {
			$tiposContrato = [
				'2' => '48 - PRESTACIÓN SERVICIOS DIRECTOS SALUD CPS LABORATORIO PERSONA NATURAL SIN RETHUS.',
				'3' => '49 - PRESTACIÓN SERVICIOS PERSONAS NATURALES CPS.',
				'4' => '50 - PRESTACIÓN SERVICIOS PERSONAS NATURALES NO CPS.',
				'5' => '51 - PRESTACIONES DE SERVICIOS EDUCATIVOS MUNICIPIO CERTIFICADO.',
				'6' => '52 - PRESTACIÓN SERVICIOS PERSONAS JURIDICAS.',
				'7' => '53 - PRESTACIÓN SERVICIOS DE TALENTO HUMANO PERSONAS NATURALES NO CPS.',
				'8' => '54 - PRESTACIÓN SERVICIOS TALENTO HUMANO PERSONAS NATURALES NO CPS QUE AGREMIEN PERSONAL DE SALUD.',
				'9' => '55 - ARRENDAMIENTOS PERSONAS NATURALES.',
				'10' => '56 - ARRENDAMIENTOS PERSONA JURIDICA.',
				'11' => '57 - COMPRA DE PREDIOS.',
				'12' => '58 - CONSULTORIA PERSONA NATURAL.',
				'13' => '59 - CONSULTORIA PERSONA JURIDICA.',
				'14' => '60 - INTERVENTORIA PERSONA NATURAL.',
				'15' => '61 - INTERVENTORIA PERSONA JURIDICA.',
				'16' => '62 - OBRA PERSONA NATURAL.',
				'17' => '63 - OBRA PERSONA JURIDICA.',
				'18' => '64 - SEGUROS EN GENERAL.',
				'19' => '65 - OTROS SUMINISTROS.'
			];
			return $tiposContrato[$tipo] ?? '';
		} */

	}
?>
