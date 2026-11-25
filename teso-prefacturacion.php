<?php
//Elaborado por Sergio Murillo - Desarrollador
require "comun.inc";
require "funciones.inc";
require "conversor.php";
$linkbd = conectar_bd();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 SAS - Tesoreria</title>

	<script language="JavaScript1.2">
		function excel() {
			document.form2.action = "csvfacturacion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function funcionmensaje() {
			var codigo = document.getElementById("codigo").value;
			document.location.href = "teso-prefacturacionver.php?cod=" + codigo;
		}

		function respuestaconsulta(pregunta) {
			switch (pregunta) {
				case "1":
					document.form2.oculto.value = 2;
					document.form2.submit();
					break;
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

		function despliegamodal2(_valor, v) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
				document.form2.submit();
			} else {
				if (v == 1) {
					document.getElementById('ventana2').src = "registro-ventana02.php?vigencia=" + document.form2.vigencia.value;
				} else if (v == 2) {
					document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=solicita";
				} else if (v == 3) {
					document.getElementById('ventana2').src = "registro-ventana03.php?vigencia=" + document.form2.vigencia.value;
				}

			}
		}

		function validar() {
			var vigini = document.getElementById("vigini").value;
			var vigfin = document.getElementById("vigfin").value;
			var tipomov = document.getElementById("tipomovimiento").value;
			if (tipomov == "101") {
				if (vigini != "" && vigfin != "") {
					if (vigfin < vigini) {
						despliegamodalm('visible', '2', 'La vigencia final no puede ser menor que la inicial');
					} else {
						document.form2.oculto.value = '1';
						document.form2.submit();
					}
				} else {
					document.form2.oculto.value = '1';
					document.form2.submit();
				}
			} else {
				document.form2.buscaproc.value = '1';
				document.form2.oculto.value = '1';
				document.form2.submit();
			}


		}

		function pdf() {
			document.form2.action = "pdffacturacion.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function seleccionarTodos(obj) {
			var totpredial = document.getElementById("totpredial");
			var totambiental = document.getElementById("totambiental");
			var totbomberil = document.getElementById("totbomberil");
			var total = document.getElementById("totalpred");
			//------ Arreglos de componentes 
			var listpredial = document.getElementsByName("predial[]");
			var listbomberil = document.getElementsByName("bomberil[]");
			var listambiental = document.getElementsByName("ambiental[]");
			var listotal = document.getElementsByName("total[]");

			var vartotpredial = 0;
			var vartotambiental = 0;
			var vartotbomberial = 0;
			var vartotal = 0;

			var checked = obj.checked;
			var checkboxes = document.getElementsByName("seleccion[]");
			if (checked) {
				document.getElementById("contadorChecks").value = checkboxes.length;
				for (var i = 0; i < checkboxes.length; i++) {
					checkboxes.item(i).checked = true;
					vartotpredial += parseFloat(listpredial.item(i).value);
					vartotambiental += parseFloat(listambiental.item(i).value);
					vartotbomberial += parseFloat(listbomberil.item(i).value);
					vartotal += parseFloat(listotal.item(i).value);
				}
			} else {
				document.getElementById("contadorChecks").value = 0;
				for (var i = 0; i < checkboxes.length; i++) {
					checkboxes.item(i).checked = false;
					vartotpredial = 0;
					vartotambiental = 0;
					vartotbomberial = 0;
					vartotal = 0;
				}
			}
			totpredial.value = vartotpredial;
			totambiental.value = vartotambiental;
			totbomberil.value = vartotbomberial;
			total.value = vartotal;

		}

		function asignaValor(obj) {
			document.getElementById("vigfin").value = obj.value;
		}

		function acumular(obj, indice) {
			var totpredial = document.getElementById("totpredial");
			var totambiental = document.getElementById("totambiental");
			var totbomberil = document.getElementById("totbomberil");
			var total = document.getElementById("totalpred");
			//------ Arreglos de componentes 
			var listpredial = document.getElementsByName("predial[]");
			var listbomberil = document.getElementsByName("bomberil[]");
			var listambiental = document.getElementsByName("ambiental[]");
			var listotal = document.getElementsByName("total[]");

			var vartotpredial = parseFloat(totpredial.value);
			var vartotambiental = parseFloat(totambiental.value);
			var vartotbomberial = parseFloat(totbomberil.value);
			var vartotal = parseFloat(total.value);

			var valactcontador = parseInt(document.getElementById("contadorChecks").value);
			if (obj) {
				document.getElementById("contadorChecks").value = valactcontador + 1;
				vartotpredial += parseFloat(listpredial.item(indice).value);
				vartotambiental += parseFloat(listambiental.item(indice).value);
				vartotbomberial += parseFloat(listbomberil.item(indice).value);
				vartotal += parseFloat(listotal.item(indice).value);
			} else {
				document.getElementById("contadorChecks").value = valactcontador - 1;
				vartotpredial -= parseFloat(listpredial.item(indice).value);
				vartotambiental -= parseFloat(listambiental.item(indice).value);
				vartotbomberial -= parseFloat(listbomberil.item(indice).value);
				vartotal -= parseFloat(listotal.item(indice).value);
			}

			totpredial.value = vartotpredial;
			totambiental.value = vartotambiental;
			totbomberil.value = vartotbomberial;
			total.value = vartotal;
		}

		function acumularPorPredio(indice, objcheck, obj) {
			var json = eval(obj);
			var checkboxes = document.getElementsByName("seleccion[]");
			//------ Arreglos de componentes 
			var listpredial = document.getElementsByName("predial[]");
			var listbomberil = document.getElementsByName("bomberil[]");
			var listambiental = document.getElementsByName("ambiental[]");
			var listotal = document.getElementsByName("total[]");

			var totpredial = document.getElementById("totpredial");
			var totambiental = document.getElementById("totambiental");
			var totbomberil = document.getElementById("totbomberil");
			var total = document.getElementById("totalpred");

			var vartotpredial = parseFloat(listpredial.item(indice).value);
			var vartotambiental = parseFloat(listambiental.item(indice).value);
			var vartotbomberial = parseFloat(listbomberil.item(indice).value);
			var vartotal = parseFloat(listotal.item(indice).value);

			var estado = false;

			if (objcheck.checked) {
				estado = true;
				vartotpredial += parseFloat(json.predial);
				vartotbomberial += parseFloat(json.bomberil);
				vartotambiental += parseFloat(json.ambiental);
				vartotal += parseFloat(json.total);

			} else {
				estado = false;
				vartotpredial -= parseFloat(json.predial);
				vartotbomberial -= parseFloat(json.bomberil);
				vartotambiental -= parseFloat(json.ambiental);
				vartotal -= parseFloat(json.total);

			}
			listpredial.item(indice).value = vartotpredial;
			listambiental.item(indice).value = vartotambiental;
			listbomberil.item(indice).value = vartotbomberial;
			listotal.item(indice).value = vartotal;
			if (checkboxes.item(indice).checked) {
				totpredial.value = vartotpredial;
				totambiental.value = vartotambiental;
				totbomberil.value = vartotbomberial;
				total.value = vartotal;
			}


		}

		function guardar() {
			var contador = document.getElementById("contadorChecks").value;
			if (contador > 0) {
				despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
			} else {
				despliegamodalm('visible', '2', 'Debe seleccionar por lo menos un predio');
			}
		}

		function buscarProceso() {
			document.form2.oculto.value = '1';
			document.form2.buscaproc.value = '1';
			document.form2.submit();

		}
	</script>
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script src="css/programas.js"></script>
	<script src="css/funciones.js"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />

	<script>
		$(window).load(function() {
			$('#cargando').hide();
		});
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
			<button type="button" onclick="location.href='teso-prefacturacion.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscaprefacturacion.php'" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" <?php if ($_POST['oculto'] == 2) { ?> onClick="pdf()" <?php } ?> class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
			<button type="button" onClick="excel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar CSV</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='teso-gestionpredial.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
			$vigencia = $_SESSION['vigencia'];
			$vact = $_SESSION['vigencia'];
			$_POST['fechaact']  = date("d/m/Y");
			$sql = "SELECT MAX(codigo_factura) FROM tesoprefacturacion";
			$res = mysql_query($sql, $linkbd);
			$row = mysql_fetch_row($res);
			$_POST['codigo'] = $row[0] + 1;
			if (empty($_POST['tipomovimiento'])) {
				$_POST['tipomovimiento'] = "101";
			}

			?>
			<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
				<img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
			</div>
			<form name="form2" method="post" action="teso-prefacturacion.php">

				<table class="inicio">
					<tr>
						<td class="titulos" style="width:100%;">.: Tipo de Movimiento
							<select name="tipomovimiento" id="tipomovimiento" onKeyUp="return tabular(event,this)" onChange="document.form2.submit()" style="width:20%;">
								<?php
								$user = $_SESSION['cedulausu'];
								$sql = "SELECT * from permisos_movimientos WHERE usuario='$user' AND estado='T' ";
								$res = mysql_query($sql, $linkbd);
								$num = mysql_num_rows($res);
								if ($num == 1) {
									$sqlr = "select * from tipo_movdocumentos where estado='S' and modulo=4 AND (id='1' OR id='3')";
									$resp = mysql_query($sqlr, $linkbd);
									while ($row = mysql_fetch_row($resp)) {
										if ($_POST['tipomovimiento'] == $row[0] . $row[1]) {
											echo "<option value='$row[0]$row[1]' SELECTED >$row[0]$row[1]-$row[2]</option>";
										} else {
											echo "<option value='$row[0]$row[1]'>$row[0]$row[1]-$row[2]</option>";
										}
									}
								} else {
									$sql = "SELECT codmov,tipomov from permisos_movimientos WHERE usuario='$user' AND estado='S' AND modulo='4' AND transaccion='THH' ";
									$res = mysql_query($sql, $linkbd);
									while ($row = mysql_fetch_row($res)) {
										if ($_POST['tipomovimiento'] == $row[0]) {
											echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
										} else {
											echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
										}
									}
								}

								?>
							</select>
						</td>
						<td style="width:80%;">
						</td>
					</tr>
				</table>

				<table class="inicio">
					<tr>
						<td class="titulos" colspan="11">Proceso de Pre-facturacion</td>
						<td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
					</tr>
					<tr>
					<tr>
						<td class="saludo3" style="width: 10%">Codigo: </td>
						<td style="width:6%;"><input name="codigo" type="text" value="<?php echo $_POST['codigo']; ?>" id="codigo" <?php if ($_POST['tipomovimiento'] == "101") {
																																		echo "style='width: 90%; ' readonly";
																																	} else {
																																		echo "style='width: 70%' onBlur='buscarProceso()' ";
																																	} ?> /> <?php if ($_POST['tipomovimiento'] != "101") {
																																				echo "<a href='#' onClick='' title='Buscar Proceso Prefacturacion'><img src='imagenes/find02.png' style='width:20px;'></a>";
																																			} ?> </td>
						<td class="saludo3" style="width: 10%"> <?php if ($_POST['tipomovimiento'] == "101") {
																	echo "Fecha de facturacion:";
																} else {
																	echo "Fecha de reversion";
																} ?></td>
						<td style="width:13%;"><input name="fechaact" type="text" value="<?php echo $_POST['fechaact'] ?>" id="fc_1198971545" title="DD/MM/YYYY" style="width:80%;" readonly />&nbsp;<a style="cursor:pointer;" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px;" /></a></td>
						<?php if ($_POST['tipomovimiento'] == "101") {  ?>
							<td class="saludo3" style="width: 10%">Deuda desde vigencia: </td>
							<td style="width: 7%">
								<select id="vigini" name="vigini" style="width:95%">
									<option value="">Seleccione...</option>
									<?php
									for ($i = 1995; $i < date('Y'); $i++) {
										if ($_POST['vigini'] == $i)
											echo "<option value='" . $i . "' selected>" . $i . "</option> ";
										else
											echo "<option value='" . $i . "'>" . $i . "</option> ";
									}
									?>
								</select>
							</td>
							<td class="saludo3" style="width: 10%">Deuda hasta vigencia: </td>
							<td style="width: 7%">
								<select id="vigfin" name="vigfin" style="width:95%">
									<?php
									if (empty($_POST['vigfin'])) {
										$_POST['vigfin'] = date("Y");
									}
									for ($i = 1995; $i <= date('Y'); $i++) {
										if ($_POST['vigfin'] == $i)
											echo "<option value='" . $i . "' selected>" . $i . "</option> ";
										else
											echo "<option value='" . $i . "'>" . $i . "</option> ";
									}
									?>
								</select>
							</td>
							<td class="saludo3" style="width: 10%">Zona: </td>
							<td style="width: 15%">
								<?php
								$sqlz = "SELECT id,nombre from zonas WHERE estado='S' ";
								$resz = mysql_query($sqlz, $linkbd);
								echo "<select name='zona' id='zona' style='width:95%'> ";
								echo "<option value='' >Seleccione...</option>";
								while ($rowz = mysql_fetch_row($resz)) {
									if ($_POST['zona'] == $rowz[0])
										echo "<option value='$rowz[0]' SELECTED>$rowz[1]</option>";
									else
										echo "<option value='$rowz[0]'>$rowz[1]</option>";
								}
								echo "</select> ";
								?>
							</td>
						<?php } ?>

						<td>

							<input type="button" name="buscar" value="  Buscar  " onClick="validar()" style="margin-left: 10%">
							<input name="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
						</td>
					</tr>
				</table>
				<?php
				if ($_POST['buscaproc'] == "1") {
					$_POST['codcatastral']  = [];
					$_POST['terceros'] = [];
					$_POST['nterceros'] = [];
					$_POST['predial'] = [];
					$_POST['ambiental'] = [];
					$_POST['bomberil'] = [];
					$_POST['total'] = [];
					$_POST['rangovig'] = [];
					$_POST['tipo'] = [];

					$sql = "SELECT rangovigencia,codcatastral,predial,bomberil,ambiental,valortotal,tercero,tipo FROM tesoprefacturacion_det WHERE tesoprefacturacion_det.codigo_factura='$_POST[codigo]' AND NOT EXISTS(SELECT 1 FROM tesoprefacturacion WHERE tesoprefacturacion.codigo_factura = tesoprefacturacion_det.codigo_factura AND tesoprefacturacion.tipomov='301') ";
					$res = mysql_query($sql, $linkbd);
					while ($row = mysql_fetch_row($res)) {
						$_POST['rangovig'][] = $row[0];
						$_POST['codcatastral'][] = $row[1];
						$_POST['predial'][] = $row[2];
						$_POST['bomberil'][] = $row[3];
						$_POST['ambiental'][] = $row[4];
						$_POST['total'][] = $row[5];
						$_POST['terceros'][] = $row[6];
						$_POST['nterceros'][] = buscatercero($row[6]);
						$_POST['tipo'][] = $row[7];
					}
					$_POST['buscaproc'] = "";
				}

				?>

				<!-- Variables Ocultas Necesarias para ejecutar el metodo de funciones.inc -->
				<input type="hidden" name="basepredial" id="basepredial" value="<?php echo $_POST['basepredial']; ?>" />
				<input type="hidden" name="basepredialamb" id="basepredialamb" value="<?php echo $_POST['basepredialamb']; ?>" />
				<input type="hidden" name="aplicapredial" id="aplicapredial" value="<?php echo $_POST['aplicapredial']; ?>" />
				<input type="hidden" name="vigmaxdescint" id="vigmaxdescint" value="<?php echo $_POST['vigmaxdescint']; ?>" />
				<input type="hidden" name="porcdescint" id="porcdescint" value="<?php echo $_POST['porcdescint']; ?>" />
				<input type="hidden" name="aplicadescint" id="aplicadescint" value="<?php echo $_POST['aplicadescint']; ?>" />
				<input type="hidden" name="fecha" id="fecha" value="<?php echo $_POST['fecha']; ?>" />
				<input type="hidden" name="fechaav" id="fechaav" value="<?php echo $_POST['fechaav']; ?>" />
				<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia']; ?>" />
				<input type="hidden" name="tasamora" id="tasamora" value="<?php echo $_POST['tasamora']; ?>" />
				<input type="hidden" name="tasa" id="tasa" value="<?php echo $_POST['tasa']; ?>" />
				<input type="hidden" name="descuento" id="descuento" value="<?php echo $_POST['descuento']; ?>" />
				<input type="hidden" name="catastral" id="catastral" value="<?php echo $_POST['catastral']; ?>" />
				<input type="hidden" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero']; ?>" />
				<input type="hidden" name="tercero" id="tercero" value="<?php echo $_POST['tercero']; ?>" />
				<input type="hidden" name="direccion" id="direccion" value="<?php echo $_POST['direccion']; ?>" />
				<input type="hidden" name="avaluo2" id="avaluo2" value="<?php echo $_POST['avaluo2']; ?>" />
				<input type="hidden" name="vavaluo" id="vavaluo" value="<?php echo $_POST['vavaluo']; ?>" />
				<input type="hidden" name="tipop" id="tipop" value="<?php echo $_POST['tipop']; ?>" />
				<input type="hidden" name="rangos" id="rangos" value="<?php echo $_POST['rangos']; ?>" />
				<input type="hidden" name="estrato" id="estrato" value="<?php echo $_POST['estrato']; ?>" />
				<input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1']; ?>" />
				<input type="hidden" name="var2" id="var2" value="<?php echo $_POST['var2']; ?>" />
				<input type="hidden" name="contadorChecks" id="contadorChecks" value="0" />
				<input type="hidden" name="buscaproc" id="buscaproc" value="<?php echo $_POST['buscaproc']; ?>" />

				<div class="subpantallac" style="height:50%; overflow-x:hidden;">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="16">Predios Encontrados</td>
						</tr>
						<tr>
							<td class='titulos2'><input type="checkbox" name="todos" id="todos" onClick="seleccionarTodos(this)" <?php if (!empty($_POST['todos'])) {
																																		echo "CHECKED";
																																	} ?> /></td>
							<td class='titulos2'><img src='imagenes/plus.gif'></td>
							<td class="titulos2">Vigencias</td>
							<td class="titulos2">Cod Catastral</td>
							<td class="titulos2">ID. Tercero</td>
							<td class="titulos2">Tercero</td>
							<td class="titulos2">Tipo</td>
							<td class="titulos2">Predial</td>
							<td class="titulos2">Sobretasa Bomberial</td>
							<td class="titulos2">Sobretasa Ambiental</td>
							<td class="titulos2">Valor Total</td>
						</tr>

						<?php
						// --------------------- FUNCIONES -------------------
						function limpiaNumero($numero)
						{
							$num = 0;
							$conca = "";
							for ($i = 0; $i < strlen($numero); $i++) {
								if ($numero[$i] != 0) {
									break;
								} else {
									$num++;
								}
							}
							return substr($numero, $num) . "-" . $num;
						}
						// --------------------- FIN / FUNCIONES -------------------
						?>

						<?php
						ini_set('max_execution_time', 7200);

						if (empty($_POST['totpredial'])) {
							$_POST['totpredial'] = 0;
						}

						if (empty($_POST['totambiental'])) {
							$_POST['totambiental'] = 0;
						}

						if (empty($_POST['totbomberil'])) {
							$_POST['totbomberil'] = 0;
						}

						if (empty($_POST['totalpred'])) {
							$_POST['totalpred'] = 0;
						}
						if ($_POST['oculto'] == 1) {
							$np = 0;
							if ($_POST['tipomovimiento'] == "101") {
								$sqlr = "select tesopredios.cedulacatastral,tesopredios.exonerado from tesopredios where tesopredios.estado!='N' AND tesopredios.zona='$_POST[zona]' GROUP BY tesopredios.cedulacatastral HAVING tesopredios.cedulacatastral!='' ";
								$res = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($res)) {
									$sql = "select COUNT(*) from tesoprediosavaluos where tesoprediosavaluos.codigocatastral='$row[0]' AND tesoprediosavaluos.vigencia IN ('$_POST[vigini]','$_POST[vigfin]') AND tesoprediosavaluos.pago='N'";
									//echo $sql;
									$resc = mysql_query($sql, $linkbd);
									$rowc = mysql_num_rows($resc);
									$cond1 = $_POST['vigini'] == "" ? true : false;
									$cond2 = $_POST['vigfin'] == "" ? true : false;

									$vacios = $cond1 && $cond2;
									$novacios = $cond1 xor $cond2;
									$convalor = false;

									if ($vacios) {
										$compara = 0;
									}

									if ($novacios) {
										$compara = 1;
									}

									if (!$vacios && !$novacios) {
										$compara = 2;
									}
									//var_dump($vacios , $novacios , $convalor, $cond1 , $cond2);
									if ($rowc == $compara) {
										if ($row[1] == 0)
											$arregloFinal = generaReporteSinPagos($row[0], $vigencia);
										$predial = 0;
										$bomberil = 0;
										$ambiental = 0;
										$total = 0;
										$tercero = "";
										$ntercero = "";
										$tipo = "";
										$arregloSerilizado = serialize($arregloFinal);
										echo "<input type='hidden' name='serializados[]' value='" . $arregloSerilizado . "' /> ";
										foreach ($arregloFinal as $key => $value) {

											$predial += $value["predial"];
											$bomberil += $value["bomberil"];
											$ambiental += $value["ambiental"];
											$total += $value["total"];
											$tercero = $value["tercero"];
											$ntercero = $value["ntercero"];
											$tipo = $value["tipopredio"];
										}
										$codcasarr = explode("-", limpiaNumero($row[0]));
										$codcas = $codcasarr[0];
										$numceros = $codcasarr[1];
										if ($total > 0) {
											$checked = "";
											$sqlvig = "SELECT CONCAT(MIN(vigencia),'-',MAX(vigencia)) FROM tesoprediosavaluos WHERE codigocatastral='$row[0]' AND pago='N' ";
											$resvig = mysql_query($sqlvig, $linkbd);
											$rangovigencia = mysql_fetch_row($resvig);
											if (!empty($_POST['seleccion'][$np])) {
												$checked = "CHECKED";
											}
											echo "<tr class='saludo3'>
									<td><input type='checkbox' name='seleccion[]' $checked onChange='acumular(this.checked,$np)' /></td>
									<td class='titulos2'>
										<a onClick='verDetallePreFactura($np, $codcas,$numceros," . json_encode($arregloFinal) . ")' style='cursor:pointer;'>
											<img id='img" . $np . "' src='imagenes/plus.gif'>
										</a>
									</td>
									<td><input type='hidden' class='inpnovisibles' name='rangovig[]' value='" . $rangovigencia[0] . "' readonly/>" . $rangovigencia[0] . "</td>
									<td><input type='hidden' name='codcatastral[]' value='" . $row[0] . "'/>$row[0]</td>
									<td>$tercero</td>
									<td>$ntercero</td>
									<td>$tipo</td>
									<td width='10%'><input type='text' class='inpnovisibles' name='predial[]' value='" . $predial . "' readonly/></td>
									<td width='10%'><input type='text' class='inpnovisibles' name='bomberil[]' value='" . $bomberil . "' readonly/></td>
									<td width='10%'><input type='text' class='inpnovisibles' name='ambiental[]' value='" . $ambiental . "' readonly/></td>
									<td width='10%'><input type='text' class='inpnovisibles' name='total[]' value='" . $total . "' readonly/></td>
								</tr>
								<tr>
									<td align='center'></td>
									<td colspan='13' align='right'>
										<div id='detalle" . $np . "' style='display:none;'></div>
									</td>
								</tr>";
										}
										$np += 1;
									}
								}
							} else {
								$_POST['contadorChecks'] = count((array) $_POST['codcatastral']);
								echo "<script>document.getElementById('codcatastral').value= '" . count((array) $_POST['codcatastral']) . "'; </script>";
								for ($i = 0; $i < count((array) $_POST['codcatastral']); $i++) {

									$arregloFinal = generaReporteSinPagos($_POST['codcatastral'][$i], $vigencia);
									$codcasarr = explode("-", limpiaNumero($_POST['codcatastral'][$i]));
									$codcas = $codcasarr[0];
									$numceros = $codcasarr[1];
									echo "<tr class='saludo3'>
									<td><input type='checkbox' name='seleccion[]' CHECKED readonly/></td>
									<td class='titulos2'>
										<a onClick='verDetallePreFactura($i, $codcas,$numceros," . json_encode($arregloFinal) . ")' style='cursor:pointer;'>
											<img id='img" . $i . "' src='imagenes/plus.gif'>
										</a>
									</td>
									<td><input type='hidden' class='inpnovisibles' name='rangovig[]' value='" . $_POST['rangovig'][$i] . "' readonly/>" . $_POST['rangovig'][$i] . "</td>
									<td><input type='hidden' name='codcatastral[]' value='" . $_POST['codcatastral'][$i] . "'/>" . $_POST['codcatastral'][$i] . "</td>
									<td><input type='hidden' name='terceros[]' value='" . $_POST['terceros'][$i] . "'/>" . $_POST['terceros'][$i] . "</td>
									<td><input type='hidden' name='nterceros[]' value='" . $_POST['nterceros'][$i] . "'/>" . $_POST['nterceros'][$i] . "</td>
									<td><input type='hidden' name='tipo[]' value='" . $_POST['tipo'][$i] . "'/>" . $_POST['tipo'][$i] . "</td>
									<td width='10%'><input type='text' class='inpnovisibles' name='predial[]' value='" . $_POST['predial'][$i] . "' readonly/></td>
									<td width='10%'><input type='text' class='inpnovisibles' name='bomberil[]' value='" . $_POST['bomberil'][$i] . "' readonly/></td>
									<td width='10%'><input type='text' class='inpnovisibles' name='ambiental[]' value='" . $_POST['ambiental'][$i] . "' readonly/></td>
									<td width='10%'><input type='text' class='inpnovisibles' name='total[]' value='" . $_POST['total'][$i] . "' readonly/></td>
								</tr>
								<tr>
									<td align='center'></td>
									<td colspan='13' align='right'>
										<div id='detalle" . $i . "' style='display:none;'></div>
									</td>
								</tr>";
								}
							}
						}


						?>
					</table>
				</div>

				<div class="subpantallac" style="height:10%; overflow:hidden;">
					<table class="inicio">
						<tr class="saludo3">
							<td width="60%"></td>
							<td width="10%"><input type="text" id="totpredial" name="totpredial" value="<?php echo $_POST['totpredial']; ?>" readonly /></td>
							<td width="10%"><input type="text" id="totbomberil" name="totbomberil" value="<?php echo $_POST['totbomberil']; ?>" readonly /></td>
							<td width="10%"><input type="text" id="totambiental" name="totambiental" value="<?php echo $_POST['totambiental']; ?>" readonly /></td>
							<td width="10%"><input type="text" id="totalpred" name="totalpred" value="<?php echo $_POST['totalpred']; ?>" readonly /></td>
						</tr>
					</table>
				</div>
				<div id="bgventanamodalm" class="bgventanamodalm">
					<div id="ventanamodalm" class="ventanamodalm">
						<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
						</IFRAME>
					</div>
				</div>

				<?php
				//------- GUARDANDO DATOS
				if ($_POST['oculto'] == 2) {
					preg_match("#([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})#", $_POST['fecha'], $fecha);
					$fecha = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
					$user = $_SESSION['nickusu'];
					$vigencia = $_SESSION['vigencia'];
					$rangovigencias = $_POST['vigini'] . " - " . $_POST['vigfin'];
					if ($_POST['tipomovimiento'] == "101") {
						$sql = "INSERT INTO tesoprefacturacion(codigo_factura, fecha_factura,rangovigencias,totpredial,totbomberil,totambiental,valortotal,tipomov,usuario,vigencia,estado) VALUES ($_POST[codigo],'$fecha','$rangovigencias'," . $_POST['totpredial'] . ", " . $_POST['totbomberil'] . "," . $_POST['totambiental'] . "," . $_POST['totalpred'] . ",'" . $_POST['tipomovimiento'] . "','$user','$vigencia','S')";

						$res = mysql_query($sql, $linkbd);
						if ($res) {
							for ($i = 0; $i < count((array) $_POST['seleccion']); $i++) {
								try {
									if (!empty($_POST['seleccion'])) {
										$codcatastral = $_POST['codcatastral'][$i];
										$sql = "INSERT INTO tesoprefacturacion_det (codigo_factura, rangovigencia, codcatastral, predial,bomberil,ambiental,valortotal,tipomov) VALUES ($_POST[codigo],'" . $_POST['rangovig'][$i] . "','" . $_POST['codcatastral'][$i] . "','" . $_POST['predil'][$i] . "','" . $_POST['bomberil'][$i] . "','" . $_POST['ambiental'][$i] . "','" . $_POST['total'][$i] . "','" . $_POST['tipomovimiento'] . "')";
										$res = mysql_query($sql, $linkbd);
										if (!$res) {
											echo "<script>despliegamodalm('visible','2','Error al insertar el registro $codcatastral'); </script>";
										} else {
											$id = mysql_insert_id($linkbd);
											registrarDetallePredial($i, $id);
										}
									}
								} catch (Exception $e) { //Excepcion
									echo "<script>despliegamodalm('visible','2','" . $e->getMessage() . "'); </script>";
								}
								echo "<script>despliegamodalm('visible','2','Se ha almacenado exitosamente el proceso'); </script>";
							}
						}
					} else {
						$sql = "INSERT INTO tesoprefacturacion(codigo_factura, fecha_factura,rangovigencias,totpredial,totbomberil,totambiental,valortotal,tipomov,usuario,vigencia,estado) VALUES ($_POST[codigo],'$fecha','$rangovigencias',0, 0,0,0,'" . $_POST['tipomovimiento'] . "','$user','$vigencia','R')";
						$res = mysql_query($sql, $linkbd);
						if ($res) {
							echo "<script>despliegamodalm('visible','2','Se ha reversado exitosamente el proceso'); </script>";
						} else {
							echo "<script>despliegamodalm('visible','2','Error al reversar el registro'); </script>";
						}
					}
				}

				function registrarDetallePredial($ind, $iddet)
				{
					global $linkbd;
					$objunserializado = unserialize($_POST['serializados'][$ind]);
					for ($i = 0; $i < count(is_array($objunserializado ?? null) ? $objunserializado : []); $i++) {

						$codcatastral = $objunserializado[$i]["catastro"];
						$predial = $objunserializado[$i]["predial"];
						$bomberil = $objunserializado[$i]["bomberil"];
						$ambiental = $objunserializado[$i]["ambiental"];
						$total = $objunserializado[$i]["total"];
						$vigencia = $objunserializado[$i]["vigencia"];

						$sql = "INSERT INTO tesoprefacturacion_predial(codigo_det,codcatastral,vigencia,predial,descpredial,intpredial,bomberil,intbomberil,ambiental,intambiental,descuentos,total) VALUES ($iddet,'$codcatastral','$vigencia',$predial,0,0,$bomberil,0,$ambiental,0,0,$total)";
						$res = mysql_query($sql, $linkbd);
						if (!$res) {
							echo "<script>despliegamodalm('visible','2','Error al insertar el registro $codcatastral'); </script>";
							break;
						}
					}
				}
				?>
			</form>
		</td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>