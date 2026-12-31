<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

	require_once("tcpdf2/tcpdf_include.php");
	mitoteam\jpgraph\MtJpGraph::load('bar');
	require('comun.inc');
	require ('funciones.inc');
	require ('funcionesSP.inc.php');
	ini_set('max_execution_time',99999999);
	if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
	class MYPDF extends TCPDF {
		public function Header() {
			$this->SetFillColor(246, 253, 255);
			$this->Rect(0, 0, 210, 297, 'F');
			$this->SetFillColor(0, 0, 0);
		}
		public function Footer() {}
	}
	$orientacion = 'P';	//vertical
	$unidadpdf = 'mm';	//unidad de medida
	$tamanohoja = 'A4';	//tamaño de la hoja
	$unicode = true;	//Formato Unicode
	$format = 'UTF-8';	//codificación formato caracteres
	$tablacon = false;	//se va a agregar la pagina a una tabla de contenido
	$pdf = new MYPDF($orientacion,$unidadpdf,$tamanohoja , $unicode, $format, $tablacon);
	$pdf->SetDocInfoUnicode (true);
	// set document information
	$pdf->SetCreator(PDF_CREATOR);
	$pdf->SetAuthor('IDEAL10');
	$pdf->SetTitle('Factura');
	$pdf->SetSubject('Factura');
	$pdf->SetKeywords('');
	$pdf->SetMargins(0, 0, 0);
	$pdf->SetHeaderMargin(0);
	$pdf->SetFooterMargin(0);
	$pdf->SetAutoPageBreak(TRUE, 0);
	if (@file_exists(__DIR__.'/lang/spa.php')) 
	{
		require_once(__DIR__.'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	ini_set('max_execution_time', 0);
	set_time_limit(0);
	$yy=0;
	$xx=0;
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	$facturas = json_decode($_POST['facturas'],true);
	$numcorte = $_POST['idCorte'];
	$sqlcorte = "SELECT fecha_impresion,fecha_inicial,fecha_final,fecha_corte,version_tarifa,fecha_limite_pago FROM srvcortes WHERE numero_corte = '$numcorte'";
	$rescorte = mysqli_query($linkbd,$sqlcorte);
	$rowcorte = $rescorte instanceof \mysqli_result ? mysqli_fetch_row($rescorte) : null;
	
	$fechaimpresion = date('d/m/Y',strtotime($rowcorte[0]));
	$fechainicial = date('d/m/Y',strtotime($rowcorte[1]));
	$fechafinal = date('d/m/Y',strtotime($rowcorte[2]));
	$fechasuspension = date('d/m/Y',strtotime($rowcorte[3]));
	$periodofac = $fechainicial.' al '.$fechafinal;
	$fecha_limite = date('d/m/Y',strtotime($rowcorte[5]));
	$fecha_limite2 = (string) $rowcorte[5];
	$corteAnterior = $numcorte - 1;
	if (is_array($facturas) == false) {
		$facturas = [$facturas];
	}

	$facturas_limpias = array_map(intval(...), $facturas);
	$lista_facturas = implode(',', $facturas_limpias);

	$sqlDatosUsuario = "SELECT DISTINCT num_factura, nombre_suscriptor, cod_usuario, id_ruta, cliente, estado FROM srvfacturas WHERE num_factura IN ($lista_facturas)";
	$rowDatosUsuario = ($legacyQueryResult = mysqli_query($linkbd, $sqlDatosUsuario)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosUsuarios = array_column($rowDatosUsuario, null, 'num_factura');

	$todosLosClientes = array_column($rowDatosUsuario, 'cliente');
	$lista_clientes = implode(',', $todosLosClientes);
	
	$sqlclientes = "SELECT id, id_estrato, id_tercero, id_barrio, cod_catastral, estado FROM srvclientes WHERE id IN ($lista_clientes)";
	$rowClientes = ($legacyQueryResult = mysqli_query($linkbd, $sqlclientes)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosClientes = array_column($rowClientes, null, 'id');

	$sqlBarrios = "SELECT id, nombre FROM srvbarrios ORDER BY id";
	$rowBarrios = ($legacyQueryResult = mysqli_query($linkbd, $sqlBarrios)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosBarrios = array_column($rowBarrios, null, 'id');

	$sqlDirecciones = "SELECT id_cliente, direccion FROM srvdireccion_cliente WHERE id_cliente IN ($lista_clientes)";
	$rowDirecciones = ($legacyQueryResult = mysqli_query($linkbd, $sqlDirecciones)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosDirecciones = array_column($rowDirecciones, null, 'id_cliente');

	$sqlEstratos = "SELECT id, descripcion, tipo, sub_contri FROM srvestratos ORDER BY id ASC";
	$rowEstratos = ($legacyQueryResult = mysqli_query($linkbd, $sqlEstratos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosEstratos = array_column($rowEstratos, null, 'id');

	$sqlUsosDeSuelos = "SELECT id, nombre FROM srvtipo_uso ORDER BY id ASC";
	$rowUsosDeSuelos = ($legacyQueryResult = mysqli_query($linkbd, $sqlUsosDeSuelos)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosUsosDeSuelos = array_column($rowUsosDeSuelos, null, 'id');

	$sqlAsignaServicios = "SELECT id_clientes, id_medidor, id_estrato FROM srvasignacion_servicio WHERE id_clientes IN ($lista_clientes) AND id_servicio = '1'";
	$rowAsignaServicios = ($legacyQueryResult = mysqli_query($linkbd, $sqlAsignaServicios)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosAsignaServicios = array_column($rowAsignaServicios, null, 'id_clientes');

	$sqlAcuerdosPago = "SELECT num_factura, SUM(acuerdo_pago) AS valor_acuerdo FROM srvfacturas WHERE num_factura IN ($lista_facturas) GROUP BY num_factura";
	$rowAcuerdosPago = ($legacyQueryResult = mysqli_query($linkbd, $sqlAcuerdosPago)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosAcuerdosPago = array_column($rowAcuerdosPago, null, 'num_factura');

	$sqlservicio1 = "SELECT deuda_anterior, interes_mora, venta_medidor, desincentivo, SUM(acuerdo_pago), descuento FROM srvfacturas WHERE num_factura = '$numfac' AND id_servicio = '1'";

	$sqlOtrosCobrosAc = "SELECT num_factura, deuda_anterior, interes_mora, venta_medidor, desincentivo, descuento FROM srvfacturas WHERE num_factura IN ($lista_facturas) AND id_servicio = 1";
	$rowOtrosCobrosAc = ($legacyQueryResult = mysqli_query($linkbd, $sqlOtrosCobrosAc)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosOtrosCobrosAc = array_column($rowOtrosCobrosAc, null, 'num_factura');

	$sqlOtrosCobrosAlc = "SELECT num_factura, deuda_anterior, interes_mora, venta_medidor, desincentivo, descuento FROM srvfacturas WHERE num_factura IN ($lista_facturas) AND id_servicio = 2";
	$rowOtrosCobrosAlc = ($legacyQueryResult = mysqli_query($linkbd, $sqlOtrosCobrosAlc)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosOtrosCobrosAlc = array_column($rowOtrosCobrosAlc, null, 'num_factura');

	$sqlOtrosCobrosAseo = "SELECT num_factura, deuda_anterior, interes_mora, venta_medidor, desincentivo, descuento FROM srvfacturas WHERE num_factura IN ($lista_facturas) AND id_servicio = 3";
	$rowOtrosCobrosAseo = ($legacyQueryResult = mysqli_query($linkbd, $sqlOtrosCobrosAseo)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosOtrosCobrosAseo = array_column($rowOtrosCobrosAseo, null, 'num_factura');
	
	$sqlLecturasAntAcu = "SELECT id_cliente, lectura_medidor, consumo FROM srvlectura WHERE corte = $corteAnterior AND id_cliente IN ($lista_clientes) AND id_servicio = 1";
	$rowLecturasAntAcu = ($legacyQueryResult = mysqli_query($linkbd, $sqlLecturasAntAcu)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosLecturasAntAcu = array_column($rowLecturasAntAcu, null, 'id_cliente');

	$sqlLecturasActAcu = "SELECT id_cliente, lectura_medidor, consumo FROM srvlectura WHERE corte = $numcorte AND id_cliente IN ($lista_clientes) AND id_servicio = 1";
	$rowLecturasActAcu = ($legacyQueryResult = mysqli_query($linkbd, $sqlLecturasActAcu)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosLecturasActAcu = array_column($rowLecturasActAcu, null, 'id_cliente');

	/* $sqlLecturasAntAlc = "SELECT id_cliente, lectura_medidor, consumo FROM srvlectura WHERE corte = $corteAnterior AND id_cliente IN ($lista_clientes) AND id_servicio = 2";
	$rowLecturasAntAlc = mysqli_fetch_all(mysqli_query($linkbd, $sqlLecturasAntAlc), MYSQLI_ASSOC);
	$datosLecturasAntAlc = array_column($rowLecturasAntAlc, null, 'id_cliente'); */

	$sqlLecturasActAlc = "SELECT id_cliente, lectura_medidor, consumo FROM srvlectura WHERE corte = $numcorte AND id_cliente IN ($lista_clientes) AND id_servicio = 2";
	$rowLecturasActAlc = ($legacyQueryResult = mysqli_query($linkbd, $sqlLecturasActAlc)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosLecturasActAlc = array_column($rowLecturasActAlc, null, 'id_cliente');

	$sqlTarifasAcu = "SELECT id_estrato, rango_final, costo_unidad, subsidio, contribucion FROM srvtarifas WHERE id_servicio = 1 AND version = $rowcorte[4] AND estado = 'S' ORDER BY id_estrato, rango_final ASC";
	$rowTarifasAcu = ($legacyQueryResult = mysqli_query($linkbd, $sqlTarifasAcu)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$tarifasPorEstratoAcu = [];
	foreach ($rowTarifasAcu as $tarifa) {
		$estrato = $tarifa['id_estrato'];
		$tarifasPorEstratoAcu[$estrato][] = $tarifa;
	}

	$sqlTarifasAlc = "SELECT id_estrato, rango_final, costo_unidad, subsidio, contribucion FROM srvtarifas WHERE id_servicio = 2 AND version = $rowcorte[4] AND estado = 'S' ORDER BY id_estrato, rango_final ASC";
	$rowTarifasAlc = ($legacyQueryResult = mysqli_query($linkbd, $sqlTarifasAlc)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$tarifasPorEstratoAlc = [];
	foreach ($rowTarifasAlc as $tarifa) {
		$estrato = $tarifa['id_estrato'];
		$tarifasPorEstratoAlc[$estrato][] = $tarifa;
	}

	$sqlFacturasAcu = "SELECT num_factura, cargo_f, subsidio_cf, contribucion_cf, consumo_b, subsidio_cb, contribucion_cb, consumo_c, subsidio_cc, contribucion_cc, consumo_s, subsidio_cs, contribucion_cs FROM srvfacturas WHERE num_factura IN ($lista_facturas) AND id_servicio = 1";
	$rowFacturasAcu = ($legacyQueryResult = mysqli_query($linkbd, $sqlFacturasAcu)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosFacturasAcu = array_column($rowFacturasAcu, null, 'num_factura');

	$sqlFacturasAlc = "SELECT num_factura, cargo_f, subsidio_cf, contribucion_cf, consumo_b, subsidio_cb, contribucion_cb, consumo_c, subsidio_cc, contribucion_cc, consumo_s, subsidio_cs, contribucion_cs FROM srvfacturas WHERE num_factura IN ($lista_facturas) AND id_servicio = 2";
	$rowFacturasAlc = ($legacyQueryResult = mysqli_query($linkbd, $sqlFacturasAlc)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosFacturasAlc = array_column($rowFacturasAlc, null, 'num_factura');

	$sqlFacturasAseo = "SELECT num_factura, cargo_f, subsidio_cf, contribucion_cf, consumo_b, subsidio_cb, contribucion_cb, consumo_c, subsidio_cc, contribucion_cc, consumo_s, subsidio_cs, contribucion_cs FROM srvfacturas WHERE num_factura IN ($lista_facturas) AND id_servicio = 3";
	$rowFacturasAseo = ($legacyQueryResult = mysqli_query($linkbd, $sqlFacturasAseo)) instanceof \mysqli_result ? mysqli_fetch_all($legacyQueryResult, MYSQLI_ASSOC) : [];
	$datosFacturasAseo = array_column($rowFacturasAseo, null, 'num_factura');

	foreach($facturas as $numfac) {
		$pdf->AddPage();
		//CARGAR INFORMACIÓN
		{
			if (isset($datosUsuarios[$numfac])) {
				$nomcliente = $datosUsuarios[$numfac]['nombre_suscriptor'];
				$codcliente = $datosUsuarios[$numfac]['cod_usuario'];
				$codruta = $datosUsuarios[$numfac]['id_ruta'];
				$idcliente = $datosUsuarios[$numfac]['cliente'];
				$estadocliente = $datosUsuarios[$numfac]['estado'];
			} else {
				$nomcliente = "Nombre no encontrado";
				$codcliente =  "Código no encontrado";
				$codruta =  "Ruta no encontrada";
				$idcliente =  "";
				$estadocliente = "N/A";
			}

			if (isset($datosClientes[$idcliente])) {
				$idbarrio = $datosClientes[$idcliente]['id_barrio'];
				$codcatastral =  $datosClientes[$idcliente]['cod_catastral'];
				$idestrato = $datosClientes[$idcliente]['id_estrato'];
			} else {
				$idbarrio = "Barrio no encontrado";
				$codcatastral =  "N/A";
				$idestrato = "N/A";
			}

			$nombarrio = $datosBarrios[$idbarrio]['nombre'];

			$direccionpredio = $datosDirecciones[$idcliente]['direccion'];
			$direccionenvio = $datosDirecciones[$idcliente]['direccion'];

			$estrato = $datosEstratos[$idestrato]['descripcion'];
			$tipoestrato = $datosEstratos[$idestrato]['tipo'];
			$porcentaje_sub_des = $datosEstratos[$idestrato]['sub_contri'];

			$usosuelo = $datosUsosDeSuelos[$tipoestrato]['nombre'];

			if (isset($datosAsignaServicios[$idcliente])) {
				$serialmedidor = $datosAsignaServicios[$idcliente]['id_medidor'];
				$idestrato = $datosAsignaServicios[$idcliente]['id_estrato'];
				$diametromedidor = "";
				$marcamedidor = "";
				$fechainsmedidor = "";
			} else {
				$serialmedidor = "N/A";
				$diametromedidor = "";
				$marcamedidor = "";
				$fechainsmedidor = "";
			}

			$promedio = 0;
			$divprom = 0;

			//Otros Pagos
			$saldosOtrosPagos = 0;
			$zyx = 0;
			$valor_otros[$zyx] = 0;
			$concepto_otros[$zyx] = '';
			$valor_ap = 0;
			$saldo_ap = 0;
			
			if (isset($datosAcuerdosPago[$numfac])) {
				$valor_ap = $datosAcuerdosPago[$numfac]['valor_acuerdo'];

				if ($valor_ap > 0) {
					$sqlAcuerdoSaldo = "SELECT (valor_acuerdo-valor_liquidado) FROM srv_acuerdo_cab WHERE id_cliente = '$idcliente' AND estado_acuerdo = 'Activo'";
					$rowAcuerdoSaldo = ($legacyQueryResult = mysqli_query($linkbd, $sqlAcuerdoSaldo)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

					if ($rowAcuerdoSaldo != null) {
						$saldo_ap = $rowAcuerdoSaldo[0];
					} else {
						$saldo_ap = 0;
					}
				} else {
					$saldo_ap = 0;
				}
			} else {
				$valor_ap = 0;
			}

			if($datosOtrosCobrosAc[$numfac]['deuda_anterior'] != 0){
				$concepto_otros[$zyx] = "SALDO ACUEDUCTO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAc[$numfac]['deuda_anterior'];
				$saldosOtrosPagos += $datosOtrosCobrosAc[$numfac]['deuda_anterior'];
				$zyx++;
			}
			
			if($datosOtrosCobrosAc[$numfac]['interes_mora'] > 0){
				$concepto_otros[$zyx] = "INTERES ACUEDUCTO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAc[$numfac]['interes_mora'];
				$saldosOtrosPagos += $datosOtrosCobrosAc[$numfac]['interes_mora'];
				$zyx++;
			}
			
			if($datosOtrosCobrosAc[$numfac]['venta_medidor'] > 0){
				$concepto_otros[$zyx] = "OTROS COBROS ACUEDUCTO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAc[$numfac]['venta_medidor'];
				$saldosOtrosPagos += $datosOtrosCobrosAc[$numfac]['venta_medidor'];
				$zyx++;
			}

			if($datosOtrosCobrosAc[$numfac]['desincentivo'] > 0){
				$concepto_otros[$zyx] = "DESINCENTIVO ACUEDUCTO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAc[$numfac]['desincentivo'];
				$saldosOtrosPagos += $datosOtrosCobrosAc[$numfac]['desincentivo'];
				$zyx++;
			}

			if($datosOtrosCobrosAc[$numfac]['descuento'] > 0){
				$concepto_otros[$zyx] = "DESCUENTO ACUEDUCTO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAc[$numfac]['descuento'];
				$saldosOtrosPagos -= $datosOtrosCobrosAc[$numfac]['descuento'];
				$zyx++;
			}

			if($datosOtrosCobrosAlc[$numfac]["deuda_anterior"] != 0){
				$concepto_otros[$zyx] = "SALDO ALCANTARILLADO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAlc[$numfac]["deuda_anterior"];
				$saldosOtrosPagos += $datosOtrosCobrosAlc[$numfac]["deuda_anterior"];
				$zyx++;
			}
			
			if($datosOtrosCobrosAlc[$numfac]["interes_mora"] > 0){
				$concepto_otros[$zyx] = "INTERES ALCANTARILLADO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAlc[$numfac]["interes_mora"];
				$saldosOtrosPagos += $datosOtrosCobrosAlc[$numfac]["interes_mora"];
				$zyx++;
			}
			
			if($datosOtrosCobrosAlc[$numfac]["venta_medidor"] > 0){
				$concepto_otros[$zyx] = "OTROS COBROS ALCANTARILLADO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAlc[$numfac]["venta_medidor"];
				$saldosOtrosPagos += $datosOtrosCobrosAlc[$numfac]["venta_medidor"];
				$zyx++;
			}

			if($datosOtrosCobrosAlc[$numfac]["desincentivo"] > 0){
				$concepto_otros[$zyx] = "DESINCENTIVO ALCANTARILLADO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAlc[$numfac]["desincentivo"];
				$saldosOtrosPagos += $datosOtrosCobrosAlc[$numfac]["desincentivo"];
				$zyx++;
			}

			if($datosOtrosCobrosAlc[$numfac]["descuento"] > 0){
				$concepto_otros[$zyx] = "DESCUENTO ALCANTARILLADO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAlc[$numfac]["descuento"];
				$saldosOtrosPagos -= $datosOtrosCobrosAlc[$numfac]["descuento"];
				$zyx++;
			}

			/* Aseo otros cobros */

			if($datosOtrosCobrosAseo[$numfac]["deuda_anterior"] != 0){
				$concepto_otros[$zyx] = "SALDO ASEO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAseo[$numfac]["deuda_anterior"];
				$saldosOtrosPagos += $datosOtrosCobrosAseo[$numfac]["deuda_anterior"];
				$zyx++;
			}
			
			if($datosOtrosCobrosAseo[$numfac]["interes_mora"] > 0){
				$concepto_otros[$zyx] = "INTERES ASEO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAseo[$numfac]["interes_mora"];
				$saldosOtrosPagos += $datosOtrosCobrosAseo[$numfac]["interes_mora"];
				$zyx++;
			}
			
			if($datosOtrosCobrosAseo[$numfac]["venta_medidor"] > 0){
				$concepto_otros[$zyx] = "OTROS COBROS ASEO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAseo[$numfac]["venta_medidor"];
				$saldosOtrosPagos += $datosOtrosCobrosAseo[$numfac]["venta_medidor"];
				$zyx++;
			}

			if($datosOtrosCobrosAseo[$numfac]["desincentivo"] > 0){
				$concepto_otros[$zyx] = "DESINCENTIVO ASEO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAseo[$numfac]["desincentivo"];
				$saldosOtrosPagos += $datosOtrosCobrosAseo[$numfac]["desincentivo"];
				$zyx++;
			}

			if($datosOtrosCobrosAseo[$numfac]["descuento"] > 0){
				$concepto_otros[$zyx] = "DESCUENTO ASEO: ";
				$valor_otros[$zyx] = $datosOtrosCobrosAseo[$numfac]["descuento"];
				$saldosOtrosPagos -= $datosOtrosCobrosAseo[$numfac]["descuento"];
				$zyx++;
			}
		

			$FacturasVencidas = 0;

			if ($datosOtrosCobrosAc[$numfac]["deuda_anterior"] > 0 || $datosOtrosCobrosAlc[$numfac]["deuda_anterior"] > 0 || $datosOtrosCobrosAseo[$numfac]["deuda_anterior"] > 0) {
				$sqlFacturasVencidas = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = '$idcliente' AND id_corte < '$numcorte' ORDER BY id_corte DESC ";
				$resFacturasVencidas = mysqli_query($linkbd, $sqlFacturasVencidas);
				while ($rowFacturasVencidas = $resFacturasVencidas instanceof \mysqli_result ? mysqli_fetch_row($resFacturasVencidas) : null){
	
					if ($rowFacturasVencidas[0] == 'V') {
						$FacturasVencidas += 1;
					}
					else {
						break;
					}
				}
			}

			
			//ACUEDUCTO
			{
				$lectura2 = $datosLecturasAntAcu[$idcliente]['lectura_medidor'];
				$valconsumo1 = $datosLecturasActAcu[$idcliente]['consumo'];
				$lectura1 = $datosLecturasActAcu[$idcliente]['lectura_medidor'];
				$contari = 0;
				$i = 1;

				// Verificamos si existen tarifas configuradas para el estrato de este usuario
				if (isset($tarifasPorEstratoAcu[$idestrato])) {
					
					foreach ($tarifasPorEstratoAcu[$idestrato] as $tarifa) {
						
						// --- RANGO 1: Consumo Básico (_cb) ---
						if ($i == 1) {
							if ($valconsumo1 > $tarifa['rango_final']) {
								$cantidad_cb = 16;
								$tarifa_cb   = $tarifa['costo_unidad'];
								$subsidio_cb = $tarifa['subsidio'];
								$contribu_cb = $tarifa['contribucion'];
							} else {
								$cantidad_cb = $valconsumo1;
								$tarifa_cb   = $tarifa['costo_unidad'];
								$subsidio_cb = $tarifa['subsidio'];
								$contribu_cb = $tarifa['contribucion'];
								
								// Si no superó el rango 1, apagamos los rangos superiores y salimos del bucle
								$cantidad_cc = $cantidad_cs = $tarifa_cc = $tarifa_cs = $subsidio_cc = $subsidio_cs = $contribu_cc = $contribu_cs = 0;
								break; 
							}
						}

						// --- RANGO 2: Consumo Complementario (_cc) ---
						if ($i == 2) {
							if ($valconsumo1 > $tarifa['rango_final']) {
								$cantidad_cc = 16;
								$tarifa_cc   = $tarifa['costo_unidad'];
								$subsidio_cc = $tarifa['subsidio'];
								$contribu_cc = $tarifa['contribucion'];
							} else {
								$cantidad_cc = $valconsumo1 - 16;
								$tarifa_cc   = $tarifa['costo_unidad'];
								$subsidio_cc = $tarifa['subsidio'];
								$contribu_cc = $tarifa['contribucion'];
								
								// Si no superó el rango 2, apagamos el suntuario y salimos
								$cantidad_cs = $tarifa_cs = $subsidio_cs = $contribu_cs = 0;
								break;
							}
						}

						// --- RANGO 3: Consumo Suntuario (_cs) ---
						if ($i == 3) {
							$cantidad_cs = $valconsumo1 - 32;
							$tarifa_cs   = $tarifa['costo_unidad'];
							$subsidio_cs = $tarifa['subsidio'];
							$contribu_cs = $tarifa['contribucion'];
						}

						$i++;
					}
				} else {
					$cantidad_cb=$tarifa_cb=$subsidio_cb=$contribu_cb=$cantidad_cc=$tarifa_cc=$subsidio_cc=$contribu_cc=$cantidad_cs=$tarifa_cs=$subsidio_cs=$contribu_cs=0;
				}

				//Cargo Fijo
				$acu_cf_tarifa = $datosFacturasAcu[$numfac]['cargo_f'];
				$acu_cf_subcont = abs($porcentaje_sub_des);
				$acu_cf_vlrsub = $datosFacturasAcu[$numfac]['subsidio_cf'];
				$acu_cf_vlrcontr = $datosFacturasAcu[$numfac]['contribucion_cf'];
				$acu_cf_precio = $acu_cf_tarifa - $acu_cf_vlrsub + $acu_cf_vlrcontr;
				$acu_cf_cant = 1;
				$acu_cf_valor = $acu_cf_precio  * $acu_cf_cant;

				//Consumo Básico
				$acu_cb_tarifa = $tarifa_cb;
				$acu_cb_subcont = $subsidio_cb + $contribu_cb;
				$acu_cb_vlrsub =  $tarifa_cb * ($subsidio_cb / 100);
				$acu_cb_vlrcontr = $tarifa_cb * ($contribu_cb / 100);
				$acu_cb_cant = $cantidad_cb;
				$acu_cb_precio = $acu_cb_tarifa - $acu_cb_vlrsub + $acu_cb_vlrcontr;
				$acu_cb_valor = $datosFacturasAcu[$numfac]['consumo_b'] - $datosFacturasAcu[$numfac]['subsidio_cb'] + $datosFacturasAcu[$numfac]['contribucion_cb'];

				//Consumo Complementario
				$acu_cc_tarifa = $tarifa_cc;
				$acu_cc_subcont = $subsidio_cc + $contribu_cc;
				$acu_cc_vlrsub = $tarifa_cc * ($subsidio_cc / 100);
				$acu_cc_vlrcontr = $tarifa_cc * ($contribu_cc / 100);
				$acu_cc_cant = $cantidad_cc;
				$acu_cc_precio = $acu_cc_tarifa - $acu_cc_vlrsub + $acu_cc_vlrcontr;
				$acu_cc_valor = $datosFacturasAcu[$numfac]['consumo_c'] - $datosFacturasAcu[$numfac]['subsidio_cc'] + $datosFacturasAcu[$numfac]['contribucion_cc'];

				//Consumo Suntuario
				$acu_cs_tarifa = $tarifa_cs;
				$acu_cs_subcont = $subsidio_cs + $contribu_cs;
				$acu_cs_vlrsub = $tarifa_cs * ($subsidio_cs / 100);
				$acu_cs_vlrcontr = $tarifa_cs * ($contribu_cs / 100);
				$acu_cs_cant = $cantidad_cs;
				$acu_cs_precio = $acu_cs_tarifa - $acu_cs_vlrsub + $acu_cs_vlrcontr;
				$acu_cs_valor = $datosFacturasAcu[$numfac]['consumo_s'] - $datosFacturasAcu[$numfac]['subsidio_cs'] + $datosFacturasAcu[$numfac]['contribucion_cs'];

				//Tasa de Uso de Agua
				$acu_tu_tarifa = '';
				$acu_tu_subcont = '$1.6/m3';
				$acu_tu_vlrsub = '';
				$acu_tu_vlrcontr = '';
				$acu_tu_precio = '';
				$acu_tu_cant = '';
				$acu_tu_valor = '';
				//Total Acueducto
				$acu_total = $acu_cf_valor + $acu_cb_valor + $acu_cc_valor + $acu_cs_valor;
			}
			//ALCANTARILLADO
			{
				$valconsumo1b = $datosLecturasActAlc[$idcliente]['consumo'];
				$lectura1b = $datosLecturasActAlc[$idcliente]['lectura_medidor'];
				$contari = 0;
				$i = 1;

				if (isset($tarifasPorEstratoAlc[$idestrato])) {
        
					foreach ($tarifasPorEstratoAlc[$idestrato] as $tarifa) {
						
						// --- RANGO 1: Consumo Básico Alcantarillado (_cb2) ---
						if ($i == 1) {
							if ($valconsumo1b > $tarifa['rango_final']) {
								$cantidad_cb2 = 16;
								$tarifa_cb2   = $tarifa['costo_unidad'];
								$subsidio_cb2 = $tarifa['subsidio'];
								$contribu_cb2 = $tarifa['contribucion'];
							} else {
								$cantidad_cb2 = $valconsumo1b;
								$tarifa_cb2   = $tarifa['costo_unidad'];
								$subsidio_cb2 = $tarifa['subsidio'];
								$contribu_cb2 = $tarifa['contribucion'];
								
								// Apagamos los rangos superiores de alcantarillado y salimos
								$cantidad_cc2 = $cantidad_cs2 = $tarifa_cc2 = $tarifa_cs2 = $subsidio_cc2 = $subsidio_cs2 = $contribu_cc2 = $contribu_cs2 = 0;
								break; 
							}
						}

						// --- RANGO 2: Consumo Complementario Alcantarillado (_cc2) ---
						if ($i == 2) {
							// Aquí corregimos el typo: Ahora evalúa correctamente el rango de alcantarillado
							if ($valconsumo1b > $tarifa['rango_final']) {
								$cantidad_cc2 = 16;
								$tarifa_cc2   = $tarifa['costo_unidad'];
								$subsidio_cc2 = $tarifa['subsidio'];
								$contribu_cc2 = $tarifa['contribucion'];
							} else {
								$cantidad_cc2 = $valconsumo1b - 16;
								$tarifa_cc2   = $tarifa['costo_unidad'];
								$subsidio_cc2 = $tarifa['subsidio'];
								$contribu_cc2 = $tarifa['contribucion'];
								
								// Apagamos el suntuario de alcantarillado
								$cantidad_cs2 = $tarifa_cs2 = $subsidio_cs2 = $contribu_cs2 = 0;
								break;
							}
						}

						// --- RANGO 3: Consumo Suntuario Alcantarillado (_cs2) ---
						if ($i == 3) {
							$cantidad_cs2 = $valconsumo1b - 32;
							$tarifa_cs2   = $tarifa['costo_unidad'];
							$subsidio_cs2 = $tarifa['subsidio'];
							$contribu_cs2 = $tarifa['contribucion'];
						}

						$i++;
					}
				} else {
					// Alerta preventiva por si un estrato no tiene configurado el servicio de alcantarillado
					$cantidad_cb2 = $cantidad_cc2 = $cantidad_cs2 = 0;
					$tarifa_cb2   = $tarifa_cc2   = $tarifa_cs2   = 0;
					$subsidio_cb2 = $subsidio_cc2 = $subsidio_cs2 = 0;
					$contribu_cb2 = $contribu_cc2 = $contribu_cs2 = 0;
				}

				//Cargo Fijo
				$alc_cf_tarifa = $datosFacturasAlc[$numfac]['cargo_f'];
				$alc_cf_subcont = abs($porcentaje_sub_des);
				$alc_cf_vlrsub = $datosFacturasAlc[$numfac]['subsidio_cf'];
				$alc_cf_vlrcontr = $datosFacturasAlc[$numfac]['contribucion_cf'];
				$alc_cf_precio = $alc_cf_tarifa - $alc_cf_vlrsub + $alc_cf_vlrcontr;
				$alc_cf_cant = 1;
				$alc_cf_valor = $alc_cf_precio  * $alc_cf_cant;
				
				//Consumo Básico
				$alc_cb_tarifa = $tarifa_cb2;
				$alc_cb_subcont = $subsidio_cb2 + $contribu_cb2;
				$alc_cb_vlrsub =  $tarifa_cb2 * ($subsidio_cb2 / 100);
				$alc_cb_vlrcontr = $tarifa_cb2 * ($contribu_cb2 / 100);
				$alc_cb_cant = $cantidad_cb2;
				$alc_cb_precio = $alc_cb_tarifa - $alc_cb_vlrsub + $alc_cb_vlrcontr;
				$alc_cb_valor = $datosFacturasAlc[$numfac]['consumo_b'] - $datosFacturasAlc[$numfac]['subsidio_cb'] + $datosFacturasAlc[$numfac]['contribucion_cb'];
				
				//Consumo Complementario
				$alc_cc_tarifa = $tarifa_cc2;
				$alc_cc_subcont = $subsidio_cc2 + $contribu_cc2;
				$alc_cc_vlrsub = $tarifa_cc2 * ($subsidio_cc2 / 100);
				$alc_cc_vlrcontr = $tarifa_cc2 * ($contribu_cc2 / 100);
				$alc_cc_cant = $cantidad_cc2;
				$alc_cc_precio = $alc_cc_tarifa - $alc_cc_vlrsub + $alc_cc_vlrcontr;
				$alc_cc_valor = $datosFacturasAlc[$numfac]['consumo_c'] - $datosFacturasAlc[$numfac]['subsidio_cc'] + $datosFacturasAlc[$numfac]['contribucion_cc'];

				//Consumo Suntuario
				$alc_cs_tarifa = $tarifa_cs2;
				$alc_cs_subcont = $subsidio_cs2 + $contribu_cs2;
				$alc_cs_vlrsub = $tarifa_cs2 * ($subsidio_cs2 / 100);
				$alc_cs_vlrcontr = $tarifa_cs2 * ($contribu_cs2 / 100);
				$alc_cs_cant = $cantidad_cs2;
				$alc_cs_precio = $alc_cs_tarifa - $alc_cs_vlrsub + $alc_cs_vlrcontr;
				$alc_cs_valor = $datosFacturasAlc[$numfac]['consumo_s'] - $datosFacturasAlc[$numfac]['subsidio_cs'] + $datosFacturasAlc[$numfac]['contribucion_cs'];

				$alc_total = $alc_cf_valor + $alc_cb_valor + $alc_cc_valor + $alc_cs_valor;

			}
			//ASEO
			{
				//Cargo Fijo
				$ase_cf_tarifa = $datosFacturasAseo[$numfac]['cargo_f'];
				$ase_cf_subcont = abs($porcentaje_sub_des);
				$ase_cf_vlrsub = $datosFacturasAseo[$numfac]['subsidio_cf'];
				$ase_cf_vlrcontr = $datosFacturasAseo[$numfac]['contribucion_cf'];
				$ase_cf_precio = $ase_cf_tarifa - $ase_cf_vlrsub + $ase_cf_vlrcontr;
				$ase_cf_cant = 1;
				$ase_cf_valor = $ase_cf_precio * $ase_cf_cant;

				//CVNA
				$ase_cv_tarifa = $datosFacturasAseo[$numfac]['consumo_b'];
				$ase_cv_subcont = abs($porcentaje_sub_des);
				$ase_cv_vlrsub = $datosFacturasAseo[$numfac]['subsidio_cb'];
				$ase_cv_vlrcontr = $datosFacturasAseo[$numfac]['contribucion_cb'];
				$ase_cv_precio = $ase_cv_tarifa - $ase_cv_vlrsub + $ase_cv_vlrcontr;
				$ase_cv_cant = 1;
				$ase_cv_valor = $ase_cv_precio * $ase_cv_cant;

				//Total Aseo
				$ase_total = $ase_cf_valor +$ase_cv_valor;
			}

			//Total Servicios
			$total_servicios = $acu_total + $alc_total + $ase_total;

			//total Factura
			$total_factura = $total_servicios + $saldosOtrosPagos + $valor_ap;
			$valorAproximado = ceil ($total_factura / 100) * 100;
			$ajustePeso = $valorAproximado - $total_factura;
			
			$concepto_otros[$zyx] = "AJUSTE AL PESO: ";
			$valor_otros[$zyx] = $ajustePeso;
			$saldosOtrosPagos += $ajustePeso;
			$zyx++;

			//consumos
			$consumo7 = $consumo6 = $consumo5 = $consumo4 = $consumo3 = $consumo2 = $consumo1 = 0;
			$sqlconsumo = "SELECT GROUP_CONCAT(consumo ORDER BY corte DESC SEPARATOR '<->') FROM srvlectura WHERE id_servicio = 1 AND id_cliente = $idcliente AND corte <= $numcorte";
			$resconsumo = mysqli_query($linkbd,$sqlconsumo);
			$rowconsumo = $resconsumo instanceof \mysqli_result ? mysqli_fetch_row($resconsumo) : null;

			if ($rowconsumo != null) {
				$consumott = explode('<->', $rowconsumo[0]);
				if($consumott[0] != ''){$consumo1 = $consumott[0];}
				else {$consumo1 = 0;}
				if($consumott[1] != ''){$consumo2 = $consumott[1];}
				else {$consumo2 = 0;}
				if($consumott[2] != ''){$consumo3 = $consumott[2];}
				else {$consumo3 = 0;}
				if($consumott[3] != ''){$consumo4 = $consumott[3];}
				else {$consumo4 = 0;}
				if($consumott[4] != ''){$consumo5 = $consumott[4];}
				else {$consumo5 = 0;}
				if($consumott[5] != ''){$consumo6 = $consumott[5];}
				else {$consumo6 = 0;}
				if($consumott[6] != ''){$consumo7 = $consumott[6];}
				else {$consumo7 = 0;}
	
				if($consumo1 != 0){$promedio+=$consumo1; $divprom++;}
				if($consumo2!=0){$promedio+=$consumo2; $divprom++;}
				if($consumo3!=0){$promedio+=$consumo3; $divprom++;}
				if($consumo4!=0){$promedio+=$consumo4; $divprom++;}
				if($consumo5!=0){$promedio+=$consumo5; $divprom++;}
				if($consumo6!=0){$promedio+=$consumo6; $divprom++;}
				if($consumo7!=0){$promedio+=$consumo7; $divprom++;}
	
				$resultadoPromedio = number_format($promedio / $divprom,2,".",",");
			} else {
				$consumo1 = $consumo2 = $consumo3 = $consumo4 = $consumo5 = $consumo6 = $consumo7 = $resultadoPromedio = 0;
			}

			$observacion = '';
			$sqlobservacion = "SELECT codigo_observacion FROM srv_asigna_novedades WHERE id_cliente = '$idcliente' AND corte = '$numcorte' AND estado = 'S' ";
			$resobservacion = mysqli_query($linkbd,$sqlobservacion);
			$rowobservacion = $resobservacion instanceof \mysqli_result ? mysqli_fetch_row($resobservacion) : null;
			$sqlNovedadCab = "SELECT descripcion, afecta_facturacion FROM srv_tipo_observacion WHERE codigo_observacion = '$rowobservacion[0]'";
			$rowNovedadCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlNovedadCab)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
			$observacion = $rowNovedadCab[0];

			$frecuencu_rec = 2;
			$frecuencu_bar = 1;
			$val_cft = 6696.58;
			$val_cvna = 292539.97;
			$val_trn = 0.049946;
			$val_tra = 0;
			$val_tfa = 0;
			$val_cva = 264539.97;
			$val_tfn = 0;
		}
		//Codigo de barras
		{
			$f = explode("-",$fecha_limite2);
			$total_factura2 = ceil ($total_factura / 100) * 100;
			$cod00 = 415;//primer separador
			$cod01 = '7709364584630';//codigo GS1 Asignado
			$cod02 = str_pad($numfac,18,"0", STR_PAD_LEFT);//numero factura
			$cod03 = str_pad($total_factura2,10,"0", STR_PAD_LEFT);//valor total factura
			$cod04 = $f[0].$f[1].$f[2];//fecha limite
			$codtotn = "($cod00)$cod01(8020)$cod02(3900)$cod03(96)$cod04";//codigo mostrar
			$codtot =chr(241)."$cod00".$cod01."8020".$cod02.chr(241)."3900".$cod03.chr(241)."96".$cod04;//codigo para banco

			//estilo del codigo de barras
			$style = [
			'position' => 'C',
			'align' => 'C',
			'stretch' => false,
			'fitwidth' => true,
			'cellfitalign' => '',
			'border' => false,
			'hpadding' => 'auto',
			'vpadding' => 'auto',
			'fgcolor' => [0,0,0],
			'bgcolor' => false,
			'text' => false,
			'font' => 'helvetica',
			'fontsize' => 8,
			'stretchtext' => 1];
		}
		//cuadro 1 
		{
			$pdf->Image('imagenes/aguascastillo.png',158,9,40,20);
			$pdf->SetY(10+$yy);
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(208,0,'MUNICIPIO DE EL CASTILLO',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'AGUAS DEL CASTILLO S.A E.S.P',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'NIT 901119669-8',0,1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 8);
			$pdf->Cell(208,0,'CALLE 11 # 8-75 CON CARRERA 9 # 11-05',0,1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6.5);
			$pdf->Cell(208,0,'Email: www.aguasdelcastillo.com.co Teléfono: 3142112101',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'FACTURA DE SERVICIOS PUBLICOS DE ACUEDUCTO. ALCANTARILLADO Y ASEO',0,1,'C',false,0,0,false,'T','C');
		}
		//cuadro 2 
		{
			$pdf->SetY(10+$yy);
			$pdf->Cell(55,0,'','RTL',1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 9);
			$pdf->Cell(25,0,'FACTURA No.','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$numfac,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(25,0,'CÓDIGO','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$codcliente,'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(25,0,'Periodo','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$periodofac,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(25,0,'Fecha Impresión:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$fechaimpresion,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(25,0,'Suspensión desde:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$fechasuspension,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','RBL',1,'C',false,0,0,false,'T','C');
		}
		//cuadro 3 
		{
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'DATOS SUSCRIPTOR','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(12,0,'NOMBRE:','L',0,'L',false,0,0,false,'T','C');
			$largonom = strlen($nomcliente);
			if($largonom < 25){
				$pdf->SetFont('helvetica', 'B', 7);
			}else{
				$pdf->SetFont('helvetica', 'B', 6);
			}
			$pdf->Cell(43,0,substr($nomcliente,0,31),'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(55,0,substr("BARRIO: $nombarrio",0,32),'LR',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,'DIRECCIÓN PREDIO:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(29,0,substr($direccionpredio,0,24),'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,'DIRECCIÓN ENVÍO:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(29,0,substr($direccionenvio,0,24),'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,"CEDULA CATASTRAL: $codcatastral",'LR',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');

			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'CLASIFICACIÓN DEL PREDIO','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(11,0,'Uso:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6);
			$pdf->Cell(44,0,$usosuelo,'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(11,0,'Estrato:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$estrato,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Ruta:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$codruta,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Estado:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$estadocliente,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');

			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'DATOS DEL MEDIDOR','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(11,0,'Serial:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(24,0,$serialmedidor,'',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,'Diametro:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,$diametromedidor,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Marca:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$marcamedidor,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(11,0,'Fec/Instac:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(44,0,$fechainsmedidor,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');

			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(55,0,'CARTERA','LR',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(25,0,'Facturas Vencidas:','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(30,0,$FacturasVencidas,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(55,0,'','LR',1,'L',false,0,0,false,'T','C');
		}
		//cuadro 4
		{
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(140,0,'LIQUIDACIÓN DE LA FACTURA','RTL',1,'C',false,0,0,false,'T','C');
			//ACUEDUCTO
			{
				$pdf->Cell(140,0,'ACUEDUCTO','LR',1,'l',false,0,0,false,'T','C');
				$pdf->SetFont('helvetica', '', 7);
				$pdf->Cell(31,0,'Descripción','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Tarifa','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(19,0,'%sub. o cont.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Sub.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Contr.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Precio','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Cant.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Valor','R',1,'C',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Cargo Fijo','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cf_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($acu_cf_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cf_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cf_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cf_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cf_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cf_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Básico','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cb_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($acu_cb_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cb_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cb_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cb_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cb_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cb_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Complementario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cc_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($acu_cc_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cc_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cc_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cc_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cc_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cc_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Consumo Suntuario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cs_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($acu_cs_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cs_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cs_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cs_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cs_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($acu_cs_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Tasa de Uso de Agua','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_tarifa,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,$acu_tu_subcont,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_vlrsub,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_vlrcontr,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_precio,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_cant,'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_valor,'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Acueducto:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format((float) ($acu_total ?? 0),2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			//ALCANTARILLADO
			{
				$pdf->SetFont('helvetica', 'B', 8);
				$pdf->Cell(140,0,'ALCANTARILLADO','LR',1,'l',false,0,0,false,'T','C');
				$pdf->SetFont('helvetica', '', 7);
				$pdf->Cell(31,0,'Descripción','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Tarifa','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(19,0,'%sub. o cont.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Sub.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Contr.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Precio','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Cant.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Valor','R',1,'C',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Cargo Fijo','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cf_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($alc_cf_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cf_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cf_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cf_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cf_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cf_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Básico','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cb_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($alc_cb_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cb_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cb_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cb_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cb_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cb_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Complementario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cc_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($alc_cc_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cc_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cc_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cc_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cc_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cc_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Consumo Suntuario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cs_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($alc_cs_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cs_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cs_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cs_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cs_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($alc_cs_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Tasa Retributiva','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,"",'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,"$10.67/m3",'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,"",'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,"",'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,"",'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,"",'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,"",'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Alcantarillado:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format((float) ($alc_total ?? 0),2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			//ASEO
			{
				$pdf->SetFont('helvetica', 'B', 8);
				$pdf->Cell(140,0,'ASEO','LR',1,'l',false,0,0,false,'T','C');
				$pdf->SetFont('helvetica', '', 7);
				$pdf->Cell(31,0,'Descripción','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Tarifa','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(19,0,'%sub. o cont.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Sub.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Vlr. Contr.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Precio','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Cant.','',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,'Valor','R',1,'C',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Cargo Fijo','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cf_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($ase_cf_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cf_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cf_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cf_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cf_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cf_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'CVNA','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cv_tarifa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format((float) ($ase_cv_subcont ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cv_vlrsub ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cv_vlrcontr ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cv_precio ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cv_cant ?? 0),0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format((float) ($ase_cv_valor ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Aseo:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format((float) ($ase_total ?? 0),2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(110,0,'TOTAL:','LB',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(30,0,number_format((float) ($total_servicios ?? 0),2,".",","),1,1,'R',false,0,0,false,'T','C');
		}
		//cuadro 5
		{
			$pdf->ln(14);
			$pdf->Cell(110,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->Cell(110,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->MultiCell(140,0,'APRECIADO USUARIO: SI USTED NO CANCELA LA FACTURA, AL SIGUIENTE DÍA DE LA FECHA LIMITE DE PAGO SE LE HARA SUSPENCIÓN DEL SERVICIO Y SE GENERARA COBRO POR SUSPENSIÓN Y REINSTALACIÓN',0,'C',false,1,'','',true,0,false,true,19,'T',false);
			$pdf->Cell(140,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->Cell(110,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6);
			$pdf->Cell(140,0,'Vigilada por la Superintendencia de Servicios Publicos Domiciliarios S.S.P.D.',0,1,'C',false,0,0,false,'T','C');
		}
		//cuadro 6
		{
			$pdf->ln(11);
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'','LT',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(181,0,'','RT',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(25,0,'Código:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,$codcliente,'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Suscriptor:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,substr($nomcliente,0,50),'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Dirección:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,substr($direccionpredio,0,50),'R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 10);
			$pdf->Cell(25,0,'Periodo:','L',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(181,0,$periodofac,'R',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,$codtotn,'RL',1,'C',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'','RL',1,'L',false,0,0,false,'T','C');
			$pdf->Cell(206,0,'BANCO AGRARARIO CUENTA CORRIENTE 345120000525','RLB',1,'C',false,0,0,false,'T','C');
			$pdf->write1DBarcode($codtot, 'C128',50,260,160, 18, 0.25, $style, 'N');
			$pdf->SetY(235+$yy);
			$pdf->SetX(160+$xx);
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(40,0,'Factura No','LTR',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(160+$xx);
			$pdf->Cell(40,0,$numfac,'LBR',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(160+$xx);
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(40,0,'Fecha de Emisión '.$fechaimpresion,0,1,'C',false,0,0,false,'T','C');
			$pdf->SetX(160+$xx);
			$pdf->SetFont('helvetica', 'B', 10);
			$pdf->Cell(40,0,'TOTAL A PAGAR','LTR',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(160+$xx);
			$pdf->Cell(40,0,number_format(ceil ($total_factura / 100) * 100,2,".",","),'LBR',1,'C',false,0,0,false,'T','C');
		}
		//cuadro 7
		{
			$divfechafinal = explode('/',$fechafinal);
			$opmes = $divfechafinal[1];
			$mes7 = strtoupper(substr(mesletras($opmes),0,3));
			$opmes --;
			if($opmes == 0){$opmes = 12;}
			$mes6 = strtoupper(substr(mesletras($opmes),0,3));
			$opmes --;
			if($opmes == 0){$opmes = 12;}
			$mes5 = strtoupper(substr(mesletras($opmes),0,3));
			$opmes --;
			if($opmes == 0){$opmes = 12;}
			$mes4 = strtoupper(substr(mesletras($opmes),0,3));
			$opmes --;
			if($opmes == 0){$opmes = 12;}
			$mes3 = strtoupper(substr(mesletras($opmes),0,3));
			$opmes --;
			if($opmes == 0){$opmes = 12;}
			$mes2 = strtoupper(substr(mesletras($opmes),0,3));
			$opmes --;
			if($opmes == 0){$opmes = 12;}
			$mes1 = strtoupper(substr(mesletras($opmes),0,3));

			$datay = [$consumo7,$consumo6,$consumo5,$consumo4,$consumo3,$consumo2,$consumo1];
			$graph = new Graph(350,220,'auto');
			$graph->SetScale("textlin");
			$graph->yaxis->SetTickPositions([0,1,5,10,15,20,25,30,35,40,45,50], [2.5,7.5,12.5,17.5,22.5,27.5,32.5,37.5,42.5,47.5]);
			$graph->SetBox(false);
			$graph->ygrid->SetFill(false);
			$graph->xaxis->SetTickLabels([$mes1,$mes2,$mes3,$mes4,$mes5,$mes6,$mes7]);
			$graph->yaxis->HideLine(false);
			$graph->yaxis->HideTicks(false,false);
			$b1plot = new BarPlot($datay);
			$graph->Add($b1plot);
			$b1plot->SetColor("#F6FDFF");
			$b1plot->SetFillGradient("#4B0082","white",GRAD_LEFT_REFLECTION);
			$b1plot->SetWidth(35);
			$grafica = App\Chart::tcpdfImageSource($graph);
			$html = '
			<table cellpadding="1" cellspacing="1" border="0" style="text-align:center;width:70%;">
			<tr><td style="text-align:center;"><img src="'.$grafica.'" border="0" height="120" width="350" align="middle" /></td></tr>
			</table>';
			
			$pdf->SetY(30.3+$yy);
			$pdf->SetX(55+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(151,0,'DATOS CONSUMOS','RT',1,'C',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(151,0,'ACUEDUCTO','R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(40,0,'Novedad de Lectura','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Lectura Anterior','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Lectura Actual','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Consumo (m3)','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 7);
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(40,0,$observacion,'',0,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(37,0,$lectura2,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,$lectura1,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,$consumo1,'R',1,'C',false,0,0,false,'T','C');
			$pdf->Line(206, 43, 206, 97, '');
			
			$pdf->SetY(50+$yy);
			$pdf->SetX(170+$xx);
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(35,0,'Promedio','',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(170+$xx);
			$pdf->Cell(35,0,$resultadoPromedio,'',1,'C',false,0,0,false,'T','C');

			$pdf->SetY(80.3+$yy);
			$pdf->SetX(55+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(151,0,'ASEO','',1,'L',false,0,0,false,'T','C');
			$pdf->SetX(55+$xx);
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(33,0,'Frecuencia Recolección:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,$frecuencu_rec,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'CFT:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_cft ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TRN:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_trn ?? 0),5,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TFA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_tfa ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(24,0,'','',1,'L',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(33,0,'Frecuencia Barrido:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,$frecuencu_bar,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'CVNA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_cvna ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TRA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_tra ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(52,0,'','',1,'L',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(43,0,'','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'CVA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_cva ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TFN:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format((float) ($val_tfn ?? 0),2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(52,0,'','',1,'L',false,0,0,false,'T','C');
			
			$pdf->SetY(43.3+$yy);
			$pdf->SetX(55+$xx);
			$pdf->writeHTML($html, 1, 0, 1, 0, '');
			$pdf->SetX(55+$xx);
		}
		//cuadro 8
		{
			$pdf->SetY(96.9+$yy);
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(66,0,'ACUERDO DE PAGO','RTL',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(20,0,'Valor: ','L',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(46,0,number_format((float) ($valor_ap ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(20,0,'Saldo: ',0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(46,0,number_format((float) ($saldo_ap ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(66,0,'','RB',1,'C',false,0,0,false,'T','C');
			
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(66,0,'OTROS COBROS','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(40,0,'CONCEPTO',0,0,'C',false,0,0,false,'T','C');
			$pdf->Cell(26,0,'VALOR','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[0],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[0] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[1],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[1] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[2],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[2] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[3],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[3] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[4],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[4] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[5],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[5] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[6],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[6] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[7],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[7] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[8],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[8] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[9],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($valor_otros[9] ?? 0),2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(40,0,'Total Otros','B',0,'l',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format((float) ($saldosOtrosPagos ?? 0),2,".",","),'RB',1,'R',false,0,0,false,'T','R');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->Cell(66,0,'PAGUE HASTA','RL',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(66,0,$fecha_limite,'RBL',1,'C',false,0,0,false,'T','R');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->Cell(66,0,'TOTAL A PAGAR','RL',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(66,0,number_format(ceil ($total_factura / 100) * 100,2,".",","),'RBL',1,'C',false,0,0,false,'T','R');
			$pdf->SetY(171 +$yy);
			$pdf->SetX(150+$xx);
			$pdf->SetFont('helvetica', '', 6);
			$pdf->MultiCell(45,0,'La presente factura presta méritoejecutivo Art. 130 Ley 142/94',0,'C',false,0,'','',true,0,false,true,19,'T',false);
			
			$codigo_dominio = $_SESSION['codigo_dominio'] ?? null;
			$rutaFirma = $codigo_dominio ? "imagenes/firmas/" . basename($codigo_dominio) . "/firma.png" : "imagenes/firma.png"; // @storage-path
			$pdf->Image(App\Storage\Branding::path($rutaFirma),150,174,40,18);

			$pdf->SetY(188 +$yy);
			$pdf->SetX(152+$xx);
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->MultiCell(40,0,'Carlos Andres Chiquito Barco Gerente',0,'C',false,0,'','',true,0,false,true,19,'T',false);


			$concepto_otros[0] = '';
			$valor_otros[0] = 0;
			$concepto_otros[1] = '';
			$valor_otros[1] = 0;
			$concepto_otros[2] = '';
			$valor_otros[2] = 0;
			$concepto_otros[3] = '';
			$valor_otros[3] = 0;
			$concepto_otros[4] = '';
			$valor_otros[4] = 0;
			$concepto_otros[5] = '';
			$valor_otros[5] = 0;
			$concepto_otros[6] = '';
			$valor_otros[6] = 0;
			$concepto_otros[7] = '';
			$valor_otros[7] = 0;
			$concepto_otros[8] = '';
			$valor_otros[8] = 0;
			$concepto_otros[9] = '';
			$valor_otros[9] = 0;
			$saldosOtrosPagos = 0;
		}
	}
	
	if ($_POST['grupo'] == 1) {
		// Definimos un nombre único para el lote de facturas
		$nombreArchivo = "Lote_Facturas_Corte_" . $_POST['idCorte'] . "_" . time() . ".pdf";
		
		// Enviamos el PDF directamente al navegador para descarga
		$pdf->Output($nombreArchivo, 'D');
		exit;
	} else {
		$pdf->Output('Listadofacturas.pdf', 'I');
	}
?>