<?php //V 1000 12/12/16 
?>
<!--V 1.0 24/02/2015-->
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
	<title>:: SPID - Gestion Humana</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="css/funciones.js"></script>
	<script>
		function despliegamodal2(_valor, _pag) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else if (_pag == "1") {
				document.getElementById('ventana2').src = "hum-nnomina2.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('docum').focus();
						document.getElementById('docum').select();
						break;
				}
				document.getElementById('valfocus').value = '0';
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					vvend = document.getElementById('elimina');
					vvend.value = variable;
					document.form2.sw.value = document.getElementById('tipomov').value;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}

		function validar() {
			document.form2.oculto.value = 2;
			document.form2.submit();
		}

		function pdf(idnomp, mesp, vigenp, tercerop, totalpagop, diaslabp, salbasicp, auxalimp, auxtranp, devenp, horaxp, saludp, pensionp, fondosp, retep) {

			document.form2.action = "pdfdescnomina.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function pdf2() {
			document.form2.action = "hum-reportegeneraldescuentospdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function excel() {
			document.form2.action = "hum-reportegeneraldescuentosexcel.php";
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
				barra_imagenes("hum");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("hum"); ?></tr>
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick='pdf2();' class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick='excel();' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<?php
		if (!$_POST['oculto']) {
		}
		$listanomina = [];
		$listames = [];
		$listavigencia = [];
		$listadocumento = [];
		$listafuncionario = [];
		$listanomdescuento = [];
		$listavaldescuento = [];
		?>


		</style>
		<table class="inicio">
			<tr>
				<td colspan="8" class="titulos">Descuentos de Nomina</td>
				<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style='width:7%'> N&deg; N&oacute;mina:</td>
				<td width="7%">
					<input type="text" id="nnomina" name="nnomina" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['nnomina'] ?>" style='width:60%' />&nbsp;<img src="imagenes/find02.png" class="icobut" onClick="despliegamodal2('visible','1');" title="Listado de Nominas" />
				</td>
				<td class="saludo1" style='width:5%'>Vigencia:</td>
				<td style='width:5%'><input type="text" name="vigencias" id="vigencias" style="width:80%" value="<?php echo $_POST['vigencias'] ?>"></td>
				<td class="saludo1" style='width:3%'>Mes:</td>
				<td style='width:8%'>
					<select name="periodo" id="periodo" onChange="validar()" style="width:100%">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "Select * from meses where estado='S' ";
						$resp = mysql_query($sqlr, $linkbd);
						while ($row = mysql_fetch_row($resp)) {
							if ($row[0] == $_POST['periodo']) {
								echo "<option value='$row[0]' SELECTED>$row[1]</option>";
							} else {
								echo "<option value='$row[0]'>$row[1]</option>";
							}
						}
						?>
					</select>
				</td>
				<td>&nbsp;<input type="button" name="buscar" value="Buscar " onClick="validar()"></td>
			</tr>
		</table>
		<input name="oculto" id="oculto" type="hidden" value="1">
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			echo "
                    <table class='inicio'>
                        <tr><td colspan='10' class='titulos'>Nominas Liquidadas</td></tr>
                        <tr>
                            <td class='titulos2' style='width:5%;'>No N&oacute;mina</td>
                            <td class='titulos2' style='width:8%;'>Mes</td>
                            <td class='titulos2' style='width:5%;'>Vigencia</td>
                            <td class='titulos2' style='width:10%;'>Documento</td>
                            <td class='titulos2'>Funcionario</td>
                            <td class='titulos2'>Nombre Descuento</td>	
                            <td class='titulos2' style='width:10%;'>Valor Descuentos</td>
                        </tr>";
			if ($_POST['nnomina'] != "") {
				$rest1 = "AND id_nom='$_POST[nnomina]' ";
			} else {
				$rest1 = "";
			}
			if ($_POST['vigencias'] != "") {
				$rest2 = "AND YEAR(fecha)='$_POST[vigencias]' ";
			} else {
				$rest2 = "";
			}
			if ($_POST['periodo'] != "-1" && $_POST['periodo'] != "") {
				$rest3 = "AND MONTH(fecha)='$_POST[periodo]' ";
			} else {
				$rest3 = "";
			}
			$sqlr = "SELECT id_nom,MONTH(fecha),YEAR(fecha),descripcion,cedulanit,valor FROM humnominaretenemp WHERE estado='P' $rest1 $rest2 $rest3 ORDER BY id_nom DESC, cedulanit DESC";
			$resp = mysql_query($sqlr, $linkbd);
			$co = "saludo1a";
			$co2 = "saludo2";
			while ($row = mysql_fetch_row($resp)) {
				$nomfun = buscatercero($row[4]);
				$mesl = mesletras($row[1]);
				$listanomina[] = $row[0];
				$listames[] = $mesl;
				$listavigencia[] = $row[2];
				$listadocumento[] = $row[4];
				$listafuncionario[] = $nomfun;
				$listanomdescuento[] = $row[3];
				$listavaldescuento[] = $row[5];
				echo "
                        <tr class='$co' >
                            <td style='text-align:right;'>$row[0]&nbsp;&nbsp;</td>
                            <td style='text-transform:uppercase'>&nbsp;$mesl</td>
                            <td>$row[2]</td>
                            <td>$row[4]</td>
                            <td>$nomfun</td>
                            <td>$row[3]</td>
                            <td style='text-align:right;'>$ " . number_format($row[5], 2, ",", ".") . "</td>
                        </tr>";
				$aux = $co;
				$co = $co2;
				$co2 = $aux;
			}
			echo "
						<tr>
						 <td style='text-align:right;' colspan='6'>TOTAL:</td>
						 <td style='text-align:right;'>$ " . number_format(array_sum($listavaldescuento), 2, ",", ".") . "</td>

						</tr>
					</table>
					<input type='hidden' name='lista_nominas' value='" . serialize($listanomina) . "'/>
					<input type='hidden' name='lista_meses' value='" . serialize($listames) . "'/>
					<input type='hidden' name='lista_vigencias' value='" . serialize($listavigencia) . "'/>
					<input type='hidden' name='lista_documentos' value='" . serialize($listadocumento) . "'/>
					<input type='hidden' name='lista_funcionarios' value='" . serialize($listafuncionario) . "'/>
					<input type='hidden' name='lista_nomdescuentos' value='" . serialize($listanomdescuento) . "'/>
					<input type='hidden' name='lista_valdescuentos' value='" . serialize($listavaldescuento) . "'/>";
			?>
		</div>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
</body>

</html>