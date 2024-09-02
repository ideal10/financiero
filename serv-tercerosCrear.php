<?php
    header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
    require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();	
	$linkbd -> set_charset("utf8"); 
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	
?>

<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
        <script type="text/javascript" src="css/programas.js"></script>
        <script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
        <script type="text/javascript" src="JQuery/alphanum/jquery.alphanum.js"></script>
		<script>
			function guardar()
			{
				if (document.getElementById('persona').value!="-1")
				{
					if (document.getElementById('persona').value=="1")
					{
						var validacion00=document.getElementById('documento').value;
						var validacion01=document.getElementById('razonsocial').value;
						var validacion02=document.getElementById('direccion').value;
					
						if((validacion00.trim() != '') && (validacion01.trim() != '') && (validacion02.trim() != '') && (document.getElementById('mnpio').value != "-1"))
						{
							despliegamodalm('visible','4','Esta Seguro de Guardar','1');
						}
						else 
						{
							despliegamodalm('visible','2','Falta informacion para Crear el Tercero');
						}
					}
					else
					{
						var validacion00=document.getElementById('documento').value;
						var validacion01=document.getElementById('apellido1').value;
						var validacion06=document.getElementById('nombre1').value;
						var validacion02=document.getElementById('direccion').value;

						if((validacion06.trim() != '') && (validacion00.trim() != '') && (validacion01.trim() != '') && (validacion02.trim() != '') && (document.getElementById('mnpio').value != "-1"))
						{
							despliegamodalm('visible','4','Esta Seguro de Guardar','1');
						}
						else 
						{
							despliegamodalm('visible','2','Falta informacion para Crear el Tercero');
						}
					}
				}
				else 
				{
					despliegamodalm('visible','2','Falta informacion para Crear el Tercero');
				
				}
 			}
             
            function validar(formulario)
            {
                document.form2.action="serv-tercerosCrear.php";document.form2.submit();
            }

            function buscater(e)
            {
                if (document.form2.documento.value != "")
                {
                    document.form2.bt.value = '1';document.form2.submit();
                }
            }

			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
                document.getElementById("bgventanamodalm").style.visibility=_valor;
                
				if(_valor == "hidden")
				{
                    document.getElementById('ventanam').src = "";
                    
					if(document.getElementById('valfocus').value == "2")
					{
						document.getElementById('valfocus').value = '1';
						document.getElementById('documento').focus();
					}
				}
				else
				{
					switch(_tip)
					{
						case "1":
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
            }
            
            function funcionmensaje()
            {
                document.location.href = "serv-tercerosCrear.php";
            }

			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":
						document.form2.oculto.value = "2";
						document.form2.submit();
						break;
				}
            }
            
         </script>
         
		<?php 
			titlepag();
		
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
					<a onClick="location.href='serv-tercerosCrear.php'" class="mgbt"><img src="imagenes/add.png"  title="Nuevo" /></a>
					<a onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png"  title="Guardar" /></a>
					<a onClick="location.href='serv-tercerosBuscar.php'"  class="mgbt"><img src="imagenes/busca.png"  title="Buscar" /></a>
					<a onClick="<?php echo paginasnuevas("serv");?>" class="mgbt"><img src="imagenes/nv.png" title="nueva ventana"></a>
				</td>
          	</tr>
     	</table>
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
                </IFRAME>
            </div>
        </div>
 		<form name="form2" method="post" action="">
    		<table class="inicio ancho" align="center" width="80%" >
                <tr>
                    <td class="titulos" colspan="5">.: Agregar Terceros</td>
                    <td class="cerrar" style='width:7%'><a onClick="location.href='serv-principal.php'">&nbsp;Cerrar</a></td>
                </tr>
	   			<tr>
        			<td class="saludo1" style="width:3.5cm;">.: Tipo Persona</td>
        			<td style="width:30%">
						<select name="persona" id="persona" style="width:30%;" onChange="validar()">
                            <option value="-1">...</option>
                            <?php
								$sqlr = "SELECT * FROM personas WHERE estado='1'";
								
								$resp = mysqli_query($linkbd, $sqlr);
								
                                while ($row = mysqli_fetch_row($resp)) 
                                {
									if("$row[0]" == $_POST['persona'])
									{
										echo "<option value='$row[0]' SELECTED>$row[1]</option>";
									}
									else 
									{
										echo "<option value='$row[0]'>$row[1]</option>";
									}	  
                                }
                            ?>
						</select>
        			</td>
        			<td class="" style="width:3.5cm;"></td>
        			<td style="width:30%">
                        
        			</td>
                    <td rowspan="10" colspan="2"  style="background:url(imagenes/useradd02.png); background-repeat:no-repeat; background-position:right; background-size: 80% 80%"> </td>
        		</tr>
		   		<tr>
        			<td class="saludo1">.: Tipo Doc:</td>
        			<td>
						<select name="tipodoc" id="tipodoc" style="width:30%;">
		 					<?php
  		   						$sqlr = "SELECT docindentidad.id_tipodocid,docindentidad.nombre FROM  docindentidad, documentopersona WHERE docindentidad.estado = '1' and documentopersona.persona = '$_POST[persona]' AND documentopersona.tipodoc = docindentidad.id_tipodocid";
		 						$resp = mysqli_query($linkbd, $sqlr);
				    			while ($row = mysqli_fetch_row($resp)) 
				    			{
									if("$row[0]" == $_POST['tipodoc'])
									{
										 echo "<option value='$row[0]' SELECTED>$row[1]</option>";
									}
									else
									{
										echo "<option value='$row[0]'>$row[1]</option>";
									}  
								}
		  					?>
						</select>
        			</td>
        			<td class="saludo1">.: Documento:</td>
        			<td style="width: 25%;">
                        <input type="text" name="documento" id="documento" value="<?php echo $_POST['documento']?>" onBlur="buscater(event)"  onKeyUp="return tabular(event,this)" style="width: 25%;"/>&nbsp;-&nbsp;<input type="text" name="codver" id="codver" value="<?php echo $_POST['codver']?>" style="width:6%;" readonly/></td>
                    </td>
		   		</tr>
		 		<tr>
        			<td class="saludo1">.: Primer Apellido:</td>
        			<td>
                        <input type="text" name="apellido1" id="apellido1" value="<?php echo $_POST['apellido1']?>" style="width:98%;" onKeyUp="return tabular(event,this)" />
                    </td>
         			<td class="saludo1">.: Segundo Apellido:</td>
        			<td style="width: 25%;">
                        <input type="text" name="apellido2" id="apellido2" value="<?php echo $_POST['apellido2']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/>
                    </td>
        		</tr>
				<tr>
        			<td class="saludo1">.: Primer Nombre:</td>
        			<td>
                        <input type="text" name="nombre1" id="nombre1" value="<?php echo $_POST['nombre1']?>" style="width:98%;" onKeyUp="return tabular(event,this)"/>
                    </td>
					<td class="saludo1">.: Segundo Nombre:</td>
        			<td>
                        <input type="text" name="nombre2" id="nombre2" value="<?php echo $_POST['nombre2']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/>
                    </td>
				</tr> 
				<tr>
        			<td class="saludo1">.: Razon Social:</td>
        			<td colspan="3"><input type="text" name="razonsocial" id="razonsocial"  value="<?php echo $_POST['razonsocial']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>	
             	</tr>    
	   			<tr>
        			<td class="saludo1">.: Direccion:</td>
        			<td colspan="3">
                        <input type="text" name="direccion" id="direccion" value="<?php echo $_POST['direccion']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/>
                    </td>
				</tr>
				<tr>
         			<td class="saludo1">.: Telefono:</td>
        			<td>
                        <input type="text" name="telefono" id="telefono" value="<?php echo $_POST['telefono']?>" style="width:98%;" onKeyUp="return tabular(event,this)"/>
                    </td>
		 			<td class="saludo1">.: Celular:</td>
        			<td>
                        <input type="text" name="celular" id="celular" value="<?php echo $_POST['celular']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/>
                    </td>
       			</tr>  
	    		<tr>
        			<td class="saludo1">.: E-mail:</td>
        			<td>
                        <input type="text" name="email" id="email" value="<?php echo $_POST['email']?>" style="width:98%;" onKeyUp="return tabular(event,this)">
                    </td>
         			<td class=""></td>
        			<td>
                        
                    </td>
       			</tr> 
	   			<tr>
        			<td class="saludo1">:: Dpto :</td>
        			<td>
                    	<select name="dpto" id="dpto" onChange="validar()">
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
                    	<select name="mnpio" id="mnpio">
                            <option value="-1">:::: Seleccione Municipio ::::</option>
                            
              				<?php
                                $sqlr = "SELECT * FROM danemnpio WHERE  danemnpio.danedpto = '$_POST[dpto]' ORDER BY nom_mnpio ";
                                     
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
      			</tr> 
	       		<tr style="height:22px;">
        			<td class=""></td>
        			<td colspan="3"  > 
                        
        			</td>    
       		 	</tr>  
				<tr>
			        <td style="width:10%;" class=""></td>
			        <td >
			        	
			        </td>
			        <td></td>
			    </tr>				
			</table>
			
    		<input type="hidden" name="oculto" id="oculto" value="1"/> 
    		<input type="hidden" name="bt" id="bt" value="0"/>
            <input type="hidden" name="valfocus" id="valfocus" value="1"/> 

			<?php
				 //****  funcion que busca tercero en servicios publicos
				function buscatercerosp($cuenta)
				{
					$co = 0;
					$linkbd = conectar_v7();
					$linkbd -> set_charset("utf8");
					$sqlr="SELECT cedulanit from terceros WHERE cedulanit='$cuenta' and estado='S'";
					$res = mysqli_query($linkbd,$sqlr);
					while($r = mysqli_fetch_row($res))
					{
						if($cuenta == $r[0]){
							$co+=1;
							$valor2 = $r[0];
						}
					}
					if ($co > 0)
					{
						$nombre = $valor2;
					}
					else 
					{
						$nombre = "";
					}
					return $nombre;
				}

			 	if($_POST['bt'] == '1')
			 	{
					$nresul = buscatercerosp($_POST['documento']);

			  		if($nresul != '')
			 		{			  
			  			echo"
			  				<script>
								despliegamodalm('visible','2','Ya Existe un Tercero con el No documento '+ document.getElementById('documento').value);
								document.getElementById('documento').value='';
								document.getElementById('valfocus').value='2';
			  				</script>";
			  		}
					else
					{
						echo"<script>codigover()</script>";
					}
				 }
				 
				$valor = $_POST['persona'];
				switch ($valor) 
				{ 
   					case '1': 
						echo"
						<script>
								document.form2.nombre1.disabled = true;
								document.form2.nombre1.value = '';
								document.form2.nombre2.disabled = true;
								document.form2.nombre2.value = '';
								document.form2.apellido1.disabled = true;
								document.form2.apellido1.value = '';		
								document.form2.apellido2.disabled = true;
								document.form2.apellido2.value = '';		
								document.form2.razonsocial.disabled = false;	
								document.getElementById('nombre1').style.backgroundColor=668;
								document.getElementById('nombre2').style.backgroundColor=668;	
								document.getElementById('apellido1').style.backgroundColor=668;
								document.getElementById('apellido2').style.backgroundColor=668;
							</script>";
      					break;
   					case '2':
						echo" 
							<script>
								document.form2.nombre1.disabled = false;
								document.form2.nombre2.disabled = false;
								document.form2.apellido1.disabled = false;
								document.form2.apellido2.disabled = false;
								document.form2.razonsocial.disabled = true;
								document.form2.razonsocial.value = '';	
								document.getElementById('razonsocial').style.backgroundColor=668;
							</script>";	
      	 				break ;
   					default: 
				} 
                 
				if($_POST['oculto'] == '2')
				{
                    $mxa = selconsecutivo('terceros','id_tercero');
                    
                    $sqlr = " INSERT INTO terceros (id_tercero, nombre1, nombre2, apellido1, apellido2, razonsocial, direccion, telefono, celular, email, tipodoc, cedulanit, codver, depto, mnpio, persona, estado) VALUES ('$mxa','$_POST[nombre1]','$_POST[nombre2]', '$_POST[apellido1]','$_POST[apellido2]','$_POST[razonsocial]','$_POST[direccion]','$_POST[telefono]','$_POST[celular]','$_POST[email]', $_POST[tipodoc],'$_POST[documento]', '$_POST[codver]','$_POST[dpto]','$_POST[mnpio]', '$_POST[persona]', 'S') ";
                    
  					if (!mysqli_query($linkbd, $sqlr))
					{
						$e = mysqli_error(mysqli_query($linkbd, $sqlr));
						
						echo $e;
                        
						echo"<script>despliegamodalm('visible','2','No se pudo ejecutar la peticion: $e');</script>";
					}
                    else
                    {
                        echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";

                        $_POST['nombre1'] = "";
                        $_POST['nombre2'] = "";
                        $_POST['apellido1'] = "";
                        $_POST['apellido2'] = "";
						$_POST['documento'] = "";
						$_POST['codver'] = "";
                        $_POST['direccion'] = "";
                        $_POST['telefono'] = "";
                        $_POST['celular'] = "";
                        $_POST['email'] = "";
                        $_POST['oculto'] = "1";

            ?>
                        <script>
                            cleanForm();
                        </script>
            <?php
					}
 				}
            ?>
            
            <script type="text/javascript">$('#apellido1,#apellido2,#nombre1,#nombre2').alphanum({allow: ''});</script>         
            <script type="text/javascript">$('#email').alphanum({allow: '@_-.'});</script>
            <script type="text/javascript">$('#telefono,#celular').alphanum({allow: '-',allowSpace: true, allowLatin: false});</script>
            <script type="text/javascript">$('#documento').numeric({allowThouSep: false,allowDecSep: false,allowMinus: false});</script>

		</form>
	</body>
</html>