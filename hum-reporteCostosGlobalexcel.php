<?php
	require_once 'PHPExcel/Classes/PHPExcel.php';
	require "comun.inc";
	require "funciones.inc";
	
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	
	$objPHPExcel = new PHPExcel();
	//----Propiedades----
	$objPHPExcel->getProperties()
		->setCreator("SPID")
		->setLastModifiedBy("SPID")
		->setTitle("Liquidacion de Nomina")
		->setSubject("Nomina")
		->setDescription("Nomina")
		->setKeywords("Nomina")
		->setCategory("Gestion Humana");
	//----Cuerpo de Documento----
	
	
	$objAlign=$objPHPExcel->getActiveSheet()->getStyle('A1')->getAlignment(); 
	$objAlign->setHorizontal(PHPExcel_Style_Alignment::HORIZONTAL_CENTER);
	$objAlign->setVertical(PHPExcel_Style_Alignment::VERTICAL_CENTER);
	
	$objPHPExcel->setActiveSheetIndex(0)
		->setCellValue('A1', 'CODIGO')
		->setCellValue('B1', 'NOMBRE')
		->setCellValue('C1', 'CONSECUTIVO')
		->setCellValue('D1', 'UNIDAD EJECUTORA Ó DEPENDENCIA')
		->setCellValue('E1', 'DENOMINACIÓN DEL CARGOS')
		->setCellValue('F1', 'GRADO')
		->setCellValue('G1', 'CARGOS APROBADOS(Unidad )')
		->setCellValue('H1', 'CARGOS PROVISTOS(Unidad )')
		->setCellValue('I1', 'TIPO DE VINCULACIÓN')
		->setCellValue('J1', 'ASIGNACIÓN BÁSICA ANUAL(Pesos )')
		->setCellValue('K1', 'GASTOS DE REPRESENTACIÓN ANUAL(Pesos )')
		->setCellValue('L1', 'PRIMA TÉCNICA ANUAL(Pesos )')
		->setCellValue('M1', 'PRIMA DE GESTIÓN ANUAL(Pesos )')
		->setCellValue('N1', 'PRIMA DE LOCALIZACIÓN ANUAL(Pesos )')
		->setCellValue('O1', 'PRIMA DE COORDINACIÓN ANUAL(Pesos )')
		->setCellValue('P1', 'PRIMA DE RIESGO ANUAL(Pesos )')
		->setCellValue('Q1', 'PRIMA EXTRAORDINARIA ANUAL(Pesos )')
		->setCellValue('R1', 'PRIMA O SUBSID ALIMENTAC ANUAL(Pesos )')
		->setCellValue('S1', 'AUXILIO DE TRANSPORTE ANUAL(Pesos )')
		->setCellValue('T1', 'PRIMA DE ANTIGÜEDAD ANUAL(Pesos )')
		->setCellValue('U1', 'BONIFICACIÓN DIRECCIÓN ANUAL(Pesos )')
		->setCellValue('V1', 'PRIMA DE SERVICIOS ANUAL(Pesos )')
		->setCellValue('W1', 'PRIMA DE NAVIDAD ANUAL(Pesos )')
		->setCellValue('X1', 'BONIFIC POR SERVICIOS ANUAL(Pesos )')
		->setCellValue('Y1', 'BONIFIC DE RECREACIÓN ANUAL(Pesos )')
		->setCellValue('Z1', 'BONIFIC GESTIÓN TERRITORIA ANUAL(Pesos )')
		->setCellValue('AA1', 'PRIMA DE VACACIONES ANUAL(Pesos )')
		->setCellValue('AB1', 'OTRAS PRIMAS ANUAL(Pesos )')
		->setCellValue('AC1', 'CESANTÍAS ANUAL(Pesos )')
		->setCellValue('AD1', 'INTERESES SOBRE CESANTÍAS ANUAL(Pesos )');

	if(isset($_POST['fecha']) && isset($_POST['fecha2'])){
		if(!empty($_POST['fecha']) && !empty($_POST['fecha2'])){
		
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
			$f1="$fecha[3]-$fecha[2]-$fecha[1]";
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'],$fecha);
			$f2="$fecha[3]-$fecha[2]-$fecha[1]";

			$datos = [];

			$sql ="SELECT 
				MAX(CASE WHEN valor = '6' THEN descripcion END) AS tercero,
				MAX(CASE WHEN valor = '1' THEN descripcion END) AS cargo_id
			FROM hum_funcionarios
			WHERE estado = 'S' AND valor IN ('6', '1')
			GROUP BY codfun
			UNION
			SELECT tercero, cargo_id
			FROM hum_contratos
			ORDER BY tercero";
			$res = mysqli_query($linkbd,$sql);
			while($row = ($res ? mysqli_fetch_assoc($res) : null)){
				$sql1 = "SELECT nombrecargo, tipo, grado FROM planaccargos WHERE codcargo = {$row['cargo_id']}";
				$res1 = mysqli_query($linkbd,$sql1);
				$row1 = ($res1 ? mysqli_fetch_assoc($res1) : null);
				$cargoId = $row['cargo_id']; 
				$datos[$cargoId]['nomCargo'] = $row1['nombrecargo'];
				$datos[$cargoId]['tipoCargo'] = $row1['tipo'];
				$datos[$cargoId]['gradoCargo'] = $row1['grado'];
				if (!isset($datos[$cargoId]['total'])) {
					$datos[$cargoId]['total'] = 0;
				}
				$bandera = 0;
				$sql2 = "SELECT det.tipo, det.tercero, det.valordevengado, det.cc FROM tesoegresosnomina_det AS det 
				INNER JOIN tesoegresosnomina AS cab ON det.id_egreso = cab.id_egreso
				WHERE cab.tercero = '{$row['tercero']}' 
				AND cab.fecha BETWEEN '$f1' AND '$f2'
				AND det.tipo NOT IN ('DS', 'F', 'SR', 'SE', 'PR', 'PE', 'FS')"; 
				$res2 = mysqli_query($linkbd,$sql2);
				while($row2 = ($res2 ? mysqli_fetch_assoc($res2) : null)){
					$datos[$cargoId]['cc'] = $row2['cc'];
					switch ($row2['tipo']){
						case '01':
						case '02':
						case '45':
							if (!isset($datos[$cargoId]['salario'])) {
								$datos[$cargoId]['salario'] = 0;
							}
							$datos[$cargoId]['salario'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '03':
							if (!isset($datos[$cargoId]['gastosR'])) {
								$datos[$cargoId]['gastosR'] = 0;
							}
							$datos[$cargoId]['gastosR'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '04':
							if (!isset($datos[$cargoId]['auxAlimentacion'])) {
								$datos[$cargoId]['auxAlimentacion'] = 0;
							}
							$datos[$cargoId]['auxAlimentacion'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '05':
							if (!isset($datos[$cargoId]['auxTransporte'])) {
								$datos[$cargoId]['auxTransporte'] = 0;
							}
							$datos[$cargoId]['auxTransporte'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '06':
							if (!isset($datos[$cargoId]['primaServicios'])) {
								$datos[$cargoId]['primaServicios'] = 0;
							}
							$datos[$cargoId]['primaServicios'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '07':
							if (!isset($datos[$cargoId]['boniServicios'])) {
								$datos[$cargoId]['boniServicios'] = 0;
							}
							$datos[$cargoId]['boniServicios'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '15':
							if (!isset($datos[$cargoId]['primaNavidad'])) {
								$datos[$cargoId]['primaNavidad'] = 0;
							}
							$datos[$cargoId]['primaNavidad'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '16':
							if (!isset($datos[$cargoId]['primaVacaciones'])) {
								$datos[$cargoId]['primaVacaciones'] = 0;
							}
							$datos[$cargoId]['primaVacaciones'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '17':
							if (!isset($datos[$cargoId]['viaticos'])) {
								$datos[$cargoId]['viaticos'] = 0;
							}
							$datos[$cargoId]['viaticos'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '27':
							if (!isset($datos[$cargoId]['cesantias'])) {
								$datos[$cargoId]['cesantias'] = 0;
							}
							$datos[$cargoId]['cesantias'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '40':
						case '41':
							if (!isset($datos[$cargoId]['vacaciones'])) {
								$datos[$cargoId]['vacaciones'] = 0;
							}
							$datos[$cargoId]['vacaciones'] += $row2['valordevengado'];
							$bandera = 1;break;
						/* case '41':
							if (!isset($datos[$cargoId]['indemVacaciones'])) {
								$datos[$cargoId]['indemVacaciones'] = 0;
							}
							$datos[$cargoId]['indemVacaciones'] += $row2['valordevengado'];
							$bandera = 1;break; */
						case '42':
							if (!isset($datos[$cargoId]['boniEspecialRecre'])) {
								$datos[$cargoId]['boniEspecialRecre'] = 0;
							}
							$datos[$cargoId]['boniEspecialRecre'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '43':
							if (!isset($datos[$cargoId]['boniGestionTerri'])) {
								$datos[$cargoId]['boniGestionTerri'] = 0;
							}
							$datos[$cargoId]['boniGestionTerri'] += $row2['valordevengado'];
							$bandera = 1;break;
						case '47':
							if (!isset($datos[$cargoId]['boniDireccion'])) {
								$datos[$cargoId]['boniDireccion'] = 0;
							}
							$datos[$cargoId]['boniDireccion'] += $row2['valordevengado'];
							$bandera = 1;break;
					}
				}
				if ($bandera == 1){
					$datos[$cargoId]['total']++;
				}
			}
			foreach ($datos as $cargo) {
				$cantidad += $cargo['total'];
			}
			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A2', '90')
			->setCellValue('B2', 'TOTAL CARGOS')
			->setCellValue('G2', $cantidad)
			->setCellValue('H2', $cantidad);
			
			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A3', '90')
			->setCellValue('B3', 'TOTAL CARGOS')
			->setCellValue('C3', '000')
			->setCellValue('D3', 'NA')
			->setCellValue('E3', 'NA')
			->setCellValue('F3', 'NA')
			->setCellValue('G3', $cantidad)
			->setCellValue('H3', $cantidad)
			->setCellValue('I3', 'NA')
			->setCellValue('J3', '0')
			->setCellValue('K3', '0')
			->setCellValue('L3', '0')
			->setCellValue('M3', '0')
			->setCellValue('N3', '0')
			->setCellValue('O3', '0')
			->setCellValue('P3', '0')
			->setCellValue('Q3', '0')
			->setCellValue('R3', '0')
			->setCellValue('S3', '0')
			->setCellValue('T3', '0')
			->setCellValue('U3', '0')
			->setCellValue('V3', '0')
			->setCellValue('W3', '0')
			->setCellValue('X3', '0')
			->setCellValue('Y3', '0')
			->setCellValue('Z3', '0')
			->setCellValue('AA3', '0')
			->setCellValue('AB3', '0')
			->setCellValue('AC3', '0')
			->setCellValue('AD3', '0');

			$objPHPExcel->setActiveSheetIndex(0)
			->setCellValue('A4', '1')
			->setCellValue('B4', 'SUMATORIA PLANTA')
			->setCellValue('E4', 'N/A')
			->setCellValue('F4', 'N/A')
			->setCellValue('G4', $cantidad)
			->setCellValue('H4', $cantidad)
			->setCellValue('J4', '0')
			->setCellValue('K4', '0')
			->setCellValue('L4', '0')
			->setCellValue('M4', '0')
			->setCellValue('N4', '0')
			->setCellValue('O4', '0')
			->setCellValue('P4', '0')
			->setCellValue('Q4', '0')
			->setCellValue('R4', '0')
			->setCellValue('S4', '0')
			->setCellValue('T4', '0')
			->setCellValue('U4', '0')
			->setCellValue('V4', '0')
			->setCellValue('W4', '0')
			->setCellValue('X4', '0')
			->setCellValue('Y4', '0')
			->setCellValue('Z4', '0')
			->setCellValue('AA4', '0')
			->setCellValue('AB4', '0')
			->setCellValue('AC4', '0')
			->setCellValue('AD4', '0');
			uasort($datos, function($a, $b) {
				return strcmp($a['tipoCargo'], $b['tipoCargo']);
			});
			$cargoIni = '';$ii = 4;
			foreach ($datos as $cargoId => $info) {
				$tipoCargo = ($info['tipoCargo'] ?? 'N/A');
				switch ($tipoCargo){
					case '1.02': $tipoCargoN = 'DIRECTIVO';break;
					case '1.08': $tipoCargoN = 'PROFESIONAL';break;
					case '1.10': $tipoCargoN = 'TÉCNICO';break;
					case '1.12': $tipoCargoN = 'ASISTENCIAL';break;
				}
				if($cargoIni != $tipoCargo){
					$i = 0;
					$cantIndi = 0;
					foreach ($datos as $cargoId => $cargo) {
						if (isset($cargo['tipoCargo']) && $cargo['tipoCargo'] == $tipoCargo) {
							$cantIndi += $cargo['total']; 
						}
					}
					$objPHPExcel->setActiveSheetIndex(0)
					->setCellValueExplicit ("A$ii", $tipoCargo, PHPExcel_Cell_DataType :: TYPE_STRING)
					->setCellValue("B$ii", $tipoCargoN)
					->setCellValueExplicit ("G$ii", $cantIndi, PHPExcel_Cell_DataType :: TYPE_STRING)
					->setCellValueExplicit ("H$ii", $cantIndi, PHPExcel_Cell_DataType :: TYPE_STRING);
					$cargoIni = $tipoCargo;$ii++;
				}
				$i++;
				$contador = str_pad($i, 3, '0', STR_PAD_LEFT);
				$nombrecc = nombrecentrocosto($info['cc']);
				$nomCargo = $info['nomCargo'];
				$grado = $info['gradoCargo'];
				$totalCargo = $info['total'];
				$salario = $info['salario'];
				$subAlimentacion = $info['auxAlimentacion'] ?? 0;
				$subTransporte = $info['auxTransporte'] ?? 0;
				$primaServicios = $info['primaServicios'] ?? 0;
				$primaNavidad = $info['primaNavidad'] ?? 0;
				$boniServicios = $info['boniServicios'] ?? 0;
				$boniDireccion = $info['boniDireccion'] ?? 0;
				$boniEspecialRecre = $info['boniEspecialRecre'] ?? 0;
				$boniGestionTerri = $info['boniGestionTerri'] ?? 0;
				$vacaciones = $info['vacaciones'] ?? 0;

				$objPHPExcel->setActiveSheetIndex(0)
				->setCellValueExplicit ("A$ii", $tipoCargo, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("B$ii", $tipoCargoN, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("C$ii", $contador, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("D$ii", $nombrecc, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("E$ii", $nomCargo, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("F$ii", $grado, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("G$ii", $totalCargo, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("H$ii", $totalCargo, PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("I$ii", '', PHPExcel_Cell_DataType :: TYPE_STRING)
				->setCellValueExplicit ("J$ii", $salario, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("K$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("L$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("M$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("N$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("O$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("P$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Q$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("R$ii", $subAlimentacion, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("S$ii", $subTransporte, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("T$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("U$ii", $boniDireccion, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("V$ii", $primaServicios, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("W$ii", $primaNavidad, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("X$ii", $boniServicios, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Y$ii", $boniEspecialRecre, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("Z$ii", $boniGestionTerri, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("AA$ii", $vacaciones, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("AB$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("AC$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC)
				->setCellValueExplicit ("AD$ii", 0, PHPExcel_Cell_DataType :: TYPE_NUMERIC);
				$ii++;
			}
		}
	}
	//----Propiedades de la hoja 1
	$objPHPExcel->getActiveSheet()->getColumnDimension('A')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('B')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('C')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('D')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('E')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('F')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('G')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('H')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('I')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('J')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('K')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('L')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('M')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('N')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('O')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('P')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('Q')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('R')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('S')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('T')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('U')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('V')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('W')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('X')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('Y')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('Z')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('AA')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('AB')->setAutoSize(true);
	$objPHPExcel->getActiveSheet()->getColumnDimension('AC')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->getColumnDimension('AD')->setAutoSize(true); 
	$objPHPExcel->getActiveSheet()->setTitle('Detallado');
	
	
	
	
	
	$objPHPExcel->setActiveSheetIndex(0);

//----Guardar documento----
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment;filename="Nomina.xls"');
header('Cache-Control: max-age=0');
 
$objWriter=PHPExcel_IOFactory::createWriter($objPHPExcel,'Excel5');
$objWriter->save('php://output');
exit;

?>