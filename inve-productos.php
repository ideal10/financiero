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
	<title>IDEAL 10 SAS - Almacen</title>
	<script>
		function validar() {
			//document.form2.action="contra-terceros.php";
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

			if (document.form1.precodigo.value != '' && document.form1.codigo.value != '' && document.form1.ncodigo.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form1.oculto.value = 2;
					document.form1.submit();
				}
			} else {
				alert('Faltan datos para completar');
				document.form1.codigo.focus();
				document.form1.codigo.select();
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
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'inve']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'inve']); ?>

	<span id="todastablas2"></span>
		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='inve-productos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='inve-buscaarticulos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">

			<form name="form1" method="post">
				<table class="inicio">
					<tr>
						<td colspan="4" class="titulos">Crear Productos y Servicios</td>
						<td class="cerrar"><a href="inve-articulos.php">Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1"><?php $dominio = 'UNSPSC';
											$clasificacion = buscadominiov2($dominio, '1');
											echo strtoupper($clasificacion); ?></td>
						<td>
							<select name="grupo" onChange="validar()">
								<option value=''>Seleccione ...</option>
								<?php
								$linkbd = conectar_bd();
								$sqlr = "Select * from productospaa  where tipo='1'  and estado='S' order by tipo,codigo asc";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($resp)) {
									$i = $row[0];
									echo "<option value=$row[0] ";
									if ($i == $_POST['grupo']) {
										echo "SELECTED";
									}
									echo " >" . $row[0] . " - " . substr($row[1], 0, 80) . "</option>";
								}
								?>
							</select>
						</td>
						<td class="saludo1"><?php $dominio = 'UNSPSC';
											$clasificacion = buscadominiov2($dominio, '2');
											echo strtoupper($clasificacion); ?></td>
						<td>
							<select name="segmento" onChange="validar()">
								<option value=''>Seleccione ...</option>
								<?php
								$linkbd = conectar_bd();
								$sqlr = "Select * from productospaa  where tipo='2' and padre='$_POST[grupo]' and estado='S' order by tipo,codigo asc";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($resp)) {
									$i = $row[0];
									echo "<option value=$row[0] ";
									if ($i == $_POST['segmento']) {
										echo "SELECTED";
									}
									echo " >" . $row[0] . " - " . substr($row[1], 0, 80) . "</option>";
								}
								?>
							</select>
						</td>
					</tr>
					<tr>
						<td class="saludo1"><?php $dominio = 'UNSPSC';
											$clasificacion = buscadominiov2($dominio, '3');
											echo strtoupper($clasificacion); ?></td>
						<td>
							<select name="familia" onChange="validar()">
								<option value=''>Seleccione ...</option>
								<?php
								$linkbd = conectar_bd();
								$sqlr = "Select * from productospaa  where tipo='3' and padre='$_POST[segmento]' and estado='S' order by tipo,codigo asc";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($resp)) {
									$i = $row[0];
									echo "<option value=$row[0] ";
									if ($i == $_POST['familia']) {
										echo "SELECTED";
									}
									echo " >" . $row[0] . " - " . substr($row[1], 0, 80) . "</option>";
								}
								?>
							</select>
						</td>
						<td class="saludo1"><?php $dominio = 'UNSPSC';
											$clasificacion = buscadominiov2($dominio, '4');
											echo strtoupper($clasificacion); ?></td>
						<td>
							<select name="clases" onChange="validar()">
								<option value=''>Seleccione ...</option>
								<?php
								$linkbd = conectar_bd();
								$sqlr = "Select * from productospaa  where tipo='4' and padre='$_POST[familia]' and estado='S' order by tipo,codigo asc";
								// echo $sqlr;
								$resp = mysql_query($sqlr, $linkbd);
								while ($row = mysql_fetch_row($resp)) {
									$i = $row[0];
									echo "<option value=$row[0] ";
									if ($i == $_POST['clases']) {
										echo "SELECTED";
										$_POST['precodigo'] = substr($_POST['clases'], 0, (strlen($_POST['clases']) - 2));
									}
									echo " >" . $row[0] . " - " . substr($row[1], 0, 80) . "</option>";
								}
								?>
							</select>
						</td>
					</tr>
					<tr>
						<td class="saludo1">Pre-Codigo:</td>
						<td>
							<input type="text" size='6' name="precodigo" value="<?php echo $_POST['precodigo'] ?>" readonly> <input type="text" size='2' name="codigo" value="<?php echo $_POST['codigo'] ?>" onBlur="documen.form1.submit()" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" maxlength="2">
						</td>
						<td class="saludo1">Nombre Producto</td>
						<td><input type="text" size='70' name="ncodigo" value="<?php echo $_POST['ncodigo'] ?>"><input name="oculto" type="hidden" value="1">
							<?php
							$linkbd = conectar_bd();
							$prec = $_POST['precodigo'] . '' . $_POST['codigo'];
							$sqlr = "Select count(*) from productospaa  where tipo='5' and codigo='$prec' and estado='S' ";
							//echo $sqlr;
							$resp = mysql_query($sqlr, $linkbd);
							while ($row = mysql_fetch_row($resp)) {
								$c = $row[0];
							}
							if ($c >= 1) {
							?>
								<script>
									alert("EL codigo " + <?php echo $prec ?> + " ya esta asignado a otro producto");
									document.form1.codigo.value = '';
									document.form1.codigo.focus();
								</script>
							<?php
							}
							?>
						</td>
					</tr>
				</table>
				<?php
				if ($_POST['oculto'] == '2') {
					$prec = $_POST['precodigo'] . '' . $_POST['codigo'];
					$linkbd = conectar_bd();
					$sqlr = "insert into productospaa  (codigo,nombre,tipo,padre,estado,sistema) values('$prec','$_POST[ncodigo]','5','$_POST[precodigo]','S','N')";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha Almacenado el Producto, <img src='imagenes\alert.png'> Error:" . mysql_error() . "</center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado con Exito el Producto $prec - $_POST[ncodigo] <img src='imagenes\confirm.png'></center></td></tr></table>";
					}
				}
				?>
			</form>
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