<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require './vendor/autoload.php';

use AMS\PropertyTax;

require "comun.inc";
require "funciones.inc";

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
	<title>:: IDEAL 10 - Informes</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function excell() {
			if (document.getElementById('vigencias').value != '') {
				document.form2.action = "teso-exogena1476excel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
		}
	</script>
</head>

<body>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("info");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("info"); ?></tr>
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
			<button type="button" onClick="location.href='teso-exogena1476.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="<?php echo paginasnuevas("info"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="excell();" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel - Exogena 1476</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-formatoexogena.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post" action="teso-exogena1476.php">
				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia = $vigusu;
				$vact = $vigusu;
				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="3">:. Formato Exogena Predial 1476</td>
						<td class="cerrar" style="width:7%"><a onClick="location.href='info-principal.php'">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1" style="width:3cm;">Vigencia Exogena:</td>
						<td style="width:10%;">
							<select name="vigencias" id="vigencias" onChange="" style="width:100%;">
								<option value="">Sel..</option>
								<?php
								$sqlr = "SELECT anio FROM admbloqueoanio WHERE bloqueado='N'";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = ($res ? mysqli_fetch_row($res) : null)) {
									if ($row[0] == $_POST['vigencias']) {
										echo "<option value='$row[0]' SELECTED>$row[0]</option>";
									} else {
										echo "<option value='$row[0]'>$row[0]</option>";
									}
								}

								?>
							</select>
						</td>
						<td>
							<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
							<input type="hidden" name="oculto" id="oculto" value="1" />
						</td>
					</tr>
				</table>
				<div class="subpantallap" style="height:65%; width:99.7%;">
					<?php
					if ($_POST['oculto']) {
						try {
							$report = new PropertyTax()->generateExogenaReport((int) $_POST['vigencias']);
						} catch (\AMS\ApiException $e) {
							error_log('AMS generateExogenaReport failed in teso-exogena1476.php: ' . $e->getMessage() . ' (status ' . $e->statusCode . ')');
							echo '<div class="ams-embed-error">No se pudo generar el reporte. Por favor intenta nuevamente en unos minutos.</div>';
							$report = [];
						}
						$request = array_map(fn($r) => [
							'documento' => $r['owner_identification_number'],
							'direccion' => $r['address'],
							'valor_avaluo' => $r['appraisal_value'],
							'predio_tipo_id' => $r['property_type_id'],
							'predio_estrato_id' => $r['stratum'],
							'codigo_catastro' => $r['cadastral_code'],
							'tasa_por_mil' => $r['rate_per_mille'],
							'total' => $r['owner_count'],
							'matricula_inmobiliaria' => $r['registration_number'],
							'destino_economico' => $r['economic_destination_code'],
						], $report);

						$total = count(is_array($request ?? null) ? $request : []);


						/* $res=mysqli_query($linkbd, $sqlr); */
						$talbus = $total;
						echo "
						<table class='inicio'>
            				<tr><td class='titulos' colspan='23'>:: Lista de Tareas Asignadas</td></tr>
							<tr><td colspan='25'>Tareas Encontrados: $_POST[numtop]</td></tr>
							<tr>
								<td class='titulos2'>Tipo de Responsable</td>
								<td class='titulos2'>Tipo de Documento</td>
								<td class='titulos2'>N&uacute;mero de Identificaci&oacute;n</td>
								<td class='titulos2'>Primer Apellido</td>
								<td class='titulos2'>Segundo Apellido </td>
								<td class='titulos2'>Primer Nombre</td>
								<td class='titulos2'>Otros nombres</td>
								<td class='titulos2'>Raz&oacute;n Social</td>
								<td class='titulos2'>Direcci&oacute;n de Notificaci&oacute;n</td>
								<td class='titulos2'>Departamento de Notificaci&oacute;n</td>
								<td class='titulos2'>Municipio de Notificaci&oacute;n</td>
								<td class='titulos2'>Direcci&oacute;n del Predio</td>
								<td class='titulos2'>Departamento del Predio</td>
								<td class='titulos2'>Municipio del Predio</td>
								<td class='titulos2'>Valor del Aval&uacute;o Catastral</td>
								<td class='titulos2'>Valor Autoeval&uacute;o Predio</td>
								<td class='titulos2'>Valor Impuesto a Cargo</td>
								<td class='titulos2'>N&uacute;mero Predial Nacional</td>
								<td class='titulos2'>N&uacute;mero de C&eacute;dula Catastral</td>
								<td class='titulos2'>N&uacute;mero de Matr&iacute;cula Inmobiliaria</td>
								<td class='titulos2'>N&uacute;mero del Chip</td>
								<td class='titulos2'>Ubicaci&oacute;n del Predio</td>
								<td class='titulos2'>Destino economico</td>
								<td class='titulos2'>N&uacute;mero de Propietarios</td>
                                <td class='titulos2'>Participaci&oacute;n</td>
							</tr>";
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($i = 0; $i < $total; $i++) {

							$sqlrt = "SELECT tipodoc,apellido1,apellido2,nombre1,nombre2,razonsocial,direccion,depto,mnpio FROM terceros WHERE cedulanit='" . $request[$i]['documento'] . "'";
							$rest = mysqli_query($linkbd, $sqlrt);
							$rowt = ($rest ? mysqli_fetch_row($rest) : null);
							$sqlrf = "SELECT depto,mnpio FROM configbasica ";
							$resf = mysqli_query($linkbd, $sqlrf);
							$rowf = ($resf ? mysqli_fetch_row($resf) : null);
							/* $sqlrtp="SELECT tasapredial FROM tesoliquidapredial WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$request[$i][codigo_catastro]'";
							$restp=mysqli_query($linkbd, $sqlrtp);
							$rowtp = ($restp ? mysqli_fetch_row($restp) : null);
							if($rowtp[0] == '')
							{
								$sqlrtp12="SELECT tasa FROM tesoprediosavaluos WHERE vigencia='$_POST[vigencias]' AND codigocatastral='$row[5]' ";
								$restp12=mysqli_query($linkbd, $sqlrtp12);
								$rowtp = ($restp12 ? mysqli_fetch_row($restp12) : null);
							} */
							$valimp = $request[$i]['valor_avaluo'] * ($request[$i]['tasa_por_mil'] / 1000);
							$tipre = $request[$i]['predio_tipo_id'];
							/* if ("$row[3]"=="urbano"){$tipre=2;}
							if ("$row[3]"=="rural"){$tipre=1;} */

							/* $sqlrPredialAnt = "SELECT cod_viejo FROM tesopredioscodcatastralnuevo WHERE cod_nuevo = '" . $request[$i]['codigo_catastro'] . "'";
							$resPredialAnt = mysqli_query($linkbd, $sqlrPredialAnt);
							$rowPredialAnt = ($resPredialAnt ? mysqli_fetch_row($resPredialAnt) : null); */

							$npm = $rowf[0] . "" . $rowf[1] . "" . $request[$i]['codigo_catastro'];
							//$matriculoInmo = $rowf[0] . "" . $rowf[1] . "" . $rowPredialAnt[0];

                            $destinos_admitidos = ['A','B','C','D','E','F','G','H','I','J','K'];

                            //buscar destino dentro de los admitidos, si no se encuentra asignar el valor 'K'
                            $destino = in_array($request[$i]['destino_economico'], $destinos_admitidos) ? $request[$i]['destino_economico'] : 'K';

                            $porcentaje_participacion = round(100 / $request[$i]['total'], 2);

							echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
			onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase;'>
								<td>1</td>
								<td>$rowt[0]</td>
								<td>" . $request[$i]['documento'] . "</td>
								<td>$rowt[1]</td>
								<td>$rowt[2]</td>
								<td>$rowt[3]</td>
								<td>$rowt[4]</td>
								<td>$rowt[5]</td>
								<td>" . $request[$i]['direccion'] . "</td>
								<td>$rowf[0]</td>
								<td>$rowf[1]</td>
								<td>$row[1]</td>
								<td>$rowf[0]</td>
								<td>$rowf[1]</td>
								<td>" . $request[$i]['valor_avaluo'] . "</td>
								<td>0</td>
								<td>$valimp</td>
								<td>$npm</td>
								<td>" . $request[$i]['codigo_catastro'] . "</td>
								<td>" . $request[$i]['matricula_inmobiliaria'] . "</td>
								<td>0</td>
								<td>$tipre</td>
								<td>" . $destino . "</td>
								<td>" . $request[$i]['total'] . "</td>
                                <td>" . $porcentaje_participacion . "</td>
							</tr>
							";
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
					}

					?>
				</div>
			</form>
</body>

</html>