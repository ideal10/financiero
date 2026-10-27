<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>:: IDEAL 10 - Parametrización</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="node_modules/sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function guardar() {
			if (document.getElementById('cotcant').value != "0") {
				Swal.fire({
					icon: 'question',
					title: '¿Seguro que quieres guardar la información?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed) {
							document.form2.oculto.value = "2";
							document.form2.submit();
						} else if (result.isDenied) {
							Swal.fire({
								icon: 'info',
								title: 'No se guardo la información',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Falta información para poder guardar',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}

		function buscactac(e) {
			if (document.form2.cuentacerrar.value != "") {
				document.form2.bcr.value = '1';
				document.form2.submit();
			}
		}

		function buscactacr(e) {
			if (document.form2.cuentacierre.value != "") {
				document.form2.bcre.value = '1';
				document.form2.submit();
			}
		}

		function buscactat(e) {
			if (document.form2.cuentatras.value != "") {
				document.form2.bct.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if ((document.form2.cuentacerrar.value != "") && (document.form2.cuentacierre.value != "") && (document.form2.cuentatras.value != "")) {
				document.form2.agregadet.value = "1";
				document.form2.submit()
			} else {
				Swal.fire({
					icon: 'error',
					title: 'Error!',
					text: 'Falta información para poder Agregar',
					confirmButtonText: 'Continuar',
					confirmButtonColor: '#FF121A',
					timer: 2500
				});
			}
		}

		function eliminar(variable) {
			Swal.fire({
				icon: 'question',
				title: '¿Esta Seguro de Eliminar?',
				showDenyButton: true,
				confirmButtonText: 'Eliminar',
				confirmButtonColor: '#01CC42',
				denyButtonText: 'Cancelar',
				denyButtonColor: '#FF121A',
			}).then(
				(result) => {
					if (result.isConfirmed) {
						document.form2.elimina.value = variable;
						document.form2.oculto.value = "6";
						document.form2.submit();
					}
				}
			)
		}

		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				let vigencia = document.form2.vigencia.value;
				let incuente = document.form2.cuentacerrar.value;
				switch (_nomve) {
					case "1":
						document.getElementById('ventana2').src = "cuentassiete-ventana.php?vigencia=" + vigencia + "&objeto=cuentacerrar&nobjeto=ncuentacerrar";
						break;
					case "2":
						document.getElementById('ventana2').src = "cuentassieteB-ventana.php?vigencia=" + vigencia + "&objeto=cuentacierre&nobjeto=ncuentacierre&indcuenta=" + incuente;
						break;
					case "3":
						document.getElementById('ventana2').src = "cuentaseis-ventana.php?vigencia=" + vigencia + "&objeto=cuentatras&nobjeto=ncuentatras";;
						break;
				}

			}
		}

		function despliegamodalm(_valor, _tip, mensa, pregunta) {
			document.getElementById("bgventanamodalm").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventanam').src = "";
				switch (document.getElementById('valfocus').value) {
					case "1":
						document.getElementById('valfocus').value = '0';
						document.getElementById('cuentacerrar').focus();
						document.getElementById('cuentacerrar').select();
						break;
					case "2":
						document.getElementById('valfocus').value = '0';
						document.getElementById('cuentacierre').focus();
						document.getElementById('cuentacierre').select();
						break;
					case "3":
						document.getElementById('valfocus').value = '0';
						document.getElementById('cuentatras').focus();
						document.getElementById('cuentatras').select();
						break;
				}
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

		function respuestaconsulta(estado, pregunta) {
			switch (estado) {
				case "1":
					document.form2.oculto.value = "2";
					document.form2.submit();
					break;
				case "2":
					document.form2.oculto.value = "6";
					document.form2.submit();
					break;
			}
			switch (pregunta) {
				case "1":
					break;
				case "2":
					break;
			}
		}

		function funcionmensaje() {
			document.location.href = "cont-.php";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("para");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("para"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("cont"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
	</div>
	<form name="form2" method="post" action="cont-parametroscierrecostos.php">
		<input type="hidden" name="valfocus" id="valfocus" value="0" />
		<?php
		if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
			$_POST['dcuentacierre'] = [];
			$_POST['dcuentacerrar'] = [];
			$_POST['dcuentatras'] = [];
			$sqlr = "SELECT * FROM contparametroscierrecostos";
			$res = mysqli_query($linkbd, $sqlr);
			while ($row = mysqli_fetch_row($res)) {
				$_POST['dcuentacerrar'][] = $row[0];
				$_POST['dcuentacierre'][] = $row[1];
				$_POST['dcuentatras'][] = $row[2];
			}
		}
		?>
		<table class="inicio ancho">
			<tr>
				<td class="titulos" colspan="4">:: Parametros de Cierre de Cuentas de Costos</td>
				<td class="cerrar" style="width:7%" onClick="location.href='para-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="saludo1" style="width:15%;">:: Cuenta a Cerrar:</td>
				<td style="width:15%;">
					<input type="text" name="cuentacerrar" id="cuentacerrar" style="width:100%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="buscactac(event)" value="<?php echo $_POST['cuentacerrar'] ?>" title='cuenta contable' class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible','1');">
				</td>
				<td><input type="text" name="ncuentacerrar" id="ncuentacerrar" value="<?php echo $_POST['ncuentacerrar'] ?>" style="width:100%;" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta de Cierre :</td>
				<td><input type="text" id="cuentacierre" name="cuentacierre" style="width:100%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="buscactacr(event)" value="<?php echo $_POST['cuentacierre'] ?>" title='cuenta contable' class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible','2');"></td>
				<td><input id="ncuentacierre" name="ncuentacierre" type="text" value="<?php echo $_POST['ncuentacierre'] ?>" style="width:100%;" readonly></td>
			</tr>
			<tr>
				<td class="saludo1">:: Cuenta de Traslado:</td>
				<td><input type="text" id="cuentatras" name="cuentatras" style="width:100%;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onchange="buscactat(event)" value="<?php echo $_POST['cuentatras'] ?>" title='cuenta contable' class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible','3');"></td>
				<td><input id="ncuentatras" name="ncuentatras" type="text" value="<?php echo $_POST['ncuentatras'] ?>" style="width:100%;" readonly></td>
				<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="agregardetalle()">Agregar</em></td>

			</tr>
		</table>
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="bcr" id="bcr" value="0" />
		<input type="hidden" name="bcre" id="bcre" value="0" />
		<input type="hidden" name="bct" id="bct" value="0">
		<input type="hidden" name="cotcant" id="cotcant" value="<?php echo $_POST['cotcant']; ?>" />
		<input type="hidden" name="elimina" id="elimina" value="<?php echo $_POST['elimina']; ?>" />
		<input type="hidden" name="vigencia" id="vigencia" value="<?php echo $_SESSION['vigencia'] ?>">
		<input type="hidden" name="agregadet" id="agregadet" value="<?php echo $_SESSION['agregadet'] ?>">
		<div class="subpantalla" style="height:61%; width:99.6%; overflow-x:hidden;">
			<?php
			if ($_POST['bcr'] == 1) {
				$nresul = existecuentanicsp($_POST['cuentacerrar']);
				if ($nresul != '') {
					echo "
								<script>
									document.getElementById('bcr').value='';
									document.getElementById('ncuentacerrar').value='$nresul';
								</script>";
				} else {
					echo "
							<script>
								document.getElementById('ncuentacerrar').value='';
								document.getElementById('bcr').value='';
								document.getElementById('valfocus').value='1';
								despliegamodalm('visible','2','Cuenta Incorrecta a Cerrar');
							</script>";
				}
			}
			if ($_POST['bcre'] == 1) {
				$nresul = existecuentanicsp($_POST['cuentacierre']);
				if ($nresul != '') {
					echo "
							<script>
								document.getElementById('bcre').value='';
								document.getElementById('ncuentacierre').value='$nresul';
							</script>";
				} else {
					echo "
							<script>
								document.getElementById('ncuentacierre').value='';
								document.getElementById('bcre').value='';
								document.getElementById('valfocus').value='2';
								despliegamodalm('visible','2','Cuenta Incorrecta de Cierre');
							</script>";
				}
			}
			if ($_POST['bct'] == 1) {
				$nresul = existecuentanicsp($_POST['cuentatras']);
				if ($nresul != '') {
					echo "
							<script>
								document.getElementById('bct').value='';
								document.getElementById('ncuentatras').value='$nresul';
							</script>";
				} else {
					echo "
							<script>
								document.getElementById('ncuentatras').value='';
								document.getElementById('bct').value='';
								document.getElementById('valfocus').value='3';
								despliegamodalm('visible','2','Cuenta Incorrecta de Traslado');
							</script>";
				}
			}
			if ($_POST['oculto'] == '6') {
				$posi = $_POST['elimina'];
				unset($_POST['dcuentacierre'][$posi]);
				unset($_POST['dcuentacerrar'][$posi]);
				unset($_POST['dcuentatras'][$posi]);
				$_POST['dcuentacierre'] = array_values($_POST['dcuentacierre']);
				$_POST['dcuentacerrar'] = array_values($_POST['dcuentacerrar']);
				$_POST['dcuentatras'] = array_values($_POST['dcuentatras']);
			}
			if ($_POST['agregadet'] == '1') {
				$_POST['dcuentacierre'][] = $_POST['cuentacierre'];
				$_POST['dcuentacerrar'][] = $_POST['cuentacerrar'];
				$_POST['dcuentatras'][] = $_POST['cuentatras'];
				$_POST['agregadet'] = 0;
			}
			echo "
						<table class='inicio'>
							<tr><td class='titulos' colspan='4'>Detalle Cuentas de Cierre de Costos</td></tr>
							<tr>
								<td class='titulos2'>Cuenta Cerrar</td>
								<td class='titulos2'>Cuenta Cierre</td>
								<td class='titulos2'>Cuenta Traslado</td>
								<td class='titulos2' style='width:5%;'>Eliminar</td>
							</tr>";
			$numctas = count($_POST['dcuentacierre']);
			echo "<script>document.getElementById('cotcant').value=$numctas;</script>";
			$co = "saludo1a";
			$co2 = "saludo2";
			for ($x = 0; $x < $numctas; $x++) {
				echo "
						<tr class='$co'>
							<td style='width:30%;'><input type='hidden' name='dcuentacerrar[]' value='" . $_POST['dcuentacerrar'][$x] . "'> " . $_POST['dcuentacerrar'][$x] . " - " . existecuentanicsp($_POST['dcuentacerrar'][$x]) . "</td>
							<td style='width:30%;'><input type='hidden' name='dcuentacierre[]' value='" . $_POST['dcuentacierre'][$x] . "'>" . $_POST['dcuentacierre'][$x] . " - " . existecuentanicsp($_POST['dcuentacierre'][$x]) . "</td>
								<td><input type='hidden' name='dcuentatras[]' value='" . $_POST['dcuentatras'][$x] . "'>" . $_POST['dcuentatras'][$x] . " - " . existecuentanicsp($_POST['dcuentatras'][$x]) . "</td>
							<td><a href='#' onclick='eliminar($x);'><img src='imagenes/del.png'></a></td>
						</tr>";
				$aux = $co;
				$co = $co2;
				$co2 = $aux;
			}
			echo "</table>";
			?>
		</div>
		<?php
		$oculto = $_POST['oculto'];
		if ($_POST['oculto'] == "2") {
			echo "<div class='subpantallac'>";
			//****CUENTA_COSTOS_CREDITO
			$sqlr = "delete from contparametroscierrecostos   ";
			mysqli_query($linkbd, $sqlr);
			$numctas = count($_POST['dcuentacierre']);
			for ($x = 0; $x < $numctas; $x++) {
				$sqlr = "insert into contparametroscierrecostos (cuentacerrar, cuentacierre, cuentatras) values ('" . $_POST['dcuentacerrar'][$x] . "','" . $_POST['dcuentacierre'][$x] . "','" . $_POST['dcuentatras'][$x] . "') ";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "
							<script>
								Swal.fire({
									icon: 'error',
									title: 'Error!',
									text: 'Manejador de Errores de la Clase BD, No se pudo ejecutar la petición',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							</script>";
				} else {
					echo "
							<script>
								Swal.fire({
									icon: 'success',
									title: 'Se ha Almacenado los Parametros de Cierre de Costos " . $_POST['dcuentacerrar'][$x] . " - " . $_POST['dcuentacierre'][$x] . " - " . $_POST['dcuentatras'][$x] . "',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 3000
								});
							</script>";
				}
			}
			echo "</div>";
		}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
				</IFRAME>
			</div>
		</div>
	</form>
</body>

</html>