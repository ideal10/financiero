<?php
/**
 * RETIRED: the identification search now lives at
 * tesoreria/recaudos/identificar/buscar
 * (app/Http/Controllers/Tesoreria/Recaudos/IdentificarRecaudoController.php,
 * Modules\Tesoreria\RecaudoPorClasificar\Identificacion), which does the same
 * and annuls from the list. This page only forwards old links and bookmarks
 * there, keeping ?idcta= (the identification the search highlighted) as
 * ?recibo=; the code below is kept only as a record.
 */
$highlighted = (int) ($_GET['idcta'] ?? 0);
header('Location: tesoreria/recaudos/identificar/buscar'.($highlighted > 0 ? '?recibo='.$highlighted : ''));
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
$_POST['oculto'] = "2";
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8">
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		function buscar() {
			document.form2.submit();
		}

		function verUltimaPos(idcta) {
			location.href = "teso-editaidentificar.php?idrecaudo=" + idcta + "#";
		}

		function buscarbotonfiltro() {
			if ((document.form2.fechaini.value != "" && document.form2.fechafin.value == "") || (document.form2.fechaini.value == "" && document.form2.fechafin.value != "")) {
				alert("Falta digitar fecha");
			} else {
				document.getElementById('numpos').value = 0;
				document.getElementById('nummul').value = 0;
				document.form2.submit();
			}

		}

		function cambionumero() {
			document.getElementById('numres').value = document.getElementById('renumres').value;
			document.getElementById('nummul').value = 0;
			document.getElementById('numpos').value = 0;
			document.getElementById('oculto').value = 2;
			document.form2.submit();
		}

		function crearexcel() {
			document.form2.action = "teso-ingresosidentificarexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function anular(idr, idcomp, fechaAnular) {
			Swal.fire({
				icon: 'question',
				title: '¿Seguro que quiere anular el recaudo por identificar?',
				showDenyButton: true,
				confirmButtonText: 'Anular',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.var1.value = idr;
						document.form2.var2.value = idcomp;
						document.form2.var3.value = fechaAnular;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se anulo el recudo',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)
		}
	</script>
	<?php
	if (isset($_GET['fini']) && isset($_GET['ffin'])) {
		if (!empty($_GET['fini']) && !empty($_GET['ffin'])) {
			$_POST['fecha'] = $_GET['fini'];
			$_POST['fecha2'] = $_GET['ffin'];
		}
	}
	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fech1);
	preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fech2);
	$f1 = $fech1[2] . "-" . $fech1[1] . "-" . $fech1[0];
	$f2 = $fech2[2] . "-" . $fech2[1] . "-" . $fech2[0];

	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-identificar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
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
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="teso-buscaidentificar.php">
		<div class="loading" id="divcarga"><span>Cargando...</span></div>
		<input type="hidden" name="oculto" id="oculto" value='1'>
		<?php
		if ($_GET['numpag'] != "") {
			$oculto = $_POST['oculto'];
			if (\App\LegacyNumber::of($oculto) != 2) {
				$_POST['numres'] = $_GET['limreg'];
				$_POST['numpos'] = \App\LegacyNumber::of($_GET['limreg']) * (\App\LegacyNumber::of($_GET['numpag']) - 1);
				$_POST['nummul'] = \App\LegacyNumber::of($_GET['numpag']) - 1;
			}
		} else {
			if ($_POST['nummul'] == "") {
				$_POST['numres'] = 10;
				$_POST['numpos'] = 0;
				$_POST['nummul'] = 0;
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="16">:. Buscar Comprobantes Identificados</td>
				<td width="70" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:4cm;">Numero ingreso:</td>
				<td colspan="4"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%;" /></td>
				<td class="tamano01" style="width:4cm;">Concepto de ingreso:</td>
				<td colspan="4"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;" /></td>
				<td class="tamano01">Fecha inicial: </td>
				<td style="width:10%;"><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onchange="" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
				<td class="tamano01">Fecha final: </td>
				<td style="width:10%;"><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
				<td style="padding-bottom:1px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
			</tr>
		</table>
		<input type="hidden" name="var1" id="var1" value=<?php echo $_POST['var1']; ?>>
		<input type="hidden" name="var2" id="var2" value=<?php echo $_POST['var2']; ?>>
		<input type="hidden" name="var3" id="var3" value=<?php echo $_POST['var3']; ?>>
		<input type="hidden" name="fecham1" id="fecham1" value="<?php echo $_POST['fecham1']; ?>" />
		<input type="hidden" name="fecham2" id="fecham2" value="<?php echo $_POST['fecham2']; ?>" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

		<div class="subpantallap" style="overflow-x:hidden">
			<?php
			$oculto = $_POST['oculto'];

			if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
				if ($_POST['var1'] != '') {
					$bloq = bloqueos($_SESSION['cedulausu'], $_POST['var3']);
					if ($bloq >= 1) {
						/* The voucher (type 35) is annulled through VoucherStore, header and lines, in one transaction with the identification. */
						$linkbd->begin_transaction();
						$resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::annulForUser(new \Modules\Contabilidad\Comprobante\ComprobanteKey(35, (int) $_POST['var1']), $linkbd, (string) $_SESSION['cedulausu']);
						if (!$resultado['status']) {
							$linkbd->rollback();
							echo "<script>Swal.fire({icon: 'error', title: 'Error', text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ", confirmButtonText: 'Continuar', confirmButtonColor: '#FF121A'});</script>";
						} else {
							$sqlr = "UPDATE tesoidentificar SET estado='N' WHERE id = '" . $_POST['var1'] . "'";
							mysqli_query($linkbd, $sqlr);
							$sqlr = "UPDATE tesosinidentificar SET estado='S' WHERE id_recaudo = '" . $_POST['var2'] . "'";
							mysqli_query($linkbd, $sqlr);
							$linkbd->commit();
						}
					} else {
						echo "<script>
									Swal.fire({
										icon: 'warning',
										title: 'No tiene permisos para anular este documento.',
										confirmButtonText: 'Continuar',
										confirmButtonColor: '#FF121A',
										timer: 3000
									});
								</script>";
					}
					echo "
								<script>
									document.form2.var1.value = '';
									document.form2.var2.value = '';
									document.form2.var3.value = '';
								</script>";
				}
				$oculto = $_POST['oculto'];

				$crit1 = " ";
				$crit2 = " ";
				$crit3 = " ";

				if ($_POST['numero'] != "") {
					$crit1 = " AND tesoidentificar.id  LIKE '" . $_POST['numero'] . "' ";
				}

				if ($_POST['nombre'] != "") {
					$crit2 = " AND tesoidentificar.concepto LIKE '" . $_POST['nombre'] . "'  ";
				}
				if (@$_POST['fechaini'] != '') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
					$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
					if (@$_POST['fechafin'] != '') {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
						$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
						$crit3 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
					} else {
						$fechaf = date("Y-m-d");
						$crit3 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
					}
				}
				$sqlr = "SELECT * FROM tesoidentificar WHERE tesoidentificar.id>-1 " . $crit1 . $crit2 . $crit3 . " GROUP BY tesoidentificar.id ORDER BY tesoidentificar.id DESC";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);

				$_POST['numtop'] = $ntr;

				$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));

				$cond2 = "";

				if ($_POST['numres'] != "-1") {
					$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
				}

				$sqlr = "SELECT * FROM tesoidentificar WHERE tesoidentificar.id>-1 " . $crit1 . $crit2 . $crit3 . " GROUP BY tesoidentificar.id ORDER BY tesoidentificar.id DESC $cond2";
				$resp = mysqli_query($linkbd, $sqlr);

				$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;

				if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
				} else {
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if ((\App\LegacyNumber::of($_POST['numpos']) == 0) || ($_POST['numres'] == "-1")) {
					$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
					$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
				} else {
					$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
					$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
				}

				$con = 1;

				echo
				"<table class='inicio' align='center' >
								<tr>
									<td colspan='7' class='titulos'>.: Resultados Busqueda:</td>
									<td class='submenu'>
									<select name='renumres' id='renumres' onChange='cambionumero();' style='width:100%'>
										<option value='10'";
				if ($_POST['renumres'] == '10') {
					echo 'selected';
				}
				echo ">10</option>
										<option value='20'";
				if ($_POST['renumres'] == '20') {
					echo 'selected';
				}
				echo ">20</option>
										<option value='30'";
				if ($_POST['renumres'] == '30') {
					echo 'selected';
				}
				echo ">30</option>
										<option value='50'";
				if ($_POST['renumres'] == '50') {
					echo 'selected';
				}
				echo ">50</option>
										<option value='100'";
				if ($_POST['renumres'] == '100') {
					echo 'selected';
				}
				echo ">100</option>
										<option value='-1'";
				if ($_POST['renumres'] == '-1') {
					echo 'selected';
				}
				echo ">Todos</option>
									</select>
								</td>
								</tr>
								<tr>
									<td colspan='2' id='RecEnc'>Ingresos encontrados: $ntr2</td>
								</tr>
								<tr class='titulos2'>
									<td width='5%' >Codigo</td>
									<td >Nombre</td>
									<td >Fecha</td>
									<td >Contribuyente</td>
									<td >Valor</td>
									<td >Estado</td>
									<td >Anular</td>
									<td  width='5%'><center>Ver</td>
								</tr>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				$filas = 1;
				if ($_POST['fechaini'] == '' && $_POST['fechafin'] == '' && $_POST['numero'] == '' && $_POST['nombre'] == '') {
					echo "
									<table class='inicio'>
										<tr>
											<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Utilice el filtro de busqueda</td>
										</tr>
									</table>";
					$nuncilumnas = 0;
				} elseif (($resp ? mysqli_num_rows($resp) : 0) == 0 || ($resp ? mysqli_num_rows($resp) : 0) == '0') {
					echo "
									<table class='inicio'>
										<tr>
											<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
										</tr>
									</table>";
				} else {
					while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
						$ntr2 = $ntr;
						echo "<script>document.getElementById('RecEnc').innerHTML = 'Ingresos encontrados: $ntr2'</script>";
						$nter = buscatercero($row[7]);
						if ($row[10] == 'S') {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						}
						if ($row[10] == 'N') {
							$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
						}
						if ($row[10] == 'R') {
							$imgsem = "src='imagenes/reversado.png' title='Inactivo'";
						} else {
							$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
						}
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
										<input type='hidden' name='codigoE[]' value='" . $row[0] . "'>
										<input type='hidden' name='nombreE[]' value='" . $row[6] . "'>
										<input type='hidden' name='fechaE[]' value='" . $row[2] . "'>
										<input type='hidden' name='nomContribuyenteE[]' value='" . $nter . "'>
										<input type='hidden' name='valorE[]' value='" . number_format((float) ($row[9] ?? 0), 2) . "'>
										";
						if ($row[10] == 'S') {
							echo "
											<input type='hidden' name='estadoE[]' value='ACTIVO'>";
							$clase = 'garbageX';
							$titulo = 'Anular';
						}
						if ($row[10] == 'N') {
							echo "
											<input type='hidden' name='estadoE[]' value='INACTIVO'>";
							$clase = 'garbageY';
							$titulo = 'Ya esta Anulado';
						}
						if ($row[10] == 'R') {
							echo "
											<input type='hidden' name='estadoE[]' value='INACTIVO'>";
							$clase = 'garbageY';
							$titulo = 'Esta Reversado';
						}

						$opcionAnular = '';
						$bloq = bloqueos($_SESSION['cedulausu'], $row[2]);
						if ($bloq >= 1 && $row[10] == 'S') {
							$opcionAnular = "onclick=\"anular('" . $row[0] . "','" . $row[1] . "','" . $row[2] . "')\"";
						} elseif ($row[10] != 'N') {
							$clase = "";
						}
						echo "
										<tr class='$iter' onDblClick=\"verUltimaPos($row[0])\" style='text-transform:uppercase; $estilo' >
											<td>$row[0]</td>
											<td>$row[6]</td>
											<td>$row[2]</td>
											<td>$nter</td>
											<td>" . number_format((float) ($row[9] ?? 0), 2) . "</td>
											<td style='text-align:center;'><img $imgsem style='width:18px' ></td>
											<td style='font: 110% sans-serif; display: flex; justify-content: center;' $opcionAnular><div class='$clase' title='$titulo'></td>
											<td><a href='teso-editaidentificar.php?idrecaudo=$row[0]'><center><img src='imagenes/lupa02.png' style='width:18px;'></center></a></td>
										</tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
						$filas++;
					}
				}
				echo "</table>
								<table class='inicio'>
									<tr>
										<td style='text-align:center;'>
											<a href='#'>$imagensback</a>&nbsp;
											<a href='#'>$imagenback</a>&nbsp;&nbsp;";
				if ($nuncilumnas <= 9) {
					$numfin = $nuncilumnas;
				} else {
					$numfin = 9;
				}
				for ($xx = 1; $xx <= $numfin; $xx++) {
					if ($numcontrol <= 9) {
						$numx = $xx;
					} else {
						$numx = $xx + ($numcontrol - 9);
					}
					if ($numcontrol == $numx) {
						echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
					} else {
						echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
					}
				}
				echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
														&nbsp;<a href='#'>$imagensforward</a>
										</td>
									</tr>
								</table>";
				echo "</table><script>document.getElementById('divcarga').style.display='none';</script>";
			}
			?>
		</div>
	</form>
	</div>
	</div>
</body>

</html>