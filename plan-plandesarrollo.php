<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
$linkbd = conectar_bd();
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$vigini = $_GET['vigini'];
$vigfin = $_GET['vigfin'];
$padret = "'" . $_GET['padret'] . "'";
$ruta = "'" . $_GET['ruta'] . "'";
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Planeacion estrategica</title>
	<script>
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value != "0") {
					document.getElementById('valfocus').value = '0';
					document.getElementById('consecutivo').focus();
					document.getElementById('consecutivo').select();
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

		function funcionmensaje() {
			document.location.href = "";
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
			}
		}

		function calPor(i) {
			var meta = document.getElementById('mmeta' + i).value;
			var indi = document.getElementById('mindi' + i).value;
			if (meta == "") meta = 0;
			if (indi == "") indi = 0;
			var porce = Math.round(indi * 100 / meta);
			document.getElementById('pindi' + i).value = porce;
		}
	</script>
	<script>
		function iratras(scrtop, numpag, limreg, vigini, vigfin, padre, ruta) {
			var idcta = document.getElementById('codigo').value;
			location.href = "plan-plandesarrollobusca.php?idcta=" + idcta + "&vigini=" + vigini + "&vigfin=" + vigfin + "&padret=" + padre + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&ruta=" + ruta;
		}
	</script>

	<?php titlepag(); ?>
	<link rel="stylesheet" href="treeview/jquery.treeview.css" />
	<link rel="stylesheet" href="treeview/red-treeview.css" />
	<link rel="stylesheet" href="css/screen.css" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'plan']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'plan']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='plan-crearplandesarrollo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $vigini; ?>, <?php echo $vigfin; ?>, <?php echo $padret; ?>, <?php echo $ruta; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<?php
			$linkbd = conectar_bd();
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			/*$sqlr="select *from dominios where nombre_dominio='VIGENCIA_PD' and tipo='S' order by VALOR_INICIAL";
$res=mysql_query($sqlr,$linkbd);
while ($row =mysql_fetch_row($res)) 
{*/
			$_POST['vigenciai'] = $vigini;
			$_POST['vigenciaf'] = $vigfin;
			$_POST['codigo'] = $idcta;
			//}

			?>
			<?php
			if ($_POST['oculto'] == 2) {
				$tam = count((array) $_POST['mmeta']);
				for ($i = 0; $i < $tam; $i++) {
					$sqlu = "update planmetasindicadores set valorejecutado='" . $_POST['mindi'][$i] . "' where id='" . $_POST['valid'][$i] . "'";
					$resu = mysql_query($sqlu, $linkbd);
				}
			}
			?>
			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post">
				<input type="hidden" name="vigenciai" id="vigenciai" value="<?php echo $_POST['vigenciai'] ?>">
				<input type="hidden" name="vigenciaf" id="vigenciaf" value="<?php echo $_POST['vigenciaf'] ?>">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="1">:: Plan de Desarrollo
							<input name="oculto" type="hidden" value="1">
							<input name="codigo" id="codigo" type="hidden" value="<?php echo $_POST['codigo']; ?>">
						</td>
						<td class="cerrar"><a href="plan-principal.php">Cerrar</a></td>
					</tr>
				</table>
				<div class="subpantallap" style="height:73%; width:99.6%; overflow-x:hidden;" id="divdet">
					<?php
					$i = 0;
					echo "<table class='inicio'>";
					for ($x = $_POST['vigenciai']; $x <= $_POST['vigenciaf']; $x++) {
						echo "<tr>
					<td class='titulos' colspan='5'>Vigencia $x<input type='hidden' name='vigenciasm[]' value='$x'></td>
				</tr>
				<tr>
					<td class='titulos2'>Codigo</td>
					<td class='titulos2'>Descripci&oacute;n</td>
					<td class='titulos2'>Valor Programado</td>
					<td class='titulos2'>Valor Ejecutado</td>
					<td class='titulos2'>Cumplimiento(%)</td>
				</tr>";
						$sqlp = "SELECT presuplandesarrollo.codigo, presuplandesarrollo.nombre, planmetasindicadores.id, planmetasindicadores.valorprogramado, planmetasindicadores.valorejecutado FROM presuplandesarrollo INNER JOIN planmetasindicadores ON presuplandesarrollo.id=planmetasindicadores.codigo WHERE presuplandesarrollo.codigo='$_POST[codigo]' AND planmetasindicadores.vigencia='$x' AND planmetasindicadores.tipo='M'";
						$resp = mysql_query($sqlp, $linkbd);
						while ($wp = mysql_fetch_array($resp)) {
							$_POST['mindi'][$i] = $wp[4];
							$_POST['pindi'][$i] = ceil($wp[4] * 100 / $wp[3]);
							echo '<tr>
						<td>' . $wp[0] . '</td>
						<td>' . $wp[1] . '</td>
						<td align="center">' . number_format((float) ($wp[3] ?? 0), 0, ',', '.') . '</td>
						<td>
							<input type="text" id="mindi' . $i . '" name="mindi[' . $i . ']" style="text-align:center;" value="' . $_POST['mindi'][$i] . '" onkeyup="calPor(' . $i . ')" >
							<input type="hidden" id="mmeta' . $i . '" name="mmeta[' . $i . ']" value="' . $wp[3] . '">
							<input type="hidden" id="valid' . $i . '" name="valid[' . $i . ']" value="' . $wp[2] . '">
						</td>
						<td>
							<input type="text" id="pindi' . $i . '" name="pindi[' . $i . ']" style="text-align:center;" value="' . $_POST['pindi'][$i] . '" readonly="">
						</td>
					</tr>';
							$i++;
						}
					}
					echo "</table>";
					?>
				</div>
			</form>
	</div>
	</div>
</body>

</html>