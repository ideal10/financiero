<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require"comun.inc";
	require"funciones.inc";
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
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=9">
		<title>:: SPID - Gestion Humana</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function validar()
			{
				document.getElementById('oculto').value = '7';
				document.form2.submit();
			}
			function buscactap(e)
			{
				if (document.form2.cuentap.value != "")
				{
					document.form2.bcp.value = '1';
					document.getElementById('oculto').value = '7';
					document.form2.submit();
				}
			}
			function agregardetalle()
			{
				if(document.getElementById('funcionamiento').value != "-1" )
				{
					document.getElementById('oculto').value = '7';
					document.form2.agregadet.value = 1;
					document.form2.submit();
				}
				else {despliegamodalm('visible','2','Falta información para poder Agregar Detalle');}
			}
			function eliminar(variable)
			{
				document.form2.elimina.value = variable;
				despliegamodalm('visible','4','Esta Seguro de Eliminar Detalle','1');
			}
			function guardar()
			{
				var validacion01 = document.getElementById('nombre').value;
				if (document.form2.codigo.value != '' && validacion01.trim() != '')
 				{despliegamodalm('visible','4','Esta Seguro de Guardar','2')}
 				else {despliegamodalm('visible','2','Faltan datos para completar el registro');}
 			}
			function despliegamodal2(_valor)
			{
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if(_valor == "hidden"){document.getElementById('ventana2').src = "";}
				else {document.getElementById('ventana2').src = "scuentasppto-ventana01.php?ti=2";}
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility = _valor;
				if(_valor == "hidden")
				{
					document.getElementById('ventanam').src = "";
					if (document.getElementById('valfocus').value != "0")
					{
						document.getElementById('valfocus').value = '0';
						document.getElementById('cuentap').focus();
						document.getElementById('cuentap').select();
					}
				}
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;break;
						case "2":	document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;break;
						case "3":	document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;break;
						case "4":	document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta; break;
					}
				}
			}
			function funcionmensaje(){document.location.href = "";}
			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":	document.getElementById('oculto').value = "6";
								document.form2.submit();break;
					case "2":	document.form2.oculto.value=2;
								document.form2.submit();break;
				}
			}
			function cambiocheck(id)
			{
				switch(id)
				{
					case "1":
						if(document.getElementById('idswparafiscal').value == 'S')
						{document.getElementById('idswparafiscal').value = 'N';}
						else {document.getElementById('idswparafiscal').value = 'S';}
						break;
					case "2":
						if(document.getElementById('idswprovision').value == 'S')
						{document.getElementById('idswprovision').value = 'N';}
						else {document.getElementById('idswprovision').value = 'S';}
						break;
					case "3":
						if(document.getElementById('idswsalud').value == 'S')
						{document.getElementById('idswsalud').value = 'N';}
						else {document.getElementById('idswsalud').value = 'S';}
						break;
					case "4":
						if(document.getElementById('idswpension').value == 'S')
						{document.getElementById('idswpension').value = 'N';}
						else {document.getElementById('idswpension').value = 'S';}
						break;
					case "5":
						if(document.getElementById('idswarl').value == 'S')
						{document.getElementById('idswarl').value = 'N';}
						else {document.getElementById('idswarl').value = 'S';}
						break;
				}
				document.form2.submit();
			}
			function adelante(scrtop, numpag, limreg, filtro, next)
			{
				var maximo = document.getElementById('maximo').value;
				var actual = document.getElementById('codigo').value;
				if(parseFloat(maximo)>parseFloat(actual))
				{
					
					location.href = "hum-editaVariablesNominaCCPET.php?idr=" + next + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" +limreg+ "&filtro=" +filtro;
				}
			}
			function atrasc(scrtop, numpag, limreg, filtro, prev)
			{
				var minimo = document.getElementById('minimo').value;
				var actual = document.getElementById('codigo').value;
				if(parseFloat(minimo)<parseFloat(actual))
				{
					
					location.href = "hum-editaVariablesNominaCCPET.php?idr=" + prev + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
				}
			}
			function iratras(scrtop, numpag, limreg, filtro)
			{
				var idcta = document.getElementById('codigo').value;
				location.href = "hum-buscaVariablesNominaCCPET.php?idcta=" + idcta + "&scrtop=" + scrtop + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag = $_GET['numpag'];
			$limreg = $_GET['limreg'];
			$scrtop = 26 * $totreg;
		?>
		<table>
			<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("hum");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add.png" title="Nuevo" onClick="location.href='hum-variablesNominaCCPET.php'" class="mgbt"><img src="imagenes/guarda.png" title="Guardar" onClick="guardar();" class="mgbt"><img src="imagenes/busca.png"  title="Buscar" onClick="location.href='hum-buscaVariablesNominaCCPET.php'" class="mgbt"><img src="imagenes/nv.png" title="nueva ventana" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="mgbt"></td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<input type="hidden" name="valfocus" id="valfocus" value="1"/>
			<?php
				$vigencia = date('Y');
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				$vigencia = $vigusu;
				if ($_GET['idr'] != ""){echo "<script>document.getElementById('codrec').value = ".$_GET['idr'].";</script>";}
				$sqlr = "SELECT MIN(codigo), MAX(codigo) from ccpethumvariables ORDER BY codigo";
				$res = mysqli_query($linkbd,$sqlr);
				$r = mysqli_fetch_row($res);
				$_POST['minimo'] = $r[0];
				$_POST['maximo']= $r[1];
				$sqln = "SELECT codigo FROM ccpethumvariables WHERE codigo > '".$_GET['idr']."' ORDER BY codigo ASC LIMIT 1";//Siguiente
				$resn = mysqli_query($linkbd,$sqln);
				$row = mysqli_fetch_row($resn);
				$next = "'$row[0]'";
				$sqlp = "SELECT codigo FROM ccpethumvariables WHERE codigo < '".$_GET['idr']."' ORDER BY codigo DESC LIMIT 1";//Anterior
				$resp = mysqli_query($linkbd,$sqlp);
				$row = mysqli_fetch_row($resp);
				$prev = "'$row[0]'";
				if($_POST['oculto'] == "")
				{
					if ($_POST['codrec'] != "" || $_GET['idr'] != "")
					{
						if($_POST['codrec'] != ""){$sqlr = "select * from ccpethumvariables where codigo = '".$_POST['codrec']."'";}
						else{$sqlr = "select * from ccpethumvariables where codigo ='".$_GET['idr']."'";}
					}
					else{$sqlr = "select * from ccpethumvariables ORDER BY codigo DESC";}
					$res = mysqli_query($linkbd,$sqlr); 
					$row = mysqli_fetch_row($res);
					$_POST['codigo'] = $row[0];
				}
				if(($_POST['oculto'] != "2") && ($_POST['oculto'] != "6") && ($_POST['oculto'] != "7") && ($_POST['oculto'] != "1"))
				{
					$chkp = "";
					$sqlr = "SELECT * FROM ccpethumvariables WHERE codigo = '".$_POST['codigo']."'";
					$resp = mysqli_query($linkbd,$sqlr);
					while ($row = mysqli_fetch_row($resp))
					{
						$_POST['codigo'] = $row[0];
						$_POST['nombre'] = $row[1];
						$_POST['swparafiscal'] = $row[2];
						$_POST['swprovision'] = $row[4];
						$_POST['swsalud'] = $row[5];
						$_POST['swpension'] = $row[6];
						$_POST['swarl'] = $row[7];
						$_POST['funcionamiento'] = $row[8];
						$_POST['funtemporal'] = $row[9];
						$_POST['inversion'] = $row[10];
						$_POST['invtemporal'] = $row[11];
						$_POST['gastoscomer'] = $row[12];
						$_POST['gastoscomertem'] = $row[13];
					}
				}
			?>
			<table class="inicio ancho" align="center" >
				<tr>
					<td class="titulos" colspan="10">.: Agregar Variable de Pago</td>
					<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:3cm;">Codigo:</td>
					<td style="width:10%;">
						<img src="imagenes/back.png" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro, $prev"; ?>)" class="icobut" title="Anterior"/>
						&nbsp;<input type="text" name="codigo" id="codigo" class="tamano02" value="<?php echo $_POST['codigo']?>" maxlength="2" style="width:35%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  readonly>&nbsp;<img src="imagenes/next.png" onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro, $next" ?>);" class="icobut" title="Sigiente"/> 
						<input type="hidden" value="<?php echo $_POST['codrec']?>" name="codrec" id="codrec">
					</td>
					<td class="tamano01" style="width:3cm;">Nombre Ingreso:</td>
					<td colspan="7"><input type="text" class="tamano02" name="nombre" id="nombre" value="<?php echo $_POST['nombre']?>" style="width:100%;" onKeyUp="return tabular(event,this)"></td>
				</tr>
				<tr>
					<td class="tamano01">Paga Salud:</td>
					<td >
						<div class="swsino">
							<input type="checkbox" name="swsalud" class="swsino-checkbox" id="idswsalud" value="<?php echo $_POST['swsalud'];?>" <?php if($_POST['swsalud'] == 'S'){echo "checked";}?> onChange="cambiocheck('3');"/>
							<label class="swsino-label" for="idswsalud">
								<span class="swsino-inner"></span>
								<span class="swsino-switch"></span>
							</label>
						</div>
					</td>
					<td class="tamano01">Paga Pensi&oacute;n:</td>
					<td style="width:10%;">
						<div class="swsino">
							<input type="checkbox" name="swpension" class="swsino-checkbox" id="idswpension" value="<?php echo $_POST['swpension'];?>" <?php if($_POST['swpension'] == 'S'){echo "checked";}?> onChange="cambiocheck('4');"/>
							<label class="swsino-label" for="idswpension">
								<span class="swsino-inner"></span>
								<span class="swsino-switch"></span>
							</label>
						</div>
					</td>
					<td class="tamano01" style="width:3cm;">Paga ARL:</td>
					<td style="width:10%;">
						<div class="swsino">
							<input type="checkbox" name="swarl" class="swsino-checkbox" id="idswarl" value="<?php echo $_POST['swarl'];?>" <?php if($_POST['swarl'] == 'S'){echo "checked";}?> onChange="cambiocheck('5');"/>
							<label class="swsino-label" for="idswarl">
								<span class="swsino-inner"></span>
								<span class="swsino-switch"></span>
							</label>
						</div>
					</td>
					<td class="tamano01" style="width:3cm;">Paga Parafiscales:</td>
					<td style="width:10%;">
						<div class="swsino">
							<input type="checkbox" name="swparafiscal" class="swsino-checkbox" id="idswparafiscal" value="<?php echo $_POST['swparafiscal'];?>" <?php if($_POST['swparafiscal'] == 'S'){echo "checked";}?> onChange="cambiocheck('1');"/>
							<label class="swsino-label" for="idswparafiscal">
								<span class="swsino-inner"></span>
								<span class="swsino-switch"></span>
							</label>
						</div>
					</td>
					<td class="tamano01" style="width:3cm;">Provisiona:</td>
					<td style="width:10%;">
						<div class="swsino">
							<input type="checkbox" name="swprovision" class="swsino-checkbox" id="idswprovision" value="<?php echo $_POST['swprovision'];?>" <?php if($_POST['swprovision'] == 'S'){echo "checked";}?> onChange="cambiocheck('2');"/>
							<label class="swsino-label" for="idswprovision">
								<span class="swsino-inner"></span>
								<span class="swsino-switch"></span>
							</label>
						</div>
					</td>
				</tr>
				<tr>
					<td class="tamano01" >Funcionamiento: </td>
					<td colspan="3"  valign="middle">
						<select name="funcionamiento" id="funcionamiento" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo = '2' AND tipo = 'F' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[0] == $_POST['funcionamiento'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['funcionamientonom'] = "$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="funcionamientonom" id="funcionamientonom" value="<?php echo $_POST['funcionamientonom']?>">
					</td>
					<td class="tamano01" >Funcionamiento Temporal: </td>
					<td colspan="3"  valign="middle">
						<select name="funtemporal" id="funtemporal" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr = "SELECT * FROM conceptoscontables WHERE modulo = '2' AND tipo = 'FT' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[0] == $_POST['funtemporal'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['funtemporalnom'] = "$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="funtemporalnom" id="funtemporalnom" value="<?php echo $_POST['funtemporalnom']?>">
					</td>
				</tr>
				<tr>
					<td class="tamano01" >Inversi&oacute;n: </td>
					<td colspan="3"  valign="middle">
						<select name="inversion" id="inversion" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo = '2' AND tipo = 'IN' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp)) 
								{
									if($row[0] == $_POST['inversion'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['inversionnom'] = "$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="inversionnom" id="inversionnom" value="<?php echo $_POST['inversionnom']?>">
					</td>
					<td class="tamano01" >Inversi&oacute;n Temporal: </td>
					<td colspan="3"  valign="middle">
						<select name="invtemporal" id="invtemporal" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo = '2' AND tipo = 'IT' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp)) 
								{
									if($row[0] == $_POST['invtemporal'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['invtemporalnom'] = "$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="invtemporalnom" id="invtemporalnom" value="<?php echo $_POST['invtemporalnom']?>">
					</td>
				</tr>
				<tr>
					<td class="tamano01">Gastos Comercialización: </td>
					<td colspan="3">
						<select name="gastoscomer" id="gastoscomer" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo = '2' AND tipo = 'CP' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[0] == $_POST['gastoscomer'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['gastoscomernom'] = "$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="gastoscomernom" id="gastoscomernom" value="<?php echo $_POST['gastoscomernom']?>">
					</td>
					<td class="tamano01">Temporal Gastos Comercialización: </td>
					<td colspan="3">
						<select name="gastoscomertem" id="gastoscomertem" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo = '2' AND tipo = 'CT' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[0] == $_POST['gastoscomertem'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['gastoscomertemnom'] = "$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="gastoscomertemnom" id="gastoscomertemnom" value="<?php echo $_POST['gastoscomertemnom']?>">
					</td>
				</tr>
			</table>
			<input type="hidden" name="maximo" id="maximo" value="<?php echo $_POST['maximo']?>"/>
			<input type="hidden" name="minimo" id="minimo" value="<?php echo $_POST['minimo']?>"/>
			<input type="hidden" name="oculto" id="oculto"  value="1">
			<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST['condeta'];?>"/>
			<?php
				if($_POST['oculto'] == '2')
				{
					$_POST['oculto'] = '1';
					if ($_POST['nombre'] != "")
					{
						$nr = "1";
						if($_POST['swparafiscal'] == "" || $_POST['swparafiscal'] == "N"){$valswparafiscal = 'N';}
						else{$valswparafiscal = 'S';}
						if($_POST['swprovision'] == "" || $_POST['swprovision'] == "N"){$valswprovision = 'N';}
						else{$valswprovision = 'S';}
						if($_POST['swsalud'] == "" || $_POST['swsalud'] == "N"){$valswsalud = 'N';}
						else{$valswsalud = 'S';}
						if($_POST['swpension'] == "" || $_POST['swpension'] == "N"){$valswpesion = 'N';}
						else{$valswpesion = 'S';}
						if($_POST['swarl'] == "" || $_POST['swarl'] == "N"){$valswarl = 'N';}
						else{$valswarl = 'S';}
						$sqlr="UPDATE ccpethumvariables SET nombre = '".$_POST['nombre']."', pparafiscal = '$valswparafiscal', estado = 'S', provision = '$valswprovision', psalud = '$valswsalud', ppension = '$valswpesion', parl = '$valswarl', funcionamiento = '".$_POST['funcionamiento']."', funtemporal = '".$_POST['funtemporal']."', inversion = '".$_POST['inversion']."', invtemporal = '".$_POST['invtemporal']."', gastoscomerc = '".$_POST['gastoscomer']."', gastoscomerctemporal = '".$_POST['gastoscomertem']."' WHERE codigo = '".$_POST['codigo']."'";
						if (!mysqli_query($linkbd,$sqlr))
						{
							echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD ccpethumvariables, No se pudo ejecutar la petición');</script>";
						}
					}
					else {echo "<script>despliegamodalm('visible','2','Falta informacion para Crear la Variable');</script>";}
				}
			?>
			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
				</div>
			</div>
		</form>
	</body>
</html>