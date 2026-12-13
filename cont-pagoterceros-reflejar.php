<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd_v7 = conectar_v7();
$linkbd_v7->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function validar() {
			document.form2.submit();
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
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {}

		function guardar() {
			if (document.form2.fecha.value != '' && document.form2.tercero.value != '') {
				// if(confirm("Esta Seguro de Guardar")){
				// document.form2.oculto.value=2;
				// document.form2.submit();
				// }
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				// alert('Faltan datos para completar el registro');
				// document.form2.fecha.focus();
				// document.form2.fecha.select();
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function adelante() {
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.form2.oculto.value = 1;
				document.form2.ajusteMil.value = '';
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				document.form2.action = "cont-pagoterceros-reflejar.php";
				document.form2.submit();
			}
		}

		function atrasc() {
			if (document.form2.idcomp.value > 1) {
				document.form2.oculto.value = 1;
				document.form2.ajusteMil.value = '';
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				document.form2.action = "cont-pagoterceros-reflejar.php";
				document.form2.submit();
			}
		}

		function validar2() {
			document.form2.oculto.value = 1;
			document.form2.ajusteMil.value = '';
			//document.form2.ncomp.value=document.form2.idcomp.value;
			document.form2.action = "cont-pagoterceros-reflejar.php";
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdfpagoterceros.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function ajusteMiles() {
			document.form2.ajusteMil.value = 2;
			document.form2.submit();
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-buscapagoterceros-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Duplicar pantalla</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-reflejardocs.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="">
		<input type="hidden" name="anio[]" id="anio[]" value="<?php echo $_POST['anio'] ?>">
		<input type="hidden" name="anioact" id="anioact" value="<?php echo $_POST['anioact'] ?>">
		<input type="hidden" name="bloqueo[]" id="bloqueo[]" value="<?php echo $_POST['bloqueo'] ?>">
		<?php
		$vigencia = date('Y');
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

		$sqlr = "select * from admbloqueoanio";
		$res = mysqli_query($linkbd_v7, $sqlr);
		$_POST['anio'] = [];
		$_POST['bloqueo'] = [];
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['anio'][] = $row[0];
			$_POST['bloqueo'][] = $row[1];
		}
		$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_MILES'";
		$res = mysqli_query($linkbd_v7, $sqlr);
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['cuentamiles'] = $row[0];
		}
		//*********** cuenta origen va al credito y la destino al debito
		if ($_GET['consecutivo'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[consecutivo];</script>";
		}
		if (!$_POST['oculto']) {
			$sqlr = "select *from cuentapagar where estado='S' ";
			$res = mysqli_query($linkbd_v7, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['cuentapagar'] = $row[1];
			}
			$sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_MILES'";
			$res = mysqli_query($linkbd_v7, $sqlr);
			while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
				$_POST['cuentamiles'] = $row[0];
			}
			/*$sqlr="select *from cuentamiles where estado='S' ";
					$res=mysql_query($sqlr,$linkbd);
					while ($row =mysql_fetch_row($res))
					{$_POST[cuentamiles]=$row[1];}*/
			$sqlr = "select max(id_pago) from tesopagoterceros";
			$res = mysqli_query($linkbd_v7, $sqlr);
			$consec = 0;
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['maximo'] = $r[0];
			if ($_POST['codrec'] != "" || $_GET['consecutivo'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select * from tesopagoterceros where id_pago='$_POST[codrec]'";
				} else {
					$sqlr = "select * from tesopagoterceros where id_pago='$_GET[consecutivo]'";
				}
			} else {
				$sqlr = "select max(id_pago) from tesopagoterceros";
			}
			$res = mysqli_query($linkbd_v7, $sqlr);
			$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
			$_POST['idcomp'] = $r[0];
			$check1 = "checked";
		}


		$sqlr = "select * from tesopagoterceros where id_pago=$_POST[idcomp]";
		$res = mysqli_query($linkbd_v7, $sqlr);
		$consec = 0;
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$consec = $r[0];
			$fec = $r[10];
			$_POST['fecha'] = $fec;
			/* ereg( "([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})", $_POST[fecha],$fecha);
					$fechaf=$fecha[3]."/".$fecha[2]."/".$fecha[1]; */

			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];

			$_POST['fecha'] = $fechaf;
			$_POST['vigencia'] = $fecha[1];
			if ($r[3] != '') {
				$_POST['tipop'] = "cheque";
				$_POST['ncheque'] = $r[3];
			} else {
				$_POST['tipop'] = "transferencia";
				$_POST['ntransfe'] = $r[4];
			}
			$_POST['mes'] = $r[6];
			$_POST['banco'] = $r[2];
			$_POST['tercero'] = $r[1];
			$_POST['ntercero'] = buscatercero($r[1]);
			$_POST['cc'] = $r[8];
			$_POST['concepto'] = $r[7];
			$_POST['valorpagar'] = $r[5];
			$_POST['estado'] = $r[9];

			if (!$_POST['ajusteMil']) {
				$_POST['ajuste'] = $r[11];
				if ($r[11] == 1) {
					$_POST['valorpagarmil'] = round(\App\LegacyNumber::divide($_POST['valorpagar'], 1000)) * 1000;
					$_POST['diferencia'] = \App\LegacyNumber::of($_POST['valorpagarmil']) - \App\LegacyNumber::of($_POST['valorpagar']);
				} else {
					$_POST['valorpagarmil'] = $_POST['valorpagar'];
					$_POST['diferencia'] = 0;
				}
			} else {
				if (\App\LegacyNumber::of($_POST['ajuste']) == 1) {
					$_POST['valorpagarmil'] = round(\App\LegacyNumber::divide($_POST['valorpagar'], 1000)) * 1000;
					$_POST['diferencia'] = \App\LegacyNumber::of($_POST['valorpagarmil']) - \App\LegacyNumber::of($_POST['valorpagar']);
				} else {
					$_POST['valorpagarmil'] = $_POST['valorpagar'];
					$_POST['diferencia'] = 0;
				}
			}
		}

		$sqlr = "select * from tesopagoterceros_det where id_pago=$_POST[idcomp]";
		$res = mysqli_query($linkbd_v7, $sqlr);
		$consec = 0;
		$_POST['mddescuentos'] = [];
		$_POST['mtdescuentos'] = [];
		$_POST['mddesvalores'] = [];
		$_POST['mddesvalores2'] = [];
		$_POST['mdndescuentos'] = [];
		$_POST['mdctas'] = [];
		$_POST['centroCosto'] = [];
		while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['ddescuentos'][] = $r[1];
			$_POST['dndescuentos'][] = $r[2] . '-' . $r[1];
			$_POST['mtdescuentos'][] = $r[2];
			if ($r[2] == 'I') {
				$_POST['mdndescuentos'][] = $r[2] . '-' . buscaingreso($r[1]);
			} else {
				$_POST['mdndescuentos'][] = $r[2] . '-' . buscaretencion($r[1]);
			}
			$_POST['mddesvalores'][] = $r[3];
			$_POST['mddesvalores2'][] = $r[3];
			$_POST['mddescuentos'][] = $r[1];
			//$_POST['mdctas'][] = $r[4];
			$_POST['centroCosto'][] = $r[9];
		}
		switch ($_POST['tabgroup1']) {
			case 1:
				$check1 = 'checked';
				break;
			case 2:
				$check2 = 'checked';
				break;
			case 3:
				$check3 = 'checked';
		}
		$meses = ['', 'Enero', 'Febrero', 'Marzo', 'Abril', 'Mayo', 'Junio', 'Julio', 'Agosto', 'Septiembre', 'Octubre', 'Noviembre', 'Diciembre'];
		?>
		<table class="inicio" align="center">
			<tr>
				<td colspan="6" class="titulos">Pago Terceros - Otros Pagos</td>
				<td style="width:7%" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:15%" class="saludo1">N&uacute;mero Pago:</td>
				<td style="width:10%">
					<input name="cuentamiles" type="hidden" value="<?php echo $_POST['cuentamiles'] ?>">
					<a href="#" onClick="atrasc()">
						<img src="imagenes/back.png" alt="anterior" align="absmiddle">
					</a>
					<input name="idcomp" type="text" style="width:50%; text-align:center;" value="<?php echo $_POST['idcomp'] ?>" onBlur="validar2()">
					<a href="#" onClick="adelante()">
						<img src="imagenes/next.png" alt="siguiente" align="absmiddle">
					</a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
					<input type="hidden" value="1" name="oculto" id="oculto">
					<input type="hidden" value="1" name="ajusteMil" id="ajusteMil">
				</td>
				<td style="width:10%" class="saludo1">Fecha: </td>
				<td style="width:15%">
					<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="width:80%" onKeyUp="return tabular(event,this)" readonly>
				</td>
				<td class="saludo1">Vigencia: </td>
				<td style="width:30%">
					<input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" style="width:30%" onKeyUp="return tabular(event,this)" readonly>
					Estado:
					<?php
					if ($_POST['estado'] == "S") {
						$valuees = "ACTIVO";
						$stylest = "width:30%; background-color:#0CD02A; color:white; text-align:center;";
					} else if ($_POST['estado'] == "N") {
						$valuees = "ANULADO";
						$stylest = "width:30%; background-color:#FF0000; color:white; text-align:center;";
					} else if ($_POST['estadoc'] == "P") {
						$valuees = "PAGO";
						$stylest = "width:30%; background-color:#00472D; color:white; text-align:center;";
					}

					echo "<input type='text' name='estadoc' id='estadoc' value='$valuees' style='$stylest' readonly />";
					?>
					<input name="estado" type="hidden" value="<?php echo $_POST['estado'] ?>" style="width:30%" onKeyUp="return tabular(event,this)" readonly>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Forma de Pago:</td>
				<td>
					<select name="tipop">
						<?php
						if ($_POST['tipop'] == 'cheque')
							echo '<option value="cheque" selected>Cheque</option>';
						if ($_POST['tipop'] == 'transferencia')
							echo '<option value="transferencia" selected>Transferencia</option>';
						?>
					</select>
				</td>
				<td class="saludo1">Mes:</td>
				<td>
					<select name="mes">
						<?php
						echo '<option value="' . $_POST['mes'] . '" selected>' . $meses[$_POST['mes']] . '</option>';
						?>
					</select>
				</td>
			</tr>
			<?php
			if ($_POST['tipop'] == 'cheque') //**** if del cheques
			{
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria:</td>
							<td colspan='3'>
								<select id='banco' name='banco' onKeyUp='return tabular(event,this)'>";
				$sqlr = "SELECT T1.estado,T1.cuenta,T1.ncuentaban,T1.tipo,T2.razonsocial,T1.tercero FROM tesobancosctas AS T1, terceros AS T2 WHERE T1.tercero=T2.cedulanit AND T1.estado='S' ";
				$res = mysqli_query($linkbd_v7, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					if ($row[1] == $_POST['banco']) {
						echo "<option value=$row[1] SELECTED>" . $row[2] . " - Cuenta " . $row[3] . " - " . $row[4] . "</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
					}
				}
				echo "
								</select>
								<input type='hidden' name='cb' value='" . $_POST['cb'] . "'/>
								<input type='hidden' id='ter' name='ter' value='" . $_POST['ter'] . "'/>
								<input type='hidden 'id='nbanco' name='nbanco' value='" . $_POST['nbanco'] . "'/>
							</td>
							<td class='saludo1'>Cheque:</td>
							<td><input type='text' id='ncheque' name='ncheque' value='" . $_POST['ncheque'] . "' style='width:100%'/></td>
						</tr>";
			} //cierre del if de cheques
			if ($_POST['tipop'] == 'transferencia') //**** if del transferencias
			{
				echo "
						<tr>
							<td class='saludo1'>Cuenta Bancaria:</td>
							<td colspan='3'>
								<select id='banco' name='banco' onKeyUp='return tabular(event,this)'>";
				$sqlr = "SELECT T1.estado,T1.cuenta,T1.ncuentaban,T1.tipo,T2.razonsocial,T1.tercero from tesobancosctas AS T1,terceros AS T2 where T1.tercero=T2.cedulanit and T1.estado='S'";
				$res = mysqli_query($linkbd_v7, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					if ($row[1] == $_POST['banco']) {
						echo "<option value=$row[1] SELECTED>" . $row[2] . " - Cuenta " . $row[3] . " - " . $row[4] . "</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
					}
				}
				echo "
									</select>
								</td>
								<input type='hidden' name='cb' value='" . $_POST['cb'] . "'/>
								<input type='hidden' id='ter' name='ter' value='" . $_POST['ter'] . "'/>
								<input type='hidden' id='nbanco' name='nbanco' value='" . $_POST['nbanco'] . "'/>
								<td class='saludo1'>No Transferencia:</td>
								<td><input type='text' id='ntransfe' name='ntransfe' value='" . $_POST['ntransfe'] . "'></td>
						</tr>";
			} //cierre del if de cheques   
			?>
			<tr>
				<td class="saludo1">Tercero:</td>
				<td>
					<input id="tercero" type="text" name="tercero" style="width:100%" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" />
				</td>
				<td colspan="2">
					<input type="text" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" readonly />
				</td>
				<input type="hidden" name="bt" value="0" />
				<td class="saludo1">Centro Costo:</td>
				<td colspan="3">
					<select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
						<?php
						$sqlr = "select *from centrocosto where estado='S'";
						$res = mysqli_query($linkbd_v7, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[0] == $_POST['cc']) {
								echo "<option value=$row[0] SELECTED>" . $row[0] . " - " . $row[1] . "</option>";
							}
						}
						?>
					</select>
				</td>
			</tr>
			<tr>
				<td class="saludo1">Concepto:</td>
				<td colspan="3">
					<input type="text" name="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%">
				</td>
				<td class="saludo1">Valor a Pagar:</td>
				<td>
					<input name="valorpagar" type="text" id="valorpagar" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['valorpagar'] ?? 0), 0, ',', '.') ?>" style="width:50%; text-align:right" readonly />
				</td>
			</tr>
			<tr>
				<td class="saludo1">Ajuste Miles:
					<input type="checkbox" name="ajuste" id="ajuste" value="1" onClick="ajusteMiles()" <?php if (\App\LegacyNumber::of($_POST['ajuste']) == 1) echo "checked"; ?> />
				</td>
				<td>
					<input name="valorpagarmil" type="text" id="valorpagarmil" onKeyUp="return tabular(event,this)" value="<?php echo number_format((float) ($_POST['valorpagarmil'] ?? 0), 0, ',', '.') ?>" style="width:60%; text-align:right" readonly />
					<input name="diferencia" type="text" id="diferencia" onKeyUp="return tabular(event,this)" value="<?php echo round(\App\LegacyNumber::of($_POST['diferencia']), 0) ?>" style="width:30%; text-align:center" readonly>
				</td>
			</tr>
		</table>
		<div class="subpantallac4">
			<table class="inicio">
				<tr>
					<td class="titulos">Retenciones / Ingresos</td>
					<td class="titulos" style='width:15%;'>Contabilidad</td>
					<td class="titulos" style='width:15%;'>Centro de costo</td>
					<td class="titulos" style='width:15%;'>Valor</td>
				</tr>
				<?php
				$totalpagar = 0;
				//**** buscar movimientos
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				for ($x = 0; $x < count((array) $_POST['mddescuentos']); $x++) {

					$tm = strlen($_POST['dndescuentos'][$x]);

					if ($_POST['centroCosto'][$x] == '') {
						$_POST['centroCosto'][$x] = $_POST['cc'];
					}
					$vcont = '';
					if (str_starts_with($_POST['mdndescuentos'][$x], 'R')) {
						$sqlr = "select *from tesoretenciones_det,tesoretenciones where tesoretenciones.id='" . $_POST['ddescuentos'][$x] . "'  and tesoretenciones_det.codigo=tesoretenciones.codigo and tesoretenciones_det.destino != 'M'";
						$res2 = mysqli_query($linkbd_v7, $sqlr);
						while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
							$rest = substr($row2[6], -2);
							$sq = "select fechainicial from conceptoscontables_det where codigo='$row2[4]' and modulo='$row2[5]' and tipo='$rest' and fechainicial<'$fechaf' and cc = '" . $_POST['centroCosto'][$x] . "' and cuenta!='' order by fechainicial asc";
							$re = mysqli_query($linkbd_v7, $sq);
							while ($ro = $re instanceof \mysqli_result ? mysqli_fetch_assoc($re) : null) {
								$_POST['fechacausa'] = $ro["fechainicial"];
							}
							$sqlr = "select * from conceptoscontables_det where codigo='$row2[4]' and modulo='$row2[5]' and tipo='$rest' and cc = '" . $_POST['centroCosto'][$x] . "' and fechainicial='" . $_POST['fechacausa'] . "'";
							$rst = mysqli_query($linkbd_v7, $sqlr);
							$row1 = $rst instanceof \mysqli_result ? mysqli_fetch_assoc($rst) : null;
							$vpor = $row1['cc'];
							$_POST['mdctas'][$x] = $row1['cuenta'];
						}
					}

					if (str_starts_with($_POST['mdndescuentos'][$x], 'I')) {
						$sqlr = "select *from  tesoingresos_det where codigo='" . $_POST['ddescuentos'][$x] . "'";
						$res2 = mysqli_query($linkbd_v7, $sqlr);
						while ($row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null) {
							$sqlr = "select *from  conceptoscontables_det where codigo='$row2[2]' and modulo='4' and cc = '" . $_POST['centroCosto'][$x] . "' and tipo='C' ";
							$res3 = mysqli_query($linkbd_v7, $sqlr);
							while ($row3 = $res3 instanceof \mysqli_result ? mysqli_fetch_row($res3) : null) {
								if ($row3[7] === 'S') {
									$vpor = $row2[5];
									$_POST['mdctas'][$x] = $row3[4];
								}
							}
						}
					}

					echo "
							<tr class='$iter'>
								<td>
									<input name='mdndescuentos[]' value='" . $_POST['mdndescuentos'][$x] . "' type='hidden'>" . $_POST['mdndescuentos'][$x] . "
									<input name='mddescuentos[]' value='" . $_POST['mddescuentos'][$x] . "' type='hidden'>
									<input name='mtdescuentos[]' value='" . $_POST['mtdescuentos'][$x] . "' type='hidden'>
								</td>
								<td>
									<input name='mdctas[]' value='" . $_POST['mdctas'][$x] . "' type='hidden'>" . $_POST['mdctas'][$x] . "
								</td>
								<td>
									<input name='centroCosto[]' value='" . $_POST['centroCosto'][$x] . "' type='hidden'>" . $_POST['centroCosto'][$x] . "
								</td>
								<td align='right'>
									<input name='mddesvalores[]' value='" . round(\App\LegacyNumber::of($_POST['mddesvalores'][$x]), 0) . "' type='hidden'>
									<input name='mddesvalores2[]' value='" . ($_POST['mddesvalores2'][$x]) . "' type='hidden'>" . number_format((float) ($_POST['mddesvalores2'][$x] ?? 0), 0, ',', '.') . "
								</td>
							</tr>";
				}
				$vmil = 0;
				if ($_POST['ajuste'] == '1') {
					$vmil = round(is_array($_POST['mddesvalores']) ? array_sum($_POST['mddesvalores']) : null, -3);
				} else {
					$vmil = is_array($_POST['mddesvalores']) ? array_sum($_POST['mddesvalores']) : null;
				}
				$resultado = convertir(round($vmil, 0));
				$_POST['letras'] = $resultado . " PESOS M/CTE";
				echo "
						<tr class='titulos2'>
							<td></td>
							<td></td>
							<td>Total:</td>
							<td align='right'>
								<input type='hidden' name='totalpago2' value='" . round(is_array($_POST['mddesvalores']) ? array_sum($_POST['mddesvalores']) : null, 0) . "' >
								<input type='hidden' name='totalpago' value='" . number_format((float) (is_array($_POST['mddesvalores']) ? array_sum($_POST['mddesvalores']) : null), 0) . "'>" . number_format((float) (is_array($_POST['mddesvalores']) ? array_sum($_POST['mddesvalores']) : null), 0, ',', '.') . "
							</td>
						</tr>
						<tr class='titulos2'>
							<td colspan='4'><input name='letras' type='hidden' value='$_POST[letras]'>Son: " . $_POST['letras'] . "</td>
						</tr>";
				$dif = $vmil - (is_array($_POST['mddesvalores']) ? array_sum($_POST['mddesvalores']) : null);
				?>
			</table>
		</div>
		<?php
		if ($_POST['oculto'] == '2') {
			$p1 = substr($_POST['fecha'], 0, 2);
			$p2 = substr($_POST['fecha'], 3, 2);
			$p3 = substr($_POST['fecha'], 6, 4);
			$fechaf = $p3 . "-" . $p2 . "-" . $p1;
			$anioact = explode("/", $_POST['fecha']);
			$_POST['anioact'] = $anioact[2];
			for ($x = 0; $x < count((array) $_POST['anio']); $x++) {
				if ($_POST['anioact'] == $_POST['anio'][$x]) {
					if ($_POST['bloqueo'][$x] == 'S') {
						$bloquear = "S";
					} else {
						$bloquear = "N";
					}
				}
			}
			if ($bloquear == "N") {
				$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
				if ($bloq >= 1) {
					$sqlr = "DELETE FROM comprobante_cab WHERE numerotipo=$_POST[idcomp] AND tipo_comp=12";
					mysqli_query($linkbd_v7, $sqlr);
					$sqlr = "DELETE FROM comprobante_det WHERE numerotipo=$_POST[idcomp] AND tipo_comp=12";
					mysqli_query($linkbd_v7, $sqlr);

					$estado = $_POST['estado'] == 'N' ? 0 : 1;
					//************CREACION DEL COMPROBANTE CONTABLE ************************
					//***busca el consecutivo del comprobante contable
					$sqlr = "INSERT INTO comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito, diferencia,estado) VALUES ($_POST[idcomp] ,12,'$fechaf','$_POST[concepto]',0,$totalpagar,$totalpagar,0,$estado)";
					mysqli_query($linkbd_v7, $sqlr);
					for ($x = 0; $x < count((array) $_POST['mddescuentos']); $x++) {
						$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito, estado,vigencia) VALUES ('12 $_POST[idcomp]','" . $_POST['mdctas'][$x] . "', '" . $_POST['tercero'] . "', '" . $_POST['centroCosto'][$x] . "','PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']] . "','$_POST[ncheque]$_POST[ntransfe]', " . $_POST['mddesvalores'][$x] . ",0,'1','" . $_POST['vigencia'] . "')";
						mysqli_query($linkbd_v7, $sqlr);
						//*** Cuenta BANCO **
						$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito, estado,vigencia) VALUES ('12 $_POST[idcomp]','" . $_POST['banco'] . "','" . $_POST['tercero'] . "','" . $_POST['centroCosto'][$x] . "', 'PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']] . "','$_POST[ncheque]$_POST[ntransfe]',0, " . $_POST['mddesvalores'][$x] . ",'1','" . $_POST['vigencia'] . "')";
						mysqli_query($linkbd_v7, $sqlr);
					}
					if (\App\LegacyNumber::of($_POST['diferencia']) <> 0) {
						if (\App\LegacyNumber::of($_POST['diferencia']) > 0) {
							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('12 $_POST[idcomp]','" . $_POST['cuentamiles'] . "', '" . $_POST['tercero'] . "','" . $_POST['cc'] . "','AJUSTE MIL PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']] . "', '$_POST[ncheque]$_POST[ntransfe]'," . $_POST['diferencia'] . ",0,'1','" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd_v7, $sqlr);
							//*** Cuenta BANCO **
							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('12 $_POST[idcomp]','" . $_POST['banco'] . "','" . $_POST['tercero'] . "', '" . $_POST['cc'] . "','AJUSTE MIL PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']] . "', '$_POST[ncheque]$_POST[ntransfe]',0," . abs(\App\LegacyNumber::of($_POST['diferencia'])) . ", '1','" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd_v7, $sqlr);
						}
						if (\App\LegacyNumber::of($_POST['diferencia']) < 0) {
							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('12 $_POST[idcomp]','" . $_POST['cuentamiles'] . "', '" . $_POST['tercero'] . "','" . $_POST['cc'] . "','AJUSTE MIL PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']] . "', '$_POST[ncheque]$_POST[ntransfe]',0," . abs(\App\LegacyNumber::of($_POST['diferencia'])) . ",'1','" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd_v7, $sqlr);
							//*** Cuenta BANCO **
							$sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('12 $_POST[idcomp]','" . $_POST['banco'] . "','" . $_POST['tercero'] . "', '" . $_POST['cc'] . "','AJUSTE MIL PAGO RECAUDO A TERCERO MES " . $meses[$_POST['mes']] . "', '$_POST[ncheque]$_POST[ntransfe]'," . abs(\App\LegacyNumber::of($_POST['diferencia'])) . ",0,'1','" . $_POST['vigencia'] . "')";
							mysqli_query($linkbd_v7, $sqlr);
						}
					}
					echo "<script>despliegamodalm('visible','1','Se ha almacenado el Recaudo a Terceros con Exito');</script>";
				} //*** if de guardado
				else {
					echo "<script>despliegamodalm('visible','2','No tiene los privilegios suficientes');</script>";
				}
			} else {
				echo "<script>despliegamodalm('visible','2','No se puede reflejar por Cierre de A�o');</script>";
			}
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>