<?php
	class InformeIcaActividadModel extends Mysql {

		function __construct(){
			parent::__construct();
		}

		public function selectReporte($data){
			$strFechaInicial = strClean($data['fecha_inicial']); 
			$strFechaFinal = strClean($data['fecha_final']);
			$infoReporte = $this->selectICA($strFechaInicial,$strFechaFinal);
			
			return $infoReporte;
		}

		public function selectICA(string $strFechaInicial,string $strFechaFinal){
			$sql = "SELECT liq.id_industria AS liquidacion, rec.id_recibos AS reciboCaja, rec.fecha, liq.ageliquidado, liq.tercero, liq.valortotal AS valor
			FROM tesoreciboscaja AS rec 
			INNER JOIN tesoindustria AS liq 
			ON rec.id_recaudo = liq.id_industria
			WHERE rec.fecha BETWEEN '$strFechaInicial' AND '$strFechaFinal'
			AND liq.estado NOT IN ('N', 'R') AND rec.tipo = '2'
			ORDER BY liq.id_industria DESC";
			$request = $this->select_all($sql);
			foreach ($request as &$row) {

				$row['nombretercero'] = getNombreTercero($row['tercero']);
				$row['actividad'] = $this->getActividad($row['liquidacion']);
				$row['tipo_documento'] = $this->getTipoDocumento($row['tercero']);
				
				$direccionData = $this->getDireccion($row['tercero']);
				$row['direccion'] = $direccionData['direccion'];
				$row['telefono'] = $direccionData['telefono'];

			}
			return $request;
		}

		public function getActividad(string $liquidacion): string {
			$sql = "SELECT GROUP_CONCAT(codigociiu SEPARATOR ' - ') AS codigos_ciiu 
					FROM tesoindustria_ciiu 
					WHERE id_industria = ?";
			
			$request = $this->select($sql, [$liquidacion]);
			return $request['codigos_ciiu'] ?? '';
		}

		public function getTipoDocumento(string $tercero): string {
			
			if (empty($tercero)) {
				return '';
			}

			$tiposDocumento = [
				'11' => 'Registro civil de nacimiento',
				'12' => 'Tarjeta de identidad',
				'13' => 'Cédula de ciudadanía',
				'14' => 'Certificado Registraduría sin identificación',
				'22' => 'Cédula de extranjería',
				'31' => 'NIT (Número de Identificación Tributaria)',
				'33' => 'Identificación de extranjeros diferente a NIT asignado por la DIAN',
				'41' => 'Pasaporte',
				'42' => 'Documento de identificación extranjero',
				'43' => 'Sin identificación del exterior o para uso definido por la DIAN',
				'48' => 'Permiso por Protección Temporal (PPT)',
				'61' => 'Patrimonio Autónomo'
			];

			$sql = "SELECT tipodoc FROM terceros WHERE cedulanit = ?";
			$request = $this->select($sql, [$tercero]);
			
			$codigo = $request['tipodoc'] ?? '';

			return $tiposDocumento[$codigo] ?? $codigo;
		}

		public function getDireccion(string $tercero): array {
			if (empty($tercero)) {
				return ['direccion' => '', 'telefono' => ''];
			}

			$sql = "SELECT direccion, telefono FROM tesoestablecimiento WHERE cedulanit = ?";
			$request = $this->select($sql, [$tercero]);
			
			if (empty($request)) {
				$sql = "SELECT direccion, telefono, celular FROM terceros WHERE cedulanit = ?";
				$request = $this->select($sql, [$tercero]);
				
				if (!empty($request) && empty($request['telefono']) && !empty($request['celular'])) {
					$request['telefono'] = $request['celular'];
				}
			}
			
			return [
				'direccion' => $request['direccion'] ?? '',
				'telefono' => $request['telefono'] ?? ''
			];
		}

	}
?>
