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
	<title>:: SieS - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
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

		function pdf() {
			document.form2.action = "pdfbalance.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("presu");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("presu"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='presu-importacuentas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<form action="presu-importacuentas.php" method="post" enctype="multipart/form-data" name="form2">
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="6">.: Importar Plan de Cuentas Presupuestales</td>
				<td width="70" class="cerrar"><a href="presu-principal.php"> Cerrar</a></td>
			</tr>
			<tr>
				<td width="142" class="saludo1">Seleccione Archivo: </td>
				<td width="273">
					<input type="file" name="archivotexto" id="archivotexto">
				</td>

				<td width="100" class="saludo1">Vigencia:</td>
				<td width="453"><input name="vigencia" type="text" size="4" maxlength="4" value="<?php echo $_POST['vigencia'] ?>" onKeyUp="return tabular(event,this) " onKeyPress="javascript:return solonumeros(event)"> <input type="button" name="generar" value="Cargar" onClick="document.form2.submit()">
					<input name="oculto" type="hidden" value="1">
				</td>
			</tr>
			<tr>
				<td></td>
			</tr>
		</table>

		<div class="subpantalla" style="height:67.1%; width:99.6%; overflow-x:hidden;">
			<?php
			//**** para sacar la consulta del balance se necesitan estos datos ********
			//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				if (is_uploaded_file($_FILES['archivotexto']['tmp_name'])) {
					$archivo = $_FILES['archivotexto']['name'];
					$archivoF = "./archivos/$archivo";
					if (move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF)) {
						//echo "El archivo se subio correctamente";
					}
				}
				$linkbd = conectar_bd();
				//Borrar el balance de prueba anterior
				$sqlr = "Delete from pptocuentas where vigencia='$_POST[vigencia]'";
				//echo $sqlr;
				mysql_query($sqlr, $linkbd);
				$fich = $archivoF;
				//echo "Archivo: $fich <br>";
				$contenido = fopen($fich, "r+");
				$exito = 0;
				$errores = 0;
				echo "<table class='inicio'>";
				while (!feof($contenido)) {
					$buffer = fgets($contenido, 4096);
					$datos = explode(";", $buffer);
					//echo "<br>Linea ".trim($datos[0])." ".trim($datos[1])." ".trim($datos[2])." ".trim($datos[3])." " ;
					//$arrayDatos = explode(",", $linea); 
					//echo "<br>Linea ".implode(',', trim($datos)) ;
					//echo "Campos=".count($datos)."<br>";
					$tama = count($datos);
					//echo "$tama=='5' && 1==".is_numeric($datos[0])." && $_POST[vigencia]==$datos[4]";
					if ($tama == '5' && true == is_numeric($datos[0])) {
						$consulta = "INSERT INTO pptocuentas (cuenta,nombre,tipo,estado,vigencia) VALUES ('" . trim($datos[0]) . "','" . trim(ucfirst(strtolower($datos[1]))) . "','" . ucfirst(trim(strtolower($datos[2]))) . "','S','" . trim(strtoupper($datos[4])) . "')";
						//implode("','", $arrayDatos) ."')"; 
						if (!mysql_query($consulta, $linkbd)) {
							echo "<tr><td class='saludo1'>" . $consulta . "<center> Error en la Insercion <img src='imagenes/alert.png' ></center></td></tr>";
							$errores += 1;
						} else {
							//echo "<tr><td class='saludo1'><center>Se ha Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>"; 
							$exito += 1;
						}
					} else {
						$errores += 1;
						echo "<tr><td class='saludo1'><center>'" . $datos[0] . ', ' . $datos[1] . ', ' . $datos[2] . ', ' . $datos[4] . "-" . is_numeric($datos[0]) . " tam=$tama' Error en la Insercion <img src='imagenes/alert.png' ></center></td></tr>";
					}
					//if(mysql_error()) { 
					//echo mysql_error() ."<br>\n"; 
					//} 
				}
				echo "<tr><td class='saludo1'><center>Se han Insertado con Exito: $exito <img src='imagenes/confirm.png' ></center></td></tr>";
				echo "<tr><td class='saludo1'><center>Errores: $errores <img src='imagenes/alert.png' ></center></td></tr>";
				echo "</table>";
			}
			?>
		</div>
	</form>
	</td>
	</tr>
	<tr>
		<td></td>
	</tr>
	</table>

</body>

</html>