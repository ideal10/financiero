<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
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
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '' && document.form2.banco.value != '') {
				if ((document.form2.valor.value != '' || document.form2.valor.value > 0) && (document.form2.valor2.value != '' || document.form2.valor2.value > 0) && (document.form2.valor2.value > document.form2.valor.value)) {
					if (confirm("Esta Seguro de Guardar")) {
						document.form2.oculto.value = 2;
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

		function despliegamodal2(_valor, scr) {
			//alert("Hola"+scr);
			if (scr == "1") {
				var url = "cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
			}
			if (scr == "2") {
				var url = "cuentasbancarias-ventana02.php?tipoc=C&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
			}
			if (scr == "3") {
				var url = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=cc";
			}
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = url;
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
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigencia = date('Y');
	?>
	<?php
	if (!$_POST['oculto']) {
		$linkbd = conectar_bd();
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['valor'] = "0";
		$_POST['valor2'] = "0";
		$sqlr = "select max(idchequera) from tesochequeras ";
		$res = mysql_query($sqlr, $linkbd);
		$consec = 0;
		while ($r = mysql_fetch_row($res)) {
			$consec = $r[0];
		}
		$consec += 1;
		$_POST['numero'] = $consec;
	}
	?>
	<form name="form2" method="post" action="">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="7">Chequeras</td>
				<td width="138" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Fecha: </td>
				<td style="width:15%;">
					<input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY">
					<a href="#" onClick="displayCalendarFor('fc_1198971545');">
						<img src="imagenes/buscarep.png" align="absmiddle" border="0">
					</a>
				</td>
				<td class="saludo1" style="width:5%;">N&deg;</td>
				<td>
					<input type="text" id="numero" name="numero" style="width:8%;" value="<?php echo $_POST['numero'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" readonly>
				</td>
			</tr>
			<tr>
				<?php
				echo "<tr>
						<td style='width:10%;' class='saludo1'>Cuenta Bancaria:</td>
						<td>
							<input type='text' name='cb' id='cb' value='$_POST[cb]' style='width:80%;'/>&nbsp;
							<a onClick=\"despliegamodal2('visible','2');\"  style='cursor:pointer;' title='Listado Cuentas Bancarias'>	
								<img src='imagenes/find02.png' style='width:20px;'/>
							</a>
						</td>
						<td colspan='2'>
								<input type='text' id='nbanco' name='nbanco' style='width:50%;' value='$_POST[nbanco]'  readonly>
						</td>
					
							<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>
							<input type='hidden' id='ter' name='ter' value='$_POST[ter]'/>
						</tr>";
				?>
				<!--<td style="width:10%;" class="saludo1">Cuenta Bancaria:</td>
			<td style="width:15%;" >
				<select id="banco" name="banco"  onChange="validar()" onKeyUp="return tabular(event,this)">
					<option value="">Seleccione....</option>
					// <?php
						// $linkbd=conectar_bd();
						// $sqlr="select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' and tesobancosctas.tipo='Corriente'";
						// $res=mysql_query($sqlr,$linkbd);
						// while ($row =mysql_fetch_row($res)) 
						// {
						// echo "<option value=$row[1] ";
						// $i=$row[1];
						// if($i==$_POST[banco])
						// {
						// echo "SELECTED";
						// $_POST[nbanco]=$row[4];
						// $_POST[ter]=$row[5];
						// $_POST[cb]=$row[2];
						// }
						// echo ">".$row[2]." - Cuenta ".$row[3]."</option>";	 	 
						// }	 	
						// 
						?>
				</select>
				<?php
				$sqlr = "select count(*) from tesochequeras where banco=$_POST[ter] and cuentabancaria=$_POST[cb] and estado='S' ";
				$res2 = mysql_query($sqlr, $linkbd);
				$row2 = mysql_fetch_row($res2);
				if ($row2[0] > 0) {
					echo "<script>alert('Ya existe una chequera activa para esta Cuenta');document.form2.banco.value=''; document.form2.banco.focus();</script>";
					$_POST['nbanco'] = "";
				}
				?>
			</td>
			<td colspan="2"> 
				<input type="text" id="nbanco" name="nbanco" style="width:50%;" value="<?php echo $_POST['nbanco'] ?>"  readonly>
				<input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>" >
			</td>-->
			</tr>
			<tr>
				<td style="width:10%;" class="saludo1">Rango inicial:</td>
				<td style="width:15%;">
					<input type="text" id="valor" name="valor" value="<?php echo $_POST['valor'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
				</td>
				<td class="saludo1" style="width:7%;">Rango Final:</td>
				<td>
					<input type="text" id="valor2" name="valor2" style="width:8%;" value="<?php echo $_POST['valor2'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
					<input type="hidden" value="1" name="oculto">
				</td>
			</tr>
		</table>
		<?php
		if ($_POST['oculto'] == '2') {
			$linkbd = conectar_bd();
			preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
			$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
			$sqlr = "insert into tesochequeras (banco,cuentabancaria,fecha,inicial,final,consecutivo,estado) values ('$_POST[ter]','$_POST[cb]','$fechaf','$_POST[valor]','$_POST[valor2]','$_POST[valor]','S')";


			if (!mysql_query($sqlr, $linkbd)) {
				echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
				//	 $e =mysql_error($respquery);
				echo "Ocurri� el siguiente problema:<br>";
				//echo htmlentities($e['message']);
				echo "<pre>";
				///echo htmlentities($e['sqltext']);
				// printf("\n%".($e['offset']+1)."s", "^");
				echo "</pre></center></td></tr></table>";
			} else {
				echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Chequera con Exito</center></td></tr></table>";
		?>
				<script>
					document.form2.numero.value = "";
					document.form2.valor.value = 0;
					document.form2.oculto.value = 1;
				</script>
		<?php
			}
			$sqlr = "select * from tesochequeras where estado='S' and cuentabancaria='$_POST[cb]'";
			$resp = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($resp)) {
				//echo $row[0]."-".$row[1]."-".$row[2]."-".$row[3]."-".$row[4]."-".$row[5]."-".$row[6]."-".$row[7]."<br>";
				$inicial = intval($row[4]);
				$final = intval($row[5]);
				//echo $inicial."-".$final."<br>";
				while ($inicial < $final) {
					$sqlr1 = "insert into tesocheques (cheque, banco, cuentabancaria, chequera, estado, id_cheque, destino) values ($inicial,'$row[1]','$row[2]','$row[0]','S','$row[0]-$inicial','-')";
					mysql_query($sqlr1, $linkbd);
					$inicial += 1;
				}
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
	</table>
	</div>
	</div>
</body>

</html>