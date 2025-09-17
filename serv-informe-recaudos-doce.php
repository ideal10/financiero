<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=uf8");
	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
    titlepag();
?>
<!DOCTYPE >
<html lang="en">
	<head>
		<meta charset="UTF-8">
		<meta http-equiv="X-UA-Compatible" content="IE=edge"/>
		<title>:: IDEAL 10 - Servicios Publicos</title>
		<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
		<script type="text/javascript" src="css/programas.js"></script>
        <script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
            function generarInforme() {
                
                var fechaInicial = document.getElementById('fechaini').value;
                var fechaFinal = document.getElementById('fechafin').value;

                if (fechaInicial != '' && fechaFinal != '') {

                    if (fechaInicial <= fechaFinal) {

                        document.form2.oculto.value='2';
					    document.form2.submit();
                    } 
                    else {
                        Swal.fire({
                            icon: 'warning',
                            title: 'Fecha inicial debe ser menor a la fecha final'
                        })
                    }
                } 
                else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Ingrese ambas fechas'
                    })
                }
            }

            function direccionaComprobante(idCat,tipo_compro,num_compro) {
				
				window.open("cont-buscacomprobantes.php?idCat="+idCat+"&tipo_compro="+tipo_compro+"&num_compro="+num_compro);
			}

            $(window).load(function () {
				$('#cargando').hide();
			});

            function excel()
			{
				document.form2.action="serv-informe-recaudos-excel-doce.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
		</script>

		<?php

			$scrtop = @ $_GET['scrtop'];
			if($scrtop == "") $scrtop=0;
			echo"<script>
					window.onload=function()
					{
						$('#divdet').scrollTop(".$scrtop.")
					}
				</script>";
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a onclick="excel()"><img src="imagenes/excel.png" title="Excel" class="mgbt"></a>
                </td>
                    
				</td>
			</tr>
		</table>

		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>

		<form name="form2" method="post" action="">
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="7">Informe de movimientos de servicios públicos</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

                <tr>
                    <td  class="tamano01" >Fecha Inicial: </td>
					<td>
						<input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" readonly />
					</td>

					<td class="tamano01" >Fecha Final: </td>
					<td>
						<input type="search" name="fechafin"  id="fechafin" title="DD/MM/YYYY"  value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" readonly />
					</td> 

					<td class="tamano01" >Medio pago: </td>
					<td>
						<select name="medioPago" id="medioPago">
							<option value="" <?php if($_POST['medioPago'] == "") echo "selected"; ?>>Seleccione</option>
							<option value="caja" <?php if($_POST['medioPago'] == "caja") echo "selected"; ?>>CAJA</option>
							<option value="banco" <?php if($_POST['medioPago'] == "banco") echo "selected"; ?>>BANCO</option>
						</select>
					</td> 

					<td style="padding-bottom:0px">
                        <em class="botonflechaverde" id="filtro" onclick="generarInforme();">Generar Informe</em>
                    </td>
				</tr>

				<tr>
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

            <div class="subpantalla" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden">
                <table class='inicio'>
                    <tr class='titulos ' style='text-align:center;'>
                        <td colspan="9">Servicios Públicos</td>
                    </tr>
                    <tr class="titulos2" style='text-align:center;'>
                        <td>Tipo movimiento</td>
                        <td>Número de recaudo</td>
						<td>Número factura</td>
						<td>Código usuario</td>
                        <td>Fecha</td>
						<td>Medio de pago</td>
                        <td>Valor de recaudo</td>
						<td>Valor contabilidad</td>
						<td>Diferencia</td>
                    </tr>

                    <?php 
						$co="zebra1";
						$co2="zebra2";
						$valorTotal = 0;
						$medioPago = $_POST['medioPago'];

                        if ($_POST['fechaini'] != "" && $_POST['fechafin'] != "") {
                            $fec = explode("/", $_POST['fechaini']);
                            $fechaInicial = $fec[2].'-'.$fec[1].'-'.$fec[0];

                            $fec = explode("/", $_POST['fechafin']);
                            $fechaFinal = $fec[2].'-'.$fec[1].'-'.$fec[0];

							$searchCaja = $medioPago != "" ? " AND caja.tipo_pago = '$medioPago'" : "";
							$searchAcuerdo = $medioPago != "" ? " AND acuerdo.medio_pago = '$medioPago'" : "";
							$searchAnticipo = $medioPago != "" ? " AND anticipo.recaudo_en = '$medioPago'" : "";
                            
                            $sql_recaudos = "SELECT caja.consecutivo, caja.fecha, caja.tipo_pago, caja.valor_pago, cliente.cod_usuario, caja.numero_factura
							FROM srvrecibo_caja caja 
							INNER JOIN srvclientes cliente ON caja.id_cliente = cliente.id
							WHERE caja.estado = 'S' AND caja.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchCaja ORDER BY caja.consecutivo ASC";
                            $row_recaudos = mysqli_fetch_all(mysqli_query($linkbd, $sql_recaudos), MYSQLI_ASSOC);
                            
                            $sql_acuerdos = "SELECT acuerdo.id, acuerdo.fecha, acuerdo.medio_pago, acuerdo.valor_abono, cliente.cod_usuario, acuerdo.numero_factura
							FROM srvacuerdos_pago acuerdo
							INNER JOIN srvclientes cliente ON acuerdo.id_cliente = cliente.id 
							WHERE (acuerdo.estado = 'S' OR acuerdo.estado = 'F') AND acuerdo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAcuerdo 
							ORDER BY acuerdo.id ASC";

                            $row_acuerdos = mysqli_fetch_all(mysqli_query($linkbd, $sql_acuerdos), MYSQLI_ASSOC);

                            $sql_anticipos = "SELECT anticipo.id, anticipo.fecha, anticipo.recaudo_en, anticipo.valor_total, cliente.cod_usuario
							FROM srvrecaudo_anticipo anticipo
							INNER JOIN srvclientes cliente ON anticipo.id_cliente = cliente.id 
							WHERE (anticipo.estado = 'S' OR anticipo.estado = 'F') AND anticipo.fecha BETWEEN '$fechaInicial' AND '$fechaFinal' $searchAnticipo ORDER BY anticipo.id ASC";
                            $row_anticipos = mysqli_fetch_all(mysqli_query($linkbd, $sql_anticipos), MYSQLI_ASSOC);
                        }

                        foreach ($row_recaudos as $recaudo) {
							$sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $recaudo[consecutivo] AND tipo_comp = 30 AND cuenta LIKE '11%'";
							$rowComprobante = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobante));
							$diferencia = $recaudo["valor_pago"] - $rowComprobante["valor_total"];
                            ?>
							<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
                                <td>Recaudo factura</td>
								<td> <?php echo $recaudo['consecutivo'] ?> </td>
								<td> <?php echo $recaudo['numero_factura'] ?> </td>
								<td> <?php echo $recaudo['cod_usuario'] ?> </td>
								<td> <?php echo date('d-m-Y',strtotime($recaudo['fecha'])) ?> </td>
								<td> <?php echo $recaudo['tipo_pago'] ?> </td>
								<td> $ <?php echo number_format($recaudo['valor_pago'],2,',','.') ?> </td>
								<td> $ <?php echo number_format($rowComprobante['valor_total'],2,',','.') ?> </td>
								<td> $ <?php echo number_format($diferencia,2,',','.') ?> </td>
							</tr>
                            <?php
                            $valorTotal += $recaudo["valor_pago"];
                            $aux=$co;
							$co=$co2;
							$co2=$aux;
                        }

                        foreach ($row_acuerdos as $acuerdo) {
							$sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $acuerdo[id] AND tipo_comp = 39 AND cuenta LIKE '11%'";
							$rowComprobante = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobante));
							$diferencia = $acuerdo["valor_abono"] - $rowComprobante["valor_total"];
                            ?>
							<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
                                <td>Acuerdo de pago</td>
								<td> <?php echo $acuerdo['id'] ?> </td>
								<td> <?php echo $acuerdo['numero_factura'] ?> </td>
								<td> <?php echo $acuerdo['cod_usuario'] ?> </td>
								<td> <?php echo date('d-m-Y',strtotime($acuerdo['fecha'])) ?> </td>
								<td> <?php echo $acuerdo['medio_pago'] ?> </td>
								<td> $ <?php echo number_format($acuerdo['valor_abono'],2,',','.') ?> </td>
								<td> $ <?php echo number_format($rowComprobante['valor_total'],2,',','.') ?> </td>
								<td> $ <?php echo number_format($diferencia,2,',','.') ?> </td>
							</tr>
                            <?php
                            $valorTotal += $acuerdo["valor_abono"];
                            $aux=$co;
							$co=$co2;
							$co2=$aux;
                        }

                        foreach ($row_anticipos as $anticipo) {
							$sqlComprobante = "SELECT SUM(valdebito) AS valor_total FROM comprobante_det WHERE numerotipo = $anticipo[id] AND tipo_comp = 40 AND cuenta LIKE '11%'";
							$rowComprobante = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobante));
							$diferencia = $anticipo["valor_total"] - $rowComprobante["valor_total"];
                            ?>
							<tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
                                <td>Recaudo por anticipo</td>
								<td> <?php echo $anticipo['id'] ?> </td>
								<td>N/A</td>
								<td> <?php echo $anticipo['cod_usuario'] ?> </td>
								<td> <?php echo date('d-m-Y',strtotime($anticipo['fecha'])) ?> </td>
								<td> <?php echo $anticipo['recaudo_en'] ?> </td>
								<td> $ <?php echo number_format($anticipo['valor_total'],2,',','.') ?> </td>
								<td> $ <?php echo number_format($rowComprobante['valor_total'],2,',','.') ?> </td>
								<td> $ <?php echo number_format($diferencia,2,',','.') ?> </td>
							</tr>
                            <?php
                            $valorTotal += $anticipo["valor_total"];
                            $aux=$co;
							$co=$co2;
							$co2=$aux;
                        }
                    ?>
						<tr>
							<td colspan='5'></td>
							<td>Totales:</td>
							<td class='saludo2'  style='text-align:center;'><?php echo "$" . number_format(round($valorTotal),2,',','.') ?><input type='hidden' name='valorTotal' value="<?php echo $valorTotal ?>"></td>

						</tr>
                </table>
            </div>

            <input type="hidden" name="oculto" id="oculto" value="1" />
		</form>

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>

	</body>
</html>