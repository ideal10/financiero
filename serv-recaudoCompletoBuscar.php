<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";
	session_start();
	$linkbd=conectar_v7();
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html;" charset="iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function verUltimaPos(idcta, corte, filas, filtro)
			{
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag<=0)||(numpag=="")){numpag=0;}
				if((limreg==0)||(limreg=="")){limreg=10;}
				numpag++;
				location.href="serv-recaudoCompletoVisualizar.php?idban="+idcta+"&corte="+corte+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){document.getElementById('ventanam').src="";}
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta2.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function funcionmensaje(){}
			function respuestaconsulta(estado,pregunta)
			{
				if(estado=="S")
				{
					switch(pregunta)
					{
						case "1":	document.form2.cambioestado.value="1";break;
						case "2":	document.form2.cambioestado.value="0";break;
					}
				}
				else
				{
					switch(pregunta)
					{
						case "1":	document.form2.nocambioestado.value="1";break;
						case "2":	document.form2.nocambioestado.value="0";break;
					}
				}
				document.form2.submit();
			}
		</script>
		<?php 
			titlepag();
			$scrtop= @ $_GET['scrtop'];
			if($scrtop=="") $scrtop=0;
			echo"<script>
				window.onload=function(){
					$('#divdet').scrollTop(".$scrtop.")
				}
			</script>";
			$gidcta=@ $_GET['idcta'];
			if(isset($_GET['filtro']))
			$_POST['nombre']=$_GET['filtro'];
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
					<a href="serv-recaudoCompleto.php" class="mgbt"><img src="imagenes/add.png"/></a>

					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>

					<a href="serv-recaudoCompletoBuscar.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>

					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>

					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>

					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>

					<a href="serv-menuRecaudo.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
			</tr>
		</table>
		<?php
			if(@ $_POST['oculto']=="")
			{
				$_POST['numres']=10;$_POST['numpos']=0;$_POST['nummul']=0;
			}
			if(@ $_GET['numpag']!="")
			{
				if(@ $_POST['oculto']!=2)
				{
					$_POST['numres']=$_GET['limreg'];
					$_POST['numpos']=$_GET['limreg']*($_GET['numpag']-1);
					$_POST['nummul']=$_GET['numpag']-1;
				}
			}
			else
			{
				if(@ $_POST['nummul']=="")
				{
					$_POST['numres']=10;
					$_POST['numpos']=0;
					$_POST['nummul']=0;
				}
			}
		?>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<input type="hidden" name="numres" id="numres" value="<?php echo @ $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo @ $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo @ $_POST['nummul'];?>"/>
			<input type="hidden" name="oculto" id="oculto" value="1">
			
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">:: Buscar Recibo de Caja</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style='width:4cm;'>:: C&oacute;digo Factura:</td>

					<td>
                        <input type="search" name="codigoFactura" id="codigoFactura" value="<?php echo @ $_POST['codigoFactura'];?>" style='width:100%;height:30px;'/>
                    </td>

                    <td class="tamano01" style='width:4cm;'>:: C&oacute;digo Usuario:</td>

                    <td>
                        <input type="search" name="codigoUsuario" id="codigoUsuario" value="<?php echo @ $_POST['codigoUsuario'];?>" style='width:100%;height:30px;'/>
                    </td>

					<td class="tamano01" style='width:4cm;'>:: Nombre Usuario:</td>

                    <td>
                        <input type="search" name="nombreUsuario" id="nombreUsuario" value="<?php echo @ $_POST['nombreUsuario'];?>" style='width:100%;height:30px;'/>
                    </td>
                    
					<td style="padding-bottom:0px"><em class="botonflecha" onClick="limbusquedas();">Buscar</em></td>
					
				</tr>

			</table>

			<div class="subpantallac5" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
			<?php
				if (@$_POST['codigoFactura'] != '' && @ $_POST['codigoUsuario'] != '')
                {
                    $crit1 = "WHERE concat_ws('', D.id_cliente, C.cod_usuario, D.numero_facturacion) LIKE '%".$_POST['codigoUsuario']."%' AND numero_facturacion = '".$_POST['codigoFactura']."' ";
                }
				else 
                {
                    if(@$_POST['codigoUsuario'] != '')
                    {
						$crit1 = "WHERE concat_ws('', C.cod_usuario) LIKE '%".$_POST['codigoUsuario']."%'";
                    }
                    else
                    {
                        if(@$_POST['codigoFactura'] != '')
                        {
                            $crit1 = "WHERE D.numero_facturacion = '".$_POST['codigoFactura']."' ";   
                        }
                        else
                        {
							if (@$_POST['nombreUsuario'] != '') {

								$nombredividido = array();
								$nombredividido = explode(" ", $_POST['nombreUsuario']);
								
								for ($i=0; $i < count($nombredividido); $i++) 
								{ 
									$busqueda = '';
									$busqueda = "AND concat_ws(' ', T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial) LIKE '%$nombredividido[$i]%' ";

									$condicion = $condicion . $busqueda;
								}
							}
							else {
								$crit1 = '';
							}
                        }
                    }
                }

				$sqlr = "SELECT R.consecutivo, D.id_corte, R.numero_factura, C.cod_usuario, R.valor_pago, R.id_cliente, R.estado, R.fecha, T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial FROM srvrecibo_caja AS R INNER JOIN srvcortes_detalle AS D ON R.numero_factura = D.numero_facturacion INNER JOIN srvclientes AS C ON R.id_cliente = C.id INNER JOIN srvclientes AS SC ON D.id_cliente = SC.id INNER JOIN terceros AS T ON SC.id_tercero = T.id_tercero $crit1 ORDER BY D.numero_facturacion DESC $cond2";
				$resp = mysqli_query($linkbd,$sqlr);
				$_POST['numtop'] = mysqli_num_rows($resp);
				$nuncilumnas = ceil($_POST['numtop']/$_POST['numres']);
				$cond2="";

				if (@ $_POST['numres']!="-1")
                {
                    $cond2="LIMIT ".$_POST['numpos'].", ".$_POST['numres']; 
                }

				$sqlr = "SELECT R.consecutivo, D.id_corte, R.numero_factura, C.cod_usuario, R.valor_pago, R.id_cliente, R.estado, R.fecha, T.nombre1, T.nombre2, T.apellido1, T.apellido2, T.razonsocial, T.cedulanit FROM srvrecibo_caja AS R INNER JOIN srvcortes_detalle AS D ON R.numero_factura = D.numero_facturacion INNER JOIN srvclientes AS C ON R.id_cliente = C.id INNER JOIN srvclientes AS SC ON D.id_cliente = SC.id INNER JOIN terceros AS T ON SC.id_tercero = T.id_tercero $crit1 ORDER BY D.numero_facturacion DESC $cond2";
				$resp = mysqli_query($linkbd,$sqlr);
				$con = 1;
				$numcontrol=$_POST['nummul']+1;

				if(($nuncilumnas==$numcontrol)||(@ $_POST['numres']=="-1"))
				{
					$imagenforward="<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
					$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
				}
				else 
				{
					$imagenforward="<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if((@ $_POST['numpos']==0)||(@ $_POST['numres']=="-1"))
				{
					$imagenback="<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
					$imagensback="<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
				}
				else
				{
					$imagenback="<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
					$imagensback="<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				$con=1;
				echo "
					<table class='inicio'>
						<tr>
							<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='10'"; if (@$_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
								<option value='20'"; if (@$_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
								<option value='30'"; if (@$_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
								<option value='50'"; if (@$_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
								<option value='100'"; if (@$_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
								<option value='-1'"; if (@$_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
							</select>
						</td>
						</tr>
						<tr><td colspan='11'>Facturas Encontradas: ".$_POST['numtop']."</td></tr>
						<tr>
							<td class='titulos2' height: 30px;'>Consecutivo</td>
							<td class='titulos2' style='text-align:center'>Fecha</td>
                            <td class='titulos2'>N&deg; Corte</td>
							<td class='titulos2'>C&oacute;digo Factura</td>
							<td class='titulos2'>ID Cliente</td>
							<td class='titulos2'>Cod usuario</td>
                            <td class='titulos2'>Nombre Usuario</td>
                            <td class='titulos2' style='text-align:center'>N&deg; Documento</td>
                            <td class='titulos2' style='text-align:center'>Direcci&oacute;n</td>
                            <td class='titulos2' style='text-align:center'>Total Pago</td>
							<td class='titulos2' style='text-align:center'>Estado</td>
						</tr>";
						$iter='saludo1a';
						$iter2='saludo2';
						$filas=1;
						while ($row = mysqli_fetch_row($resp))
						{
							if ($row[12] == '') {
								
								$nombreCliente = $row[8]. ' '. $row[9]. ' '. $row[10]. ' '. $row[11];
							}
							else {

								$nombreCliente = $row[12];
							}

							$documentoCliente = $row[13];

                            $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = '$row[5]' ";
                            $respDireccion = mysqli_query($linkbd,$sqlDireccion);
                            $rowDireccion = mysqli_fetch_row($respDireccion);

							if($gidcta!="")
							{
								if($gidcta==$row[0])
								{
									$estilo='background-color:yellow';
								}
								else
								{
									$estilo="";
								}
							}
							else
							{
								$estilo="";
							}

							switch ($row[6]) 
						    {
                                case 'S':	$imgsem="<img src='imagenes/sema_verdeON.jpg' title='Pago Realizado' style='width:20px;'/>";
                                            break;
                                case 'N':	$imgsem="<img src='imagenes/sema_amarilloOFF.jpg' title='Factura reversada' style='width:20px;'/>";
                                            break;
                                default:	$imgsem="";
						    }

							$idcta  = "'$row[0]'";
							$corte  = "'$row[2]'";
							$numfil = "'$filas'";
							$filtro = "'".@ $_POST['nombre']."'";

							echo"
							<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $corte, $numfil, $filtro)\" style='text-transform:uppercase; $estilo'>
								<td class='' style='height: 35px;text-align:center;'>$row[0]</td>
								<td class='' style='text-align:center;'>$row[7]</td>
								<td class='' style='text-align:center;'>$row[1]</td>
								<td class='' style='text-align:center;'>$row[2]</td>
								<td class='' style='text-align:center;'>$row[5]</td>
								<td class='' style='text-align:center;'>$row[3]</td>
                                <td class=''>$nombreCliente</td>
                                <td class='' style='text-align:center;'>$documentoCliente</td>
                                <td class='' style='text-align:center;'>$rowDireccion[0]</td>
                                <td class='' style='text-align:center;'>$row[4]</td>
								<td class='' style='text-align:center;'>$imgsem</td>
							</tr>";

							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$filas++;
						}
						if (@ $_POST['numtop']==0)
						{
							echo "
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda<img src='imagenes\alert.png' style='width:25px'></td>
								</tr>
							</table>";
						}
						echo"
					</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a>$imagensback</a>&nbsp;
								<a>$imagenback</a>&nbsp;&nbsp;";
				if($nuncilumnas<=9){$numfin=$nuncilumnas;}
				else{$numfin=9;}
				for($xx = 1; $xx <= $numfin; $xx++)
				{
					if($numcontrol<=9){$numx=$xx;}
					else{$numx=$xx+($numcontrol-9);}
					if($numcontrol==$numx){echo"<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";}
					else {echo"<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";}
				}
				echo"			&nbsp;&nbsp;<a>$imagenforward</a>
								&nbsp;<a>$imagensforward</a>
							</td>
						</tr>
					</table>";	
			?>
			<input type="hidden" name="ocules" id="ocules" value="<?php echo @ $_POST['ocules'];?>">
			<input type="hidden" name="actdes" id="actdes" value="<?php echo @ $_POST['actdes'];?>">
			<input type="hidden" name="numtop" id="numtop" value="<?php echo @ $_POST['numtop'];?>" />
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>