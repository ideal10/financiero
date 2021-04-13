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
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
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

				if(_table == 'terceros')
				{
					document.getElementById('ventana2').src = 'terceros-ventana01.php?table=' + _table;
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
				document.location.href = "serv-crearCliente.php";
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

					case 'srvveredas':	
                        document.getElementById('vereda').value = value;
                        document.getElementById('id_vereda').value = id;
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

			function respuestaModalBusqueda2(pregunta, id, cedulanit, razonsocial, nombre1, nombre2, apellido1, apellido2)
			{
				switch(pregunta)
				{
					case 'terceros': 
						document.getElementById('id_tercero').value = id;
						document.getElementById('terceros').value = cedulanit;
						document.getElementById('razonsocial').value = razonsocial;
						var nombreCompleto = nombre1 + ' ' + nombre2 + ' ' + apellido1 + ' ' + apellido2;
						document.getElementById('ntercero').value = nombreCompleto;
						document.form2.submit();
					break;	
                }

				if (document.getElementById('razonsocial').value != '') 
				{
					document.getElementById('ntercero').value = razonsocial;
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
                document.form2.action="serv-crearCliente.php";
				document.form2.submit();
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
					$_POST['codban'] = selconsecutivo('srvclientes','id');
					$_POST['codban'] = str_pad($_POST['codban'], 10, "0", STR_PAD_LEFT);
				}
			?>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="6">.: Ingresar Cliente</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:3cm;">Matr&iacute;cula:</td>
					<td style="width:15%;">
						<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['codban'];?>" style="width:100%;height:30px;" readonly/>
					</td>
					<td class="tamano01" style="width:10%;">C&oacute;digo Cliente:</td>
					<td style="width:25%;">
                        <input type="text" name='codigo' id='codigo' value="<?php echo @ $_POST['codigo'];?>" onKeyUp="return tabular(event,this)" style="width:100%;height:30px;">
                    </td>

					<td class="tamano01" style="width: 10%;">C&eacute;dula Catastral:</td> 

					<td style="width: 25%;">
						<input type="text" name='catastral' id='catastral' value="<?php echo @ $_POST['catastral'];?>" style="width:100%;height:30px;text-transform:uppercase"/>
					</td>
				</tr>

				<tr>
					<td class="tamano01" style="width:5%;">Fecha:</td>
					<td style="width:15%;">
						<input type="text" name="fecha" value="<?php echo @ $_POST['fecha']?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height:30px;">&nbsp;
						<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/>
					</td>
					<td class="tamano01">Tercero:</td>
					<td style="width:15%;">
						<input type="text" name="terceros" id="terceros"  onBlur="buscar('1')" value="<?php echo @$_POST['terceros']?>" onclick = "despliegamodal2('visible', 'terceros');" style="width:100%;height:30px;" class="colordobleclik"  readonly />

						<input type="hidden" name='id_tercero' id='id_tercero' value="<?php echo $_POST['id_tercero']?>">
						<input type="hidden" name='razonsocial' id='razonsocial' value="<?php echo $_POST['razonsocial']?>">
						<input type="hidden" name='nombre1' id='nombre1' value="<?php echo $_POST['nombre1']?>">
						<input type="hidden" name='nombre2' id='nombre2' value="<?php echo $_POST['nombre2']?>">
						<input type="hidden" name='apellido1' id='apellido1' value="<?php echo $_POST['apellido1']?>">
						<input type="hidden" name='apellido2' id='apellido2' value="<?php echo $_POST['apellido2']?>">
					</td>
					<td colspan="2">
						<input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero']?>" style="width:100%;height:30px;" readonly>
					</td>
										
				</tr> 
				<tr>
					<td class="tamano01">Direcci&oacute;n:</td>
					<td colspan="3">
						<select name="direcciontipo" id="direcciontipo" style="height:30px;text-transform:uppercase;">
							<option value="-1">:::: Tipo :::</option>
						
							<?php
							$sqlr = " SELECT id, tipo FROM srvvia_principal ORDER BY tipo ";
									
							$resp = mysqli_query($linkbd, $sqlr);
								
							while ($row =mysqli_fetch_row($resp)) 
							{
								if($_POST['direcciontipo']==$row[0]){
									echo "<option value=$row[0] style='text-transform:uppercase' SELECTED>$row[1]</option>";
								}else {
									echo "<option value=$row[0] style='text-transform:uppercase'>$row[1]</option>";
								}
							}
							?>
          				</select>
						<select name="digito1" id="digito1" style="height:30px;text-transform:uppercase;">
							<option value="-1">N&uacute;mero</option>
							<?php
							
							for($var=0; $var<400; $var++) 
							{
								if($_POST['digito1']==$var){
									echo "<option value=$var style='text-transform:uppercase' SELECTED>$var</option>";
								}else {
									echo "<option value=$var style='text-transform:uppercase'>$var</option>";
								}
							}
							?>
          				</select>
						<select name="letra1" id="letra1" style="height:30px;text-transform:uppercase;">
							<option value="-1">Letra</option>
							<?php
							$s = 'A';
							
							for ($n=0; $n<27; $n++) {
								if ($s=='AA') {
									$s='BIS';
								}
								if($_POST['letra1']==$s){
									echo "<option value=$s style='text-transform:uppercase' SELECTED>$s</option>";
								}else {
									echo "<option value=$s style='text-transform:uppercase'>$s</option>";
								}
								++$s;
							}	
							?>
          				</select>
						  <select name="cardinal1" id="cardinal1" style="height:30px;text-transform:uppercase;">
							<option value="-1"></option>
							<?php
							$cardinales=array('Norte','Sur','Este','Oeste');
							$count = count($cardinales);
							for ($i = 0; $i < $count; $i++) {
								
								if($_POST['cardinal1']==$cardinales[$i]){
									echo "<option value=".$cardinales[$i]." style='text-transform:uppercase' SELECTED>".$cardinales[$i]."</option>";
								}else {
									echo "<option value=".$cardinales[$i]." style='text-transform:uppercase'>".$cardinales[$i]."</option>";
								}
							}	
							?>
          				</select>
						<label>#</label>
						<select name="digito2" id="digito2" style="height:30px;text-transform:uppercase;">
							<option value="-1">N&uacute;mero</option>
							<?php
							
							for($var=0; $var<400; $var++) 
							{
								if($_POST['digito2']==$var){
									echo "<option value=$var style='text-transform:uppercase' SELECTED>$var</option>";
								}else {
									echo "<option value=$var style='text-transform:uppercase'>$var</option>";
								}
							}
							?>
          				</select>
						<select name="letra2" id="letra2" style="height:30px;text-transform:uppercase;">
							<option value="-1">Letra</option>
							<?php
							$s = 'A';
							
							for ($n=0; $n<27; $n++) {
								if ($s=='AA') {
									$s='BIS';
								}
								if($_POST['letra2']==$s){
									echo "<option value=$s style='text-transform:uppercase' SELECTED>$s</option>";
								}else {
									echo "<option value=$s style='text-transform:uppercase'>$s</option>";
								}
								++$s;
							}	
							?>
          				</select>
						<select name="cardinal2" id="cardinal2" style="height:30px;text-transform:uppercase;">
							<option value="-1"></option>
							<?php
								$cardinales2=array('Norte','Sur','Este','Oeste');
								$count1 = count($cardinales2);
								for ($i = 0; $i < $count1; $i++) {
									
									if($_POST['cardinal2']==$cardinales2[$i]){
										echo "<option value=".$cardinales2[$i]." style='text-transform:uppercase' SELECTED>".$cardinales2[$i]."</option>";
									}else {
										echo "<option value=".$cardinales2[$i]." style='text-transform:uppercase'>".$cardinales2[$i]."</option>";
									}
								}	
								?>
						</select>
						<label>-</label>
						<select name="digito3" id="digito3" style="height:30px;text-transform:uppercase;">
							<option value="-1">N&uacute;mero</option>
							<?php
							
							for($var=0; $var<400; $var++) 
							{
								if($_POST['digito3']==$var){
									echo "<option value=$var style='text-transform:uppercase' SELECTED>$var</option>";
								}else {
									echo "<option value=$var style='text-transform:uppercase'>$var</option>";
								}
							}
							?>
          				</select>
					</td>
					<td colspan="2">
						<input type="text" name="compledireccion" id="compledireccion" value="<?php echo @ $_POST['compledireccion']?>" style="width:100%;height:30px;" />	
					</td>
				</tr> 
				<tr>
					<td class="tamano01">Prefijo:</td>
					<td>
						<?php 
							$sqlr = " SELECT depto,mnpio FROM terceros WHERE id_tercero='$_POST[id_tercero]'";
							$resp = mysqli_query($linkbd, $sqlr);
							$row =mysqli_fetch_row($resp);
							$prefijo = $row[0].$row[1];
						?>
						<input type="text" name="codprefijo" id="codprefijo" value="<?php echo $prefijo;?>" style="width:100%;height:30px;" readonly/>	
					</td>
					<td class="saludo1">Poblaci&oacute;n:</td>
					<td>
						<select name="poblacion" id="poblacion" onChange="validar()" style="width:100%;height:30px;text-transform:uppercase">
							<option value="-1">:::: Seleccione Poblaci&oacute;n :::</option>
						
							<?php
							$sqlr = " SELECT * FROM srvpoblacion ORDER BY clase ";
							
							$resp = mysqli_query($linkbd, $sqlr);
								
							while ($row =mysqli_fetch_row($resp)) 
							{
								if($_POST['poblacion']==$row[0])
								{
									echo "<option value=$row[0] SELECTED style='text-transform:uppercase'>$row[1]</option>";
								}
								else 
								{
									echo "<option value=$row[0] style='text-transform:uppercase'>$row[1]</option>";
								}  
							}
							?>
          				</select>
        			</td>
					<?php
						if ($_POST['poblacion']=='2') {						
					?>
					<td class="tamano01" style="width:3cm;">Barrio:</td>
                    <td>
                        <input type="text" name='nombrebarrio' id='barrio'  value="<?php echo $_POST['nombrebarrio']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvbarrios');"  class="colordobleclik" readonly>

                        <input type="hidden" name='id_barrio' id='id_barrio' value="<?php echo $_POST['id_barrio']?>">
  
                    </td>
					<?php
					}
					else {
					?>
					<td class="tamano01" style="width:3cm;">Vereda:</td>
                    <td>
                        <input type="text" name='vereda' id='vereda'  value="<?php echo $_POST['vereda']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvveredas');"  class="colordobleclik" readonly>
                        <input type="hidden" name='id_vereda' id='id_vereda' value="<?php echo $_POST['id_vereda']?>">
  
                    </td>
					<?php
					}
					?>
				</tr>
				<tr>
                    
					<td class="tamano01" style="width:3cm;">Zona:</td>
					<td>
						<input type="text" name='zona' id='zona'  value="<?php echo $_POST['zona']?>" style="width: 100%; height: 30px;" onclick = "despliegamodal2('visible', 'srvzonas');"  class="colordobleclik" readonly>
                        <input type="hidden" name='id_zona' id='id_zona' value="<?php echo $_POST['id_zona']?>">

					</td>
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
                    
					<td class="tamano01">Estrato:</td>
					<td>
						<select name="idestrato" id="idestrato" style="width:100%;height:30px;">
							<option value="-1">:: Seleccione Estrato ::</option>
							<?php
								$sqlr="SELECT id,descripcion FROM srvestratos WHERE estado = 'S' ORDER BY id";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($resp))
								{
									if($_POST['idestrato']==$row[0])
									{
										echo "<option value='$row[0]' SELECTED>$row[1]</option>";
									}
									else {echo "<option value='$row[0]'>$row[1]</option>";}
								}
							?>
						</select>
					</td>
                </tr>
				
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<?php 
				if(@ $_POST['oculto'] == '2')
				{
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$f);
					$fecha="$f[3]-$f[2]-$f[1]";
                    
                    $sqlr = "INSERT INTO srvclientes (id_tercero, cod_usuario, cod_catastral, fecha_creacion, prefijo, id_poblacion, id_barrio, id_vereda, id_zona, id_ruta, id_lado, id_estrato, estado) VALUES ('".$_POST['id_tercero']."', '".$_POST['codigo']."', '".$_POST['catastral']."', '$fecha', '".$_POST['codprefijo']."', '".$_POST['poblacion']."', '".$_POST['id_barrio']."', '".$_POST['id_vereda']."', '".$_POST['id_zona']."', '".$_POST['id_ruta']."', '".$_POST['id_lado']."', '".$_POST['idestrato']."', estado = 'S' ) ";

					$_POST['codban'] = selconsecutivo('srvclientes','id');

					$sqlr1 = "INSERT INTO srvdireccion_cliente (id_cliente, direccion_tipo, direccion_digito, direccion_letra_digito, direccion_cardinal_digito, direccion_conecta, direccion_letra_conecta, direccion_cardinal_conecta, direccion_consecutivo, direccion_complemento) VALUES ('".$_POST['codban']."','".$_POST['direcciontipo']."','".$_POST['digito1']."','".$_POST['letra1']."','".$_POST['cardinal1']."','".$_POST['digito2']."','".$_POST['letra2']."','".$_POST['cardinal2']."','".$_POST['digito3']."','".$_POST['compledireccion']."')";
				

                    if (!mysqli_query($linkbd, $sqlr)||!mysqli_query($linkbd, $sqlr1))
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
