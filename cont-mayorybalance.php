<?php
/**
 * RETIRED: Contabilidad > Libros oficiales > Libro mayor y balances now lives
 * at contabilidad/reportes/libro-mayor
 * (app/Http/Controllers/Contabilidad/Reportes/LibroMayorController.php,
 * Modules\Contabilidad\LibroMayor), which gives the same accounts and amounts.
 * Only the Libros oficiales menu linked here, without parameters, so this
 * page only forwards. The code below is kept only as a record. See
 * docs/es/libros-oficiales.md.
 */
header('Location: contabilidad/reportes/libro-mayor');
exit;
?>
<?php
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

//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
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
	<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});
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

		function pdf() {
			document.form2.action = "pdfmayorybalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function direccionaCuentaGastos(row) {
			var cell = row.getElementsByTagName("td")[0];
			var id = cell.innerHTML;
			var fech = document.getElementById("fecha").value;
			var fech1 = document.getElementById("fecha2").value;
			window.open("cont-auxiliarcuenta.php?cod=" + id + "&fec=" + fech + "&fec1=" + fech1);
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-mayorybalance.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="window.open('cont-balancepruebaexcel.php','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="window.open('<?php echo htmlspecialchars(App\Storage::uploads()->url("archivos/" . $_SESSION['usuario'] . "libromayorybalance-nivel$_POST[nivel].csv", download: true)); ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form2" method="post" action="cont-mayorybalance.php">

				<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				if ($_POST['consolidado'] == '')
					$chkcomp = ' ';
				else
					$chkcomp = ' checked ';
				if ($_POST['cierre'] == '') {
					$chkcierre = ' ';
				} else {
					$chkcierre	= ' checked ';
				}
				?>
				<table align="center" class="inicio">
					<tr>
						<td class="titulos" colspan="10">.: Libro Mayor y Balances</td>
						<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Nivel:</td>
						<td>
							<select name="nivel" id="nivel">
								<?php
								$niveles = [];
								$sqlr = "Select * from nivelesctas  where estado='S' order by id_nivel";
								// echo $sqlr;
								$resp = mysqli_query($linkbd, $sqlr);
								while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
									$i = $row[0];
									$niveles[] = $row[4];
									echo "<option value=$row[0] ";
									if ($i == $_POST['nivel']) {
										echo "SELECTED";
									}
									echo " >" . $row[0] . "</option>";
								}
								?>
							</select>
							<input name="oculto" type="hidden" value="1">
						</td>
						<td class="saludo1">Mes Inicial:</td>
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
										$_POST['periodonom1'] = $row[1];
										$_POST['periodo2'] = $_POST['periodo1'];
										//$_POST[periodonom1]=$row[2];
									}
									echo " >" . $row[1] . "</option>";
								}
								?>
							</select>

							<input id="periodonom2" name="periodonom2" type="hidden" value="<?php echo $_POST['periodonom2'] ?>">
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
						<td class="saludo1">Centro Costo:</td>
						<td>
							<select name="cc" onKeyUp="return tabular(event,this)">
								<option value="">Seleccione...</option>
								<?php
								$sqlr = "select *from centrocosto where estado='S'";
								$res = mysqli_query($linkbd, $sqlr);
								while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
									echo "<option value=$row[0] ";
									$i = $row[0];

									if ($i == $_POST['cc']) {
										echo "SELECTED";
									}
									echo ">" . $row[0] . " - " . $row[1] . "</option>";
								}
								?>
							</select>
							<input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
						</td>
						<td class="saludo1">
							<span style=" vertical-align:middle; width:10px"> Consolidado
								<input type="checkbox" name="consolidado" id="consolidado" value="1" <?php echo $chkcomp ?> style="vertical-align:middle; "></span> <span style=" vertical-align:middle"> Cierre
								<input type="checkbox" name="cierre" id="cierre" value="1" <?php echo $chkcierre ?> style="vertical-align:middle;"></span>
						</td>
					</tr>
					<tr>
						<td></td>
					</tr>
				</table>

				<div class="subpantallap">
					<?php
					$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
					//**** para sacar la consulta del balance se necesitan estos datos ********
					//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
					$oculto = $_POST['oculto'];
					if ($_POST['oculto']) {
					?>
						<div class="loading" id="divcarga"><span>Cargando...</span></div>
						<?php
						if ($_POST['consolidado'] == '1') {
							$critcons = " ";
							$_POST['cc'] = "";
						}
						if ($_POST['consolidado'] != '1') {
							$critcons = "";
							if ($_POST['tipocc'] == 'N') {
								$critcons = "";
							} else {
								$sqlrcc = "SELECT id_cc from centrocosto where entidad='N'";
								$rescc = mysqli_query($linkbd, $sqlrcc);
								while ($rowcc = $rescc instanceof \mysqli_result ? mysqli_fetch_row($rescc) : null) {
									$critcons .= " and comprobante_det.centrocosto <> '" . $rowcc[0] . "' ";
								}
							}
						}

						if ($_POST['cierre'] == '1') {
							$critconscierre = " ";
						} else {
							$critconscierre = " and comprobante_det.tipo_comp <> 13 ";
						}

						$horaini = date('h:i:s');
						//Borrar el balance de prueba anterior
						$sqlr2 = "SELECT distinct digitos, posiciones from nivelesctas where estado='S' ORDER BY id_nivel DESC ";
						$resn = mysqli_query($linkbd, $sqlr2);
						$rown = $resn instanceof \mysqli_result ? mysqli_fetch_row($resn) : null;
						$nivmax = $rown[0];
						$dignivmax = $rown[1];

						$sqlr = "Delete from balancepre";
						mysqli_query($linkbd, $sqlr);

						$sqlr = "Delete from balanceprueba";
						mysqli_query($linkbd, $sqlr);
						//continuar**** creacion balance de prueba
						//fputs($Descriptor1,"CODIGO;CUENTA;SALDO ANTERIOR;DEBITO;CREDITO;SALDO FINAL\r\n");


						/* $_POST['fecha']="01/".$_POST['periodo1']."/".$vigusu;
						$_POST['fecha2']="31/".$_POST['periodo1']."/".$vigusu; */

						$_POST['periodo1'] = str_pad($_POST['periodo1'], 2, "0", STR_PAD_LEFT);

						$uldia = ultimodia($_POST['anio'], $_POST['periodo1']);

						$_POST['fecha'] = "01" . "/" . $_POST['periodo1'] . "/" . $_POST['anio'];
						$_POST['fecha2'] = $uldia . "/" . $_POST['periodo1'] . "/" . $_POST['anio'];
						?>
						<input name="fecha" type="hidden" id="fecha" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <input id="periodonom1" name="periodonom1" type="hidden" value="<?php echo $_POST['periodonom1'] ?>">
						<input name="fecha2" type="hidden" id="fecha2" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <input id="periodo2" name="periodo2" type="hidden" value="<?php echo $_POST['periodo2'] ?>">
					<?php
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
						$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
						$f1 = $fechafa2;
						$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
						$fechafa = $vigusu . "-01-01";
						$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
						unset($pctas);
						unset($pctasb);
						$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
						$sqlr2 = "SELECT distinct cuenta,tipo from cuentasnicsp where estado ='S'  and length(cuenta)=$tam " . $crit1 . "  order by cuenta ";
						$rescta = mysqli_query($linkbd, $sqlr2);
						$i = 0;
						//echo $sqlr2;
						while ($row = $rescta instanceof \mysqli_result ? mysqli_fetch_row($rescta) : null) {
							$pctas[] = $row[0];
							$pctasb["$row[0]"][0] = $row[0];
							$pctasb["$row[0]"][1] = 0;
							$pctasb["$row[0]"][2] = 0;
							$pctasb["$row[0]"][3] = 0;
							$pctasb["$row[0]"][4] = 0;
						}
						$rescta instanceof \mysqli_result ? mysqli_free_result($rescta) : null;
						for ($mini = $_POST['periodo1']; $mini <= $_POST['periodo2']; $mini++) {
							$formato = mktime(0, 0, 0, $mini, 1, $vigusu);
							$mf = strtoupper(mesletras(date('n', $formato)));
							//$mesp="PERIODO: $mini";
							//$_POST[dncuentas][]="$mini".date("M",$mini);
							//echo "<input type='hidden' name='dcuentas[]' value= '$mesp'> <input type='hidden' name='dncuentas[]' value= '$mf'><input type='hidden' name='dsaldoant[]' value= ''> <input type='hidden' name='ddebitos[]' value= ''> <input type='hidden' name='dcreditos[]' value= ''><input type='hidden' name='dsaldo[]' value= ''>";
							//****borrar el array()
							foreach ($pctasb as $k => $valores) {
								$pctasb[$k][1] = 0;
								$pctasb[$k][2] = 0;
								$pctasb[$k][3] = 0;
								$pctasb[$k][4] = 0;
							}
							$uldia = ultimodia($_POST['anio'], $_POST['periodo1']);
							$_POST['fecha'] = "01" . "/" . $_POST['periodo1'] . "/" . $_POST['anio'];
							$_POST['fecha2'] = $uldia . "/" . $_POST['periodo1'] . "/" . $_POST['anio'];
							//unset($pctas);
							//unset($pctasb);
							//$pctas=array();
							//$pctasb[]=array();
							/* $_POST['fecha']="01/".$mini."/".$vigusu;
							$_POST['fecha2']="31/".$mini."/".$vigusu; */

							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
							$fechaf1 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
							$fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
							$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							$fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
							$f1 = $fechafa2;
							$f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
							$fechafa = $vigusu . "-01-01";
							$fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
							$mesinicial = "CONCAT(YEAR(fecha),'-',MONTH(fecha))";
							$mesinicial = "CONCAT(YEAR(fecha),'-',MONTH(fecha))";
							echo "<table class='inicio'><tr><td colspan='8' class='titulos'>Libro mayor y balance MES: $mini - $mf   $_POST[fecha] $_POST[fecha2]</td></tr>";
							echo "<tr><td class='titulos2'>Codigo</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Saldo Anterior deb</td><td class='titulos2'>Saldo Anterior cred</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td><td class='titulos2'>Saldo Final Deb</td><td class='titulos2'>Saldo Final Cred</td></tr>";
							/* $tam=$niveles[$_POST[nivel]-1]; */
							if (empty($_POST['cuenta1']) || empty($_POST['cuenta2'])) {
								$_POST['cuenta1'] = "1";
								$_POST['cuenta2'] = "99999999999";
							}
							//$crit1=" and left(cuenta,$tam)>='$_POST[cuenta1]' and left(cuenta,$tam)<='$_POST[cuenta2]' ";

							$tam = $niveles[\App\LegacyNumber::of($_POST['nivel']) - 1];
							//echo "tc:".count($pctas);

							//******MOVIMIENTOS PERIODO
							$sqlr3 = "SELECT DISTINCT
								SUBSTR(comprobante_det.cuenta,1,$tam),
								sum(comprobante_det.valdebito),
								sum(comprobante_det.valcredito)
     							FROM comprobante_det, comprobante_cab
    							WHERE     comprobante_cab.tipo_comp = comprobante_det.tipo_comp
								AND comprobante_det.numerotipo = comprobante_cab.numerotipo
								AND comprobante_cab.estado = 1
								AND (   comprobante_det.valdebito > 0
               					OR comprobante_det.valcredito > 0)
								AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
		    					AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2'
          						AND comprobante_det.tipo_comp <> 7  AND comprobante_det.tipo_comp <> 102 AND comprobante_det.tipo_comp <> 100 AND comprobante_det.tipo_comp <> 101 AND comprobante_det.tipo_comp <> 103 AND comprobante_det.tipo_comp<>104 " . $critcons . " " . $critconscierre . "         
		  		  				AND comprobante_det.centrocosto like '%$_POST[cc]%'
		  						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
								ORDER BY comprobante_det.cuenta";
							$res = mysqli_query($linkbd, $sqlr3);
							//  echo $sqlr3;
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								$pctasb["$row[0]"][0] = $row[0];
								$pctasb["$row[0]"][2] = $row[1];
								$pctasb["$row[0]"][3] = $row[2];
							}

							$sqlrTipoComp = "SELECT codigo FROM tipo_comprobante WHERE codigo=102";
							$resTipoComp = mysqli_query($linkbd, $sqlrTipoComp);
							$rowTipoComp = $resTipoComp instanceof \mysqli_result ? mysqli_fetch_row($resTipoComp) : null;
							if ($rowTipoComp[0] != '') {
								$tipo_comp = 102;
							} else {
								$tipo_comp = 7;
							}
							//**** SALDO INICIAL ***
							$sqlr3 = "SELECT DISTINCT
								SUBSTR(comprobante_det.cuenta,1,$tam),
								sum(comprobante_det.valdebito),
								sum(comprobante_det.valcredito)
     							FROM comprobante_det, comprobante_cab
    							WHERE  comprobante_cab.tipo_comp = comprobante_det.tipo_comp
								AND comprobante_det.numerotipo = comprobante_cab.numerotipo
								AND comprobante_cab.estado = 1
								AND (   comprobante_det.valdebito > 0
               					OR comprobante_det.valcredito > 0)         
          						AND comprobante_det.tipo_comp = $tipo_comp 
		  		  				AND comprobante_det.centrocosto like '%$_POST[cc]%'
								AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
		  						GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
								ORDER BY comprobante_det.cuenta";
							$res = mysqli_query($linkbd, $sqlr3);
							// echo $sqlr3;
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								$pctasb["$row[0]"][0] = $row[0];
								$pctasb["$row[0]"][1] = $row[1];
								$pctasb["$row[0]"][4] = $row[2];
							}
							//*******MOVIMIENTOS PREVIOS PERIODO
							if ($fechafa2 >= '2018-01-01') {
								$fecini = '2018-01-01';
								$sqlr3 = "SELECT DISTINCT
									SUBSTR(comprobante_det.cuenta,1,$tam),
									sum(comprobante_det.valdebito),
									sum(comprobante_det.valcredito)
									FROM comprobante_det, comprobante_cab
									WHERE comprobante_cab.tipo_comp = comprobante_det.tipo_comp
									AND comprobante_det.numerotipo = comprobante_cab.numerotipo
									AND comprobante_cab.estado = 1
									AND (comprobante_det.valdebito > 0
									OR comprobante_det.valcredito > 0)
									AND comprobante_det.tipo_comp <> 100
									AND comprobante_det.tipo_comp <> 101
									AND comprobante_det.tipo_comp <> 103
									AND comprobante_det.tipo_comp <> 102
									AND comprobante_det.tipo_comp <> 104
									AND comprobante_det.cuenta!=''
									AND SUBSTR(comprobante_det.cuenta,1,$tam) >= '$_POST[cuenta1]' AND SUBSTR(comprobante_det.cuenta,1,$tam) <='$_POST[cuenta2]'
									AND comprobante_det.tipo_comp <> 7  $critcons $critcons2
									AND comprobante_cab.fecha BETWEEN '$fecini' AND '$fechafa2'
									AND comprobante_det.centrocosto like '%$_POST[cc]%'
									GROUP BY SUBSTR(comprobante_det.cuenta,1,$tam)
									ORDER BY comprobante_det.cuenta";
								$res = mysqli_query($linkbd, $sqlr3);
								//  sort($pctasb[]);
								while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
									$pctasb["$row[0]"][0] = $row[0];
									$pctasb["$row[0]"][1] += $row[1];
									$pctasb["$row[0]"][4] += $row[2];
								}
							}
							for ($y = 0; $y < $_POST['nivel']; $y++) {
								if (!isset($niveles[$y - 1])) {
									continue;
								}
								$lonc = count(is_countable($pctasb) ? $pctasb : (array) $pctasb);
								//foreach($pctasb as $k => $valores )
								$k = 0;
								// echo "lonc:".$lonc;
								//   while($k<$lonc)
								foreach ($pctasb as $k => $valores) {
									if (strlen($pctasb[$k][0]) >= $niveles[$y - 1]) {
										$ncuenta = substr($pctasb[$k][0], 0, $niveles[$y - 1]);
										if ($ncuenta != '') {
											$pctasb["$ncuenta"][0] = $ncuenta;
											$pctasb["$ncuenta"][1] += $pctasb[$k][1];
											$pctasb["$ncuenta"][2] += $pctasb[$k][2];
											$pctasb["$ncuenta"][3] += $pctasb[$k][3];
											$pctasb["$ncuenta"][4] += $pctasb[$k][4];
											//echo "<br>N:".$niveles[$y-1]." : cuenta:".$k." NC:".$ncuenta."  ".$pctasb["$ncuenta"][1]."  ".$pctasb["$ncuenta"][2]."  ".$pctasb["$ncuenta"][3];	
										}
									}
									$k++;
								}
							}
							$sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),saldoinicialdeb double, saldoinicialcred double,debito double,credito double,saldofinalcred double, saldofinaldeb double)";
							mysqli_query($linkbd, $sqlr);
							$i = 1;
							$sqlr = "delete from usr_session";
							mysqli_query($linkbd, $sqlr);
							foreach ($pctasb as $k => $valores) {
								if ($pctasb[$k][0] != ' ' && ($pctasb[$k][1] < 0 || $pctasb[$k][1] > 0 || $pctasb[$k][4] < 0 || $pctasb[$k][4] > 0) || ($pctasb[$k][2] < 0 || $pctasb[$k][2] > 0) || ($pctasb[$k][3] < 0 || $pctasb[$k][3] > 0)) {
									$saldofinal = $pctasb[$k][1] - $pctasb[$k][4] + $pctasb[$k][2] - $pctasb[$k][3];
									$saldofinalCred = 0;
									$saldofinalDeb = 0;
									if ($saldofinal < 0) {
										$saldofinalCred = $saldofinal * (-1);
									} else {
										$saldofinalDeb = $saldofinal;
									}
									$nomc = existecuentanicsp($pctasb[$k][0]);
									$sqlr = "insert into usr_session (id,cuenta,nombrecuenta,saldoinicialdeb, saldoinicialcred,debito,credito,saldofinaldeb,saldofinalcred) values($i,'" . $pctasb[$k][0] . "','" . $nomc . "'," . $pctasb[$k][1] . "," . $pctasb[$k][4] . "," . $pctasb[$k][2] . "," . $pctasb[$k][3] . "," . $saldofinalDeb . "," . $saldofinalCred . ")";
									mysqli_query($linkbd, $sqlr);
									//echo "<br>".$sqlr;
									$i += 1;
								}
								//echo "<br>cuenta:".$k."  ".$pctasb[$k][1]."  ".$pctasb[$k][2]."  ".$pctasb[$k][3];	
							}
							$sqlr = "SELECT *from usr_session order by cuenta";
							$res = mysqli_query($linkbd, $sqlr);
							$_POST['tsaldoantdeb'] = 0;
							$_POST['tsaldoantcred'] = 0;
							$_POST['tdebito'] = 0;
							$_POST['tcredito'] = 0;
							$_POST['tsaldofinaldeb'] = 0;
							$_POST['tsaldofinalcred'] = 0;

							$namearch = "archivos/" . $_SESSION['usuario'] . "libromayorybalance-nivel$_POST[nivel].csv"; // @storage-path
							$Descriptor1 = fopen('php://temp', 'w+');
							fputs($Descriptor1, "CODIGO;CUENTA;SALDO ANTERIOR DEB;SALDO ANTERIOR CRED;DEBITO;CREDITO;SALDO FINAL DEB;SALDO FINAL CRED\r\n");
							$co = 'saludo1';
							$co2 = 'saludo2';
							while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
								$negrilla = "style='font-weight:bold'";
								$puntero = "";
								$dobleclick = "";
								if (strlen($row[1]) == ($dignivmax)) {
									// $negrilla=" "; 
									//$_POST[tsaldoant]+=$row[3];
									//$_POST[tdebito]+=$row[4];
									//$_POST[tcredito]+=$row[5];
								}

								if ($niveles[\App\LegacyNumber::of($_POST['nivel']) - 1] == strlen($row[1])) {
									//$negrilla=" "; 
									$negrilla = "style='font-weight:normal'";
									$puntero = "style=\"cursor: hand\" ";
									$dobleclick = "ondblclick='direccionaCuentaGastos(this)'";

									$_POST['tsaldoantdeb'] = \App\LegacyNumber::of($_POST['tsaldoantdeb']) + ($row[3]);
									$_POST['tsaldoantcred'] = \App\LegacyNumber::of($_POST['tsaldoantcred']) + ($row[4]);
									$_POST['tdebito'] = \App\LegacyNumber::of($_POST['tdebito']) + ($row[5]);
									$_POST['tcredito'] = \App\LegacyNumber::of($_POST['tcredito']) + ($row[6]);
									$_POST['tsaldofinaldeb'] = \App\LegacyNumber::of($_POST['tsaldofinaldeb']) + ($row[7]);
									$_POST['tsaldofinalcred'] = \App\LegacyNumber::of($_POST['tsaldofinalcred']) + ($row[8]);
								}
								echo "
										<tr class='$co' $puntero $dobleclick>
											<td $negrilla>$row[1]</td>
											<td $negrilla>$row[2]</td>
											<td $negrilla align='right'>" . number_format((float) ($row[3] ?? 0), 2, ".", ",") . "</td>
											<td $negrilla align='right'>" . number_format((float) ($row[4] ?? 0), 2, ".", ",") . "</td>
											<td $negrilla align='right'>" . number_format((float) ($row[5] ?? 0), 2, ".", ",") . "</td>
											<td $negrilla align='right'>" . number_format((float) ($row[6] ?? 0), 2, ".", ",") . "</td>
											<td $negrilla align='right'>" . number_format((float) ($row[7] ?? 0), 2, ".", ",") . "</td>
											<td $negrilla align='right'>" . number_format((float) ($row[8] ?? 0), 2, ".", ",") . "</td>
										</tr>";
								echo "
												<input type='hidden' name='dcuentas[]' value= '$row[1]'> 
												<input type='hidden' name='dncuentas[]' value= '$row[2]'>
												<input type='hidden' name='dsaldoantdeb[]' value= '$row[3]'>
												<input type='hidden' name='dsaldoantcred[]' value= '$row[4]'>
												<input type='hidden' name='ddebitos[]' value= '$row[5]'> 
												<input type='hidden' name='dcreditos[]' value= '$row[6]'>
												<input type='hidden' name='dsaldodeb[]' value= '$row[7]'>
												<input type='hidden' name='dsaldocred[]' value= '$row[8]'></tr>";

								fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . number_format(round($row[3], 2), 2, ".", "") . ";" . number_format(round($row[4], 2), 2, ".", "") . ";" . number_format(round($row[5], 2), 2, ".", "") . ";" . number_format(round($row[6], 2), 2, ".", "") . ";" . number_format(round($row[7], 2), 2, ".", "") . ";" . number_format((float) ($row[8] ?? 0), 2, ".", "") . "\r\n");
								$aux = $co;
								$co = $co2;
								$co2 = $aux;
								$i = 1 + $i;
							}
							App\Storage::uploads()->writeStream($namearch, $Descriptor1);
							fclose($Descriptor1);
							echo "<tr class='$co'>
								  		<td colspan='2'></td>
										<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoantdeb'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldoantdeb' value= '$_POST[tsaldoantdeb]'><td class='$co' align='right'>" . number_format((float) ($_POST['tsaldoantcred'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldoantcred' value= '$_POST[tsaldoantcred]'></td>
										<td class='$co' align='right'>" . number_format((float) ($_POST['tdebito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tdebito' value= '$_POST[tdebito]'></td>
										<td class='$co' align='right'>" . number_format((float) ($_POST['tcredito'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tcredito' value= '$_POST[tcredito]'></td>
										<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinaldeb'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinaldeb' value= '$_POST[tsaldofinaldeb]'>
										</td>
										<td class='$co' align='right'>" . number_format((float) ($_POST['tsaldofinalcred'] ?? 0), 2, ".", ",") . "<input type='hidden' name='tsaldofinalcred' value= '$_POST[tsaldofinalcred]'>
										</td>
									</tr>";
						}
						$horafin = date('h:i:s');
						echo "<DIV class='ejemplo'>INICIO:$horaini FINALIZO: $horafin</DIV> <script>document.getElementById('divcarga').style.display='none';</script>";
					}
					?>
				</div>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>