<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");

if (!checkPermisoLegacy("r", "contra-expedirpaa.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Planeación</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "contra-modalidadedita.php?idproceso=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function entra(id) {
			window.location.href = 'contra-editarexpedirpaaa.php?id=' + id;
		}
	</script>
	<script>
		function cambioswitch(id1, id2, valor) {
			document.getElementById('idestado1').value = id1;
			document.getElementById('idestado2').value = id2;
			if (valor == 1) {
				despliegamodalm('visible', '4', 'Desea activar esta Modalidad de Contratación', '1');
			} else {
				despliegamodalm('visible', '4', 'Desea Desactivar esta Modalidad de Contratación', '2');
			}
		}

		function eliminar_inf(codigo) {
			document.getElementById('iddel').value = codigo;
			//despliegamodalm('visible','4','Esta Seguro de Eliminar la Modalidad de Contratación','1');
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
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
						document.getElementById('ventanam').src = "ventana-consulta2.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {
			document.location.href = "contra-expedirpaabuscar.php";
		}

		function respuestaconsulta(estado, pregunta) {
			if (estado == "S") {
				switch (pregunta) {
					case "1":
						document.form2.cambioestado.value = "1";
						break;
					case "2":
						document.form2.cambioestado.value = "0";
						break;
				}
			} else {
				switch (pregunta) {
					case "1":
						document.form2.nocambioestado.value = "1";
						break;
					case "2":
						document.form2.nocambioestado.value = "0";
						break;
				}
			}
			document.form2.submit();
		}

		function buscar() {
			document.form2.submit();
		}

		function eliminar(consec) {
			Swal.fire({
				title: "¿Estás segur@ de anular?",
				text: "",
				icon: 'warning',
				showCancelButton: true,
				confirmButtonColor: '#3085d6',
				cancelButtonColor: '#d33',
				confirmButtonText: "Sí, anular",
				cancelButtonText: "No, cancelar"
			}).then(async function(result) {
				if (result.isConfirmed) {
					document.form2.consec.value = consec;
					document.form2.deleted.value = '2';
					document.form2.submit();
				}
			});
		}
	</script>
	<?php titlepag(); ?>
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
			window.onload=function(){
				$('#divdet').scrollTop(" . $scrtop . ")
			}
		</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['modalidad'] = $_GET['filtro'];
	?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("inve");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("inve"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='contra-expedirpaa.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	<?php
	if ($_GET['numpag'] != "") {
		$oculto = $_POST['oculto'];
		if ($oculto != 2) {
			$_POST['numres'] = $_GET['limreg'];
			$_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
			$_POST['nummul'] = $_GET['numpag'] - 1;
		}
	} else {
		if ($_POST['nummul'] == "") {
			$_POST['numres'] = 10;
			$_POST['numpos'] = 0;
			$_POST['nummul'] = 0;
		}
	}
	?>
	<form name="form2" method="post" action="contra-expedirpaabuscar.php">
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['cambioestado'] = "";
			$_POST['nocambioestado'] = "";
		}
		//*****************************************************************
		if ($_POST['cambioestado'] != "") {
			$iddivi = explode('_', $_POST['idestado2']);
			if ($_POST['cambioestado'] == "1") {
				$sqlr = "UPDATE dominios SET tipo='S' WHERE valor_inicial='$iddivi[0]' AND valor_final='$iddivi[1]'";
				mysqli_query($linkbd, $sqlr);
			} else {
				$sqlr = "UPDATE dominios SET tipo='N' WHERE valor_inicial='$iddivi[0]' AND valor_final='$iddivi[1]'";
				mysqli_query($linkbd, $sqlr);
			}
			echo "<script>document.form2.cambioestado.value=''</script>";
		}
		//*****************************************************************
		if ($_POST['nocambioestado'] != "") {
			if ($_POST['nocambioestado'] == "1") {
				$_POST['lswitch1'][$_POST['idestado1']] = 1;
			} else {
				$_POST['lswitch1'][$_POST['idestado1']] = 0;
			}
			echo "<script>document.form2.nocambioestado.value=''</script>";
		}
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6S">:: Buscar Solicitud PAA</td>
				<td class="cerrar" style='width:7%'><a href="contra-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:6%" class="saludo1">C&oacute;digo:</td>
				<td style="width:20%"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo']; ?>" style="width:98%"></td>
				<td style="width:7%" class="saludo1">Estado:</td>
				<td style="width:10%"><select name="estado" id="estado" style="width: 100%">
						<option value="" <?php if ($_POST['estado'] == '') {
												echo "SELECTED";
											}; ?>>Seleccione</option>
						<option value="CE" <?php if ($_POST['estado'] == 'CE') {
												echo "SELECTED";
											}; ?>>Certificados</option>
						<option value="N" <?php if ($_POST['estado'] == 'N') {
												echo "SELECTED";
											}; ?>>Anulado</option>
					</select></td>
				<td style="width:7%" class="saludo1">Descripcion:</td>
				<td><input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion']; ?>" style="width:87%"><input type="button" name="busca" value="  Buscar " onclick="buscar()" style="float: right;"></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado']; ?>">
		<input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado']; ?>">
		<input type="hidden" name="idestado1" id="idestado1" value="<?php echo $_POST['idestado1']; ?>">
		<input type="hidden" name="idestado2" id="idestado2" value="<?php echo $_POST['idestado2']; ?>">
		<input type="hidden" name="ocudel" id="ocudel" value="<?php echo $_POST['ocudel'] ?>">
		<input type="hidden" name="iddel" id="iddel" value="<?php echo $_POST['iddel'] ?>">
		<div class="subpantallac5" style="height:68.5%; width:99.6%; overflow-x:hidden;" id="divdet">
			<?php

			$oculto = $_POST['oculto'];
			$cmoff = 'imagenes/sema_rojoOFF.jpg';
			$cmrojo = 'imagenes/sema_rojoOFF.jpg';
			$cmamarillo = 'imagenes/sema_amarilloON.jpg';
			$cmverde = 'imagenes/sema_verdeON.jpg';
			$contad = 0;
			$linkbd = conectar_v7();
			$crit1 = " ";
			$crit2 = " ";
			$crit3 = " ";
			$cmverde = 'imagenes/sema_verdeON.jpg';
			$cmoff = 'imagenes/sema_rojoOFF.jpg';
			if ($_POST['codigo'] != "") {
				$crit1 = " AND codigo LIKE '%$_POST[codigo]%' ";
			}
			if ($_POST['descripcion'] != "") {
				$crit2 = " AND descripcion LIKE '%$_POST[descripcion]%' ";
			}
			if ($_POST['estado'] != "") {
				$crit3 = " AND estado LIKE '%$_POST[estado]%' ";
			}
			//sacar el consecutivo 
			$sqlr = "SELECT * FROM contrasolicitudpaa WHERE codigo>0  " . $crit1 . $crit2 . $crit3 . " ORDER BY CAST(codigo AS UNSIGNED) DESC";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = mysqli_num_rows($resp);
			$_POST['numtop'] = $ntr;
			$con = 1;
			echo "
				<table class='inicio' align='center' width='80%'>
					<tr>
						<td colspan='12' class='titulos'>.: Resultados Busqueda:</td>
					</tr>
					<tr>
						<td colspan='7'>Solicitudes Encontrados: $ntr</td>
					</tr>
					<tr>
						<td class='titulos2' style=\"width:7%\" rowspan='2'>Codigo</td>
						<td class='titulos2' style=\"width:8%\"  rowspan='2'>Codigo Solicitud</td>
						<td class='titulos2' style=\"width:28%\" rowspan='2'>Descripcion Solicitud</td>
						<td class='titulos2' style=\"width:12%\" rowspan='2'>Codigos Aprobados</td>
						<td class='titulos2' style=\"width:8%\" rowspan='2'>Vigencia</td>
						<td class='titulos2' style=\"width:8%\" rowspan='2'>Estado</td>
						<td class='titulos2' width='3%' align=\"middle\"  rowspan='2'>Editar</td>
						<td class='titulos2' width='3%' align=\"middle\"  rowspan='2'>Anular</td>
					</tr>
					<tr>
					</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';

			while ($row = mysqli_fetch_row($resp)) {
				$imagen = "b_edit.png";
				$estilo = "";
				$url = "href='contra-editarexpedirpaaa.php?id=" . $row[0] . "'";
				$click = "onDblClick='entra($row[0])' ";
				$sql = "SELECT activo FROM contrasoladquisiciones WHERE codsolicitud='$row[1]'  ";
				$res = mysqli_query($linkbd, $sql);
				$fila = mysqli_fetch_row($res);
				
				$estado = $row[3] == 'CE' ? "Activo" : "Anulado";

				echo "
					<tr class='$iter' $click >
						
						<td>" . $row[0] . "</td>
						<td>" . $row[1] . "</td>
						<td>" . strtoupper($row[6]) . "</td>
						<td>" . $row[7] . "</td>
						<td>" . $row[5] . "</td>
						<td>" . $estado . "</td>
						<td align=\"middle\"><a $url><img src='imagenes/$imagen' $estilo></a></td>
						<td align=\"middle\"><a onclick='eliminar($row[0])'><img src='imagenes/eliminar.png' style='width: 20px;height: 20px'></a></td>
					</tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			if ($_POST['numtop'] == 0) {

				echo "
	<table class='inicio'>
		<tr>
			<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda<img src='imagenes\alert.png' style='width:25px'></td>
		</tr>
	</table>";
			}
			echo "</table>";
			?>
		</div>
		<input type="hidden" name="consec" id="consec" value="">
		<input type="hidden" name="deleted" id="deleted" value="1">
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />

		<?php
		if ($_POST['deleted'] == "2") {
			$sql_delete = "UPDATE contrasolicitudpaa SET estado = 'N' WHERE codigo = '$_POST[consec]'";
			mysqli_query($linkbd, $sql_delete);
			echo "
			<script>
				despliegamodalm('visible','1','Solicitud anulada');
			</script>";
		}
		?>
	</form>
</body>

</html>