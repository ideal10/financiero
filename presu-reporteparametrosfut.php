<?php //V 1001 20/12/16 Modificado implementacion de Reversion, e ingresar al ver con doble clic
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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
	<title>:: Spid - Presupuesto</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
	<script>
		function validar(formulario) {
			document.form2.action = "presu-reporteparametroscgr.php";
			document.form2.submit();
		}

		function direccionaCuentaGastos(row) {
			//alert (row);
			window.open("presu-editarcuentaspasiva.php?idcta=" + row);
		}

		function verUltimaPos(is, filas, filtro) {

			var scrtop = $('#divdet').scrollTop();
			var altura = $('#divdet').height();
			var numpag = $('#nummul').val();
			var limreg = $('#numres').val();
			if ((numpag <= 0) || (numpag == ""))
				numpag = 0;
			if ((limreg == 0) || (limreg == ""))
				limreg = 10;
			numpag++;
			location.href = "presu-cdpver.php?is=" + is + "&vig=" + vigusu;
		}

		function fundeshacer(iddesha) {
			if (confirm("Esta Seguro de Deshacer el CDP No " + iddesha)) {
				document.getElementById('oculto').value = '4';
				document.getElementById('iddesh').value = iddesha;
				document.form2.submit();
			}
		}
		var ctrlPressed = false;
		var tecla01 = 16,
			tecla02 = 80,
			tecla03 = 81;
		$(document).keydown(
			function(e) {

				if (e.keyCode == tecla01) {
					ctrlPressed = true;
				}
				if (e.keyCode == tecla03) {
					tecla3Pressed = true;
				}
				if (ctrlPressed && (e.keyCode == tecla02) && tecla3Pressed) {

					if (document.form2.iddeshff.value == "0") {
						document.form2.iddeshff.value = "1";
					} else {
						document.form2.iddeshff.value = "0";
					}
					document.form2.submit();
				}
			})
		$(document).keyup(function(e) {
			if (e.keyCode == tecla01) {
				ctrlPressed = false;
			}
		})
		$(document).keyup(function(e) {
			if (e.keyCode == tecla03) {
				tecla3Pressed = false;
			}
		})

		function selexcel() {
			tipocdp = document.form2.tabgroup1.value;
			switch (tipocdp) {
				case "1":
					document.form2.action = "presu-buscacdpexcel.php";
					break;
				case "2":
					document.form2.action = "presu-buscacdpexcelr.php";
					break;
				case "3":
					document.form2.action = "presu-buscacdpexcelpr.php";
					break;
			}
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}

		function selpdf() {
			tipocdp = document.form2.tabgroup1.value;
			switch (tipocdp) {
				case "1":
					document.form2.action = "presu-buscacdppdf.php";
					break;
				case "2":
					document.form2.action = "presu-buscacdppdfr.php";
					break;
				case "3":
					document.form2.action = "presu-buscacdppdfpr.php";
					break;
			}
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
		}
	</script>
	<?php titlepag(); ?>
	<?php
	$scrtop = $_GET['scrtop'];
	if ($scrtop == "") $scrtop = 0;
	echo "<script>
				window.onload=function(){
					$('#divdet').scrollTop(" . $scrtop . ")
				}
			</script>";
	$gidcta = $_GET['idcta'];
	if (isset($_GET['filtro']))
		$_POST['nombre'] = $_GET['filtro'];
	?>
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
			<button type="button" onClick="location.href='#'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("presu"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="location.href='presu-gestionparametrizacion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atrás</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="presu-reporteparametrosfut.php">
		<table width="100%" align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="9">:: Buscar .: Consulta la parametrizacion de FUT - Gastos</td>
				<td class="cerrar" style='width:7%' onClick="location.href='presu-principal.php'">Cerrar</td>
				<input type="hidden" name="oculto" id="oculto" value="1">
				<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff']; ?>">
			</tr>
			<tr>
				<td class="saludo1">Vigencia:</td>
				<td><input type="search" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" onKeyUp="return tabular(event,this)" /></td>
				<td class="saludo1">Cuenta:</td>
				<td><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero'] ?>" onKeyUp="return tabular(event,this)" /></td>
				<td><input type="button" name="bboton" onClick="document.form2.submit();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
			</tr>
		</table>
		<input type="hidden" name="iddesh" id="iddesh" value="<?php echo $_POST['iddesh']; ?>" />
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		$linkbd = conectar_bd();
		$crit1 = " ";
		$crit2 = " ";
		if ($_POST['vigencia'] != "") {
			$crit1 = " AND vigencia ='$_POST[vigencia]' ";
		} else {
			$crit1 = " AND vigencia ='$vigusu' ";
		}
		if ($_POST['numero'] != "") {
			$crit2 = " AND cuenta like '%$_POST[numero]%' ";
		}

		?>
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">

			<?php
			$sqlr = "SELECT cuenta,futcodfun,futinversion,futfuentefunc,futfuenteinv,futsgrgas,clasificacion FROM pptocuentas WHERE estado='S' and (tipo='Auxiliar' || tipo='auxiliar') AND clasificacion!='ingresos' $crit1 $crit2  ORDER BY cuenta DESC";
			$resp = mysql_query($sqlr, $linkbd);
			$ntr = mysql_num_rows($resp);
			$con = 1;
			echo "
                            <table class='inicio' align='center' style='overflow-x:hidden;'>
                                <tr><td  class='titulos' colspan='9'>.: Resultados Busqueda:</td></tr>
                                <tr><td colspan='9'>Cuentas encontradas Encontrados: $ntr</td></tr>
                                <tr>
                                    <td class='titulos2' >Cuenta</td>
                                    <td class='titulos2' >Codigos FUT</td>
                                    <td class='titulos2' >Nombre Codigo</td>
                                    <td class='titulos2' >Fuente</td>
									<td class='titulos2' >Unidad</td>
									<td class='titulos2' >Fuente de regalias</td>
								</tr>";
			$iter = 'zebra1';
			$iter2 = 'zebra2';
			$filas = 1;
			while ($row = mysql_fetch_row($resp)) {
				$codigo = '';
				$fuente = '';
				$nomcodigo = '';
				$fuentes = '';
				if ($row[6] == 'sgr-gastos') {
					$codigo = $row[5];
					$sq = "SELECT nombre FROM presusgrgas where codigo='$codigo'";
					$res = mysql_query($sq, $linkbd);
					$ro = mysql_fetch_row($res);
					$nomcodigo = $ro[0];

					$sl = "SELECT fuente FROM pptocuentas_fuen_regalias WHERE cuenta='$row[0]'";
					$rs = mysql_query($sl, $linkbd);
					$r = mysql_fetch_row($rs);
					$fuentes = $r[0];
				}
				if ($row[1] != '') {
					$codigo = $row[1];
					$sq = "SELECT nombre FROM pptofutcodfun where codigo='$codigo'";
					$res = mysql_query($sq, $linkbd);
					$ro = mysql_fetch_row($res);
					$nomcodigo = $ro[0];
				}
				//
				elseif ($row[2] != '') {
					$codigo = $row[2];
					$sq = "SELECT nombre FROM pptofutinversion where codigo='$codigo'";
					$res = mysql_query($sq, $linkbd);
					$ro = mysql_fetch_row($res);
					$nomcodigo = $ro[0];
				}
				$estilo = '';
				if ($codigo == '-1' || $codigo == '') {
					$estilo = 'background-color:yellow;';
				}
				echo "
                                <tr class='$iter' style=\"cursor: hand; $estilo \" style='text-transform:uppercase;' ondblclick=\"direccionaCuentaGastos('" . $row[0] . "')\" ' >
                                    <td>$row[0]</td>
                                    <td>$codigo</td>
                                    <td>$nomcodigo</td>
                                    <td>$row[3]</td>
									<td>$row[4]</td>
									<td>$fuentes</td>
                                </tr>";
				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
			}
			echo "</table>";
			?>

		</div>
	</form>
	<script>
		jQuery(function($) {
			var user = "<?php echo $_SESSION['cedulausu']; ?>";
			var bloque = '';
			$.post('peticionesjquery/seleccionavigencia.php', {
				usuario: user
			}, selectresponse);


			$('#cambioVigencia').change(function(event) {
				var valor = $('#cambioVigencia').val();
				var user = "<?php echo $_SESSION['cedulausu']; ?>";
				var confirma = confirm('¿Realmente desea cambiar la vigencia?');
				if (confirma) {
					var anobloqueo = bloqueo.split("-");
					var ano = anobloqueo[0];
					if (valor < ano) {
						if (confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")) {
							$.post('peticionesjquery/cambiovigencia.php', {
								valor: valor,
								usuario: user
							}, updateresponse);
						} else {
							location.reload();
						}

					} else {
						$.post('peticionesjquery/cambiovigencia.php', {
							valor: valor,
							usuario: user
						}, updateresponse);
					}

				} else {
					location.reload();
				}

			});

			function updateresponse(data) {
				json = eval(data);
				if (json[0].respuesta == '2') {
					alert("Vigencia modificada con exito");
				} else if (json[0].respuesta == '3') {
					alert("Error al modificar la vigencia");
				}
				location.reload();
			}

			function selectresponse(data) {
				json = eval(data);
				$('#cambioVigencia').val(json[0].vigencia);
				bloqueo = json[0].bloqueo;
			}

		});
	</script>
</body>

</html>