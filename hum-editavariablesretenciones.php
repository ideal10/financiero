<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Parametrización</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.defecto.value = '1';
				document.getElementById('oculto').value = '9';
				document.form2.submit();
			}
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.getElementById('oculto').value = '7';
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.ncuenta.value != "") {
				document.form2.agregadet.value = 1;
				document.form2.oculto.value = 9;
				document.form2.submit();
			} else {
				despliegamodalm('visible', '2', 'Falta informaci�n para poder Agregar Detalle');
			}
		}

		function eliminar(variable) {
			document.getElementById('elimina').value = variable;
			despliegamodalm('visible', '4', '�Esta Seguro de Eliminar?', '2')
		}

		function guardar() {
			var validacion01 = document.getElementById('nombre').value;
			if (document.form2.codigo.value != '' && validacion01.trim() != '' && document.getElementById('ntercero').value != "" && document.getElementById('condeta').value != "0") {
				despliegamodalm('visible', '4', '�Esta Seguro de Guardar?', '3')
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
			}
		}

		function despliegamodal2(_valor, _nven) {
			if (document.form2.fecha1.value != '') {
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if (_valor == "hidden") {
					document.getElementById('ventana2').src = "";
				} else {

					if (_nven == "1") {
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=cuenta";
					} else {
						document.getElementById('ventana2').src = "cuentasgral-ventana01.php?objeto=cuenta&nobjeto=ncuenta";
					}

				}
			} else {
				alert("Falta digitar la fehca");
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "0":
						break;
					case "1":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ntercero').value = '';
						document.getElementById('bt').value = '0';
						document.getElementById('tercero').focus();
						document.getElementById('tercero').select();
						break;
					case "2":
						document.getElementById('valfocus').value = '0';
						document.getElementById('ncuenta').value = '';
						document.getElementById('bc').value = '0';
						document.getElementById('cuenta').focus();
						document.getElementById('cuenta').select();
						break;
				}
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

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					despliegamodalm("hidden");
					mypop = window.open('cont-terceros.php', '', '');
					break;
				case "2":
					document.getElementById('oculto').value = "6";
					document.form2.submit();
					break;
				case "3":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
			}
		}
	</script>
	<script>
		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = next;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "hum-editavariablesretenciones.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = prev;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "hum-editavariablesretenciones.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codigo').value;
			location.href = "hum-buscavariablesretenciones.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'para']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'para']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='hum-variablesretenciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='hum-buscavariablesretenciones.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('para-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<?php
	$vigencia = date('Y');
	if ($_GET['idr'] != "") {
		echo "<script>document.getElementById('codrec').value=$_GET[idr];</script>";
	}
	$sqlr = "select MIN(codigo), MAX(codigo) from  humvariablesretenciones ORDER BY codigo";
	$res = mysqli_query($linkbd, $sqlr);
	$r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
	$_POST['minimo'] = $r[0];
	$_POST['maximo'] = $r[1];
	if ($_POST['oculto'] == "") {
		if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
			if ($_POST['codrec'] != "") {
				$sqlr = "select *from humvariablesretenciones where codigo='$_POST[codrec]'";
			} else {
				$sqlr = "select *from humvariablesretenciones where codigo ='$_GET[idr]'";
			}
		} else {
			$sqlr = "select * from  humvariablesretenciones ORDER BY codigo DESC";
		}
		$res = mysqli_query($linkbd, $sqlr);
		$row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
		$_POST['codigo'] = $row[0];
	}
	if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9") && ($_POST['oculto'] != '6')) {
		$sqlr = "SELECT * FROM humvariablesretenciones where codigo='$_POST[numero]'";
		$resp = mysqli_query($linkbd, $sqlr);
		$cont = 0;
		$_POST['tipoc'] = 'C';
		while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_assoc($resp) : null) {
			$_POST['numero'] = $row["codigo"];
			$_POST['nombre'] = $row["nombre"];
		}
	}
	if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "9") && ($_POST['oculto'] != '6')) {
		$sqlr = "SELECT * FROM humvariablesretenciones WHERE codigo='$_POST[codigo]' ";
		$cont = 0;
		$resp = mysqli_query($linkbd, $sqlr);
		while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
			$_POST['codigo'] = $row[0];
			$_POST['nombre'] = $row[1];
			$_POST['tercero'] = $row[2];
			$_POST['ntercero'] = buscatercero($row[2]);
			$cont = $cont + 1;
		}
		unset($_POST['dcuentas']);
		unset($_POST['dncuentas']);
		unset($_POST['dccs']);
		unset($_POST['dcreditos']);
		unset($_POST['ddebitos']);
		$sqlr = "SELECT * FROM humvariablesretenciones_det WHERE codigo='$_POST[codigo]'";
		$res = mysqli_query($linkbd, $sqlr);
		$cont = 0;
		while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_POST['dcuentas'][$cont] = $row[4];
			$_POST['dccs'][$cont] = $row[5];
			$_POST['dncuentas'][$cont] = buscacuenta($row[4]);
			$_POST['ddebitos'][$cont] = $row[5];
			$_POST['dcreditos'][$cont] = $row[6];
			$_POST['fechainicial'][$cont] = $row[9];
			$cont = $cont + 1;
		}
	}
	//NEXT
	$sqln = "select *from humvariablesretenciones where codigo > '$_POST[codigo]' ORDER BY codigo ASC LIMIT 1";
	$resn = mysqli_query($linkbd, $sqln);
	$row = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
	$next = "'" . $row[0] . "'";
	//PREV
	$sqlp = "select *from humvariablesretenciones where codigo < '$_POST[codigo]' ORDER BY codigo DESC LIMIT 1";
	$resp = mysqli_query($linkbd, $sqlp);
	$row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
	$prev = "'" . $row[0] . "'";
	?>
	<form name="form2" method="post" action="">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">.: Agregar Variable de Retencion</td>
				<td class="cerrar" style="width:7%;"><a href="para-principal.php">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:8%;">Codigo:</td>
				<td style="width:12%;">
					<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input name="codigo" id="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width:35%;" readonly />
					<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
					<input type="hidden" value="<?php echo $_POST['defecto'] ?>" name="defecto" id="defecto">
				</td>
				<td class="saludo1" style="width:13%;">Nombre Retencion:</td>
				<td style="width:45%;"><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;" /></td>
				<td></td>
			</tr>
			<tr>
				<td class="saludo1">Tercero:</td>
				<td><input class="colordobleclik" id="tercero" type="text" name="tercero" onKeyUp="return tabular(event,this)" onChange="buscater(event)" ondblClick="despliegamodal2('visible','1');" value="<?php echo $_POST['tercero'] ?>" style="width:90%;" />&nbsp;
					<!-- <a href="#" onClick="despliegamodal2('visible','1');">
							<img src="imagenes/buscarep.png" align="absmiddle" border="0">
						</a> -->
				</td>
				<td colspan="2"><input id="ntercero" name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly></td>
				<td></td>
			</tr>
		</table>
		<table class="inicio">
			<tr>
				<td colspan="6" class="titulos2">Crear Detalle Variable Retencion</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">Fecha Inicial:</td>
				<td style="width:10%;">
					<input name="fecha1" id="fecha1" type="text" title="YYYY-MM-DD" style="width:75%;" value="<?php echo $_POST['fecha1']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" tabindex="2" />&nbsp;<a href="#" onClick="displayCalendarFor('fecha1');" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;" onchange=""></a>
				</td>
				<td class="saludo1" style="width:8%;">Cuenta: </td>
				<td style="width:12%;">
					<input class="colordobleclik" type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)"
						onKeyUp="return tabular(event,this)" onChange="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" ondblClick="despliegamodal2('visible','2');" style="width:90%;" />&nbsp;
					<!-- <a href="#" onClick="despliegamodal2('visible','2');"><img src="imagenes/buscarep.png" align="absmiddle"></a> -->
				</td>
				<td style="width:57.8%;"><input name="cuenta_" type="hidden" value="<?php echo $_POST['cuenta_'] ?>"><input type="text" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'] ?>" style="width:100%;" readonly></td>
				<td></td>
			</tr>
			<tr>
				<?php
				if ($_POST['defecto'] == '1') {
					if ($_POST['cuenta'][0] == '2' || $_POST['cuenta'][0] == '3' || $_POST['cuenta'][0] == '4')
						$_POST['debcred'] = '2';
					else
						$_POST['debcred'] = '1';
					echo "<script>document.form2.defecto.value='0';</script>";
				}
				?>
				<td class="saludo1">Tipo:</td>
				<td>
					<select name="debcred" style="width:80%;">
						<option value="1" <?php if ($_POST['debcred'] == '1') echo "SELECTED"; ?>>Debito</option>
						<option value="2" <?php if ($_POST['debcred'] == '2') echo "SELECTED"; ?>>Credito</option>
					</select>
				</td>
				<td><input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"></td>
				<td></td>
			</tr>
		</table>
		<input type="hidden" name="bc" id="bc" value="0" />
		<input type="hidden" name="bt" id="bt" value="0">
		<?php
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				echo "<script>document.getElementById('ncuenta').value='$nresul';document.getElementById('debcred').focus();</script>";
			} else {
				echo "<script>document.getElementById('valfocus').value='2';despliegamodalm('visible','2','Cuenta Incorrecta');</script>";
			}
		}
		if ($_POST['bt'] == '1') {
			$nresul = buscatercero($_POST['tercero']);
			if ($nresul != '') {
				echo "
						<script>									
							document.getElementById('ntercero').value='$nresul';
							document.getElementById('cuenta').focus();
							document.getElementById('cuenta').select();
						</script>";
			} else {
				echo "
						<script>
							document.getElementById('valfocus').value='1';
							despliegamodalm('visible','4','Tercero Incorrecto o no Existe, �Desea Agregar un Tercero?','1');
						</script>";
			}
		}
		?>
		<input type="hidden" name="oculto" id="oculto" value="0" />
		<div class="subpantallac" style="height:53%;width:99.5%;overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">Detalle Variable Retencion</td>
				</tr>
				<tr>
					<td class="titulos2" style='width:10%;'>Fecha</td>
					<td class="titulos2" style='width:10%;'>Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2" style='width:8%;'>Debito</td>
					<td class="titulos2" style='width:8%;'>Credito</td>
					<td class="titulos2" style='width:5%;'><img src="imagenes/del.png"></td>
				</tr>
				<input type='hidden' name='elimina' id='elimina' value="<?php echo $_POST['elimina'] ?>">
				<?php
				if ($_POST['oculto'] == '6') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dccs'][$posi]);
					unset($_POST['dcreditos'][$posi]);
					unset($_POST['ddebitos'][$posi]);
					unset($_POST['fechainicial'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dccs'] = is_array($_POST['dccs']) ? array_values($_POST['dccs']) : null;
					$_POST['dcreditos'] = is_array($_POST['dcreditos']) ? array_values($_POST['dcreditos']) : null;
					$_POST['ddebitos'] = is_array($_POST['ddebitos']) ? array_values($_POST['ddebitos']) : null;
					$_POST['fechainicial'] = is_array($_POST['fechainicial']) ? array_values($_POST['fechainicial']) : null;
					$_POST['elimina'] = '';
				}
				if ($_POST['agregadet'] == '1') {
					$bandera1 = 0;
					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
						$bandera2 = 0;
						if ($_POST['fechainicial'][$x] == $_POST['fecha1']) {
							$bandera2++;
						}
						if ($_POST['dcuentas'][$x] == $_POST['cuenta']) {
							$bandera2++;
						}

						if (\App\LegacyNumber::of($_POST['debcred']) == 1) {
							if ($_POST['dcreditos'][$x] == 'N') {
								$bandera2++;
								$ticuenta = "Debito";
							}
						} else {
							if ($_POST['dcreditos'][$x] == 'S') {
								$bandera2++;
								$ticuenta = "Credito";
							}
						}
						if ($bandera2 == 3) {
							$bandera1 = 1;
						}
					}
					if ($bandera1 == 0) {
						$cuentacred = 0;
						$cuentadeb = 0;
						$diferencia = 0;
						$_POST['fechainicial'][] = $_POST['fecha1'];
						$_POST['dcuentas'][] = $_POST['cuenta'];
						$_POST['dncuentas'][] = $_POST['ncuenta'];
						$_POST['dccs'][] = $_POST['cc'];
						if (\App\LegacyNumber::of($_POST['debcred']) == 1) {
							$_POST['dcreditos'][] = 'N';
							$_POST['ddebitos'][] = "S";
						} else {
							$_POST['dcreditos'][] = 'S';
							$_POST['ddebitos'][] = "N";
						}
						$_POST['agregadet'] = 0;
						echo "
								<script>
									document.form2.cuenta.select();
									document.getElementById('cuenta').value='';
									document.getElementById('ncuenta').value='';
								</script>";
					} else {
						echo "<script>despliegamodalm('visible','2','Error Cuenta $ticuenta $_POST[cuenta] Duplicada');</script>";
					}
				}
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$cdtll = count((array) $_POST['dcuentas']);
				$_POST['condeta'] = $cdtll;
				for ($x = 0; $x < $cdtll; $x++) {
					echo "
							<tr class='$iter'>
								<td><input name='fechainicial[]' value='" . $_POST['fechainicial'][$x] . "' type='text' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='ddebitos[]' value='" . $_POST['ddebitos'][$x] . "' type='text' onDblClick='llamarventanadeb(this,$x)' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><input name='dcreditos[]' value='" . $_POST['dcreditos'][$x] . "' type='text' onDblClick='llamarventanacred(this,$x)' class='inpnovisibles' style='width:100%;' readonly></td>
								<td><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td>
							</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				?>
			</table>
		</div>
		<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST['condeta']; ?>" />
		<?php
		if ($_POST['oculto'] == '2') {
			if ($_POST['nombre'] != "") {
				$nr = "1";
				$sqlr = "UPDATE humvariablesretenciones SET nombre='$_POST[nombre]',beneficiario='$_POST[tercero]',estado='S' WHERE codigo = '$_POST[codigo]'";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD, No se pudo ejecutar la petici�n: humvariablesretenciones');</script>";
				} else {
					//****COMPUESTO	
					$sqlr = "delete from humvariablesretenciones_det where  codigo ='$_POST[codigo]'";
					mysqli_query($linkbd, $sqlr);
					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
						preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fechainicial'][$x], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$sqlr = "insert into humvariablesretenciones_det (codigo,tipo,tipocuenta,cuenta,debito,credito,estado,modulo,fechainicial) values ('$_POST[codigo]','R','N','" . $_POST['dcuentas'][$x] . "','" . $_POST['ddebitos'][$x] . "','" . $_POST['dcreditos'][$x] . "','S','2','" . $_POST['fechainicial'][$x] . "')";
						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD, No se pudo ejecutar la petici�n: humvariablesretenciones_det');</script>";
						} else {
							echo "<script>despliegamodalm('visible','3','Se ha almacenado el Detalle de la Variable con Exito');</script>";
						}
					} //***** fin del for	
				}
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear la Variable <img src='imagenes/confirm.png' ></center></td></tr></table>";
			}
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
	</div>
	</div>
</body>

</html>