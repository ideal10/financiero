<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>

<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Contabilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
	<link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
	<script>
		;

		function guardar() {
			if (document.form2.codigo.value != "") {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.codigo.focus();
				document.form2.codigo.select();
			}
		}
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

		function buscactac(e) {
			if (document.form2.cuentacerrar.value != "") {
				document.form2.bcr.value = '1';
				document.form2.submit();
			}
		}

		function buscactacr(e) {
			if (document.form2.cuentacierre.value != "") {
				//alert();
				document.form2.bcre.value = '1';
				document.form2.submit();
			}
		}

		function buscactat(e) {
			if (document.form2.cuentas.value != "") {
				document.form2.bct.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			//alert('valor'+valordeb);
			if (document.form2.cuentas.value != "") {
				document.form2.agregadet.value = 1;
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
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='cont-conceptosexogena.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='cont-buscaconceptosexogena.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='cont-buscaconceptosexogena.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td>
			<?php
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

			//echo  "oc".$_POST[oculto];
			if ($_POST['oculto'] == "") {
				$_POST['dcuentas'] = [];
				$_POST['dncuentas'] = [];
				$_POST['dtipos'] = [];
				$sqlr = "select * from  contexogenaconce_cab where codigo='$_GET[cod]'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$_POST['codigo'] = $row[0];
					$_POST['nombre'] = $row[1];
					$_POST['estado'] = $row[2];
				}
				$sqlr = "select * from  contexogenaconce_det where codigo='$_GET[cod]'";
				$res = mysqli_query($linkbd, $sqlr);
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					$_POST['dcuentas'][] = $row[1];
					$_POST['dncuentas'][] = buscacuenta($row[1]);
					$_POST['dtipos'][] = $row[2];
				}
			}
			if ($_POST['bct'] == '1') {
				$nresul = buscacuenta($_POST['cuentas']);

				if ($nresul != '') {
					$_POST['ncuentas'] = $nresul;
				} else {
					$_POST['ncuentas'] = "";
				}
			}
			?>
			<form name="form2" method="post" action="cont-editaconceptosexogena.php">
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="6">:: Conceptos Exogena</td>
						<td width="5%" class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Codigo:</td>
						<td valign="middle"><input type="text" id="codigo" name="codigo" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['codigo'] ?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();" readonly></td>
						<td class="saludo1">Nombre:</td>
						<td valign="middle"><input type="text" id="nombre" name="nombre" size="80"
								onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nombre'] ?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();"></td>
						<td class="saludo1">Estado:</td>
						<td valign="middle"><input type="text" id="estado" name="estado" size="5" value="<?php echo $_POST['estado'] ?>" readonly>
					</tr>
				</table>
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="6">:: Parametros de Cuentas</td>
						<td class="cerrar"><a href="cont-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">:: Cuenta:
						</td>
						<td><input type="text" id="cuentas" name="cuentas" size="8" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" onBlur="buscactat(event)" value="<?php echo $_POST['cuentas'] ?>" onClick="document.getElementById('cuentas').focus();document.getElementById('cuentas').select();" placeholder='cuenta contable'><input type="hidden" value="0" name="bct"><a href="#" onClick="mypop=window.open('cuentasgral-ventana.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=cuentas&nobjeto=ncuentas','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/find02.png" style="width:20px;" align="absmiddle" /></a> </td>
						<td><input id="ncuentas" name="ncuentas" type="text" value="<?php echo $_POST['ncuentas'] ?>" size="70" readonly></td>
						<td class="saludo1">Tipo:</td>
						<td><select name="debcred">
								<option value="1" <?php if ($_POST['debcred'] == '1') echo "SELECTED"; ?>>Debito</option>
								<option value="2" <?php if ($_POST['debcred'] == '2') echo "SELECTED"; ?>>Credito</option>
								<option value="3" <?php if ($_POST['debcred'] == '3') echo "SELECTED"; ?>>Saldo</option>
								<option value="3" <?php if ($_POST['debcred'] == '4') echo "SELECTED"; ?>>Deb/Cred</option>
							</select></td>
						<td> <input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()"><input type="hidden" value="0" name="agregadet"><input name="oculto" type="hidden" id="oculto" value="1"></td>
					</tr>
				</table>
				<div class="subpantalla">
					<table class="inicio">
						<tr>
							<td class="titulos" colspan="4">Detalle Cuentas Concepto</td>
						</tr>
						<tr>
							<td class="titulos2">Cuenta</td>
							<td class="titulos2">Nombre Cuenta</td>
							<td class="titulos2">Tipo</td>
							<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
						</tr>
						<?php
						// echo "bcr".$_POST[bcr];
						//  echo "bcre".$_POST[bcre];
						// echo "bct".$_POST[bct];
						if ($_POST['bct'] == 1) {
							$nresul = buscacuenta($_POST['cuentas']);
							if ($nresul != '') {
								$_POST['ncuentas'] = $nresul;
						?>
								<script>
									document.getElementById('ncuentas').value = '<?php echo $_POST['ncuentas'] ?>';
									document.getElementById('bct').value = '';
								</script>
							<?php
							} else {
								$_POST['ncuentas'] = "";
								//			  	 echo "bcr--".$_POST[bcr];
								//	  echo "bcre--".$_POST[bcre];
								// echo "bct--".$_POST[bct];
							?>
								<script>
									alert("Cuenta Incorrecta ");
									document.form2.cuentas.focus();
								</script>
						<?php
							}
						}

						if ($_POST['elimina'] != '') {
							//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
							$posi = $_POST['elimina'];
							unset($_POST['dcuentas'][$posi]);
							unset($_POST['dncuentas'][$posi]);
							unset($_POST['dtipos'][$posi]);
							$_POST['dcuentas'] = is_array($_POST['dcuentas']) ? array_values($_POST['dcuentas']) : null;
							$_POST['dncuentas'] = is_array($_POST['dncuentas']) ? array_values($_POST['dncuentas']) : null;
							$_POST['dtipos'] = is_array($_POST['dtipos']) ? array_values($_POST['dtipos']) : null;
						}
						if ($_POST['agregadet'] == '1') {
							$_POST['dcuentas'][] = $_POST['cuentas'];
							$_POST['dncuentas'][] = $_POST['ncuentas'];
							$_POST['dtipos'][] = $_POST['debcred'];
							//echo "numero ".$_POST[cuentacierre];	 		 
							$_POST['agregadet'] = 0;
						}
						$numctas = count((array) $_POST['dcuentas']);
						//echo "numero ".$numctas;
						$co = "saludo1";
						$co2 = "saludo2";
						$tipos = ['', 'Debito', 'Credito', 'Saldos'];
						for ($x = 0; $x < $numctas; $x++) {
							echo "<tr><td class='$co'><input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'> " . $_POST['dcuentas'][$x] . "</td><td class='$co'><input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'> " . $_POST['dncuentas'][$x] . "</td><td class='$co'><input type='hidden' name='dtipos[]' value='" . $_POST['dtipos'][$x] . "'> " . $tipos[$_POST['dtipos'][$x]] . "</td><td class='$co'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
							$aux = $co;
							$co = $co2;
							$co2 = $aux;
						}
						?>
					</table>
				</div>
			</form>
			<?php


			$oculto = $_POST['oculto'];
			if ($_POST['oculto'] == "2") {
			?>
				<div class="subpantallac">
					<?php

					$sqlr = "update contexogenaconce_cab set nombre='" . $_POST['nombre'] . "' where codigo='" . $_POST['codigo'] . "'";
					if (mysqli_query($linkbd, $sqlr)) {
						// echo "<div><div>sqlr:".$sqlr."</div></div>";

						$numctas = count((array) $_POST['dcuentas']);
						$sqlr = "delete from contexogenaconce_det where codigo='" . $_POST['codigo'] . "'";
						mysqli_query($linkbd, $sqlr);
						//echo "numero ".$numctas;
						for ($x = 0; $x < $numctas; $x++) {
							// echo "<div><div>sqlr:".$sqlr."</div></div>";
							$sqlr = "insert into contexogenaconce_det (codigo, cuenta, tipo,estado) values ('" . $_POST['codigo'] . "','" . $_POST['dcuentas'][$x] . "','" . $_POST['dtipos'][$x] . "','S') ";
							if (!mysqli_query($linkbd, $sqlr)) {
								echo "
			<script>
				Swal.fire({
					icon: 'error',
					title: 'Error en guardado de detalle'
				})
			</script>
		";
							} else {
								echo "
	<script>
		Swal.fire({
			icon: 'success',
			title: 'Guardado exitoso!',
			}).then((result) => {
			if (result.value) {
				document.location.href = 'cont-conceptosexogena.php';
			} 
		})
	</script>";
							}
						}
					?>
				</div>
		<?php
					} else {
						echo "
		<script>
			Swal.fire({
				icon: 'error',
				title: 'Error en guardado de detalle'
			})
		</script>
	";
					}
				}
		?>
		</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>
	</div>
	</div>
</body>

</html>