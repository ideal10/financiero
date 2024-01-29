<?php 
	require_once("tcpdf2/tcpdf_include.php");
	include ('jpgraph-4.3.5/src/jpgraph.php');
	require_once ('jpgraph-4.3.5/src/jpgraph_bar.php');//barras
	require('comun.inc');
	require ('funciones.inc');
	ini_set('max_execution_time',99999999);
	session_start();
	class MYPDF extends TCPDF 
	{
		public function Header() {}
		public function Footer() {
			
		}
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
	if (@file_exists(dirname(__FILE__).'/lang/spa.php')) 
	{
		require_once(dirname(__FILE__).'/lang/spa.php');
		$pdf->setLanguageArray($l);
	}
	ini_set('max_execution_time', 7200);
	$yy=0;
	$xx=0;
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	for($numfac = $_POST['facturaInicial']; $numfac<=$_POST['facturaFinal']; $numfac++)
	{
		$pdf->AddPage();
		//VARIABLES
		{
			$codcliente = $_POST['codigocliente'][$numfac];
			$fechaimpresion = date('d/m/Y',strtotime($_POST['fechaimpresion']));
			$fechainicial = date('d/m/Y',strtotime($_POST['fechainicial']));
			$fechafinal = date('d/m/Y',strtotime($_POST['fechafinal']));
			$fechasuspension = date('d/m/Y',strtotime($_POST['fechasuspension']));
			$periodofac = $fechainicial.' al '.$fechafinal;
			$nomcliente = $_POST['tercerocliente'][$numfac];
			$nombarrio = $_POST['barriocliente'][$numfac];
			$direccionpredio = $_POST['direccioncliente'][$numfac];
			$direccionenvio = $_POST['direccioncliente'][$numfac];
			$codcatastral = $_POST['codigocatastral'][$numfac];
			$usosuelo = $_POST['usosuelocliente'][$numfac];
			if($_POST['estadocliente'][$numfac] == 'S'){$estadocliente = 'Activo';}
			else {$estadocliente = 'Inactivo';}
			if ($_POST['estratoclientenum'][$numfac]< 7){$estrato = $_POST['estratoclientenum'][$numfac]." - ".$_POST['estratocliente'][$numfac];}
			else {$estrato = $_POST['estratocliente'][$numfac];}
			$codruta = $_POST['codruta'][$numfac];
			$serialmedidor = '';
			$diametromedidor = '';
			$marcamedidor = '';
			$fechainsmedidor = '';
			
			$promedio = 0;
			$divprom = 0;

			$valorCuota = 0;
			$valorCuota += $_POST["servicio$numfac"][1]['7_101'];
			$valorCuota += $_POST["servicio$numfac"][2]['7_101'];
			$valorCuota += $_POST["servicio$numfac"][3]['7_101'];

			$valor_ap = $valorCuota;
			$saldo_ap = $_POST['saldoPendiente'][$numfac];

			$consumott = explode('<->', $_POST['consumocliente'][$numfac]);
			if($consumott[0]!=''){$consumo1 = $consumott[0];}
			else {$consumo1 = 0;}
			if($consumott[1]!=''){$consumo2 = $consumott[1];}
			else {$consumo2 = 0;}
			if($consumott[2]!=''){$consumo3 = $consumott[2];}
			else {$consumo3 = 0;}
			if($consumott[3]!=''){$consumo4 = $consumott[3];}
			else {$consumo4 = 0;}
			if($consumott[4]!=''){$consumo5 = $consumott[4];}
			else {$consumo5 = 0;}
			if($consumott[5]!=''){$consumo6 = $consumott[5];}
			else {$consumo6 = 0;}
			if($consumott[6]!=''){$consumo7 = $consumott[6];}
			else {$consumo7 = 0;}


			if($consumo1!=0){$promedio+=$consumo1; $divprom++;}
			if($consumo2!=0){$promedio+=$consumo2; $divprom++;}
			if($consumo3!=0){$promedio+=$consumo3; $divprom++;}
			if($consumo4!=0){$promedio+=$consumo4; $divprom++;}
			if($consumo5!=0){$promedio+=$consumo5; $divprom++;}
			if($consumo6!=0){$promedio+=$consumo6; $divprom++;}
			if($consumo7!=0){$promedio+=$consumo7; $divprom++;}

			$resultadoPromedio = number_format($promedio / $divprom,2,".",",");

			$lecturatt = explode('<->', $_POST['lecturaMedidor'][$numfac]);
			if($lecturatt[0]!=''){$lectura1 = $lecturatt[0];}
			else {$lectura1 = 0;}
			if($lecturatt[1]!=''){$lectura2 = $lecturatt[1];}
			else {$lectura2 = 0;}

			$saldosOtrosPagos = 0;
			$zyx = 0;
			$valor_otros[$zyx] = 0;
			$concepto_otros[$zyx] = '';

			if($_POST["servicio$numfac"][1]['8_101'] != 0) {

				$concepto_otros[$zyx] = "SALDO AC: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][1]['8_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][1]['8_101'];
				$zyx++;
			}
			
			if($_POST["servicio$numfac"][2]['8_101'] != 0) {

				//echo $_POST["servicio$numfac"][2]['8_101']."<br>";
				$concepto_otros[$zyx] = "SALDO ALC: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][2]['8_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][2]['8_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][3]['8_101'] != 0) {

				//echo $_POST["servicio$numfac"][3]['8_101']."<br>";
				$concepto_otros[$zyx] = "SALDO ASEO: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][3]['8_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][3]['8_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][1]['10_101'] != 0) {

				$concepto_otros[$zyx] = "INTERES AC: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][1]['10_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][1]['10_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][2]['10_101'] != 0) {
				
				$concepto_otros[$zyx] = "INTERES ALC: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][2]['10_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][2]['10_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][3]['10_101'] != 0) {

				$concepto_otros[$zyx] = "INTERES ASEO: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][3]['10_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][3]['10_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][1]['9_101'] != 0) {

				//echo $_POST["servicio$numfac"][3]['8_101']."<br>";
				$concepto_otros[$zyx] = "OTROS COBROS AC: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][1]['9_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][1]['9_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][2]['9_101'] != 0) {

				//echo $_POST["servicio$numfac"][3]['8_101']."<br>";
				$concepto_otros[$zyx] = "OTROS COBROS AL: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][2]['9_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][2]['9_101'];
				$zyx++;
			}

			if($_POST["servicio$numfac"][1]['19_101'] != 0) {

				//echo $_POST["servicio$numfac"][3]['8_101']."<br>";
				$concepto_otros[$zyx] = "AJUSTE AL PESO: ";
				$valor_otros[$zyx] = $_POST["servicio$numfac"][1]['19_101'];
				$saldosOtrosPagos += $_POST["servicio$numfac"][1]['19_101'];
				$zyx++;
			}
			
			$acu_cf_vlrcontr = 0;
			$acu_cc_vlrcontr = 0;

			if($_POST['usoacueductocf'][$numfac] == 'S')
			{
				if($_POST['novedadAcueductoCF'][$numfac] == 'S')
				{
					$acu_cf_tarifa = $_POST["servicio$numfac"][1]['1_101'];
					$acu_cf_vlrsub = -1 * $_POST["servicio$numfac"][1]['3_101'];
					
					$acu_cf_precio = $acu_cf_tarifa - $acu_cf_vlrsub;
					$acu_cf_cant = 1;
					$acu_cf_valor = $acu_cf_precio * $acu_cf_cant;

					if($_POST['estratoclientenum'][$numfac] == 7 )
					{
						$acu_cf_subcont = 50;
						$valor = $acu_cf_tarifa / 2;
						$acu_cf_vlrcontr = $valor;
						$acu_cf_precio = $acu_cf_tarifa + $acu_cf_vlrcontr;
						$acu_cf_valor = $acu_cf_precio * $acu_cf_cant;
					}
					elseif ($_POST['estratoclientenum'][$numfac] == 10) {
						$acu_cf_subcont = 0.30;
						$valor = $acu_cf_tarifa * $acu_cf_subcont;
						$acu_cf_vlrcontr = $valor;
						$acu_cf_precio = $acu_cf_tarifa + $acu_cf_vlrcontr;
						$acu_cf_valor = $acu_cf_precio * $acu_cf_cant;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
					{
						$acu_cf_subcont = 0;
						$valor = $acu_cf_tarifa / 2;
						$acu_cf_precio = $acu_cf_tarifa + $acu_cf_vlrcontr;
						$acu_cf_valor = $acu_cf_precio * $acu_cf_cant;
					}
					else 
					{
						$acu_cf_subcont = $_POST['porsubacueductofijo'][$numfac];
						$acu_cf_vlrcontr = $_POST["servicio$numfac"][1]['5_101'];
						$acu_cf_valor = $acu_cf_precio * $acu_cf_cant;
					}
				}
				else 
				{
					$acu_cf_tarifa = 0;
					$acu_cf_subcont = 0;
					$acu_cf_vlrsub = 0;
					$acu_cf_vlrcontr = 0;
					$acu_cf_precio = 0;
					$acu_cf_cant = 0;
					$acu_cf_valor = 0;
				}
			}
			else
			{
				$acu_cf_tarifa = 0;
				$acu_cf_subcont = 0;
				$acu_cf_vlrsub = 0;
				$acu_cf_vlrcontr = 0;
				$acu_cf_precio = 0;
				$acu_cf_cant = 0;
				$acu_cf_valor = 0;
			}
			if($_POST['usoacueductocs'][$numfac] == 'S')
			{
				if ($_POST['novedadAcueductoCS'][$numfac] == 'S') 
				{
					$tarifa_cb = $tarifa_cc = $_POST['costosubacueducto'][$numfac];
					$valorsub_cc = 0;
					if($_POST['estratoclientenum'][$numfac] == 7)
					{
						$tarifa_cb = $tarifa_cc = $_POST['costosubacueducto'][$numfac];
						$porcentaje_cc = 50;
						$valorcon_cc = ($tarifa_cc * $porcentaje_cc) / 100;
					}
					elseif ( $_POST['estratoclientenum'][$numfac] == 10) {
						$tarifa_cb = $tarifa_cc = $_POST['costosubacueducto'][$numfac];
						$porcentaje_cc = 30;
						$valorcon_cc = ($tarifa_cc * $porcentaje_cc) / 100;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
					{
						$tarifa_cb = $tarifa_cc = $_POST['costosubacueducto'][$numfac];
						$porcentaje_cc = 0;
						$valorcon_cc = 0;
						
					}
					else 
					{
						$porcentaje_cc = 0;
						$valorcon_cc = 0;
					}
					if($_POST['porsubacueducto'][$numfac] != '')
					{
						$porcentaje_cb = $_POST['porsubacueducto'][$numfac];
						$valorsub_cb = ($tarifa_cb * $porcentaje_cb) / 100;
					}
					else
					{
						if($_POST['estratoclientenum'][$numfac] == 7)
						{
							$porcentaje_cb = 50;
							$valorsub_cb = 0;
						}
						elseif ($_POST['estratoclientenum'][$numfac] == 10) {
							$porcentaje_cb = 30;
							$valorsub_cb = 0;
						}
						elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
						{
							
							$tarifa_cb = $tarifa_cc = $_POST['costosubacueducto'][$numfac];
							$porcentaje_cc = 0;
							$valorcon_cc = 0;
							$porcentaje_cb = 0;
							$valorsub_cb = 0;
						}
						else 
						{
							$porcentaje_cb = 0;
							$valorsub_cb = 0;
						}
	
					}
					if($consumo1 > 16)
					{
						$cantidad_cb = 16;
						$valor_cb = 16 * ($tarifa_cb - $valorsub_cb);
						$cantidad_cc = $consumo1 - 16;
						$valor_cc = $cantidad_cc * ($tarifa_cb - $valorsub_cc + $valorcon_cc);
	
					}
					else
					{
						$cantidad_cb = $consumo1;
						$valor_cb = $consumo1 * ($tarifa_cb - $valorsub_cb);
						$cantidad_cc = 0;
						$valor_cc = 0;
	
					}
					
					$acu_cb_tarifa = $tarifa_cb;
					$acu_cb_subcont = $acu_cb_vlrcontr;
					$acu_cb_vlrsub = $valorsub_cb;
					if($_POST['estratoclientenum'][$numfac] == 7 || $_POST['estratoclientenum'][$numfac] == 10)
					{
						if($consumo1 > 16) {
	
							$acu_cb_vlrcontr = ($tarifa_cc * $porcentaje_cc) / 100;
							$valor_cb = 16 * ($tarifa_cb + $acu_cb_vlrcontr);
							$cantidad_cc = $consumo1 - 16;
							$valor_cc = $cantidad_cc * ($tarifa_cb + $acu_cb_vlrcontr);;
						}
						else {
							$acu_cb_vlrcontr = ($tarifa_cc * $porcentaje_cc) / 100;
							$valor_cb = $consumo1 * ($tarifa_cb + $acu_cb_vlrcontr);
						}	
					}
					else {
						$acu_cb_vlrcontr = 0;
					}
					$acu_cb_precio = $acu_cb_tarifa + $acu_cb_vlrcontr - $acu_cb_vlrsub;
					$acu_cb_cant = $cantidad_cb;
					$acu_cb_valor = $valor_cb;
	
					$acu_cc_tarifa = $tarifa_cc;
					$acu_cc_subcont = $porcentaje_cc;
					$acu_cc_vlrsub = 0;
					$acu_cc_vlrcontr = $valorcon_cc;
					$acu_cc_precio = $acu_cc_tarifa + $acu_cc_vlrcontr ;
					$acu_cc_cant = $cantidad_cc;
					$acu_cc_valor = $valor_cc;
	
					$acu_cs_tarifa = 0;
					$acu_cs_subcont = 0;
					$acu_cs_vlrsub = 0;
					$acu_cs_vlrcontr = 0;
					$acu_cs_precio = 0;
					$acu_cs_cant = 0;
					$acu_cs_valor = 0;
				}
				else 
				{
					$acu_cb_tarifa = 0;
					$acu_cb_subcont = 0;
					$acu_cb_vlrsub = 0;
					$acu_cb_vlrcontr = 0;
					$acu_cb_precio = 0;
					$acu_cb_cant = 0;
					$acu_cb_valor = 0;
	
					$acu_cc_tarifa = 0;
					$acu_cc_subcont = 0;
					$acu_cc_vlrsub = 0;
					$acu_cc_vlrcontr = 0;
					$acu_cc_precio = 0;
					$acu_cc_cant = 0;
					$acu_cc_valor = 0;
	
					$acu_cs_tarifa = 0;
					$acu_cs_subcont = 0;
					$acu_cs_vlrsub = 0;
					$acu_cs_vlrcontr = 0;
					$acu_cs_precio = 0;
					$acu_cs_cant = 0;
					$acu_cs_valor = 0;
				}
			}
			else
			{
				$acu_cb_tarifa = 0;
				$acu_cb_subcont = 0;
				$acu_cb_vlrsub = 0;
				$acu_cb_vlrcontr = 0;
				$acu_cb_precio = 0;
				$acu_cb_cant = 0;
				$acu_cb_valor = 0;

				$acu_cc_tarifa = 0;
				$acu_cc_subcont = 0;
				$acu_cc_vlrsub = 0;
				$acu_cc_vlrcontr = 0;
				$acu_cc_precio = 0;
				$acu_cc_cant = 0;
				$acu_cc_valor = 0;

				$acu_cs_tarifa = 0;
				$acu_cs_subcont = 0;
				$acu_cs_vlrsub = 0;
				$acu_cs_vlrcontr = 0;
				$acu_cs_precio = 0;
				$acu_cs_cant = 0;
				$acu_cs_valor = 0;
			}

			$acu_tu_tarifa = '';
			$acu_tu_subcont = '$2.81/m3';
			$acu_tu_vlrsub = '';
			$acu_tu_vlrcontr = '';
			$acu_tu_precio = '';
			$acu_tu_cant = '';
			$acu_tu_valor = '';
			
			$acu_total = $acu_cf_valor + $acu_cb_valor + $acu_cc_valor + $acu_cs_valor;
			
			if($_POST['usoalcantarilladocf'][$numfac] == 'S')
			{
				if($_POST['novedadAlcantarilladoCF'][$numfac] == 'S')
				{
					$alc_cf_tarifa = $_POST["servicio$numfac"][2]['1_101'];
					$alc_cf_subcont = $_POST['porsubalcantarilladofijo'][$numfac];
					$alc_cf_vlrsub = -1 * $_POST["servicio$numfac"][2]['3_101'];
					$alc_cf_vlrcontr = $_POST["servicio$numfac"][2]['5_101'];
					$alc_cf_precio = $alc_cf_tarifa - $alc_cf_vlrsub + $alc_cf_vlrcontr;
					$alc_cf_cant = 1;
					$alc_cf_valor = $alc_cf_precio * $alc_cf_cant;

					if($_POST['estratoclientenum'][$numfac] == 7 )
					{
						$alc_cf_subcont = 50;
						$alc_cf_vlrcontr = $alc_cf_tarifa / 2;
						$alc_cf_precio = $alc_cf_tarifa + $alc_cf_vlrcontr;
						$alc_cf_valor = $alc_cf_precio * $alc_cf_cant;
					}

					if ($_POST['estratoclientenum'][$numfac] == 10) {

						$alc_cf_subcont = 0.30;
						$alc_cf_vlrcontr = $alc_cf_tarifa * $alc_cf_subcont;
						$alc_cf_precio = $alc_cf_tarifa + $alc_cf_vlrcontr;
						$alc_cf_valor = $alc_cf_precio * $alc_cf_cant;
					}
				}
				else
				{
					$alc_cf_tarifa = 0;
					$alc_cf_subcont = 0;
					$alc_cf_vlrsub = 0;
					$alc_cf_vlrcontr = 0;
					$alc_cf_precio = 0;
					$alc_cf_cant = 0;
					$alc_cf_valor = 0;
				}
			}
			else
			{
				$alc_cf_tarifa = 0;
				$alc_cf_subcont = 0;
				$alc_cf_vlrsub = 0;
				$alc_cf_vlrcontr = 0;
				$alc_cf_precio = 0;
				$alc_cf_cant = 0;
				$alc_cf_valor = 0;
			}
			
			if($_POST['usoalcantarilladocs'][$numfac] == 'S')
			{
				if($_POST['novedadAlcantarilladoCS'][$numfac] == 'S')
				{
					$tarifa_ab = $tarifa_ac = $_POST['costosubalcantarillado'][$numfac];
					$valorsub_ac = 0;
					if($_POST['estratoclientenum'][$numfac] == 7 )
					{
						$tarifa_ab = $_POST['costosubalcantarillado'][$numfac];
						$tarifa_ac = $_POST['costosubalcantarillado'][$numfac];
						$porcentaje_ac = 50;
						$valorcon_ac = ($tarifa_ac * $porcentaje_ac) / 100;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 10) {
						$tarifa_ab = $_POST['costosubalcantarillado'][$numfac];
						$tarifa_ac = $_POST['costosubalcantarillado'][$numfac];
						$porcentaje_ac = 30;
						$valorcon_ac = ($tarifa_ac * $porcentaje_ac) / 100;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
					{
						$tarifa_ab = $_POST['costosubalcantarillado'][$numfac];
						$porcentaje_ac = 0;
					}
					else 
					{
						$porcentaje_ac = 0;
						$valorcon_ac = 0;
					}
					
					if($_POST['porsubalcantarillado'][$numfac] != "0")
					{
						$porcentaje_ab = $_POST['porsubalcantarillado'][$numfac];
						$valorsub_ab = ($tarifa_ab * $porcentaje_ab) / 100;
					}
					else
					{
						$valorsub_ab = 0;
						$porcentaje_ab = $_POST['contribucionalcantarillado'][$numfac];;
						
					}
					if($consumo1 > 16)
					{
						$cantidad_ab = 16;
						$valor_ab = 16 * ($tarifa_ab - $valorsub_ab);
						$cantidad_ac = $consumo1 - 16;
						$valor_ac = $cantidad_ac * ($tarifa_ab - $valorsub_ac + $valorcon_ac);
	
					}
					else
					{
						$cantidad_ab = $consumo1;
						$valor_ab = $consumo1 * ($tarifa_ab - $valorsub_ab);
						$cantidad_ac = 0;
						$valor_ac = 0;
					}
	
					$alc_cb_tarifa = $tarifa_ab;
					$alc_cb_subcont = $porcentaje_ab;
					$alc_cb_vlrsub = $valorsub_ab;
					$alc_cb_vlrcontr = 0;
					$alc_cb_precio = $alc_cb_tarifa - $alc_cb_vlrsub;
					$alc_cb_cant = $cantidad_ab;
					$alc_cb_valor = $valor_ab;
	
					if($_POST['estratoclientenum'][$numfac] == 7)
					{
						$alc_cb_vlrcontr = $alc_cb_tarifa / 2;
						$alc_cb_precio = $alc_cb_tarifa + $alc_cb_vlrcontr;
						$alc_cb_valor = $alc_cb_precio * $alc_cb_cant;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 10) {
						$alc_cb_vlrcontr = $alc_cb_tarifa * 0.30;
						$alc_cb_precio = $alc_cb_tarifa + $alc_cb_vlrcontr;
						$alc_cb_valor = $alc_cb_precio * $alc_cb_cant;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
					{
						$alc_cb_vlrcontr = 0;
						$alc_cb_precio = $alc_cb_tarifa;
					}
	
					$alc_cc_tarifa = $tarifa_ac;
					$alc_cc_subcont = $porcentaje_ac;
					$alc_cc_vlrsub = 0;
					$alc_cc_vlrcontr = $valorcon_ac;
					$alc_cc_precio = $alc_cc_tarifa + $alc_cc_vlrcontr;
					$alc_cc_cant = $cantidad_ac;
					$alc_cc_valor = $valor_ac;
	
					if($_POST['estratoclientenum'][$numfac] == 7 || $_POST['estratoclientenum'][$numfac] == 10)
					{
						$alc_cc_valor = $alc_cc_precio * $alc_cc_cant;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
					{
						$alc_cc_tarifa = $_POST['costosubalcantarillado'][$numfac];;
						$alc_cc_precio = $alc_cc_tarifa + $alc_cc_vlrcontr;
					}
	
					$alc_cs_tarifa = 0;
					$alc_cs_subcont = 0;
					$alc_cs_vlrsub = 0;
					$alc_cs_vlrcontr = 0;
					$alc_cs_precio = 0;
					$alc_cs_cant = 0;
					$alc_cs_valor = 0;
				}
				else
				{
					$alc_cb_tarifa = 0;
					$alc_cb_subcont = 0;
					$alc_cb_vlrsub = 0;
					$alc_cb_vlrcontr = 0;
					$alc_cb_precio = 0;
					$alc_cb_cant = 0;
					$alc_cb_valor = 0;
	
					$alc_cc_tarifa = 0;
					$alc_cc_subcont = 0;
					$alc_cc_vlrsub = 0;
					$alc_cc_vlrcontr = 0;
					$alc_cc_precio = 0;
					$alc_cc_cant = 0;
					$alc_cc_valor = 0;
	
					$alc_cs_tarifa = 0;
					$alc_cs_subcont = 0;
					$alc_cs_vlrsub = 0;
					$alc_cs_vlrcontr = 0;
					$alc_cs_precio = 0;
					$alc_cs_cant = 0;
					$alc_cs_valor = 0;
				}
			}
			else
			{
				$alc_cb_tarifa = 0;
				$alc_cb_subcont = 0;
				$alc_cb_vlrsub = 0;
				$alc_cb_vlrcontr = 0;
				$alc_cb_precio = 0;
				$alc_cb_cant = 0;
				$alc_cb_valor = 0;

				$alc_cc_tarifa = 0;
				$alc_cc_subcont = 0;
				$alc_cc_vlrsub = 0;
				$alc_cc_vlrcontr = 0;
				$alc_cc_precio = 0;
				$alc_cc_cant = 0;
				$alc_cc_valor = 0;

				$alc_cs_tarifa = 0;
				$alc_cs_subcont = 0;
				$alc_cs_vlrsub = 0;
				$alc_cs_vlrcontr = 0;
				$alc_cs_precio = 0;
				$alc_cs_cant = 0;
				$alc_cs_valor = 0;
			}

			$alc_tr_tarifa = '';
			$alc_tr_subcont = '$11.01/m3';
			$alc_tr_vlrsub = '';
			$alc_tr_vlrcontr = '';
			$alc_tr_precio = '';
			$alc_tr_cant = '';
			$alc_tr_valor = '';

			$alc_total = $alc_cf_valor + $alc_cb_valor + $alc_cc_valor + $alc_cs_valor;

			if($_POST['usoaseocf'][$numfac] == 'S')
			{
				if($_POST['novedadAseoCF'][$numfac] == 'S')
				{
					$ase_cf_tarifa = $_POST["servicio$numfac"][3]['1_101'];;
					$ase_cf_subcont = $_POST['porsubaseo'][$numfac];
					$ase_cf_vlrsub = -1 * $_POST["servicio$numfac"][3]['3_101'];;
					$ase_cf_vlrcontr = 0;
					$ase_cf_precio = $ase_cf_tarifa - $ase_cf_vlrsub;
					$ase_cf_cant = 1;
					$ase_cf_valor = $ase_cf_precio * $ase_cf_cant;
		
					if($_POST['estratoclientenum'][$numfac] == 7)
					{
						$ase_cf_subcont = 50;
						$ase_cf_vlrcontr = $ase_cf_tarifa / 2;
						$ase_cf_precio = $ase_cf_tarifa + $ase_cf_vlrcontr;
						$ase_cf_valor = $ase_cf_precio * $ase_cf_cant;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 10) {
						$ase_cf_subcont = 0.30;
						$ase_cf_vlrcontr = $ase_cf_tarifa * $ase_cf_subcont;
						$ase_cf_precio = $ase_cf_tarifa + $ase_cf_vlrcontr;
						$ase_cf_valor = $ase_cf_precio * $ase_cf_cant;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 9 || $_POST['estratoclientenum'][$numfac] == 8)
					{
						$ase_cf_subcont = 0;
					}
		
					$tarifa_aseo = $_POST['costosubaseo'][$numfac];
					$porcentaje_aseo = $ase_cf_subcont;
					$valorsub_aseo = ($_POST['costosubaseo'][$numfac] *$_POST['porsubaseo'][$numfac]) / 100;
				}
				else 
				{
					$ase_cf_tarifa = 0;
					$ase_cf_subcont = 0;
					$ase_cf_vlrsub = 0;
					$ase_cf_vlrcontr = 0;
					$ase_cf_precio = 0;
					$ase_cf_cant = 0;
					$ase_cf_valor = 0;
				}
				
			}
			else 
			{
				$ase_cf_tarifa = 0;
				$ase_cf_subcont = 0;
				$ase_cf_vlrsub = 0;
				$ase_cf_vlrcontr = 0;
				$ase_cf_precio = 0;
				$ase_cf_cant = 0;
				$ase_cf_valor = 0;
			}
			
			
			//echo $_POST['usoaseocs'][$numfac]."<br>";

			if($_POST['usoaseocs'][$numfac] == 'S')
			{
				if($_POST['novedadAseoCS'][$numfac] == 'S')
				{
					$ase_cv_tarifa = $tarifa_aseo;
					$ase_cv_subcont = $porcentaje_aseo;
					$ase_cv_vlrsub = $valorsub_aseo;
					$ase_cv_vlrcontr = 0;
					$ase_cv_precio = $ase_cv_tarifa - $ase_cv_vlrsub + $ase_cv_vlrcontr;
					$ase_cv_cant = 1;
					$ase_cv_valor = $ase_cv_precio * $ase_cv_cant ;

					if($_POST['estratoclientenum'][$numfac] == 7 )
					{
						$porcentaje_aseo = 50;
						$valorcon_aseo = ($tarifa_aseo * $porcentaje_aseo) / 100;
						$ase_cv_vlrcontr = $tarifa_aseo / 2;
						$ase_cv_precio = $ase_cv_tarifa - $ase_cv_vlrsub + $ase_cv_vlrcontr;
						$ase_cv_valor = $ase_cv_precio * $ase_cv_cant ;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 10) {
						$porcentaje_aseo = 0.30;
						$valorcon_aseo = ($tarifa_aseo * $porcentaje_aseo) / 100;
						$ase_cv_vlrcontr = $tarifa_aseo * 0.30;
						$ase_cv_precio = $ase_cv_tarifa - $ase_cv_vlrsub + $ase_cv_vlrcontr;
						$ase_cv_valor = $ase_cv_precio * $ase_cv_cant ;
					}
					elseif($_POST['estratoclientenum'][$numfac] == 8 || $_POST['estratoclientenum'][$numfac] == 9)
					{
						$porcentaje_aseo = 0;
					}
					else 
					{
						$porcentaje_aseo = 0;
						$valorcon_aseo = 0;
					}
				}
				else
				{
					$ase_cv_tarifa = 0;
					$ase_cv_subcont = 0;
					$ase_cv_vlrsub = 0;
					$ase_cv_vlrcontr = 0;
					$ase_cv_precio = 0;
					$ase_cv_cant = 0;
					$ase_cv_valor = 0;
				}
			}
			else 
			{
				$ase_cv_tarifa = 0;
				$ase_cv_subcont = 0;
				$ase_cv_vlrsub = 0;
				$ase_cv_vlrcontr = 0;
				$ase_cv_precio = 0;
				$ase_cv_cant = 0;
				$ase_cv_valor = 0;
			}
			

			$ase_total = $ase_cf_valor +$ase_cv_valor;

			$total_servicios = $acu_total + $alc_total + $ase_total;
			$total_factura = $total_servicios + $saldosOtrosPagos + $valor_ap;
			$fechap = explode('-', $_POST['fechalimite']);
			$fecha_limite = "$fechap[2]/$fechap[1]/$fechap[0]";
			//codigo barras
			$cod00=415;//primer separador
			$cod01 = '0000000000000';//codigo GS1 Asignado
			$cod02 = str_pad($numfac,18,"0", STR_PAD_LEFT);//numero factura
			$cod03 = str_pad($totalfactura,10,"0", STR_PAD_LEFT);//valor total factura
			$cod04 = $fechap[0].$fechap[1].$fechap[2];//fecha limite
			$codtotn = "($cod00)$cod01(8020)$cod02(3900)$cod03(96)$cod04";//codigo mostrar
			$codtot =chr(241)."$cod00".$cod01."8020".$cod02.chr(241)."3900".$cod03.chr(241)."96".$cod04;//codigo para banco
			
			//estilo del codigo de barras
			$style = array(
			'position' => 'C',
			'align' => 'C',
			'stretch' => false,
			'fitwidth' => true,
			'cellfitalign' => '',
			'border' => false,
			'hpadding' => 'auto',
			'vpadding' => 'auto',
			'fgcolor' => array(0,0,0),
			'bgcolor' => false,
			'text' => true,
			'font' => 'helvetica',
			'fontsize' => 8,
			'stretchtext' => 1);
			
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
			
			$frecuencu_rec = 2;
			$frecuencu_bar = 1;
			$val_cft = 5195.27;
			$val_cvna = 219802.16;
			$val_trn = 0.05760;
			$val_tra = 0;
			$val_tfa = 0;
			$val_cva = 211010.08;
			$val_tfn = 0;
		}
		//cuadro 1 
		{
			$pdf->Image('imagenes/aguascastillo.jpg',158,9,40,20);
			$pdf->SetY(10+$yy);
			
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(208,0,'MUNICIPIO DE EL CASTILLO',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'AGUAS DEL CASTILLO S.A. E.S.P',0,1,'C',false,0,0,false,'T','C');
			$pdf->Cell(208,0,'NIT 901119669-8',0,1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 8);
			$pdf->Cell(208,0,'CALLE 11 # 8-75 CON CARRERA 9 # 11-05',0,1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6.5);
			$pdf->Cell(208,0,'www.aguasdelcastillo.com.co celular 3142112101',0,1,'C',false,0,0,false,'T','C');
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
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(43,0,substr($nomcliente,0,26),'R',1,'L',false,0,0,false,'T','C');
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
			$pdf->Cell(24,0,'',$serialmedidor,0,'L',false,0,0,false,'T','C');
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
			$pdf->Cell(30,0,$_POST['facVencidas'][$numfac],'R',1,'L',false,0,0,false,'T','C');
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
				$pdf->Cell(15,0,number_format($acu_cf_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cf_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Básico','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cb_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Complementario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cc_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cc_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Consumo Suntuario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($acu_cs_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($acu_cs_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Tasa de Uso de Agua','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_tarifa,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,$acu_tu_subcont,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_vlrsub,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_vlrcontr,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_precio,'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_cant,'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,$acu_tu_valor,'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Acueducto:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format($acu_total,2,".",","),1,1,'R',false,0,0,false,'T','C');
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
				$pdf->Cell(15,0,number_format($alc_cf_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cf_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Básico','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cb_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cb_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'Consumo Complementario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cc_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cc_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Consumo Suntuario','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_cs_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_cs_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(31,0,'Tasa Retributiva','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($alc_tr_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($alc_tr_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Alcantarillado:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format($alc_total,2,".",","),1,1,'R',false,0,0,false,'T','C');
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
				$pdf->Cell(15,0,number_format($ase_cf_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($ase_cf_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cf_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');

				$pdf->Cell(31,0,'CVNA','L',0,'L',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_tarifa,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(19,0,number_format($ase_cv_subcont,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_vlrsub,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_vlrcontr,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_precio,2,".",","),'',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_cant,0,".",","),'',0,'C',false,0,0,false,'T','C');
				$pdf->Cell(15,0,number_format($ase_cv_valor,2,".",","),'R',1,'R',false,0,0,false,'T','C');
				
				$pdf->Cell(110,0,'Total Aseo:','L',0,'R',false,0,0,false,'T','C');
				$pdf->Cell(30,0,number_format($ase_total,2,".",","),1,1,'R',false,0,0,false,'T','C');
			}
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->Cell(110,0,'TOTAL:','LB',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(30,0,number_format($total_servicios,2,".",","),1,1,'R',false,0,0,false,'T','C');
		}
		//cuadro 5
		{
			$pdf->Cell(110,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->Cell(110,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 8);
			$pdf->MultiCell(140,0,'Apreciado Usuario: Si usted no cancela la factura al siguiente dia de la fecha limite de pago se SUSPENDERA EL SERVICIO y se generara cobro por suspensión y reinstalción.',0,'C',false,1,'','',true,0,false,true,19,'T',false);
			$pdf->Cell(140,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->Cell(110,0,'',0,1,'R',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 6);
			$pdf->Cell(140,0,'Vigilada por la Superintendencia de Servicios Publicos Domiciliarios S.S.P.D.',0,1,'C',false,0,0,false,'T','C');
		}
		//cuadro 6
		{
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
			$pdf->Cell(206,0,'Banco Agrario Cuenta Corriente 345120000525','RLB',1,'C',false,0,0,false,'T','C');
			$pdf->write1DBarcode($codtotn, 'C128',50,225,160, 18, 0.25, $style, 'N');
			$pdf->SetY(199+$yy);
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
			$datay = array($consumo7,$consumo6,$consumo5,$consumo4,$consumo3,$consumo2,$consumo1);
			$graph = new Graph(350,220,'auto');
			$graph->SetScale("textlin");
			$graph->yaxis->SetTickPositions(array(0,1,5,10,15,20,25,30,35,40,45,50), array(2.5,7.5,12.5,17.5,22.5,27.5,32.5,37.5,42.5,47.5));
			$graph->SetBox(false);
			$graph->ygrid->SetFill(false);
			$graph->xaxis->SetTickLabels(array($mes1,$mes2,$mes3,$mes4,$mes5,$mes6,$mes7));
			$graph->yaxis->HideLine(false);
			$graph->yaxis->HideTicks(false,false);
			$b1plot = new BarPlot($datay);
			$graph->Add($b1plot);
			$b1plot->SetColor("white");
			$b1plot->SetFillGradient("#4B0082","white",GRAD_LEFT_REFLECTION);
			$b1plot->SetWidth(35);
			$grafica = 'graficobarras'.$numfac.'.jpg';
			unlink('informacion/temp/'.$grafica);
			$sArchivo = 'informacion/temp/'.$grafica;
			$graph->Stroke($sArchivo);
			$ruta_relativa = 'informacion/temp/';
			$html = '
			<table cellpadding="1" cellspacing="1" border="0" style="text-align:center;width:70%;">
			<tr><td style="text-align:center;"><img src="'.$ruta_relativa.$grafica.'" border="0" height="120" width="350" align="middle" /></td></tr>
			</table>';
			
			$pdf->SetY(30.3+$yy);
			$pdf->SetX(55+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(151,0,'DATOS CONSUMOS','RT',1,'C',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(151,0,'ACUEDUCTO Y ALCANTARILLADO','R',1,'L',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', '', 7);
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(40,0,'Novedad de Lectura','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Lectura Anterior','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Lectura Actual','',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(37,0,'Consumo (m3)','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetFont('helvetica', 'B', 7);
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(40,0,$_POST['observacion'][$numfac],'',0,'L',false,0,0,false,'T','C');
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
			$pdf->Cell(15,0,number_format($val_cft,2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TRN:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format($val_trn,5,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TFA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format($val_tfa,2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(24,0,'','',1,'L',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(33,0,'Frecuencia Barrido:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(10,0,$frecuencu_bar,'',0,'C',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'CVNA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format($val_cvna,2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TRA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format($val_tra,2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(52,0,'','',1,'L',false,0,0,false,'T','C');
			
			$pdf->SetX(55+$xx);
			$pdf->Cell(43,0,'','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'CVA:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format($val_cva,2,".",","),'',0,'R',false,0,0,false,'T','C');
			$pdf->Cell(13,0,'TFN:','',0,'L',false,0,0,false,'T','C');
			$pdf->Cell(15,0,number_format($val_tfn,2,".",","),'',0,'R',false,0,0,false,'T','C');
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
			$pdf->Cell(66,0,'ACUERDO DE PAGO','RT',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', '', 7);
			$pdf->Cell(20,0,'Valor: ',0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(46,0,number_format($valor_ap,2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(20,0,'Saldo: ',0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(46,0,number_format($saldo_ap,2,".",","),'R',1,'R',false,0,0,false,'T','C');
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
			$pdf->Cell(26,0,number_format($valor_otros[0],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[1],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[1],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[2],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[2],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[3],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[3],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[4],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[4],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[5],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[5],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[6],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[6],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[7],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[7],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[8],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[8],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(40,0,$concepto_otros[9],0,0,'L',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($valor_otros[9],2,".",","),'R',1,'R',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 7);
			$pdf->Cell(40,0,'Total Otros','B',0,'l',false,0,0,false,'T','C');
			$pdf->Cell(26,0,number_format($saldosOtrosPagos,2,".",","),'RB',1,'R',false,0,0,false,'T','R');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->Cell(66,0,'PAGUE HASTA','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(66,0,$fecha_limite,'RB',1,'C',false,0,0,false,'T','R');
			$pdf->SetX(140+$xx);
			$pdf->SetFont('helvetica', 'B', 12);
			$pdf->Cell(66,0,'TOTAL A PAGAR','R',1,'C',false,0,0,false,'T','C');
			$pdf->SetX(140+$xx);
			$pdf->Cell(66,0,number_format(ceil ($total_factura / 100) * 100,2,".",","),'RB',1,'C',false,0,0,false,'T','R');
			$pdf->SetY(171 +$yy);
			$pdf->SetX(150+$xx);
			$pdf->SetFont('helvetica', '', 6);
			$pdf->MultiCell(45,0,'La presente factura presta méritoejecutivo Art. 130 Ley 142/94',0,'C',false,0,'','',true,0,false,true,19,'T',false);
			$pdf->Image('imagenes/firma.png',150,174,40,18);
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

	$pdf->Output('Listadofacturas.pdf', 'I');
?>