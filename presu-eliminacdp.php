<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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
	<title>:: Spid - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script src="css/calendario.js"></script>
	<script src="css/programas.js"></script>
	<script>
		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar el CDP " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.var2.value = idr;
				document.form2.submit();
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "5":
						var idcdp = document.form2.var2.value;
						document.getElementById('ventanam').src = "ventana-comentarios.php?infor=" + mensa + "&tabl=pptoanulaciones&tipo=CDP&idr=" + idcdp;
						break;
				}

			}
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
			<button type="button" onclick="location.href='presu-buscacdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="presu-eliminacdp.php">
		<input name="var2" id="var2" type="hidden" value=<?php echo $_POST['var2']; ?>>
		<?php
		$oculto = $_POST['oculto'];
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if ($_POST['oculto'] == 2) {
			$sqlr = "select * from pptorp where idcdp='$_POST[var1]' and estado='S' and vigencia=$vigusu";
			$resp = mysql_query($sqlr, $linkbd);
			$cont = 0;
			while ($r = mysql_fetch_row($resp)) {
				$cont = $cont + 1;
			}
			if ($cont > 0) {
				echo "<script> alert('Existe Registros presupuestales anexos a este CDP ');</script>";
			} else {
				$sqlr = "select * from pptocdp_detalle where pptocdp_detalle.consvigencia='$_POST[var1]' and vigencia=$vigusu";
				$resp = mysql_query($sqlr, $linkbd);
				$cont = 0;
				while ($row = mysql_fetch_row($resp)) {
					$sqlr = "update pptocuentaspptoinicial set saldos= saldos + $row[5] where cuenta='$row[3]' and vigencia=$vigusu";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1>				</font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						echo "Ocurri� el siguiente problema:<br>";
						echo "<pre>";
						echo "</pre></center></td></tr></table>";
					} else {
						$sqlr = "update pptocdp_detalle set pptocdp_detalle.estado='N' where pptocdp_detalle.consvigencia='$_POST[var1]' and vigencia=$vigusu";
						mysql_query($sqlr, $linkbd);
						$sqlr = "update pptocdp set pptocdp.estado='N' where pptocdp.consvigencia='$_POST[var1]' and vigencia=$vigusu";
						if (!mysql_query($sqlr, $linkbd)) {
							echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
							echo "Ocurri� el siguiente problema:<br>";
							echo "<pre>";
							echo "</pre></center></td></tr></table>";
						} else {
							$sqlr = "update pptocdp set pptocdp.estado='N' where pptocdp.consvigencia='$_POST[var1]' and vigencia=$vigusu";
							if (!mysql_query($sqlr, $linkbd)) {
								echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
								echo "Ocurri� el siguiente problema:<br>";
								echo "<pre>";
								echo "</pre></center></td></tr></table>";
							} else {
								$sqlr = "update pptocomprobante_cab set pptocomprobante_cab.estado='0' where pptocomprobante_cab.numerotipo=$_POST[var1] and pptocomprobante_cab.tipo_comp=6 and pptocomprobante_cab.vigencia=$vigusu";
								mysql_query($sqlr, $linkbd);
								$sqlr = "update pptocomprobante_det set pptocomprobante_det.estado='0' where pptocomprobante_det.numerotipo=$_POST[var1] and pptocomprobante_det.tipo_comp=6 and pptocomprobante_det.vigencia=$vigusu";
								mysql_query($sqlr, $linkbd);
								echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha eliminado el CDP con Exito</center></td></tr>				</table>";
							}
						}
						echo "<script>despliegamodalm('visible','5','Escriba la justificacion de la anulacion');</script>";
					}
				}
			}
		}
		?>
		<table width="60%" align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="4">:: Anular .: Certificado Disponibilidad Presupuestal<input type="hidden" value="1" name="oculto2">
				</td>
				<td width="9%" class="cerrar"><a href="presu-principal.php">Cerrar</a></td>
				<input name="oculto" type="hidden" value="1"><input name="var1" id="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
			</tr>
			<tr></tr>
			<tr></tr>
			<tr>
				<td class="saludo1" style="width:5%">N�mero:</td>
				<td>
					<input name="numero" type="search" id="numero" value="<?php echo $_POST['numero'] ?>" style='width:10%;' />

				</td>
			</tr>

		</table>
		<div class="subpantalla" style="height:66.5%; width:99.6%; overflow-x:hidden;">
			<?php
			if ($_POST['numero'] != "")
				$crit2 = " and pptocdp.consvigencia like '%$_POST[numero]%' ";
			$linkbd = conectar_bd();
			$sqlr = "select *from pptocdp where pptocdp.estado='S' and vigencia=$vigusu" . $crit2 . " order by pptocdp.consvigencia desc";
			// echo "<div><div>sqlr:".$sqlr."</div></div>";
			$resp = mysql_query($sqlr, $linkbd);
			$ntr = mysql_num_rows($resp);
			$con = 1;
			echo "<table class='inicio' align='center' width='80%'><tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='5'>Certificado Disponibilidad Presupuestal Encontrados: $ntr</td></tr><tr><td width='5%' class='titulos2'>Vigencia</td><td class='titulos2'>Numero</td><td class='titulos2'>Valor</td><td class='titulos2'>Solicita</td><td class='titulos2'>Objeto</td><td class='titulos2' width='10%'>Fecha</td><td class='titulos2' width='5%'>Anular</td></tr>";
			//echo "nr:".$nr;
			$iter = 'zebra1';
			$iter2 = 'zebra2';
			while ($row = mysql_fetch_row($resp)) {
				echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
onMouseOut=\"this.style.backgroundColor=anterior\">
	 	<td >$row[1]</td>
		<td >$row[2]</td>
		<td >$row[4]</td>
		<td >" . strtoupper($row[6]) . "</td>
		<td >" . strtoupper($row[7]) . "</td>
		<td >$row[3]</td>
		<td ><a href='#' onClick=eliminar(id=$row[2])><center><img src='imagenes/anular.png'></center></a></td></tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "</table>";
			?>
		</div>
	</form>
</body>

</html>