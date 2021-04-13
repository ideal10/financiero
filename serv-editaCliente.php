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
	titlepag();
			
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

				if(_table == 'terceros')
				{
					document.getElementById('ventana2').src = 'terceros-ventana01.php?table=' + _table;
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
				document.form2.submit();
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
                    $_POST['codban'] = selconsecutivo('srvclientes','id');

                    $sqlr = "SELECT MIN(id), MAX(id) FROM srvclientes";
                    
                    $res = mysqli_query($linkbd,$sqlr);
                    
                    $r = mysqli_fetch_row($res);
                    
					$_POST['minimo'] = $r[0];
                    $_POST['maximo'] = $r[1];

                    $sqlr = "SELECT * FROM srvdireccion_cliente WHERE id_cliente='".$_GET['idban']."'";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_row($resp);

                    $_POST ['direcciontipo']    = $row[2];
                    $_POST ['digito1']          = $row[3];
                    $_POST ['letra1']           = $row[4];
                    $_POST ['cardinal1']        = $row[5];
                    $_POST ['digito2']          = $row[6];
                    $_POST ['letra2']           = $row[7];
                    $_POST ['cardinal2']        = $row[8];
                    $_POST ['digito3']          = $row[9];
                    $_POST ['compledireccion']  = $row[10];


                    $sqlr = "SELECT * FROM srvclientes WHERE id='".$_GET['idban']."'";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['catastral']    = $row['cod_catastral'];
                    $_POST ['id_barrio']    = $row['id_barrio'];
                    $_POST ['id_vereda']    = $row['id_vereda'];
                    $_POST ['id_zona']      = $row['id_zona'];
                    $_POST ['id_lado']      = $row['id_lado'];
                    $_POST ['id_ruta']      = $row['id_ruta'];
                    $_POST ['poblacion']    = $row['id_poblacion'];
                    $_POST ['fecha']        = date('d/m/Y',strtotime($row['fecha_creacion']));
                    
                    $_POST['codban']        = $row['id'];
                    $_POST['codigo']        = $row['cod_usuario'];
                    $_POST['onoffswitch']   = $row['estado'];
                    $_POST['idestrato']     = $row['id_estrato'];

					$_POST ['id_tercero']   = $row['id_tercero'];
                    
                    $sqlr = "SELECT * FROM terceros WHERE id_tercero = '".$_POST['id_tercero']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['ntercero'] 		= $row['nombre1'] .' '. $row['nombre2'] .' '. $row['apellido1'] .' '. $row['apellido2'];
					$_POST ['terceros'] 		= $row['cedulanit'];
					$_POST ['tercero_actual'] 	= $row['cedulanit'];

                    $sqlr = "SELECT nombre FROM srvbarrios WHERE id = '".$_POST['id_barrio']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['barrio'] = $row['nombre'];

                    
                    $sqlr = "SELECT nombre FROM srvveredas WHERE id = '".$_POST['id_vereda']."' ";

                    $resp = mysqli_query($linkbd, $sqlr);

                    $row = mysqli_fetch_assoc($resp);

                    $_POST ['vereda'] = $row['nombre'];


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

				}
			?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">.: Editar Cliente</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>                             
					<td class="tamano01" style="width:3cm;">Matr&iacute;cula: </td>
                    <td style="width:15%; text-align: center;">
                        <img src="imagenes/back.png" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior"/>
                        <input type="text" name="codban" id="codban"  value="<?php echo @ str_pad($_POST['codban'], 10, "0", STR_PAD_LEFT);?>" style="width:60%;height:30px; text-align: center;" readonly/>
                        <img src="imagenes/next.png" onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente"/>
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
                    <td class="tamano01" style="width:5%;">Fecha:</td>
					<td style="width:15%;">
						<input type="text" name="fecha" value="<?php echo @ $_POST['fecha']?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height:30px;"readonly>&nbsp;<img src="imagenes/calendario04.png" title="Calendario" class="icobut"/>
					</td>
                    <td class="tamano01">Tercero:</td>
					<td style="width:15%;">
						<input type="text" name="terceros" id="terceros"  onBlur="buscar('1')" value="<?php echo @$_POST['terceros']?>" onclick = "despliegamodal2('visible', 'terceros');" style="width:100%;height:30px;" class="colordobleclik"  readonly />

                        <input type="hidden" name='id_tercero' id='id_tercero' value="<?php echo $_POST['id_tercero']?>">
						<input type="hidden" name='razonsocial' id='razonsocial' value="<?php echo $_POST['razonsocial']?>">
						<input type="hidden" name='tercero_actual' id='tercero_actual' value="<?php echo $_POST['tercero_actual']?>">
                    </td>
                    <td colspan="2">
						<input type="text" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero']?>" style="width:100%;height:30px; text-align: center;" readonly>
					</td>
                </tr>
				<?php
					if ($_POST['terceros'] != $_POST['tercero_actual']) {
				?>
				<tr>
					<td class="tamano01" style="width:10%;">Fecha Cambio:</td>
					<td style="width:15%;">
						<input type="text" name="fecha_cambio" value="<?php echo @ $_POST['fecha_cambio']?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height:30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut"/>
					</td>
					<td class="tamano01">Novedad:</td>
					<td>
						<input type="text" name="novedad_cambio" id="novedad_cambio" value="<?php echo @ $_POST['novedad_cambio']?>" style="width:100%;height:30px;" />	
					</td>
				</tr>
				<?php
					}
				?>
                <tr>
					<td class="tamano01">Direcci&oacute;n:</td>
					<td colspan="3">
						<select name="direcciontipo" id="direcciontipo" style="height:30px;text-transform:uppercase;">
							<option value="-1">:::: Tipo :::</option>
						
							<?php
							$sqlr = " SELECT * FROM srvvia_principal ORDER BY tipo ";
									
							$resp = mysqli_query($linkbd, $sqlr);
								
							while ($row =mysqli_fetch_row($resp)) 
							{
								if($_POST['direcciontipo']==$row[0]){
									echo "<option value=$row[0] style='text-transform:uppercase' SELECTED>$row[2]</option>";
								}else {
									echo "<option value=$row[0] style='text-transform:uppercase'>$row[2]</option>";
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
							$sqlr 		= "SELECT depto,mnpio FROM terceros WHERE id_tercero='$_POST[id_tercero]'";
							$resp 		= mysqli_query($linkbd, $sqlr);
							$row 		= mysqli_fetch_row($resp);
							$prefijo 	= $row[0].$row[1];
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
                        <input type="text" name="barrio" id="barrio" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['barrio']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvbarrios');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_barrio" id="id_barrio" value="<?php echo @ $_POST['id_barrio']?>">
                        
                    </td>
                    <?php
					}
					else {
					?>
                    <td class="tamano01" style="width:3cm;">Vereda:</td>

                    <td>
                        <input type="text" name="vereda" id="vereda" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vereda']?>" style="width:100%;height: 30px;" onclick = "despliegamodal2('visible', 'srvveredas');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_vereda" id="id_vereda" value="<?php echo @ $_POST['id_vereda']?>">
                        
                    </td>
                    <?php
					}
					?>
                </tr>
				<tr>
                    <td class="tamano01" style="width:3cm;">Zona:</td>
					
					<td>
						<input type="text" name="zona" id="zona" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['zona']?>" style="width:100%; height: 30px;" onclick = "despliegamodal2('visible', 'srvzonas');"  class="colordobleclik" readonly>

                        <input type="hidden" name="id_zona" id="id_zona" value="<?php echo $_POST['id_zona']?>">
						
					</td>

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
                    <td class="tamano01" style="width:3cm;">Estado:</td>
                    <td>
                        <div class="onoffswitch">
                            <input type="checkbox" name="onoffswitch" class="onoffswitch-checkbox" id="myonoffswitch" value="<?php echo @ $_POST['onoffswitch'];?>" <?php if(@ $_POST['onoffswitch']=='S'){echo "checked";}?> onChange="cambiocheck();"/>
                            <label class="onoffswitch-label" for="myonoffswitch">
                                <span class="onoffswitch-inner"></span>
                                <span class="onoffswitch-switch"></span>
                            </label>
                        </div>
                    </td>
                </tr>
            </table>

                <input type="hidden" name="maximo" id="maximo" value="<?php echo @ $_POST['maximo']?>"/>
                <input type="hidden" name="minimo" id="minimo" value="<?php echo @ $_POST['minimo']?>"/>
                <input type="hidden" name="oculto" id="oculto" value="1"/>

			    <?php
                    if(@ $_POST['oculto'] == "2")
                    {
						
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_cambio'],$f);
						$fecha="$f[3]-$f[2]-$f[1]";

                        $not = $_POST['codban'];
                        if (@ $_POST['onoffswitch'] != 'S')
                        {
                            $valest = 'N';
                        }
                        else 
                        {
                            $valest = 'S';
                        }

						if ($_POST['terceros'] != $_POST['tercero_actual']) {
							$sqlr1 = "INSERT INTO srvcambio_tercero (id_cliente, id_tercero_anterior, id_tercero_nuevo, fecha_cambio, novedad, estado) VALUE ('".$_POST['codban']."', '".$_POST['tercero_actual']."', '".$_POST['terceros']."', '".$fecha."', '".$_POST['novedad_cambio']."',  'S' )";
							mysqli_query($linkbd, $sqlr1);
						}
						
						$sqlr = "UPDATE srvclientes SET prefijo='".$_POST['codprefijo']."', id_barrio='".$_POST['id_barrio']."', id_poblacion='".$_POST['poblacion']."', id_vereda='".$_POST['id_vereda']."',id_zona='".$_POST['id_zona']."',id_lado='".$_POST['id_lado']."',id_ruta='".$_POST['id_ruta']."', id_estrato='".$_POST['idestrato']."', id_tercero='".$_POST['id_tercero']."', estado='$valest' WHERE id='".$_POST['codban']."' ";

						$sqlr2 = "UPDATE srvdireccion_cliente SET direccion_tipo='".$_POST['direcciontipo']."', direccion_digito='".$_POST['digito1']."',direccion_letra_digito='".$_POST['letra1']."',direccion_cardinal_digito='".$_POST['cardinal1']."',dirreccion_conecta='".$_POST['digito2']."',direccion_letra_conecta='".$_POST['letra2']."',direccion_cardinal_conecta='".$_POST['cardinal2']."',direccion_consecutivo='".$_POST['digito3']."', direccion_complemento='".$_POST['compledireccion']."' WHERE id_cliente='".$_POST['codban']."'";
						mysqli_query($linkbd, $sqlr2);

						if (!mysqli_query($linkbd,$sqlr))
						{
							$e = mysqli_error(mysqli_query($linkbd,$sqlr));
							echo"
								<script>
									despliegamodalm('visible','2','No se pudo ejecutar la peticion: $e');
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
            	?>    
                </table>
                
                               
                    <div class="subpantallac5" style="height:50%; width:50%; margin-top:0px; overflow-x:hidden" id="divdet" >
                    <div class="modal-content" scrollable>

                    <?php
						
                        $sqlr = " SELECT * FROM srvcambio_tercero WHERE id_cliente='".$_POST['codban']."'";
                        $resp = mysqli_query($linkbd,$sqlr);

                        $_POST['numtop'] = mysqli_num_rows($resp);

                        echo "
                            <table class='inicio'>
                                <tr>
                                    <td colspan='6' class='titulos'>Clientes antiguos asociados con la cuenta:</td>
                                    
                                </tr>
                                <tr>
                                    <td class='titulos2' style='width:5%;'>Item</td>
                                    <td class='titulos2' >Tercero Anterior</td>
									<td class='titulos2' >Tercero Nuevo</td>
                                    <td class='titulos2' >Fecha Cambio</td>
									<td class='titulos2' style='width:30%;'>Novedad</td>
                                </tr>";

                            $iter = 'saludo1a';
                            $iter2 = 'saludo2';
                            $filas = 1;

                            while ($row = mysqli_fetch_row($resp))
                            {
                                $con2 = $con+ $_POST['numpos'];
                                $idcta = "'$row[1]'";
								$con2 = $con2 + 1;

                                echo"<tr class='$iter' style='text-transform:uppercase; $estilo'>
                                        <td class='icoop'>$con2</td>
                                        <td class='icoop'>$row[2]</td>
                                        <td class='icoop'>$row[3]</td>
										<td class='icoop'>$row[4]</td>
                                        <td class='icoop'>$row[5]</td>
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
