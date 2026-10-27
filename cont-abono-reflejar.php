<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
require 'Helpers/HelperVarios.php';
require 'Librerias/core/Helpers.php';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "contabilidad/herramientas/reflejar/menu")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		function pdf() {
			document.form2.action = "teso-pdfabono.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function factura() {
			document.form2.action = "facverpdf.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function adelante() {
			//alert("Balance Descuadrado");
			//document.form2.oculto.value=2;
			if (parseFloat(document.form2.idcomp.value) < parseFloat(document.form2.maximo.value)) {
				//document.form2.oculto.value=1;
				//document.form2.agregadet.value='';
				//document.form2.elimina.value='';
				//document.form2.ncomp.value=parseFloat(document.form2.ncomp.value)+1;
				document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
				var idcta = document.form2.idcomp.value;
				document.form2.action = "";
				location.href = "cont-abono-reflejar.php?idabono=" + idcta + "#";
			}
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

		function atrasc() {
			//document.form2.oculto.value=2;
			if (document.form2.idcomp.value > 1) {
				//document.form2.oculto.value=1;
				document.form2.idcomp.value = document.form2.idcomp.value - 1;
				var idcta = document.form2.idcomp.value;
				location.href = "cont-abono-reflejar.php?idabono=" + idcta + "#";
			}
		}

		function guardar() {
			if (document.form2.fecha.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para completar el registro');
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

		function iratras() {
			var idcta = document.getElementById('idcomp').value;
			location.href = "#";
		}
	</script>
</head>

<body>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>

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
		<tr><?php menu_desplegable("cont"); ?></tr>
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
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Reflejar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.location.href='<?=URL?>/contabilidad/herramientas/reflejar/menu'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="">
		<?php
		$vigencia = date('Y');
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		if (!$_POST['oculto']) {
			$sqlr = "select * from tesoabono ORDER BY id_abono DESC";
			$res = mysqli_query($linkbd, $sqlr);
			$r = mysqli_fetch_row($res);
			$_POST['maximo'] = $r[0];
			if ($_GET['idabono'] != '')
				$_POST['ncomp'] = $_GET['idabono'];
			else
				$_POST['ncomp'] = $r[0];
			$check1 = "checked";
			$fec = date("d/m/Y");
			$sqlr = "select * from tesoabono where id_abono=" . $_POST['ncomp'];
			$res = mysqli_query($linkbd, $sqlr);
			$consec = 0;
			while ($r = mysqli_fetch_row($res)) {
				$_POST['fecha'] = $r[2];
				$_POST['compcont'] = $r[1];
				$consec = $r[0];
			}
			$_POST['idcomp'] = $consec;
			preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
			$_POST['fecha'] = $fechaf;
		}
		$sqlr = "select *from tesoabono where tesoabono.id_abono=$_POST[idcomp] ";
		$_POST['encontro'] = "";
		$res = mysqli_query($linkbd, $sqlr);
		//echo $sqlr;
		while ($row = mysqli_fetch_row($res)) {
			$_POST['concepto'] = $row[5];
			$_POST['valorecaudo'] = $row[4];
			$_POST['totalc'] = $row[4];
			$_POST['tercero'] = $row[3];
			$_POST['ntercero'] = buscatercero($row[3]);
			//$_POST[idcomp]=$row[0];
			$_POST['fecha'] = $row[2];
			$_POST['valor'] = 0;
			$_POST['encontro'] = 1;
			$_POST['numerocomp'] = $row[1];
			if ($row[6] == 'S') {
				$valuees = "ACTIVO";
				$stylest = "width:65%; background-color:#0CD02A; color:white; text-align:center;";
			}
			if ($row[6] == 'P') {
				$valuees = "PAGO";
				$stylest = "width:65%; background-color:#0404B4; color:white; text-align:center;";
			}
			if ($row[6] == 'N') {
				$valuees = "ANULADO";
				$stylest = "width:65%; background-color:#FF0000; color:white; text-align:center;";
			}

			$_POST['modorec'] = $row[9];
			$_POST['banco'] = $row[11];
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
		$totalg = number_format($_POST['valorecaudo'], 2, '.', '');
		$_POST['letras'] = convertirdecimal($totalg, '.');
		echo "
                    <input type='hidden' name='letras' value='$_POST[letras]'/>";
		?>
		<table class="inicio" style="width:99.7%">
			<tr>
				<td class="titulos" colspan="7">Abonos</td>
				<td class="cerrar" style="width:7%"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3.5cm;">N&uacute;mero Abono:</td>
				<td style="width:15%;">
					<a href="#" onClick="atrasc()"><img src="imagenes/back.png" title="Anterior" style="cursor:pointer;"></a>
					<input type="hidden" id="numerocomp" name="numerocomp" value="<?php echo $_POST['numerocomp'] ?>" />
					<input type="text" id="idcomp" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" onBlur="validar2()" readonly />
					<input type="hidden" id="ncomp" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
					<input type="hidden" name="compcont" value="<?php echo $_POST['compcont'] ?>" />
					<a href="#" onClick="adelante()"><img src="imagenes/next.png" title="Siguiente" style="cursor:pointer;"></a>
					<input type="hidden" value="a" name="atras" />
					<input type="hidden" value="s" name="siguiente" />
					<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
				</td>
				<td class="saludo1" style="width:2.5cm;">Fecha:</td>
				<td style="width:20%;"><input type="date" name="fecha" value="<?php echo $_POST['fecha']; ?>" readonly /></td>
				<td class="saludo1" style="width:1.5cm;">Valor:</td>
				<td style="width:20%;">
					<input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST['valorecaudo']; ?>" style="width:33%;" readonly />
					<?php echo "<input name='estadoc' type='text' id='estadoc' value='$valuees' style='$stylest' readonly/>" ?>
				</td>
				<td rowspan="4" colspan="2" style="background:url(imagenes/LOGOIDEAL10c.png); background-repeat:no-repeat; background-position:right; background-size: 100% 100%;"></td>
			</tr>
			<tr>
				<td class="saludo1">Concepto Abono:</td>
				<td colspan="3"><input type="text" name="concepto" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" readonly /></td>
				<td class="saludo1">Recaudado en:</td>
				<td>
					<select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" style="width:100%;">
						<?php
						if ($_POST['modorec'] == 'banco') {
							echo "<option value='banco' SELECTED>Banco</option>";
						} else {
							echo "<option value='caja' SELECTED>Caja</option>";
						}
						?>
					</select>
				</td>
			</tr>
			<?php
			if ($_POST['modorec'] == 'banco') {
				echo "
                    <tr>
                        <td class='saludo1'>Cuenta:</td>
                        <td>
                            <select id='banco' name='banco' onChange='validar()' onKeyUp='return tabular(event,this)' style='width:100%'>
                                <option value=''>Seleccione....</option>";
				$sqlr = "select TB1.estado,TB1.cuenta,TB1.ncuentaban,TB1.tipo,TB2.razonsocial,TB1.tercero from tesobancosctas TB1,terceros TB2 where TB1.tercero=TB2.cedulanit and TB1.estado='S' ";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = mysqli_fetch_row($res)) {
					if ("$row[1]" == $_POST['banco']) {
						echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
						$_POST['nbanco'] = $row[4];
						$_POST['ter'] = $row[5];
						$_POST['cb'] = $row[2];
					} else {
						echo "<option value='$row[1]'>$row[2] - Cuenta $row[3]</option>";
					}
				}
				echo "
                            </select>
                        </td>
                        <input type='hidden' name='cb' value='$_POST[cb]'/>
                        <input type='hidden' id='ter' name='ter' value='$_POST[ter]'/></td>
                        <td class='saludo1'>Banco:</td>
                        <td colspan='3'><input type='text' id='nbanco' name='nbanco' value='$_POST[nbanco]' style='width:100%;' readonly></td>
                    </tr>";
			}
			?>
			<tr>
				<td class="saludo1">CC/NIT: </td>
				<td><input type="text" name="tercero" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['tercero'] ?>" readonly /></td>
				<td class="saludo1">Contribuyente:</td>
				<td colspan="3"><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" readonly /></td>
			</tr>

		</table>
		<input type="hidden" value="1" name="oculto">
		<div class="subpantallac7" style="height:56.3%; width:99.5%; overflow-x:hidden;">
			<table class="inicio">
				<tr>
					<td colspan="12" class="titulos">Detalles Acuerdos Predial</td>
				</tr>
				<tr>
					<td class="titulos2">Vigencia</td>
					<td class="titulos2">Predial</td>
					<td class="titulos2">Tasa</td>
					<td class="titulos2">Interes Predial</td>
					<td class="titulos2">Descuento Interes</td>
					<td class="titulos2">Bomberil</td>
					<td class="titulos2">Interes Bomberil</td>
					<td class="titulos2">Ambiente</td>
					<td class="titulos2">Interes Ambiente</td>
					<td class="titulos2">Descuento</td>
					<td class="titulos2">Valor total</td>
					<td class="titulos2" style="width:5%">Sel.</td>
					<input type='hidden' name='elimina' id='elimina' />
				</tr>
				<?php
				$iter = 'zebra1';
					$iter2 = 'zebra2';
					$chek = " checked";
					$infoDetalle = [];
					$sqlr1 = "SELECT *from tesoabono_det WHERE id_abono='$_POST[idcomp]'";
					$res1 = mysqli_query($linkbd, $sqlr1);
					while ($row1 = mysqli_fetch_assoc($res1)) {
						$sqlr = "SELECT *FROM tesoacuerdopredial_det WHERE idacuerdo='$_POST[compcont]' AND estado='P' AND vigencia='" . $row1['vigencia'] . "'";
						$res = mysqli_query($linkbd, $sqlr);
						$row = mysqli_fetch_assoc($res);
						echo "
							<input type='hidden' name='dvigencias[]' value='{$row['vigencia']}' />
							<input type='hidden' name='davaluos[]' value='{$rw[0]}' />
							<input type='hidden' name='codcatastral' value='{$row1['codcatastral']}' />
							<input type='hidden' name='dpredial[]' value='{$row['predial']}'/>
							<input type='hidden' name='dtasa[]' value='{$row['tasa']}'/>
							<input type='hidden' name='dintpredial[]' value='{$row['intpredial']}'/>
							<input type='hidden' name='ddescuenint[]' value='{$row['descuenint']}'/>
							<input type='hidden' name='dbomberil[]' value='{$row['bomberil']}'/>
							<input type='hidden' name='dintbomberil[]' value='{$row['intbomberil']}'/>
							<input type='hidden' name='dambiente[]' value='{$row['ambiente']}'/>
							<input type='hidden' name='dintambiente[]' value='{$row['intambiente']}'/>
							<input type='hidden' name='ddescuento[]' value='{$row['descuento']}'/>
							<input type='hidden' name='dvaltotal[]' value='{$row['valtotal']}'/>

							<tr class='$iter' style='background-color:#4BCADC'>
								<td>{$row['vigencia']}</td>
								<td style='text-align:right;'>$ {$row['predial']}</td>
								<td>{$row['tasa']}</td>
								<td style='text-align:right;'>$ {$row['intpredial']}</td>
								<td style='text-align:right;'>$ {$row['descuenint']}</td>
								<td style='text-align:right;'>$ {$row['bomberil']}</td>
								<td style='text-align:right;'>$ {$row['intbomberil']}</td>
								<td style='text-align:right;'>$ {$row['ambiente']}</td>
								<td style='text-align:right;'>$ {$row['intambiente']}</td>
								<td style='text-align:right;'>$ {$row['descuento']}</td>
								<td style='text-align:right;'>$ {$row['valtotal']}</td>
								<td><input type='checkbox' value='{$row['vigencia']}' disabled $chek>Pago</td>
							</tr>";
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;

						$estadoPago = ($chek === "checked") ? "Pago" : "pendiente";

						$infoDetalle[] = "{$row['vigencia']}
						|{$row['predial']}
						|{$row['tasa']}
						|{$row['intpredial']}
						|{$row['descuenint']}
						|{$row['bomberil']}
						|{$row['intbomberil']}
						|{$row['ambiente']}
						|{$row['intambiente']}
						|{$row['descuento']}
						|{$row['valtotal']}
						|$estadoPago";
					}
				?>
			</table>
		</div>
	</form>
	<?php
	if ($_POST['oculto'] == '2') {
		$anioact = explode("-", $_POST['fecha']);
		$_POST['anioact'] = $anioact[0];
		$fechaf = $_POST['fecha'];
		$bloq = bloqueos($_SESSION['cedulausu'], $fechaf);
		if ($bloq >= 1) {

			$numeroAbono = $_POST['idcomp'];
			$valorContrato = $_POST['valorecaudo'];
			$estadoAbono = $_POST['estadoc'];
			$conceptoAbono = $_POST['concepto'];
			$recaudoEn = $_POST['modorec'];
			$numeroCuenta = $_POST['cb'];
			$nombreBanco = $_POST['nbanco'];
			$documentoTercero = $_POST['tercero'];
			$nombreTercero = $_POST['ntercero'];


			$sqlr = "DELETE FROM comprobante_det WHERE id_comp='34 $numeroAbono'";
			mysqli_query($linkbd, $sqlr);
			$sql = "INSERT INTO comprobante_cab(numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) VALUES ('$numeroAbono','34','$fechaf','$conceptoAbono','0','" . round($valorContrato) . "','" . round($valorContrato) . "','0','1')";
			view($sql);
			//COMPROBANTE DEBITO
			$sql = "INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) VALUES ('34 $numeroAbono','" . $_POST['banco'] . "','" . $_POST['tercero'] . "','01','$conceptoAbono','$valorContrato',0,1,'$_POST[anioact]','34','$numeroAbono')";
			view($sql);

			$sq = "select cuentapuente from tesoparametros";
			$row = view($sq);
			//COMPROBANTE CREDITO
			$sql = "INSERT INTO comprobante_det(id_comp,cuenta,tercero,centrocosto,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) VALUES ('34 $numeroAbono','" . $row[0]['cuentapuente'] . "','" . $_POST['tercero'] . "','01','$conceptoAbono',0,'$valorContrato',1,'$_POST[anioact]','34','$numeroAbono')";
			view($sql);

			echo "
			<script>
				despliegamodalm('visible', '1', 'Se ha almacenado el abono predial con Exito');
				document.form2.numero.value = '';
				document.form2.valor.value = 0;
			</script>";
			$info = [
						"cabecera" => [
							"Número|$numeroAbono",
							"Fecha|$fechaf",
							"Valor|$valorContrato",
							"Estado|$estadoAbono",
							"Concepto|$conceptoAbono",
							"Recaudo en|$$recaudoEn",
							"Cuenta|$numeroCuenta",
							"Banco|$nombreBanco",
							"Documento|$documentoTercero ",
							"Nombre|$nombreTercero",
						],
						"detalle" => [
							"columnas" => ["Vigencia","Predial","Tasa","Interes predial","Descuento interes","Bomberil","Interes bomberil","Ambiente","Interes ambiente","Descuento","Valor total","Estado"],
							"contenido" => $infoDetalle,
						]
					];
			

			HelperVarios::auditoria($numeroAbono, 'reflejar',"Reflejar abonos predial",$info);
	
		} else {
			echo "
			<script>
				despliegamodalm('visible', '2', 'No tiene permisos para reflejar en esta fecha');
			</script>";
		}
	}
	?>
</body>

</html>