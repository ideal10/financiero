<?php

	require_once 'PHPExcel/Classes/PHPExcel.php';//Incluir la libreria PHPExcel
	include 'PHPExcel/Classes/PHPExcel/IOFactory.php';// PHPExcel_IOFactory

    require_once './Librerias/vendor/autoload.php';
    require './vendor/autoload.php';

    use Laravel\Route;
    use Laravel\DB;

	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$objPHPExcel = new PHPExcel();// Crea un nuevo objeto PHPExcel
	$objReader = PHPExcel_IOFactory::createReader('Excel2007');// Leemos un archivo Excel 2007
	$objPHPExcel = $objReader->load("formatos/FORMATOS ALCALDIA.xlsx");
	$borders = array(
      'borders' => array(
        'allborders' => array(
          'style' => PHPExcel_Style_Border::BORDER_THIN,
          'color' => array('argb' => 'FF000000'),
        )
      ),
    );
	// Agregar Informacion
	//$sqlr="SELECT TB1.documento,TB1.direccion,TB2.avaluo,TB1.tipopredio,TB1.estratos,TB1.cedulacatastral,TB1.tot FROM tesopredios TB1, tesoprediosavaluos TB2 WHERE TB1.cedulacatastral=TB2.codigocatastral AND TB2.vigencia='$_POST[vigencias]' AND TB1.vigencia = TB2.vigencia";
    $sql = "
    SELECT
        pro.documento,
        i.direccion,
        a.valor_avaluo,
        i.predio_tipo_id,
        i.predio_estrato_id,
        p.codigo_catastro,
        a.tasa_por_mil,
        p.total,
        i.matricula_inmobiliaria,
        cde.codigo AS destino_economico
    FROM predios AS p
    INNER JOIN predio_avaluos a ON a.predio_id = p.id
    INNER JOIN predio_informacions i ON i.predio_id = p.id
    INNER JOIN predio_propietarios pro ON p.id = pro.predio_id
    INNER JOIN codigo_destino_economicos cde ON cde.id = i.codigo_destino_economico_id
    WHERE YEAR(a.vigencia) = ?
    AND pro.created_at LIKE ?
    AND i.direccion != ''
    GROUP BY p.codigo_catastro,pro.documento
    ORDER BY p.id
    ";

    $tenant_db = DB::connectWithDomain(Route::currentDomain());

    $stmt = $tenant_db->prepare($sql);

    // Crear los rangos de fecha para la vigencia

    $vigencia = $_POST['vigencias'];
    $likeDate = '%' . $_POST['vigencias'] . '%';

    $stmt->bind_param('ss', $vigencia, $likeDate);
    $stmt->execute();
    $result = $stmt->get_result();
    $request = $result->fetch_all(MYSQLI_ASSOC);

    $total = count($request);

	//$res=mysqli_query($linkbd, $sqlr);
	$xy=3;
	ini_set('max_execution_time', 7200);
	for ($i=0; $i < $total; $i++) {

		$sqlrt="SELECT tipodoc,apellido1,apellido2,nombre1,nombre2,razonsocial,direccion,depto,mnpio FROM terceros WHERE cedulanit='".$request[$i]['documento']."'";
		$rest=mysqli_query($linkbd, $sqlrt);
		$rowt = mysqli_fetch_row($rest);
		$sqlrf="SELECT depto,mnpio FROM configbasica ";
		$resf=mysqli_query($linkbd, $sqlrf);
		$rowf = mysqli_fetch_row($resf);
		/* $sqlrtp="SELECT tasapredial FROM tesoliquidapredial WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$row[5]' ";
		$restp=mysqli_query($linkbd, $sqlrtp);
		$rowtp = mysqli_fetch_row($restp);
		if($rowtp[0] == '')
		{
			$sqlrtp12="SELECT tasa FROM tesoprediosavaluos WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$row[5]' ";
			$restp12=mysqli_query($linkbd, $sqlrtp12);
			$rowtp = mysqli_fetch_row($restp12);
		} */
		$valimp=$request[$i]['valor_avaluo']*($request[$i]['tasa_por_mil']/1000);
        $tipre = $request[$i]['predio_tipo_id'];
		/* if ("$row[3]"=="urbano"){$tipre=2;}
		if ("$row[3]"=="rural"){$tipre=1;} */

		/* $sqlrPredialAnt = "SELECT cod_viejo FROM tesopredioscodcatastralnuevo WHERE cod_nuevo = '".$request[$i]['codigo_catastro']."'";
		$resPredialAnt=mysqli_query($linkbd, $sqlrPredialAnt);
		$rowPredialAnt = mysqli_fetch_row($resPredialAnt); */

		$npm = $rowf[0]."".$rowf[1]."".$request[$i]['codigo_catastro'];
		//$matriculoInmo = $rowf[0]."".$rowf[1]."".$rowPredialAnt[0];

        $porcentaje_participacion = round(100/$request[$i]['total'],2);

        $destinos_admitidos = ['A','B','C','D','E','F','G','H','I','J','K'];

        //buscar destino dentro de los admitidos, si no se encuentra asignar el valor 'K'
        $destino = in_array($request[$i]['destino_economico'], $destinos_admitidos) ? $request[$i]['destino_economico'] : 'K';

		$filbor="A".$xy.":V".$xy;
		$objPHPExcel-> getActiveSheet ()
        -> getStyle ($filbor)
		-> getFont ()
		-> setBold ( false )
      	-> setName ('Arial')
      	-> setSize ( 10 )
		-> getColor ()
		-> setRGB ('000000');
		$objPHPExcel->getActiveSheet()->getStyle($filbor)->applyFromArray($borders);
		$objPHPExcel->setActiveSheetIndex(0)
		->setCellValueExplicit ("A".$xy,  "1", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("B".$xy, $rowt[0], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("C".$xy, $request[$i]['documento'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("D".$xy, $rowt[1], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("E".$xy, $rowt[2], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("F".$xy, $rowt[3], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("G".$xy, $rowt[4], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("H".$xy, $rowt[5], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("I".$xy, $request[$i]['direccion'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("J".$xy, $rowf[0], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("K".$xy, $rowf[1], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("L".$xy, $request[$i]['valor_avaluo'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("M".$xy, "0", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("N".$xy, round($valimp,0), PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("O".$xy, $npm, PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("P".$xy, $request[$i]['codigo_catastro'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("Q".$xy, $request[$i]['matricula_inmobiliaria'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("R".$xy, "0", PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("S".$xy, $tipre, PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("T".$xy, $destino, PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("U".$xy, $request[$i]['total'], PHPExcel_Cell_DataType :: TYPE_STRING)
		->setCellValueExplicit ("V".$xy, $porcentaje_participacion, PHPExcel_Cell_DataType :: TYPE_STRING);
		$xy++;
	}
	// Renombrar Hoja
	//$objPHPExcel->getActiveSheet()->setTitle('Listado Asistencia');
	// Establecer la hoja activa, para que cuando se abra el documento se muestre primero.
	$objPHPExcel->setActiveSheetIndex(0);
	// Se modifican los encabezados del HTTP para indicar que se envia un archivo de Excel.
	header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
	header('Content-Disposition: attachment;filename="Formato Exogena 1476.xlsx"');
	header('Cache-Control: max-age=0');
	$objWriter = PHPExcel_IOFactory::createWriter($objPHPExcel, 'Excel2007');
	$objWriter->save('php://output');
	exit;
?>
