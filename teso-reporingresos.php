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
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}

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
				//document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
		//************* genera reporte ************
		//***************************************
		function eliminar(idr) {
			if (confirm("Esta Seguro de Eliminar el Recibo de Caja")) {
				document.form2.oculto.value = 2;
				document.form2.var1.value = idr;
				document.form2.submit();
			}
		}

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

		$(window).load(function() {
			$('#cargando').hide();
		});

		function excell() {
			document.form2.action = "teso-reporteingresosexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<script src="css/programas.js"></script>
	<script src="css/calendario.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='tesoreria/recaudos/recibos-caja/crear'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="var a=document.createElement('a');a.href='<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "-reporteingresos.csv", download: true)); ?>';a.download='<?php echo htmlspecialchars($_SESSION['usuario'] . "-reporteingresos.csv"); ?>';document.body.appendChild(a);a.click();a.remove()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="teso-reporingresos.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="6">:. Reporte de ingresos</td>
				<td width="70" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial:</td>
				<td><input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias"><input id="fc_1198971545" title="DD/MM/YYYY" onchange="" name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)"><a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a></td>
				<td class="saludo1">Fecha Final: </td>
				<td><input id="fc_1198971546" title="DD/MM/YYYY" name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="" onKeyDown="mascara(this,'/',patron,true)">
					<a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
					<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
					<input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
				</td>
			</tr>
		</table>
		<div class="subpantallap">
			<?php
			$oculto = $_POST['oculto'];


			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$listaRecibos = [];
				$listaNumero = [];
				$listaNombre = [];
				$listaConcepto = [];
				$listaFecha = [];
				$listaUsuario = [];
				$listaValor = [];
				$listaLiquidacion = [];
				$listaTipo = [];
				$listaEstado = [];

				function consultar_ingresos($cod, $v = 1, $tipo = '')
				{
					if ($v == 1) {

						switch ($tipo) {
							case '1':
								$tablaIngresos = 'tesoingresos_predial';
								break;
							case '2':
								$tablaIngresos = 'tesoingresos_ica';
								break;
							default:
								$tablaIngresos = 'tesoingresos';
								break;
						}

						$sqlr = "SELECT T2.codigo,T2.nombre FROM tesoreciboscaja_det T1 INNER JOIN $tablaIngresos T2 ON T1.ingreso=T2.codigo WHERE T1.id_recibos='$cod'";
					} else {
						$sqlr = "SELECT T2.codigo,T2.nombre FROM tesosinreciboscaja_det T1 INNER JOIN tesoingresos T2 ON T1.ingreso=T2.codigo WHERE T1.id_recibos='$cod'";
					}
					$data = view($sqlr);
					foreach ($data as $key => $row) {
						$nomb_ingresos[] = $row['nombre'];
						$cod_ingresos[] = $row['codigo'];
					}
					$nomb_ingresos = array_unique($nomb_ingresos);
					$cod_ingresos = array_unique($cod_ingresos);
					$codigos = '';
					$nombres = '';
					foreach ($nomb_ingresos as $key => $val) {
						if ($key == 0) {
							$nombres .= $val;
						} else {
							$nombres .= ' - ' . $val;
						}
					}
					$datos['nombre'] = $nombres;
					foreach ($cod_ingresos as $key => $val) {
						if ($key == 0) {
							$codigos .= $val;
						} else {
							$codigos .= ' - ' . $val;
						}
					}
					$datos['codigo'] = $codigos;
					return $datos;
				}

				$crit1 = " ";
				$crit2 = " ";
				$fechaf = $_POST['fecha'];
				$fechaf2 = $_POST['fecha2'];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha1);
				$fechaf = $fecha1[3] . "-" . $fecha1[2] . "-" . $fecha1[1];
				preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha2);
				$fechaf2 = $fecha2[3] . "-" . $fecha2[2] . "-" . $fecha2[1];
				if ($_POST['numero'] != "") {
					$crit1 = " AND id_recibos like '%" . $_POST['numero'] . "%' ";
				}
				$sqlr = "SELECT * FROM tesoreciboscaja WHERE estado <> '' $crit1 $crit2 AND fecha BETWEEN '$fechaf' AND '$fechaf2' ORDER BY id_recibos ASC";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				$con = 1;
				$namearch = "archivos/" . $_SESSION['usuario'] . "-reporteingresos.csv"; // @storage-path
				$Descriptor1 = fopen('php://temp', 'w+');
				fputs($Descriptor1, "RECIBO;LIQUIDACION;INGRESOS;NOMB. INGRESO;CONCEPTO;USUARIO;FECHA;VALOR;TIPO;ESTADO\r\n");
				echo "
						<table class='inicio' align='center' >
							<tr>
								<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
							</tr>
							<tr>
								<td colspan='4'>Recibos de Caja Encontrados: $ntr</td>
							</tr>
							<tr>
								<td width='150' class='titulos2'>No Recibo</td>
								<td class='titulos2' style='width:5%;'>No Ingresos</td>
								<td class='titulos2' style='width:18%;'>Nomb. Ingreso</td>
								<td class='titulos2' style='width:25%;'>Concepto</td>
								<td class='titulos2'>Fecha</td>
								<td class='titulos2'>Usuario</td>
								<td class='titulos2'>Valor</td>
								<td class='titulos2'>No Liquid.</td>
								<td class='titulos2'>Tipo</td>
								<td class='titulos2'>ESTADO</td>
							</tr>";
				$iter = 'saludo1';
				$iter2 = 'saludo2';
				$tipos = ['Predial', 'Industria y Comercio', 'Otros Recaudos'];
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {

					$ingresos = consultar_ingresos($row[0], 1, $row[10]);
					echo "
								<tr>
									<td class='$iter'>$row[0]</td>
									<td class='$iter'>$ingresos[codigo]</td>
									<td class='$iter'>$ingresos[nombre]</td>
									<td class='$iter'>$row[11]</td>
									<td class='$iter'>$row[2]</td>
									<td class='$iter'>$row[12]</td>
									<td class='$iter'>" . number_format((float) ($row[8] ?? 0), 2) . "</td>
									<td class='$iter'>$row[4]</td>
									<td class='$iter'>" . $tipos[$row[10] - 1] . "</td>
									<td class='$iter'>$row[9]</td>
								</tr>";
					$listaRecibos[] = $row[0];
					$listaNumero[] = $ingresos['codigo'];
					$listaNombre[] = $ingresos['nombre'];
					$listaConcepto[] = $row[11];
					$listaFecha[] = $row[2];
					$listaUsuario[] = $row[12];
					$listaValor[] = round($row[8], 2);
					$listaLiquidacion[] = $row[4];
					$listaTipo[] = $tipos[$row[10] - 1];
					$listaEstado[] = $row[9];

					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					fputs($Descriptor1, $row[0] . ";" . $row[4] . ";" . $ingresos['codigo'] . ";" . $ingresos['nombre'] . ";" . $row[11] . ";" . $row[12] . ";" . $row[2] . ";" . number_format((float) ($row[8] ?? 0), 2, ",", "") . ";" . strtoupper($tipos[$row[10] - 1]) . ";" . strtoupper($row[9]) . "\r\n");
				}
				$sqlr = "SELECT * FROM tesosinreciboscaja WHERE estado <> '' $crit1 $crit2 AND fecha BETWEEN '$fechaf' AND '$fechaf2' ORDER BY id_recibos DESC";
				$resp = mysqli_query($linkbd, $sqlr);
				$ntr = ($resp ? mysqli_num_rows($resp) : 0);
				while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
					$ingresos = consultar_ingresos($row[0], 2);
					echo "
								<tr >
									<td class='$iter'>$row[0]</td>
									<td class='$iter'>$ingresos[codigo]</td>
									<td class='$iter'>$ingresos[nombre]</td>
									<td class='$iter'>$row[11]</td>
									<td class='$iter'>$row[2]</td>
									<td class='$iter'>$row[12] $ntercero</td>
									<td class='$iter'>" . number_format((float) ($row[8] ?? 0), 2) . "</td>
									<td class='$iter'>$row[4]</td>
									<td class='$iter'>INGRESOS PROPIOS</td>
									<td class='$iter'>$row[9]</td>
								</tr>";
					$listaRecibos[] = $row[0];
					$listaNumero[] = $ingresos['codigo'];
					$listaNombre[] = $ingresos['nombre'];
					$listaConcepto[] = $row[11];
					$listaFecha[] = $row[2];
					$listaUsuario[] = $row[12] . " " . $ntercero;
					$listaValor[] = round($row[8], 2);
					$listaLiquidacion[] = $row[4];
					$listaTipo[] = ">INGRESOS PROPIOS";
					$listaEstado[] = $row[9];
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					fputs($Descriptor1, $row[0] . ";" . $row[4] . ";" . $ingresos['codigo'] . ";" . $ingresos['nombre'] . ";" . $row[11] . ";" . $row[12] . ";" . $row[2] . ";" . number_format((float) ($row[8] ?? 0), 2, ",", "") . ";INGRESOS PROPIOS;" . strtoupper($row[9]) . "\r\n");
				}
				App\Storage::uploads()->writeStream($namearch, $Descriptor1);
				fclose($Descriptor1);
				echo "
						</table>
						<input type='hidden' name='lista_recibos' value='" . serialize($listaRecibos) . "'/>
						<input type='hidden' name='lista_numero' value='" . serialize($listaNumero) . "'/>
						<input type='hidden' name='lista_nombre' value='" . serialize($listaNombre) . "'/>
						<input type='hidden' name='lista_concepto' value='" . serialize($listaConcepto) . "'/>
						<input type='hidden' name='lista_fecha' value='" . serialize($listaFecha) . "'/>
						<input type='hidden' name='lista_usuario' value='" . serialize($listaUsuario) . "'/>
						<input type='hidden' name='lista_valor' value='" . serialize($listaValor) . "'/>
						<input type='hidden' name='lista_liquidacion' value='" . serialize($listaLiquidacion) . "'/>
						<input type='hidden' name='lista_tipo' value='" . serialize($listaTipo) . "'/>
						<input type='hidden' name='lista_estado' value='" . serialize($listaEstado) . "'/>";
			}
			?>
		</div>
	</form>

	</div>
	</div>
</body>

</html>