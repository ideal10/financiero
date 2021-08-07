<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<style>
		</style>

		<script>
            function despliegamodal2(_valor, _table, cliente)
			{
                document.getElementById('bgventanamodal2').style.visibility = _valor;
                var cliente = document.getElementById('cliente').value;
                
                if (_table == 'srvclientes')
                {
                    document.getElementById('ventana2').src = 'ventana-clienteservicio.php?table=' + _table;
                }
                else if(_table == 'srvfacturas')
                {
                    if(cliente != '')
                    {
                        document.getElementById('ventana2').src = 'serv-facturasDisponiblesCliente-ventana.php?cliente=' + cliente;
                    }
                    else
                    {
                        despliegamodalm('visible','2','Falta seleccionar el cliente');
                        parent.despliegamodal2("hidden");
                    }
                }
            }

			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;

				if(_valor=="hidden")
				{
					document.getElementById('ventanam').src="";
				}
				else
				{
					switch(_tip)
					{
						case "1":	
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;
						break;

						case "2":	
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;
						break;

						case "3":	
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;
						break;

						case "4":	
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;
						break;	
					}
				}
			}

			function respuestaModalBusqueda2(tabla, id, nombre, serial, referencia)
			{
				switch(tabla)
				{
					case 'srvclientes': 
						document.getElementById('cliente').value = id;
						document.getElementById('nCliente').value = nombre;
						document.form2.buscaValorFactura.value = '1';
						document.form2.submit();
					break;	
                }
            }

			function funcionmensaje()
			{
				var idban=document.getElementById('codban').value;

				document.location.href = "serv-acuerdosDePago.php";
			}

			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":	
						document.form2.oculto.value='2';
						document.form2.submit();
					break;
				}
			}

			function guardar()
			{
				var codigo = document.getElementById('codban').value;
                var cliente = document.getElementById('cliente').value;
                var valorUnitario = document.getElementById('valorUnitario').value;
				var valorTotal = document.getElementById('valorTotal').value;

				if (codigo != "" && cliente != "" && valorUnitario != "" && valorTotal != '') 
                {
                    var mesesAbonados = parseInt(document.getElementById('meses_abonados').value);

                    if(mesesAbonados > 1)
                    {
                        despliegamodalm('visible','4','Esta Seguro de Guardar','1');		
                    }
                    else
                    {
                        despliegamodalm('visible','2','Si se va realizar un abono adelantado el numero de meses debe ser mayor a mayor a 0');
                    }
                }
				else 
				{

                    despliegamodalm('visible','2','Falta información para crear el acuerdo.');
                }
			}

			function actualizar()
			{
				document.form2.submit();
			}

            function calcularValorTotal()
            {
                var cuotas = parseInt(document.getElementById('meses_abonados').value);
    
                if(parseInt(cuotas) > 0)
                {
                    document.form2.calcularValorMeses.value = '1';
					document.form2.buscaValorFactura.value = '1';
                    document.form2.submit();
                }
                else
                {
                    document.getElementById('meses_abonados').value = '';
                    despliegamodalm('visible','2','No puede colocar meses menores o iguales a cero');
                }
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
					<a href="serv-acuerdosDePago.php" class="mgbt"><img src="imagenes/add.png"/></a>

					<a onclick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>

					<a href="serv-acuerdosDePagoBuscar.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>

					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>

					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>

					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>

                    <a href="serv-menuRecaudo.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
			</tr>
		</table>

		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>

		<form name="form2" method="post" action="">
			<?php 
				if(@$_POST['oculto'] == "")
				{				
					$_POST['codban'] = selconsecutivo('srvrecaudo_adelanto','id');
				}

                if(@$_POST['buscaValorFactura'] == '1')
                {
					//inicio de variables
					$cargoFijo = 0;
					$consumoBasico = 0;
					$contribuciones = 0;
					$subsidios = 0;
					$porcentaje = 0;
					$total = 0;

					//consulto estrato
					$sqlCliente = "SELECT id_estrato FROM srvclientes WHERE id = '$_POST[cliente]'";
					$resCliente = mysqli_query($linkbd,$sqlCliente);
					$rowCliente = mysqli_fetch_row($resCliente);

					//consulta servicios asignados
					$sqlServicios = "SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes = '$_POST[cliente]'";
					$resServicios = mysqli_query($linkbd,$sqlServicios);
					while($rowServicios = mysqli_fetch_row($resServicios))
					{
						//consulto cargo fijo
						$sqlCargoFijo = "SELECT costo_unidad FROM srvcargo_fijo WHERE id_servicio = '$rowServicios[0]' AND id_estrato = '$rowCliente[0]' AND estado = 'S'";
						$resCargoFijo = mysqli_query($linkbd,$sqlCargoFijo);
						$rowCargoFijo = mysqli_fetch_row($resCargoFijo);

						$cargoFijo = $rowCargoFijo[0];

						//consulta consumo basico
						$sqlConsumoBasico = "SELECT costo_unidad FROM srvcostos_estandar WHERE id_servicio = '$rowServicios[0]' AND id_estrato = '$rowCliente[0]' AND estado = 'S'";	
						$resConsumoBasico = mysqli_query($linkbd,$sqlConsumoBasico);
						$rowConsumoBasico = mysqli_fetch_row($resConsumoBasico);

						$consumoBasico = $rowConsumoBasico[0];

						$cargoFijoAndConsumoBasico = $cargoFijo + $consumoBasico;

						//consulta contribuciones
						$sqlContribuciones = "SELECT porcentaje, valor FROM srvcontribuciones WHERE id_estrato = '$rowCliente[0]' AND id_servicio = '$rowServicios[0]'";
						$resContribuciones = mysqli_query($linkbd,$sqlContribuciones);
						$rowContribuciones = mysqli_fetch_row($resContribuciones);

						if(isset($rowContribuciones[0]))
						{
							$porcentaje = $rowContribuciones[0] / 100;

							if($rowContribuciones[0] != 0)
							{
								$contribuciones = $cargoFijoAndConsumoBasico * $porcentaje;
							}
							else
							{
								$contribuciones = $cargoFijoAndConsumoBasico - $rowContribuciones[1];
							}
						}

						//subsidios
						$sqlSubsidio = "SELECT porcentaje, valor FROM srvsubsidios WHERE id_estrato = '$rowCliente[0]' AND id_servicio = '$rowServicios[0]'";
						$resSubsidio = mysqli_query($linkbd,$sqlSubsidio);
						$rowSubsidio = mysqli_fetch_row($resSubsidio);

						if(isset($rowSubsidio[0]))
						{
							$porcentaje = $rowSubsidio[0] / 100;
							
							if($rowSubsidio[0] != 0)
							{
								
								$subsidios = $cargoFijoAndConsumoBasico * $porcentaje;
							}
							else
							{
								$subsidios = $cargoFijoAndConsumoBasico - $rowSubsidio[1];
							}
						}

						//nombre servicios
						$sqlNombreServicios = "SELECT nombre FROM srvservicios WHERE id = '$rowServicios[0]'";
						$resNombreServicios = mysqli_query($linkbd,$sqlNombreServicios);
						$rowNombreServicios = mysqli_fetch_row($resNombreServicios);

						$total = $cargoFijo + $consumoBasico + $contribuciones - $subsidios;

						$_POST['codigoServicio'][] = $rowServicios[0];
						$_POST['nombreServicio'][] = $rowNombreServicios[0];
						$_POST['cargoFijo'][]      = $cargoFijo;
						$_POST['consumoBasico'][]  = $consumoBasico;
						$_POST['subsidios'][]      = $subsidios;
						$_POST['contribuciones'][] = $contribuciones;
						$_POST['valorReal'][]      = $total;

						$_POST['totalCargoFijo']       = $_POST['totalCargoFijo'] + $cargoFijo;
                        $_POST['totalConsumoBasico']   = $_POST['totalConsumoBasico'] + $consumoBasico;
                        $_POST['totalContribuciones']  = $_POST['totalContribuciones'] + $contribuciones;
                        $_POST['totalSubsidios']       = $_POST['totalSubsidios'] + $subsidios;
                        $_POST['totalValorReal']       = $_POST['totalValorReal'] + $total;
                        
					}

					$_POST['valorUnitario'] = $total;

					
                }

				if(@$_POST['calcularValorMeses'] == '1')
				{
					$_POST['valorTotal'] = $_POST['valorUnitario'] * $_POST['meses_abonados'];
				}
			?>
			<div>
				<table class="inicio ancho">
					<tr>
						<td class="titulos" colspan="6">.: Pago adelantado de facturas</td>

						<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
					</tr>

					<tr>
						<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

						<td style="width:15%;">
							<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['codban'];?>" style="width:100%;height:30px;text-align:center;" readonly/>
						</td>

						<td class="saludo1">Cliente:</td>

						<td>
							<input type="text" name='cliente' id='cliente'  value="<?php echo @$_POST['cliente']?>" style="text-align:center; width:100%;" onclick = "despliegamodal2('visible', 'srvclientes');"  class="colordobleclik" readonly>
						</td>

						<td colspan="2">
							<input type="text" name="nCliente" id="nCliente" value="<?php echo @$_POST['nCliente']?>" style="width:100%;height:30px;" readonly>
						</td>
					</tr>

					<tr>
						<td class="tamano01">Valor Mensual</td>

						<td>
							<input type="text" name="valorUnitario" id="valorUnitario" value="<?php echo $_POST['valorUnitario'] ?>" style="height: 30px; text-align:center;" readonly>
						</td>

						<td class="tamano01" style="width: 150px;">Meses a abonar</td>

						<td>
							<input type="text" name="meses_abonados" id="meses_abonados" value="<?php echo $_POST['meses_abonados'] ?>" style="height: 30px; text-align:center;" onblur="calcularValorTotal()">
						</td>

						<td class="tamano01" style="width: 150px;">Valor Total:</td>

						<td>
							<input type="text" name="valorTotal" id="valorTotal" value="<?php echo $_POST['valorTotal'] ?>" style="height: 30px; text-align:center;" readonly>
						</td>
					</tr>
				</table>
			</div>
			<br>
			<div>
				<table class="inicio">
					<tr><td class="titulos" colspan="12">.: Informaci&oacute;n Factura Mensual</td></tr>

					<tr class="titulos2">
						<td style="text-align:center;">C&oacute;digo</td>
						<td style="text-align:center;">Servicio</td>
						<td style="text-align:center;">Cargo Fijo</td>
						<td style="text-align:center;">Consumo Basico</td>
						<td style="text-align:center;">Contribuciones</td>
						<td style="text-align:center;">Subsidios</td>
						<td style="text-align:center;">Valor real</td>
					</tr>

					<?php
					for ($x=0;$x< count($_POST['codigoServicio']);$x++)
					{
						echo "
							<tr class='saludo1a'>
								<td class='' style='text-align:center;width:5%;'>".$_POST['codigoServicio'][$x]."</td>

								<td class='' style='text-align:center;width:10%;'>".$_POST['nombreServicio'][$x]."</td>

								<td class='' style='text-align:center;width:9%;'>".number_format($_POST['cargoFijo'][$x],2,',','.')."</td>
							
								<td class='' style='text-align:center;width:9%;'>".number_format($_POST['consumoBasico'][$x],2,',','.')."</td>

								<td class='' style='text-align:center;width:9%;'>".number_format($_POST['contribuciones'][$x],2,',','.')."</td>
									
								<td class='' style='text-align:center;width:9%;'>".number_format($_POST['subsidios'][$x],2,',','.')."</td>
							
								<td class='' style='text-align:center;width:9%;'>".number_format($_POST['valorReal'][$x],2,',','.')."</td>
							</tr>";
					}
					
					echo "
					<tr class='titulos2'>
						<td style='text-align:center;' colspan='2'>Total:</td>

						<td style='text-align:center;'>".number_format($_POST['totalCargoFijo'],2,',','.')."</td>
						
						<td style='text-align:center;'>".number_format($_POST['totalConsumoBasico'],2,',','.')."</td>

						<td style='text-align:center;'>".number_format($_POST['totalContribuciones'],2,',','.')."</td>
							
						<td style='text-align:center;'>".number_format($_POST['totalSubsidios'],2,',','.')."</td>

						<td style='text-align:center;'>".number_format($_POST['totalValorReal'],2,',','.')."</td>
					</tr>";    
				?>
				</table>
			</div>

			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<input type="hidden" name="buscaValorFactura" id="buscaValorFactura" value=""/>
			<input type="hidden" name="calcularValorMeses" id="calcularValorMeses" value=""/>

			<?php 
				if(@$_POST['oculto'] == "2")
				{
                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
					$fechaAcuerdo="$fecha[3]-$fecha[2]-$fecha[1]";

					//validar si ya tiene un acuerdo vigente este cliente
					$sqlvalidar = "SELECT id FROM srvcortes_detalle WHERE id_cliente = '$_POST[cliente]' AND estado = 'S' ";
					$resvalidar = mysqli_query($linkbd,$sqlvalidar);
					$rowvalidar = mysqli_fetch_row($resvalidar);

					if(!isset($rowvalidar[0]))
					{
						echo "hola";
					}
					else
					{
						echo "<script>despliegamodalm('visible','1','El Cliente ya tiene un acuerdo de pago en vigencia.');</script>";
					}
						
				}
			?>
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>
