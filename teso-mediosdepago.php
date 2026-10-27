<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: IDEAL 10 - Tesorer&iacute;a</title>
	<?php titlepag(); ?>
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

		function buscacta(e) {
			if (document.form2.cuenta.value != "") {
				document.form2.bc.value = '1';
				document.form2.submit();
			}
		}

		function buscactap(e) {
			if (document.form2.cuentap.value != "") {
				document.form2.bcp.value = '1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar() {
			document.form2.submit();
		}

		function guardar() {
			//   alert("Balance Descuadrado");
			//valor=document.form2.codigo.value;
			if (document.form2.codigo.value != '' && document.form2.nombre.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.action = "teso-mediosdepago.php";
					document.form2.submit();
				}
			} else {
				alert("Comprobante descuadrado o faltan informacion");
			}
		}

		function despliegamodal2(_valor, _nomve) {
			document.getElementById("bgventanamodal2").style.visibility = _valor;
			if (_valor == "hidden") {
				document.getElementById('ventana2').src = "";
			} else {
				document.getElementById('ventana2').src = "cuentas-ventana01.php";
				switch (_nomve) {
					case "1":
						document.getElementById('ventana2').src = "cuentas-ventana01.php";
						break;
					case "2":
						document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&tnfoco=detallegreso";
						break;
				}
			}
		}
	</script>
	<script src="css/programas.js"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("teso");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("teso"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-mediosdepago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onclick="location.href='teso-buscamediosdepago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin" align="center">
			<?php
			$vigencia = date(Y);
			if (!$_POST['oculto']) {
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
			}
			?>
			<form name="form2" method="post" action="">
				<?php //**** busca cuentas
				if ($_POST['bcp'] != '') {
					$nresul = buscacuentapres($_POST['cuentap'], 1);
					if ($nresul != '') {
						$_POST['ncuentap'] = $nresul;
					} else {
						$_POST['ncuentap'] = "";
					}
				}
				if ($_POST['bc'] != '') {
					$nresul = buscacuenta($_POST['cuenta'], 1);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
					} else {
						$_POST['ncuenta'] = "";
					}
				}

				?>
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="9">Crear Medio de Pago </td>
						<td style="width:10%;" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
					</tr>
					<tr>
						<td style="width:5%;" class="saludo1">Codigo: </td>
						<td style="width:10%;">
							<input name="codigo" id='codigo' type="text" value="<?php echo $_POST['codigo'] ?>" maxlength="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">
						</td>
						<td style="width:5%;" class="saludo1">Nombre: </td>
						<td style="width:30%;">
							<input name="nombre" type="text" value="<?php echo $_POST['nombre'] ?>" onKeyUp="return tabular(event,this)" style="width:100%;">
						</td>
					</tr>
				</table>

				<table class="inicio">
					<tr>
						<td colspan="5" class="titulos">Detalle Medio de Pago </td>
					</tr>
					<tr>
						<td style="width:10%;" class="saludo1">Cuenta Contable: </td>
						<td colspan="2" style="width:60%;" valign="middle">

							<input type="text" id="cuenta" name="cuenta" style="width:10%" onKeyPress="javascript:return solonumeros(event)"
								onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST['cuenta'] ?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();">

							<input type="hidden" value="" name="bc"><a onClick="despliegamodal2('visible','1');" style='cursor:pointer;' title='Listado Cuentas Contables'><img src='imagenes/find02.png' style='width:20px;' />
							</a>

							<input name="ncuenta" type="text" style="width:50%;" value="<?php echo $_POST['ncuenta'] ?>" readonly>
						</td>
					</tr>
					<tr>
						<td style="width:10%;" class="saludo1">Tercero:</td>
						<td colspan="2" style="width:60%;" valign="middle">
							<input type="text" id="tercero" name="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" style="width:10%;">
							<input type="hidden" value="0" name="bt"><a href="#" onClick="despliegamodal2('visible','2')"><img src="imagenes/find02.png" style="width:20px;"></a>
							<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:50%;" readonly>
							<input type="hidden" id="oculto" name="oculto" value="1">
						</td>
					</tr>
				</table>
				<?php
				//**** busca cuenta
				if ($_POST['bc'] != '') {
					$nresul = buscacuenta($_POST['cuenta']);
					if ($nresul != '') {
						$_POST['ncuenta'] = $nresul;
				?>
						<script>
							document.getElementById('tercero').focus();
							document.getElementById('tercero').select();
							document.getElementById('bc').value = '';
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
				//**** busca cuenta
				if ($_POST['bt'] == '1') {
					$nresul = buscatercero($_POST['tercero']);
					$_POST['regimen'] = buscaregimen($_POST['tercero']);
					if ($nresul != '') {
						$_POST['ntercero'] = $nresul;
					} else {
						$_POST['ntercero'] = "";
						echo "<script>alert('Tercero Incorrecto o no Existe');document.getElementById('tercero').value='';document.form2.tercero.focus();</script>";
					}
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
				$linkbd = conectar_bd();
				if ($_POST['nombre'] != "" and $_POST['codigo'] != "") {
					$nr = "1";
					$sqlr = "INSERT INTO tesomediodepago (id,nombre,cuentacontable,tercero,estado)VALUES ('$_POST[codigo]','" . mb_convert_encoding($_POST['nombre'], 'ISO-8859-1') . "','$_POST[cuenta]','$_POST[tercero]','S')";
					if (!mysql_query($sqlr, $linkbd)) {
						echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
						//	 $e =mysql_error($respquery);
						echo "Ocurri� el siguiente problema:<br>";
						//echo htmlentities($e['message']);
						echo "<pre>";
						///echo htmlentities($e['sqltext']);
						// printf("\n%".($e['offset']+1)."s", "^");
						echo "</pre></center></td></tr></table>";
					} else {
						echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
					}
				} else {
					echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el medio pago</H2></center></td></tr></table>";
				}
			}
			?>
		</td>
	</tr>

	</table>
</body>

</html>