<?php
require "comun.inc";
require "funciones.inc";
session_start();
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Servicios publicos</title>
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
	</script>
	<script>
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
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='serv-tasasinteres.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='serv-buscatasasinteres.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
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
				$_POST['inmopri'] = "0";
				$_POST['inmoseg'] = "0";
				$_POST['inmoter'] = "0";
				$_POST['inmocua'] = "0";
			}
			?>
			<form name="form2" method="post" action="">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="9">Tasas de Interes</td>
						<td width="80" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
					</tr>
					<tr>
						<td width="123" class="saludo1">Fecha: </td>
						<td width="219"><input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="2" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"></td>
						<td width="142" class="saludo1">Vigencia:</td>
						<td width="172"><input name="vigencia" type="text" value="<?php echo $_POST['vigencia'] ?>" maxlength="4" size="4" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"> </td>
						<td colspan="4">Fuente: www.superfinanciera.gov.co/</td>
					</tr>
					<tr>
						<td colspan="10" class="titulos">Intereses Corrientes<input name="oculto" type="hidden" value="1"></td>
					</tr>
					<tr>
						<td class="saludo1">Primer Trimestre:</td>
						<td><input type="text" id="incopri" name="incopri" value="<?php echo $_POST['incopri'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
						<td class="saludo1">Segundo Trimestre:</td>
						<td><input type="text" id="incoseg" name="incoseg" value="<?php echo $_POST['incoseg'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
						<td width="126" class="saludo1">Tercer Trimestre:</td>
						<td width="151"><input type="text" id="incoter" name="incoter" value="<?php echo $_POST['incoter'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
						<td class="saludo1">Cuarto Trimestre:</td>
						<td><input type="text" id="incocua" name="incocua" value="<?php echo $_POST['incocua'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
					</tr>
					<tr>
						<td colspan="10" class="titulos">Intereses Moratorios</td>
					</tr>
					<tr>
						<td class="saludo1">Primer Trimestre:</td>
						<td><input type="text" id="inmopri" name="inmopri" value="<?php echo $_POST['inmopri'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
						<td class="saludo1">Segundo Trimestre:</td>
						<td><input type="text" id="inmoseg" name="inmoseg" value="<?php echo $_POST['inmoseg'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
						<td class="saludo1">Tercer Trimestre:</td>
						<td><input type="text" id="inmoter" name="inmoter" value="<?php echo $_POST['inmoter'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
						<td class="saludo1">Cuarto Trimestre:</td>
						<td><input type="text" id="inmocua" name="inmocua" value="<?php echo $_POST['inmocua'] ?>" size="5" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
							% </td>
					</tr>
				</table>

				<?php
				if ($_POST['oculto'] == '2') {
					$linkbd = conectar_bd();
					$sqlr = "select *from servtasainteres where servtasainteres.vigencia=$_POST[vigencia]";
					$resp = (mysql_query($sqlr, $linkbd));
					$ntr = mysql_num_rows($resp);

					if ($ntr > 0) {
				?>
						<script>
							alert("Ya existe tasas de interes para esta vigencia");
						</script>
						<?php
					} else {
						preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
						$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
						//************** modificacion del presupuesto **************

						$sqlr = "insert into servtasainteres (vigencia,fecha,incopri,incoseg,incoter,incocua,inmopri,inmoseg,inmoter,inmocua) values('$_POST[vigencia]','$fechaf','$_POST[incopri]','$_POST[incoseg]','$_POST[incoter]','$_POST[incocua]','$_POST[inmopri]','$_POST[inmoseg]','$_POST[inmoter]','$_POST[inmocua]')";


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