<?php //V 1000 12/12/16 ?> 
<?php
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	session_start();
	$linkbd=conectar_bd();	
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
	<title>:: SPID - Tesoreria</title>
	<link href="css/css2.css" rel="stylesheet" type="text/css" />
	<link href="css/css3.css" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>
	<script type="text/javascript" src="css/programas.js"></script>
	<script type="text/javascript" src="css/calendario.js"></script>
	<script>
		//************* ver reporte ************
		//***************************************
		function verep(idfac)
		{
		  document.form1.oculto.value=idfac;
		  document.form1.submit();
		}
	
		//************* genera reporte ************
		//***************************************
		function genrep(idfac)
		{
		  document.form2.oculto.value=idfac;
		  document.form2.submit();
		}
	
		function buscacta(e)
		{
			if (document.form2.cuenta.value!="")
			{
				document.form2.bc.value='1';
				document.form2.submit();
			}
		}
	</script>
	<script language="JavaScript1.2">
		function validar()
		{
			document.form2.oculto.value='3';
			document.form2.submit();
		}
	
		function buscater(e)
		{
			if (document.form2.tercero.value!="")
			{
			 document.form2.bt.value='1';
			 document.form2.submit();
			 }
		}
	
		function agregardetalle()
		{
			if(document.form2.codingreso.value!="" &&  document.form2.valor.value>0  )
			{ 
				document.form2.agregadet.value=1;
				//			document.form2.chacuerdo.value=2;
				document.form2.submit();
			}
			else {
			 	alert("Falta informacion para poder Agregar");
			}
		}
	
		function eliminar(variable)
		{
			if (confirm("Esta Seguro de Eliminar"))
			{
				document.form2.elimina.value=variable;
				//eli=document.getElementById(elimina);
				vvend=document.getElementById('elimina');
				//eli.value=elimina;
				vvend.value=variable;
				document.form2.submit();
			}
		}
	
		//************* genera reporte ************
		//***************************************
		function guardar()
		{
			var fechabloqueo=document.form2.fechabloq.value;
			var fechadocumento=document.form2.fecha.value;
			var nuevaFecha=fechadocumento.split("/");
			var fechaCompara=nuevaFecha[2]+"-"+nuevaFecha[1]+"-"+nuevaFecha[0];
			
			if((Date.parse(fechabloqueo)) > (Date.parse(fechaCompara))){
				despliegamodalm('visible','2','Fecha de documento menor que fecha de bloqueo');
			}else{
				if(document.form2.tipomovimiento.value=='201'){
					var validacion01=document.form2.idcomp.value;
					if(validacion01.trim()!='' && document.form2.fecha.value!='')
					{
						if (document.getElementById('nbanco').value!='')
						{despliegamodalm('visible','4','Esta Seguro de Guardar','1');}
						else {despliegamodalm('visible','2','Falta informacion para Crear la Cuenta');}
						
					}
					else {despliegamodalm('visible','2','Falta informacion para Crear la Cuenta');}
						
				}else{
					despliegamodalm('visible','4','Esta Seguro de Guardar','1');
				}
			}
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
					case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
				}
			}
		}
		function respuestaconsulta(pregunta)
		{
			switch(pregunta)
			{
				case "1":	document.getElementById('oculto').value="2";
							document.form2.submit();break;
				case "2":	document.getElementById('tipoelimina').value="1";
							document.form2.submit();break;
				case "3":	document.getElementById('tipoelimina').value="2";
							document.form2.submit();break;
			}
		}
		function funcionmensaje()
		{
			if(document.form2.tipomovimiento.value=='201')
			{
				var codig=document.form2.idcomp.value;
				document.location.href = "teso-editasinidentificar.php?idrecaudo="+codig;
			}
			else
			{
				var codig=document.form2.numIngreso.value;
				document.location.href = "teso-editasinidentificar.php?idrecaudo="+codig;
			}
				
		}
		function pdf()
		{
			document.form2.action="teso-pdfsinidentificar.php";
			document.form2.target="_BLANK";
			document.form2.submit(); 
			document.form2.action="";
			document.form2.target="";
		}
	
		function buscater(e)
		{
			if (document.form2.tercero.value!="")
			{
			 	document.form2.bt.value='1';
			 	document.form2.submit();
			}
		}
	
		function buscaing(e)
		{
			if (document.form2.codingreso.value!="")
			{
			 	document.form2.bin.value='1';
			 	document.form2.submit();
			}
		}
		function despliegamodal2(_valor,_num)
		{
			document.getElementById("bgventanamodal2").style.visibility=_valor;
			if(_valor=="hidden"){document.getElementById('ventana2').src="";}
			else 
			{
				switch(_num)
				{
					case '1':	document.getElementById('ventana2').src="cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
					break;
					case '2':	document.getElementById('ventana2').src="reversar-ingreso.php";
					break;
				}
				
			}
		}
	</script>
	
	<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
	<span id="todastablas2"></span>
	<table>
		<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
		<tr><?php menu_desplegable("teso");?></tr>
		<tr>
	  		<td colspan="3" class="cinta">
		  		<a href="teso-sinidentificar.php" class="mgbt"><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a>
				<a href="#" onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png"  alt="Guardar" /></a>
				<a href="teso-buscasinidentificar.php" class="mgbt"> <img src="imagenes/busca.png"  alt="Buscar" /></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
				<a href="#" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" alt="nueva ventana"></a>
				<a href="#" <?php if($_POST[oculto]==2) { ?> onClick="pdf()"  <?php } ?> class="mgbt"> <img src="imagenes/print.png"  alt="Buscar" /></a>
			</td>
		</tr>		  
	</table>
	
			<tr>
				<td colspan="3" class="tablaprin" align="center"> 
					<?php
						$linkbd=conectar_bd();
						$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
						$vigencia=$vigusu;
						$_POST[vigencia]=$vigencia;
						$sqlr="select valor_inicial,descripcion_valor from dominios where nombre_dominio='INGRESOS_IDENTIFICAR'";
						$res=mysql_query($sqlr,$linkbd);
						while ($row =mysql_fetch_row($res)) 
						{
						 $_POST[codingreso]=$row[0];
						 $_POST[ningreso]=$row[1];
						}
					?>	
					<?php
						if($_POST[oculto]=='3')
						{
							unset($_POST[dcoding]);	
							unset($_POST[dncoding]);			 
							unset($_POST[dvalores]);
							unset($_POST[concepto]);
							unset($_POST[totalc]);
							$sqlr="select max(id_recaudo) from tesosinidentificar";
							$res=mysql_query($sqlr,$linkbd);
							$consec=0;
							while($r=mysql_fetch_row($res))
							{
								$consec=$r[0];	  
							}
							$consec+=1;
							$_POST[idcomp]=$consec;	
						 	$fec=date("d/m/Y");
							$_POST[fecha]=$fec; 		 		  			 
							$_POST[valor]=0;		 
						}
						if(!$_POST[oculto])
						{
							$check1="checked";
							$_POST[tipomovimiento]='201';
							$fec=date("d/m/Y");
							$_POST[vigencia]=$vigencia;

							/*$sqlr="select max(numerotipo) from comprobante_cab where tipo_comp='2' and EXTRACT(YEAR FROM fecha)=".$_SESSION["vigencia"];
							$res=mysql_query($sqlr,$linkbd);
							$consec=0;
							while($r=mysql_fetch_row($res))
							{
							  $consec=$r[0];	  
							}
							$consec+=1;*/
							$sqlr="select max(id_recaudo) from tesosinidentificar";
							$res=mysql_query($sqlr,$linkbd);
							$consec=0;
							while($r=mysql_fetch_row($res))
							{
								$consec=$r[0];	  
							}
							$consec+=1;
							$_POST[idcomp]=$consec;	
						 	$fec=date("d/m/Y");
							$_POST[fecha]=$fec; 		 		  			 
							$_POST[valor]=0;		 
						}
						switch($_POST[tabgroup1])
						{
							case 1:
								$check1='checked';
							break;
							case 2:
								$check2='checked';
							break;
							case 3:
								$check3='checked';
						}
					?>
					<div id="bgventanamodalm" class="bgventanamodalm">
						<div id="ventanamodalm" class="ventanamodalm">
							<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
							</IFRAME>
						</div>
					</div>
	 				<form name="form2" method="post" action=""> 
						
						<?php
							$sqlr="Select dominios.valor_final from usuarios,dominios where usuarios.cc_usu=$sesion and dominios.NOMBRE_DOMINIO='PERMISO_MODIFICA_DOC' and dominios.valor_inicial=usuarios.cc_usu ";
							$resp = mysql_query($sqlr,$linkbd);
							$fechaBloqueo=mysql_fetch_row($resp);
							echo "<input type='hidden' name='fechabloq' id='fechabloq' value='$fechaBloqueo[0]' />";
						 	//***** busca tercero
							if($_POST[bt]=='1')
							{
								$nresul=buscatercero($_POST[tercero]);
								if($nresul!='')
								{
									$_POST[ntercero]=$nresul;
						  		}
								else
								{
									//$_POST[ntercero]="";
									$_POST[bt]="";
									?>
									<script>
										//alert("Tercero Incorrecto o no Existe"); 
										despliegamodalm('visible','2','Tercero Incorrecto o no Existe');
										document.form2.tercero.focus();	
										document.getElementById('tercero').focus()
									</script>

									<?php
								}
							}
							//******** busca ingreso *****
							//***** busca tercero
							if($_POST[bin]=='1')
							{
								$nresul=buscaingreso($_POST[codingreso]);
								if($nresul!='')
								{
									$_POST[ningreso]=$nresul;
						  		}
								else
								{
									$_POST[ningreso]="";
								}
							}
									 
						?>
	 					<table class="inicio">
							<tr>
								<td class="titulos" style="width:100%;">.: Tipo de Movimiento
									<input type="hidden" value="1" name="oculto" id="oculto">
									<select name="tipomovimiento" id="tipomovimiento" onKeyUp="return tabular(event,this)" onChange="validar()" style="width:20%;" >
										<?php 
											$user=$_SESSION[cedulausu];
											$sql="SELECT * from permisos_movimientos WHERE usuario='$user' AND estado='T' ";
											$res=mysql_query($sql,$linkbd);
											$num=mysql_num_rows($res);
											if($num==1){
												$sqlr="select * from tipo_movdocumentos where estado='S' and modulo=4 AND (id='2' OR id='4')";
												$resp = mysql_query($sqlr,$linkbd);
												while ($row =mysql_fetch_row($resp)) 
												{
													if($_POST[tipomovimiento]==$row[0].$row[1]){
														echo "<option value='$row[0]$row[1]' SELECTED >$row[0]$row[1]-$row[2]</option>";
													}else{
														echo "<option value='$row[0]$row[1]'>$row[0]$row[1]-$row[2]</option>";
													}
												}
											}else{
												$sql="SELECT codmov,tipomov from permisos_movimientos WHERE usuario='$user' AND estado='S' AND modulo='4' AND transaccion='TPB' ";
												$res=mysql_query($sql,$linkbd);
												while($row = mysql_fetch_row($res)){
													if($_POST[tipomovimiento]==$row[0]){
														echo "<option value='$row[0]' SELECTED>$row[0] - $row[1]</option>";
													}else{
														echo "<option value='$row[0]'>$row[0] - $row[1]</option>";
													}
													
												}
											}
											
										?>
									</select>
								</td>
								<td style="width:80%;">
								</td>
							</tr>
						</table>
						
						<?php if ($_POST[tipomovimiento]=='201') {?>
					    <table class="inicio" align="center" >
						     	<tr>
						     		<input type="hidden" name="vguardar" id="vguardar" value="">
							        <td style="width:95%;" class="titulos" colspan="2">Ingresos Sin Identificar</td>
							        <td style="width:5%;" class="cerrar">
							        	<a href="teso-principal.php">Cerrar</a>
							        </td>
						      	</tr>
						      	<tr>
						      		<td style="width:80%;">
						      			<table>
						      				<tr>
										        <td style="width:15%;" class="saludo1">N&uacute;mero Ingreso:</td>
										        <td style="width:20%;">
										        	<input name="idcomp" id="idcomp" type="text" value="<?php echo $_POST[idcomp]?>" onKeyUp="return tabular(event,this) "  readonly>
										        </td>
										  		<td class="saludo1">Fecha:</td>
									        	<td>
									        		<input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style="width:50%;" value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10">
									        		<a href="#" onClick="displayCalendarFor('fc_1198971545');">
									        		<img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>         
									        	</td>
									         	<td  class="saludo1">Vigencia:</td>
											 	<td>
											 		<input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)" 
											  		onKeyUp="return tabular(event,this)" style="width:20%;" value="<?php echo $_POST[vigencia]?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>   
											  	</td>   
									        </tr>
									        <!--<tr>
									         	<td class="saludo1">Recaudado:</td>
									         	<td>
									         		<select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:100%;">
									         		<option value="">Seleccione....</option>
											  			<?php
															$linkbd=conectar_bd();
															$sqlr="select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
															$res=mysql_query($sqlr,$linkbd);
															while ($row =mysql_fetch_row($res)) 
															{
																echo "<option value=$row[1] ";
																$i=$row[1];
																$ncb=buscacuenta($row[1]);
																if($i==$_POST[banco])
																{
																	echo "SELECTED";
																	$_POST[nbanco]=$row[4];
																	$_POST[ter]=$row[5];
																	$_POST[cb]=$row[2];
																}
																echo ">".substr($ncb,0,70)." - Cuenta ".$row[3]."</option>";	 	 
															}	 	
														?>
									            	</select>
									       			<input  name="cb" type="hidden" value="<?php echo $_POST[cb]?>" ><input type="hidden" id="ter" name="ter" value="<?php echo $_POST[ter]?>" >
									       		</td>
									       		<td colspan="4"> 
									       			<input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST[nbanco]?>" style="width:100%;" readonly>
									       		</td>
									        </tr>-->
											<?php
												echo "<tr>
														<td class='saludo1'>Cuenta :</td>
														<td>
															<input type='text' name='cb' id='cb' value='$_POST[cb]' style='width:74%;'/>&nbsp;
															<a onClick=\"despliegamodal2('visible','1');\"  style='cursor:pointer;' title='Listado Cuentas Bancarias'><img src='imagenes/find02.png' style='width:20px;'/>
															</a>
														</td>
														<td colspan='4'>
																<input type='text' id='nbanco' name='nbanco' style='width:97.5%;' value='$_POST[nbanco]'  readonly>
														</td>
																<input  name='cb' type='hidden' value='<?php echo $_POST[cb]?>' >
																<input type='hidden' name='banco' id='banco' value='$_POST[banco]'/>
																<input type='hidden' id='ter' name='ter' value='$_POST[ter]'/></td>
													</tr>";
											?>
									      	<tr>
										        <td  class="saludo1">Concepto Recaudo:</td>
										        <td colspan="5" >
										        	<input name="concepto" type="text" value="<?php echo $_POST[concepto]?>" style="width:98%;"  onKeyUp="return tabular(event,this)">
										        </td>
										    </tr>  
									      	<tr>
										        <td  class="saludo1">NIT: </td>
										        <td>
										        	<input name="tercero" type="text" value="<?php echo $_POST[tercero]?>"  onKeyUp="return tabular(event,this)" onBlur="buscater(event)">
										        	<a href="#" onClick="mypop=window.open('terceros-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" ></a>
										        </td>
												<td class="saludo1">Contribuyente:</td>
										  		<td>
										  			<input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST[ntercero]?>" style="width:98%;" onKeyUp="return tabular(event,this) "  readonly>
										  			<input type="hidden" value="0" name="bt">
										  			<input type="hidden" id="cb" name="cb" value="<?php echo $_POST[cb]?>" >
										  			<input type="hidden" id="ct" name="ct" value="<?php echo $_POST[ct]?>" >
										  		</td>
										  		<td class="saludo1">Ingreso:</td>
										  		<td style="width:50%;">
										  			<input type="text" id="codingreso" name="codingreso" value="<?php echo $_POST[codingreso]?>" style="width:15%;"  onKeyUp="return tabular(event,this)" onBlur="buscaing(event)" readonly > 
												    <input type="hidden" value="0" name="bin" >
												    <input name="ningreso" type="text" id="ningreso" value="<?php echo $_POST[ningreso]?>" style="width:79.5%;" readonly>
													
										    	</td> 
										 	</tr>
										  	<tr>
										  		<td class="saludo1">Centro Costo:</td>
										  		<td>
													<select name="cc" onKeyUp="return tabular(event,this)">
													<?php
														$linkbd=conectar_bd();
														$sqlr="select *from centrocosto where estado='S'";
														$res=mysql_query($sqlr,$linkbd);
														while ($row =mysql_fetch_row($res)) 
														{
															echo "<option value=$row[0] ";
															$i=$row[0];
															if($i==$_POST[cc])
															{
																echo "SELECTED";
															}
															echo ">".$row[0]." - ".$row[1]."</option>";	 	 
														}	 	
													?>
												   </select>
												</td>
												<td class="saludo1" >Valor:</td>
												<td>
													<input type="text" id="valor" name="valor" value="<?php echo $_POST[valor]?>" onKeyUp="return tabular(event,this)" >
												</td>
												<td>
									        		<input  type="button" name="agregact" value="Agregar" onClick="agregardetalle()"> <input type="hidden" value="0" name="agregadet">
									        	</td>
									        </tr>
						      			</table>
						      		</td>
						      		<td colspan="3" style="width:20%; background:url(imagenes/siglas.png); background-repeat:no-repeat; background-position:right; background-size: 100% 100%;" ></td>  
						      			
						      		</td>
						      	</tr>
						</table>
					    <?php
							//*** ingreso
							if($_POST[bin]=='1')
							{
								$nresul=buscaingreso($_POST[codingreso]);
								if($nresul!='')
								{
									$_POST[ningreso]=$nresul;
					  	?>
						<script>document.getElementById('valor').focus();document.getElementById('valor').select();</script>
						<?php
								}
								else
								{
									$_POST[codingreso]="";
						?>
						<script>alert("Codigo Ingresos Incorrecto");document.form2.codingreso.focus();</script>
						<?php
								}
							}
						}
						else
						{
							?>
							<table class="inicio" aling="center">
								<tr>
									<td style="width:95%" class="titulos">Reversion de ingresos por identificar</td>
									<td style="5%" class="cerrar">
										<a href="teso-principal.php">Cerrar</a>
									</td>
								</tr>
							</table>
							<table class="inicio" aling="center">
								<tr>
									<td class="saludo1" style="width:10%">N&uacute;mero Ingreso:<td>
									<td style="width:10%">
										<input type="text" name="numIngreso" id="numIngreso" value="<?php echo $_POST[numIngreso] ?>" style="width:80%" readonly>
										<input type='hidden' name='banco' id='banco' value="<?php echo $_POST[banco]; ?>"/>
										<input type='hidden' name='tercero' id='tercero' value="<?php echo $_POST[tercero]; ?>"/>
										<a href="#" onClick="despliegamodal2('visible','2');" title="Buscar Ingreso"><img src="imagenes/find02.png" style="width:20px;"></a>
									</td>
									<td class="saludo1" style="width:10%;">Fecha:</td>
									<td style="width:10%;">
										<input name="fecha" type="text" value="<?php echo $_POST[fecha]?>" maxlength="10"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:80%;" title="DD/MM/YYYY"/>&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;"/></a>
									</td>
									<td class="saludo1" style="width:10%;">Descripcion: </td>
									<td style="width:60%;">
										<input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST[descripcion]?>" style="width:80%;">
									</td>
								</tr>
								<tr>
									<td class="saludo1" >Concepto:<td>
									<td colspan="3">	
										<input type="text" name="concepto" id="concepto" value="<?php echo $_POST[concepto]?>" style="width:100%;" readonly>
									</td>
									<td class="saludo1">Valor: </td>
									<td>
										<input type="text" name="valorIngreso" id="valorIngreso" value="<?php echo $_POST[valorIngreso] ?>" readonly>
									</td>
								</tr>
							</table>
							<?php
							unset($_POST[dcoding]);
							unset($_POST[dncoding]);
							unset($_POST[dvalores]);
							$sqlr = "SELECT ingreso, valor FROM tesosinidentificar_det WHERE id_recaudo='$_POST[numIngreso]'";
							$res=mysql_query($sqlr,$linkbd);
							while ($row =mysql_fetch_row($res)) 
							{
								$_POST[dcoding][]=$row[0];
								$_POST[dncoding][]=buscaingreso($row[0]);			 		
								$_POST[dvalores][]=$row[1];
							}
						}
						?>
	      				
	     				<div class="subpantalla" style="height:42%">
			   				<table class="inicio">
			   	   				<tr>
		   	     					<td colspan="4" class="titulos">Detalle Ingresos Sin Identificar</td>
		   	     				</tr>                  
								<tr>
									<td class="titulos2">Codigo</td>
									<td class="titulos2">Ingreso</td>
									<td class="titulos2">Valor</td>
									<td class="titulos2">
										<img src="imagenes/del.png" >
										<input type='hidden' name='elimina' id='elimina'>
									</td>
								</tr>
								<?php 		
									if ($_POST[elimina]!='')
								 	{ 
										//echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
										$posi=$_POST[elimina];
										unset($_POST[dcoding][$posi]);	
								 		unset($_POST[dncoding][$posi]);			 
										unset($_POST[dvalores][$posi]);			  		 
										$_POST[dcoding]= array_values($_POST[dcoding]); 		 
										$_POST[dncoding]= array_values($_POST[dncoding]); 		 		 
										$_POST[dvalores]= array_values($_POST[dvalores]); 		 		 		 		 		 
									}	 
								 	if ($_POST[agregadet]=='1')
								 	{
										$_POST[dcoding][]=$_POST[codingreso];
										$_POST[dncoding][]=$_POST[ningreso];			 		
										$_POST[dvalores][]=$_POST[valor];
										$_POST[agregadet]=0;
								?>
								<script>
								  	//document.form2.cuenta.focus();	
									document.form2.valor.value="";				
									document.form2.valor.select();
								  	document.form2.valor.focus();	
								</script>
						        <?php
								  	}
								  	$_POST[totalc]=0;
								 	for ($x=0;$x<count($_POST[dcoding]);$x++)
								 	{		 
									 	echo "<tr>
										 			<td class='saludo1' style='width:5%;'>
										 				<input name='dcoding[]' value='".$_POST[dcoding][$x]."' type='text' style='width:100%;' >
										 			</td>
										 			<td class='saludo1' style='width:70%;'>
										 				<input name='dncoding[]' value='".$_POST[dncoding][$x]."' type='text' style='width:100%;'>
										 			</td>
										 			<td class='saludo1' style='width:20%;'>
										 				<input name='dvalores[]' value='".$_POST[dvalores][$x]."' type='text' style='width:100%;'>
										 			</td>
										 			<td class='saludo1' style='width:2%;'>
										 				<a href='#' onclick='eliminar($x)' style='width:100%;'>
										 					<img src='imagenes/del.png'>
										 				</a>
										 			</td>
										 		</tr>";
									 	$_POST[totalc]=$_POST[totalc]+$_POST[dvalores][$x];
										$_POST[totalcf]=number_format($_POST[totalc],2);
									}
						 			$resultado = convertir($_POST[totalc]);
									$_POST[letras]=$resultado." Pesos";
								 	echo "<tr>
								 				<td style='width:5%;'></td>
								 				<td class='saludo2' style='width:70%;'>Total</td>
								 				<td class='saludo1' style='width:20%;'>
								 					<input name='totalcf' type='text' style='width:100%;' value='$_POST[totalcf]'>
								 					<input name='totalc' type='hidden' value='$_POST[totalc]'>
								 				</td>
								 			</tr>
								 			<tr>
								 				<td class='saludo1' style='width:5%;'>Son:</td>
								 				<td style='width:70%;'>
								 					<input name='letras' type='text' value='$_POST[letras]' style='width:100%;'>
								 				</td>
								 			</tr>";
								?> 
			   				</table>
		   				</div>
					  	<?php
						  	//echo $_POST[oculto]."hola";
							if($_POST[oculto]=='2')
							{
								
								if($_POST[tipomovimiento]=='201')
								{
									$sqlr="select count(*) from tesosinidentificar where id_recaudo=$_POST[idcomp]";
									$res=mysql_query($sqlr,$linkbd);
									//echo $sqlr;
									while($r=mysql_fetch_row($res))
									{
										$numerorecaudos=$r[0];
									}
									if($numerorecaudos==0)
									{
										ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
										$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
										//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
										//***busca el consecutivo del comprobante contable
										$consec=0;
										//$sqlr="select max(numerotipo) from comprobante_cab where tipo_comp='27' ";
										//echo $sqlr;
										/*$res=mysql_query($sqlr,$linkbd);
										while($r=mysql_fetch_row($res))
										{
											$consec=$r[0];	  
										}*/
										$consec=$_POST[idcomp];
										//***cabecera comprobante
										$sqlr="insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,27,'$fechaf','".strtoupper($_POST[concepto])."',0,$_POST[totalc],$_POST[totalc],0,'1')";
										mysql_query($sqlr,$linkbd);
										//$idcomp=$_POST[idcomp];
										$idcomp=$consec;
										//***ppto		
										echo "<input type='hidden' name='ncomp' value='$idcomp'>";
										//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
										for($x=0;$x<count($_POST[dcoding]);$x++)
										{
											//***** BUSQUEDA INGRESO ********
											$sqlri="Select * from tesoingresos_det where codigo='".$_POST[dcoding][$x]."'  and vigencia=$vigusu";
											$resi=mysql_query($sqlri,$linkbd);
											//	echo "$sqlri <br>";	    
											while($rowi=mysql_fetch_row($resi))
											{
												//**** busqueda concepto contable*****
												$sq="select fechainicial from conceptoscontables_det where codigo=".$rowi[2]." and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
												$re=mysql_query($sq,$linkbd);
												while($ro=mysql_fetch_assoc($re))
												{
													$_POST[fechacausa]=$ro["fechainicial"];
												}
												$sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=".$rowi[2]." and tipo='C' and fechainicial='".$_POST[fechacausa]."'";
												$resc=mysql_query($sqlrc,$linkbd);	  
												//		echo "con: $sqlrc <br>";	      
												while($rowc=mysql_fetch_row($resc))
												{
													$porce=$rowi[5];
													if($_POST[cc]==$rowc[5])
													{
														if($rowc[6]=='N')
														{				 
															$valorcred=$_POST[dvalores][$x]*($porce/100);
															$valordeb=0;
															$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values ('27 $consec','".$rowc[4]."','".$_POST[tercero]."','".$_POST[cc]."','Ingreso por Identificar ".strtoupper($_POST[dncoding][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST[vigencia]."','27','$consec')";
															mysql_query($sqlr,$linkbd);
						//									echo "<br>".$sqlr;
															$valordeb=$_POST[dvalores][$x]*($porce/100);
															$valorcred=0;				   
															$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values ('27 $consec','".$_POST[banco]."','".$_POST[tercero]."','".$_POST[cc]."','Ingreso por Identificar ".strtoupper($_POST[dncoding][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST[vigencia]."','27','$consec')";
															mysql_query($sqlr,$linkbd);
												//			echo "<br>".$sqlr;
															$vi=$_POST[dvalores][$x]*($porce/100);			  
														}			   
													}
													//echo "Conc: $sqlr <br>";
												}
											}
										}	
										//************ insercion de cabecera recaudos ************

										$sqlr="insert into tesosinidentificar (id_recaudo,idcomp,fecha,vigencia,banco,ncuentaban,concepto,tercero,cc,valortotal,estado,tipo_mov) values($idcomp,'','$fechaf','".$_POST["vigencia"]."','$_POST[ter]','$_POST[cb]','".strtoupper($_POST[concepto])."','$_POST[tercero]','$_POST[cc]','$_POST[totalc]','S','$_POST[tipomovimiento]')";	  
										mysql_query($sqlr,$linkbd);
										//$idrec=$_POST[idcomp];
										//************** insercion de consignaciones **************
										for($x=0;$x<count($_POST[dcoding]);$x++)
										{
											$sqlr="insert into tesosinidentificar_det (id_recaudo,ingreso,valor,estado,tipo_mov) values($idcomp,'".$_POST[dcoding][$x]."',".$_POST[dvalores][$x].",'S','$_POST[tipomovimiento]')";
											if (!mysql_query($sqlr,$linkbd))
											{
												echo "<table >
														<tr>
															<td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><	font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
												//$e =mysql_error($respquery);
												echo "Ocurrió el siguiente problema:<br>";
												//echo htmlentities($e['message']);
												echo "<pre>";
												///echo htmlentities($e['sqltext']);
												// printf("\n%".($e['offset']+1)."s", "^");
												echo "</pre></center></td></tr></table>";
											}
											else
											{
												$sqlri="Select * from tesoingresos_det where codigo='".$_POST[dcoding][$x]."' and vigencia=$vigusu";
												$resi=mysql_query($sqlri,$linkbd);
												//	echo "$sqlri <br>";	    
												while($rowi=mysql_fetch_row($resi))
												{
													$porce=$rowi[5];
													$vi=$_POST[dvalores][$x]*($porce/100);			 
												}
																
												echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Ingreso por Identificar con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
											?>	
											<script>
												document.form2.numero.value="";
												document.form2.valor.value=0;
											</script>
											<?php
											}
										}
									}
									else
									{
										echo "<table class='inicio'><tr><td class='saludo1'><center>Ya Existe un Recibo con este numero <img src='imagenes/alert.png'></center></td></tr></table>";
									}
									echo "<script>despliegamodalm('visible','1','Se ha almacenado el Ingreso por identificar con Exito');</script>";
								}
								else
								{
									ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
									$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
									$vigenciaReversion = $fecha[3];
									$consec = $_POST[numIngreso];
									$sqlr = "UPDATE comrpobante_cab SET estado=0 WHERE numerotipo='$consec' AND tipo_comp='27'";
									mysql_query($sqlr,$linkbd);
									$sqlr="insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,27,'$fechaf','".strtoupper($_POST[descripcion])."',0,$_POST[totalc],$_POST[totalc],0,'2')";
									mysql_query($sqlr,$linkbd);

									for($x=0;$x<count($_POST[dcoding]);$x++)
									{
										//***** BUSQUEDA INGRESO ********
										$sqlri="Select * from tesoingresos_det where codigo='".$_POST[dcoding][$x]."'  and vigencia=$vigenciaReversion";
										$resi=mysql_query($sqlri,$linkbd);
										//	echo "$sqlri <br>";	    
										while($rowi=mysql_fetch_row($resi))
										{
											//**** busqueda concepto contable*****
											$sq="select fechainicial from conceptoscontables_det where codigo=".$rowi[2]." and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
											$re=mysql_query($sq,$linkbd);
											while($ro=mysql_fetch_assoc($re))
											{
												$_POST[fechacausa]=$ro["fechainicial"];
											}
											$sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=".$rowi[2]." and tipo='C' and fechainicial='".$_POST[fechacausa]."'";
											$resc=mysql_query($sqlrc,$linkbd);	  
											//		echo "con: $sqlrc <br>";	      
											while($rowc=mysql_fetch_row($resc))
											{
												$porce=$rowi[5];
													if($rowc[6]=='N')
													{				 
														$valorcred=$_POST[dvalores][$x]*($porce/100);
														$valordeb=0;
														$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values ('27 $consec','".$rowc[4]."','".$_POST[tercero]."','".$_POST[cc]."','Reversion de Ingreso por Identificar ".strtoupper($_POST[dncoding][$x])."','',".$valorcred.",".$valordeb.",'1','".$_POST[vigencia]."','27','$consec')";
														mysql_query($sqlr,$linkbd);
					//									echo "<br>".$sqlr;
														$valordeb=$_POST[dvalores][$x]*($porce/100);
														$valorcred=0;				   
														$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values ('27 $consec','".$_POST[banco]."','".$_POST[tercero]."','".$_POST[cc]."','Reversion de Ingreso por Identificar ".strtoupper($_POST[dncoding][$x])."','',".$valorcred.",".$valordeb.",'1','".$_POST[vigencia]."','27','$consec')";
														mysql_query($sqlr,$linkbd);
											//			echo "<br>".$sqlr;
														$vi=$_POST[dvalores][$x]*($porce/100);			  
													}			   
												
												//echo "Conc: $sqlr <br>";
											}
										}
									}
									$sqlr = "UPDATE tesosinidentificar SET estado='R' WHERE id_recaudo='$consec'";
									mysql_query($sqlr,$linkbd);
									$sqlr="insert into tesosinidentificar (id_recaudo,idcomp,fecha,vigencia,banco,ncuentaban,concepto,tercero,cc,valortotal,estado,tipo_mov) values($consec,'','$fechaf','".$_POST["vigencia"]."','$_POST[ter]','$_POST[cb]','".strtoupper($_POST[descripcion])."','$_POST[tercero]','$_POST[cc]','$_POST[totalc]','R','$_POST[tipomovimiento]')";	  
									mysql_query($sqlr,$linkbd);

									//************** insercion de consignaciones **************
									for($x=0;$x<count($_POST[dcoding]);$x++)
									{
										$sqlr = "UPDATE tesosinidentificar_det SET estado='R' WHERE id_recaudo='$consec'";
										mysql_query($sqlr,$linkbd);
										$sqlr="insert into tesosinidentificar_det (id_recaudo,ingreso,valor,estado,tipo_mov) values($consec,'".$_POST[dcoding][$x]."',".$_POST[dvalores][$x].",'R','$_POST[tipomovimiento]')";
										//echo $sqlr."<br>";	  
										if (!mysql_query($sqlr,$linkbd))
										{
											echo "<table >
													<tr>
														<td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><	font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
											echo "Ocurrió el siguiente problema:<br>";
											echo "<pre>";
											echo "</pre></center></td></tr></table>";
										}
										else
										{
											$sqlri="Select * from tesoingresos_det where codigo='".$_POST[dcoding][$x]."' and vigencia=$vigusu";
											$resi=mysql_query($sqlri,$linkbd);
											while($rowi=mysql_fetch_row($resi))
											{
												$porce=$rowi[5];
												$vi=$_POST[dvalores][$x]*($porce/100);			 
											}
															
											echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Ingreso por Identificar con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
										?>	
										<script>
											document.form2.numero.value="";
											document.form2.valor.value=0;
										</script>
										<?php
										}
									}
									echo "<script>despliegamodalm('visible','1','Se ha reversado el Ingreso por identificar con Exito');</script>";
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
				</td>
			</tr>
		</table>
</body>
</html> 		