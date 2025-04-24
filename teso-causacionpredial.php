<?php

    require __DIR__ . '/vendor/autoload.php';

	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";

	$linkbd_v7 = conectar_v7();
	$linkbd_v7 -> set_charset("utf8");

	session_start();
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE > 
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/calendario.js"></script>
        <script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
		<script>
			$(window).load(function () {
				$('#cargando').hide();
			});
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
			function validar()
			{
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
				if(document.form2.numero.value!="" &&  document.form2.valor.value>0 &&  document.form2.banco.value!=""  )
				{ 
					document.form2.agregadet.value=1;
					//document.form2.chacuerdo.value=2;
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
				
				if (confirm("Esta Seguro de Guardar"))
				{
					document.form2.oculto.value=2;
					document.form2.submit();
				}
			}
			function pdf()
			{
				document.form2.action="pdfpredial.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
			function buscar()
			{
				// alert("dsdd");
				document.form2.buscav.value='1';
				document.form2.submit();
			}
			function buscaprediales()
			{
				// alert("dsdd");
				document.form2.oculto.value='1';
				document.form2.submit();
			}
			function buscavigencias(objeto)
			{
				//document.form2.buscarvig.value='1';
				vvigencias=document.getElementsByName('dselvigencias[]');
				vtotalpred=document.getElementsByName("dpredial[]"); 	
				vtotaliqui=document.getElementsByName("dhavaluos[]"); 	
				vtotalbomb=document.getElementsByName("dimpuesto1[]"); 	
				vtotalmedio=document.getElementsByName("dimpuesto2[]"); 	
				vtotalintp=document.getElementsByName("dipredial[]"); 	
				vtotalintb=document.getElementsByName("dinteres1[]"); 	
				vtotalintma=document.getElementsByName("dinteres2[]"); 	
				vtotaldes=document.getElementsByName("ddescuentos[]"); 	
				sumar=0;
				sumarp=0;
				sumarb=0;
				sumarma=0;
				sumarint=0;
				sumarintp=0;
				sumarintb=0;
				sumarintma=0;
				sumardes=0;
				for(x=0;x<vvigencias.length;x++)
				{
					if(vvigencias.item(x).checked)
					{
						sumar=sumar+parseFloat(vtotaliqui.item(x).value);
						sumarp=sumarp+parseFloat(vtotalpred.item(x).value);
						sumarb=sumarb+parseFloat(vtotalbomb.item(x).value);
						sumarma=sumarma+parseFloat(vtotalmedio.item(x).value);
						sumarint=sumarint+parseFloat(vtotalintp.item(x).value)+parseFloat(vtotalintb.item(x).value)+parseFloat(vtotalintma.item(x).value);
						sumarintp=sumarintp+parseFloat(vtotalintp.item(x).value);
						sumarintb=sumarintb+parseFloat(vtotalintb.item(x).value);
						sumarintma=sumarintma+parseFloat(vtotalintma.item(x).value);	 	 
						sumardes=sumardes+parseFloat(vtotaldes.item(x).value);
					}
				}

				document.form2.totliquida.value=sumar;
				document.form2.totliquida2.value=sumar;
				document.form2.totpredial.value=sumarp;
				document.form2.totbomb.value=sumarb;
				document.form2.totamb.value=sumarma;
				document.form2.totint.value=sumarint;
				document.form2.intpredial.value=sumarintp;
				document.form2.intbomb.value=sumarintb;
				document.form2.intamb.value=sumarintma;
				document.form2.totdesc.value=sumardes;
			}
		</script>
	</head>
	<body>
		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px"/>
		</div>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
			 	<td colspan="3" class="cinta"><a href="teso-causacionpredial.php" class="mgbt">
					<img src="imagenes/add.png" title="Nuevo"/></a> <a href="#" class="mgbt" onClick="guardar()" >
					<img src="imagenes/guarda.png" title="Guardar"/></a> <a href="teso-buscapredial.php" class="mgbt">
					<img src="imagenes/busca.png" title="Buscar" /></a> <a href="#" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt">
					<img src="imagenes/nv.png" title="Nueva Ventana"></a> <a href="#" <?php if($_POST['oculto']==2) { ?> onClick="pdf()" <?php } ?> class="mgbt">
					<img src="imagenes/print.png" title="Buscar" /></a> <a href="teso-gestionpredial.php" class="mgbt">
					<img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
				</td>
			</tr>		  
		</table>
			
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr><td class="titulos" colspan="6">Causacion Predial</td><td  class="cerrar" ><a href="teso-principal.php">Cerrar</a></td></tr>
				<tr>
					<?php
						$sqlrCobroAmb = "select cobro_ambiental from tesoparametros";
						$resCobroAmb = mysqli_query($linkbd_v7, $sqlrCobroAmb);
						while ($rowCobroAmb = mysqli_fetch_row($resCobroAmb))
						{ 
							$_POST['cobro_ambiental'] = $rowCobroAmb[0];
						}
						
						$sqlr="select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIAL' ";
						$res=mysqli_query($linkbd_v7, $sqlr);
						while ($row =mysqli_fetch_row($res)){$_POST['basepredial']=$row[0];}

						$sqlr="select valor_inicial,valor_final, tipo from dominios where nombre_dominio='BASE_PREDIALAMB' ";
						$res=mysqli_query($linkbd_v7, $sqlr);
						while ($row =mysqli_fetch_row($res)){$_POST['basepredialamb']=$row[0];}
						
					?>
					<!-- <td class="saludo3">Fecha</td>
					<td>
						<input name="fecha" type="text" id="fecha" title="YYYY-MM-DD" size="10" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10">         <a href="#" onClick="displayCalendarFor('fecha');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
					</td>
					<td class="saludo3">Fecha Final</td>
					<td>
						<input name="fechaf" type="text" id="fechaf" title="YYYY-MM-DD" size="10" value="<?php echo $_POST['fechaf']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10">         <a href="#" onClick="displayCalendarFor('fechaf');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
					</td> -->
					<td class="saludo3" style= "width:15%;">Causar Vigencia: </td>
					<td> 
						<select name="vigencias" id="vigencias" 	>
							<option value="">Sel..</option>
							<?php	 
								$sqlr="SELECT anio FROM admbloqueoanio WHERE bloqueado='N' ORDER BY anio DESC";
								$res = mysqli_query($linkbd_v7, $sqlr);
								while($row=mysqli_fetch_row($res))
								{
									$i=$row[0];  
									echo "<option  value=$i ";
									if($i==$_POST['vigencias'])
									{
										echo " SELECTED";
									}
									echo " >".$i."</option>";	  
								}
								
								/* for($x=$vact;$x>=$vact-2;$x--)
								{
									$i=$x;  
									echo "<option  value=$x ";
									if($i==$_POST[vigencias])
									{
										echo " SELECTED";
									}
									echo " >".$x."</option>";	    
								} */
							?>
						</select> 
						<input name="buscapredios" type="button" value=" Buscar Predios " onClick="buscaprediales()"> 
						<input name="cobro_ambiental" type="hidden" value="<?php echo @ $_POST['cobro_ambiental']?>" >
						<input type="hidden" name="basepredial" value="<?php echo  $_POST['basepredial'] ?>"/>
                        <input type="hidden" name="basepredialamb" value="<?php echo  $_POST['basepredialamb'] ?>"/>
						<input name="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
					</td>
				</tr>
			</table>
			<div class="subpantallac" style="height:66.8%; width:99.6%; overflow-x:hidden;">
				<table class="inicio">
					<tr><td class="titulos" colspan="9">Predios a Causar</td></tr>
					<tr><td class="titulos2">Cod Catastral</td><td class="titulos2">Direccion</td><td class="titulos2">Cedula/Nit</td><td class="titulos2">Propietario</td><td class="titulos2">Tipo Predio</td><td class="titulos2">Avaluo</td><td class="titulos2">Predial</td><td class="titulos2">Bomberil</td><td class="titulos2">Ambiental</td></tr>
					<?php
						$fec="";
						
						if($_POST['oculto']==1)
						{
                                $tenant_db = \Laravel\DB::connectWithDomain(\Laravel\Route::currentDomain());

                                $sqlInfo  = $tenant_db ->prepare("SELECT id, codigo_catastro FROM predios WHERE deleted_at IS NULL");
                                
                                $sqlInfo->execute();
                                $result = $sqlInfo->get_result();

                                $data = $result->fetch_all(MYSQLI_ASSOC);

                                foreach ($data as $key => $value) {

                                    $sql = $tenant_db->prepare("
                                        SELECT 
                                            pi.direccion, 
                                            pp.documento, 
                                            pp.nombre_propietario, 
                                            pa.tasa_por_mil, 
                                            pa.valor_avaluo
                                        FROM predio_informacions pi
                                        LEFT JOIN predio_propietarios pp ON pi.predio_id = pp.predio_id
                                        LEFT JOIN predio_avaluos pa ON pi.predio_id = pa.predio_id AND pa.vigencia = ?
                                        WHERE pi.predio_id = ? AND pi.created_at = (SELECT MAX(created_at) FROM predio_informacions WHERE predio_id = pi.predio_id) LIMIT 1
                                    ");

                                    $sql->bind_param('ss', $_POST['vigencias'], $value['id']);
                                    $sql->execute();
                                    $result = $sql->get_result();
                                    $row = $result->fetch_assoc();

                                    $base = $row['valor_avaluo'];
									$predial = $base*($row['tasa_por_mil']/1000);

                                    $sqlr2="select *from tesoingresos_predial_det where codigo='01' and modulo='4' and concepto='26' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and concepto='26' and modulo='4' and  estado='S')";
									//echo $sqlr2;
									$res3=mysqli_query($linkbd_v7, $sqlr2);
									$r3=mysqli_fetch_row($res3);
									if( $_POST['basepredial'] == 1){
										$cobroBom = $base;
									}else{
										$cobroBom = $predial;
									}

									$bomberil=ceil($cobroBom*($r3[5]/100));

									
									if($_POST['cobro_ambiental'] != 'S')
									{
										/* $sqlr2="select *from tesoingresos_det where codigo='01' and modulo='4' and  estado='S' and concepto='02' order by vigencia DESC"; */
										$sqlr2="select *from tesoingresos_predial_det where codigo='01' and modulo='4' and concepto='24' and  estado='S' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_predial_det WHERE codigo = '01' and concepto='24' and modulo='4' and  estado='S')";
										//echo $sqlr2;
										$res3=mysqli_query($linkbd_v7, $sqlr2);
										$r3=mysqli_fetch_row($res3);
										if( $_POST['basepredialamb'] == 1){
											$cobroAmb = $base;
										}else{
											$cobroAmb = $predial;
										}
										$ambiental=ceil($cobroAmb*($r3[5]/100));
									}

									if($predial>0 && $bomberil>0)
									{
										echo "<tr class='saludo3'>
												<td>$value[codigo_catastro]</td>
												<td>$row[direccion]</td>
												<td>$row[documento]</td>
												<td>$row[nombre_propietario]</td>
												<td></td>
												<td>$row[valor_avaluo]</td>
												<td>$predial</td>
												<td>$bomberil</td>
												<td>$ambiental</td>
											";
										echo "
										<td>
											<input type='hidden' name='codcatastral[]' value='".$row['codigo_catastro']."'>
											<input type='hidden' name='tercero[]' value='".$row['documento']."'>
											<input type='hidden' name='predial[]' value='".$predial."'>
											<input type='hidden' name='bomberil[]' value='".$bomberil."'>
											<input type='hidden' name='ambiental[]' value='".$ambiental."'>
										</td>
										</tr>";
										$tpredial+=$predial;
										$tbomberil+=$bomberil;
										$tambiental+=$ambiental;										
										
									}

                                }
							echo "<tr class='saludo3'><td colspan='6'></td><td>".number_format($tpredial,2)."</td><td>".number_format($tbomberil,2)."</td><td>".number_format($tambiental,2)."</td></tr>";
						}
					?>
				</table>
			</div>      
			<?php
			if ($_POST['oculto']=='2')
			{
				$fechaf = $_POST['vigencias']."-01-15";
				
				$maximo=0;
				$numecomp=round(count($_POST['codcatastral'])/40,0);
				
				$numecomp=$numecomp+1;
				$np1=0;
				for($x=0;$x<$numecomp;$x++)
				{
					$sqlr="select max(numerotipo) from comprobante_cab where tipo_comp=1 ";
					$res=mysqli_query($linkbd_v7, $sqlr);
					//echo $sqlr;
					while($r=mysqli_fetch_row($res))
					{
						$maximo=$r[0];
					}
					$maximo+=1;

					$sqlr2="insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($maximo,'1','$fechaf','CAUSACION PREDIAL VIGENCIA $_POST[vigencias]',0,0,0,0,'1')";
					
					if (mysqli_query($linkbd_v7, $sqlr2))
					{
						$lim=$x*40;
						$limite=40+$lim;
						for($xy=$lim; $xy<$limite; $xy++)
						{
							$sqlre = "SELECT * FROM comprobante_det WHERE detalle LIKE '%$_POST[codcatastral][$xy]%' AND tipo_comp='1' AND vigencia='$_POST[vigencias]'";
							$rs3=mysqli_query($linkbd_v7, $sqlre);
							$row2=mysqli_fetch_row($rs3);
							if($row2[0]=='')
							{
									$sq="select fechainicial from conceptoscontables_det where codigo='26' and modulo='4' and tipo='PR' and fechainicial<='$fechaf' and cuenta!='' order by fechainicial asc";
									$re=mysqli_query($linkbd_v7, $sq);
									while($ro=mysqli_fetch_assoc($re))
									{
										$_POST['fechacausa']=$ro["fechainicial"];
									}
									$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='26' and tipo='PR' and fechainicial='".$_POST['fechacausa']."'";
									$res2=mysqli_query($linkbd_v7, $sqlr2);
									while($row2=mysqli_fetch_row($res2))
									{
										if($row2[3]=='N')
										{				 					  		
											if($row2[6]=='S')
											{
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('1 $maximo','".$row2[4]."','".$_POST['tercero'][$xy]."','".$row2[5]."','CAUSACION BOMBERIL COD CAT ".$_POST['codcatastral'][$xy]." - ".$_POST['vigencias']."','',".$_POST['bomberil'][$xy].",0,'1','".$_POST['vigencias']."')";
												mysqli_query($linkbd_v7, $sqlr);
											}
											if($row2[6]=='N')
											{
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('1 $maximo','".$row2[4]."','".$_POST['tercero'][$xy]."','".$row2[5]."','CAUSACION BOMBERIL COD CAT ".$_POST['codcatastral'][$xy]." - ".$_POST['vigencias']."','',0,".$_POST['bomberil'][$xy].",'1','".$_POST['vigencias']."')";
												mysqli_query($linkbd_v7, $sqlr);
											}				
										}
									}
									$sq="select fechainicial from conceptoscontables_det where codigo='25' and modulo='4' and tipo='PR' and fechainicial<='$fechaf' and cuenta!='' order by fechainicial asc";
									$re = mysqli_query($linkbd_v7, $sq);
									while($ro = mysqli_fetch_assoc($re))
									{
										$_POST['fechacausa']=$ro["fechainicial"];
									}
									$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='25' and tipo='PR' and fechainicial='".$_POST['fechacausa']."'";
									$res2=mysqli_query($linkbd_v7, $sqlr2);
									while($row2=mysqli_fetch_row($res2))
									{
										if($row2[3]=='N')
										{				 					  		
											if($row2[6]=='S')
											{
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('1 $maximo','".$row2[4]."','".$_POST['tercero'][$xy]."','".$row2[5]."','CAUSACION AMBIENTAL CUENTAS DE ORDEN COD CAT ".$_POST['codcatastral'][$xy]." - ".$_POST['vigencias']."','',".$_POST['ambiental'][$xy].",0,'1','".$_POST['vigencias']."')";
												mysqli_query($linkbd_v7, $sqlr);
											}
											if($row2[6]=='N')
											{
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('1 $maximo','".$row2[4]."','".$_POST['tercero'][$xy]."','".$row2[5]."','CAUSACION AMBIENTAL CUENTAS DE ORDEN COD CAT ".$_POST['codcatastral'][$xy]." - ".$_POST['vigencias']."','',0,".$_POST['ambiental'][$xy].",'1','".$_POST['vigencias']."')";
												mysqli_query($linkbd_v7,$sqlr);
											}
								
											//echo "<tr class='saludo3'><td>$row[0]</td><td>$row[2]</td><td>$row[3]</td><td>$nter</td><td>$row[4]</td><td>$row[1]</td><td>$predial</td><td>$ambiental</td></tr>";
										}
									}	
									$sq="select fechainicial from conceptoscontables_det where codigo='21' and modulo='4' and cc='$cc' and tipo='PR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
									$re=mysqli_query($linkbd_v7, $sq);
									while($ro=mysqli_fetch_assoc($re))
									{
										$_POST['fechacausa']=$ro["fechainicial"];
									}
									$sqlr2="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo='21' and tipo='PR' and fechainicial='".$_POST['fechacausa']."'";
									$res2=mysqli_query($linkbd_v7, $sqlr2);
									while($row2=mysqli_fetch_row($res2))
									{
										if($row2[3]=='N')
										{				 					  		
											if($row2[6]=='S')
											{
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('1 $maximo','".$row2[4]."','".$_POST['tercero'][$xy]."','".$row2[5]."','CAUSACION PREDIAL COD CAT $".$_POST['codcatastral'][$xy]." - ".$_POST['vigencias']."','',".$_POST['predial'][$xy].",0,'1','".$_POST['vigencias']."')";
												mysqli_query($linkbd_v7, $sqlr);
											}
											if($row2[6]=='N')
											{
												$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('1 $maximo','".$row2[4]."','".$_POST['tercero'][$xy]."','".$row2[5]."','CAUSACION PREDIAL COD CAT ".$_POST['codcatastral'][$xy]." - ".$_POST['vigencias']."','',0,".$_POST['predial'][$xy].",'1','".$_POST['vigencias']."')";
												mysqli_query($linkbd_v7, $sqlr);
											}						
											//	echo "<tr class='saludo3'><td>$row[0]</td><td>$row[2]</td><td>$row[3]</td><td>$nter</td><td>$row[4]</td><td>$row[1]</td><td>$predial</td><td>$bomberil</td></tr>";
										}
									} 
								}
								$np1+=1;
							
						}
					}
					else
					{
					}	 
				}
			}
		?>
	</form>
 </td></tr>
</table>
</body>
</html>