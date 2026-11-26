<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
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
	<script>
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '' && document.form2.banco.value != '') {
				if ((document.form2.valor.value != '' || document.form2.valor.value > 0) && (document.form2.valor2.value != '' || document.form2.valor2.value > 0) && (document.form2.valor2.value > document.form2.valor.value)) {
					if (confirm("Esta Seguro de Guardar")) {
						document.getElementById('oculto').value = '2';
						document.form2.submit();
					}
				} else {
					alert('Verifique los parametros del cheque ');
					document.form2.valor.focus();
					document.form2.valor.select();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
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
			var actual = document.getElementById('ids').value;
			if (parseFloat(maximo) > parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('ids').value = next;
				document.getElementById('numero').value = next;
				var idcta = document.getElementById('ids').value;
				document.form2.action = "teso-editachequeras.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function atrasc(scrtop, numpag, limreg, filtro, prev) {
			var minimo = document.getElementById('minimo').value;
			var actual = document.getElementById('ids').value;
			if (parseFloat(minimo) < parseFloat(actual)) {
				document.getElementById('oculto').value = '1';
				document.getElementById('ids').value = prev;
				document.getElementById('numero').value = prev;
				var idcta = document.getElementById('ids').value;
				document.form2.action = "teso-editachequeras.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				document.form2.submit();
			}
		}

		function iratras(scrtop, numpag, limreg, filtro) {
			var idcta = document.getElementById('ids').value;
			location.href = "teso-buscachequeras.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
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
			<button type="button" onclick="location.href='teso-chequeras.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscachequeras.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			$linkbd = conectar_bd();
			?>
			<?php
			if ($_GET['idr'] != "") {
				echo "<script>document.getElementById('codrec').value=$_GET[idr];</script>";
			}
			$sqlr = "select MIN(tesochequeras.idchequera), MAX(tesochequeras.idchequera) from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' order by tesochequeras.idchequera";
			$res = mysql_query($sqlr, $linkbd);
			$r = mysql_fetch_row($res);
			$_POST['minimo'] = $r[0];
			$_POST['maximo'] = $r[1];
			if ($_POST['oculto'] == "") {
				if ($_POST['codrec'] != "" || $_GET['idr'] != "") {
					if ($_POST['codrec'] != "") {
						$sqlr = "select *from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' and tesochequeras.idchequera='$_POST[codrec]'";
					} else {
						$sqlr = "select *from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' and tesochequeras.idchequera ='$_GET[idr]'";
					}
				} else {
					$sqlr = "select *from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' ORDER BY tesochequeras.idchequera DESC";
				}
				$res = mysql_query($sqlr, $linkbd);
				$row = mysql_fetch_row($res);
				$_POST['ids'] = $row[0];
				$_POST['numero'] = $row[0];
			}

			if ($_POST['oculto'] != "2") {

				$sqlr = "select *from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' and tesochequeras.idchequera='$_POST[ids]'";

				$resp = mysql_query($sqlr, $linkbd);
				while ($row = mysql_fetch_row($resp)) {
					$p1 = substr($row[3], 0, 4);
					$p2 = substr($row[3], 5, 2);
					$p3 = substr($row[3], 8, 2);
					$_POST['fecha'] = $p3 . "-" . $p2 . "-" . $p1;


					$_POST['numero'] = $row[0];
					$_POST['banco'] = $row[30];
					$_POST['valor'] = $row[4];
					$_POST['valor2'] = $row[5];
					$_POST['consecutivo'] = $row[6];
					$_POST['nbanco'] = $row[13];
					$_POST['estado'] = $row[7];
				}
			}
			//NEXT
			$sqln = "select *from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' and tesochequeras.idchequera > '$_POST[ids]' ORDER BY tesochequeras.idchequera ASC LIMIT 1";
			$resn = mysql_query($sqln, $linkbd);
			$row = mysql_fetch_row($resn);
			$next = "'" . $row[0] . "'";
			//PREV
			$sqlp = "select *from tesochequeras,terceros,tesobancosctas where tesochequeras.banco=tesobancosctas.tercero and tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.ncuentaban = tesochequeras.cuentabancaria and tesobancosctas.estado='S' and tesochequeras.idchequera < '$_POST[ids]' ORDER BY tesochequeras.idchequera DESC LIMIT 1";
			$resp = mysql_query($sqlp, $linkbd);
			$row = mysql_fetch_row($resp);
			$prev = "'" . $row[0] . "'";

			?>
			<form name="form2" method="post" action="">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="7">Chequeras</td>
						<td width="138" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="161" class="saludo1">Fecha: </td>
						<td><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="2" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly> </td>
						<td class="saludo1">N&deg;</td>
						<td style="width:10%">
							<a href="#" onClick="atrasc(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $prev; ?>)"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
							<input type="text" id="numero" name="numero" value="<?php echo $_POST['numero'] ?>" style="width:15%; text-align:center;" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" readonly>
							<a href="#" onClick="adelante(<?php echo $scrtop; ?>, <?php echo $numpag; ?>, <?php echo $limreg; ?>, <?php echo $filtro; ?>, <?php echo $next; ?>)"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
							<input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" id="maximo">
							<input type="hidden" value="<?php echo $_POST['minimo'] ?>" name="minimo" id="minimo">
							<input type="hidden" value="<?php echo $_POST['codrec'] ?>" name="codrec" id="codrec">
						</td>
					</tr>
					<tr>
						<td class="saludo1">Cuenta Bancaria:</td>
						<td colspan="1">
							<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)" disabled>
								<option value="">Seleccione....</option>
								<?php
								$linkbd = conectar_bd();
								$sqlr = "select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									echo "<option value=$row[1] ";
									$i = $row[1];
									if ($i == $_POST['banco']) {
										echo "SELECTED";
										$_POST['nbanco'] = $row[4];
										$_POST['ter'] = $row[5];
										$_POST['cb'] = $row[2];
									}
									echo ">" . $row[2] . " - Cuenta " . $row[3] . "</option>";
								}
								?>
							</select>
							<?php
							$sqlr = "select count(*) from tesochequeras where banco=$_POST[ter] and cuentabancaria=$_POST[cb] and estado='S' ";
							$res2 = mysql_query($sqlr, $linkbd);
							$row2 = mysql_fetch_row($res2);
							//	if($row2[0]>0)
							//  {
							//	   echo "<script>alert('Ya existe una chequera activa para esta Cuenta');document.form2.banco.value=''; document.form2.banco.focus();</script>";
							//		  $_POST[nbanco]="";
							//		  }
							?>
						</td>
						<td colspan="2"> <input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" size="60" readonly><input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>"></td>
						<td width="10" class="saludo1">Consecutivo:</td>
						<td><input type="text" id="consecutivo" name="consecutivo" value="<?php echo $_POST['consecutivo'] ?>" readonly></td>
					</tr>
					<tr>
						<td class="saludo1">Rango inicial:</td>
						<td width="277"><input type="text" id="valor" name="valor" value="<?php echo $_POST['valor'] ?>" size="20" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)"> </td>
						<td width="106" class="saludo1">Rango Final:</td>
						<td width="550"><input type="text" id="valor2" style="width:25%" name="valor2" value="<?php echo $_POST['valor2'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
						<td width="10" class="saludo1">Estado:</td>
						<td>
							<?php
							if ($_POST['estado'] == "S") {
								echo "<input name='estado' id='estado' type='text' value='ACTIVO' size='5' style='width:30%; background-color:#0CD02A; color:white; text-align:center;' readonly >";
							} else {
								echo "<input name='estado' id='estado' type='text' value='ANULADO' size='5' style='width:30%; background-color:#FF0000; color:white; text-align:center;' readonly >";
							}
							?>

							<input type='hidden' name='ids' id='ids' value="<?php echo $_POST['ids'] ?>">
						</td>
						<input type="hidden" value="1" name="oculto" id="oculto">
		</td>
	</tr>
	</table>
	<?php
	if ($_POST['oculto'] == '2') {
		$linkbd = conectar_bd();
		$p1 = substr($_POST['fecha'], 0, 2);
		$p2 = substr($_POST['fecha'], 3, 2);
		$p3 = substr($_POST['fecha'], 6, 4);
		$fechaf = $p3 . "-" . $p2 . "-" . $p1;

		$sqlr = "update tesochequeras set inicial='$_POST[valor]',final='$_POST[valor2]',estado='$_POST[estado]' where idchequera='$_POST[ids]'";
		if (!mysql_query($sqlr, $linkbd)) {
			echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
			//	 $e =mysql_error($respquery);
			echo "Ocurri� el siguiente problema:<br>";
			//echo htmlentities($e['message']);
			echo "<pre>";
			///echo htmlentities($e['sqltext']);
			// printf("\n%".($e['offset']+1)."s", "^");
			echo "</pre></center></td></tr></table>";
		} else {
			echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Chequera con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
	?>
			<script>
				document.form2.numero.value = "";
				document.form2.valor.value = 0;
				document.form2.oculto.value = 1;
			</script>
	<?php
		}
	}
	?>
	</form>
	</table>
	</div>
	</div>
</body>

</html>