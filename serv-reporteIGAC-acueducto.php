<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=uft8");
	require "comun.inc";
	require "funciones.inc";
    require "funcionesSP.inc.php";
	ini_set('max_execution_time',99999999);
	session_start();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html" charset="utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Reporte Subsidios</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
        
		<script>
			$(window).load(function () {
				$('#cargando').hide();
			});

			function generarInforme()
			{
				var corte = parseInt(document.getElementById('corte').value);

				if((corte != '-1'))
				{
					document.form2.oculto.value='2';
					document.form2.submit();
				}
			}

			function callprogress(vValor)
			{
				document.getElementById("getprogress").innerHTML = vValor;
				document.getElementById("getProgressBarFill").innerHTML = '<div class="ProgressBarFill" style="width: '+vValor+'%;"></div>';
				document.getElementById("titulog1").style.display='block';
				document.getElementById("progreso").style.display='block';
				document.getElementById("getProgressBarFill").style.display='block';
			}  

			function excell()
			{
				document.form2.action="serv-excel-reporteIGAC-acueducto.php";
				document.form2.target="_BLANK";
				document.form2.submit();
			}
		</script> 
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
					<a href="#" class="mgbt"><img src="imagenes/add2.png"/></a>
					<a href="#" class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
					<a href="serv-reporteIGAC-acueducto.php" class="mgbt"><img src="imagenes/buscad.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a href=""><img src="imagenes/excel.png" title="Excel" onClick="excell()" class="mgbt"></a>
					<a href="serv-menuSUI"><img src="imagenes/iratras.png" class="mgbt" alt="Atrás"></a>
                </td>
			</tr>
		</table>

		<form name="form2" method="post">
			<table class="inicio ancho" style="width:99.5%">
				<tr>
					<td class="titulos" colspan="5">Reporte IGAC Acueducto Servicios Públicos</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				
				<tr>
					<td class="tamano01" style="width: 3cm;">Corte Liquidado:</td>
                    <td style="width: 20%;">
                        <select name="corte" id="corte" class="centrarSelect" style="width: 100%;" onchange="actualizar();">
                            <option value="-1" class="aumentarTamaño">SELECCIONE CORTE</option>
                            <?php
                                $sql = "SET lc_time_names = 'es_ES'";
                                mysqli_query($linkbd,$sql);

								$sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte > 0 ORDER BY numero_corte DESC";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if(@ $_POST['corte'] == $row[0])
									{
										echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[1] $row[3] - $row[2] $row[4]</option>";
									}
									else{echo "<option class='aumentarTamaño' value='$row[0]'>$row[1] $row[3] - $row[2] $row[4]</option>";}
								}
							?>
                        </select>
                    </td>

					<td style="padding-bottom:0px;height:35px;"><em class="botonflecha" onclick="generarInforme()">Generar Reporte</em></td>
					
					<?php
						echo"
							<td>
								<div id='titulog1' style='display:none; float:left'></div>
								<div id='progreso' class='ProgressBar' style='display:none; float:left'>
									<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
									<div id='getProgressBarFill'></div>
								</div>
							</td>";
					?>
				</tr>
			</table>

            <div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
				<img src="imagenes/loading.gif" style=" width: 80px; height: 80px"/>
			</div>

				<?php
					if(@ $_POST['oculto']=="2")
					{
						$sqlAcueducto = "SELECT id FROM srvservicios WHERE nombre = 'ACUEDUCTO' ";
						$resAcueducto = mysqli_query($linkbd, $sqlAcueducto);
						$rowAcueducto = mysqli_fetch_row($resAcueducto);

						$codigoAcueducto = $rowAcueducto[0];

						$sqlCorte = "SELECT fecha_impresion, fecha_inicial, TIMESTAMPDIFF(DAY, fecha_inicial, fecha_final) FROM srvcortes WHERE numero_corte = $_POST[corte]";
						$resCorte = mysqli_query($linkbd,$sqlCorte);
						$rowCorte = mysqli_fetch_row($resCorte);

						$fechaExpedicion = date('d-m-Y',strtotime($rowCorte[0]));
						$fechaInicial = date('d-m-Y',strtotime($rowCorte[1]));
						$diasFacturados = $rowCorte[2];
						$determinacionConsumo = 1;
						$corteAnterior = $_POST['corte'] - 1;

						$contador = 0;

						$sqlUsuariosFacturados = "SELECT CD.id_cliente, C.cod_usuario, T.depto, T.mnpio, C.cod_catastral, DC.direccion, B.nombre, CD.numero_facturacion, C.id_estrato, E.descripcion, CD.estado_pago FROM srvcortes_detalle AS CD INNER JOIN srvclientes AS C ON CD.id_cliente = C.id INNER JOIN terceros AS T ON C.id_tercero = T.id_tercero INNER JOIN srvdireccion_cliente AS DC ON CD.id_cliente = DC.id_cliente INNER JOIN srvbarrios AS B ON C.id_barrio = B.id INNER JOIN srvestratos AS E ON C.id_estrato = E.id WHERE CD.id_corte = $_POST[corte] ORDER BY CD.numero_facturacion ASC";
						$resUsuariosFacturados = mysqli_query($linkbd, $sqlUsuariosFacturados);
						$usuariosEncontrados = mysqli_num_rows($resUsuariosFacturados);
						while ($rowUsuariosFacturados = mysqli_fetch_row($resUsuariosFacturados)) {

							$mesesVencidos = 0;
							$diasMora = 0;
							$zona = "";
							$sector = "";
							$manzana = "";
							$numeroPredio = "";
							$condicionPredio = "";
							$claseDeUso = "";
							$lecturaActual = "";
							$consumo = "";
							$lecturaAnterior = "";
							$valorCargoFijo = 0;
							$porcentajeSubsidioCF = 0;
							$valorCB = 0;
							$valorCC = 0;
							$valorCS = 0;
							$porcentajeSubsidioCS = 0;
							$valorFacturado = 0;
							$valorSubsidiado = 0;
							$valorContribuido = 0;
							$deudaAnterior = 0;
							$valorTotalFactura = 0;
							$valorPagado = 0;
							$valorConsumo = 0;

							$zona = substr($rowUsuariosFacturados[4],0,2);
							$sector = substr($rowUsuariosFacturados[4],2,2);
							$manzana = substr($rowUsuariosFacturados[4],4,4);
							$numeroPredio = substr($rowUsuariosFacturados[4],8,4);
							$condicionPredio = substr($rowUsuariosFacturados[4],12,3);

							$claseDeUso = $rowUsuariosFacturados[8]. " " .$rowUsuariosFacturados[9];							

							$sqlCorteActual = "SELECT lectura_medidor, consumo FROM srvlectura WHERE corte = $_POST[corte] AND id_cliente = $rowUsuariosFacturados[0] AND id_servicio = $codigoAcueducto";
							$resCorteActual = mysqli_query($linkbd,$sqlCorteActual);
							$rowCorteActual = mysqli_fetch_row($resCorteActual);

							$sqlCorteAnterior = "SELECT lectura_medidor FROM srvlectura WHERE corte = $corteAnterior AND id_cliente = $rowUsuariosFacturados[0] AND id_servicio = $codigoAcueducto";
							$resCorteAnterior = mysqli_query($linkbd, $sqlCorteAnterior);
							$rowCorteAnterior = mysqli_fetch_row($resCorteAnterior);

							$lecturaActual = $rowCorteActual[0];
							$consumo = $rowCorteActual[1];
							$lecturaAnterior = $rowCorteAnterior[0];

							$sqlCargoFijo = "SELECT costo_unidad, subsidio, contribucion FROM srvcargo_fijo WHERE id_estrato = $rowUsuariosFacturados[8] AND id_servicio = $codigoAcueducto";
							$resCargoFijo = mysqli_query($linkbd, $sqlCargoFijo);
							$rowCargoFijo = mysqli_fetch_row($resCargoFijo);

							$valorCargoFijo = $rowCargoFijo[0];

							if ($rowUsuariosFacturados[8] <= 6) {

								$porcentajeSubsidioCF = -$rowCargoFijo[1] / 100;
							}
							else {

								$porcentajeSubsidioCF = $rowCargoFijo[2] / 100;
							}

							$sqlConsumo = "SELECT costo_unidad, subsidio, contribucion FROM srvtarifas WHERE id_estrato = $rowUsuariosFacturados[8] AND id_servicio = $codigoAcueducto LIMIT 1";
							$resConsumo = mysqli_query($linkbd, $sqlConsumo);
							$rowConsumo = mysqli_fetch_row($resConsumo);

							if ($consumo > 16) {
								if ($consumo > 32) {
									$valorCB = $rowConsumo[0];
									$valorCC = $rowConsumo[0];
									$valorCS = $rowConsumo[0];	
								}
								else {
									$valorCB = $rowConsumo[0];
									$valorCC = $rowConsumo[0];
									$valorCS = 0;	
								}
							}
							else {
								$valorCB = $rowConsumo[0];
								$valorCC = 0;
								$valorCS = 0;
							}

							if ($rowUsuariosFacturados[8] <= 6) {

								$porcentajeSubsidioCS = -$rowConsumo[1] / 100;
							}
							else {

								$porcentajeSubsidioCS = $rowConsumo[2] / 100;
							}
							

							$sqlFacturado = "SELECT SUM(credito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowUsuariosFacturados[7] AND id_servicio = $codigoAcueducto AND tipo_movimiento = '101' AND (id_tipo_cobro = 1 OR id_tipo_cobro = 2) ";
							$resFacturado = mysqli_query($linkbd,$sqlFacturado);
							$rowFacturado = mysqli_fetch_row($resFacturado);

							$valorFacturado = $rowFacturado[0];

							$sqlConsumo = "SELECT SUM(credito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowUsuariosFacturados[7] AND id_servicio = $codigoAcueducto AND tipo_movimiento = '101' AND id_tipo_cobro = 2 ";
							$resConsumo = mysqli_query($linkbd,$sqlConsumo);
							$rowConsumo = mysqli_fetch_row($resConsumo);

							$valorConsumo = $rowConsumo[0];

							$sqlValorSubsidio = "SELECT SUM(debito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowUsuariosFacturados[7] AND id_servicio = $codigoAcueducto AND tipo_movimiento = '101' AND (id_tipo_cobro = 3  OR id_tipo_cobro = 4)";
							$resValorSubsidio = mysqli_query($linkbd, $sqlValorSubsidio);
							$rowValorSubsidio = mysqli_fetch_row($resValorSubsidio);

							if ($rowValorSubsidio[0] != 0) {
								$valorSubsidiado = $rowValorSubsidio[0];
							} else { $valorSubsidiado = 0;}

							$sqlValorContribucion = "SELECT SUM(credito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowUsuariosFacturados[7] AND id_servicio = $codigoAcueducto AND tipo_movimiento = '101' AND id_tipo_cobro = 5";
							$resValorContribucion = mysqli_query($linkbd, $sqlValorContribucion);
							$rowValorContribucion = mysqli_fetch_row($resValorContribucion);

							if ($rowValorContribucion[0] != 0) {
								$valorContribuido = $rowValorContribucion[0];
							} else { $valorContribuido = 0;}
							
							$sqlDeudaAnterior = "SELECT SUM(credito) FROM srvdetalles_facturacion WHERE numero_facturacion = $rowUsuariosFacturados[7] AND id_servicio = $codigoAcueducto AND tipo_movimiento = '101' AND (id_tipo_cobro = 8 OR id_tipo_cobro = 10)";
							$resDeudaAnterior = mysqli_query($linkbd, $sqlDeudaAnterior);
							$rowDeudaAnterior = mysqli_fetch_row($resDeudaAnterior);

							if($rowDeudaAnterior[0] <> "" && $rowDeudaAnterior[0] > 0) {

								$deudaAnterior = $rowDeudaAnterior[0];

								$sqlUltPago = "SELECT id FROM srvcortes_detalle WHERE id_cliente = $rowUsuariosFacturados[0] AND estado_pago = P ORDER BY id DESC LIMIT 1";
								$resUltPago = mysqli_query($linkbd, $sqlUltPago);
								$rowUltPago = mysqli_fetch_row($resUltPago); 

								if ($rowUltPago[0] <> "") {

									$sqlMora = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowUsuariosFacturados[0] AND estado_pago = 'V' AND id > $rowUltPago[0]";
									$resMora = mysqli_query($linkbd, $sqlMora);
									$mesesVencidos = mysqli_num_rows($resMora);
									$diasMora = 30 * $mesesVencidos;
								}
								else {
									$sqlMora = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowUsuariosFacturados[0] AND estado_pago = 'V'";
									$resMora = mysqli_query($linkbd, $sqlMora);
									$mesesVencidos = mysqli_num_rows($resMora);
									$diasMora = 30 * $mesesVencidos;
								}
							}
							else
							{
								$deudaAnterior = 0;
							}

							$valorTotalFactura = $valorFacturado - $valorSubsidiado + $valorContribuido + $deudaAnterior;

							if ($rowUsuariosFacturados[10] == 'P') {

								$valorPagado = $valorTotalFactura;
							}
							else
							{
								$valorPagado = 0;
							}

							$estadoMedidor = 0;

							$sqlMedidor = "SELECT id_medidor FROM srvasignacion_servicio WHERE id_clientes = $rowUsuariosFacturados[0] AND id_servicio = $codigoAcueducto";
							$rowMedidor = mysqli_fetch_row(mysqli_query($linkbd, $sqlMedidor));

							if ($rowMedidor[0] != '') {
								$estadoMedidor = 1;
							}
							else {
								$estadoMedidor = 2;
							}

							echo "
								<input type='hidden' name='nuid[]' value='$rowUsuariosFacturados[1]'>
								<input type='hidden' name='numeroCuenta[]' value='$rowUsuariosFacturados[1]'>
								<input type='hidden' name='daneDept[]' value='$rowUsuariosFacturados[2]'>
								<input type='hidden' name='daneMnpio[]' value='$rowUsuariosFacturados[3]'>
								<input type='hidden' name='zona[]' value='$zona'> 
								<input type='hidden' name='sector[]' value='$sector'>
								<input type='hidden' name='manzana[]' value='$manzana'>
								<input type='hidden' name='numeroPredio[]' value='$numeroPredio'>
								<input type='hidden' name='condicionPredio[]' value='$condicionPredio'> 
								<input type='hidden' name='direccion[]' value='$rowUsuariosFacturados[5]'>
								<input type='hidden' name='barrio[]' value='$rowUsuariosFacturados[6]'> 
								<input type='hidden' name='numeroFactura[]' value='$rowUsuariosFacturados[7]'> 
								<input type='hidden' name='fechaExpedicion[]' value='$fechaExpedicion'> 
								<input type='hidden' name='fechaInicial[]' value='$fechaInicial'>
								<input type='hidden' name='diasFacturados[]' value='$diasFacturados'>
								<input type='hidden' name='claseUso[]' value='$claseDeUso'>
								<input type='hidden' name='estadoMedidor[]' value='$estadoMedidor'>
								<input type='hidden' name='determinacionConsumo[]' value='$determinacionConsumo'>
								<input type='hidden' name='lecturaAnterior[]' value='$lecturaAnterior'>
								<input type='hidden' name='lecturaActual[]' value='$lecturaActual'>
								<input type='hidden' name='consumo[]' value='$consumo'>
								<input type='hidden' name='costoCF[]' value='$valorCargoFijo'>
								<input type='hidden' name='costoCB[]' value='$valorCB'>
								<input type='hidden' name='costoCC[]' value='$valorCC'>
								<input type='hidden' name='costoCS[]' value='$valorCS'>
								<input type='hidden' name='valorM3[]' value='$valorCB'>
								<input type='hidden' name='valorFacturado[]' value='$valorFacturado'>
								<input type='hidden' name='subsidioFacturado[]' value='$valorSubsidiado'>
								<input type='hidden' name='contribucionFacturado[]' value='$valorContribuido'>
								<input type='hidden' name='porcentajeSubCF[]' value='$porcentajeSubsidioCF'>
								<input type='hidden' name='porcentajeSubCS[]' value='$porcentajeSubsidioCS'>
								<input type='hidden' name='diasMora[]' value='$diasMora'>
								<input type='hidden' name='deudaAnterior[]' value='$deudaAnterior'>
								<input type='hidden' name='valorTotal[]' value='$valorTotalFactura'> 
								<input type='hidden' name='valorPago[]' value='$valorPagado'> 
								<input type='hidden' name='valorConsumo[]' value='$valorConsumo'> 
							";

							$contador++;
							$porcentaje = $contador * 100 / $usuariosEncontrados;

							echo"
								<script>
									progres='".round($porcentaje)."';callprogress(progres);
									
								</script>";

							flush();
							ob_flush();
							usleep(5);
						}
					}
				?>

			<input type="hidden" name="oculto" id="oculto" value="1"/>
		</form>
	</body>
</html>
