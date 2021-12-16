<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=9">
		<title>:: IDEAL 10 - Gesti&oacute;n humana</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function buscactap(e)
			{
				if (document.form2.cuentap.value != "")
				{
					document.form2.bcp.value = '1';
					document.form2.submit();
				}
			}
			function validar(){document.form2.submit();}
			function agregardetalle()
			{
				if(document.getElementById('funcionamiento').value != "-1" )
				{
					document.form2.agregadet.value = 1;
					document.form2.submit();
				}
 				else {despliegamodalm('visible','2','Falta informaciÃ³n para poder agregar detalle');}
			}
			function eliminar(variable)
			{
				document.form2.elimina.value = variable;
				despliegamodalm('visible','4','Esta seguro de eliminar detalle','1');
			}
			function guardar()
			{
				var validacion01=document.getElementById('nombre').value;
				if (document.form2.codigo.value != '' && validacion01.trim() != '')
 				{despliegamodalm('visible','4','Esta seguro de guardar','2')}
 				else{despliegamodalm('visible','2','Faltan datos para completar el registro');}
			}
			function despliegamodal2(_valor)
			{
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if(_valor == "hidden"){document.getElementById('ventana2').src = "";}
				else 
				{document.getElementById('ventana2').src = "scuentasppto-ventana01.php?ti=2";}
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
						case "4":	document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;break;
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
						else{document.getElementById('idswprovision').value = 'S';}
						break;
					case "3":
						if(document.getElementById('idswsalud').value == 'S')
						{document.getElementById('idswsalud').value = 'N';}
						else{document.getElementById('idswsalud').value = 'S';}
						break;
					case "4":	
						if(document.getElementById('idswpension').value == 'S')
						{document.getElementById('idswpension').value = 'N';}
						else{document.getElementById('idswpension').value = 'S';}
						break;
					case "5":	
						if(document.getElementById('idswarl').value == 'S')
						{document.getElementById('idswarl').value = 'N';}
						else{document.getElementById('idswarl').value = 'S';}
						break;
				}
				document.form2.submit();
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("hum");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add.png" title="Nuevo" onClick="location.href='hum-variablesNominaCCPET.php'" class="mgbt"><img src="imagenes/guarda.png" title="Guardar" onClick="guardar();" class="mgbt"><img src="imagenes/busca.png"  title="Buscar" onClick="location.href='hum-buscaVariablesNominaCCPET.php'" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='hum-buscaVariablesNominaCCPET.php'" class="mgbt"></td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
				</IFRAME>
			</div>
		</div>
		<?php
			if($_POST['oculto'] == ""){$_POST['condeta']="0";}
			$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
			$vigencia = $vigusu;
			if(!$_POST['oculto'])
			{
				$fec = date("d/m/Y");
				$_POST['fecha'] = $fec;
				$_POST['tipo'] = 'S';
				$_POST['valoradicion'] = 0;
				$_POST['valorreduccion'] = 0;
				$_POST['valortraslados'] = 0;
				$_POST['valor'] = 0;
				$sqlr = "SELECT MAX(RIGHT(codigo,2)) FROM ccpethumvariables ORDER BY codigo Desc";
				$res = mysqli_query($linkbd,$sqlr);
				$row = mysqli_fetch_row($res);
				$_POST['codigo'] = $row[0]+1;
				if(strlen($_POST['codigo']) == 1){$_POST['codigo'] = '0'.$_POST['codigo'];}
			}
		?>
		<form name="form2" method="post" action="">
			<input type="hidden" name="valfocus" id="valfocus" value="1"/>
			<table class="inicio" align="center" >
				<tr>
					<td class="titulos" colspan="10">.: Agregar variable de pago</td>
					<td style="width:7%"><label class="boton02" onClick="location.href='hum-principal.php'">Cerrar</label></td>
				</tr>
				<tr>
					<td class="tamano01" style="width:3cm;">C&oacute;digo:</td>
					<td style="width:5%;"><input type="text" name="codigo" id="codigo" value="<?php echo $_POST['codigo']?>" maxlength="2" style="width:98%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" class="tamano02" ></td>
					<td class="tamano01" style="width:4cm;">Nombre ingreso:</td>
					<td colspan="7"><input type="text"  name="nombre" id="nombre" value="<?php echo $_POST['nombre']?>" style="width:100%;" onKeyUp="return tabular(event,this)" class="tamano02"/></td>
				</tr>
				<tr>
					<td class="tamano01">Paga salud:</td>
					<td >
						<div class="swsino">
							<input type="checkbox" name="swsalud" class="swsino-checkbox" id="idswsalud" value="<?php echo $_POST[swsalud];?>" <?php if($_POST[swsalud]=='S'){echo "checked";}?> onChange="cambiocheck('3');"/>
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
					<td class="tamano01" style="width:3cm;">Paga parafiscales:</td>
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
					<td></td>
				</tr>
				<tr>
					<td class="tamano01">Funcionamiento: </td>
					<td colspan="3">
						<select name="funcionamiento" id="funcionamiento" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo='2' AND tipo='F' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[0] == $_POST['funcionamiento'])
									{
										echo "<option value='$row[0]' SELECTED>$row[0] - $row[3] - $row[1]</option>";
										$_POST['funcionamientonom']="$row[0] - $row[3] - $row[1]";
									}
									else{echo "<option value='$row[0]'>$row[0] - $row[3] - $row[1]</option>";}
								}
							?>
						</select>
						<input type="hidden" name="funcionamientonom" id="funcionamientonom" value="<?php echo $_POST[funcionamientonom]?>">

					<td class="tamano01">Funcionamiento temporal: </td>
					<td colspan="3">
						<select name="funtemporal" id="funtemporal" onChange="validar();" style="width:100%;" class="tamano02">
							<option value="-1">Seleccione...</option>
							<?php
								$sqlr="SELECT * FROM conceptoscontables WHERE modulo='2' AND tipo='FT' ORDER BY codigo";
								$resp = mysqli_query($linkbd,$sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[0]==$_POST['funtemporal'])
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
						<td class="tamano01">Inversi&oacute;n: </td>
						<td colspan="3">
							<select name="inversion" id="inversion" onChange="validar();" style="width:100%;" class="tamano02">
								<option value="-1">Seleccione...</option>
								<?php
									$sqlr="SELECT * FROM conceptoscontables WHERE modulo='2' AND tipo='IN' ORDER BY codigo";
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
							<input type="hidden" name="inversionnom" id="inversionnom" value="<?php echo $_POST[funtemporalnom]?>">
						</td>	

						<td class="tamano01">Inversi&oacute;n temporal: </td>
						<td colspan="3">
							<select name="invtemporal" id="invtemporal" onChange="validar();" style="width:100%;" class="tamano02">
								<option value="-1">Seleccione...</option>
								<?php
									$sqlr="SELECT * FROM conceptoscontables WHERE modulo='2' AND tipo='IT' ORDER BY codigo";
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
							<input type="hidden" name="invtemporalnom" id="invtemporalnom" value="<?php echo $_POST['funtemporalnom']?>">
						</td>
					<tr>
					</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto"  value="1">
			<?php
				//**** busca cuenta
				if($_POST['bcp']!='')
				{
					$nresul = buscacuentapres($_POST['cuentap'],2);
					if($nresul != '')
					{
						echo"
							<script>
								document.getElementById('bcp').value='';
								document.getElementById('ncuentap').value='$nresul';
								document.getElementById('funcionamiento').focus();
								document.getElementById('funtemporal').focus();
								document.getElementById('inversion').focus();
								document.getElementById('invtemporal').focus();
								
							</script>";
					}
					else
					{
						echo "<script>document.getElementById('valfocus').value='3';despliegamodalm('visible','2','Cuenta incorrecta');</script>";
					}
				}
			?>
					<input type='hidden' name='elimina' id='elimina'> 
					<?php
						if ($_POST[oculto]=='6')
						{ 
							$posi=$_POST[elimina];
							unset($_POST[dccs][$posi]);
							unset($_POST[dcuentas][$posi]);
							unset($_POST[dncuentas][$posi]);
							unset($_POST[dcuentasp][$posi]);
							unset($_POST[dncuentasp][$posi]);
							unset($_POST[funcionamiento][$posi]);
							unset($_POST[funtemporal][$posi]);
							unset($_POST[inversion][$posi]);
							unset($_POST[invtemporal][$posi]);
							unset($_POST[dnconceptos][$posi]);

							$_POST[dccs]= array_values($_POST[dccs]);
							$_POST[dcuentasp]= array_values($_POST[dcuentasp]);
							$_POST[dncuentasp]= array_values($_POST[dncuentasp]);
							$_POST[dcuentas]= array_values($_POST[dcuentas]);
							$_POST[dncuentas]= array_values($_POST[dncuentas]);
							$_POST[funcionamiento]= array_values($_POST[funcionamiento]);
							$_POST[funtemporal]= array_values($_POST[funtemporal]);
							$_POST[inversion] = array_value($_POST[inversion]);
							$_POST[invtemporal] = array_value($_POST[invtemporal]);
							$_POST[dnconceptos]= array_values($_POST[dnconceptos]);
						}
						if ($_POST[agregadet]=='1')
						{
							$cuentacred=0;
							$cuentadeb=0;
							$diferencia=0;
							$_POST[dccs][]=$_POST[cc];
							$_POST[dcuentasp][]=$_POST[cuentap];
							$_POST[dncuentasp][]=$_POST[ncuentap];
							$_POST[dcuentas][]=$_POST[cuenta];
							$_POST[dncuentas][]=$_POST[ncuenta];
							$_POST[funcionamiento][]=$_POST[funcionamiento];
							$_POST[funtemporal][]=$_POST[funtemporal];
							$_POST[inversion][]=$_POST[inversion];
							$_POST[invtemporal][]=$_POST[invtemporal];
							$_POST[dnconceptos][]=$_POST[funcionamientonom];
							
							$_POST[dvalores][]=$_POST[valor];	
							$_POST[agregadet]=0;
							echo"
								<script>
									document.form2.cuentap.value='';
									document.form2.ncuentap.value='';
									document.form2.cuenta.value='';
									document.form2.ncuenta.value='';
									document.form2.cuentap.value='';
									document.form2.cuentap.select();
							</script>";
						}
						$iter='saludo1a';
						$iter2='saludo2';
						$cdtll=count($_POST[dcuentasp]);
						$_POST[condeta]=$cdtll;
						for ($x=0;$x< $cdtll;$x++)
						{
							echo "
							<input type='hidden' name='dccs[]' value='".$_POST[dccs][$x]."'/>
							<input type='hidden' name='dcuentasp[]' value='".$_POST[dcuentasp][$x]."'/>
							<input type='hidden' name='dncuentasp[]' value='".$_POST[dncuentasp][$x]."'/>
							<input type='hidden' name='funcionamiento[]' value='".$_POST[funcionamiento][$x]."'/>
							<input type='hidden' name='dnconceptos[]' value='".$_POST[dnconceptos][$x]."'/>
							<input type='hidden' name='funcionamiento[]' value='".$_POST[funtemporal][$x]."'/>
							<input type='hidden' name='inversion[]' value='".$_POST[inversion][$x]."'/>
							<input type='hideen' name='invtemporal[]' value='".$_POST[invtemporal][$x]."'/>
							<tr class='$iter'>
								<td>".$_POST[dccs][$x]."</td>
								<td>".$_POST[dcuentasp][$x]."</td>
								<td>".$_POST[dncuentasp][$x]."</td>
								<td>".$_POST[funcionamiento][$x]."</td>
								<td>".$_POST[dnconceptos][$x]."</td>
								<td>".$_POST[funtemporal][$x]."</td>
								<td>".$_POST[inversion][$x]."</td>
								<td>".$_POST[invtemporal][$x]."</td>
								<td style='text-align:center;'><img src='imagenes/del.png' onclick='eliminar($x)' class='icomen1'/></td>
							</tr>";
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
						}
					?>
					<tr></tr>
				</table>
			</div>
			<input type="hidden" name="condeta" id="condeta" value="<?php echo $_POST[condeta];?>"/>
			<?php
				$oculto=$_POST['oculto'];
				if($_POST[oculto]=='2')
				{
					if ($_POST[nombre]!="")
					{
						$nr="1";
						if($_POST[swparafiscal]=="" || $_POST[swparafiscal]=="N"){$valswparafiscal='N';}
						else{$valswparafiscal='S';}
						if($_POST[swprovision]=="" || $_POST[swprovision]=="N"){$valswprovision='N';}
						else{$valswprovision='S';}
						if($_POST[swsalud]=="" || $_POST[swsalud]=="N"){$valswsalud='N';}
						else{$valswsalud='S';}
						if($_POST[swpension]=="" || $_POST[swpension]=="N"){$valswpesion='N';}
						else{$valswpesion='S';}
						if($_POST[swarl]=="" || $_POST[swarl]=="N"){$valswarl='N';}
						else{$valswarl='S';}
						$sqlr="INSERT INTO ccpethumvariables (codigo,nombre,pparafiscal,estado,provision,psalud,ppension,parl,funcionamiento,funtemporal, inversion, invtemporal) VALUES ('$_POST[codigo]','".iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$_POST[nombre])."','$valswparafiscal' ,'S','$valswprovision','$valswsalud','$valswpesion','$valswarl','$_POST[funcionamiento]','$_POST[funtemporal]','$_POST[inversion]', '$_POST[invtemporal]')";
						 if (!mysql_query($sqlr,$linkbd))
						{
							
						}
					}
					
				}
			?> 
			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"> 
					</IFRAME>
				</div>
			</div>
		</form>
	</body>
</html>
