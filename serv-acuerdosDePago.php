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
                var factura = document.getElementById('numeroFactura').value;
				var valor = document.getElementById('valor').value;
                var tipoMovimiento = document.getElementById('tipoMovimiento').value;

				if (codigo != "" && cliente != "" && factura != "" && valor != '' && tipoMovimiento != '-1') 
                {
                    var cuotas = parseInt(document.getElementById('cuotas').value);

                    if(cuotas > 1)
                    {
                        despliegamodalm('visible','4','Esta Seguro de Guardar','1');		
                    }
                    else
                    {
                        despliegamodalm('visible','2','Si el cobro va hacer financiado el numero de cuotas debe ser mayor a 1');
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

			function cambiocheck2()
			{
				if(document.getElementById('financiado').value=='S')
				{
					document.getElementById('financiado').value='N';
				}
				else
				{
					document.getElementById('financiado').value='S';
				}

				document.form2.submit();
			}

            function valorcuotas(e)
            {
                var cuotas = parseInt(document.getElementById('cuotas').value);
    
                if(parseInt(cuotas) > 0)
                {
                    document.form2.oculto.value = '1';
                    document.form2.submit();
                }
                else
                {
                    document.getElementById('cuotas').value = '';
                    despliegamodalm('visible','2','No puede colocar cuotas menores o iguales a cero');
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
				if(@$_POST['oculto']=="")
				{
					$_POST['onoffswitch'] = "S";
					
					$_POST['codban'] = selconsecutivo('srvacuerdos_pago','id');
				}

                if(@$_POST['oculto'] == '1')
                {
                    $valorFactura = $_POST['valor'];
                    $numeroCuotas = $_POST['cuotas'];
                    $_POST['valorCuota'] = $valorFactura / $numeroCuotas;
                }
			?>

			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="10">.: Crear Acuerdo de Pago para Factura</td>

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

                    <td>
						<input type="text" name="nCliente" id="nCliente" value="<?php echo @$_POST['nCliente']?>" style="width:100%;height:30px;" readonly>
					</td>
				</tr>

				<tr>
                    <td class="saludo1">N&deg; Factura:</td>

					<td>
						<input type="text" name='numeroFactura' id='numeroFactura' value="<?php echo @$_POST['numeroFactura']?>" style="width: 100%; height: 30px; text-align:center;" onclick = "despliegamodal2('visible', 'srvfacturas');"  class="colordobleclik" readonly>
                    </td>
                    
					<td class="saludo1" style="width:3cm;">Fecha:</td>
                    
					<td style="width:15%;">
                        <input type="text" name="fecha" value="<?php echo @ $_POST['fecha']?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%; text-align:center;">&nbsp;
                        <img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/>
                    </td>
				</tr>

				<tr>
					<td class="saludo1">Valor de la factura:</td>

					<td>
						<input type="text" name="valor" id="valor" value="<?php echo @$_POST['valor']?>" style="height:30px; width: 197px; text-align:center;" readonly>
					</td>

                    <td class="saludo1" style="width: 68px; height: 30px">Numero de Cuotas</td>

                    <td>
                        <input type="text" name="cuotas" id="cuotas" value="<?php echo $_POST['cuotas'] ?>" maxlength="2" style="text-align:center; height: 30px;" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="valorcuotas(event);">
                    </td>
                </tr>

                <tr>
                    <td class="saludo1">Valor de la cuota:</td>

                    <td>
                        <input type="text" name="valorCuota" id="valorCuota" value="<?php echo @$_POST['valorCuota']?>" style="height:30px; width: 197px; text-align:center;" readonly>
                    </td>

                    <td class="tamano01">Tipo de Movimiento:</td>

                    <td>
                        <select  name="tipoMovimiento" id="tipoMovimiento" style="width:100%;height:30px;">
							<option class='aumentarTamaño' value="-1">:: SELECCIONE MOVIMIENTO ::</option>
							<?php
								$sqlr = "SELECT * FROM srvtipo_movimiento WHERE codigo = '02' AND tipo_movimiento = '2' ";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if(@ $_POST['tipoMovimiento'] == $row[0])
									{
										echo "<option class='aumentarTamaño' value='$row[1]$row[0]' SELECTED>$row[1]$row[0] - $row[2]</option>";
									}
									else{echo "<option class='aumentarTamaño' value='$row[1]$row[0]'>$row[1]$row[0] - $row[2]</option>";}
								}
							?>
						</select>
                    </td>
                </tr>
			</table>

			<input type="hidden" name="oculto" id="oculto" value="1"/>
            <input type="hidden" name="corte" id="corte" value="<?php echo $_POST['corte']?>"/>

			<?php 
				if(@$_POST['oculto'] == "2")
				{
                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
					$fechaAcuerdo="$fecha[3]-$fecha[2]-$fecha[1]";

                    $sqlCorteDetalles = "UPDATE srvcortes_detalle SET estado_pago = 'A' WHERE id_corte = '$_POST[corte]' AND numero_facturacion = '$_POST[numeroFactura]' ";
                    mysqli_query($linkbd,$sqlCorteDetalles);

                    $sqlConsultaTipoCobro = "SELECT id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = $_POST[numeroFactura] ORDER BY id_tipo_cobro";
                    $resConsultaTipoCobro = mysqli_query($linkbd,$sqlConsultaTipoCobro);

                    while($rowConsultaTipoCobro = mysqli_fetch_row($resConsultaTipoCobro))
                    {
                        if($rowConsultaTipoCobro[2] > 0)
                        {
                            $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$_POST[corte]', '$_POST[cliente]', '$_POST[numeroFactura]', '$_POST[tipoMovimiento]', '$fechaAcuerdo', $rowConsultaTipoCobro[0], $rowConsultaTipoCobro[1], 0, $rowConsultaTipoCobro[2], 0, 'S')";
                            echo $sql;
                            mysqli_query($linkbd,$sql);
                        }
                        elseif($rowConsultaTipoCobro[3] > 0)
                        {
                            $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$_POST[corte]', '$_POST[cliente]', '$_POST[numeroFactura]', '$_POST[tipoMovimiento]', '$fechaAcuerdo', $rowConsultaTipoCobro[0], $rowConsultaTipoCobro[1], $rowConsultaTipoCobro[3], 0, 0, 'S')";
                            echo $sql;
                            mysqli_query($linkbd,$sql);
                        }

                        // switch ($rowConsultaTipoCobro[1]) //Casos de tipo de cobro 
                        // {
                        //     case 1: //comprobante det cargo fijo
                        //         $cargoFijo = $rowConsultaTipoCobro[2] + $saldoCargoFijo;

                        //         $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        //         $resServicio = mysqli_query($linkbd,$sqlServicio);
                        //         $rowServicio = mysqli_fetch_row($resServicio);

                        //         $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        //         $resCliente = mysqli_query($linkbd,$sqlCliente);
                        //         $rowCliente = mysqli_fetch_row($resCliente);

                        //         $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        //         $resTerceros = mysqli_query($linkbd,$sqlTerceros);
                        //         $rowTerceros = mysqli_fetch_row($resTerceros);

                        //         $concepto = concepto_cuentasn2($rowServicio[0],'SS',10,$rowServicio[1],$fechaPago);

                        //         for($z=0; $z<count($concepto); $z++)
						// 			{
						// 				if($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N')
						// 				{
                        //                     //credito la cuenta credito va contra la caja o banco depende que elija la persona
                        //                     if($_POST['modoRecaudo'] == 'caja')
                        //                     {
                        //                         $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Cargo Fijo', '', '$cargoFijo', 0, '1', $fecha[3])";
						// 					    mysqli_query($linkbd,$sqlr);
                        //                     }
                        //                     elseif($_POST['modoRecaudo'] == 'banco')
                        //                     {
                        //                         $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Cargo Fijo', '', '$cargoFijo', 0, '1', $fecha[3])";
						// 					    mysqli_query($linkbd,$sqlr);
                        //                     }
						// 				}
						// 				if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') 
						// 				{
                        //                     //debito va con la cuenta que trae de la parametrización
						// 					$sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]','".$concepto[$z][0]."','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Cargo Fijo', '', 0, '$cargoFijo', '1' ,'$fecha[3]')";
						// 					mysqli_query($linkbd,$sqlr);
						// 				}
						// 			}
                        //     break;
                            
                        //     case 2: //comprobante det consumo basico
                        //         $consumoBasico = $rowConsultaTipoCobro[2] + $saldoConsumoBasico;

                        //         $sqlCliente = "SELECT id_tercero, id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        //         $resCliente = mysqli_query($linkbd,$sqlCliente);
                        //         $rowCliente = mysqli_fetch_row($resCliente);

                        //         $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        //         $resTerceros = mysqli_query($linkbd,$sqlTerceros);
                        //         $rowTerceros = mysqli_fetch_row($resTerceros);

                        //         $sqlServicio = "SELECT concepto_contable,centro_costo FROM srvcostos_estandar WHERE id_servicio = '$rowConsultaTipoCobro[0]' AND id_estrato = '$rowCliente[1]' ";
                        //         $resServicio = mysqli_query($linkbd,$sqlServicio);
                        //         $rowServicio = mysqli_fetch_row($resServicio);

                        //         $concepto = concepto_cuentasn2($rowServicio[0],'CB',10,$rowServicio[1],$fechaPago);

                        //         for($z=0; $z<count($concepto); $z++)
                        //         {
                        //             if($concepto[$z][3] == 'S' AND $concepto[$z][2] == 'N')
                        //             {
                        //                 if($_POST['modoRecaudo'] == 'caja')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo Basico', '', '$consumoBasico', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //                 elseif($_POST['modoRecaudo'] == 'banco')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo Basico', '', '$consumoBasico', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //             }
                        //             if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') 
                        //             {
                        //                 $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]','".$concepto[$z][0]."','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo Basico', '', 0, '$consumoBasico', '1' ,'$fecha[3]')";
                        //                 mysqli_query($linkbd,$sqlr);
                        //             }
                        //         }
                        //     break;

                        //     case 3://comprobante det consumo con lectura
                        //         $consumoConLectura = $rowConsultaTipoCobro[2] + $saldoConsumoConLectura;
                                
                        //         $sqlCliente = "SELECT id_tercero, id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        //         $resCliente = mysqli_query($linkbd,$sqlCliente);
                        //         $rowCliente = mysqli_fetch_row($resCliente);

                        //         $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        //         $resTerceros = mysqli_query($linkbd,$sqlTerceros);
                        //         $rowTerceros = mysqli_fetch_row($resTerceros);

                        //         $sqlServicio = "SELECT concepto_contable,centro_costo FROM srvtarifas WHERE id_servicio = '$rowConsultaTipoCobro[0]' AND id_estrato = '$rowCliente[1]' ";
                        //         $resServicio = mysqli_query($linkbd,$sqlServicio);
                        //         $rowServicio = mysqli_fetch_row($resServicio);

                        //         $concepto = concepto_cuentasn2($rowServicio[0],'CL',10,$rowServicio[1],$fechaPago);

                        //         for($z=0; $z<count($concepto); $z++)
                        //         {
                        //             if($concepto[$z][3] == 'S' AND $concepto[$z][2] == 'N')
                        //             {
                        //                 if($_POST['modoRecaudo'] == 'caja')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo con Lectura', '', '$consumoConLectura', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //                 elseif($_POST['modoRecaudo'] == 'banco')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo con Lectura', '', '$consumoConLectura', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //             }
                        //             if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') 
                        //             {
                        //                 $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]','".$concepto[$z][0]."','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo con Lectura', '', 0, '$consumoConLectura', '1' ,'$fecha[3]')";
                        //                 mysqli_query($linkbd,$sqlr);
                        //             }
                        //         }
                        //     break;

                        //     case 4://comprobante det otros cobros
                        //         $otroCobro = $rowConsultaTipoCobro[2] + $saldoOtroCobro;

                        //         $sqlAsignacionOtroCobro = "SELECT id_otro_cobro FROM srvasignacion_otroscobros WHERE id_cliente = '$_POST[id_cliente]' ";
                        //         $resAsignacionOtroCobro = mysqli_query($linkbd,$sqlAsignacionOtroCobro);
                        //         $rowAsignacionOtroCobro = mysqli_fetch_row($resAsignacionOtroCobro);

                        //         $sqlOtroCobro = "SELECT concepto FROM srvotroscobros WHERE id = '$rowAsignacionOtroCobro[0]' ";
                        //         $resOtroCobro = mysqli_query($linkbd,$sqlOtroCobro);
                        //         $rowOtroCobro = mysqli_fetch_row($resOtroCobro);

                        //         $sqlServicio = "SELECT cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        //         $resServicio = mysqli_query($linkbd,$sqlServicio);
                        //         $rowServicio = mysqli_fetch_row($resServicio);

                        //         $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        //         $resCliente = mysqli_query($linkbd,$sqlCliente);
                        //         $rowCliente = mysqli_fetch_row($resCliente);

                        //         $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        //         $resTerceros = mysqli_query($linkbd,$sqlTerceros);
                        //         $rowTerceros = mysqli_fetch_row($resTerceros);

                        //         $concepto = concepto_cuentasn2($rowOtroCobro[0],'SO',10,$rowServicio[0],$fechaPago);

                        //         for($z=0; $z<count($concepto); $z++)
                        //         {
                        //             if($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N')
                        //             {
                        //                 //credito la cuenta credito va contra la caja o banco depende que elija la persona
                        //                 if($_POST['modoRecaudo'] == 'caja')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', '$otroCobro', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //                 elseif($_POST['modoRecaudo'] == 'banco')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', '$otroCobro', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //             }
                        //             if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') 
                        //             {
                        //                 //debito va con la cuenta que trae de la parametrización
                        //                 $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]','".$concepto[$z][0]."','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', 0, '$otroCobro', '1' ,'$fecha[3]')";
                        //                 mysqli_query($linkbd,$sqlr);
                        //             }
                        //         }
                        //     break;

                        //     case 7: //comprobante det contribución
                        //         $contribucion = $rowConsultaTipoCobro[2] + $saldoContribucion;

                        //         $sqlCliente = "SELECT id_tercero,id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        //         $resCliente = mysqli_query($linkbd,$sqlCliente);
                        //         $rowCliente = mysqli_fetch_row($resCliente);

                        //         $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        //         $resTerceros = mysqli_query($linkbd,$sqlTerceros);
                        //         $rowTerceros = mysqli_fetch_row($resTerceros);

                        //         $sqlServicio = "SELECT cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        //         $resServicio = mysqli_query($linkbd,$sqlServicio);
                        //         $rowServicio = mysqli_fetch_row($resServicio);

                        //         $sqlContribuciones = "SELECT concepto FROM srvcontribuciones WHERE id_estrato = '$rowCliente[1]' ";
                        //         $resContribuciones = mysqli_query($linkbd,$sqlContribuciones);
                        //         $rowContribuciones = mysqli_fetch_row($resContribuciones);

                        //         $concepto = concepto_cuentasn2($rowContribuciones[0],'SC',10,$rowServicio[0],$fechaPago);

                        //         for($z=0; $z<count($concepto); $z++)
                        //         {
                        //             if($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N')
                        //             {
                        //                 //credito la cuenta credito va contra la caja o banco depende que elija la persona
                        //                 if($_POST['modoRecaudo'] == 'caja')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Contribucion', '', '$contribucion', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //                 elseif($_POST['modoRecaudo'] == 'banco')
                        //                 {
                        //                     $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Contribucion', '', '$contribucion', 0, '1', $fecha[3])";
                        //                     mysqli_query($linkbd,$sqlr);
                        //                 }
                        //             }
                        //             if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') 
                        //             {
                        //                 //debito va con la cuenta que trae de la parametrización
                        //                 $sqlr="INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('30 $_POST[numeroFactura]','".$concepto[$z][0]."','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Contribucion', '', 0, '$contribucion', '1' ,'$fecha[3]')";
                        //                 mysqli_query($linkbd,$sqlr);
                        //             }
                        //         }

                        //     break;	

                        //     default:
                                
                        //     break;
                    }
                    
                    $sqlAcuerdo = "INSERT INTO srvacuerdos_pago (id_cliente, numero_factura, fecha, cuotas_inicial, valor_inicial, cuotas_actual, valor_actual, estado) VALUES ('$_POST[cliente]', '$_POST[numeroFactura]', '$fechaAcuerdo', '$_POST[cuotas]', '$_POST[valor]', '$_POST[cuotas]', '$_POST[valor]', 'S')";

					if(!mysqli_query($linkbd,$sqlAcuerdo))
					{
						echo"<script>despliegamodalm('visible','2','No se pudo ejecutar la petici&oacute;n');</script>";
					}
					else 
					{
						echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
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
