<?php
/**
 * RETIRED: Contabilidad > Libros oficiales > Libro diario now lives at
 * contabilidad/reportes/libro-diario
 * (app/Http/Controllers/Contabilidad/Reportes/LibroDiarioController.php,
 * Modules\Contabilidad\LibroDiario), which gives the same lines. Only the
 * Libros oficiales menu linked here, without parameters, so this page only
 * forwards. The code below is kept only as a record. See
 * docs/es/libros-oficiales.md.
 */
header('Location: contabilidad/reportes/libro-diario');
exit;
?>
<?php
ini_set('max_execution_time', 0);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});

		//************* ver reporte ************
		function validar() {
			document.form2.submit();
		}
		//************* genera reporte ************
		function generarlibro() {
			document.form2.oculto.value = 2;
			document.form2.submit();
		}

		function pdf() {
			document.form2.action = "pdflibrodiario.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function excell() {
			document.form2.action = "cont-librodiarioexcel.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>
	<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
		<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
	</div>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-librodiario.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="var a=document.createElement('a');a.href='<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "movimientos-periodo.csv", download: true)); ?>';a.download='<?php echo htmlspecialchars($_SESSION['usuario'] . "movimientos-periodo.csv"); ?>';document.body.appendChild(a);a.click();a.remove()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-librosoficiales.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<form name="form2" method="post" action="cont-librodiario.php">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$_POST['vigencia'] = $vigusu;
		if ($_POST['bc'] == '1') {
			$nresul = buscacuenta($_POST['cuenta']);
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}
		if (\App\LegacyNumber::of($_POST['resumido']) == 1) {
			$chk = " checked";
		} else {
			$chk = " ";
		}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="10">.:Libro diario</td>
				<td width="70" class="cerrar"><a href="cont-principal.php"> Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1">Mes:</td>
				<td>
					<select name="periodo1" id="periodo1" onChange="">
						<option value="-1">Seleccione ....</option>
						<?php
						$sqlr = "Select * from meses where estado='S' ";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['periodo1']) {
								echo "SELECTED";
								$diasmes = ultimoDia($vigusu, $row[0]);
								$_POST['periodonom1'] = $row[1];
								$_POST['periodo2'] = $_POST['periodo1'];
								//$_POST[periodonom1]=$row[2];
							}
							echo " >" . $row[1] . "</option>";
						}
						?>
					</select>

					<input name="fecha" type="hidden" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">
					<input id="periodonom1" name="periodonom1" type="hidden" value="<?php echo $_POST['periodonom1'] ?>">
					<input name="fecha2" type="hidden" id="fc_1198971546" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <input id="periodo2" name="periodo2" type="hidden" value="<?php echo $_POST['periodo2'] ?>">
					<input id="periodonom2" name="periodonom2" type="hidden" value="<?php echo $_POST['periodonom2'] ?>"> <input id="vigencia" name="vigencia" type="hidden" value="<?php echo $_POST['vigencia'] ?>">
				</td>
				<td class="saludo1">Año:</td>
				<td>
					<select name="anio" id="anio">
						<option value="-1">Seleccione...</option>
						<?php
						$sqlrAnio =  "SELECT anio FROM admbloqueoanio WHERE bloqueado='N' ORDER BY anio DESC";
						$respAnio = mysqli_query($linkbd, $sqlrAnio);
						while ($rowAnio = $respAnio instanceof \mysqli_result ? mysqli_fetch_row($respAnio) : null) {
							$i = $rowAnio[0];
							echo "<option value=$rowAnio[0] ";
							if ($i == $_POST['anio']) {
								echo "SELECTED";
								$_POST['anioV'] = $i;
							}
							echo " >" . $rowAnio[0] . "</option>";
						}
						?>
					</select>
					<input type="hidden" name="anioV" id="anioV" value="<?php echo $_POST['anioV']; ?>">
				</td>
				<td class="saludo1">Ordenar:</td>
				<td>
					<select name="orden" id="orden" onChange="">
						<?php
						$sqlr = "Select * from dominios where nombre_dominio='ORDENA_LIBROS' order by valor_inicial ";
						$resp = mysqli_query($linkbd, $sqlr);
						while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
							$i = $row[0];
							echo "<option value=$row[0] ";
							if ($i == $_POST['orden']) {
								echo "SELECTED";
								$_POST['ordenadoPor'] = $row[1];
								//$_POST[periodonom1]=$row[2];
							}
							echo " >$row[0] - " . $row[1] . "</option>";
						}
						?>
					</select>
					<input type="hidden" name="ordenadoPor" id="ordenadoPor" value="<?php echo $_POST['ordenadoPor']; ?>">
				</td>
				<td class="saludo1">Resumido</td>
				<td><input id="resumido" type="checkbox" name="resumido" value="1" onClick="" <?php echo $chk;  ?>> <input type="button" name="generar" value="Generar" onClick="generarlibro()"> <input name="oculto" type="hidden" value="1"> </td>
			</tr>
		</table>

		<div class="subpantallac5" style="height:65.5%; width:99.6%; overflow-x:hidden;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
				$uldia = ultimodia($_POST['anio'], $_POST['periodo1']);
				$fechaf = $_POST['anio'] . "-" . $_POST['periodo1'] . "-01";
				$fechaf2 = $_POST['anio'] . "-" . $_POST['periodo1'] . "-" . $uldia;
				switch ($_POST['orden']) {
					case 1: //fecha	
						if (\App\LegacyNumber::of($_POST['resumido']) == 1) {
							$criterio = " comprobante_cab.id_comp,comprobante_cab.numerotipo,comprobante_cab.tipo_comp, comprobante_cab.fecha, comprobante_cab.concepto, comprobante_cab.estado, comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle, comprobante_det.vigencia,comprobante_det.numerotipo, comprobante_det.tipo_comp, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito) ";
							$criterio2 = " group by comprobante_cab.numerotipo,comprobante_cab.tipo_comp order by comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
						} else {
							$criterio = " comprobante_cab.id_comp,comprobante_cab.numerotipo,comprobante_cab.tipo_comp, comprobante_cab.fecha, comprobante_det.detalle, comprobante_cab.estado, comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle, comprobante_det.vigencia, comprobante_det.numerotipo, comprobante_det.tipo_comp, comprobante_det.valdebito, comprobante_det.valcredito";
							$criterio2 = "  order by comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
						}
						$sqlr = "select  " . $criterio . " from comprobante_cab,comprobante_det where   comprobante_cab.fecha between '$fechaf' and '$fechaf2' and comprobante_cab.estado = 1 AND comprobante_det.tipo_comp <> 7 AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 and comprobante_det.tipo_comp=comprobante_cab.tipo_comp AND comprobante_det.numerotipo=comprobante_cab.numerotipo  " . $criterio2;
						$iter = 'zebra1';
						$iter2 = 'zebra2';
						$sumad = 0;
						$sumac = 0;
						$inicial = 0;
						$saldant = 0;
						$compinicial = 0;
						$compdif = '';
						$namearch = "archivos/" . $_SESSION['usuario'] . "movimientos-periodo.csv"; // @storage-path
						$Descriptor1 = fopen('php://temp', 'w+');
						fputs($Descriptor1, "FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO\r\n");
						echo "<table class='inicio' ><tr><td colspan='9' class='titulos'>Auxiliar Movimientos<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>";
						echo "<tr><td class='titulos2'>Tipo Comp</td><td class='titulos2'>No Comp</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Nom Cuenta</td><td class='titulos2'>CC</td><td class='titulos2'>Tercero</td><td class='titulos2'>Detalle</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td></tr>";
						$cuentainicial = '';
						//echo $sqlr;
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[1] != $compdif) {
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$compdif = $row[1];
							}
							$tipocom = buscacomprobante($row[2]);
							$nt = buscatercero($row[7]);
							$nc = buscacuenta($row[6]);
							$ns = $saldant + $row[17] - $row[18];
							if ($row[3] != $cuentainicial) {
								if ($cuentainicial != '')
									echo "
			<tr >
				<td class='saludo3' colspan='7'></td>
				<td class='saludo3'>$sumad</td>
				<td class='saludo3'>$sumac</td>
			</tr>
			<tr >
				<td class='ejemplo' colspan='9'><input type='hidden' name='tipocomps[]' value='$row[3]'>$row[3]<input type='hidden' name='ncomps[]' value=''><input type='hidden' name='cuentas[]' value=''><input type='hidden' name='ncuentas[]' value=''><input type='hidden' name='ccs[]' value=''><input type='hidden' name='terceros[]' value=''><input type='hidden' name='nterceros[]' value=''><input type='hidden' name='detalles[]' value=''><input type='hidden' name='debitos[]' value=''><input type='hidden' name='creditos[]' value=''></td>
			</tr>";
								$cuentainicial = $row[3];
							}
							fputs($Descriptor1, $row[3] . ";" . $tipocom . ";" . $row[1] . ";" . $row[6] . ";" . str_replace(";", "", $nc) . ";" . $row[8] . ";" . $row[7] . ";" . str_replace(";", "", $nt) . ";" . str_replace(";", "", str_replace("\r\n", ".", $row[4])) . ";" . $row[13] . ";" . $row[14] . "\r\n");
							echo "
  		<tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\">
			<td><input type='hidden' name='tipocomps[]' value='$tipocom'>$tipocom</td>
			<td><input type='hidden' name='ncomps[]' value='$row[1]'>$row[1]</td>
			<td><input type='hidden' name='cuentas[]' value='$row[6]'>$row[6]</td>
			<td><input type='hidden' name='ncuentas[]' value='$nc'>$nc</td>
			<td><input type='hidden' name='ccs[]' value='$row[8]'>$row[8]</td>
			<td><input type='hidden' name='terceros[]' value='$row[7]'><input type='hidden' name='nterceros[]' value='$nt'>$nt</td>
			<td><input type='hidden' name='detalles[]' value='$row[4]'>$row[4]</td>
			<td style='text-align:right;'><input type='hidden' name='debitos[]' value='$row[13]'>" . number_format((float) ($row[13] ?? 0), 2) . "</td>
			<td style='text-align:right;'><input type='hidden' name='creditos[]' value='$row[14]'>" . number_format((float) ($row[14] ?? 0), 2) . "</td>
		</tr>";
							$sumad += $row[13];
							$sumac += $row[14];
							$saldant = $ns;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$ns = $compinicial + $sumad - $sumac;
						App\Storage::uploads()->writeStream($namearch, $Descriptor1);
						fclose($Descriptor1);
						echo "<tr><td colspan='6'></td><td>Totales:</td><td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td></tr>";

						break;
					case 2: //comprobantes
						if (\App\LegacyNumber::of($_POST['resumido']) == 1) {
							$criterio = " comprobante_cab.id_comp,comprobante_cab.numerotipo,comprobante_cab.tipo_comp, comprobante_cab.fecha, comprobante_cab.concepto, comprobante_cab.estado, comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle, comprobante_det.vigencia,comprobante_det.numerotipo, comprobante_det.tipo_comp, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito) ";
							$criterio2 = " group by comprobante_cab.numerotipo,comprobante_cab.tipo_comp order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.id_det";
						} else {
							$criterio = " comprobante_cab.id_comp,comprobante_cab.numerotipo,comprobante_cab.tipo_comp, comprobante_cab.fecha, comprobante_det.detalle, comprobante_cab.estado, comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle, comprobante_det.vigencia, comprobante_det.numerotipo, comprobante_det.tipo_comp, comprobante_det.valdebito, comprobante_det.valcredito";
							$criterio2 = "  order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.id_det ";
						}
						$sqlr = "select " . $criterio . " from comprobante_cab,comprobante_det where   comprobante_cab.fecha between '$fechaf' and '$fechaf2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp AND comprobante_DET.numerotipo=comprobante_cab.numerotipo  " . $criterio2;
						$iter = 'zebra1';
						$iter2 = 'zebra2';
						$sumad = 0;
						$sumac = 0;
						$inicial = 0;
						$saldant = 0;
						$compinicial = 0;
						$compdif = '';
						$namearch = "archivos/" . $_SESSION['usuario'] . "movimientos-periodo.csv"; // @storage-path
						$Descriptor1 = fopen('php://temp', 'w+');
						fputs($Descriptor1, "FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO\r\n");
						echo "<table class='inicio' ><tr><td colspan='9' class='titulos'>Auxiliar Movimientos<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>";
						echo "<tr><td class='titulos2'>FECHA</td><td class='titulos2'>No Comp</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Nom Cuenta</td><td class='titulos2'>CC</td><td class='titulos2'>Tercero</td><td class='titulos2'>Detalle</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td></tr>";
						$cuentainicial = '';
						//echo $sqlr;
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[1] != $compdif) {
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$compdif = $row[1];
							}
							$tipocom = buscacomprobante($row[2]);
							$nt = buscatercero($row[7]);
							$nc = buscacuenta($row[6]);
							$ns = $saldant + $row[17] - $row[18];
							if ($row[2] != $cuentainicial) {
								echo "<tr ><td class='ejemplo' colspan='9'>$tipocom</td></tr>";
								$cuentainicial = $row[2];
							}
							fputs($Descriptor1, $row[3] . ";" . $row2[1] . ";" . $row[1] . ";" . $row[12] . ";" . $row[12] . ";" . $row[14] . ";" . $row[13] . ";" . $nt . ";" . $row[15] . ";" . $row[17] . ";" . $row[18] . "\r\n");
							echo "<tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\">
  <td><input type='hidden' name='fecha[]' value='$row[3]'>$row[3]</td>
  <td><input type='hidden' name='ncomps[]' value='$row[1]'>$row[1]</td>
  <td><input type='hidden' name='cuentas[]' value='$row[6]'>$row[6]</td>
  <td><input type='hidden' name='ncuentas[]' value='$nc'>$nc</td>
  <td><input type='hidden' name='ccs[]' value='$row[8]'>$row[8]</td>
  <td><input type='hidden' name='terceros[]' value='$row[7]'><input type='hidden' name='nterceros[]' value='$nt'>$nt</td>
  <td><input type='hidden' name='detalles[]' value='$row[4]'>$row[4]</td>
  <td style='text-align:right;'><input type='hidden' name='debitos[]' value='$row[13]'>" . number_format((float) ($row[13] ?? 0), 2) . "</td>
  <td style='text-align:right;'><input type='hidden' name='creditos[]' value='$row[14]'>" . number_format((float) ($row[14] ?? 0), 2) . "</td></tr>";
							$sumad += $row[17];
							$sumac += $row[18];
							$saldant = $ns;
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$ns = $compinicial + $sumad - $sumac;
						App\Storage::uploads()->writeStream($namearch, $Descriptor1);
						fclose($Descriptor1);
						echo "<tr><td colspan='6'></td><td>Totales:</td><td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td></tr>";

						break;
					case 3: //cuenta
						if (\App\LegacyNumber::of($_POST['resumido']) == 1) {
							$criterio = " comprobante_cab.id_comp,comprobante_cab.numerotipo,comprobante_cab.tipo_comp, comprobante_cab.fecha, comprobante_cab.concepto, comprobante_cab.estado, comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle, comprobante_det.vigencia,comprobante_det.numerotipo, comprobante_det.tipo_comp, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito) ";
							$criterio2 = "group by comprobante_det.cuenta order by  comprobante_det.cuenta, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.id_det";
						} else {
							$criterio = " comprobante_cab.id_comp,comprobante_cab.numerotipo,comprobante_cab.tipo_comp, comprobante_cab.fecha, comprobante_det.detalle, comprobante_cab.estado, comprobante_det.cuenta, comprobante_det.tercero, comprobante_det.centrocosto, comprobante_det.detalle, comprobante_det.vigencia, comprobante_det.numerotipo, comprobante_det.tipo_comp, comprobante_det.valdebito, comprobante_det.valcredito";
							$criterio2 = " group by comprobante_det.cuenta, comprobante_cab.numerotipo,comprobante_cab.tipo_comp order by comprobante_det.cuenta, comprobante_cab.tipo_comp, comprobante_cab.numerotipo, comprobante_cab.fecha, comprobante_det.id_det ";
						}
						$sqlr = "select  " . $criterio . " from comprobante_cab,comprobante_det where   comprobante_cab.fecha between '$fechaf' and '$fechaf2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp AND comprobante_DET.numerotipo=comprobante_cab.numerotipo " . $criterio2;
						$iter = 'zebra1';
						$iter2 = 'zebra2';
						$sumad = 0;
						$sumac = 0;
						$inicial = 0;
						$saldant = 0;
						$compinicial = 0;
						$compdif = '';
						$namearch = "archivos/" . $_SESSION['usuario'] . "movimientos-periodo.csv"; // @storage-path
						$Descriptor1 = fopen('php://temp', 'w+');
						fputs($Descriptor1, "FECHA;TIPO_COMP;N COMP;CUENTA;NOM CUENTA;CC;TERCERO;NOM TERCERO;DETALLE;DEBITO;CREDITO\r\n");
						echo "<table class='inicio' ><tr><td colspan='9' class='titulos'>Auxiliar Movimientos<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>";
						echo "<tr><td class='titulos2'>FECHA</td><td class='titulos2'>No Comp</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Nom Cuenta</td><td class='titulos2'>CC</td><td class='titulos2'>Tercero</td><td class='titulos2'>Detalle</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td></tr>";
						$cuentainicial = '';
						//echo $sqlr;
						$res = mysqli_query($linkbd, $sqlr);
						while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
							if ($row[1] != $compdif) {
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
								$compdif = $row[1];
							}
							$tipocom = buscacomprobante($row[2]);
							$nt = buscatercero($row[7]);
							$nc = buscacuenta($row[6]);
							$ns = $saldant + $row[17] - $row[18];
							if ($row[6] != $cuentainicial) {
								echo "<tr ><td class='ejemplo' colspan='9'>$row[6] $nc </td></tr>";
								$cuentainicial = $row[6];
								$compdif = $row[1];
							}
							fputs($Descriptor1, $row[3] . ";" . $row2[1] . ";" . $row[1] . ";" . $row[12] . ";" . $row[12] . ";" . $row[14] . ";" . $row[13] . ";" . $nt . ";" . $row[15] . ";" . $row[17] . ";" . $row[18] . "\r\n");
							echo "
  <tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"
