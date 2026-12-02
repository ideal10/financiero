<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
$linkbd = conectar_bd();
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>

	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			}
		}

		function buscactap(e) {
			if (document.form2.cuentap.value != "") {
				document.form2.bcp.value = '1';
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			}
		}

		function validar() {
			document.getElementById('oculto').value = '7';
			document.form2.submit();
		}

		function guardar() {
			if (document.form2.codigo.value != '' && document.form2.nombre.value != '') {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar los Cambios', '1');
			} else {
				despliegamodalm('visible', '2', 'Faltan datos para Modificar los Datos');
				document.form2.nombre.focus();
				document.form2.nombre.select();
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
			} else {
				switch (_tip) {
					case "1":
						document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
						break;
					case "2":
						document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
						break;
					case "3":
						document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
						break;
					case "4":
						document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
						break;
				}
			}
		}

		function funcionmensaje() {}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = '2';
					document.form2.submit();
					break;
			}
		}
	</script>

	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script>
		function adelante(scrtop, numpag, limreg, filtro, next) {
			var maximo = document.getElementById('maximo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = next;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "teso-editamediosdepago.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('codigo').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('codigo').value = prev;
				var idcta = document.getElementById('codigo').value;
				document.form2.action = "teso-editamediosdepago.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('codigo').value;
			location.href = "teso-buscamediosdepago.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
		}

		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentas-ventana01.php";
				switch (_nomve) {
					case "1":
						document.getElementById('ventana2').src = "cuentas-ventana01.php";
						break;
					case "2":
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&tnfoco=detallegreso";
						break;
				}
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

	<span id="todastablas2"></span>
	<?php
	$numpag = $_GET['numpag'];
	$limreg = $_GET['limreg'];
	$scrtop = 26 * (int) $totreg;
	?>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='teso-mediosdepago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscamediosdepago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>)" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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
			if ($_GET['idr'] != "") {
				echo "<script>document.getElementById('codrec').value=$_GET[idr];</script>";
			}
			$sqlr = "select MIN(CONVERT(id, SIGNED INTEGER)), MAX(CONVERT(id, SIGNED INTEGER)) from tesomediodepago ORDER BY CONVERT(id, SIGNED INTEGER)";
			$res = mysql_query($sqlr, $linkbd);
			$r = mysql_fetch_row($res);
			$_POST['minimo'] = $r[0];
			$_POST['maximo'] = $r[1];
			if ($_POST['oculto'] == "") {
				if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
					if ($_POST['codrec'] != "") {
						$sqlr = "select *from tesomediodepago where id ='$_POST[codrec]'";
					} else {
						$sqlr = "select *from tesomediodepago where id ='$_GET[idr]'";
					}
				} else {
					$sqlr = "select * from  tesomediodepago ORDER BY CONVERT(id, SIGNED INTEGER) DESC";
				}
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['codigo'] = $row[0];
			}

			if (($_POST['oculto'] != "2") && ($_POST['oculto'] != "7")) {
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
				$linkbd = conectar_bd();
				$sqlr = "Select *from tesomediodepago where id=" . $_POST['codigo'];
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['codigo'] = $row[0];
				$_POST['nombre'] = $row[1];
				$_POST['cuenta'] = $row[2];
				$_POST['ncuenta'] = buscacuenta($_POST['cuenta']);
				$_POST['tercero'] = $row[3];
				$_POST['ntercero'] = buscatercero($_POST['tercero']);
			}
			//NEXT
			$sqln = "select *from tesomediodepago WHERE id > '$_POST[codigo]' ORDER BY id ASC LIMIT 1";
			$resn = mysql_query($sqln, $linkbd);
			$row = mysql_fetch_row($resn);
			$next = "'" . $row[0] . "'";
			//PREV
			$sqlp = "select *from tesomediodepago WHERE id < '$_POST[codigo]' ORDER BY id DESC LIMIT 1";
			$resp = mysql_query($sqlp, $linkbd);
			$row = mysql_fetch_row($resp);
			$prev = "'" . $row[0] . "'";

			?>

			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
					</IFRAME>
				</div>
			</div>
			<form name="form2" method="post" action="">
				<?php //**** busca cuentas
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					$_POST['regimen'] = buscaregimen($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
						echo "<script>alert('Tercero Incorrecto o no Existe');document.getElementById('tercero').value='';document.form2.tercero.focus();</script>";
					}
				}
				if ($_POST['bc'] != '') {
					$nresul = buscacuenta($_POST['cuenta'], 1);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
					} else {
						$_POST['ncuenta'] = "";
					}
				}

				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="6">Edita Sancion </td>
						<td width="121" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="88" class="saludo1">Codigo: </td>
						<td style="width:15%">
							<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input name="codigo" id='codigo' type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" style="width:30%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
							<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
							<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
						</td>
						<td width="105" class="saludo1">Nombre: </td>
						<td width="593"><input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" size="86" onKeyUp="return tabular(event,this)"> </td>
					</tr>
				</table>

				<table class="inicio">
					<tr>
						<td colspan="5" class="titulos">Detalle Medio de pago </td>
					</tr>
					<tr>
						<td style="width:10%;" class="saludo1">Cuenta Contable: </td>
						<td colspan="2" style="width:60%;" valign="middle">

							<input type="text" id="cuenta" name="cuenta" style="width:10%" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">

							<input type="hidden" value="" name="bc"><a onClick="despliegamodal2('visible','1');" style='cursor:pointer;' title='Listado Cuentas Contables'><img src='imagenes/find02.png' style='width:20px;' />
							</a>

							<input name="ncuenta" type="text" style="width:50%;" value="<?php echo $_POST['ncuenta'] ?>" readonly>
						</td>
					</tr>
					<tr>
						<td style="width:10%;" class="saludo1">Tercero:</td>
						<td colspan="2" style="width:60%;" valign="middle">
							<input type="text" id="tercero" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" style="width:10%;">
							<input type="hidden" value="0" name="bt"><a href="#" onClick="despliegamodal2('visible','2')"><img src="imagenes/find02.png" style="width:20px;"></a>
							<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:50%;" readonly>
							<input type="hidden" id="oculto" name="oculto" value="1">
						</td>
					</tr>
				</table>
				<?php
				//**** busca cuenta
				if ($_POST['bc'] != '') {
					$nresul = buscacuenta($_POST['cuenta']);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
				?>
						<script>
							document.getElementById('cuentap').focus();
							document.getElementById('cuentap').select();
							document.getElementById('bc').value = '';
						</script>
					<?php
					} else {
						$_POST['ncuenta'] = "";
					?>
						<script>
							alert("Cuenta Incorrecta");
							document.form2.cuenta.focus();
						</script>
				<?php
					}
				}
				?>

				<?php
				//**** busca cuenta
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
						echo "<script>alert('Tercero Incorrecto o no Existe');document.getElementById('tercero').value='';document.form2.tercero.focus();</script>";
					}
				}
				?>
				<div id="bgventanamodal2">
					<div id="ventanamodal2">
						<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
						</IFRAME>
					</div>
				</div>
			</form>
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == '2') {
				$linkbd = conectar_bd();
				if ($_POST['nombre'] != "" and $_POST['codigo'] != "") {
					$nr = "1";
					$sqlr = "delete from tesomediodepago where id=" . $_POST['codigo'];
					// echo "ddddd".$sqlr;
					mysql_query($sqlr, $linkbd);
					$sqlr = "INSERT INTO tesomediodepago (id,nombre,cuentacontable,tercero,estado)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[cuenta]','$_POST[tercero]','S')";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
					}
				} else {
					echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el medio depago</H2></center></td></tr></table>";
				}
			}
			?>
		</td>
	</tr>

	</table>
	</div>
	</div>
</body>

</html>