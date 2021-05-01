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
                if(document.form2.servicio.value != "")
                {	 
                    document.form2.oculto.value = '3';
                    document.form2.submit();
                }
                else 
                {
                    alert("Falta informacion para poder Agregar");
                }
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
					<td class="titulos" colspan="4">.: Generar Facturaci&oacute;n</td>
					<td class="cerrar" style="width:10%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

                <tr>
                    <td class="tamano01" style="width:8%;">Facturaci&oacute;n Numero:</td>
					<td style="width:15%;">
						<input type="text" name="codigo" id="codigo" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['codigo'];?>" style="width:100%;height:30px;" readonly/>
					</td>

                    <td  class="tamano01">Servicios a Facturar</td>
                    <td>
                        <select  name="servicio" id="servicio" style="width:100%;height:30px;" onchange='actualizar()'>
							<option value="-1">Seleccione ...</option>
                            <option value="0">0 - TODOS LOS SERVICIOS</option>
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

                    <td class="tamano01" style="width:3cm;">Fecha Final de Corte:</td>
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
                    <td>
                        <input type="button" name="agregar" id="agregar" style="height:30px;" value="Generar Facturaci&oacute;n" onClick="generarFacturacion()" >
                    </td>
                </tr>


				
			</table>
        <div class="subpantalla" style="height:56%; width:99.6%; overflow-x:hidden;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="8">Detalles de Clientes</td>
                </tr>
                <tr>
                    <td class="titulos2">Corte</td>
                    <td class="titulos2">Codigo Cliente</td>
                    <td class="titulos2">Cliente</td>
                    <td class="titulos2">Servicio</td>
                    <td class="titulos2">Tipo de Cobro</td>
                    <td class="titulos2">Credito</td>
                    <td class="titulos2">Debito</td>
                </tr>
        </div>
			<input type="hidden" name="oculto" id="oculto" value="1"/>

			<?php 

				$_POST['codigoCliente']  = array();	
				$_POST['nombreCliente']  = array();	
				$_POST['nombreServicio'] = array();	
				$_POST['tipoCobro']		 = array();
				$_POST['credito']		 = array();
				$_POST['debito']		 = array();

                if(@ $_POST['oculto'] == "3")
				{						
					$sqlCliente = "SELECT id,id_tercero,id_estrato FROM srvclientes ORDER BY id";
					$respCliente = mysqli_query($linkbd,$sqlCliente);
					
					while($rowCliente = mysqli_fetch_row($respCliente))
					{
						//nombre cliente
						$sqlTercero = "SELECT nombre1,nombre2,apellido1,apellido2,razonsocial FROM terceros WHERE id_tercero = '$rowCliente[1]' ";
						$respTercero = mysqli_query($linkbd,$sqlTercero);
						$rowTercero = mysqli_fetch_row($respTercero);

						if($rowTercero[4] == '')
						{
							$nombreCompleto = $rowTercero[0].' '.$rowTercero[1].' '.$rowTercero[2].' '.$rowTercero[3];
						}
						else
						{
							$nombreCompleto = $rowTercero[4];
						}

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

							$_POST['codigoCliente'][] = $rowCliente[0];
							$_POST['nombreCliente'][]  = $nombreCompleto;	
							$_POST['nombreServicio'][] = $rowServicio[0];	
							$_POST['tipoCobro'][]	   = 'Cargo Fijo';
							$_POST['credito'][]		   = $rowCargoFijo[0];
							$_POST['debito'][]		   = 0;

							//Tarifa con medidor o sin medidor
							if($rowAsignacionServicio[1] == 'S')
							{
								$sqlLectura = "SELECT valormedicion FROM srvlectura WHERE id_cliente = '$rowCliente[0]' AND id_servicio = '$rowAsignacionServicio[0]' ";
								$respLectura = mysqli_query($linkbd,$sqlLectura);
								$rowLectura = mysqli_fetch_row($respLectura);
								
								$sqlTarifa = "SELECT costo_unidad FROM srvtarifas WHERE id_servicio = '$rowAsignacionServicio[0]' AND id_estrato = '$rowCliente[2]' AND $rowLectura[0] BETWEEN rango_inicial AND  rango_final";
								$respTarifa = mysqli_query($linkbd,$sqlTarifa);
								$rowTarifa = mysqli_fetch_row($respTarifa);
								$valortotal = $rowLectura[0] * $rowTarifa[0];

								$_POST['codigoCliente'][] = $rowCliente[0];
								$_POST['nombreCliente'][]  = $nombreCompleto;	
								$_POST['nombreServicio'][] = $rowServicio[0];	
								$_POST['tipoCobro'][]	   = 'Tarifa con medidor';
								$_POST['credito'][]		   = $valortotal;
								$_POST['debito'][]		   = 0;
								
							}
							else
							{
								$sqlCostoEstandar = "SELECT costo_unidad FROM srvcostos_estandar WHERE id_servicio = '$rowAsignacionServicio[0]' AND id_estrato = '$rowCliente[2]' ";
								$respCostoEstandar = mysqli_query($linkbd,$sqlCostoEstandar);
								$rowCostoEstandar = mysqli_fetch_row($respCostoEstandar);

								$_POST['codigoCliente'][] = $rowCliente[0];
								$_POST['nombreCliente'][]  = $nombreCompleto;	
								$_POST['nombreServicio'][] = $rowServicio[0];	
								$_POST['tipoCobro'][]	   = 'Tarifa sin medidor';
								$_POST['credito'][]		   = $rowCostoEstandar[0];
								$_POST['debito'][]		   = 0;
								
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
									$_POST['codigoCliente'][]  = $rowCliente[0];
									$_POST['nombreCliente'][]  = $nombreCompleto;	
									$_POST['nombreServicio'][] = $rowServicio[0];	
									$_POST['tipoCobro'][]	   = 'Otros Cobros';
									$_POST['credito'][]		   = $rowOtroCobro[0];
									$_POST['debito'][]		   = 0;
								}
								else
								{
									$_POST['codigoCliente'][] = $rowCliente[0];
									$_POST['nombreCliente'][]  = $nombreCompleto;	
									$_POST['nombreServicio'][] = $rowServicio[0];	
									$_POST['tipoCobro'][]	   = 'Otros Cobros';
									$_POST['credito'][]		   = 0;
									$_POST['debito'][]		   = 0;
								}
							}
							else
							{
									$_POST['codigoCliente'][] = $rowCliente[0];
									$_POST['nombreCliente'][]  = $nombreCompleto;	
									$_POST['nombreServicio'][] = $rowServicio[0];	
									$_POST['tipoCobro'][]	   = 'Otros Cobros';
									$_POST['credito'][]		   = 0;
									$_POST['debito'][]		   = 0;
							}

							
						}
					}
				}

				for ($x=0;$x< count($_POST['tipoCobro']);$x++)
				{
					echo "
						<tr>
							<td class='saludo2'>
								<input name='codigo' value='".$_POST['codigo']."' type='text' size='5' readonly>
							</td>
							<td class='saludo2'>
								<input name='codigoCliente[]' value='".$_POST['codigoCliente'][$x]."' type='text' size='5' readonly>
							</td>
							<td class='saludo2'>
								<input name='nombreCliente[]' value='".$_POST['nombreCliente'][$x]."' type='text' size='50' readonly>
							</td>
							<td class='saludo2'>
								<input name='nombreServicio[]' value='".$_POST['nombreServicio'][$x]."' type='text' size='20' readonly>
							</td>
							<td class='saludo2'>
								<input name='tipocobro[]' value='".$_POST['tipoCobro'][$x]."' type='text' size='20' readonly>
							</td>
							<td class='saludo2'>
								<input name='credito[]' value='".$_POST['credito'][$x]."' type='text' size='10' readonly>
							</td>
							<td class='saludo2'>
								<input name='debito[]' value='".$_POST['debito'][$x]."' type='text' size='10' readonly>
							</td>
						</tr>";
				}	 

				if(@ $_POST['oculto'] == "2")
				{
					//Para guardar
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