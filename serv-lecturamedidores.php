<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	$linkbd=conectar_v7();
	require "funciones.inc";
	session_start();
	date_default_timezone_set("America/Bogota");

	//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
		<meta http-equiv="X-UA-Compatible" content="IE=9" />
		<title>:: SPID - Servicios Publicos</title>
		<style>
			form input[type='text'] {
				width:100%;
			}
		</style>
		<script>

			function guardar()
			{
				if (document.form2.fecha.value!='' && document.form2.servicio.value!=''  && document.form2.cliente.value!=''  && document.form2.lectura.value>0)
				{
					despliegamodalm('visible', '4', '¿Esta Seguro de Guardar?', '1');
                }
				else {
                    despliegamodalm('visible', '2', 'Falta información para agregar la lectura');
                }
			}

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
                        case "1":	
                            document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
                            break;
                        case "2":	
                            document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
                            break;
                        case "3":	
                            document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
                            break;
                        case "4":	
                            document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
                            break;	
					}
				}
            }
			
			function despliegamodal2(_valor, _table)
			{
				document.getElementById('bgventanamodal2').style.visibility = _valor;
				if (_table == 'srvclientes')
				{
					document.getElementById('ventana2').src = 'ventana-clienteservicio.php?table=' + _table;
				}
			}

			function respuestaModalBusqueda2(tabla, id, nombre, serial, referencia)
			{
				switch(tabla)
				{
					case 'srvclientes': 
						document.getElementById('cliente').value = id;
						document.getElementById('ntercero').value = nombre;
						document.form2.submit();
					break;
                }
            }

			function funcionmensaje()
			{
				document.location.href = "serv-lecturamedidores.php";
            }

			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
                    case "1":	
                        document.form2.oculto.value = '2';
                        document.form2.submit();
                        break;
				}
			}
		</script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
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
					<a href="serv-lecturamedidores.php" class="tooltip right mgbt">
						<img src="imagenes/add.png"/>
						<span class="tiptext">Nuevo</span>
					</a> 
					<a onClick="guardar();" class="tooltip bottom mgbt">
						<img src="imagenes/guarda.png"/>
						<span class="tiptext">Guardar</span>
					</a>
					<a href="serv-buscalecturamedidores.php" class="tooltip bottom mgbt"> 
						<img src="imagenes/busca.png"/>
						<span class="tiptext">Buscar</span>
					</a> 
					<a onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="tooltip bottom mgbt">
						<img src="imagenes/nv.png">
						<span class="tiptext">Nueva Ventana</span>
					</a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt">
						<img src="imagenes/duplicar_pantalla.png">
						<span class="tiptext">Duplicar Pesta&ntilde;a</span>
					</a>
				</td>
			</tr>		  
		</table>

		<?php
			if(!$_POST[oculto])
			{	
				$_POST[tipo]='S';
				$_POST[deuda]=0;
				$_POST[cuotas]=0;
				$_POST[vcuotas]=0;		 		  			 
				$_POST[valor]=0;	
				$sqlr="select  MAX(cod_lectura) from srvlectura  ";
				$res=mysqli_query($linkbd, $sqlr);
				$row=mysqli_fetch_row($res);
				$_POST[codigo]=$row[0]+1;
			}
		?>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME  name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
        </div>
		<form name="form2" method="post" action="">
	
			<table class="inicio ancho" align="center" >
				<tr>
					<td class="titulos" colspan="10">.: Agregar Lectura Medidores</td>
					<td class="cerrar" onclick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td  class="saludo1">Codigo Lectura:</td>
					<td >
						<input name="codigo" type="text" value="<?php echo $_POST[codigo]?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" style="text-align:center" readonly>
					</td>
					<td class="saludo1">Fecha:</td>
					<td>
						<input type="text" name="fecha" value="<?php echo @ $_POST['fecha']?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height:30px;" readonly>&nbsp;
						<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/>
					</td>
					<td class="saludo1">Cliente:</td>
					<td>
						<input type="text" name='cliente' id='cliente'  value="<?php echo @$_POST['cliente']?>" style="width: 100%; height: 30px;" onclick = "despliegamodal2('visible', 'srvclientes');"  class="colordobleclik" readonly>
                    </td>
					<td colspan="2">
						<input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero']?>" style="width:100%;height:30px;" readonly>
					</td>
					<td class="tamano01">Servicio:</td>
					<td>
						<select name="servicio" id="servicio" style="width:100%;" >
							<option value="-1">Seleccione ...</option>
							<?php
								$sqlr="SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes='".(int)$_POST['cliente']."' AND id_medidor!=0";
								$resp = mysqli_query($linkbd, $sqlr);
								while ($row =mysqli_fetch_row($resp))
								{
									$sqlr1="SELECT * FROM srvservicios WHERE id='".$row[0]."'";
									$resp1 = mysqli_query($linkbd, $sqlr1);
									$row1 =mysqli_fetch_row($resp1);
									echo "<option value='$row1[0]'>$row1[0] - $row1[1]</option>";
								}
							?>
						</select>
					</td>
				</tr>
				<tr>
					<td class="saludo1">Valor Lectura:</td>
					<td>
						<input id="lectura" type="text" name="lectura" value="<?php echo $_POST[lectura]?>" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" min=0 onBlur="">
					</td>
					<td  class="saludo1">Observaci&oacute;n:</td>
					<td  colspan="3">
						<input name="observacion" type="text" value="<?php echo $_POST[observacion]?>"  onKeyUp="return tabular(event,this)">
						<input name="oculto" type="hidden" value="1">	
					</td>
				</tr>
			</table>
		</form>
		<?php
			if($_POST[oculto]=='2')
			{	  
				if ($_POST[fecha]!="" && $_POST[cliente]!="" && $_POST[lectura]!="" &&  $_POST[servicio]!="")
				{
					ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
					$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];	 

					$nr="1";
					$sqlr="INSERT INTO srvlectura (fecha,id_cliente,id_servicio,valormedicion,observacion)VALUES ('$fechaf','$_POST[cliente]','$_POST[servicio]',$_POST[lectura],'".$_POST[observacion]."')";

					if (!mysqli_query($linkbd, $sqlr))
					{
						$e = mysqli_error($linkbd);
                        
                        echo "
                            <script> 
                                despliegamodalm('visible', '2', 'No se pudo ejecutar la peticion');
                            </script>";
					}
					else
					{
						echo "
                            <script>
								despliegamodalm('visible', '1', 'Se ha almacenado con Exito');
                            </script>";
					}
				}
				else
				{
					echo "
                            <script> 
                                despliegamodalm('visible', '2', 'Falta información para llenar la lectura');
                            </script>";
				}
			}
		?>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>