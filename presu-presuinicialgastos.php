<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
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
	<title>IDEAL 10 SAS - Presupuesto</title>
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
		//************* genera reporte ************
		//***************************************
		function guardar() {
			if (document.form2.cuenta.value != '' && document.form2.fecha.value != '' && document.form2.valor.value != '') {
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

		function validar(formulario) {
			document.form2.action = "presu-recursos.php";
			document.form2.submit();
		}

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '2';
				document.form2.submit();
			}
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='presu-presuinicialing.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='presu-buscarsaldos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<?php
	$vigencia = date('Y');
	$linkbd = conectar_bd();
	$sqlr = "select * from pptosaldoinicialproceso where vigencia='$vigencia' and estado='S'";
	$resp = mysql_query($sqlr, $linkbd);
	//echo $sqlr;
	$aceptar = "N";
	while ($row = mysql_fetch_row($resp)) {
		$aceptar = $row[3];
	}
	if ($aceptar == 'S') //***************VERIFICACION DE CIERRE DE SALDOS **************
	{
	?>
		<?php
		if (!$_POST['oculto']) {
			$fec = date("d/m/Y");
			$_POST['fecha'] = $fec;
			$_POST['valor'] = 0;
		}
		?>
		<form name="form2" method="post" action="">
			<?php
			//**** busca cuenta
			if ($_POST['bc'] == '2') {
				$nresul = buscacuentapres($_POST['cuenta'], 2);
				if ($nresul != '') {
					$_POST['ncuenta'] = $nresul;
				} else {
					$_POST['ncuenta'] = "";
				}
			}
			?>
			<table class="inicio" align="center" width="80%">
				<tr>
					<td class="titulos" colspan="6">.: Agregar Presupuesto Inicial - Gastos </td>
					<td width="61" class="cerrar"><a href="presu-principal.php"> Cerrar</a></td>
				</tr>
				<tr>
					<td width="96" class="saludo1">Fecha: </td>
					<td width="194"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10"> <a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
					<td width="119" class="saludo1">Cuenta:</td>
					<td width="197" valign="middle"><input type="text" id="cuenta" name="cuenta" size="20" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="0" name="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=2','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
					<td colspan="2"><input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" size="70" readonly></td>
				</tr>
				<tr>
					<td class="saludo1">Valor:</td>
					<td><input type="text" id="valor" name="valor" size="20" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" value="<?php echo $_POST['valor'] ?>" onClick="document.getElementById('valor').focus();document.getElementById('valor').select();"></td>
					<td><input type="button" name="guardard" id="guardard" value="   Guardar   " onClick="guardar()"><input type="hidden" value="1" name="oculto"></td>
				</tr>
			</table>
			<?php
			if (!$_POST['oculto']) {
			?>
				<script>
					document.form2.fecha.focus();
				</script>
			<?php
			}
			?>
			<?php
			//**** busca cuenta
			if ($_POST['bc'] == '2') {
				$nresul = buscacuentapres($_POST['cuenta'], 2);
				if ($nresul != '') {
					$_POST['ncuenta'] = $nresul;
			?>
					<script>
						document.getElementById('valor').focus();
						document.getElementById('valor').select();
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
		</form>
	<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == '2') {
			$linkbd = conectar_bd();
			if ($_POST['cuenta'] != "") {
				$nr = "1";
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
				$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
				$sqlr = "INSERT INTO pptocuentaspptoinicial (cuenta,fecha,valor,estado,pptodef,saldos)VALUES ('$_POST[cuenta]','" . $fechaf . "',$_POST[valor], 'S',$_POST[valor],$_POST[valor])";
				//echo "sqlr:".$sqlr;
				if (!mysql_query($sqlr, $linkbd)) {
					echo "<script>alert('CUENTA YA TIENE SALDO INICIAL');document.form2.fecha.focus();</script>";
				} else {
					echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
					echo "<script>document.form2.cuenta.value='';</script>";
					echo "<script>document.form2.ncuenta.value='';</script>";
					echo "<script>document.form2.valor.value=0;</script>";
					echo "<script>document.form2.fecha.focus();</script>";
				}
			} else {
				echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el Presupuesto Inicial de la Cuenta</H2></center></td></tr></table>";
				echo "<script>document.form2.fecha.focus();</script>";
			}
		}
	} //******************************* fin de LA CONDICION DE VERIFICACION DE CIERRE DE SALDOS
	else {
		echo "<table><tr><td class='saludo1'><center><H2>LOS SALDOS INICIALES ESTAN BLOQUEADOS, PARA DESBLOQUEAR CONSULTE AL ADMINISTRADOR</H2></center></td></tr></table>";
	}
	?>
	</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>