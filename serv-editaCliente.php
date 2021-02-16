<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION['nivel']);
    date_default_timezone_set("America/Bogota");
    
    $scroll = $_GET['scrtop'];
    
    $totreg = $_GET['totreg'];
    
    $idcta = $_GET['idcta'];
    
    $altura = $_GET['altura'];
    
	$filtro = " '".$_GET['filtro']."' ";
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
		<script type="text/javascript" src="css/calendario.js"></script>
        <script type="text/javascript" src="css/programas.js"></script>
        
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
        
		<script>

            function validar(formulario)
			{
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			}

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

			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
                if(_valor == "hidden")
                {
                    document.getElementById('ventanam').src="";
                }
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
            }
            function funcionmensaje()
			{
				var idban = document.getElementById('codban').value;
				document.location.href = "serv-editaCliente.php?idban="+idban;
            }
            
			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":	document.form2.oculto.value='2';
								document.form2.submit();
								break;
				}
            }
            
			function guardar()
			{
				var validacion01 = document.getElementById('codigo').value;
				var validacion02 = document.getElementById('ntercero').value;
                var validacion03 = document.getElementById('catastral').value;
                if (validacion01.trim() != '' && validacion02.trim() && validacion03.trim() != '') 
                {
                    despliegamodalm('visible','4','Esta Seguro de Modificar','1');
                }
                else 
                {
                    despliegamodalm('visible','2','Falta informacion para modificar el cliente');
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
            
			function iratras(scrtop, numpag, limreg, filtro)
			{
				var idcta = document.getElementById('codban').value;
				location.href = "serv-buscaCliente.php?idcta="+idcta+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+ "&filtro="+filtro;
            }
            
			function adelante(scrtop, numpag, limreg, filtro)
			{
				var maximo = document.getElementById('maximo').value;
				var actual = document.getElementById('codban').value;
				actual = parseFloat(actual) + 1;
				if(actual <= parseFloat(maximo))
				{
                    if(actual < 10)
                    {
                        actual = "0" + actual;
                    }

					location.href="serv-editaCliente.php?idban=" +actual+ "&scrtop=" +scrtop+ "&numpag=" +numpag+ "&limreg=" +limreg+ "&filtro=" +filtro;
				}
            }
            
			function atrasc(scrtop, numpag, limreg, filtro, prev)
			{
				var minimo = document.getElementById('minimo').value;
				var actual = document.getElementById('codban').value;
				actual = parseFloat(actual) - 1;
				if(actual >= parseFloat(minimo))
				{
					if(actual < 10){actual = "0" + actual;}
					location.href = "serv-editaCliente.php?idban=" +actual+ "&scrtop=" +scrtop+ "&numpag=" +numpag+ "&limreg=" +limreg+ "&filtro=" +filtro;
				}
			}
        </script>
        
        <?php titlepag();?>
        
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag=@ $_GET['numpag'];
			$limreg=@ $_GET['limreg'];
			$scrtop=26*$totreg;
		?>
		<table>
			<tr>
                <script>barra_imagenes("serv");</script><?php cuadro_titulos();?>
            </tr>

			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
                    <a href="serv-crearCliente.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
                    <a href="#"  onclick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>
                    <a href="serv-buscaCliente.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
                    <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva Ventana"></a>
                    <a href="serv-buscaCliente.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
			</tr>
        </table>
        
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="" >
			<?php
				if(@ $_POST['oculto'] == '')
				{
                    $_POST['codban'] = selconsecutivo('srvnombreclientes','id');

                    $sqlr = "SELECT MIN(id), MAX(id) FROM srvnombreclientes";
                    
                    $res = mysqli_query($linkbd,$sqlr);
                    
                    $r = mysqli_fetch_row($res);
                    
					$_POST['minimo'] = $r[0];
                    $_POST['maximo'] = $r[1];

                    
                    $sqlr = "SELECT * FROM srvnombreclientes WHERE id='".$_GET['idban']."'";
                    
                    $resp = mysqli_query($linkbd,$sqlr);
                    
                    $row = mysqli_fetch_row($resp); 
                    
					$_POST['codban']         = $row[0];
                    $_POST['ntercero']       = $row[1];
                    $_POST['terceroAntiguo'] = $row[1];
                    $_POST['ntercero']       = $row[1];
                    $_POST['codigo']         = $row[2];
                    $_POST['codigoAntiguo']  = $row[2];
                    $_POST['documento']      = $row[3];
                    $_POST['onoffswitch']    = $row[6];
                    $_POST['dpto']           = $row[4];
                    $_POST['mnpio']          = $row[5];
                    
                    $sqlr = "SELECT prefijo, cod_catastral,id_barrio, id_zona, id_lado, id_ruta, id_medidor, id_frecuencia_cobro, id_cliente_servicio_tercero FROM srvclientes WHERE cod_usuario='".$_POST['codigo']."'";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['catastral']     = $row['cod_catastral'];
                    $_POST ['id_barrio']     = $row['id_barrio'];
                    $_POST ['id_zona']       = $row['id_zona'];
                    $_POST ['id_lado']       = $row['id_lado'];
                    $_POST ['id_ruta']       = $row['id_ruta'];
                    $_POST ['id_contador']   = $row['id_medidor'];
                    $_POST ['id_frecuencias']= $row['id_frecuencia_cobro'];
                    $_POST ['codprefijo']    = $row['prefijo'];
                    $_POST ['id_tercero']    = $row['id_cliente_servicio_tercero'];


                    $sqlr = "SELECT nombre FROM srvbarrios WHERE id = '".$_POST['id_barrio']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['barrio'] = $row['nombre'];
                    

                    $sqlr = "SELECT nombre FROM srvzonas WHERE id='".$_POST['id_zona']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['zona'] = $row['nombre'];

                
                    $sqlr = "SELECT nombre FROM srvlados WHERE id='".$_POST['id_lado']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['lado'] = $row['nombre'];


                    $sqlr = "SELECT nombre FROM srvrutas WHERE id='".$_POST['id_ruta']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['ruta'] = $row['nombre'];


                    $sqlr = "SELECT descripcion FROM srvmedidores WHERE id='".$_POST['id_contador']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST['contador'] = $row['descripcion'];


                    $sqlr = "SELECT nombre FROM srvfrecuencias WHERE id='".$_POST['id_frecuencias']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST['frecuencias'] = $row['nombre'];


				}
			?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">.: Editar Cliente</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>                             
					<td class="tamano01" style="width:3cm;">ID: </td>
                    <td style="width:15%; text-align: center;">
                        <!-- <img src="imagenes/back.png" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior"/> -->

                        <input type="text" name="codban" id="codban"  value="<?php echo @ $_POST['codban'];?>" style="width:60%;height:30px; text-align: center;" readonly/>

                        <!-- <img src="imagenes/next.png" onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente"/> -->
                    </td>

                    <td class="tamano01" style="width:3cm;">C&oacute;digo Cliente:</td>
                    <td style="width:20%;">

                        <input type="hidden" name="codigoAntiguo" id="codigoAntiguo" value="<?php echo $_POST['codigoAntiguo']?>" >
                        <input type="text" name="codigo" id="codigo" value="<?php echo @ $_POST['codigo'];?>" style="width:100%;height:30px;text-transform:uppercase;text-align: center;"readonly />

                    </td>

                    <td class="tamano01" style="width:3cm;">Codigo Catastral:</td>
					<td>
						<input type="text" name="catastral" id="catastral" value="<?php echo @ $_POST['catastral'];?>" style="width:50%;height:30px;text-transform:uppercase; text-align: center;" readonly/>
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
                    <td colspan="3">
                        <input type="hidden" name='terceroAntiguo' id='terceroAntiguo' value="<?php echo $_POST['terceroAntiguo']?>">
						<input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero']?>" style="width:100%;height:30px; text-align: center;" readonly>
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
						<input type="text" name="codprefijo" id="codprefijo" value="<?php echo @ $_POST['dpto'].$_POST['mnpio'];?>" style="width:50%;height:30px;" readonly/>	
					</td>
				</tr>

				<tr>
                    <td class="tamano01" style="width:3cm;">Barrio:</td>

                    <td>
                        <input type="text" name="barrio" id="barrio" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['barrio']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvbarrios');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_barrio" id="id_barrio" value="<?php echo @ $_POST['id_barrio']?>">
                        
                    </td>

					<td class="tamano01" style="width:3cm;">Zona:</td>
					
					<td>
						<input type="text" name="zona" id="zona" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['zona']?>" style="width:100%; height: 30px;" onclick = "despliegamodal2('visible', 'srvzonas');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_zona" id="id_zona" value="<?php echo $_POST['id_zona']?>">
						
					</td>
				</tr>

				<tr>
                    <td class="tamano01" style="width:3cm;">Lado:</td>

                    <td>
                        <input type="text" name="lado" id="lado" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['lado']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvlados');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_lado" id="id_lado" value="<?php echo $_POST['id_lado']?>">
                    
                    </td>

                    <td class="tamano01" style="width:3cm;">Ruta:</td>

                    <td>
                        <input type="text" name="ruta" id="ruta" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['ruta']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvrutas');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_ruta" id="id_ruta" value="<?php echo $_POST['id_ruta']?>">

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

                <input type="hidden" name="maximo" id="maximo" value="<?php echo @ $_POST['maximo']?>"/>
                <input type="hidden" name="minimo" id="minimo" value="<?php echo @ $_POST['minimo']?>"/>
                <input type="hidden" name="oculto" id="oculto" value="1"/>

			    <?php
                    if(@ $_POST['oculto'] == "2")
                    {
                        $fecha_creacion = date('Y-m-d');
                        $not = $_POST['codban'];
                        if (@ $_POST['onoffswitch'] != 'S')
                        {
                            $valest = 'N';
                        }
                        else 
                        {
                            $valest = 'S';
                        }
                                
                            if($_POST['ntercero'] != $_POST['terceroAntiguo'])
                            {
                        
                                $sqlr1 = " INSERT INTO srvnombreclientes (nombre, cod_usuario, cod_catastral, depto, mnpio, estado) VALUE ('".$_POST['ntercero']."', '".$_POST['codigo']."', '".$_POST['catastral']."', '".$_POST['dpto']."', '".$_POST['mnpio']."',  'S' )";
                                mysqli_query($linkbd, $sqlr1);

                                $sqlr2 = " UPDATE srvnombreclientes SET estado='N' WHERE id='".$_GET['idban']."' AND nombre ='".$_POST['terceroAntiguo']."' ";
                                mysqli_query($linkbd, $sqlr2);
                                
                                $sqlr = " UPDATE srvclientes SET cod_usuario='".$_POST['codigo']."', prefijo='".$_POST['codprefijo']."',cod_catastral='".$_POST['catastral']."',fecha_creacion='$fecha_creacion',id_barrio='".$_POST['id_barrio']."',id_zona='".$_POST['id_zona']."',id_lado='".$_POST['id_lado']."',id_ruta='".$_POST['id_ruta']."', id_medidor='".$_POST['id_contador']."', id_frecuencia_cobro='".$_POST['id_frecuencias']."',id_cliente_servicio_tercero='".$_POST['id_tercero']."', estado='$valest' WHERE id='".$_POST['codban']."' ";
                                
                                if (!mysqli_query($linkbd,$sqlr))
                                {
                                    $e = mysqli_error(mysqli_query($linkbd,$sqlr));
                                    echo"
                                        <script>
                                            despliegamodalm('visible','2','No se pudo ejecutar la peticion: ');
                                        </script>";
                                }
                                else 
                                {
                                    echo "
                                        <script>
                                            despliegamodalm('visible','3','Se ha Editado con Exito');
                                            
                                        </script>";
                                       
                                }
                                
                            }
                            
                            elseif ($_POST['ntercero'] == $_POST['terceroAntiguo'])
                            {
                                ECHO "DEBERIA ENTRAR AQUI";
                                $sqlr1 = " UPDATE srvnombreclientes SET nombre='".$_POST['ntercero']."', cod_usuario='".$_POST['codigo']."', cod_catastral='".$_POST['catastral']."', depto='".$_POST['dpto']."', mnpio='".$_POST['mnpio']."' ,estado='S' WHERE id='".$_POST['codban']."' ";
                                if (!mysqli_query($linkbd,$sqlr1))
                                {
                                    $e = mysqli_error(mysqli_query($linkbd,$sqlr1));

                                    echo"
                                        <script>
                                            despliegamodalm('visible','2',No se pudo ejecutar la peticion: ');
                                        </script>";
                                }
                                else 
                                {
                                    echo "
                                        <script>
                                            despliegamodalm('visible','3','Se ha Editado con Exito');
                                        </script>";
                                        
                                }

                                $sqlr = " UPDATE srvclientes SET cod_usuario='".$_POST['codigo']."', prefijo='".$_POST['codprefijo']."',cod_catastral='".$_POST['catastral']."',fecha_creacion='$fecha_creacion',id_barrio='".$_POST['id_barrio']."',id_zona='".$_POST['id_zona']."',id_lado='".$_POST['id_lado']."',id_ruta='".$_POST['id_ruta']."', id_medidor='".$_POST['id_contador']."', id_frecuencia_cobro='".$_POST['id_frecuencias']."',id_cliente_servicio_tercero='".$_POST['id_tercero']."', estado='S' WHERE id='".$_POST['codban']."' ";

                                if (!mysqli_query($linkbd,$sqlr))
                                {
                                    $e = mysqli_error(mysqli_query($linkbd,$sqlr));

                                    echo"
                                        <script>
                                            despliegamodalm('visible','2',No se pudo ejecutar la peticion: ');
                                        </script>";
                                }
                                else 
                                {
                                    echo "
                                        <script>
                                            despliegamodalm('visible','3','Se ha Editado con Exito');
                                        </script>";
                                        
                                }
                            }
                        }
            ?>    
                </table>
                
                               
                    <div class="subpantallac5" style="height:50%; width:50%; margin-top:0px; overflow-x:hidden" id="divdet" >
                    <div class="modal-content" scrollable>
                    <?php
                        
                        $sqlr = " SELECT id, nombre_cliente, documento FROM srvnombreclientes WHERE cod_usuario='".$_POST['codigoAntiguo']."' AND estado='N' ";

                        $resp = mysqli_query($linkbd,$sqlr);

                        $_POST['numtop'] = mysqli_num_rows($resp);
                    
                        echo "
                            <table class='inicio'>
                                <tr>
                                    <td colspan='4' class='titulos'>Clientes antiguos asociados con la cuenta:</td>
                                    
                                </tr>
                                <tr>
                                    <td class='titulos2' style='width:5%;'>Item</td>
                                    <td class='titulos2' >Nombre</td>
                                    <td class='titulos2' style='width:25%' >Documento</td>
                                </tr>";

                            $iter = 'saludo1a';
                            $iter2 = 'saludo2';
                            $filas = 1;

                            while ($row = mysqli_fetch_row($resp))
                            {
                                $con2 = $con+ $_POST['numpos'];
                                $idcta = "'$row[0]'";
                                $numfil = "'$filas'";
                                $filtro = "'".@ $_POST['nombre']."'";
                                $con2 = $con2 + 1;
                                echo"<tr class='$iter' style='text-transform:uppercase; $estilo'>
                                        <td class='icoop'>$con2</td>
                                        <td class='icoop'>$row[1]</td>
                                        <td class='icoop'>$row[2]</td>
                                    </tr>";

                                $con += 1;
                                $aux = $iter;
                                $iter = $iter2;
                                $iter2 = $aux;
                                $filas++;
                            }
                        
                        echo "</div>
                        </div>
                        </table>";	
                        ?>
                    
                    <input type="hidden" name="ocules" id="ocules" value="<?php echo @ $_POST['ocules'];?>">
                    <input type="hidden" name="actdes" id="actdes" value="<?php echo @ $_POST['actdes'];?>">
                    <input type="hidden" name="numtop" id="numtop" value="<?php echo @ $_POST['numtop'];?>" />
                    
                    <div id="bgventanamodal2">
                    <div id="ventanamodal2">
                        <IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
                    </div>
                    
                </div>

                
        </form>                          
    </body>   
</html>
