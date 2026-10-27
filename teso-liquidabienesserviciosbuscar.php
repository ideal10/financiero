<?php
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
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		function verUltimaPos(idcta) {
			location.href = "teso-liquidabienesserviciosver.php?idrecaudo=" + idcta;
		}

		function eliminar(idr) {
			Swal.fire({
				icon: 'question',
				title: '¿Esta Seguro de Anular?',
				showDenyButton: true,
				confirmButtonText: 'Anular',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.anular.value = idr;
						document.form2.oculto.value = '3';
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se Anulo',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)
		}

		function buscarbotonfiltro() {
			if ((document.form2.fechaini.value != "" && document.form2.fechafin.value != "")) {
				document.form2.oculto.value = '3';
				document.form2.submit();
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Falta digitar fecha',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}
	</script>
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
			<button type="button" onClick="location.href='teso-liquidabienesservicios.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="teso-liquidabienesserviciosbuscar.php">
		<div class="loading" id="divcarga"><span>Cargando...</span></div>
		<?php
		if ($_POST['oculto'] != '') {
			echo "<script>document.getElementById('divcarga').style.display='none';</script>";
		}
		if ($_POST['oculto'] == '') {
			$_POST['fechaini'] = date("01/m/Y");
			$_POST['fechafin'] = date("d/m/Y");
		}
		?>
		<table class='tablamv3 ancho'>
			<thead>
				<tr>
					<th class="titulos" style='text-align:left;'>:. Buscar Recaudos </th>
					<th class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</th>
				</tr>
				<tr>
					<th style="width:2cm" class="tamano01">Código: </th>
					<th style="width:8%"><input type="text" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%" autocomplete="off"></th>
					<th style="width:2cm" class="tamano01">Concepto: </th>
					<th><input type="text" name="concepto" id="concepto" value="<?php echo $_POST['concepto']; ?>" style="width:100%" autocomplete="off"></th>
					<th class="tamano01" style="width:2cm">Fecha inicial: </th>
					<th style="width:10%"><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971545');"></th>
					<th class="tamano01" style="width:2cm">Fecha final: </th>
					<th style="width:10%;"><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:100%" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971546');"></th>
					<th style="padding-bottom:1px"><em class="botonflechaverde" onClick="buscarbotonfiltro();">Buscar</em></th>
					<th style="width:7%"></th>
				</tr>
				<input type="hidden" name="oculto" id="oculto" value="1" />
				<input type="hidden" name="anular" id="anular" value="<?php echo $_POST['anular']; ?>" />
				<?php
				$ntr = 0;
				if ($_POST['anular'] != '') {
					$sql = "UPDATE tesobienesservicios SET estado = 'N' WHERE id_recaudo = '" . $_POST['anular'] . "'";
					mysqli_query($linkbd, $sql);
					$sql = "UPDATE comprobante_cab SET estado = '0' WHERE tipo_comp = '41', numerotipo = '" . $_POST['anular'] . "'";
					mysqli_query($linkbd, $sql);
					echo "
							<script>
								document.form2.anular.value = '';
							</script";
				}
				if ($_POST['oculto'] == '3') {
					if ($_POST['numero'] != '') {
						$crit1 = "id_recaudo LIKE '" . $_POST['numero'] . "'";
					} else {
						$crit1 = "";
					}
					if ($_POST['concepto'] != '') {
						$crit2 = "concepto LIKE '" . $_POST['concepto'] . "'";
					} else {
						$crit2 = "";
					}
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
					$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
					if ($crit1 != '' || $crit2 != '') {
						$critm = "$crit1 $crit2";
					} else {
						$critm = "fecha BETWEEN '$fechai' AND '$fechaf'";
					}
					$sqlr = "SELECT * FROM tesobienesservicios WHERE $critm ORDER BY id_recaudo DESC";
					$resp = mysqli_query($linkbd, $sqlr);
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				}
				echo "
							<tr><th class='titulos' style='text-align:left;'>.: Resultados Busqueda: $ntr</th></tr>
							<tr>
								<th class='titulosnew00' style='width:6.2%;'>Codigo</th>
								<th class='titulosnew00' style='width:25.7%;'>Nombre</th>
								<th class='titulosnew00' style='width:9.9%;'>Fecha</th>
								<th class='titulosnew00' style='width:37.6%;'>Concepto</th>
								<th class='titulosnew00' style='width:7%;'>N° Recaudo</th>
								<th class='titulosnew00' style='width:5%;'>Estado</th>
								<th class='titulosnew00' >Anular</th>
							</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$filas = 1;
				?>
			</thead>
			<tbody style='height:54vh;'>
				<?php
				if ($ntr == 0) {
					echo "
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
							</tr>";
				} else {
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$nombreTercero = buscatercero($row[4]);
						$sqlrt = "SELECT id_recibos, estado FROM teso_ingreso_bienes_servicios WHERE id_recaudo = '$row[0]'";
						$resrt = mysqli_query($linkbd, $sqlrt);
						$rowrt = ($resrt ? mysqli_fetch_row($resrt) : null);
						if ($row[7] == 'S') {
							$estclass = 'luz_verde';
							$estdescr = 'Activa';
						} else {
							$estclass = 'luz_roja';
							$estdescr = 'Anulada';
						}
						if ($rowrt[0] != '' && $rowrt[1] == 'S') {
							$numrecaudo = $rowrt[0];
							$nomclass = 'garbageY';
							if ($rowrt[1] == 'S') {
								$nomtitle = 'Ya tiene recaudo';
								$nomfuncion = '';
							} else {
								if ($row[7] == 'S') {
									$nomclass = 'garbageX';
									$nomtitle = 'Anular Liquidación';
									$nomfuncion = "eliminar($row[0])";
								} else {
									$nomclass = 'garbageY';
									$nomtitle = 'Ya esta Anulada';
									$nomfuncion = '';
								}
							}
						} else {
							if ($rowrt[0] == '') {
								$numrecaudo = 0;
							} else {
								$numrecaudo = $rowrt[0];
							}
							if ($row[7] == 'S') {
								$nomclass = 'garbageX';
								$nomtitle = 'Anular Liquidación';
								$nomfuncion = "eliminar($row[0])";
							} else {
								$nomclass = 'garbageY';
								$nomtitle = 'Ya esta Anulada';
								$nomfuncion = '';
							}
						}

						echo "
								<tr class='$iter' onDblClick=\"verUltimaPos($row[0])\" style='text-transform:uppercase;'>
									<td style='width:6.3%;'>$row[0]</td>
									<td style='width:26%;text-align:left;'>$nombreTercero</td>
									<td style='width:10%;text-align:center;'>$row[2]</td>
									<td style='width:39%;text-align:left;'>$row[6]</td>
									<td style='width:7%;'>$numrecaudo</td>
									<td style='width:5%;'><div class='$estclass' title='$estdescr'></div></td>
									<td style='display: flex;justify-content: center;'><div class='$nomclass' title='$nomtitle' onClick='$nomfuncion'></div></td>
								</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
				}
				echo "<script>document.getElementById('divcarga').style.display='none';</script>";
				?>
			</tbody>
		</table>
	</form>
</body>

</html>