<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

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
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function crearexcel() {
			document.form2.action = "teso-buscapagoterceros-vigante-excel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function verUltimaPos(idcta, filas, filtro) {
			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == "")) {
				numpag = 0;
			}
			if ((limreg == 0) || (limreg == "")) {
				limreg = 10;
			}
			numpag++;
			location.href = "cont-editarplancuenta.php?idtipocom=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}

		function numsig() {
			document.getElementById('nummul').value = parseInt(document.getElementById('nummul').value) + 1;
			document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}

		function numant() {
			document.getElementById('nummul').value = parseInt(document.getElementById('nummul').value) - 1;
			document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}

		function saltopag(pag) {
			document.getElementById('nummul').value = parseInt(pag) - 1;
			document.getElementById('numpos').value = parseInt(document.getElementById('numres').value) * parseInt(document.getElementById('nummul').value);
			document.getElementById('oculto').value = 1;
			document.form2.submit();
		}
	</script>

	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
		//************* genera reporte ************
		//***************************************
		function eliminar(idr) {
			if (confirm("Esta Seguro de anular el egreso no presupuestal " + idr)) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form2.fecha.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfconsignaciones.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function verUltimaPos(idcta) {
			location.href = "teso-editapagotercerosvigant.php?idpago=" + idcta;
		}
	</script>
	<?php
	$gidcta = $_GET['idpago'];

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
			<button type="button" onclick="location.href='teso-pagoterceros-vigant.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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

	<form name="form2" method="post" action="teso-buscapagoterceros-vigant.php">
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

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="16">:. Buscar Pago Terceros Vigencias Anteriores</td>
				<td width="70" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:4cm;">No de pago: </td>
				<td style="width:15%;"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:98%;" /></td>
				<td class="saludo1" style="width:4cm;">Concepto de pago: </td>
				<td style="width:15%;"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:98%;" /></td>
				<td class="tamano01" style="width:2cm;">Fecha inicial: </td>
				<td><input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo @$_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%;height:30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
				<td class="tamano01" style="width:2cm;">Fecha final: </td>
				<td><input type="search" name="fechafin" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo @$_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%;height:30px;" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
				<td><input type="button" name="bboton" onClick="buscarbotonfiltro();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
			</tr>
		</table>

		<input id="oculto" name="oculto" type="hidden" value="1">
		<input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
		<input type="hidden" name="fecham1" id="fecham1" value="<?php echo $_POST['fecham1']; ?>" />
		<input type="hidden" name="fecham2" id="fecham2" value="<?php echo $_POST['fecham2']; ?>" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />

		<div class="subpantallap" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == 2) {
				$sqlr = "select * from tesopagotercerosvigant where id_pago	=$_POST[var1]";
				$resp = mysqli_query($linkbd, $sqlr);
				$row = ($resp ? mysqli_fetch_row($resp) : null);
				//********Comprobante contable en 000000000000

				mysqli_query($linkbd, $sqlr);
				/* $sqlr="update comprobante_det set valdebito=0,valcredito=0 where id_comp='15 $row[0]'";
						mysqli_query($linkbd, $sqlr); */

				$sqlr = "update comprobante_cab set estado='0' where tipo_comp='15' and numerotipo=$row[0]";
				mysqli_query($linkbd, $sqlr);

				//******** RECIBO DE CAJA ANULAR 'N'	 
				$sqlr = "update tesopagotercerosvigant set estado='N' where id_pago=$row[0]";
				mysqli_query($linkbd, $sqlr);
			}
			?>

			<?php
			$oculto = $_POST['oculto'];


			$crit1 = " ";
			$crit2 = " ";

			if ($_POST['numero'] != "") {
				$crit1 = " AND tesopagotercerosvigant.id_pago LIKE '" . $_POST['numero'] . "' ";
			}

			if ($_POST['nombre'] != "") {
				$crit2 = " AND tesopagotercerosvigant.concepto LIKE '" . $_POST['nombre'] . "' ";
			}

			if ($_POST['fechaini'] != '') {
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
				$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
				if ($_POST['fechafin'] != '') {
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
					$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
					$crit3 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
				} else {
					$fechaf = date("Y-m-d");
					$crit3 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
				}
			}

			//sacar el consecutivo 
			//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
			$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE tesopagotercerosvigant.id_pago>-1 " . $crit1 . $crit2 . $crit3 . " ORDER BY tesopagotercerosvigant.id_pago DESC";

			// echo "<div><div>sqlr:".$sqlr."</div></div>";
			$resp = mysqli_query($linkbd, $sqlr);
			$ntr = ($resp ? mysqli_num_rows($resp) : 0);

			$_POST['numtop'] = $ntr;

			$nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

			$cond2 = "";

			if ($_POST['numres'] != "-1") {
				$cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
			}

			$sqlr = "SELECT * FROM tesopagotercerosvigant WHERE tesopagotercerosvigant.id_pago>-1 " . $crit1 . $crit2 . $crit3 . " ORDER BY tesopagotercerosvigant.id_pago DESC $cond2";
			$resp = mysqli_query($linkbd, $sqlr);

			$numcontrol = $_POST['nummul'] + 1;

			if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
				$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
				$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
			} else {
				$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsig()'>";
				$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltopag(\"$nuncilumnas\")'>";
			}
			if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
				$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
				$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
			} else {
				$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numant();'>";
				$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltopag(\"1\")'>";
			}


			$con = 1;

			echo "
					<table class='inicio' align='center' >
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
						<td colspan='2' id='RecEnc'>Recaudos Encontrados: $ntr2</td>
					</tr>
					<tr>
						<td class='titulos2'>Codigo</td>
						<td class='titulos2'>Concepto</td>
						<td class='titulos2'>Fecha</td>
						<td class='titulos2'>Beneficiario</td>
						<td class='titulos2'>Valor</td>
						<td class='titulos2'>Estado</td>
						<td class='titulos2' width='5%'><center>Anular</td>
						<td class='titulos2' width='5%'><center>Ver</td>
					</tr>";

			$iter = 'zebra1';
			$iter2 = 'zebra2';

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
					$ntr2 = $ntr1;

					echo "<script>document.getElementById('RecEnc').innerHTML = 'Recaudos encontrados: $ntr2'</script>";

					$nter = buscatercero($row[1]);
					if ($row[9] == 'S')
						$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";
					if ($row[9] == 'N')
						$imgsem = "src='imagenes/sema_rojoON.jpg' title='Inactivo'";
					if ($gidcta != "") {
						if ($gidcta == $row[0]) {
							$estilo = 'background-color:#FF9';
						} else {
							$estilo = "";
						}
					} else {
						$estilo = "";
					}

					$bloq = bloqueos($_SESSION['cedulausu'], $row[10]);
					if ($bloq == 0) {
						$row[9] = "N";
					}
					$idcta = "'" . $row[0] . "'";
					echo "
							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
									onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta)\" style='text-transform:uppercase; $estilo'>
								<td>$row[0]</td>
								<td>$row[7]</td>
								<td>$row[10]</td>
								<td>$nter</td>
								<td>" . number_format($row[5], 2) . "</td>
								<td style='text-align:center;'><img $imgsem style='width:18px'></td>";
					if ($row[9] == 'S')
						echo "<td ><a href='#'  onClick=eliminar($row[0])><center><img src='imagenes/anular.png'></center></a></td>";
					if ($row[9] == 'N')
						echo "<td></td>";
					echo "<td ><a href='teso-editapagotercerosvigant.php?idpago=$row[0]'><center><img src='imagenes/lupa02.png' style='width:18px'></center></a></td></tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
			?>
					<input type="hidden" name="code[]" id="code[]" value="<?php echo $row[0]; ?>" />
					<input type="hidden" name="cont[]" id="cont[]" value="<?php echo $row[7]; ?>" />
					<input type="hidden" name="fecha[]" id="fecha[]" value="<?php echo $row[10]; ?>" />
					<input type="hidden" name="ben[]" id="ben[]" value="<?php echo $nter; ?>" />
					<input type="hidden" name="num[]" id="num[]" value="<?php echo number_format($row[5], 2); ?>" />

			<?php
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
					echo "<a href='#' onClick='saltopag(\"$numx\")'; style='color:#24D915'> $numx </a>";
				} else {
					echo "<a href='#' onClick='saltopag(\"$numx\")'; style='color:#000000'> $numx </a>";
				}
			}
			echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
			?>

		</div>
	</form>
</body>

</html>