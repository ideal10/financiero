<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	ini_set('max_execution_time',99999999);
	session_start();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
        <link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet"/>
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<style>
			.orderby {text-align-last: center;}
			option {font-size:15px;}
		</style>
		<script>
			<?php
				$sqlfactura = "SELECT nombre FROM srvarchivospdf WHERE id='1' ";
				$resfactura = mysqli_query($linkbd,$sqlfactura);
				$rowfactura = mysqli_fetch_row($resfactura);
				echo "
				function pdf()
				{
					document.form2.action='".$rowfactura[0]."';
					document.form2.target='_BLANK';
					document.form2.submit(); 
					document.form2.action='';
					document.form2.target='';
				}";
			?>
			function generarfacturas(){
				var facturaInicial = parseInt(document.getElementById('facturaInicial').value,10);
				var facturaFinal = parseInt(document.getElementById('facturaFinal').value,10);
				if((facturaInicial <= facturaFinal) && (facturaInicial != '') && (facturaFinal != '')){
					pdf();
				}else{
                    Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'Las facturas a imprimir no pertenecen a este corte.',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 2500
					});
				}
			}
			function actualizar(){
				document.form2.submit();
			}
			function atras() {
				var link = document.referrer;

				location.href = link;
			} 
			
		</script><?php echo $_SESSION['FACTURASP'];?>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='serv-imprimirFacturacion.php'" class="mgbt"/>
					<img src="imagenes/guardad.png" title="Guardar" class="mgbt"/>
					<img src="imagenes/buscad.png" title="Buscar" class="mgbt"/>
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("serv");?>" class="mgbt">
					<img src='imagenes/iratras.png' title="Men&uacute; Nomina" onclick="atras();" class='mgbt'>
				</td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<table class="inicio" >
				<tr>
					<td class="titulos" colspan="11">.: Facturaci&oacute;n Servicios</td>
                    <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style='width:3cm;'>Generar Corte:</td>
					<td style='width:10%;'>
						<select name="idCorte" id="idCorte" class="centrarSelect" style="width:98%;height:30px;align-content:center;" onchange="actualizar()">
							<option class='aumentarTamaño' value="-1">Seleccione Corte</option>
							<?php
								$sql = "SET lc_time_names = 'es_ES'";
								mysqli_query($linkbd,$sql);
								$sqlCorte= "SELECT numero_corte,fecha_inicial,fecha_final,fecha_limite_pago,fecha_impresion,servicio, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte > 0 ORDER BY numero_corte DESC";
								$respCorte = mysqli_query($linkbd,$sqlCorte);
								while ($rowCorte =mysqli_fetch_row($respCorte))
								{
									$sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$rowCorte[5]' ";
									$respServicio = mysqli_query($linkbd,$sqlServicio);
									$rowServicio = mysqli_fetch_row($respServicio);
									$sqlCorteDetalles = "SELECT MIN(numero_facturacion),MAX(numero_facturacion) FROM srvcortes_detalle WHERE id_corte = '$rowCorte[0]' AND estado_pago <> 'N'";
									$respCorteDetalles = mysqli_query($linkbd,$sqlCorteDetalles);
									$rowCorteDetalles = mysqli_fetch_row($respCorteDetalles);
									if ($rowServicio[0] == 0) 
									{
										$rowServicio[0] = 'TODOS';
									}
									if($_POST['idCorte'] == $rowCorte[0])
									{
										echo "<option value='$rowCorte[0]' SELECTED>$rowCorte[0]: $rowCorte[6] $rowCorte[8] - $rowCorte[7] $rowCorte[9]</option>";
										if($rowCorte[0] != $_POST['idCorteaux'])
										{
											$_POST['servicios'] = $rowServicio[0];
											$_POST['facturaInicial'] = $rowCorteDetalles[0];
											$_POST['facturaFinal'] = $rowCorteDetalles[1];
											$_POST['fechalimite'] = $rowCorte[3];
											$_POST['idCorteaux'] = $rowCorte[0];
										}
										
									}
									else {echo "<option value='$rowCorte[0]'>$rowCorte[0]: $rowCorte[6] $rowCorte[8] - $rowCorte[7] $rowCorte[9]</option>no";}
								}
							?>
						</select>
						<input type="hidden" name="idCorteaux" id="idCorteaux" value="<?php echo $_POST['idCorteaux']; ?>">
					</td>
					<td class="tamano01">Servicios a Imprimir:</td>
					<td>
						<input type="text" name="servicios" style="text-align:center;height:30px;" value="<?php echo $_POST['servicios']; ?>" readonly/>
					</td>
					<td class="tamano01">Factura Inicial:</td>
					<td>
						<input type="text" name="facturaInicial" id="facturaInicial" style="text-align:center;height:30px;" value="<?php echo $_POST['facturaInicial']; ?>" />
					</td>
					<td class="tamano01">Factura Final:</td>
					<td>
						<input type="text" name="facturaFinal" id="facturaFinal" style="text-align:center;height:30px;" value="<?php echo $_POST['facturaFinal']; ?>"/>
					</td>
					<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="generarfacturas();">Generar</em></td>
				</tr>
				<input type="hidden" name="fechalimite" id="fechalimite" style="text-align:center;height:30px;" value="<?php echo $_POST['fechalimite']; ?>"/>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>