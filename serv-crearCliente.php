<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd=conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	//error_reporting(E_ALL);
	//ini_set('display_errors', '1');
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal.10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
	
		<script>

			function despliegamodal2(_valor, _table)
			{
				document.getElementById('bgventanamodal2').style.visibility = _valor;
                if(_valor == 'hidden')
                {
                    document.getElementById('ventana2').src = '';
                }
				else 
				{
                    document.getElementById('ventana2').src = 'barrios-ventana01.php?table=' + _table;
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
            
			function funcionmensaje()
			{
				var idban = document.getElementById('codban').value;
				document.location.href = "serv-editaCliente.php?idban=" + idban;
            }
            
            //Inserta en el input cuando se selecciona un barrio, zona, lado y ruta.
			function respuestaModalBusqueda(pregunta, value, id)
			{
				switch(pregunta)
				{
                    case 'srvbarrios':	
                        document.getElementById('barrio').value = value;
                        document.getElementById('id_barrio').value = id;
                        break;
                    
                    case 'srvzonas':	
                        document.getElementById('zona').value = value;
                        document.getElementById('id_zona').value = id;
                        break;
                        
                    case 'srvlados':	
                        document.getElementById('lado').value = value;
                        document.getElementById('id_lado').value = id;
                        break;
                    
                    case 'srvrutas':	
                        document.getElementById('ruta').value = value;
                        document.getElementById('id_ruta').value = id;
						break;
                }
                
                document.getElementById('bgventanamodal2').style.visibility = 'hidden';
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
			function guardar()
			{
				var validacion01 = document.getElementById('codban').value;
                var validacion02 = document.getElementById('nomban').value;
                
				if (validacion01.trim() != '' && validacion02.trim()) {
                    despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
                }
				else {
                    despliegamodalm('visible', '2', 'Falta información para crear el cliente');
                }
                
            }
            
        </script>
        
        <?php titlepag();?>
        
    </head>
    
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr>
                <script>barra_imagenes("serv");</script><?php cuadro_titulos();?>
            </tr>

			<tr>
                <?php menu_desplegable("serv");?>
            </tr>

			<tr>
				<td colspan="3" class="cinta">
					<a href="serv-crearCliente.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a href="#"  onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
					<a href="serv-buscaCliente.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a href="#" onClick="window.open('serv-principal.php');" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
				</td>
            </tr>
        </table>
        
		<div id="bgventanamodalm" class="bgventanamodalm">
		<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME  name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
		</div>
        </div>
        
		<form name="form2" method="post" >
			<?php 
				if(@ $_POST['oculto'] == '')
				{
					$_POST['onoffswitch'] = 'S';
					$_POST['codban'] = selconsecutivo('srvnombreclientes','id');
				}
			?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="4">.: Ingresar Cliente</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>
					<td style="width:15%;">
                        <input type="text" name='codban' id='codban' onKeyUp="return tabular(event,this)" style="width:100%;height:30px;">
                    </td>

					<td class="tamano01" style="width:3cm;">Nombre:</td>

					<td>
                        <input type="text" name='nomban' id='nomban' value="<?php echo @ $_POST['nomban'];?>" style="width:100%;height:30px;"/>
                    </td>
				</tr>

				<tr>
					<td class="tamano01">Documento:</td>

					<td>
						<input type="text" name='documento' id='documento' value="<?php echo @ $_POST['documento'];?>" style="width:100%;height:30px;text-transform:uppercase"/>
                    </td>
                    
                    <td class="tamano01">Codigo Catastral:</td>

					<td >
						<input type="text" name='catastral' id='catastral' value="<?php echo @ $_POST['catastral'];?>" style="width:20%;height:30px;text-transform:uppercase"/>
					</td>
										
				</tr>

				<tr>

                    <td class="tamano01" style="width:3cm;">Barrio:</td>

                    <td>
                        <input type="text" name='nomcargoad' id='barrio' onKeyUp="return tabular(event,this)" value="<?php echo $_POST['nomcargoad']?>" style="width:87%;height: 30px;" readonly>

                        <input type="hidden" name='id_barrio' id='id_barrio' value="<?php echo $_POST['id_barrio']?>">

                        <img class="icobut" src="imagenes/find02.png" title="Lista de Barrios" onClick="despliegamodal2('visible', 'srvbarrios');"/>
                    </td>

					<td class="tamano01" style="width:3cm;">Zona:</td>
					
					<td>
						<input type="text" name='zona' id='zona' onKeyUp="return tabular(event,this)" value="<?php echo $_POST['zona']?>" style="width: 20%; height: 30px;"readonly>

                        <input type="hidden" name='id_zona' id='id_zona' value="<?php echo $_POST['id_zona']?>">

						<img class="icobut" src="imagenes/find02.png" title="Lista de Zonas" onClick="despliegamodal2('visible', 'srvzonas');"/>
					</td>
					
				</tr>

				<tr>

                    <td class="tamano01" style="width:3cm;">Lado:</td>

                    <td>
                        <input type="text" name='lado' id='lado' onKeyUp="return tabular(event,this)" value="<?php echo $_POST['lado']?>" style="width:87%;height: 30px;"readonly>

                        <input type="hidden" name='id_lado' id='id_lado' value="<?php echo $_POST['id_lado']?>">

                        <img class="icobut" src="imagenes/find02.png" title="Lista de Lados" onClick="despliegamodal2('visible', 'srvlados');"/>
                    </td>

                    <td class="tamano01" style="width:3cm;">Ruta:</td>
                    <td>
                        <input type="text" name='ruta' id='ruta' onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ruta']?>" style="width:20%;height: 30px;"readonly>

                        <input type="hidden" name='id_ruta' id='id_ruta' value="<?php echo $_POST['id_ruta']?>">

                        <img class="icobut" src="imagenes/find02.png" title="Lista de Rutas" onClick="despliegamodal2('visible', 'srvrutas');"/>
                    </td>
                </tr>

			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<?php 
				if(@ $_POST['oculto'] == '2')
				{
                    $fecha_creacion = date('Y-m-d');
                    
                    $sqlr = 'INSERT INTO srvclientes (cod_usuario,cod_catastral, fecha_creacion, estado, id_zona, id_lado, id_ruta, id_barrio) VALUES (\''.$_POST['codban'].'\',\''.$_POST['catastral'].'\', \''.$fecha_creacion.'\', \'S\', \''.$_POST['id_zona'].'\', \''.$_POST['id_lado'].'\', \''.$_POST['id_ruta'].'\', \''.$_POST['id_barrio'].'\')';
                    
                    if (!mysqli_query($linkbd, $sqlr))
					{
                        $e = mysqli_error($linkbd);
                        
                        echo "
                            <script> 
                                despliegamodalm('visible', '2', 'No se pudo ejecutar la peticion, recuerde que el codigo y codigo catastral son unicos:  ');
                            </script>";
                        
					}
					else 
					{
                        echo "
                            <script>
                                despliegamodalm('visible', '1', 'Se ha almacenado con Exito');
                            </script>";

                        echo"
                            <script>
                                location.href='serv-crearCliente.php'
                            </script>";
					}

                    $queryString_srvnombreclientes = 'INSERT INTO srvnombreclientes (cod_usuario, nombre_cliente, documento) VALUES (\''.$_POST['codban'].'\', \''.$_POST['nomban'].'\', \''.$_POST['documento'].'\')';
                    
                    if (!mysqli_query($linkbd, $queryString_srvnombreclientes))
					{
                        $e = mysqli_error($linkbd);
                        
                        echo "
                            <script> 
                                despliegamodalm('visible', '2', 'No se pudo ejecutar la peticion: ');
                            </script>";
                        
					}
					else 
					{
                        echo "
                            <script>
                                despliegamodalm('visible', '1', 'Se ha almacenado con Exito');
                            </script>";
                        echo"
                            <script>
                                location.href='serv-crearCliente.php'
                            </script>";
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
