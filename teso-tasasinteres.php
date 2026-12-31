<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
/**
 * RETIRED - predial retirement (gen-1 -> AMS).
 * Superseded by AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes).
 * Kept in place because menu options are not moved; writes are blocked by
 * Modules\Tesoreria\ImpuestoPredial\RetiredScreen. Do not extend or reuse.
 */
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
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Tesoreria</title>
	<link href="favicon.ico" rel="shortcut icon" />

	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script>
		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form2.vigencia.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}
	</script>
	<script>
		function eliminar(variable) {
			if (confirm("Esta Seguro de Eliminar")) {
				document.form2.elimina.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value = variable;
				document.form2.submit();
			}
		}
	</script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-tasasinteres.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-buscatasasinteres.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date('Y');
			?>
			<?php
			//*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
			if (!$_POST['oculto']) {
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$fec = date("d/m/Y");
				$_POST['vigencia'] = $vigusu;
				$_POST['fecha'] = $fec;
				$_POST['incopri'] = "0";
				$_POST['incoseg'] = "0";
				$_POST['incoter'] = "0";
				$_POST['incocua'] = "0";
				$_POST['incoquin'] = "0";
				$_POST['incosex'] = "0";
				$_POST['incosep'] = "0";
				$_POST['incooct'] = "0";
				$_POST['inconov'] = "0";
				$_POST['incodec'] = "0";
				$_POST['incoonc'] = "0";
				$_POST['incodoc'] = "0";
				//---INTERESES CORRIENTES		 
				$_POST['inmopri'] = "0";
				$_POST['inmoseg'] = "0";
				$_POST['inmoter'] = "0";
				$_POST['inmocua'] = "0";
				$_POST['inmoquin'] = "0";
				$_POST['inmosex'] = "0";
				$_POST['inmosep'] = "0";
				$_POST['inmooct'] = "0";
				$_POST['inmonov'] = "0";
				$_POST['inmodec'] = "0";
				$_POST['inmoonc'] = "0";
				$_POST['inmodoc'] = "0";
			}
			?>
			<form name="form2" method="post" action="">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="11">Tasas de Interes</td>
						<td width="10%" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
					</tr>
					<tr>
						<td style="width: 6% !important" class="saludo1">Fecha:</td>
						<td style="width: 6% !important"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width: 100%"></td>
						<td style="width: 6% !important" class="saludo1">Vigencia:</td>
						<td style="width: 6% !important"><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="width: 100%"> </td>
						<td colspan="8">Fuente: www.superfinanciera.gov.co/</td>
					</tr>

					<tr>
						<td colspan="12" class="titulos">Intereses Corrientes<input name="oculto" type="hidden" value="1"></td>
					</tr>


					<tr>
						<td class="saludo1" style="width: 6% !important">Enero:</td>
						<td style="width: 6% !important"><input type="text" id="incopri" name="incopri" value="<?php echo $_POST['incopri'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td class="saludo1" style="width: 6% !important">Febrero:</td>
						<td style="width: 6% !important"><input type="text" id="incoseg" name="incoseg" value="<?php echo $_POST['incoseg'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td style="width: 6% !important" class="saludo1">Marzo:</td>
						<td style="width: 6% !important"><input type="text" id="incoter" name="incoter" value="<?php echo $_POST['incoter'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td style="width: 6% !important" class="saludo1">Abril:</td>
						<td style="width: 6% !important"><input type="text" id="incocua" name="incocua" value="<?php echo $_POST['incocua'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td style="width: 6% !important" class="saludo1">Mayo:</td>
						<td style="width: 6% !important"><input type="text" id="incoquin" name="incoquin" value="<?php echo $_POST['incoquin'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td style="width: 6% !important" class="saludo1">Junio:</td>
						<td style="width: 6% !important"><input type="text" id="incosex" name="incosex" value="<?php echo $_POST['incosex'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>

					</tr>

					<tr>
						<td class="saludo1">Julio:</td>
						<td style="width: 6% !important"><input type="text" id="incosep" name="incosep" value="<?php echo $_POST['incosep'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td class="saludo1">Agosto:</td>
						<td style="width: 6% !important"><input type="text" id="incooct" name="incooct" value="<?php echo $_POST['incooct'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td class="saludo1">Septiembre:</td>
						<td style="width: 6% !important"><input type="text" id="inconov" name="inconov" value="<?php echo $_POST['inconov'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td class="saludo1">Octubre:</td>
						<td style="width: 6% !important"><input type="text" id="incodec" name="incodec" value="<?php echo $_POST['incodec'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td class="saludo1">Noviembre:</td>
						<td style="width: 6% !important"><input type="text" id="incoonc" name="incoonc" value="<?php echo $_POST['incoonc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
						<td class="saludo1">Diciembre:</td>
						<td style="width: 6% !important"><input type="text" id="incodoc" name="incodoc" value="<?php echo $_POST['incodoc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> %
						</td>
					</tr>

					<tr>
						<td colspan="12" class="titulos">Intereses Moratorios</td>
					</tr>
					<tr>
						<td class="saludo1" style="width: 6% !important">Enero:</td>
						<td><input type="text" id="inmopri" name="inmopri" value="<?php echo $_POST['inmopri'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1" style="width: 6% !important">Febrero:</td>
						<td><input type="text" id="inmoseg" name="inmoseg" value="<?php echo $_POST['inmoseg'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1" style="width: 6% !important">Marzo:</td>
						<td><input type="text" id="inmoter" name="inmoter" value="<?php echo $_POST['inmoter'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1" style="width: 6% !important">Abril:</td>
						<td><input type="text" id="inmocua" name="inmocua" value="<?php echo $_POST['inmocua'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1" style="width: 6% !important">Mayo:</td>
						<td><input type="text" id="inmoquin" name="inmoquin" value="<?php echo $_POST['inmoquin'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1" style="width: 6% !important">Junio:</td>
						<td><input type="text" id="inmosex" name="inmosex" value="<?php echo $_POST['inmosex'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
					</tr>
					<tr>
						<td class="saludo1">Julio:</td>
						<td><input type="text" id="inmosep" name="inmosep" value="<?php echo $_POST['inmosep'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1">Agosto:</td>
						<td><input type="text" id="inmooct" name="inmooct" value="<?php echo $_POST['inmooct'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1">Septiembre:</td>
						<td><input type="text" id="inmonov" name="inmonov" value="<?php echo $_POST['inmonov'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1">Octubre:</td>
						<td><input type="text" id="inmodec" name="inmodec" value="<?php echo $_POST['inmodec'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1">Noviembre:</td>
						<td><input type="text" id="inmoonc" name="inmoonc" value="<?php echo $_POST['inmoonc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
						<td class="saludo1">Diciembre:</td>
						<td><input type="text" id="inmodoc" name="inmodoc" value="<?php echo $_POST['inmodoc'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" style="width: 80%"> % </td>
					</tr>

				</table>

				<?php
				if ($_POST['oculto'] == '2') {
					require_once __DIR__ . '/vendor/autoload.php';
					\Modules\Tesoreria\ImpuestoPredial\RetiredScreen::blockPage('AMS Predial > Estatutos prediales (ams-treasury/property_tax/settings/statutes)');
					$linkbd = conectar_v7();
					$sqlr = "select *from tesotasainteres where tesotasainteres.vigencia=$_POST[vigencia]";
					$resp = (mysqli_query($linkbd, $sqlr));
					$ntr = ($resp ? mysqli_num_rows($resp) : 0);

					if ($ntr > 0) {
				?>
						<script>
							alert("Ya existe tasas de interes para esta vigencia");
						</script>
						<?php
					} else {
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						//************** modificacion del presupuesto **************

						$sqlr = "insert into tesotasainteres (vigencia,fecha,incopri,incoseg,incoter,incocua,incoquin,incosex,incosep,incooct,inconov,incodeci,incoonc,incodoc,inmopri,inmoseg,inmoter,inmocua,inmoquin,inmosex,inmosep,inmooct,inmonov,inmodec,inmoonc,inmodoc) values('$_POST[vigencia]','$fechaf','$_POST[incopri]','$_POST[incoseg]','$_POST[incoter]','$_POST[incocua]','$_POST[incoquin]','$_POST[incosex]','$_POST[incosep]','$_POST[incooct]','$_POST[inconov]','$_POST[incodec]','$_POST[incoonc]','$_POST[incodoc]','$_POST[inmopri]','$_POST[inmoseg]','$_POST[inmoter]','$_POST[inmocua]','$_POST[inmoquin]','$_POST[inmosex]','$_POST[inmosep]','$_POST[inmooct]','$_POST[inmonov]','$_POST[inmodec]','$_POST[inmoonc]','$_POST[inmodoc]')";


						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
							//	 $e =mysql_error($respquery);
							echo "Ocurri� el siguiente problema:<br>";
							//echo htmlentities($e['message']);
							echo "<pre>";
							///echo htmlentities($e['sqltext']);
							// printf("\n%".($e['offset']+1)."s", "^");
							echo "</pre></center></td></tr></table>";
						} else {
							echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Cuenta con Exito</center></td></tr></table>";
						?>
							<script>
								//		  document.form2.numero.value="";
								//		  document.form2.valor.value=0;
							</script>
				<?php
						}
					}
				}
				?>
			</form>
			</table>
	</div>
	</div>
</body>

</html>