onMouseOut=\"this.style.backgroundColor=anterior\" >
  <td><input type='hidden' name='fecha[]' value='$row[3]'>$row[3]</td>
  <td><input type='hidden' name='ncomps[]' value='$row[1]'>$row[1]</td>
  <td><input type='hidden' name='cuentas[]' value='$tipocom'>$tipocom</td>
  <td><input type='hidden' name='ncuentas[]' value='$nc'>$nc</td>
  <td><input type='hidden' name='ccs[]' value='$row[8]'>$row[8]</td>
  <td><input type='hidden' name='terceros[]' value='$row[7]'><input type='hidden' name='nterceros[]' value='$nt'>$nt</td>
  <td><input type='hidden' name='detalles[]' value='$row[4]'>$row[4]</td>
  <td style='text-align:right;'><input type='hidden' name='debitos[]' value='$row[13]'>" . number_format((float) ($row[13] ?? 0), 2) . "</td>
  <td style='text-align:right;'><input type='hidden' name='creditos[]' value='$row[14]'>" . number_format((float) ($row[14] ?? 0), 2) . "</td></tr>";
							$sumad += $row[17];
							$sumac += $row[18];
							$saldant = $ns;
						}
						$ns = $compinicial + $sumad - $sumac;
						App\Storage::uploads()->writeStream($namearch, $Descriptor1);
						fclose($Descriptor1);
						echo "<tr><td colspan='6'></td><td>Totales:</td><td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td></tr>";
						break;
				}
			}
			?>
		</div>
	</form>
	</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>

	</div>
	</div>
</body>

</html>