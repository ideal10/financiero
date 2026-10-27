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
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Contratacion</title>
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
			if (document.form2.documento.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
			}
		}

		function validar() {
			document.form1.submit();
		}

		function agregardetalle() {
			if (document.form1.cuenta.value != "") {
				document.form1.agregadet.value = 1;
				document.form1.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function agregaradqui() {
			if (document.form1.fecha.value != "") {
				document.form1.agregadetadq.value = 1;
				document.form1.submit();
			} else {
				alert("Falta informacion para poder Agregar");
			}
		}

		function eliminard(variable) {
			if (confirm("Esta Seguro de Eliminar " + variable)) {
				document.form1.eliminar.value = variable;
				//eli=document.getElementById(elimina);
				vvend = document.getElementById('eliminar');
				//eli.value=elimina;
				vvend.value = variable;
				// alert("Falta informacion para poder Agregar");
				document.form1.submit();
			}
		}

		function buscacta(e) {
			if (document.form1.cuenta.value != "") {
				document.form1.bc.value = '1';
				document.form1.submit();
			}
		}
	</script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("contra");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("contra"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Agenda</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('contra-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<div class="subpantalla" style="height:45%; width:99.5%; overflow-x:hidden">
		<form name="form1" method="post">
			<?php
			if ($_POST['oculto'] != '') {
				$_POST['dproductos'] = [];
				$_POST['dproductos'] = [];
				$_POST['adqproductos'][] = [];
				$_POST['adqindice'] = [];
				$_POST['adqdescripcion'] = [];
				$_POST['adqfecha'] = [];
				$_POST['adqprodtodos'] = [];
				$_POST['dtipos'] = [];
			}
			//**** busca cuenta
			if ($_POST['bc'] == '1') {
				$nresul = buscaproducto($_POST['cuenta']);
				if ($nresul != '') {
					$_POST['ncuenta'] = $nresul;
				} else {
					$_POST['ncuenta'] = "";
				}
			}
			?>
			<table class="inicio">
				<tr>
					<td colspan="8" class="titulos" style="width:90%">Adquisiciones Plan de Compras</td>
					<td class="cerrar"><a href="contra-principal.php"> Cerrar</a></td>
				</tr>
				<tr>
					<td class="saludo1" style="width:8%">Fecha Registro:</td>
					<td style="width:10%"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:85%"><a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
					<td class="saludo1" style="width:10%">Fecha Estimada Inicio Selecci&oacute;n:</td>
					<td style="width:15%"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:85%"><a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td>
					<td class="saludo1" style="width:10%">Modalidad Selecci&oacute;n:</td>
					<td style="width:25%">
						<select name="modalidad" style="width:100%">
							<option value=''>Seleccione ...</option>
							<?php
							$linkbd = conectar_bd();
							$sqlr = "Select * from dominios  where nombre_dominio='MODALIDAD_SELECCION' and (valor_final IS NULL or valor_final ='') order by valor_inicial asc";
							$resp = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($resp)) {
								$i = $row[0];
								echo "<option value=$row[0] ";
								if ($i == $_POST['modalidad']) {
									echo "SELECTED";
								}
								echo " >" . $row[0] . " - " . $row[2] . "</option>";
							}
							?>
						</select>
					</td>
					<td class="saludo1" style="width:10%">Duraci&oacute;n Contrato (Meses):</td>
					<td style="width:3%"><input name="duracion" type="text" id="duracion" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['duracion']; ?>" style="width:100%"></td>

				</tr>
				<tr>
					<td class="saludo1">Descripci&oacute;n:</td>
					<td colspan="3"><input name="descripcion" type="text" value="<?php echo $_POST['descripcion']; ?>" style="width:100%"></td>
					<td class="saludo1">Fuente Recurso:</td>
					<td>
						<select name="fuente" style="width:100%">
							<option value=''>Seleccione ...</option>
							<?php
							$linkbd = conectar_bd();
							$sqlr = "Select * from pptosidefrecursos   order by codigo asc";
							$resp = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($resp)) {
								$i = $row[0];
								echo "<option value=$row[0] ";
								if ($i == $_POST['fuente']) {
									echo "SELECTED";
								}
								echo " >" . $row[0] . " - " . $row[1] . "</option>";
							}
							?>
						</select>
					</td>
					<td class="saludo1">Valor Estimado</td>
					<td><input type="text" name="vlrestimado" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" value="<?php echo $_POST['vlrestimado']; ?>"></td>
				<tr>


				</tr>
				<tr>
					<td class="saludo1">Vlr Estimado Vig. Actual</td>
					<td><input type="text" name="vlrestimadoact" onKeyUp="return tabular(event,this)" onKeyPress="javascript:return solonumeros(event)" value="<?php echo $_POST['vlrestimadoact']; ?>"></td>
					<td class="saludo1">Requiere Vigencias Futuras:</td>
					<td>
						<select name="requierev">
							<option value=''>Seleccione ...</option>
							<?php
							$linkbd = conectar_bd();
							$sqlr = "Select * from dominios  where nombre_dominio='VIGENCIASF'   order by valor_inicial asc";
							$resp = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($resp)) {
								$i = $row[0];
								echo "<option value=$row[0] ";
								if ($i == $_POST['requierev']) {
									echo "SELECTED";
								}
								echo " >" . $row[2] . "</option>";
							}
							?>
						</select>
					</td>
					<td class="saludo1">Estado de Solicitud Vigencias Futuras:</td>
					<td>
						<select name="estadorequierev">
							<option value=''>Seleccione ...</option>
							<?php
							$linkbd = conectar_bd();
							$sqlr = "Select * from dominios  where nombre_dominio='ESTADO_VIGENCIASF'   order by valor_inicial asc";
							$resp = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($resp)) {
								$i = $row[0];
								echo "<option value=$row[0] ";
								if ($i == $_POST['estadorequierev']) {
									echo "SELECTED";
								}
								echo " >" . $row[2] . "</option>";
							}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<td colspan="9" class="titulos2">Productos Adquisici&oacute;n</td>
				</tr>
				<tr>
					<td class="saludo1">C&oacute;digo Producto:</td>
					<td valign="middle">
						<input type="text" id="cuenta" name="cuenta" onKeyPress="javascript:return solonumeros(event)"
							onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();" style="width:85%">
						<input type="hidden" value="0" name="bc">
						<a href="#" onClick="mypop=window.open('contra-productos-ventana.php','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>
					</td>
					<td colspan='3'>
						<input name="ncuenta" type="text" value="<?php echo $_POST['ncuenta'] ?>" readonly>
						<input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()">
						<input type="hidden" value="0" name="agregadet">
						<input type="button" name="agregaadq" value="Agregar Adquisicion" onClick="agregaradqui()">
						<input type="hidden" value="0" name="agregadetadq">
					</td>
				</tr>
			</table>
			<table class="inicio" style="width:50%">
				<tr>
					<td class="titulos2">Codigo</td>
					<td class="titulos2">Nombre</td>
					<td class="titulos2">Tipo</td>
					<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='eliminar' id='eliminar'></td>
				</tr>
				<?php
				if ($_POST['bc'] == '1') {
					$nresul = buscaproducto($_POST['cuenta']);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
				?><script>
							document.getElementById('agrega').focus();
							document.getElementById('agrega').select();
						</script><?php
								} else {
									$_POST['ncuenta'] = "";
									?><script>
							alert("Codigo Incorrect0");
							document.form2.cuenta.focus();
						</script><?php
								}
							}
							if ($_POST['eliminar'] != '') {
								$posi = $_POST['eliminar'];
								unset($_POST['dproductos'][$posi]);
								unset($_POST['dnproductos'][$posi]);
								unset($_POST['dtipos'][$posi]);
								$_POST['dproductos'] = array_values($_POST['dproductos']);
								$_POST['dnproductos'] = array_values($_POST['dnproductos']);
								$_POST['dtipos'] = array_values($_POST['dtipos']);
							}
							if ($_POST['agregadet'] == '1') {
								$_POST['dproductos'][] = $_POST['cuenta'];
								$_POST['dnproductos'][] = $_POST['ncuenta'];
								$nt = buscaproductotipo($_POST['cuenta']);
								$_POST['dtipos'][] = buscadominiov2("UNSPSC", $nt);
								$_POST['agregadet'] = 0;
							}
							$iter = 'saludo1';
							$iter2 = 'saludo2';
							for ($x = 0; $x < count($_POST['dproductos']); $x++) {
								echo "
					<tr class='$iter'>
						<td><input class='inpnovisibles' name='dproductos[]' value='" . $_POST['dproductos'][$x] . "' type='text' ' readonly></td>
						<td><input class='inpnovisibles' name='dnproductos[]'  value='" . $_POST['dnproductos'][$x] . "' type='text' readonly></td>
						<td><input class='inpnovisibles' name='dtipos[]' value='" . $_POST['dtipos'][$x] . "' type='text'  readonly></td>";

								echo "<td><a href='#' onclick='eliminard($x)'><img src='imagenes/del.png'></a></td></tr>";
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
									?>
			</table>
	</div>
	<div class="subpantallac" style="height:30%; width:99.5%; overflow-x:hidden">
		<table class="inicio">
			<tr>
				<td class="titulos" colspan="10">ADQUISICIONES</td>
			</tr>
			<tr>
				<td class="titulos2">Codigo UNSPSC</td>
				<td class="titulos2">Descripcion</td>
				<td class="titulos2">Fecha Estimada</td>
				<td class="titulos2">Duracion Estimada</td>
				<td class="titulos2">Modalidad Seleccion</td>
				<td class="titulos2">Fuente</td>
				<td class="titulos2">Vlr Estimado</td>
				<td class="titulos2">Vlr Estimado Vig Actual</td>
			</tr>
			<?php
			if ($_POST['agregadetadq'] == '1') {
				$indice = count($_POST['adqindice']);
				//	 echo "i:".$indice;
				$_POST['adqindice'][] = $indice;
				$_POST['adqdescripcion'][] = $_POST['descripcion'];
				$_POST['adqfecha'][] = $_POST['fecha2'];
				$_POST['adqduracion'][] = $_POST['duracion'];
				$_POST['adqmodalidad'][] = $_POST['modalidad'];
				$_POST['adqfuente'][] = $_POST['fuente'];
				$_POST['adqvlrestimado'][] = $_POST['vlrestimado'];
				$_POST['adqvlrvig'][] = $_POST['vlrestimadoact'];
				//echo "d:".$_POST[adqdetalles][$indice][1];	 
				for ($x = 0; $x < count($_POST['dproductos']); $x++) {
					$_POST['adqproductos'][$indice][$x] = $_POST['dproductos'][$x];
					// echo "<br>p:".$_POST[adqproductos][$indice][$x];  
				}
				$codigos = implode("<br>", $_POST['adqproductos'][$indice]);
				$_POST['adqprodtodos'][] = $codigos;
				//$nt=buscaproductotipo($_POST[cuenta]);
				// $_POST[dtipos][]=buscadominiov2("UNSPSC",$nt);
				$_POST['agregadetadq'] = 0;
			}
			$co = 'saludo1';
			$co2 = 'saludo2';
			for ($k = 0; $k < count($_POST['adqdescripcion']); $k++) {
				$codigos = $_POST['adqprodtodos'][$k];
				echo "<tr class='$co'><td><p>$codigos <input name='adqprodtodos[]' value='" . $_POST['adqprodtodos'][$k] . "' type='hidden' ></p></td><td><input name='adqindice[]' value='" . $_POST['adqindice'][$k] . "' type='hidden'><input name='adqdescripcion[]' value='" . $_POST['adqdescripcion'][$k] . "' type='hidden' >" . $_POST['adqdescripcion'][$k] . "</td><td><input name='adqfecha[]' value='" . $_POST['adqfecha'][$k] . "' type='hidden' >" . $_POST['adqfecha'][$k] . "</td><td><input name='adqduracion[]' value='" . $_POST['adqduracion'][$k] . "' type='hidden' >" . $_POST['adqduracion'][$k] . "</td><td><input name='adqmodalidad[]' value='" . $_POST['adqmodalidad'][$k] . "' type='hidden' >" . $_POST['adqmodalidad'][$k] . "</td><td><input name='adqfuente[]' value='" . $_POST['adqfuente'][$k] . "' type='hidden' >" . $_POST['adqfuente'][$k] . "</td><td><input name='adqvlrestimado[]' value='" . $_POST['adqvlrestimado'][$k] . "' type='hidden' >" . number_format($_POST['adqvlrestimado'][$k], 2) . "</td><td><input name='adqvlrvig[]' value='" . $_POST['adqvlrvig'][$k] . "' type='hidden' >" . number_format($_POST['adqvlrvig'][$k], 2) . "</td></tr>";
				$aux = $co;
				$co = $co2;
				$co2 = $aux;
			}
			?>
		</table>
	</div>
	</form>
	</td>
	</tr>
	</table>
</body>

</html>