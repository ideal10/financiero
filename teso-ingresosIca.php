<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 22/02/2021 
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<title>IDEAL 10 - Tesoreria</title>
	<script>
		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function buscacta2(e, tipo) {
			if (tipo == 1) {
				document.form2.bc.value = '2';
				document.form2.submit();
			}
			if (tipo == 2) {
				document.form2.bc.value = '3';
				document.form2.submit();
			}
			if (tipo == 3) {
				document.form2.bc.value = '4';
				document.form2.submit();
			}
		}

		function validar() {
			document.form2.submit();
		}

		function agregardetalle() {
			if (document.form2.valor.value != "" && document.form2.concecont.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.vavlue=2;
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

		function guardar() {
			var validacion01 = document.getElementById('codigo').value;
			var validacion02 = document.getElementById('nombre').value;
			var validacion03 = document.getElementById('precio').value;
			var validacion04 = document.getElementById('concecont').value;
			var validacion05 = document.getElementById('cuenta').value;
			var validacion06 = document.getElementById('valor').value;

			if (validacion01 != '' && validacion02 != '') {
				if (validacion03 != '') {
					if (validacion04 != '-1') {
						if (validacion05 != '') {
							if (validacion06 != '') {
								Swal.fire({
									icon: 'question',
									title: 'Seguro que quieres guardar?',
									showDenyButton: true,
									confirmButtonText: 'Guardar',
									denyButtonText: 'Cancelar',
								}).then((result) => {
									if (result.isConfirmed) {
										document.form2.oculto.value = '2';
										document.form2.submit();
									} else if (result.isDenied) {
										Swal.fire('Guardar cancelado', '', 'info')
									}
								})
							} else {
								Swal.fire({
									icon: 'warning',
									title: 'Falta información',
									text: 'El porcentaje no puede estar vacio'
								})
							}
						} else {
							Swal.fire({
								icon: 'warning',
								title: 'Falta información',
								text: 'La cuenta presupuestal no puede estar vacia'
							})
						}
					} else {
						Swal.fire({
							icon: 'warning',
							title: 'Falta información',
							text: 'Seleccione un concepto contable'
						})
					}
				} else {
					Swal.fire({
						icon: 'warning',
						title: 'Falta información',
						text: 'El precio no puede estar vacio.'
					})
				}
			} else {
				Swal.fire({
					icon: 'warning',
					title: 'Falta información',
					text: 'Codigo y nombre no pueden estar vacios'
				})
			}

		}

		function despliegamodal2(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentasppto-ventana1.php?ti=1";
			}
		}

		function despliegamodal3(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "bienesTransportables-ventana.php";
			}
		}

		function despliegamodal4(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "servicios-ventana.php";
			}
		}

		function despliegamodal5(_valor) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuin-ventana.php";
			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta, variable) {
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
					case "5":
						document.getElementById('ventanam').src = "ventana-elimina1.php?titulos=" + mensa + "&idresp=" + pregunta + "&variable=" + variable;
						break;
				}
			}
		}

		function respuestaconsulta(pregunta, variable) {
			switch (pregunta) {
				case "1":
					document.getElementById('oculto').value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.elimina.value = variable;
					//eli=document.getElementById(elimina);
					vvend = document.getElementById('elimina');
					//eli.value=elimina;
					vvend.value = variable;
					document.form2.submit();
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "teso-ingresosIca.php?idr=" + document.getElementById('codigo').value
		}

		function validafinalizar(e) {
			var id = e.id;
			var check = e.checked;
			if (id == 'terceros') {
				document.form2.regalias.checked = false;
			} else {
				document.form2.terceros.checked = false;
			}
			var x = document.getElementById("tipop").value;
			document.form2.submit();
		}

		function iratras() {
			var oldURL = document.referrer;
			location.href = oldURL;
		}
	</script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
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
			<button type="button" onclick="location.href='teso-ingresosIca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscaIngresosIca.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="iratras();" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<?php
	$vigencia = date('Y');
	$linkbd = conectar_v7();
	$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
	$bienesTransportables = '';
	$servicios = '';

	if (!$_POST['oculto']) {
		$fec = date("d/m/Y");
		$_POST['fecha'] = $fec;
		$_POST['tipo'] = 'S';
		$_POST['valoradicion'] = 0;
		$_POST['valorreduccion'] = 0;
		$_POST['valortraslados'] = 0;
		$_POST['valor'] = 0;
		$_POST['precio'] = 0;
		$sqlr = "SELECT codigo FROM tesoingresos_ica WHERE codigo NOT REGEXP  '^[a-z]' ORDER BY codigo DESC";
		$res = mysqli_query($linkbd, $sqlr);
		while ($row = ($res ? mysqli_fetch_row($res) : null)) {
			$numIngreso[] = $row[0];
		}
		$_POST['codigo'] = max($numIngreso) + 1;
		if (strlen($_POST['codigo']) == 1) {
			$_POST['codigo'] = '0' . $_POST['codigo'];
		}
	}


	?>

	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>

	<form name="form2" method="post" action="">
		<?php //**** busca cuenta



		if ($_POST['bc'] != '') {
			$nresul = buscaNombreCuentaCCPET($_POST['cuenta'], '1');
			if ($nresul != '') {
				$_POST['ncuenta'] = $nresul;
			} else {
				$_POST['ncuenta'] = "";
			}
		}

		if ($_POST['bc'] == '2') {
			$nresul = buscaNombreClasificadorCCPET($_POST['cuin'], '1');

			if ($nresul != '') {
				$_POST['ncuin'] = $nresul;
			} else {
				$_POST['ncuin'] = "";
			}
		}

		if ($_POST['bc'] == '3') {
			$nresul = buscaNombreClasificadorCCPET($_POST['clasificador'], '2');

			if ($nresul != '') {
				$_POST['nclasificador'] = $nresul;
			} else {
				$_POST['nclasificador'] = "";
			}
		}

		if ($_POST['bc'] == '4') {
			$nresul = buscaNombreClasificadorCCPET($_POST['clasificadorServicios'], '3');

			if ($nresul != '') {
				$_POST['nclasificadorServicios'] = $nresul;
			} else {
				$_POST['nclasificadorServicios'] = "";
			}
		}
		?>

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="12">.: Agregar Ingresos ICA</td>
				<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td style="width:5%;" class="saludo1">Codigo: </td>
				<td style="width:5%;">
					<input style="width:80%;" name="codigo" id="codigo" type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="4" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
				</td>
				<td style="width:8%;" class="saludo1">Nombre Ingreso: </td>
				<td style="width:28%;">
					<input style="width:95%;" name="nombre" id="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)">
				</td>
				<td class="saludo1" style="width:6%">Precio Venta:</td>
				<td style="width:7%">
					<input id="precio" name="precio" type="text" value="<?php echo $_POST['precio'] ?>" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)">
				</td>
				<td style="width:4%" class="saludo1">Tipo: </td>
				<td style="width:8%;">
					<select style="width:100%" name="tipo" id="tipo" onChange="validar()">

						<option value="S" <?php if ($_POST['tipo'] == 'S') echo "SELECTED" ?>>Simple</option>
						<option value="C" <?php if ($_POST['tipo'] == 'C') echo "SELECTED" ?>>Compuesto</option>
					</select>
					<input id="oculto" name="oculto" type="hidden" value="1">
				</td>
				<td width="" class="saludo1">Terceros: </td>
				<td>
					<div class="c1">
						<input type="checkbox" id="terceros" name="terceros" onChange="validafinalizar(this)" <?php if ($_POST['terceros'] == "1") {
																													echo "checked";
																												} ?> />
						<label for="terceros" id="t1"></label
							</div>
				</td>
				<td style="width:10%;" class="saludo1">Regalias:</td>
				<td>
					<div class="c1">
						<input type="checkbox" id="regalias" name="regalias" onChange="validafinalizar(this)" <?php if ($_POST['terceros'] == "R") {
																													echo "checked";
																												} ?> />
						<label for="regalias" id="t1"></label>
					</div>
				</td>
			</tr>
		</table>
		<?php
		if ($_POST['tipo'] == 'S') //***** SIMPLE

		{

		?>
			<table class="inicio">
				<tr>
					<td colspan="2" class="titulos">Agregar Detalle Ingreso</td>
				</tr>
				<tr>
					<td style="width:7%;" class="saludo1">Concepto Contable:</td>
					<td style="width:50%;">
						<select name="concecont" id="concecont" style="width:45%;">
							<option value="-1">Seleccione ....</option>
							<?php
							$sqlr = "Select * from conceptoscontables  where modulo='4' and tipo='C' order by codigo";
							$resp = mysqli_query($linkbd, $sqlr);
							while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
								$i = $row[0];
								echo "<option value=$row[0] ";
								if ($i == $_POST['concecont']) {
									echo "SELECTED";
									$_POST['concecontnom'] = $row[0] . " - " . $row[3] . " - " . $row[1];
								}
								echo " >" . $row[0] . " - " . $row[3] . " - " . $row[1] . "</option>";
							}
							?>
						</select>
						<input id="concecontnom" name="concecontnom" type="hidden" value="<?php echo $_POST['concecontnom'] ?>">
					</td>
				</tr>
				<tr>
					<td style="width:7%;" class="saludo1">Cuenta presupuestal: </td>
					<td style="width:50%;" valign="middle">
						<input type="text" id="cuenta" name="cuenta" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">
						<input type="hidden" value="" name="bc" id="bc">
						<a title="Cuentas presupuestales" onClick="despliegamodal2('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
						<input type="text" name="ncuenta" id="ncuenta" style="width:33%;" value="<?php echo $_POST['ncuenta'] ?>" readonly>
					</td>
				</tr>
				<?php
				$buscarClasificador = '';

				$sqlr = "SELECT clasificadores FROM ccpetprogramarclasificadores WHERE cuenta = '" . $_POST['cuenta'] . "' ";

				$resp = mysqli_query($linkbd, $sqlr);

				$row = ($resp ? mysqli_fetch_row($resp) : null);

				if ($row[0] == '1') {
					//showmodal CUIN
					$buscarClasificador = '1';
				}

				if ($row[0] == '2') {
					//showmodal bienes transportables
					$buscarClasificador = '2';
				} elseif ($row[0] == '3') {
					//showmodal servicios

					$buscarClasificador = '3';
				}

				?>

				<?php
				if ($buscarClasificador == '1') {
				?>

					<tr>
						<td style="width:7%;" class="saludo1">CUIN: </td>
						<td style="width:50%;" valign="middle">
							<input type="text" id="cuin" name="cuin" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event,1)" value="<?php echo $_POST['cuin'] ?>" onClick="document.getElementById('cuin').focus();document.getElementById('cuin').select();">
							<a title="CUIN" onClick="despliegamodal5('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="text" name="ncuin" id="ncuin" style="width:33%;" value="<?php echo $_POST['ncuin'] ?>" readonly>
						</td>
					</tr>

				<?php
				}

				if ($buscarClasificador == '2') {
				?>
					<tr>
						<td style="width:7%;" class="saludo1">Bienes Transportables: </td>
						<td style="width:50%;" valign="middle">
							<input type="text" id="clasificador" name="clasificador" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event,2)" value="<?php echo $_POST['clasificador'] ?>" onClick="document.getElementById('clasificador').focus();document.getElementById('clasificador').select();">
							<a title="Cuentas presupuestales" onClick="despliegamodal3('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="text" name="nclasificador" id="nclasificador" style="width:33%;" value="<?php echo $_POST['nclasificador'] ?>" readonly>
						</td>
					</tr>
				<?php
				}

				if ($buscarClasificador == '3') {
				?>
					<tr>
						<td style="width:7%;" class="saludo1">Servicios: </td>
						<td style="width:50%;" valign="middle">
							<input type="text" id="clasificadorServicios" name="clasificadorServicios" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event,3)" value="<?php echo $_POST['clasificadorServicios'] ?>" onClick="document.getElementById('clasificadorServicios').focus();document.getElementById('clasificadorServicios').select();">
							<a title="Clasificador Servicios" onClick="despliegamodal4('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="text" name="nclasificadorServicios" id="nclasificadorServicios" style="width:33%;" value="<?php echo $_POST['nclasificadorServicios'] ?>" readonly>
						</td>
					</tr>
				<?php
				}
				?>
				<tr>
					<td style="width:7%;" class="saludo1">Porcentaje:</td>
					<td>
						<input id="valor" name="valor" type="text" value="<?php echo $_POST['valor']; ?>" style="width:10%;" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)"> %
					</td>
				</tr>
			</table>
			<?php

			//Saber si se va agregar CUIN, Bienes Transportable o Servicios
			$cuentaClasificadora;
			if (isset($_POST['cuin'])) {
				$cuentaClasificadora = $_POST['cuin'];
			} elseif (isset($_POST['clasificador'])) {
				$cuentaClasificadora = $_POST['clasificador'];
			} elseif (isset($_POST['clasificadorServicios'])) {
				$cuentaClasificadora = $_POST['clasificadorServicios'];
			} else {
				$cuentaClasificadora = '';
			}
			//var_dump($cuentaClasificadora);

		}
		if ($_POST['tipo'] == 'C') //**** COMPUESTO
		{
			//$linkbd=conectar_bd();
			?>
			<table class="inicio">
				<tr>
					<td colspan="3" class="titulos">Agregar Detalle Ingreso</td>
				</tr>
				<tr>
					<td style="width:7%;" class="saludo1">Concepto Contable:</td>
					<td style="width:50%;">
						<select name="concecont" id="concecont" style="width:62%;">
							<option value="-1">Seleccione ....</option>
							<?php
							$sqlr = "Select * from conceptoscontables  where modulo='4' and tipo='C' order by codigo";
							$resp = mysqli_query($linkbd, $sqlr);
							while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
								$i = $row[0];
								echo "<option value=$row[0] ";
								if ($i == $_POST['concecont']) {
									echo "SELECTED";
									$_POST['concecontnom'] = $row[0] . " - " . $row[3] . " - " . $row[1];
								}
								echo " >" . $row[0] . " - " . $row[3] . " - " . $row[1] . "</option>";
							}
							?>
						</select>
						<input id="concecontnom" name="concecontnom" type="hidden" value="<?php echo $_POST['concecontnom'] ?>">
					</td>
				</tr>
				<tr>
					<td style="width:7%;" class="saludo1">Cuenta presupuestal: </td>
					<td style="width:50%;" valign="middle">
						<input type="text" id="cuenta" name="cuenta" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">
						<input type="hidden" value="" name="bc" id="bc">
						<a title="Cuentas presupuestales" onClick="despliegamodal2('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
						<input type="text" name="ncuenta" id="ncuenta" style="width:33%;" value="<?php echo $_POST['ncuenta'] ?>" readonly>
					</td>
				</tr>

				<?php
				$buscarClasificador = '';

				$sqlr = "SELECT clasificadores FROM ccpetprogramarclasificadores WHERE cuenta = '" . $_POST['cuenta'] . "' ";

				$resp = mysqli_query($linkbd, $sqlr);

				$row = ($resp ? mysqli_fetch_row($resp) : null);

				if ($row[0] == '1') {
					//showmodal CUIN
					$buscarClasificador = '1';
				}

				if ($row[0] == '2') {
					//showmodal bienes transportables
					$buscarClasificador = '2';
				} elseif ($row[0] == '3') {
					//showmodal servicios

					$buscarClasificador = '3';
				}

				?>

				<?php
				if ($buscarClasificador == '1') {
				?>

					<tr>
						<td style="width:7%;" class="saludo1">CUIN: </td>
						<td style="width:50%;" valign="middle">
							<input type="text" id="cuin" name="cuin" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event,1)" value="<?php echo $_POST['cuin'] ?>" onClick="document.getElementById('cuin').focus();document.getElementById('cuin').select();">
							<a title="CUIN" onClick="despliegamodal5('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="text" name="ncuin" id="ncuin" style="width:33%;" value="<?php echo $_POST['ncuin'] ?>" readonly>
						</td>
					</tr>

				<?php
				} elseif ($buscarClasificador == '2') {
				?>
					<tr>
						<td style="width:7%;" class="saludo1">Bienes Transportables: </td>
						<td style="width:50%;" valign="middle">
							<input type="text" id="clasificador" name="clasificador" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event,2)" value="<?php echo $_POST['clasificador'] ?>" onClick="document.getElementById('clasificador').focus();document.getElementById('clasificador').select();">
							<a title="Cuentas presupuestales" onClick="despliegamodal3('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="text" name="nclasificador" id="nclasificador" style="width:33%;" value="<?php echo $_POST['nclasificador'] ?>" readonly>
						</td>
					</tr>
				<?php
				} elseif ($buscarClasificador == '3') {
				?>
					<tr>
						<td style="width:7%;" class="saludo1">Servicios: </td>
						<td style="width:50%;" valign="middle">
							<input type="text" id="clasificadorServicios" name="clasificadorServicios" style="width:10%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscacta2(event,3)" value="<?php echo $_POST['clasificadorServicios'] ?>" onClick="document.getElementById('clasificadorServicios').focus();document.getElementById('clasificadorServicios').select();">
							<a title="Clasificador Servicios" onClick="despliegamodal4('visible');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
							<input type="text" name="nclasificadorServicios" id="nclasificadorServicios" style="width:33%;" value="<?php echo $_POST['nclasificadorServicios'] ?>" readonly>
						</td>
					</tr>
				<?php
				}
				?>

				<tr>
					<td style="width:7%;" class="saludo1">Porcentaje:</td>
					<td style="width:50%;">
						<input id="valor" name="valor" type="text" value="<?php echo $_POST['valor']; ?>" style="width:10%;" onKeyUp="return tabular(event,this)" oneyPress="javascript:return solonumeros(event)">%
						<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()">
						<input type="hidden" value="0" name="agregadet">
					</td>
				</tr>
			</table>
			<?php
			//**** busca cuenta
			if ($_POST['bc'] != '') {
				$nresul = buscaNombreCuentaCCPET($_POST['cuenta'], '1');
				if ($nresul != '') {
					$_POST['ncuenta'] = $nresul;
			?>
					<script>
						document.getElementById('agregar').focus();
						document.getElementById('agregar').select();
					</script>
				<?php
				} else {
					$_POST['ncuenta'] = "";
				?>

			<?php
				}
			}

			//Saber si se va agregar CUIN, Bienes Transportable o Servicios
			$cuentaClasificadora;
			if (isset($_POST['cuin'])) {
				$cuentaClasificadora = $_POST['cuin'];
			} elseif (isset($_POST['clasificador'])) {
				$cuentaClasificadora = $_POST['clasificador'];
			} elseif (isset($_POST['clasificadorServicios'])) {
				$cuentaClasificadora = $_POST['clasificadorServicios'];
			} else {
				$cuentaClasificadora = '';
			}

			?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">Detalle Ingreso</td>
				</tr>
				<tr>
					<td class="titulos2">Cuenta</td>
					<td class="titulos2">Nombre Cuenta</td>
					<td class="titulos2">Concepto</td>
					<td class="titulos2">Cuenta Clasificadora</td>
					<td class="titulos2">Porcentaje</td>
					<td class="titulos2">
						<img src="imagenes/del.png">
						<input type='hidden' name='elimina' id='elimina'>
					</td>
				</tr>
				<?php

				if ($_POST['elimina'] != '') {
					$posi = $_POST['elimina'];
					unset($_POST['dcuentas'][$posi]);
					unset($_POST['dncuentas'][$posi]);
					unset($_POST['dconceptos'][$posi]);
					unset($_POST['dnconceptos'][$posi]);
					unset($_POST['dvalores'][$posi]);
					unset($_POST['cuentaClasificadora'][$posi]);
					$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
					$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
					$_POST['dconceptos'] = is_array($_POST['dconceptos']) ? array_values($_POST['dconceptos']) : null;
					$_POST['dnconceptos'] = is_array($_POST['dnconceptos']) ? array_values($_POST['dnconceptos']) : null;
					$_POST['dvalores'] = is_array($_POST['dvalores']) ? array_values($_POST['dvalores']) : null;
					$_POST['cuentaClasificadora'] = is_array($_POST['cuentaClasificadora']) ? array_values($_POST['cuentaClasificadora']) : null;
				}

				if ($_POST['agregadet'] == '1') {
					$cuentacred = 0;
					$cuentadeb = 0;
					$diferencia = 0;
					$_POST['dcuentas'][] = $_POST['cuenta'];
					$_POST['dncuentas'][] = $_POST['ncuenta'];
					$_POST['dconceptos'][] = $_POST['concecont'];
					$_POST['dnconceptos'][] = $_POST['concecontnom'];
					$_POST['dvalores'][] = $_POST['valor'];
					$_POST['cuentaClasificadora'][] = $cuentaClasificadora;
					$_POST['agregadet'] = $_POST[''];
				?>
					<script>
						//document.form2.cuenta.focus();	
						document.form2.concecont.select();
					</script>
				<?php
				}
				for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
					echo "
						<tr>
							<td class='saludo2'>
								<input name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "' type='text' size='18' readonly>
							</td>
							<td class='saludo2'>
								<input name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "' type='text' size='70' readonly>
							</td>
							<td class='saludo2'>
								<input name='dconceptos[]' value='" . $_POST['dconceptos'][$x] . "' type='hidden'>
								<input name='dnconceptos[]' value='" . $_POST['dnconceptos'][$x] . "' type='text' size='60' onDblClick='llamarventanadeb(this,$x)' readonly>
							</td>
							<td class='saludo2'>
								<input name='cuentaClasificadora[]' value='" . $_POST['cuentaClasificadora'][$x] . "' type='text' size='20' readonly>
							</td>
							<td class='saludo2'>
								<input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='text' size='5' onDblClick='llamarventanacred(this,$x)'  readonly>%
							</td>
							<td class='saludo2'>
								<a href='#' onclick='eliminar($x)'>
								<img src='imagenes/del.png'></a>
							</td>
						</tr>";
				}
				?>
				<tr></tr>
			</table>
		<?php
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
		$linkbd = conectar_v7();
		if ($_POST['nombre'] != "") {
			$nr = "1";
			if ($_POST['terceros'] != '') {
				$sqlr = "INSERT INTO tesoingresos_ica (codigo,nombre,tipo,estado,terceros)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[tipo]' ,'S','1')";
			} elseif ($_POST['regalias'] != '') {
				$sqlr = "INSERT INTO tesoingresos_ica (codigo,nombre,tipo,estado,terceros)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[tipo]' ,'S','R')";
			} else {
				$sqlr = "INSERT INTO tesoingresos_ica (codigo,nombre,tipo,estado,terceros)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[tipo]' ,'S','')";
				//echo $sqlr;
			}
			//echo "sqlr:".$sqlr;
			if (!mysqli_query($linkbd, $sqlr)) {
				echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
				//	 $e =mysql_error($respquery);
				echo "Ocurri� el siguiente problema:<br>";
				//echo htmlentities($e['message']);
				echo "<pre>";
				///echo htmlentities($e['sqltext']);
				// printf("\n%".($e['offset']+1)."s", "^");
				echo "</pre></center></td></tr></table>";
			} else {
				$fecha = date('Y-m-d h:i:s');
				$sqlr = "UPDATE tesoingresos_ica_precios SET estado='N' WHERE ingreso='$_POST[codigo]'";

				mysqli_query($linkbd, $sqlr);

				$sqlr = "INSERT INTO tesoingresos_ica_precios (ingreso,precio,fecha,estado) VALUES ('$_POST[codigo]',$_POST[precio],'$fecha','S')";

				mysqli_query($linkbd, $sqlr);

				echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Ingreso con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
				//**** simple
				if ($_POST['tipo'] == 'S') {
					//******
					$_POST['valor'] = 100;

					if ($cuentaClasificadora != '') {
						$sqlr = "INSERT INTO tesoingresos_ica_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,cuenta_clasificadora,estado)VALUES ('$_POST[codigo]','$_POST[concecont]','4', 'S', '$_POST[valor]', '$_POST[cuenta]',$cuentaClasificadora,'S')";
						//echo "sqlr:".$sqlr;
					} else {
						$sqlr = "INSERT INTO tesoingresos_ica_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,estado)VALUES ('$_POST[codigo]','$_POST[concecont]','4', 'S', '$_POST[valor]', '$_POST[cuenta]','S')";
						//echo "sqlr:".$sqlr;
					}

					if (!mysqli_query($linkbd, $sqlr)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						//echo "<table class='inicio'><tr><td class='saludo1'><center> Se ha almacenado el Detalle del Ingreso con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
						echo "<script>despliegamodalm('visible','1','Se ha almacenado el Detalle del Ingreso con Exito');</script>";
						//****
					}
				}

				//****COMPUESTO	
				if ($_POST['tipo'] == 'C') //**** COMPUESTO
				{
					//******
					for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
						$sqlr = "INSERT INTO tesoingresos_ica_det (codigo,concepto,modulo,tipoconce,porcentaje,cuentapres,cuenta_clasificadora,estado)VALUES ('$_POST[codigo]','" . $_POST['dconceptos'][$x] . "','4', 'C', '" . $_POST['dvalores'][$x] . "', '" . $_POST['dcuentas'][$x] . "','" . $_POST['cuentaClasificadora'][$x] . "','S')";

						if (!mysqli_query($linkbd, $sqlr)) {
							echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";

							echo "Ocurri� el siguiente problema:<br>";

							echo "<pre>";

							echo "</pre></center></td></tr></table>";
						} else {

							echo "<script>despliegamodalm('visible','1','Se ha almacenado el Detalle del Ingreso con Exito');</script>";
						}
					} //***** fin del for	
				}
			}
		} else {
			echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear el Centro Costo <img src='imagenes/confirm.png' ></center></td></tr></table>";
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