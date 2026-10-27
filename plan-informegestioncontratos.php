<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
	<meta http-equiv="Content-Type" content="text/html" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>::SPID-Planeaci&oacute;n Estrat&eacute;gica</title>
	<script>

	</script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("plan");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("plan"); ?></tr>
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
			<button type="button" onClick="document.form2.submit()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('plan-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" id="impre" disabled class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
				<span>Exportar PDF</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
					<path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="plan-informegestioncontratos.php">
		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="5">:: Buscar Procesos de Contratacion </td>
				<td class="cerrar"><a href="plan-principal.php">Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:10%">N&deg; Proceso:</td>
				<td style="width:10%"><input type="text" name="documento" id="documento" value="" style="width:95%"></td>
				<td class="saludo1" style="width:10%">N&deg; Contrato:</td>
				<td style="width:10%"><input type="text" name="contrato" id="contrato" value="" style="width:100%"></td>
				<td></td>
				<input name="oculto" type="hidden" value="1">
			</tr>
		</table>
		<div class="subpantallac5">
			<?php
			$oculto = $_POST['oculto'];
			if ($_POST['oculto']) {
				$linkbd = conectar_bd();
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['documento'] != "") {
					$crit1 = " and idproceso LIKE '$_POST[documento]' ";
				}
				if ($_POST['contrato'] != "") {
					$crit2 = " and contrato LIKE '%$_POST[contrato]%' ";
				}
				//sacar el consecutivo 
				$sqlr = "SELECT * FROM contraprocesos WHERE estado<>'' " . $crit1 . $crit2 . " ORDER BY idproceso";
				$resp = mysql_query($sqlr, $linkbd);
				$ntr = mysql_num_rows($resp);
				$con = 1;
				echo "
				<table class='inicio' align='center' width='80%'>
					<tr>
						<td colspan='16' class='titulos'>.: Resultados Busqueda:</td>
					</tr>
					<tr class='saludo3'>
						<td colspan='16'>Encontrados: $ntr</td>
					</tr>
					<tr>
						<td class='titulos2' style='width:4%' rowspan='2'>Proceso</td>
						<td class='titulos2' style='width:6%' rowspan='2'>Fecha</td>
						<td class='titulos2' style='width:4%' rowspan='2'>Vigencia</td>
						<td class='titulos2' style='width:27%' rowspan='2'>Objeto</td>
						<td class='titulos2' style='width:8%' rowspan='2'>Modalidad</td>
						<td class='titulos2' style='width:8%' rowspan='2'>Procedimiento</td>
						<td class='titulos2' style='width:8%' rowspan='2'>Tipo Contrato</td>
						<td class='titulos2' style='width:7%' rowspan='2'>N&deg; Contrato</td>
						<td class='titulos2' style='width:5%' rowspan='2'>CDP</td>
						<td class='titulos2' style='width:10%; text-align:center;' colspan='4'>Fase Contractuales</td>
						<td class='titulos2' style='width:3%; text-align:center;' rowspan='2'>Cuentas Por Pagar</td>
						<td class='titulos2' style='width:7%; text-align:center;' rowspan='2'>Egreso</td>
						<td class='titulos2' style='width:3%' rowspan='2'>Estado</td>
					</tr>
					<tr>
						<td class='titulos2' title='Datos Precontractuales'>DP</td>
						<td class='titulos2' title='Anexos Precontractuales'>AP</td>
						<td class='titulos2' title='Datos Contrataci&oacute;n'>DC</td>
						<td class='titulos2' title='Anexos Contrataci&oacute;n'>AC</td>
					</tr>";

				$iter = 'saludo1';
				$iter2 = 'saludo2';
				while ($row = mysql_fetch_row($resp)) {
					$modalidad = buscar_dominio('MODALIDAD_SELECCION', $row[4], '', 'S', 'DESCRIPCION_VALOR');
					$smodalidad = buscar_dominio('MODALIDAD_SELECCION', $row[5], $row[4], 'S', 'DESCRIPCION_VALOR');
					$sqlrcl = "SELECT nombre FROM contraclasecontratos where id='$row[6]'";
					$rowcl = mysql_fetch_row(mysql_query($sqlrcl, $linkbd));
					$sqlrsf = "SELECT * FROM contraestadosemf where idcontrato='$row[0]'";
					$rowsf = mysql_fetch_row(mysql_query($sqlrsf, $linkbd));
					$cmrojo = "src='imagenes/sema_rojoON.jpg'";
					$cmamarillo = "src='imagenes/sema_amarilloON.jpg' title='Informaci&oacute;n Incompleta'";
					$cmverde = "src='imagenes/sema_verdeON.jpg' title='Informaci&oacute;n Completa'";
					$cmamarilloa = "src='imagenes/sema_amarilloON.jpg' title='Anexos Incompletos'";
					$cmverdea = "src='imagenes/sema_verdeON.jpg' title='Anexos Completos'";
					for ($xy = 1; $xy <= 4; $xy++) {
						if (($xy == 1) || ($xy == 3)) {
							switch ($rowsf[$xy]) {
								case "0":
									$csemf[$xy] = $cmrojo;
									break;
								case "1":
								case "2":
									$csemf[$xy] = $cmamarillo;
									break;
								case "3":
									$csemf[$xy] = $cmverde;
									break;
							}
						} else {
							switch ($rowsf[$xy]) {
								case "0":
									$csemf[$xy] = $cmrojo;
									break;
								case "1":
									$csemf[$xy] = $cmamarilloa;
									break;
								case "2":
									$csemf[$xy] = $cmverdea;
									break;
							}
						}
					}
					if ($row[11] == "S") {
						$imagenes = "src='imagenes/confirm.png' title='Activo'";
					} else {
						$imagenes = "src='imagenes/noacti.png' title='No Activo'";
					}
					$imagenco = "src='imagenes/construcc01.gif' title='En Construccion'";
					$sqlcdp = "SELECT codcdp FROM contrasoladquisiciones WHERE codsolicitud='$row[12]'";
					$rowcdp = mysql_fetch_row(mysql_query($sqlcdp, $linkbd));
					echo "
					<tr class='$iter'>	
						<td>" . strtoupper($row[0]) . "</td>
						<td>" . date("d-m-Y", strtotime($row[1])) . "</td>
						<td>$row[2]</td>
						<td>" . ucfirst(strtolower($row[3])) . "</td>
						<td>$modalidad</td>
						<td>$smodalidad</td>
						<td>" . ucwords(strtolower($rowcl[0])) . "</td>
						<td>$row[8]</td>
						<td>$rowcdp[0]</td>
						<td style='text-align:center;'><img $csemf[1] style='width:20px'/></td>
						<td style='text-align:center;'><img $csemf[2] style='width:20px'/></td>
						<td style='text-align:center;'><img $csemf[3] style='width:20px'/></td>
						<td style='text-align:center;'><img $csemf[4] style='width:20px'/></td>
						<td style='text-align:center;'><img $imagenco style='width:26px'/></td>
						<td style='text-align:center;'><img $imagenco style='width:26px'/></td>
						<td style='text-align:center;'><img $imagenes style='width:18px'/></td>
					</tr>";
					$con += 1;
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
				}
				echo "</table>";
			}
			?>
		</div>
	</form>
	</td>
	</tr>
	</table>
</body>

</html>