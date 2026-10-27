<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");

$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
	<script>
		function guardar() {
			var validacion01 = document.getElementById('descripcion').value;
			if (validacion01.trim() != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1');
			} else {
				despliegamodalm('visible', '2', 'Falta informacion para Modificar la Cuenta');
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				if (document.getElementById('valfocus').value == "2") {
					document.getElementById('valfocus').value = '1';
					document.getElementById('cuenta').focus();
					document.getElementById('cuenta').select();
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

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
			}
		}

		function adelante(scrtop, numpag, limreg, filtro, totreg, next) {
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('cuenta').value = next;
				document.getElementById('idcomp').value = next;
				var idcta = document.getElementById('cuenta').value;
				totreg++;
				document.form2.action = "cont-editarplancuenta.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, totreg, prev) {
			if (document.form2.cuenta.value > 1) {
				document.getElementById('oculto').value = '1';
				document.getElementById('cuenta').value = prev;
				document.getElementById('idcomp').value = prev;
				var idcta = document.getElementById('cuenta').value;
				totreg--;
				document.form2.action = "cont-editarplancuenta.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&totreg=" + totreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('cuenta').value;
			location.href = "cont-cuentas.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
</head>

<body>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * $totreg;
	?>
	<table>
		<tr>
			<script>
				barra_imagenes("cont");
			</script><?php cuadro_titulos(); ?>
		</tr>
	</table>
		<?php menu_desplegable("cont"); ?></tr>
		<tr>
			<?php
			if ($_SESSION["prcrear"] == 1) {
				$botonnuevo = <<<'HTML'
<button type="button" onClick="location.href='cont-cuentasadd.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
    <span>Nuevo</span>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
    </svg>
</button>
HTML;
			} else {
				$botonnuevo = <<<'HTML'
<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
    <span>Nuevo</span>
    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
    </svg>
</button>
HTML;
			}
			?>
		<div class="bg-white group-btn p-1">
			<?php echo $botonnuevo; ?>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='cont-cuentas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="iratras(<?php echo "$scrtop, $numpag,$limreg,$filtro"; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
		if ($_GET['idtipocom'] != "") {
			echo "<script>document.getElementById('codrec').value=$_GET[idtipocom];</script>";
		}
		$sqlr = "select * from  cuentas ORDER BY cuenta DESC";
		$res = mysqli_query($linkbd, $sqlr);
		$r = mysqli_fetch_row($res);
		$_POST['maximo'] = $r[0];
		if ($_POST['oculto'] == "") {
			if ($_POST['codrec'] != "" || $_GET['idtipocom'] != "") {
				if ($_POST['codrec'] != "") {
					$sqlr = "select *from cuentas where cuenta='$_POST[codrec]'";
				} else {
					$sqlr = "select *from cuentas where cuenta ='$_GET[idtipocom]'";
				}
			} else {
				$sqlr = "select * from  cuentas ORDER BY cuenta DESC";
			}
			$res = mysqli_query($linkbd, $sqlr);
			$row = mysqli_fetch_row($res);
			$_POST['idcomp'] = $row[0];
			$_POST['cuenta'] = $row[0];
		}
		if ($_POST['oculto'] != "2") {
			$sqlr = "select * from cuentas where cuenta ='$_POST[idcomp]'";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = mysqli_fetch_row($res)) {
				$_POST['idcomp'] = $row[0];
				$_POST['cuenta'] = $row[0];
				$_POST['descripcion'] = $row[1];
				$_POST['naturaleza'] = $row[2];
				$_POST['estado'] = $row[6];
			}
		}
		//NEXT
		$sqln = "select *from cuentas where cuenta > '$_POST[idcomp]' ORDER BY cuenta ASC LIMIT 1";
		$resn = mysqli_query($linkbd, $sqln);
		$row = mysqli_fetch_row($resn);
		$next = $row[0];
		//PREV
		$sqlp = "select *from cuentas where cuenta < '$_POST[idcomp]' ORDER BY cuenta DESC LIMIT 1";
		$resp = mysqli_query($linkbd, $sqlp);
		$row = mysqli_fetch_row($resp);
		$prev = $row[0];
		?>
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="8">.: Editar Cuenta</td>
				<td class="cerrar" style="width:7%;"><a onClick="location.href='cont-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:7%;">Cuenta:</td>
				<td style="width:9%;">
					<a onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $totreg; ?>, <?php echo $prev; ?>)" style='cursor:pointer;'><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
					<input type="text" name="cuenta" id="cuenta" value="<?php echo $_POST['cuenta'] ?>" style="width:50%;" readonly />
					<a onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $totreg; ?>, <?php echo $next; ?>)" style='cursor:pointer;'><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
					<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
				</td>
				<td class="saludo1" style="width:7%;">Descripci&oacute;n:</td>
				<td style="width:40%;"><input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width:98%;" onKeyUp="return tabular(event,this)" /></td>
				<td class="saludo1" style="width:7%;">Naturaleza:</td>
				<td style="width:10%;">
					<select name="naturaleza" id="natualeza" style="width:98%;">
						<option value="CREDITO" <?php if ($_POST['naturaleza'] == 'CREDITO' or $_POST['naturaleza'] == 'credito') echo "selected" ?>>CREDITO</option>
						<option value="DEBITO" <?php if ($_POST['naturaleza'] == 'DEBITO' or $_POST['naturaleza'] == 'debito') echo "selected" ?>>DEBITO</option>
					</select>
				</td>
				<td class="saludo1" style="width:7%;">Estado:</td>
				<td>
					<?php
					if ($_SESSION["prdesactivar"] == 1) {
						echo "
                    				<select name='estado' id='estado' >
                        				<option value='S' ";
						if ($_POST['estado'] == "S") {
							echo "selected";
						}
						echo ">SI</option>
                            			<option value='N' ";
						if ($_POST['estado'] == "N") {
							echo "selected";
						}
						echo ">NO</option>
                        			</select>";
					} else {
						echo "<select name='estado' id='estado'>";
						if ($_POST['estado'] == "S") {
							echo "<option value='S' selected>SI</option></select>";
						} else {
							echo "<option value='N' selected>NO</option></select>";
						}
					}
					?>
				</td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1">
		<input type="hidden" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp'] ?>">
		<?php
		if ($_POST['oculto'] == "2") {
			$sqlr = "update cuentas set nombre='$_POST[descripcion]',naturaleza='$_POST[naturaleza]',estado='$_POST[estado]' where cuenta='$_POST[cuenta]'";
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la petici�n');</script>";
			} else {
				echo "<script>despliegamodalm('visible','3','Se modifico con Exito la cuenta');</script>";
			}
		}
		?>
		<script type="text/javascript">
			$('#descripcion').alphanum({
				allow: ''
			});
		</script>
	</form>
</body>

</html>