<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8"); 
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	$scroll=$_GET['scrtop'];
	$totreg=$_GET['totreg'];
	$idcta=$_GET['idcta'];
	$altura=$_GET['altura'];
	$filtro="'".$_GET['filtro']."'";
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
		<link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<script type="text/javascript" src="css/programas.js"></script>

		<script>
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
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;
					}
				}
			}

			function funcionmensaje(){}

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
				var servicio = document.getElementById('codser').value;
				var estrato = document.getElementById('id_estrato').value;
				
				if (codigo.trim()!='' && servicio.trim() && estrato != '-1') 
				{
					despliegamodalm('visible','4','Esta Seguro de modificar la tarifa de consumo con lectura','1');
				}
				else 
				{
					despliegamodalm('visible','2','Falta informaci&oacute;n para modificar la tarifa de consumo con lectura');
				}
			}
			function cambiocheck()
			{
				if(document.getElementById('myonoffswitch').value=='S')
				{
					document.getElementById('myonoffswitch').value='N';
				}
				else
				{
					document.getElementById('myonoffswitch').value='S';
				}

				document.form2.submit();
			}

			function despliegamodal2(_valor,_num)
			{
				document.getElementById("bgventanamodal2").style.visibility=_valor;

				if(_valor=="hidden")
				{
					document.getElementById('ventana2').src="";
				}
				else
				{
					if(_num == 'servicios')
					{
						document.getElementById('ventana2').src="serv-servicios_ventana01.php?idserv=codser&nomserv=nomser";
					}
					if(_num == 'estrato')
					{
						document.getElementById('ventana2').src="serv-ventanaEstratos.php";
					}
				}
			}

			function buscaservicio()
			{
				document.form2.bser.value='1';
				document.form2.submit();
			}

			function iratras(scrtop, numpag, limreg, filtro)
			{
				var idcta=document.getElementById('codban').value;

				location.href="serv-tarifasbuscar.php?idcta="+idcta+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+ "&filtro="+filtro;
			}

			function adelante(scrtop, numpag, limreg, filtro)
			{
				var maximo=document.getElementById('maximo').value;
				var actual=document.getElementById('codban').value;

				actual=parseFloat(actual)+1;

				if(actual<=parseFloat(maximo))
				{
					if(actual<10)
					{
						actual="0"+actual;
					}

					location.href="serv-tarifaseditar.php?idban=" +actual+ "&scrtop=" +scrtop+ "&numpag=" +numpag+ "&limreg=" +limreg+ "&filtro=" +filtro;
				}
			}

			function atrasc(scrtop, numpag, limreg, filtro, prev)
			{
				var minimo=document.getElementById('minimo').value;
				var actual=document.getElementById('codban').value;
				actual=parseFloat(actual)-1;
				if(actual>=parseFloat(minimo))
				{
					if(actual<10){actual="0"+actual;}
					location.href="serv-tarifaseditar.php?idban=" +actual+ "&scrtop=" +scrtop+ "&numpag=" +numpag+ "&limreg=" +limreg+ "&filtro=" +filtro;
				}
			}
		</script>

		<?php titlepag();?>

	</head>

	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>

		<?php
			$numpag = @$_GET['numpag'];
			$limreg = @$_GET['limreg'];
			$scrtop = 26*$totreg;
		?>

		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>

			<tr><?php menu_desplegable("serv");?></tr>

			<tr>
				<td colspan="3" class="cinta">
					<a href="serv-tarifas.php" class="mgbt"><img src="imagenes/add.png"/></a>

					<a onclick="guardar()" class="mgbt"><img src="imagenes/guarda.png" title="Guardar"/></a>

					<a href="serv-tarifasbuscar.php" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>

					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>

					<a onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>

					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>

					<a onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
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
				if(@$_POST['oculto'] == "")
				{
					$sqlr = "SELECT MIN(id), MAX(id) FROM srvtarifas";
					$res = mysqli_query($linkbd,$sqlr);
					$r = mysqli_fetch_row($res);

					$_POST['minimo'] = $r[0];
					$_POST['maximo'] = $r[1];

					$sqlr = "SELECT * FROM srvtarifas WHERE id='".$_GET['idban']."' ";
					$resp = mysqli_query($linkbd,$sqlr);
					$row = mysqli_fetch_row($resp);

					$_POST['codban']        = $row[0];
					$_POST['codser'] 	    = $row[1];
					$_POST['id_estrato']    = $row[2];
					$_POST['nombreEstrato'] = buscaEstratoConClase($row[2]);
					$_POST['medini'] 	    = $row[3];
					$_POST['medfin'] 	    = $row[4];
					$_POST['valuni'] 	    = $row[5];
					$_POST['onoffswitch']   = $row[7];
					$_POST['concecont']     = $row[9];
					$_POST['cc'] 		    = $row[10];

					$sqlServ = "SELECT nombre, unidad_medida FROM srvservicios WHERE id='$row[1]' ORDER BY id";
					$resServ = mysqli_query($linkbd,$sqlServ);
					$rowServ =mysqli_fetch_row($resServ);

					$_POST['nomser']=$rowServ[0];
					$_POST['unidadMedida'] = $rowServ[1];

					
					$_POST['subsidio'] = $row[11];
					$_POST['contribucion'] = $row[12];
					
				}

				if(@$_POST['bser']=='1')
				{
					$sqlr="SELECT nombre, unidad_medida FROM srvservicios WHERE id='".$_POST['codser']."' ORDER BY id";
					$resp = mysqli_query($linkbd,$sqlr);
					$row =mysqli_fetch_row($resp);

					if($row[0]!='')
					{
						$_POST['nomser'] = $row[0];
						$_POST['unidadMedida'] = $row[1];
					}
					else 
					{
						$_POST['nomser']="";
					}
				}
			?>

			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="10">.: Editar Tarifa</td>

					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>

				<tr>
					<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>

					<td style="width:15%; text-align:center;">
						<a onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="icobut" title="Anterior"><img src="imagenes/back.png"/></a>

						<input type="text" name="codban" id="codban" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['codban'];?>" style="width:60%;height:30px;text-align:center" readonly/>

						<a onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro" ?>);" class="icobut" title="Sigiente"><img src="imagenes/next.png"/></a>
					</td>

					<td class="tamano01" style="width:3cm;">Servicio:</td>
					<td style="width:15%;">
						<input type="text" name="nomser" id="nomser" onKeyUp="return tabular(event,this)" value="<?php echo @$_POST['nomser'];?>" onChange="buscaservicio();" style="width:100%;" onDblClick="despliegamodal2('visible');" class="colordobleclik" autocomplete="off" readonly/>

						<input type="hidden" name="codser" id="codser" value="<?php echo @ $_POST['codser'];?>" style="width:100%;height:30px;text-transform:uppercase" readonly/>

						<input type="hidden" name="unidadMedida" id="unidadMedida" value="<?php echo @$_POST['unidadMedida']; ?>">
					</td>

					<td class="tamano01">Estrato:</td>

					<td>
						<input type="text" name="nombreEstrato" id="nombreEstrato" value="<?php echo $_POST['nombreEstrato'] ?>" class="colordobleclik" style="height: 30px; width: 98%; text-align:center" ondblclick="despliegamodal2('visible', 'estrato')" readonly>

						<input type="hidden" name="id_estrato" id="id_estrato" value="<?php echo $_POST['id_estrato'] ?>" style="height: 30px; width:100%;" readonly>
					</td>
				</tr>

				<input type="hidden" name="bser" id="bser" value="0"/>
				
                <tr>
                	<td class="tamano01" style="width:3cm;">Medici&oacute;n Inicial:</td>

					<td style="width:15%;">
						<input type="text" name="medini" id="medini" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['medini'];?>" style="width:100%;height:30px;" onKeyPress="javascript:return solonumeros(event)"/>
					</td>

					<td class="tamano01" style="width:3cm;">Medici&oacute;n Final:</td>

					<td style="width:15%;">
						<input type="text" name="medfin" id="medfin" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['medfin'];?>" style="width:100%;height:30px;" onKeyPress="javascript:return solonumeros(event)"/>
					</td>

					
                </tr>
                
                <tr>
					<td class="tamano01" style="width:3cm;">Valor unidad:</td>
					<td style="width:15%;">
						<input type="text" name="valuni" id="valuni" onKeyUp="return tabular(event,this)" value="<?php echo @ $_POST['valuni'];?>" style="width:100%;height:30px;" onKeyPress="javascript:return solonumeros(event)"/>
					</td>	

					<td class="tamano01" style="width: 3cm;">Subsidio:</td>
					<td style="width: 15%;">
						<input type="number" name="subsidio" id="subsidio" value="<?php echo @$_POST['subsidio'] ?>" style="width: 100%; text-align:center; height:30px;" onchange="deshabilitarinput('1')">
					</td>
					
					<td class="tamano01" style="width: 3cm;">Contribución</td>
					<td style="width: 15%;">
						<input type="number" name="contribucion" id="contribucion" value="<?php echo $_POST['contribucion'] ?>" style="width: 98%; text-align:center; height:30px;" onchange="deshabilitarinput('2')">
					</td>
					
				</tr>

				<tr>
					<td class="tamano01" style="width:3cm;">Concepto Contable:</td>

					<td>
						<select name="concecont" id="concecont" style="width:100%;" >
							<option value="-1">:: Seleccione Concepto ::</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo='10' AND tipo='CL' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($resp))
								{
									if(@$_POST['concecont']==$row[0])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
									}
									else
									{
										echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";
									}
								}
							?>
						</select>
					</td>

					<td class="tamano01" style="width:3cm;">Centro Costo:</td>

					<td>
						<select name="cc" id="cc">
							<option value="-1">:: Seleccione Cento Costo ::</option>
							<?php
								$sqlCentroCosto = "SELECT * FROM centrocosto WHERE estado = 'S' AND entidad = 'S' ORDER BY id_cc";
								$resCentroCosto = mysqli_query($linkbd,$sqlCentroCosto);
								while ($rowCentroCosto = mysqli_fetch_row($resCentroCosto))
								{
									if(@ $_POST['cc'] == $rowCentroCosto[0])
									{
										echo "<option value='$rowCentroCosto[0]' SELECTED>$rowCentroCosto[0] - $rowCentroCosto[1]</option>";
									}
									else{echo "<option value='$rowCentroCosto[0]'>$rowCentroCosto[0] - $rowCentroCosto[1]</option>";}
								}
							?>
						</select>
					</td>

                    <td class="tamano01">Estado:</td>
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
				if(@$_POST['oculto'] == "2")
				{
					if (@$_POST['onoffswitch']!='S')
					{
						$valest='N';
					}
					else 
					{
						$valest='S';
					}

					$sqlr = "UPDATE srvtarifas SET id_servicio = '$_POST[codser]', id_estrato = '$_POST[id_estrato]', rango_inicial	= '$_POST[medini]', rango_final = '$_POST[medfin]', costo_unidad = '$_POST[valuni]', estado = '$valest', concepto_contable = '$_POST[concecont]', centro_costo = '$_POST[cc]', subsidio = '$_POST[subsidio]', contribucion = '$_POST[contribucion]' WHERE id = '$_POST[codban]' ";
                                        
					if (!mysqli_query($linkbd,$sqlr))
					{
						echo"<script>despliegamodalm('visible','2','No se pudo ejecutar la peticion');</script>";
					}
					else 
					{
						echo "<script>despliegamodalm('visible','3','Se ha almacenado con Exito');</script>";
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
