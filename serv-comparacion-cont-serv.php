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
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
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

            function direccionaComprobante(idCat,tipo_compro,num_compro)
			{
                //alert(tipo_compro);
				window.open("cont-buscacomprobantes.php?idCat="+idCat+"&tipo_compro="+tipo_compro+"&num_compro="+num_compro);
			}

            $(window).load(function () {
				$('#cargando').hide();
			});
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
					<a href="#" class="mgbt"><img src="imagenes/add.png"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
					<a href="#" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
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
					<td class="titulos" colspan="7">Comparación recaudo factura servicios públicos - contabilidad</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

                <tr>
                    <td  class="tamano01" >Fecha Inicial: </td>
					<td>
						<input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" />
					</td>

					<td class="tamano01" >Fecha Final: </td>
					<td>
						<input type="search" name="fechafin"  id="fechafin" title="DD/MM/YYYY"  value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" />
					</td> 

					<td style="padding-bottom:0px">
                        <em class="botonflechaverde" id="filtro" onclick="generarInforme();">Generar Informe</em>
                    </td>
					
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
                    <tr>
                        <td colspan='90' class='titulos'>Resultados Busqueda:</td>
                    </tr>
                    <tr class='titulos ' style='text-align:center;'>
                        <td colspan="4">Servicios Públicos</td>
                        <td colspan="3">Contabilidad</td>
                    </tr>
                    <tr class="titulos2" style='text-align:center;'>
                        <td>Código recaudo</td>
                        <td>Fecha</td>
                        <td>Cod usuario</td>
                        <td>Valor Ingreso</td>
                        <td>Valor contabilidad</td>
                        <td>Diferencia</td>
                        <td>Revisar</td>
                    </tr>

                    <?php 
                        if($_POST['oculto'] == "2") {

                            $co="zebra1";
						    $co2="zebra2";

                            $codigoComprobante = 30;
                            $sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
							$rowIdCat = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlIdCat));
                            

                            $fec = explode("/", $_POST['fechaini']);
                            $fechaInicial = $fec[2].'-'.$fec[1].'-'.$fec[0];

                            $fec = explode("/", $_POST['fechafin']);
                            $fechaFinal = $fec[2].'-'.$fec[1].'-'.$fec[0];
                            
                            $sqlReciboCaja = "SELECT codigo_recaudo, valor_pago, id_cliente FROM srv_recaudo_factura WHERE fecha_recaudo BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY codigo_recaudo ASC";
                            $resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
                            while ($rowReciboCaja = mysqli_fetch_assoc($resReciboCaja)) {

                                $sqlComprobanteCab = "SELECT fecha FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[codigo_recaudo]";
                                $rowComprobanteCab = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteCab));

                                $sqlComprobanteDet = "SELECT SUM(valdebito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[codigo_recaudo] AND LEFT(cuenta,2)='11'";

                                $rowComprobanteDet = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlComprobanteDet));

                                $sqlUsuario = "SELECT cod_usuario FROM srvclientes WHERE id = $rowReciboCaja[id_cliente]";
                                $rowUsuario = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlUsuario));

                                $diferencia = round($rowReciboCaja['valor_pago']) - round($rowComprobanteDet['SUM(valdebito)']);

                                $estilo = "";

                                if ($diferencia <= -100 || $diferencia >= 100) {
                                    $estilo = "background-color: #FE5050;";
                                }
                                
                    ?>
                                <tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center;">
                                    <td> <?php echo $rowReciboCaja['codigo_recaudo'] ?> </td>
                                    <td> <?php echo date('d-m-Y',strtotime($rowComprobanteCab['fecha'])) ?> </td>
                                    <td> <?php echo $rowUsuario['cod_usuario'] ?> </td>
                                    <td> $ <?php echo number_format(round($rowReciboCaja['valor_pago']),2,',','.') ?> </td>
                                    <td> $ <?php echo number_format(round($rowComprobanteDet['SUM(valdebito)']),2,',','.') ?> </td>
                                    <td style="<?php echo $estilo; ?>"> $ <?php echo number_format(round($diferencia),2,',','.') ?> </td>
                                    <td style='text-align:center;'>
                                        <img src='imagenes/reflejar1.png' class='icoop' title='Visualizar' onclick="direccionaComprobante(<?php echo $rowIdCat['id_cat'] ?>, <?php echo $codigoComprobante ?>, <?php echo $rowReciboCaja['codigo_recaudo'] ?>);" />
                                    </td>
                                </tr>
                    <?php
                                $aux=$co;
								$co=$co2;
								$co2=$aux;
                            }
                        }
                    ?>

                </table>
            </div>

            <input type="hidden" name="oculto" id="oculto" value="1"/>
		</form>

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>

	</body>
</html>