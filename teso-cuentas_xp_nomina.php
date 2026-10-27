<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
ini_set('max_execution_time', 3600);

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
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
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function excell() {
			//document.form2.action = "cont-conciliacionexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscar() {
			document.form2.oculto.value = "2";
			document.form2.submit();
		}

		function despliegamodal2(_valor, _tipo, _saldo, _salcal, _difer) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				let fecha1 = document.getElementById('fc_1198971545').value;
				let fecha2 = document.getElementById('fc_1198971546').value;
				document.getElementById('ventana2').src = "cont-archivos_extractos.php?cuenta=" + _tipo + "&fecha1=" + fecha1 + "&fecha2=" + fecha2 + "&saldoex=" + _saldo + "&saldocal=" + _salcal + "&difer=" + _difer;
			}
		}
	</script>
</head>

<body>
	<div id="cargando" style="position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script>
			<?php cuadro_titulos(); ?>
		</tr>
		<tr>
			<?php menu_desplegable("teso"); ?>
		</tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onClick="location.href='teso-cuentas_xp_nomina.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" id="form2" method="post">
		<?php
		if ($_POST['oculto'] == '') {
			$_POST['fechai'] = date("01/m/Y");
			$fechafv = new DateTime();
			$fechafv->modify('last day of this month');
			$_POST['fechaf'] = $fechafv->format('d/m/Y');
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td colspan='8' class='titulos'>.: Buscar Conciliacion</td>
				<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:3cm;">Fecha Inicial:</td>
				<td style="width:15%;"><input type="text" name="fechai" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechai']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971545');"></td>
				<td class="saludo1" style="width:3cm;">Fecha Final:</td>
				<td style="width:15%;"><input type="text" name="fechaf" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fechaf']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971546');"></td>
				<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="buscar()">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<table class='tablamv3'>
			<?php
			$fanio = $_POST['anio'];
			$fecha = $_POST['fechai'];
			$ffecha = $_POST['fechaf'];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechai'], $fechatt);
			$fechaini = $fechatt[3] . "-" . $fechatt[2] . "-" . $fechatt[1];
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaf'], $fechatt);
			$fechafin = $fechatt[3] . "-" . $fechatt[2] . "-" . $fechatt[1];
			echo "
					<thead>	
						<tr style='text-align:Center;'>
							<th class='titulosnew00' style='width:3%;'></th>
							<th class='titulosnew00' style='width:10%;'>Nomina</th>
							<th class='titulosnew00' style='width:17%;'>Cuenta</th>
							<th class='titulosnew00' style='width:14%;'>Fuente</th>
							<th class='titulosnew00' style='width:14%;'>indicador</th>
							<th class='titulosnew00' style='width:14%;'>Bpin</th>
							<th class='titulosnew00' style='width:14%;'>Valor</th>
							<th class='titulosnew00' style='width:14%;'>Saldo</th>
						</tr>
					</thead>
					<tbody style='height:60vh;'>";
			if ($fecha != '' && $ffecha != '' && $_POST['oculto'] == '2') {
				$sqlr = "SELECT T1.id_nom, T1.cuenta, T1.valor, T1.fuente, T1.indicador, T1.bpin, T1.seccion_presupuestal FROM humnom_presupuestal AS T1 INNER JOIN humnomina AS T2 ON T1.id_nom = T2.id_nom WHERE T1.estado = 'P' AND T2.fecha BETWEEN '$fechaini' AND '$fechafin' ORDER BY T1.id_nom";
				$resp = mysqli_query($linkbd, $sqlr);
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$cont = 1;
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$restric = " AND NOT(T2.estado = 'N' OR T2.estado = 'R') AND NOT(T1.tipo = 'SE' OR T1.tipo = 'PE' OR T1.tipo = 'DS' OR T1.tipo = 'RE' OR T1.tipo = 'FS') AND T2.fecha BETWEEN '$fechaini' AND '$fechafin'";
					$sqlr1 = "SELECT SUM(T1.valordevengado) FROM tesoegresosnomina_det AS T1 INNER JOIN tesoegresosnomina AS T2 ON T1.id_egreso = T2.id_egreso WHERE T1.id_orden = '$row[0]' AND T1.cuentap = '$row[1]' AND T1.fuente = '$row[3]' AND T1.indicador_producto = '$row[4]' AND T1.bpin = '$row[5]' AND T1.seccion_presupuestal = '$row[6]' $restric";
					$resp1 = mysqli_query($linkbd, $sqlr1);
					$row1 = ($resp1 ? mysqli_fetch_row($resp1) : null);
					$dif = $row[2] - $row1[0];

					if ($dif != 0) {
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						echo "<tr class='$iter'>
										<td style='width:3.2%;'>$cont</td>
										<td style='width:10%;'>$row[0]</td>
										<td style='width:17.3%;'>$row[1]</td>
										<td style='width:14%;'>$row[3]</td>
										<td style='width:14.2%;'>$row[4]</td>
										<td style='width:14.2%;'>$row[5]</td>
										<td style='width:14.1%;text-align:right;'>$" . number_format($row[2], 2, ',', '.') . "</td>
										<td style='width:14.5%;text-align:center;'>$" . number_format($dif, 2, ',', '.') . "</td>
									</tr>
									<input type='hidden' name='concepto1[]' value='" . $row[1] . "'/>
									<input type='hidden' name='concepto2[]' value='" . $row[3] . "'/>
									<input type='hidden' name='concepto3[]' value='$" . number_format($val, 2, ',', '.') . "'/>
									<input type='hidden' name='concepto4[]' value='$" . number_format($row1[2], 2, ',', '.') . "'/>
									<input type='hidden' name='concepto5[]' value='$" . number_format($dif, 2, ',', '.') . "'/>
									<input type='hidden' name='concepto6[]' value='$" . number_format($saldoperant, 2, ',', '.') . "'/>
									";
						$cont += 1;
					}
				}
			} elseif ($_POST['oculto'] != '') {
				echo "
						<script>
							Swal.fire({
								icon: 'info',
								title: 'Debe ingresar fechas para el informe',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>
						";
			}
			?>
		</table>
	</form>
	<div id="bgventanamodal2">
		<div id="ventanamodal2">
			<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
		</div>
	</div>
</body>

</html>