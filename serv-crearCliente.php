<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	require "funciones.inc";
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
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	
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

				if(_table == 'srvterceros')
				{
					document.getElementById('ventana2').src = 'terceros-ventana01.php?table=' + _table;
				}

				if(_table == 'srvmedidores')
				{
					document.getElementById('ventana2').src = 'medidor-ventana01.php?table=' + _table;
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
				document.location.href = "serv-editaCliente.php?idban="+idban;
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

					case 'srvmedidores':
						document.getElementById('contador').value = value;
						document.getElementById('id_contador').value = id;
						break;

					case 'srvfrecuencias':
						document.getElementById('frecuencias').value = value;
						document.getElementById('id_frecuencias').value = id;
						break;	
                }
                
                document.getElementById('bgventanamodal2').style.visibility = 'hidden';
            }

			function respuestaModalBusqueda2(pregunta, id, razonsocial, nombre1, nombre2, apellido1, apellido2)
			{
				switch(pregunta)
				{
					case 'srvterceros': 
						document.getElementById('id_tercero').value = id;
						document.getElementById('razonsocial').value = razonsocial;
						document.getElementById('nombre1').value = nombre1;
						document.getElementById('nombre2').value = nombre2;
						document.getElementById('apellido1').value = apellido1;
						document.getElementById('apellido2').value = apellido2;
						break;	
                }

				if (document.getElementById('razonsocial').value != '') 
				{
					document.getElementById('ntercero').value = razonsocial;
				} 
				else 
				{	
					var nombreCompleto = nombre1 + ' ' + nombre2 + ' ' + apellido1 + ' ' + apellido2;
					document.getElementById('ntercero').value = nombreCompleto;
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
				var validacion01 = document.getElementById('codigo').value;
                var validacion02 = document.getElementById('ntercero').value;
				var validacion03 = document.getElementById('catastral').value;
                
				if (validacion01.trim() != '' && validacion02.trim() != '' && validacion03.trim() != '') {
                    despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
                }
				else {
                    despliegamodalm('visible', '2', 'Falta información para crear el cliente');
                }
                
            }

			function validar(formulario)
            {
                document.form2.action="serv-crearCliente.php";document.form2.submit();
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
					<td class="titulos" colspan="6">.: Ingresar Cliente</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:10%;">Codigo Cliente:</td>
					<td style="width:25%;">
						<input type="hidden" name='codban' id='codban' value="<?php echo $_POST['codban']?>">
                        <input type="text" name='codigo' id='codigo' onKeyUp="return tabular(event,this)" style="width:100%;height:30px;">
                    </td>

					<td class="tamano01" style="width: 10%;">Codigo Catastral:</td> 

					<td style="width: 25%;">
						<input type="text" name='catastral' id='catastral' value="<?php echo @ $_POST['catastral'];?>" style="width:100%;height:30px;text-transform:uppercase"/>
					</td>

					<td class="tamano01" style="width:5%;">Fecha:</td>
					<td style="width:15%;">
						<input type="text" name="fecha" value="<?php echo @ $_POST['fecha']?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height:30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/>
					</td>
				</tr>

				<tr>
				<td class="tamano01">Tercero:</td>
					<td style="width:15%;">
						<input type="text" name="terceros" id="terceros"  onBlur="buscar('1')" value="<?php echo @$_POST['terceros']?>" onclick = "despliegamodal2('visible', 'srvterceros');" style="width:100%;height:30px;" class="colordobleclik"  readonly />

						<input type="hidden" name='id_tercero' id='id_tercero' value="<?php echo $_POST['id_tercero']?>">
						<input type="hidden" name='razonsocial' id='razonsocial' value="<?php echo $_POST['razonsocial']?>">
						<input type="hidden" name='nombre1' id='nombre1' value="<?php echo $_POST['nombre1']?>">
						<input type="hidden" name='nombre2' id='nombre2' value="<?php echo $_POST['nombre2']?>">
						<input type="hidden" name='apellido1' id='apellido1' value="<?php echo $_POST['apellido1']?>">
						<input type="hidden" name='apellido2' id='apellido2' value="<?php echo $_POST['apellido2']?>">
					</td>
					<td style="width:50%;" colspan="4">
						<input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero']?>" style="width:100%;height:30px;" readonly>
					</td>
										
				</tr> 

				<tr>
					<td class="saludo1">:: Dpto :</td>
        				<td>
                    		<select name="dpto" id="dpto" onChange="validar()" style="width:100%;height:30px;">
                            	<option value="-1">:::: Seleccione Departamento :::</option>
                            
            					<?php
                            	$sqlr = " SELECT * FROM danedpto ORDER BY nombredpto ";
                                     
                            	$resp = mysqli_query($linkbd, $sqlr);
                                 
				    			while ($row =mysqli_fetch_row($resp)) 
				    			{
                                    if($row[1] == $_POST['dpto'])
                                     {
                                         echo "<option value=$row[1] SELECTED>$row[2]</option>";
                                    }
                                    else 
                                    {
                                        echo "<option value=$row[1]>$row[2]</option>";
                                    }  
								}
                    	        ?>
                              
          				</select>
        			</td>
        			<td class="saludo1">:: Municipio :</td>
        			<td>
                    	<select name="mnpio" id="mnpio" onChange="document.form2.submit();" style="width:100%;height:30px;">
                            <option value="-1">:::: Seleccione Municipio ::::</option>
                            
              				<?php
                                $sqlr = " SELECT * FROM danemnpio WHERE  danemnpio.danedpto='$_POST[dpto]' ORDER BY nom_mnpio ";
                                     
                                $resp = mysqli_query($linkbd, $sqlr);
                                  
				    			while ($row = mysqli_fetch_row($resp)) 
				    			{
                                    if($row[2] == $_POST['mnpio'])
                                    {
                                        echo "<option value=$row[2] SELECTED>$row[3]</option>";
                                    }
					  				echo "<option value=$row[2]>$row[3]</option>";	  
								}
                            ?>      
                              
        				</select> 
        			</td>

					<td class="tamano01">Prefijo:</td>
					<td>
						<input type="text" name="codprefijo" id="codprefijo" value="<?php echo @ $_POST['dpto'].$_POST['mnpio'];?>" style="width:100%;height:30px;" readonly/>	
					</td>
				</tr>

				<tr>

                    <td class="tamano01" style="width:3cm;">Barrio:</td>

                    <td>
                        <input type="text" name='nomcargoad' id='barrio'  value="<?php echo $_POST['nomcargoad']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvbarrios');"  class="colordobleclik" readonly>

                        <input type="hidden" name='id_barrio' id='id_barrio' value="<?php echo $_POST['id_barrio']?>">
  
                    </td>

					<td class="tamano01" style="width:3cm;">Zona:</td>
					
					<td>
						<input type="text" name='zona' id='zona'  value="<?php echo $_POST['zona']?>" style="width: 100%; height: 30px;" onclick = "despliegamodal2('visible', 'srvzonas');"  class="colordobleclik" readonly>

                        <input type="hidden" name='id_zona' id='id_zona' value="<?php echo $_POST['id_zona']?>">

					</td>
					
				</tr>

				<tr>

                    <td class="tamano01" style="width:3cm;">Lado:</td>

                    <td>
                        <input type="text" name='lado' id='lado'  value="<?php echo $_POST['lado']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvlados');"  class="colordobleclik" readonly>

                        <input type="hidden" name='id_lado' id='id_lado' value="<?php echo $_POST['id_lado']?>">
                    </td>

                    <td class="tamano01" style="width:3cm;">Ruta:</td>
                    <td>
                        <input type="text" name='ruta' id='ruta'  value="<?php echo $_POST['ruta']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvrutas');"  class="colordobleclik" readonly>

                        <input type="hidden" name='id_ruta' id='id_ruta' value="<?php echo $_POST['id_ruta']?>">

                    </td>
                </tr>
				
				<tr>
					<td class="tamano01" style="width: 3cm;">Medidor:</td>
					<td>
						<input type="text" name="contador" id="contador" value="<?php echo $_POST['contador']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvmedidores');"  class="colordobleclik" readonly>

						<input type="hidden" name='id_contador' id='id_contador' value="<?php echo $_POST['id_contador']?>">
					</td>

					<td class="tamano01" style="width: 3cm;">Frecuencia de Cobro </td>
					<td>
						<input type="text" name="frecuencias" id="frecuencias" value="<?php echo $_POST['frecuencias']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvfrecuencias');"  class="colordobleclik" readonly>

						<input type="hidden" name='id_frecuencias' id='id_frecuencias' value="<?php echo $_POST['id_frecuencias']?>">
					</td>
				</tr>

			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<?php 
				if(@ $_POST['oculto'] == '2')
				{
                    
                    
                    $sqlr = "INSERT INTO srvclientes (cod_usuario, prefijo, cod_catastral, fecha_creacion, id_barrio, id_zona, id_lado, id_ruta, id_medidor, id_frecuencia_cobro, id_cliente_servicio_tercero, estado ) VALUES ('".$_POST['codigo']."', '".$_POST['codprefijo']."', '".$_POST['catastral']."', '".$_POST['fecha']."', '".$_POST['id_barrio']."', '".$_POST['id_zona']."', '".$_POST['id_lado']."', '".$_POST['id_ruta']."', '".$_POST['id_contador']."', '".$_POST['id_frecuencias']."', '".$_POST['id_tercero']."', estado = 'S' ) ";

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
					}

                    $sqlr = "INSERT INTO srvnombreclientes (nombre, cod_usuario, cod_catastral, depto, mnpio, estado) VALUES ('".$_POST['ntercero']."', '".$_POST['codigo']."', '".$_POST['catastral']."', '".$_POST['dpto']."', '".$_POST['mnpio']."', estado = 'S') ";
                    
                    if (!mysqli_query($linkbd, $sqlr))
					{
                        $e = mysqli_error($linkbd);
                        
                        echo "
                            <script> 
                                despliegamodalm('visible', '2', 'No se pudo ejecutar la peticion aqui esta el error: ');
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
			?> 
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>
