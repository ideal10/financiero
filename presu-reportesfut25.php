<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Presupuesto</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function pdf() {
			document.form2.action = "pdfejecuciongastos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "presu-ejecuciongastosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<tr>
			<?php
			$informes = [];
			$informes[1] = "538";
			$informes[2] = "539";
			$informes[3] = "540";
			$informes[4] = "541";
			$informes[5] = "543";
			$informes[6] = "544";
			?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onClick="location.href='presu-reportesfut.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='descargartxt.php?id=<?php echo "informecgr.txt"; ?>&dire=archivos'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo "archivos/" . $_SESSION['usuario'] . "informecgr" . $fec . ".csv"; ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='presu-reportesfut.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="presu-reportesfut25.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$sqlr = "select *from pptocuentaspptoinicial where cuenta='$_POST[cuenta]' and vigencia='$vigusu'";
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['valor'] = $row[5];
				$_POST['valor2'] = $row[5];
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		$sqlr = "select *from configbasica where estado='S'";
		$res = mysql_query($sqlr, $linkbd);
		while ($row = mysql_fetch_row($res)) {
			$_POST['nitentidad'] = $row[0];
			$_POST['entidad'] = $row[1];
			$_POST['codent'] = $row[8];
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="6">.: SGR INGRESOS</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='presu-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class='saludo1'>Periodos</td>
				<td>
					<select name="periodos" id="periodos" onChange="validar()" style="width:45%;">
						<option value="">Sel..</option>
						<?php
						$sqlr = "Select * from chip_periodos  where estado='S' order by id";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ($row[0] == $_POST['periodos']) {
								echo "<option value='$row[0]' SELECTED>$row[2]</option>";
								$_POST['periodo'] = $row[1];
								$_POST['cperiodo'] = $row[2];
							} else {
								echo "<option value='$row[0]'>$row[2]</option>";
							}
						}
						?>
					</select>
					<input type="hidden" name="periodo" value="<?php echo $_POST['periodo'] ?>">
					<input type="text" name="cperiodo" value="<?php echo $_POST['cperiodo'] ?>" style="width:45%;" readonly>
				</td>
				<td class="saludo3" style="width:11%;">Codigo Entidad</td>
				<td>
					<input name="codent" type="text" value="<?php echo $_POST['codent'] ?>">
					<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
					<input type="hidden" value="1" name="oculto">
				</td>
			</tr>
		</table>
		<?php
		if ($_POST['bc'] != '') //**** busca cuenta
		{
			$nresul = buscacuentapres($_POST['cuenta'], 2);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
				$sqlr = "select * from pptocuentaspptoinicial where cuenta='$_POST[cuenta]' and vigencia='$vigusu' and vigenciaf='$vigusu'";
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['valor'] = $row[5];
				$_POST['valor2'] = $row[5];
				echo "<script>document.form2.fecha.focus(); document.form2.fecha.select();</script>";
			} else {
				$_POST['ncuenta'] = "";
				echo "<script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
			}
		}
		?>
		<div class="subpantallap" style="height:66.5%; width:99.6%;">
			<?php
			$oculto = $_POST['oculto'];
			$iter = "zebra1";
			$iter2 = "zebra2";
			if ($_POST['oculto']) {
				$cuentanp = [];
				$namearch = "archivos/" . $_SESSION['usuario'] . "informecgr" . $fec . ".csv";
				$Descriptor1 = fopen($namearch, "w+");
				$namearch2 = "archivos/informecgr.txt";
				$Descriptor2 = fopen($namearch2, "w+");
				echo "
						<table class='inicio' align='center' '>
							<tr><td colspan='16' class='titulos'>.: F50.2  EJECUCI&Oacute;N DE INGRESOS:</td></tr>
							<tr><td colspan='5'>Resultados Encontrados: $ntr</td></tr>
							<tr>
								<td class='titulos2'>Codigo</td>
								<td class='titulos2'>Recurso</td>
								<td class='titulos2'>Origen</td>
								<td class='titulos2' >Destino</td>
								<td class='titulos2'>Situacion de Fondos</td>
								<td class='titulos2'>No Reg Recaudos</td>
								<td class='titulos2'>Entidad Reciproca</td>
								<td class='titulos2'>Acto Admin</td>
								<td class='titulos2'>Recaudos</td>
								<td class='titulos2'>Devoluciones</td>
								<td class='titulos2'>Reversion Recaudos</td>
								<td class='titulos2'>Recaudos Vig Anteriores</td>
								<td class='titulos2'>REVERSION DE RECAUDOS DE VIGENCIAS ANT. (Dif de ingresos tributarios)</td>
							</tr>";
				$mes1 = substr($_POST['periodo'], 1, 2);
				$mes2 = substr($_POST['periodo'], 3, 2);
				$_POST['fecha'] = '01' . '/' . $mes1 . '/' . $vigusu;
				$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $vigusu;
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$linkbd = conectar_bd();
				$sqlr1 = "select codcontaduria from configbasica";
				$res1 = mysql_query($sqlr1, $linkbd);
				$rowr = mysql_fetch_row($res1);
				$res1 = $rowr[0];
				$sqlr = "create  temporary table usr_session (id int(11),codigo varchar(100),recurso varchar(10),origen varchar(10),destino varchar(10),situacion varchar(10),nreg varchar(10), entidad varchar(50), acto varchar(5),definitivo double, devoluciones double, reversiones double, recvigant double, revrecvigant double)";
				mysql_query($sqlr, $linkbd);
				$sqlr2 = "Select distinct cuenta, tipo, vigencia, vigenciaf from pptocuentas where clasificacion='ingresos' and  (vigencia='$vigusu' or vigenciaf='$vigusu') and tipo='Auxiliar' order by cuenta";
				$pctas = [];
				$tpctas = [];
				$pctasvig1 = [];
				$pctasvig2 = [];
				$i = 0;
				$rescta = mysql_query($sqlr2, $linkbd);
				while ($row = mysql_fetch_row($rescta)) {
					$pctas[] = $row[0];
					$tpctas[$row[0]] = $row[1];
					$pctasvig1[$row[0]] = $row[2];
					$pctasvig2[$row[0]] = $row[3];
				}
				mysql_free_result($rescta);
				$i = 0;
				fputs($Descriptor1, "S;" . $_POST['codent'] . ";" . $_POST['periodo'] . ";" . $vigusu . ";FUT_INGRESOS\r\n");
				fputs($Descriptor2, "S\t" . $_POST['codent'] . "\t" . $_POST['periodo'] . "\t" . $vigusu . "\tFUT_INGRESOS\r\n");
				for ($x = 0; $x < count($pctas); $x++) {
					$crit1 = " ";
					$crit2 = " ";
					$crit3 = " ";
					$crit4 = " ";
					$crit5 = " ";
					$adicion = 0;
					$pi = 0;
					$reduccion = 0;
					$cuentas = $row[0];
					//**** codigo
					$sqlr = "Select distinct cuenta,nombre, futcoding  from pptocuentas where cuenta='" . $pctas[$x] . "' and (vigencia='" . $vigusu . "' or vigenciaf='$vigusu') and tipo='Auxiliar' ";
					$resi = mysql_query($sqlr, $linkbd);
					$rowi = mysql_fetch_row($resi);
					$cuenta = $rowi[0];
					$nomcuenta = $rowi[1];
					$codigo = $rowi[2];
					$recurso = $rowi[3];
					$origen = $rowi[4];
					$destino = $rowi[5];
					$tercero = $rowi[6];
					$situacion = $rowi[10];
					$acto = 1;
					if ($codigo == '' || $codigo == '-1') {
						$cuentanp[] = $cuenta;
					}
					//*****ppto inicial ********
					$sqlr3 = "
							SELECT DISTINCT
          						pptocomprobante_det.cuenta,
								sum(pptocomprobante_det.valdebito),
							  	sum(pptocomprobante_det.valcredito)
     						FROM 
								pptocomprobante_det, 
								pptocomprobante_cab
    						WHERE     
								pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp = '1'
          						AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
         						AND pptocomprobante_cab.estado = 1
          						AND (pptocomprobante_det.valdebito > 0 OR pptocomprobante_det.valcredito > 0)			   
								AND(pptocomprobante_cab.VIGENCIA=" . $pctasvig1[$pctas[$x]] . " or pptocomprobante_cab.VIGENCIA=" . $pctasvig2[$pctas[$x]] . ")
	  							AND(pptocomprobante_det.VIGENCIA=" . $pctasvig1[$pctas[$x]] . " or pptocomprobante_det.VIGENCIA=" . $pctasvig2[$pctas[$x]] . ")
		   						AND pptocomprobante_cab.fecha BETWEEN '' AND '$fechaf'		   
          						AND pptocomprobante_det.cuenta = '" . $pctas[$x] . "' 
		  					GROUP BY 
								pptocomprobante_det.cuenta
  							ORDER BY 
								pptocomprobante_det.cuenta";
					$res = mysql_query($sqlr3, $linkbd);
					$row = mysql_fetch_row($res);
					$vitot = 0;
					//*** todos los ingresos ***
					$sqlr3 = "
							SELECT DISTINCT
          						pptocomprobante_det.cuenta,
								sum(pptocomprobante_det.valdebito),
								sum(pptocomprobante_det.valcredito)
     						FROM 
								pptocomprobante_det, 
								pptocomprobante_cab, 
								pptotipo_comprobante
    						WHERE     
								pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
          						AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
          						AND pptocomprobante_cab.estado = 1
          						AND (   pptocomprobante_det.valdebito > 0 OR pptocomprobante_det.valcredito > 0)			   
								AND(pptocomprobante_cab.VIGENCIA=" . $pctasvig1[$pctas[$x]] . " or pptocomprobante_cab.VIGENCIA=" . $pctasvig2[$pctas[$x]] . ")
	  							AND(pptocomprobante_det.VIGENCIA=" . $pctasvig1[$pctas[$x]] . " or pptocomprobante_det.VIGENCIA=" . $pctasvig2[$pctas[$x]] . ")
		    					AND pptocomprobante_cab.fecha BETWEEN '' AND '$fechaf'
          						AND pptocomprobante_cab.tipo_comp = pptotipo_comprobante.codigo 
		  						AND (pptotipo_comprobante.tipo = 'I' or pptotipo_comprobante.tipo = 'D')		   
          						AND pptocomprobante_det.cuenta = '" . $pctas[$x] . "' 
		  					GROUP BY 
								pptocomprobante_det.cuenta
  							ORDER BY 
							 	pptocomprobante_det.cuenta";
					$res = mysql_query($sqlr3, $linkbd);
					$row = mysql_fetch_row($res);
					$vitot += $row[1];
					$definitivo = $vitot;
					$i += 1;
					$sqlr = "insert into usr_session (id,codigo ,recurso ,origen ,destino ,situacion ,nreg , entidad , acto ,definitivo , devoluciones , reversiones , recvigant ,   revrecvigant) values($i,'" . $codigo . "','" . $recurso . "','" . $origen . "','" . $destino . "','" . $situacion . "','1','" . $tercero . "',1," . $vitot . ",0,0,0,0)";
					mysql_query($sqlr, $linkbd);
				}
				$sqlr = "select DISTINCT codigo ,recurso ,origen ,destino ,situacion , entidad,  sum(definitivo)  from usr_session group by codigo,recurso,origen,destino,entidad order by codigo ";
				$rest = mysql_query($sqlr, $linkbd);
				while ($rowt = mysql_fetch_row($rest)) {
					$codigo = $rowt[0];
					$recurso = $rowt[1];
					$origen = $rowt[2];
					$destino = $rowt[3];
					$situacion = $rowt[4];
					$acto = 1;
					$vitot = $rowt[6];
					$tercero = $rowt[5];
					echo "
							<tr class='$iter'>
								<td >$codigo</td>
								<td >$recurso</td>
								<td >$origen</td>
								<td>$destino</td>
								<td >$situacion</td>
								<td >1</td>
								<td >$tercero</td>
								<td >1</td>
								<td >" . number_format((float) ($vitot ?? 0), (int) "2", ",", ".") . "</td>
								<td >0</td>
								<td >0</td>
								<td>0</td>
								<td >0</td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					fputs($Descriptor1, "D;" . $codigo . ";" . $recurso . ";" . $origen . ";" . $destino . ";" . $situacion . ";1;" . $tercero . ";1;" . $vitot . ";0;0;0;0\r\n");
					fputs($Descriptor2, "D\t" . $codigo . "\t" . $recurso . "\t" . $origen . "\t" . $destino . "\t" . $situacion . "\t1\t" . $tercero . "\t1\t" . $vitot . "\t0\t0\t0\t0\r\n");
				}
				echo "</table>";
				for ($d = 0; $d < count($cuentanp); $d++) {
					echo "<div class='saludo1'>No Parametrizada: $cuentanp[$d]</div>";
				}
				fclose($Descriptor1);
				fclose($Descriptor2);
			} //oculto
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>