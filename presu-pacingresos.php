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
	<title>:: SPID - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = 2;
				document.form2.submit();
			}
		}
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfejecucioningresos.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excell() {
			document.form2.action = "presu-ejecucioningresosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("presu");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("presu"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-pac.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="presu-pacingresos.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="2">.: INGRESOS VIGENCIA</td>
				<td class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Vigencia:</td>
				<td><input type="text" value="<?php echo $vigusu ?>" name="vigencias" readonly=""> <input type="button" name="generar" value="Generar" onClick="document.form2.submit()"> <input type="hidden" value="1" name="oculto"></td>
			</tr>

		</table>
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$_POST['vigencia'] = $vigusu;
		//**** busca cuenta
		if ($_POST['bc'] != '') {
			$nresul = buscacuentapres($_POST['cuenta'], 1);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
		?>
				<script>
					document.form2.fecha.focus();
					document.form2.fecha.select();
				</script>
			<?php
			} else {
				$_POST['ncuenta'] = "";
			?>
				<script>
					alert("Cuenta Incorrecta");
					document.form2.cuenta.focus();
				</script>
		<?php
			}
		}
		?>
		<div class="subpantallap" style="height:67%; width:99.6%;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$meses = [];
				$niveles = [];
				$linkbd = conectar_bd();
				$sqlr = "select *from meses where tipo='M' order by id";
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$meses[$row[0]][0] = $row[0];
					$meses[$row[0]][1] = $row[1];
				}

				$sqlr = "select *from nivelesctasing where estado='S'";
				$res = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($res)) {
					$niveles[] = $row[3];
					//	echo "<br>".$row[3];
				}

				$sumareca = 0;
				$sumarp = 0;
				$sumaop = 0;
				$sumap = 0;
				$sumai = 0;
				$sumapi = 0;
				$sumapad = 0;
				$sumapred = 0;
				$sumapcr = 0;
				$sumapccr = 0;
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha2'], $fecha);
				$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$sqlr2 = "Select distinct cuenta, tipo, vigencia, vigenciaf from pptocuentas where TIPO='Auxiliar' and CLASIFICACION='ingresos' and  (vigencia='" . $vigusu . "' or vigenciaf='$vigusu') order by cuenta";
				//echo "$sqlr2";
				$pctas = [];
				$tpctas = [];
				$pctasvig1 = [];
				$pctasvig2 = [];
				$ingctas[] = [];
				$rescta = mysql_query($sqlr2, $linkbd);
				while ($row = mysql_fetch_row($rescta)) {
					$pctas[] = $row[0];
					$tpctas[$row[0]] = $row[1];
					$pctasvig1[$row[0]] = $row[2];
					$pctasvig2[$row[0]] = $row[3];
					// 	echo "<br>$row[0]:".$tpctas[$row[0]];
				}
				mysql_free_result($rescta);
				//echo "tc:".count($pctas);
				$iter = "zebra1";
				$iter2 = "zebra2";
				$nm = count($meses);
				echo "<table class='inicio' ><tr><td colspan='" . ($nm + 3) . "' class='titulos'>PAC INGRESOS $vigusu</td></tr>";
				echo "<tr><td class='titulos2'>Rubro </td><td class='titulos2'>Nombre</td>";
				for ($x = 1; $x <= $nm; $x++) {
					echo "<td class='titulos2'>" . $meses[$x][1] . "</td>";
				}
				echo "<td class='titulos2'>TOTAL</td></tr>";
				for ($x = 0; $x < count($pctas); $x++) {
					//$nc=buscacuentap($_POST[cuenta]);
					$pdef = 0;
					$vitot = 0;
					$todos = 0;
					//$sqlr="Select distinct cuenta from pptocuentaspptoinicial where (left(cuenta,1)='1' OR left(cuenta,2)='R1')  and vigencia='".$_POST[vigencias]."' order by cuenta"; 	 	 
					$tama = strlen($pctas[$x]);
					$ctaniv = substr($pctas[$x], 0, $tama);
					// echo "<br>".$ctaniv; 
					//$nt=existecuentain($ctaniv);	
					//$vitot=$vi+$vit+$viret+$vissf+$notas+$visinrec;
					//$vporcentaje=round(($vitot/$pdef)*100,2);
					$negrilla = "style='font-weight:bold'";
					$tcta = "0";
					echo "<tr class='$iter'>";
					$ctaniv = $pctas[$x];
					$nt = existecuentain($ctaniv);
					echo "<td $negrilla><input type='hidden' name='tcodcuenta[]' value='$tcta'><input type='hidden' name='codcuenta[]' value='$ctaniv'>" . $ctaniv . "</td>
		<td $negrilla><input type='hidden' name='nomcuenta[]' value='$nt'>" . strtoupper($nt) . "</td>";
					for ($m = 1; $m <= $nm; $m++) {
						$vitot = 0;
						//**** PRUEBA TODOS LOS INGRESOS
						//*** todos los ingresos ***
						$sqlr3 = "SELECT DISTINCT
          pptocomprobante_det.cuenta,
          sum(pptocomprobante_det.valdebito),
          sum(pptocomprobante_det.valcredito)
     FROM pptocomprobante_det, pptocomprobante_cab, pptotipo_comprobante
    WHERE     pptocomprobante_cab.tipo_comp = pptocomprobante_det.tipo_comp
          AND pptocomprobante_det.numerotipo = pptocomprobante_cab.numerotipo
          AND pptocomprobante_cab.estado = 1
          AND pptocomprobante_det.valdebito > 0              
AND(pptocomprobante_cab.VIGENCIA=" . $pctasvig1[$pctas[$x]] . " or pptocomprobante_cab.VIGENCIA=" . $pctasvig2[$pctas[$x]] . ")
	  AND(pptocomprobante_det.VIGENCIA=" . $pctasvig1[$pctas[$x]] . " or pptocomprobante_det.VIGENCIA=" . $pctasvig2[$pctas[$x]] . ")
		    AND MONTH(pptocomprobante_cab.fecha) = '" . $m . "' 
          AND pptocomprobante_cab.tipo_comp = pptotipo_comprobante.codigo 
		  AND (pptotipo_comprobante.tipo = 'I' or pptotipo_comprobante.tipo = 'D') AND pptocomprobante_det.cuenta = '" . $pctas[$x] . "' 
		  GROUP BY pptocomprobante_det.cuenta
   ORDER BY pptocomprobante_det.cuenta";
						$res = mysql_query($sqlr3, $linkbd);
						$row = mysql_fetch_row($res);
						//echo $sqlr3."<br>";
						$vitot = $row[1];
						$tcta += $vitot;
						$ingctas["$pctas[$x]"][$m] = $vitot + 0;
						echo "<td>" . number_format($ingctas["$pctas[$x]"][$m], 2, ",", ".") . "</td>";
					}
					echo "<td>" . number_format($tcta) . "</td></tr>";
				}
				//**
				/* for($x=0;$x<count($pctas);$x++) 
 {	 
 $ctaniv=$pctas[$x];
 // echo "<br>".$ctaniv; 
 $nt=existecuentain($ctaniv);	
  echo "<tr class='$iter'>";
  echo "<td $negrilla><input type='hidden' name='tcodcuenta[]' value='$tcta'><input type='hidden' name='codcuenta[]' value='$ctaniv'>".$ctaniv."</td>
		<td $negrilla><input type='hidden' name='nomcuenta[]' value='$nt'>".strtoupper($nt)."</td>";
    for($m=1;$m<=$nm;$m++)
   		{	  	
  		echo "<td>".$ingctas["$pctas[$x]"][$m]."</td>";  			
  		}
		echo "</tr>";
 	$aux=$iter;
	$iter=$iter2;
	$iter2=$aux;
 }*/
				echo "<tr><td ></td><td  align='right'>Totales:</td><td class='saludo3' align='right'>" . number_format($sumapi, 2) . "</td><td class='saludo3' align='right'>" . number_format($sumapad, 2) . "</td><td class='saludo3' align='right'>" . number_format($sumapred, 2) . "</td><td class='saludo3' align='right'>" . number_format($sumai, 2) . "</td><td class='saludo3' align='right'>" . number_format($sumareca, 2) . "</td><td class='saludo3' align='right'>" . number_format($vportot, 2) . "%</td></tr>";
				//} 
			}
			?>
		</div>
	</form>
</body>

</html>