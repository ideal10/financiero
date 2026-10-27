<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) { session_start(); }
date_default_timezone_set("America/Bogota");
ini_set('max_execution_time', 3600);
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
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
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "teso-anulasinrecibocajaver.php?idrecibo=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}
	</script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function eliminar(idr, fechaAnular) {
			Swal.fire({
				icon: 'question',
				title: '¿Seguro que quiere anular el ingreso interno?',
				showDenyButton: true,
				confirmButtonText: 'Anular',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.oculto.value = 2;
						document.form2.var1.value = idr;
						document.form2.var2.value = fechaAnular;
						document.form2.submit();
					} else if (result.isDenied) {
						Swal.fire({
							icon: 'info',
							title: 'No se anulo el ingreso',
							confirmButtonText: 'Continuar',
							confirmButtonColor: '#FF121A',
							timer: 2500
						});
					}
				}
			)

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

		function crearexcel() {
			document.form2.action = "teso-ingresosinternosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php
	if (isset($_GET['fini']) && isset($_GET['ffin'])) {
		if (!empty($_GET['fini']) && !empty($_GET['ffin'])) {
			$_POST['fecha'] = $_GET['fini'];
			$_POST['fecha2'] = $_GET['ffin'];
		}
	}
	$fech1 = explode("/", $_POST['fechaini']);
	$fech2 = explode("/", $_POST['fechafin']);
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
			<button type="button" onclick="location.href='teso-sinrecibocaja.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
	if ($_GET['numpag'] != "") {
		$oculto = $_POST['oculto'];
		if ($oculto != 2) {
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

	<form name="form2" method="post" action="teso-anulasinrecibocaja.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="16">:. Anular Ingresos Propios</td>
				<td width="70" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="tamano01" style="width:3.6cm;">Numero recibo:</td>
				<td colspan="4"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%;" /></td>
				<td class="tamano01" style="width:3.6cm;">Concepto:</td>
				<td colspan="4"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;" /></td>
				<td class="tamano01">Fecha inicial: </td>
				<td style="width:10%;"><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onchange="" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
				<td class="tamano01">Fecha final: </td>
				<td style="width:10%;"><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onchange="" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
				<td style="padding-bottom:1px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
			</tr>
		</table>

		<input type="hidden" name="fecham1" id="fecham1" value="<?php echo $_POST['fecham1']; ?>" />
		<input type="hidden" name="fecham2" id="fecham2" value="<?php echo $_POST['fecham2']; ?>" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<input name="oculto" id="oculto" type="hidden" value="1">
		<input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
		<input name="var2" type="hidden" value=<?php echo $_POST['var2']; ?>>

		<div class="subpantallap" style="height:68.5%; width:99.6%; " id="divdet">
			<?php
			$oculto = $_POST['oculto'];

			if ($_POST['oculto'] == 2 && $_POST['var1'] != '') {
				$bloq = bloqueos($_SESSION['cedulausu'], $_POST['var2']);
				if ($bloq >= 1) {
					$sqlr = "select * from tesosinreciboscaja where id_recibos=$_POST[var1]";
					$resp = mysqli_query($linkbd, $sqlr);
					$row = ($resp ? mysqli_fetch_row($resp) : null);
					//********Comprobante contable en 000000000000
					$sqlr = "update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='25' and numerotipo=$row[0]";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "update comprobante_det set vald0,valcr,ebitoedito=0 where id_comp='25 $row[0]'";
					mysqli_query($linkbd, $sqlr);
					if ($row[10] == '3') {
						$sqlr = "update tesosinrecaudos set estado='S' where id_recaudo=$row[4]";
						mysqli_query($linkbd, $sqlr);
					}
					//******** RECIBO DE CAJA ANULAR 'N'	 
					$sqlr = "update tesosinreciboscaja set estado='N' where id_recibos=$row[0]";
					mysqli_query($linkbd, $sqlr);
					$sqlr = "update pptocomprobante_cab set estado='0' where  tipo_comp='18' and numerotipo=$row[0]";
					mysqli_query($linkbd, $sqlr);
					/* $sqlr="select * from pptosinrecibocajappto where idrecibo=$row[0]";
							$resp=mysqli_query($linkbd,$sqlr);
							while($r=($resp ? mysqli_fetch_row($resp) : null)){
								$sqlr="update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
								mysqli_query($linkbd,$sqlr);
							}	 */
					$sqlr = "delete from pptosinrecibocajappto where idrecibo=$row[0]";
					$resp = mysqli_query($linkbd, $sqlr);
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
				echo "<script>document.form2.oculto.value = ''</script>";
				echo "<script>document.form2.var1.value = ''</script>";
				echo "<script>document.form2.var2.value = ''</script>";
			}
			?>

			<?php
			$oculto = $_POST['oculto'];

			$crit1 = " ";
			$crit2 = " ";

			if ($_POST['numero'] != "") {
				$crit1 = " AND tesosinreciboscaja.id_recibos LIKE '" . $_POST['numero'] . "' ";
			}

			if ($_POST['nombre'] != "") {
				$crit2 = " AND tesosinrecaudos.concepto LIKE '" . $_POST['nombre'] . "'  ";
			}

			$sqlr = "SELECT * FROM tesosinreciboscaja, tesosinrecaudos WHERE tesosinrecaudos.id_recaudo = tesosinreciboscaja.id_recaudo " . $crit1 . $crit2 . " ORDER BY tesosinreciboscaja.id_recibos DESC";
			if (isset($_POST['fechaini']) && isset($_POST['fechafin'])) {
				if (!empty($_POST['fechaini']) && !empty($_POST['fechafin'])) {
					$sqlr = "SELECT * FROM tesosinreciboscaja, tesosinrecaudos WHERE tesosinrecaudos.id_recaudo = tesosinreciboscaja.id_recaudo " . $crit1 . $crit2 . " AND tesosinreciboscaja.fecha BETWEEN '$f1' AND '$f2' ORDER BY tesosinreciboscaja.id_recibos DESC";
				}
			}

			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);

			$_POST['numtop'] = $ntr;

			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

			$cond2 = "";

			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}

			$sqlr = "SELECT * FROM tesosinreciboscaja, tesosinrecaudos WHERE tesosinrecaudos.id_recaudo = tesosinreciboscaja.id_recaudo " . $crit1 . $crit2 . " ORDER BY tesosinreciboscaja.id_recibos DESC $cond2";
			if (isset($_POST['fechaini']) && isset($_POST['fechafin'])) {
				if (!empty($_POST['fechaini']) && !empty($_POST['fechafin'])) {
					$sqlr = "SELECT * FROM tesosinreciboscaja, tesosinrecaudos WHERE tesosinrecaudos.id_recaudo = tesosinreciboscaja.id_recaudo " . $crit1 . $crit2 . " AND tesosinreciboscaja.fecha BETWEEN '$f1' AND '$f2' ORDER BY tesosinreciboscaja.id_recibos DESC $cond2";
				}
			}

			$resp = mysqli_query($linkbd, $sqlr);

			$con = 1;

			$numcontrol = $_POST['nummul'] + 1;
			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
			}
			if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
			}

			$con = 1;
			echo "<table class='inicio' align='center' >
						<tr>
							<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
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
							<td colspan='8' id='RecEnc'>Recibos de caja encontrados: $ntr2</td>
						</tr>
						<tr>
							<td width='150' class='titulos2'>No Recibo</td>
							<td class='titulos2'>Concepto</td>
							<td class='titulos2'>Fecha</td>
							<td class='titulos2'>Contribuyente</td>
							<td class='titulos2'>Valor</td>
							<td class='titulos2'>No Liquid.</td>
							<td class='titulos2'>Tipo</td>
							<td class='titulos2'>ESTADO</td>
							<td class='titulos2' width='5%'><center>Anular</td>
						</tr>";
			$iter = 'saludo1a';
			$iter2 = 'saludo2';
			$filas = 1;
			$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];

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

					echo "<script>document.getElementById('RecEnc').innerHTML = 'Recibos de caja encontrados: $ntr2'</script>";

					$sqlr1 = "select * from tesosinrecaudos where id_recaudo='" . $row[4] . "'";
					$resp1 = mysqli_query($linkbd, $sqlr1);
					$rowt = ($resp1 ? mysqli_fetch_row($resp1) : null);
					//echo $sqlr1."<br>";
					//echo $rowt[4];

					$ntercero = buscatercero($rowt[4]);
					//$ntercero=buscatercero($row[15]);
					if ($row[9] == "S") {
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
					} else {
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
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
								<input type='hidden' name='nreciboE[]' value='" . $row[0] . "'>
								<input type='hidden' name='conceptoE[]' value='" . $rowt[6] . "'>
								<input type='hidden' name='fechaE[]' value='" . $row[2] . "'>
								<input type='hidden' name='nomContribuyenteE[]' value='" . $row[15], " - ", $ntercero . "'>
								<input type='hidden' name='valorE[]' value='" . number_format($row[8], 2) . "'>
								<input type='hidden' name='nliquiE[]' value='" . $row[4] . "'>
								<input type='hidden' name='tipoE[]' value='" . $tipos[$row[10] - 1] . "'>
								";

					if ($row[9] == 'S') {
						echo "
									<input type='hidden' name='estadoE[]' value='ACTIVO'>";
					}
					if ($row[9] == 'N') {
						echo "
									<input type='hidden' name='estadoE[]' value='ANULADO'>";
					}
					if ($row[9] == 'P') {
						echo "
									<input type='hidden' name='estadoE[]' value='PAGO'>";
					}

					echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
							onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase; $estilo' >
									<td>$row[0]</td>
									<td>$rowt[6]</td>
									<td>$row[2]</td>
									<td>$ntercero</td>
									<td>" . number_format($row[8], 2) . "</td>
									<td>$row[4]</td>
									<td>" . $tipos[$row[10] - 1] . "</td>
									<td style='text-align:center;'><img $imgsem style='width:18px'></td>";
					if ($row[9] == 'S')
						echo "<td style='text-align:center;'>
											<a href='#' onclick=\"eliminar('" . $row[0] . "', '" . $row[2] . "')\"><img src='imagenes/anular.png'></a>
										</td>";
					if ($row[9] == 'N')
						echo "<td></td>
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
			echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";

			?></div>
	</form>
</body>

</html>