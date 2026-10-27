<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
sesion();
$_SESSION["usuario"];
$_SESSION["perfil"];
$_SESSION["linkset"];
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?><html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Presupuesto</title>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac) {
			document.form1.oculto.value = idfac;
			document.form1.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function genrep(idfac) {
			document.form2.oculto.value = idfac;
			document.form2.submit();
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function agregar() {
			document.form2.action = "verperfiles.php";
			document.form2.oculto.value = "";
			document.form2.submit();
		}
	</script>
	<script>
		function habilitar(chkbox) {
			habdesv = document.getElementsByName('habdes[]');
			chks = document.getElementsByName('asigna[]');
			for (var i = 0; i < cali.length; i++) {
				if (chks.item(i) == chkbox) {
					if (chkbox.checked == true) {
						habdesv.item(i).value = "1";
						//	alert("cabio"+habdesv.item(i).value)
					} else
						habdesv.item(i).value = "0";
					//	alert("cabio"+habdesv.item(i).value)

				}
			}
		}
	</script>
	<script>
		function validar(formulario) {
			document.form2.submit();
		}
	</script>
	<script>
		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				//	 alert('ddddd');
				document.form2.submit();
			}
		}
	</script>
	<script>
		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}

		}
	</script>
	<?php titlepag(); ?>
	<script src="css/programas.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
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
			<button type="button" onclick="location.href='presu-parametros.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form2" method="post">
				<?php
				$linkbd = conectar_bd();
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				if ($_POST['oculto'] == "") {
					$_POST['diacorte'] = 1;
					$sqlr = "Select * from  pptoparametros";
					// echo $sqlr;
					$resp = mysql_query($sqlr, $linkbd);
					while ($row = mysql_fetch_row($resp)) {
						$_POST['tercero'] = $row[1];
						$_POST['ntercero'] = $row[2];
						$_POST['agepres'] = $row[2];
					}
				}
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					$_POST['regimen'] = buscaregimen($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
						if ($_POST['regimen'] == 1)
							$_POST['iva'] = round($_POST['valor'] - $_POST['valor'] / (1.16), 1);
						else
							$_POST['iva'] = 0;
						$_POST['base'] = $_POST['valor'] - $_POST['iva'];
					} else {
						$_POST['ntercero'] = "";
					}
				}
				?>
				<table width="60%" class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="4">Parametrizacion</td>
						<td width='9%' class='cerrar'><a href='presu-principal.php'>Cerrar</a></td>
					</tr>
					<tr>
						<td class="saludo1">Presupuesto:</td>
						<td>
							<input id="tercero" name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" size="15" onKeyUp="return tabular(event,this)"><a href="#" onClick="mypop=window.open('tercerosgral-ventana.php?vigencia=<?php echo $_SESSION['vigencia'] ?>&objeto=tercero&nobjeto=ntercero','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> <input id="ntercero" name="ntercero" type="text" value="<?php echo $_POST['ntercero'] ?>" size="40" onKeyUp="return tabular(event,this)">
							<input type="hidden" value="0" name="oculto">
						</td>
					</tr>
				</table>
				<?php
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					$_POST['regimen'] = buscaregimen($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
				?>
						<script>
							alert("Tercero Incorrecto o no Existe")
							document.form2.tercero.focus();
						</script>
				<?php
					}
				}
				?>
				<?php
				$oculto = $_POST['oculto'];
				if ($oculto == "2") {
					$linkbd = conectar_bd();
					$sqlr = "delete from pptoparametros";
					mysql_query($sqlr, $linkbd);
					$sqlr = "insert into pptoparametros (cc_terorero,age_prespred,estado) values ('$_POST[tercero]', '$_POST[ntercero]', 'S')";
					//$resp=oci_parse ($linkbd, $sqlr);
					//oci_execute ($resp);
					//echo $sqlr."<br>";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha Actualizado la informacion " . mysql_error($linkbd) . " <img src='imagenes/alert.png'></center></td></tr></table>";
					} else {
						echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
					}
					//oci_free_statement($resp);
					//oci_close($linkdb);
				}
				?>
			</form>
		</td>
	</tr>
	</table>
</body>

</html>