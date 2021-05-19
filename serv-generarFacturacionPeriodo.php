<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	error_reporting(E_ALL);
	ini_set('display_errors', '1');
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
        <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<style>

			.onoffswitch
			{
				position: relative; width: 71px;
				-webkit-user-select:none;
				-moz-user-select:none;
				-ms-user-select: none;
			}
			.onoffswitch-checkbox {display: none;}
			.onoffswitch-label 
			{
				display: block;
				overflow: hidden;
				cursor: pointer;
				border: 2px solid #DDE6E2;
				border-radius: 20px;
			}
			.onoffswitch-inner 
			{
				display: block;
				width: 200%;
				margin-left: -100%;
				transition: margin 0.3s ease-in 0s;
			}
			.onoffswitch-inner:before, .onoffswitch-inner:after
			{
				display: block;
				float: left;
				width: 50%;
				height: 23px;
				padding: 0;
				line-height: 23px;
				font-size: 14px;
				color: white;
				font-family: Trebuchet, Arial, sans-serif;
				font-weight: bold;
				box-sizing: border-box;
			}
			.onoffswitch-inner:before
			{
				content: "SI";
				padding-left: 10px;
				background-color: #51C3E0;
				color: #FFFFFF;
			}
			.onoffswitch-inner:after 
			{
				content: "NO";
				padding-right: 10px;
				background-color: #EEEEEE; color: #999999;
				text-align: right;
			}
			.onoffswitch-switch 
			{
				display: block;
				width: 17px; 
				margin: 3px;
				background: #FFFFFF;
				position: absolute;
				top: 0; 
				bottom: 0;
				right: 44px;
				border: 2px solid #DDE6E2;
				border-radius: 20px;
				transition: all 0.3s ease-in 0s;
			}
			.onoffswitch-checkbox:checked + .onoffswitch-label .onoffswitch-inner {margin-left: 0;}
			.onoffswitch-checkbox:checked + .onoffswitch-label .onoffswitch-switch {right: 0px;}
		</style>
        <style>
        SELECT 
        {   
            font-size: 9pt;   
            font-family : Arial, Helvetica, sans-serif;   
        }
        option
        {
	        font-size:15px
        }
        </style>

		<script>

			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor == "hidden")
				{
					document.getElementById('ventanam').src = "";
				}
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;
                        break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;
                        break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;
                        break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;
                        break;	
					}
				}
			}

			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":	document.form2.oculto.value = '2';
								document.form2.submit();
								break;
				}
			}

            function generarFacturacion()
            {
				var Servicio = document.getElementById('servicio').value;
				var FechaInicial = document.getElementById('fecha_inicial').value;
				var FechaFinal = document.getElementById('fecha_final').value;
				var FechaLimite = document.getElementById('fecha_limite').value;
				var FechaImpresion = document.getElementById('fecha_impresion').value;
				var TipoMovimiento = document.getElementById('tipoMovimiento').value;

                if(Servicio != '' && FechaInicial != '' && FechaFinal != '' && FechaLimite != '' && FechaImpresion != '' && TipoMovimiento != '')
                {	 
                    document.form2.oculto.value = '3';
                    document.form2.submit();
                }
                else 
                {
                    alert("Falta informacion para poder Agregar");
                }
            }

			function funcionmensaje()
			{
				document.location.href = "serv-generarFacturacionPeriodo.php";
			}

			function guardar()
			{
				var validacion01 = document.getElementById('codban').value;
				var validacion02 = document.getElementById('nomban').value;
				var validacion03 = document.getElementById('servicio').value

				if (validacion01.trim() != '' && validacion02.trim() && validacion03 != '') 
				{
					despliegamodalm('visible','4','Esta Seguro de Guardar','1');
				}
				else 
				{
					despliegamodalm('visible','2','Falta informaci&oacute;n para crear la Anomalia');
				}
			}

			function cambiocheck()
			{
				if(document.getElementById('myonoffswitch').value == 'S')
				{
					document.getElementById('myonoffswitch').value = 'N';
				}
				else
				{
					document.getElementById('myonoffswitch').value = 'S';
				}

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
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href=''" class="mgbt"/>
					<img src="imagenes/guarda.png" title="Guardar" onClick="guardar()" class="mgbt"/>
					<img src="imagenes/busca.png" title="Buscar" onClick="location.href=''" class="mgbt"/>
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("serv");?>" class="mgbt">
					<a href="serv-menuFacturacion01.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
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
				if(@ $_POST['oculto'] == "")
				{
					$_POST['onoffswitch'] = "S";
					$_POST['codigo'] = selconsecutivo('srvcortes','numero_corte');
				}
			?>

			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">.: Generar Facturaci&oacute;n</td>
					<td class="cerrar" style="width:10%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

                <tr>
                    <td class="tamano01" style="width:8%;">Facturaci&oacute;n Numero:</td>
					<td style="width:15%;">
						<input type="text" name="codigo" id="codigo" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['codigo'];?>" style="width:100%;height:30px;" readonly/>
					</td>

                    <td  class="tamano01">Servicios a Facturar</td>
                    <td colspan="2">
                        <select  name="servicio" id="servicio" style="width:100%;height:30px;"  onchange='actualizar()'>
							<option value="-1">Seleccione ...</option>
                            <option value="TODOS">0 - TODOS LOS SERVICIOS</option>
							<?php
								$sqlr="SELECT * FROM srvservicios";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($resp))
								{
									if(@ $_POST['servicio']==$row[0])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[1]</option>";}
								}
							?>
						</select>
                    </td>
                </tr>
                <tr>
                    <td class="tamano01" style="width:3cm;">Fecha Inicial de Corte:</td>
					<td>
                        <input type="text" name="fecha_inicial" id="fecha_inicial" value="<?php echo @ $_POST['fecha_inicial']?>" maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;" readonly/>
                            <a href="#" onClick="displayCalendarFor('fecha_inicial');" title="Calendario">
                                <img src="imagenes/calendario04.png" style="width:25px;">
                            </a>
                    </td>

                    <td class="tamano01" style="width:15%;">Fecha Final de Corte:</td>
					<td>
                        <input type="text" name="fecha_final" id="fecha_final" value="<?php echo @ $_POST['fecha_final']?>" maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;" readonly/>
                            <a href="#" onClick="displayCalendarFor('fecha_final');" title="Calendario">
                                <img src="imagenes/calendario04.png" style="width:25px;">
                            </a>
                    </td>
                </tr>
                <tr>
                    <td class="tamano01" style="width:10%;">Fecha Limite de Pago:</td>
					<td>
                        <input type="text" name="fecha_limite" id="fecha_limite" value="<?php echo @ $_POST['fecha_limite']?>" maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;" readonly/>
                            <a href="#" onClick="displayCalendarFor('fecha_limite');" title="Calendario">
                                <img src="imagenes/calendario04.png" style="width:25px;">
                            </a>
                    </td>
					<td class="tamano01" style="width:15%;">Fecha de Impresi&oacute;n:</td>
					<td>
                        <input type="text" name="fecha_impresion" id="fecha_impresion" value="<?php echo @ $_POST['fecha_impresion']?>" maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;" readonly/>
                            <a href="#" onClick="displayCalendarFor('fecha_impresion');" title="Calendario">
                                <img src="imagenes/calendario04.png" style="width:25px;">
                            </a>
                    </td>

                </tr>
				<tr>
				<td  class="tamano01">Tipo de Movimiento</td>
                    <td colspan="1">
                        <select  name="tipoMovimiento" id="tipoMovimiento" style="width:100%;height:30px;">
							<option value="-1">Seleccione ...</option>
							<?php
								$sqlr="SELECT * FROM srvtipo_movimiento";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($resp))
								{
									if(@ $_POST['tipoMovimiento']==$row[0])
									{
										echo "<option value='$row[1]$row[0]' SELECTED>$row[1]$row[0] - $row[2]</option>";
									}
									else{echo "<option value='$row[1]$row[0]'>$row[1]$row[0] - $row[2]</option>";}
								}
							?>
						</select>
                    </td>
					<td></td>
					<td>
					<input type="button" name="agregar" id="agregar" style="height:30px;" value="Generar Facturaci&oacute;n" onClick="generarFacturacion()">
					</td>
				</tr>

				
			</table>
        <div class="subpantalla" style="height:56%; width:99.6%; overflow-x:hidden;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="9">Detalles de Clientes</td>
                </tr>
                <tr>
                    <td class="titulos2">Corte</td>
                    <td class="titulos2">Codigo Cliente</td>
                    <td class="titulos2">Cliente</td>
					<td class="titulos2">Tipo Movimiento</td>
					<td class="titulos2">Numero de Facturaci&oacute;n</td>
                    <td class="titulos2">Servicio</td>
                    <td class="titulos2">Tipo de Cobro</td>
                    <td class="titulos2">Credito</td>
                    <td class="titulos2">Debito</td>
                </tr>
        </div>
			<input type="hidden" name="oculto" id="oculto" value="1"/>

			<?php 

				$corte = $_POST['codigo'];
				$id_cliente = array();
				$numero_facturacion = array();
				$tipoMovimiento = array();
				$fechaMovimiento = array();
				$id_servicio = array();
				$id_tipo_cobro = array();
				$credito = array();
				$debito = array();
				$saldo = array();


				//srvcortes_detalles
				$id_cliente2 = array();
				$id_corte = array();
				$numero_facturacion2 = array();
				$estado_pago = array();

				//Variables publicas
				$valortotalLectura = 0;
				$cargoFijo = 0;
				$porcentaje = 0;
				$totalSubsidio = 0;
				$contFacturacion = 0;
				

                if(@ $_POST['oculto'] == "3")
				{						
					$numeroTipoMovimiento = $_POST['tipoMovimiento'];
					$contFacturacion = selconsecutivo('srvcortes_detalle','numero_facturacion');

					$sqlMAXCorte = "SELECT MAX(corte) FROM srvdetalles_facturacion";
					$respMAXCorte = mysqli_query($linkbd,$sqlMAXCorte);
					$rowMAXCorte = mysqli_fetch_row($respMAXCorte);

					$sqlCliente = "SELECT id,id_tercero,id_estrato FROM srvclientes ORDER BY id";
					$respCliente = mysqli_query($linkbd,$sqlCliente);
					
					while($rowCliente = mysqli_fetch_row($respCliente))
					{			
						/*
						Tipo de cobro
						1. CARGO FIJO
						2. TARIFA SIN MEDIDOR
						3. TARIFA CON MEDIDOR
						4. OTROS COBROS
						5. SUBSIDIOS
						6. EXONERACIONES
						*/

						//srvcortes_detalles

						$id_cliente2[] 		  = $rowCliente[0];
						$id_corte[] 		  = $_POST['codigo'];
						$numero_facturacion2[] = $contFacturacion;
						$estado_pago[]		  = 'S';


						$sqlAsignacionServicio = "SELECT id_servicio, tarifa_medidor FROM srvasignacion_servicio WHERE id_clientes = '$rowCliente[0]' ORDER BY id_servicio";
						$respAsignacionServicio = mysqli_query($linkbd,$sqlAsignacionServicio);

						while($rowAsignacionServicio = mysqli_fetch_row($respAsignacionServicio))
						{
							
							//nombre servicio
							$sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$rowAsignacionServicio[0]' ";
							$respServicio = mysqli_query($linkbd,$sqlServicio);
							$rowServicio = mysqli_fetch_row($respServicio);

							//Cargo fijo de cada servicio
							$sqlCargoFijo = "SELECT costo_unidad FROM srvcargo_fijo WHERE id_servicio = '$rowAsignacionServicio[0]' AND id_estrato = '$rowCliente[2]' ";
							$respCargoFijo = mysqli_query($linkbd,$sqlCargoFijo);
							$rowCargoFijo = mysqli_fetch_row($respCargoFijo);

							$cargoFijo = $rowCargoFijo[0];

							//Tiene datos

							$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 1 ";
							$respId = mysqli_query($linkbd,$sqlId);
							$rowId = mysqli_fetch_row($respId);

							$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
							$respSaldo = mysqli_query($linkbd,$sqlSaldo);
							$rowSaldo = mysqli_fetch_row($respSaldo);

							$id_cliente[] 		  = $rowCliente[0];
							$numero_facturacion[] = $contFacturacion;
							$tipoMovimiento[]	  = $_POST['tipoMovimiento'];
							$id_servicio[] 		  = $rowAsignacionServicio[0];	
							$id_tipo_cobro[]	  = 1;
							$credito[]		   	  = $cargoFijo;
							$debito[]		   	  = 0;
							$saldo[] 			  = $rowSaldo[0];
							
							//Tarifa con medidor o sin medidor
							if($rowAsignacionServicio[1] == 'S')
							{
								$sqlLectura = "SELECT valormedicion FROM srvlectura WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' ";
								$respLectura = mysqli_query($linkbd,$sqlLectura);
								$rowLectura = mysqli_fetch_row($respLectura);
								
							
								$sqlTarifa = "SELECT costo_unidad FROM srvtarifas WHERE id_servicio = '$rowAsignacionServicio[0]' AND id_estrato = '$rowCliente[2]' AND $rowLectura[0] BETWEEN rango_inicial AND  rango_final";
								$respTarifa = mysqli_query($linkbd,$sqlTarifa);
								$rowTarifa = mysqli_fetch_row($respTarifa);
								$valortotalLectura = $rowLectura[0] * $rowTarifa[0];

								//Tiene datos

								$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 3 ";
								$respId = mysqli_query($linkbd,$sqlId);
								$rowId = mysqli_fetch_row($respId);
	
								$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
								$respSaldo = mysqli_query($linkbd,$sqlSaldo);
								$rowSaldo = mysqli_fetch_row($respSaldo);								
								
								$id_cliente[] 		  = $rowCliente[0];
								$numero_facturacion[] = $contFacturacion;
								$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
								$id_servicio[] 		  = $rowAsignacionServicio[0];	
								$id_tipo_cobro[]	  = 3;
								$credito[]		   	  = $valortotalLectura;
								$debito[]		   	  = 0;
								$saldo[]			  = $rowSaldo[0];
								
							}
							else
							{
								$sqlCostoEstandar = "SELECT costo_unidad FROM srvcostos_estandar WHERE id_servicio = '$rowAsignacionServicio[0]' AND id_estrato = '$rowCliente[2]' ";
								$respCostoEstandar = mysqli_query($linkbd,$sqlCostoEstandar);
								$rowCostoEstandar = mysqli_fetch_row($respCostoEstandar);
								
								$valortotalLectura = $rowCostoEstandar[0];

								$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 2 ";
								$respId = mysqli_query($linkbd,$sqlId);
								$rowId = mysqli_fetch_row($respId);
	
								$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
								$respSaldo = mysqli_query($linkbd,$sqlSaldo);
								$rowSaldo = mysqli_fetch_row($respSaldo);								

								//Tiene datos
								$id_cliente[] 		  = $rowCliente[0];
								$numero_facturacion[] = $contFacturacion;
								$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
								$id_servicio[] 		  = $rowAsignacionServicio[0];	
								$id_tipo_cobro[]	  = 2;
								$credito[]		   	  = $valortotalLectura;
								$debito[]		   	  = 0;
								$saldo[]			  = $rowSaldo[0];
								
							}

							//Otros Cobros

							$sqlAsignacionOtroCobro = "SELECT id_otro_cobro FROM srvasignacion_otroscobros WHERE id_cliente = '$rowCliente[0]' ";
							$respAsignacionOtroCobro = mysqli_query($linkbd,$sqlAsignacionOtroCobro);
							$rowAsignacionOtroCobro = mysqli_fetch_row($respAsignacionOtroCobro);
		
								
							if($rowAsignacionOtroCobro[0] != '')
							{
								$sqlOtroCobro = "SELECT valor FROM srvotroscobros WHERE id_estrato = '$rowCliente[2]' AND id_servicio = '$rowAsignacionServicio[0]' ";
								$respOtroCobro = mysqli_query($linkbd,$sqlOtroCobro);
								$rowOtroCobro = mysqli_fetch_row($respOtroCobro);

								if($rowOtroCobro != '')
								{

									$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 4 ";
									$respId = mysqli_query($linkbd,$sqlId);
									$rowId = mysqli_fetch_row($respId);
		
									$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
									$respSaldo = mysqli_query($linkbd,$sqlSaldo);
									$rowSaldo = mysqli_fetch_row($respSaldo);									

									//Tiene datos

									$id_cliente[]  		  = $rowCliente[0];
									$numero_facturacion[] = $contFacturacion;
									$tipoMovimiento[]  	  = $_POST['tipoMovimiento'];
									$id_servicio[] 		  = $rowAsignacionServicio[0];	
									$id_tipo_cobro[]	  = 4;
									$credito[]		   	  = $rowOtroCobro[0];
									$debito[]		   	  = 0;
									$saldo[]			  = $rowSaldo[0];
								}
								else
								{
									//NO Tiene datos
								}
							}
							else
							{
								//NO Tiene datos
							}

							//Subsidios
							/* Aplicacion: 1. Cargo Fijo + Lectura, 2. Lectura, 3. Cargo Fijo*/
							$sqlAsignacionSubsidio = "SELECT particular FROM srvasignacion_subsidios WHERE estado = 'S' ";
							$respAsignacionSubsidio = mysqli_query($linkbd,$sqlAsignacionSubsidio);
							$rowAsignacionSubsidio = mysqli_fetch_row($respAsignacionSubsidio);

							if($rowAsignacionSubsidio[0] == 'S')
							{
								$sqlAsignacionSubsidio = "SELECT id_subsidio FROM srvasignacion_subsidios WHERE id_cliente = '$rowCliente[0]' ";
								$respAsignacionSubsidio = mysqli_query($linkbd,$sqlAsignacionSubsidio);
								$rowAsignacionSubsidio = mysqli_fetch_row($respAsignacionSubsidio);

								if($rowAsignacionSubsidio[0] != '')
								{
									$sqlSubsidio = "SELECT porcentaje, valor, aplicacion FROM srvsubsidios WHERE id = '$rowAsignacionSubsidio[0]' AND id_servicio = '$rowAsignacionServicio[0]' ";
									$respSubsidio = mysqli_query($linkbd,$sqlSubsidio);
									$rowSubsidio = mysqli_fetch_row($respSubsidio);

									if($rowSubsidio[0] != 0)
									{
										//1. Cargo Fijo + Lectura
										if($rowSubsidio[2] == 1)
										{
											$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
											$respId = mysqli_query($linkbd,$sqlId);
											$rowId = mysqli_fetch_row($respId);
				
											$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
											$respSaldo = mysqli_query($linkbd,$sqlSaldo);
											$rowSaldo = mysqli_fetch_row($respSaldo);											

											//Tiene datos
											$porcentaje = $rowSubsidio[0] / 100;
											$totalCargoFijoAndLectura = 0;
											$totalCargoFijoAndLectura = $valortotalLectura + $cargoFijo;
											$totalSubsidio = $totalCargoFijoAndLectura * $porcentaje;

											$id_cliente[] 		  = $rowCliente[0];
											$numero_facturacion[] = $contFacturacion;
											$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];	
											$id_servicio[] 		  = $rowAsignacionServicio[0];	
											$id_tipo_cobro[]	  = 5;
											$credito[]		   	  = 0;
											$debito[]		   	  = $totalSubsidio;
											$saldo[]			  = $rowSaldo[0];

											$porcentaje = 0;
											$totalCargoFijoAndLectura = 0;
										}

										//2.Lectura
										if($rowSubsidio[2] == 2)
										{
											$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
											$respId = mysqli_query($linkbd,$sqlId);
											$rowId = mysqli_fetch_row($respId);
				
											$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
											$respSaldo = mysqli_query($linkbd,$sqlSaldo);
											$rowSaldo = mysqli_fetch_row($respSaldo);											

											//Tiene datos
											$porcentaje = $rowSubsidio[0] / 100;
											$totalCargoFijoAndLectura = 0;
											$totalCargoFijoAndLectura = $valortotalLectura;
											$totalSubsidio = $totalCargoFijoAndLectura * $porcentaje;

											$corte[] 			  = $rowCliente[0];
											$numero_facturacion[] = $contFacturacion;
											$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];	
											$id_servicio[] 		  = $rowAsignacionServicio[0];	
											$id_tipo_cobro[]	  = 5;
											$credito[]		   	  = 0;
											$debito[]		      = $totalSubsidio;
											$saldo[]			  = $rowSaldo[0];
											
											$porcentaje = 0;
											$totalCargoFijoAndLectura = 0;
										}

										//3. Cargo Fijo
										if($rowSubsidio[2] == 3)
										{
											$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
											$respId = mysqli_query($linkbd,$sqlId);
											$rowId = mysqli_fetch_row($respId);
				
											$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
											$respSaldo = mysqli_query($linkbd,$sqlSaldo);
											$rowSaldo = mysqli_fetch_row($respSaldo);											

											//Tiene datos
											$porcentaje = $rowSubsidio[0] / 100;
											$totalCargoFijoAndLectura = 0;
											$totalCargoFijoAndLectura = $cargoFijo;
											$totalSubsidio = $totalCargoFijoAndLectura * $porcentaje;

											$id_cliente[] 		  = $rowCliente[0];
											$numero_facturacion[] = $contFacturacion;
											$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
											$id_servicio[] 		  = $rowAsignacionServicio[0];	
											$id_tipo_cobro[]	  = 5;
											$credito[]		   	  = 0;
											$debito[]		      = $totalSubsidio;
											$saldo[]			  = $rowSaldo[0];

											$porcentaje = 0;
											$totalCargoFijoAndLectura = 0;
										}
									}

									if($rowSubsidio[1] != 0)
									{
										//1. Cargo Fijo + Lectura
										if($rowSubsidio[2] == 1)
										{
											$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
											$respId = mysqli_query($linkbd,$sqlId);
											$rowId = mysqli_fetch_row($respId);
				
											$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
											$respSaldo = mysqli_query($linkbd,$sqlSaldo);
											$rowSaldo = mysqli_fetch_row($respSaldo);											

											//Tiene datos
											$porcentaje = $rowSubsidio[1];
											$totalCargoFijoAndLectura = $valortotalLectura + $cargoFijo;
											$totalSubsidio = $totalCargoFijoAndLectura - $porcentaje;

											$id_cliente[] 		  = $rowCliente[0];
											$numero_facturacion[] = $contFacturacion;
											$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
											$id_servicio[] 		  = $rowAsignacionServicio[0];	
											$id_tipo_cobro[]	  = 5;
											$credito[]		   	  = 0;
											$debito[]		   	  = $totalSubsidio;
											$saldo[]			  = $rowSaldo[0];
										}

										//2. Lectura
										if($rowSubsidio[2] == 2)
										{
											$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
											$respId = mysqli_query($linkbd,$sqlId);
											$rowId = mysqli_fetch_row($respId);
				
											$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
											$respSaldo = mysqli_query($linkbd,$sqlSaldo);
											$rowSaldo = mysqli_fetch_row($respSaldo);											

											//Tiene datos
											$porcentaje = $rowSubsidio[1];
											$totalCargoFijoAndLectura = $valortotalLectura;
											$totalSubsidio = $totalCargoFijoAndLectura - $porcentaje;

											$id_cliente[] 		  = $rowCliente[0];
											$numero_facturacion[] = $contFacturacion;
											$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
											$id_servicio[] 		  = $rowAsignacionServicio[0];	
											$id_tipo_cobro[]	  = 5;
											$credito[]		   	  = 0;
											$debito[]		      = $totalSubsidio;
											$saldo[]			  = $rowSaldo[0];
										}

										//3. Cargo Fijo
										if($rowSubsidio[2] == 3)
										{
											$porcentaje = $rowSubsidio[1];
											$totalCargoFijoAndLectura = $cargoFijo;
											$totalSubsidio = $totalCargoFijoAndLectura - $porcentaje;

											$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
											$respId = mysqli_query($linkbd,$sqlId);
											$rowId = mysqli_fetch_row($respId);
				
											$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
											$respSaldo = mysqli_query($linkbd,$sqlSaldo);
											$rowSaldo = mysqli_fetch_row($respSaldo);											

											//Tiene datos
											$id_cliente[] 		  = $rowCliente[0];
											$numero_facturacion[] = $contFacturacion;
											$tipoMovimiento[]     = $_POST['tipoMovimiento'];
											$id_servicio[] 		  = $rowAsignacionServicio[0];	
											$id_tipo_cobro[]	  = 5;
											$credito[]		   	  = 0;
											$debito[]		      = $totalSubsidio;
											$saldo[]			  = $rowSaldo[0];
										}
									}
								}

								else
								{
									//NO Tiene datos
								}
							}

							if($rowAsignacionSubsidio[0] == 'N')
							{
								$sqlAsignacionSubsidio = "SELECT id_subsidio FROM srvasignacion_subsidios WHERE id_estrato = '$rowCliente[2]' ";
								$respAsignacionSubsidio = mysqli_query($linkbd,$sqlAsignacionSubsidio);
								$rowAsignacionSubsidio = mysqli_fetch_row($respAsignacionSubsidio);

								$sqlSubsidio = "SELECT porcentaje, valor FROM srvsubsidios WHERE id = '$rowAsignacionSubsidio[0]' AND id_estrato = '$rowCliente[2]' ";
								$respSubsidio = mysqli_query($linkbd,$sqlSubsidio);
								$rowSubsidio = mysqli_fetch_row($respSubsidio);

								if($rowAsignacionSubsidio[0] != '')
								{
									if($rowSubsidio[0] != 0)
									{
										$porcentaje = $rowSubsidio[0] / 100;
										$totalCargoFijoAndLectura = 0;
										$totalCargoFijoAndLectura = $valortotalLectura + $cargoFijo;
										$totalSubsidio = $totalCargoFijoAndLectura * $porcentaje;

										$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
										$respId = mysqli_query($linkbd,$sqlId);
										$rowId = mysqli_fetch_row($respId);
			
										$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
										$respSaldo = mysqli_query($linkbd,$sqlSaldo);
										$rowSaldo = mysqli_fetch_row($respSaldo);										

										//Tiene datos
										$id_cliente[] 		  = $rowCliente[0];
										$numero_facturacion[] = $contFacturacion;
										$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
										$id_servicio[] 		  = $rowAsignacionServicio[0];	
										$id_tipo_cobro[]	  = 5;
										$credito[]		   	  = 0;
										$debito[]		      = $totalSubsidio;
										$saldo[]			  = $rowSaldo[0];
									}
									else
									{
										$porcentaje = $rowSubsidio[1];
										$totalCargoFijoAndLectura = $valortotalLectura + $cargoFijo;
										$totalSubsidio = $totalCargoFijoAndLectura - $porcentaje;

										$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
										$respId = mysqli_query($linkbd,$sqlId);
										$rowId = mysqli_fetch_row($respId);
			
										$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
										$respSaldo = mysqli_query($linkbd,$sqlSaldo);
										$rowSaldo = mysqli_fetch_row($respSaldo);										

										//Tiene datos
										$id_cliente[]  		  = $rowCliente[0];
										$numero_facturacion[] = $contFacturacion;
										$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
										$id_servicio[] 		  = $rowAsignacionServicio[0];	
										$id_tipo_cobro[]	  = 5;
										$credito[]		   	  = 0;
										$debito[]			  = $totalSubsidio;
										$saldo[]			  = $rowSaldo[0];
									}
								}

								else
								{
									//NO Tiene datos
								}

							}

							//Exoneraciones

							$sqlExoneraciones = "SELECT * FROM srvexoneraciones WHERE id_servicio = '$rowAsignacionServicio[0]' AND estado = 'S' ";
							$respExoneraciones = mysqli_query($linkbd,$sqlExoneraciones);
							$rowExoneraciones = mysqli_fetch_row($respExoneraciones);
							if(isset($rowExoneraciones))
							{
								$sqlAsignacionExoneracion = "SELECT id FROM srvasignacion_exoneracion WHERE id_cliente ='$rowCliente[0]' AND id_exoneracion = '$rowExoneraciones[0]' AND estado = 'S' ";
								$respAsignacionExoneracion = mysqli_query($linkbd,$sqlAsignacionExoneracion);
								$rowAsignacionExoneracion = mysqli_fetch_row($respAsignacionExoneracion);

								if(isset($rowAsignacionExoneracion[0]))
								{
									$totalExoneracion = $valortotalLectura + $cargoFijo;

									$ExoneracionTotal = $valortotalLectura + $cargoFijo;

									$sqlId = "SELECT MAX(id) FROM srvdetalles_facturacion WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' AND id_tipo_cobro = 5 ";
									$respId = mysqli_query($linkbd,$sqlId);
									$rowId = mysqli_fetch_row($respId);
		
									$sqlSaldo = "SELECT saldo FROM srvdetalles_facturacion WHERE id = '$rowId[0]' ";
									$respSaldo = mysqli_query($linkbd,$sqlSaldo);
									$rowSaldo = mysqli_fetch_row($respSaldo);									

									//Tiene datos
									$id_cliente[] 		  = $rowCliente[0];
									$numero_facturacion[] = $contFacturacion;
									$tipoMovimiento[] 	  = $_POST['tipoMovimiento'];
									$id_servicio[] 		  = $rowAsignacionServicio[0];	
									$id_tipo_cobro[]	  = 6;
									$credito[]		   	  = 0;
									$debito[]		   	  = $ExoneracionTotal;
									$saldo[]			  = $rowSaldo[0];

									$ExoneracionTotal = 0;
								}
								else
								{
									//NO Tiene datos
								}
							}
							else
							{
								//NO Tiene datos
							}

						}

						$contFacturacion++;
					}

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_inicial'],$f);
					$fechaInicial="$f[3]-$f[2]-$f[1]";

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_final'],$f);
					$fechaFinal="$f[3]-$f[2]-$f[1]";

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_limite'],$f);
					$fechaLimite="$f[3]-$f[2]-$f[1]";

					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_impresion'],$f);
					$fechaImpresion="$f[3]-$f[2]-$f[1]";

					$sqlCorte = "INSERT INTO srvcortes (numero_corte, fecha_inicial, fecha_final, fecha_limite_pago, fecha_impresion, servicio, estado) VALUES ('".$_POST['codigo']."', '$fechaInicial', '$fechaFinal', '$fechaLimite', '$fechaImpresion', '".$_POST['servicio']."', 'S')";
					if (!mysqli_query($linkbd,$sqlCorte))
					{
						echo"<script>despliegamodalm('visible','2','No se pudo ejecutar la petici&oacute;n');</script>";
					}
					else 
					{
						echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
					}

					for($x=0; $x < count($id_cliente2); $x++)
					{
						$sqlCortesDetalles = "INSERT INTO srvcortes_detalle (id_cliente, id_corte, numero_facturacion, estado_pago) VALUES ('$id_cliente2[$x]', '$id_corte[$x]', '$numero_facturacion2[$x]', '$estado_pago[$x]') ";
						mysqli_query($linkbd,$sqlCortesDetalles);
					}

					for($x=0; $x < count($id_cliente); $x++)
					{
						$sqlDetalles_Facturacion = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$corte', '$id_cliente[$x]', '$numero_facturacion[$x]', '$tipoMovimiento[$x]', '$fechaImpresion', '$id_servicio[$x]', '$id_tipo_cobro[$x]', '$credito[$x]', '$debito[$x]', '$saldo[$x]','S') ";
						mysqli_query($linkbd,$sqlDetalles_Facturacion);
					}	

					
				}
				$totalCargoFijoAndLectura = $valortotalLectura + $cargoFijo;


				if(@ $_POST['oculto'] == "2")
				{
	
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