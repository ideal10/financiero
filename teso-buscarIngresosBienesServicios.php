<<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	if (session_status() === PHP_SESSION_NONE) { session_start(); }
	$linkbd = conectar_v7();
	$linkbd->set_charset("utf8");
	cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
	date_default_timezone_set("America/Bogota");
	?>
	<!DOCTYPE>
	<html lang="es">

	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon" />
		<link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
		<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
		<script>
			function verUltimaPos(idcta, filas, filtro) {
				var scrtop = $('#divdet').scrollTop();
				var altura = $('#divdet').height();
				var numpag = $('#nummul').val();
				var limreg = $('#numres').val();
				if ((numpag <= 0) || (numpag == "")) {
					numpag = 0;
				}
				if ((limreg == 0) || (limreg == ""))
					limreg = 10;
				numpag++;
				//location.href="teso-sinrecibocajaver.php?idrecibo="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}

			function buscarbotonfiltro() {
				if ((document.form2.fechaini.value == "" && document.form2.fechafin.value == "")) {
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'Faltan ingresar fechas',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 2500
					});
				} else {
					document.getElementById('numpos').value = 0;
					document.getElementById('nummul').value = 0;
					document.form2.submit();
				}

			}

			function crearexcel() {
				document.form2.action = "teso-ingresosinternosexcel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}

			function verUltimaPos(pos) {
				location.href = "teso-visualizarIngresosBienesServicios.php?pos=" + pos;
			}
		</script>
		<?php
		if (isset($_GET['fini']) && isset($_GET['ffin'])) {
			if (!empty($_GET['fini']) && !empty($_GET['ffin'])) {
				$_POST['fecha'] = $_GET['fini'];
				$_POST['fecha2'] = $_GET['ffin'];
			}
		}
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechaini"], $fech1);
		preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fechafin"], $fech2);
		$f1 = $fech1[3] . "-" . $fech1[2] . "-" . $fech1[1];
		$f2 = $fech2[3] . "-" . $fech2[2] . "-" . $fech2[1];

		$scrtop = $_GET['scrtop'];
		if ($scrtop == "") $scrtop = 0;
		echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
		$gidcta = $_GET['idcta'];
		if (isset($_GET['filtro'])) {
			$_POST['nombre'] = $_GET['filtro'];
		}
		?>
	</head>

	<body>

		<span id="todastablas2"></span>
		<table>
			<tr>
				<script>
					barra_imagenes("teso");
				</script><?php cuadro_titulos(); ?>
			</tr>
			<tr><?php menu_desplegable("teso"); ?></tr>
		</table>
			<div class="bg-white group-btn p-1">
				<button type="button" onClick="location.href='teso-ingresoBienesServicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
				<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
					<span>Exportar Excel</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
						<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
					</svg>
				</button>
			</div>
		<?php
		if ($_POST['oculto'] == '') {

			$_POST['fechaini'] = date("01/m/Y");
			$_POST['fechafin'] =  date("d/m/Y");
		}
		if ($_GET['numpag'] != "") {
			if ($_POST['oculto'] != 2) {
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
		<form name="form2" method="post" action="">
			<table class='tablamv3 ancho'>
				<thead>
					<tr>
						<td class="titulos" colspan="16" style="text-align:left;">:. Buscar ingresos propios</td>
						<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
					</tr>
					<tr>
						<td class="tamano01" style="width:3cm;">Numero recibo:</td>
						<td colspan="4"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%;" /></td>

						<td class="tamano01" style="width:2.2cm;">Concepto:</td>
						<td colspan="4"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;" /></td>

						<td class="tamano01" style="width:2.2cm;">Documento:</td>
						<td colspan="4"><input type="search" name="documento" id="documento" value="<?php echo $_POST['documento']; ?>" style="width:100%;" /></td>

						<td class="tamano01" style="width:2.2cm;">Fecha inicial: </td>
						<td style="width:10%;"><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onchange="" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off" onchange="cambiovigencia()" title="Calendario"></td>

						<td class="tamano01" style="width:2.2cm;">Fecha final: </td>
						<td style="width:10%;"><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off" onchange="cambiovigencia()" title="Calendario" /></td>

						<td style="padding-bottom:1px"><em class="botonflechaverde" onClick="buscarbotonfiltro();">Buscar</em></td>
					</tr>

					<input id="oculto" name="oculto" type="hidden" value="1">
					<input name="var1" type="hidden" id="var1" value=<?php echo $_POST['var1']; ?>>
					<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
					<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
					<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

					<?php
					$_POST['fecham1'] = $f1;
					$_POST['fecham2'] = $f2;
					if ($_POST['numero'] != "") {
						$crit1 = "T1.id_recibos LIKE '" . $_POST['numero'] . "'";
					} else {
						$crit1 = "";
					}
					if ($_POST['nombre'] != "") {
						$crit2 = "T1.concepto LIKE '%" . $_POST['nombre'] . "%'";
					} else {
						$crit2 = "";
					}
					if ($_POST['documento'] != "") {
						$crit3 = "T1.tercero LIKE {$_POST['documento']}";
					} else {
						$crit3 = "";
					}
					if ($crit1 != '' || $crit2 != '' || $crit3 != '') {
						$critm = "$crit1 $crit2 $crit3";
					} else {
						$critm = "T1.fecha BETWEEN '$f1' AND '$f2'";
					}
					$sqlr = "SELECT DISTINCT T1.id_recibos, T1.id_recaudo, T1.fecha, T1.concepto, T1.tercero, T1.valor, T1.estado FROM teso_ingreso_bienes_servicios AS T1 INNER JOIN teso_ingreso_bienes_servicios_det AS T2 ON T1.id_recibos = T2.id_recibos WHERE $critm ORDER BY T1.id_recibos DESC ";
					$resp = mysqli_query($linkbd, $sqlr);
					$con = 1;
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
					echo "
							<tr>
								<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr>
								<td colspan='9' id='RecEnc'>Recibos encontrados: $ntr2</td>
							</tr>
							<tr>
								<td width='150' class='titulos2'>No Recibo</td>
								<td class='titulos2'>No Liquid.</td>
								<td class='titulos2'>Fecha</td>
								<td class='titulos2'>Concepto</td>
								<td class='titulos2'>Contribuyente</td>
								<td class='titulos2'>Valor</td>
								
								<td class='titulos2'>ESTADO</td>
							</tr>";
					?>
				</thead>
				<tbody style='height:54vh;'>

					<?php
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					$filas = 1;

					if ($_POST['fechaini'] == '' && $_POST['fechafin'] == '') {
						echo "
									<tr>
										<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Se debe ingresar una fecha inicial y una fecha final</td>
									</tr>
								";
						$nuncilumnas = 0;
					} elseif (($resp ? mysqli_num_rows($resp) : 0) == 0 || ($resp ? mysqli_num_rows($resp) : 0) == '0') {
						echo "
									<tr>
										<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
									</tr>
								";
					} else {
						while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
							$ntr2 = $ntr;
							echo "<script>document.getElementById('RecEnc').innerHTML = 'Recibos encontrados: $ntr2'</script>";
							$ntercero = buscatercero($row[4]);
							if ($gidcta != "") {
								if ($gidcta == $row[0]) {
									$estilo = 'background-color:yellow';
								} else {
									$estilo = "";
								}
							} else {
								$estilo = "";
							}
							$idcta = "'" . $row[0] . "'";
							$numfil = "'" . $filas . "'";
							$filtro = "'" . $_POST['nombre'] . "'";
							echo "
										<input type='hidden' name='nreciboE[]' value='" . $row[0] . "'>
										<input type='hidden' name='conceptoE[]' value='" . $rowt[6] . "'>
										<input type='hidden' name='fechaE[]' value='" . $row[2] . "'>
										<input type='hidden' name='nomContribuyenteE[]' value='" . $row[15], " - ", $ntercero . "'>
										<input type='hidden' name='valorE[]' value='" . number_format($row[8], 2) . "'>
										<input type='hidden' name='nliquiE[]' value='" . $row[4] . "'>
										<input type='hidden' name='tipoE[]' value='" . $tipos[$row[10] - 1] . "'>
									";
							if ($row[9] == 'S') {
								echo "<input type='hidden' name='estadoE[]' value='ACTIVO'>";
							}
							if ($row[9] == 'N') {
								echo "<input type='hidden' name='estadoE[]' value='ANULADO'>";
							}
							if ($row[9] == 'P') {
								echo "<input type='hidden' name='estadoE[]' value='PAGO'>";
							}
							echo "
									<tr class='$iter' onDblClick=\"verUltimaPos($idcta)\" style='text-transform:uppercase; $estilo' >
										<td style='width:10%;text-align:center;'>$row[0]</td>
										<td style='width:17%;text-align:center;'>$row[1]</td>
										<td style='width:10%;text-align:center;'>$row[2]</td>
										<td style='width:16%;text-align:left;'>$row[3]</td>
										<td style='width:22%;text-align:left;'>$ntercero</td>
										<td style='width:10%;text-align:right;'>" . number_format($row[5], 2) . "</td>"; //$
							if ($row[6] == 'S') {
								echo "<td style='width:12%;'><center><img src='imagenes/sema_verdeON.jpg' style='width:18px;'></center></td>";
							}
							if ($row[6] == 'N') {
								echo "<td style='width:12%;'><center><img src='imagenes/sema_rojoON.jpg' style='width:18px;'></center></td>";
							}


							$con += 1;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$filas++;
						}
					}

					?>
			</table>
			</div>
		</form>
	</body>

	</html>