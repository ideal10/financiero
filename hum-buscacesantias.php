<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS). Dead code, kept for reference only.
 * Reason: payroll page with copy-pasted predial annul code; uses removed mysql_* functions.
 * Superseded by teso-recibocaja.php / teso-anularecibocaja.php (registran el pago en AMS).
 * Do not extend, reuse or link to this file.
 */
//V 1000 12/12/16 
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
	<title>:: Spid - Gestion Humana</title>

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

		function validar() {
			document.form2.submit();
		}

		function buscater(e) {
			if (document.form2.tercero.value != "") {
				document.form2.bt.value = '1';
				document.form2.submit();
			}
		}

		function agregardetalle() {
			if (document.form2.numero.value != "" && document.form2.valor.value > 0 && document.form2.banco.value != "") {
				document.form2.agregadet.value = 1;
				//			document.form2.chacuerdo.value=2;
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

		//************* genera reporte ************
		//***************************************
		function guardar() {

			if (document.form2.fecha.value != '') {
				if (confirm("Esta Seguro de Guardar")) {
					document.form2.oculto.value = 2;
					document.form2.submit();
				}
			} else {
				alert('Faltan datos para completar el registro');
				document.form2.fecha.focus();
				document.form2.fecha.select();
			}
		}

		function pdf() {
			document.form2.action = "teso-pdfconsignaciones.php";
			document.form2.target = "_BLANK";
			document.form2.submit();
			document.form2.action = "";
			document.form2.target = "";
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
				barra_imagenes("hum");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("hum"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='hum-liquidarnomina.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
			<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
	<tr>
		<td colspan="3" class="tablaprin">
			<form name="form2" method="post" action="hum-buscacesantias.php">
				<table class="inicio" align="center">
					<tr>
						<td class="titulos" colspan="6">:. Buscar Liquidacion Cesantias</td>
						<td width="139" class="cerrar"><a href="hum-principal.php">Cerrar</a></td>
					</tr>
					<tr>
						<td width="162" class="saludo1">Liquidacion:</td>
						<td><input name="numero" type="text" value="">
							<input name="oculto" type="hidden" value="1">
						</td>
					</tr>
				</table>
			</form>
			<div class="subpantalla">
				<?php
				$oculto = $_POST['oculto'];
				if ($_POST['oculto'] == 2) {
					$linkbd = conectar_bd();
					$sqlr = "select * from tesoreciboscaja where id_recibos=$_POST[var1]";
					$resp = mysql_query($sqlr, $linkbd);
					$row = mysql_fetch_row($resp);
					//********Comprobante contable en 000000000000
					$sqlr = "update comprobante_cab set total_debito=0,total_credito=0,estado='0' where tipo_comp='5' and numerotipo=$row[0]";
					mysql_query($sqlr, $linkbd);
					//echo $sqlr;
					$sqlr = "update comprobante_det set valdebito=0,valcredito=0 where id_comp='5 $row[0]'";
					mysql_query($sqlr, $linkbd);
					//********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
					if ($row[10] == '1') {
						$sqlr = "update tesoliquidapredial set estado='S' where id_predial=$row[4]";
						mysql_query($sqlr, $linkbd);
					}
					if ($row[10] == '2') {
						$sqlr = "update tesoindustria set estado='S' where id_industria=$row[4]";
						mysql_query($sqlr, $linkbd);
					}
					if ($row[10] == '3') {
						$sqlr = "update tesorecaudos set estado='S' where id_recaudo=$row[4]";
						mysql_query($sqlr, $linkbd);
					}
					//******** RECIBO DE CAJA ANULAR 'N'	 
					$sqlr = "update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
					mysql_query($sqlr, $linkbd);
					$sqlr = "select * from pptorecibocajappto where idrecibo=$row[0]";
					$resp = mysql_query($sqlr, $linkbd);
					while ($r = mysql_fetch_row($resp)) {
						$sqlr = "update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
						mysql_query($sqlr, $linkbd);
					}
					$sqlr = "delete from pptorecibocajappto where idrecibo=$row[0]";
					$resp = mysql_query($sqlr, $linkbd);
				}

				if ($_POST['oculto']) {
					$linkbd = conectar_bd();
					$crit1 = " ";
					$crit2 = " ";
					if ($_POST['numero'] != "")
						$crit1 = " and humnomina.id_nom like '%" . $_POST['numero'] . "%' ";
					//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
					$sqlr = "select *from humnomina where humnomina.estado!=''" . $crit1 . " order by humnomina.id_nom";
					// echo "<div><div>sqlr:".$sqlr."</div></div>";
					$resp = mysql_query($sqlr, $linkbd);
					$ntr = mysql_num_rows($resp);
					$con = 1;
					echo "<table class='inicio' align='center' ><tr><td colspan='6' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='2'>Liquidaciones Encontradas: $ntr</td></tr><tr><td class='titulos2'>No Liquidacion</td><td class='titulos2'>Fecha</td><td class='titulos2'>Mes</td><td class='titulos2' ><center>Estado</td><td class='titulos2'><center>Borrar</td><td class='titulos2' ><center>Editar</td></tr>";
					//echo "nr:".$nr;
					$iter = 'saludo1';
					$iter2 = 'saludo2';
					while ($row = mysql_fetch_row($resp)) {
						$sqlr2 = "select count(*) from humnomina_aprobado where humnomina_aprobado.estado='S' and humnomina_aprobado.id_nom='$row[0]' ";
						$resp2 = mysql_query($sqlr2, $linkbd);
						$row2 = mysql_fetch_row($resp2);
						$conc = $row2[0];
						echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[1]</td><td class='$iter'>$row[3]</td><td class='$iter'>$row[8]</td><td class='$iter'>";
						if ($row2[0] == 0)
							echo "<a href='#'><center><img src='imagenes/anular.png'></center></a></td>";
						else
							echo "<a href='#'><center>APROBADA</center></a></td>";
						echo "<td class='$iter'><a href='hum-editavariablesnomina.php?idr=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
						$con += 1;
						$aux = $iter;
						$iter = $iter2;
						$iter2 = $aux;
					}
					echo "</table>";
				}
				?></div>
		</td>
	</tr>
	</table>
</body>

</html>