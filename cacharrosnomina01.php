<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require 'comun.inc';
	require 'funciones.inc';
	require 'validaciones.inc';
	require 'funcionesnomima.inc';
	session_start();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	//error_reporting(E_ALL);
	//ini_set('display_errors', '1');
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Spid - Tesoreria</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<style>
			.example1
			{
				font-size: 3em;
				color: limegreen;
				position: absolute;
				width: 100%;
				height: 100%;
				margin: 0;
				line-height: 50px;
				text-align: center;
				transform:translateX(100%);/* Starting position */
				animation: example1 15s linear infinite;/* Apply animation to this element */
			}
			@keyframes example1 /* Move it (define the animation) */
			{
				0% {transform: translateX(100%);}
				100% {transform: translateX(-100%);}
			}
		</style>
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function procesos(){document.form2.oculto.value='2';document.form2.submit();}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("hum");?></tr>
		</table>
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="7">ARREGLO CACHARROS VARIOS</td>
					<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:2.5cm;">.: Inicio:</td>
					<td style="width:10%;"><input type="text" name="varini" id="varini" value="<?php echo @$_POST['varini']?>" style="width:100%"/></td>
					<td class="saludo1" style="width:2.5cm;">.: Fin:</td>
					<td style="width:10%;"><input type="text" name="varfin" id="varfin" value="<?php echo @$_POST['varfin']?>" style="width:100%"/></td>
					<td></td>
				</tr>
				<tr>
					<td class="saludo1">.: Proceso:</td>
					<td colspan="4" style='height:28px;'>
						<select name="selecob" id="selecob" style='text-transform:uppercase; width:100%; height:22px;'>
							<option value="">....</option>
							<option value='1' <?php if(@$_POST['selecob']=='1'){echo "SELECTED";}?>>1: Recalcular Salud y Pension (ingresar No Nomina)</option>
							<option value='2' <?php if(@$_POST['selecob']=='2'){echo "SELECTED";}?>>2: Recalcular Parafiscales (ingresar No Nomina)</option>
							<option value='3' <?php if(@$_POST['selecob']=='3'){echo "SELECTED";}?>>3: Recalcular Presupuesto (ingresar No Nomina)</option>
							<option value='4' <?php if(@$_POST['selecob']=='4'){echo "SELECTED";}?>>4: Agregar Fuente a egresos de nomina (ingresar egreso ini y egreso fin)</option>
							<option value='5' <?php if(@$_POST['selecob']=='5'){echo "SELECTED";}?>>5: Agregar indicador producto en presupuesto nomina (ingresar SI en ini)</option>
						</select>
					<td style="padding-bottom:5px" colspan="2"><em class="botonflecha" onClick="procesos();">Correr</em></td>
					<td></td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<div class="subpantalla" style="height:68.5%; width:99.6%;overflow-x:hidden" id="divdet">
			<?php
				if(@$_POST['oculto']==2)
				{
					switch ($_POST['selecob'])
					{
						case '1':	//Recalcular salud y pension nomina
						{
							if($_POST['varini']!='')
							{
								if(@$_POST['varfin']=='SI')
								{
									//******Borrar tabla salud y pesion
									$sqld="DELETE FROM humnomina_saludpension WHERE id_nom='".$_POST['varini']."'";
									$resd=mysqli_query($linkbd,$sqld);
									$sqlrtp="SELECT * FROM humparametrosliquida";
									$resptp = mysqli_query($linkbd,$sqlrtp);
									$rowtp =mysqli_fetch_row($resptp);
									$tsaludemr=$rowtp[23];
									$tsaludemp=$rowtp[24];
									$tpensionemr=$rowtp[25];
									$tpensionemp=$rowtp[26];
									//******Crear campos en la tabla si no existen
									$sqlrcb="SHOW COLUMNS FROM humnomina_saludpension LIKE 'cod_fun'";
									$rescb=mysqli_query($linkbd,$sqlrcb);
									if ( mysqli_num_rows($rescb) == 1 ){}
									else
									{
										$sqlrat="ALTER TABLE humnomina_saludpension ADD cod_fun varchar(4) NULL";
										$resat=mysqli_query($linkbd,$sqlrat);
										mysqli_fetch_row($resat);
										$sqlrat="ALTER TABLE humnomina_saludpension ADD cuenta_presu varchar(100) NULL";
										$resat=mysqli_query($linkbd,$sqlrat);
										mysqli_fetch_row($resat);
									}
								}
								$pf[]=array();
								$sqlrg="SELECT * FROM humnomina WHERE id_nom='".$_POST['varini']."'";
								$respg=mysqli_query($linkbd,$sqlrg);
								$rowg=mysqli_fetch_row($respg);
								$fecha=$rowg[1];
								$vigencia=$rowg[7];
								$cont=0;
								$sqlrt="SELECT * FROM humnomina_det WHERE id_nom='".$_POST['varini']."'";
								$respt = mysqli_query($linkbd,$sqlrt);
								$sumasaludfu = $sumasaludem = $sumapensionfu = $sumapensionem = $sumafondosol = 0;
								while ($rowt =mysqli_fetch_row($respt)) 
								{
									$cont++;
									$sumasaludfu+=$rowt[10];
									$sumasaludem+=$rowt[11];
									$sumapensionfu+=$rowt[12];
									$sumapensionem+=$rowt[13];
									$sumafondosol+=$rowt[14];
									if(@$_POST['varfin']=='SI')
									{
										if($rowt[10]>0)//********SALUD EMPLEADO *****
										{
											$idsalud=selconsecutivo('humnomina_saludpension','id');
											$sqli="SELECT descripcion FROM hum_funcionarios WHERE item = 'NUMEPS' AND codfun='$rowt[38]' AND estado='S'";
											$resi = mysqli_query($linkbd,$sqli);
											$rowi =mysqli_fetch_row($resi);
											$cuenta=buscacuentapresupuestalccp($rowt[36],$rowt[38],'1','');
											$sqlrins="INSERT INTO humnomina_saludpension (id_nom,tipo,empleado,tercero,cc,valor,estado,sector,id,cod_fun,cuenta_presu) VALUES ('".$_POST['varini']."','SE','$rowt[1]','$rowi[0]','$rowt[34]','$rowt[10]','S','','$idsalud','$rowt[38]', '$cuenta')";
											mysqli_query($linkbd,$sqlrins);
										}
										if($rowt[12]>0)//********PENSION EMPLEADO *****
										{
											$idsalud=selconsecutivo('humnomina_saludpension','id');
											$sqli="SELECT descripcion FROM hum_funcionarios WHERE item = 'NUMAFP' AND codfun='$rowt[38]' AND estado='S'";
											$resi = mysqli_query($linkbd,$sqli);
											$rowi =mysqli_fetch_row($resi);
											$cuenta=buscacuentapresupuestalccp($rowt[36],$rowt[38],'1','');
											$sqlrins="INSERT INTO  humnomina_saludpension (id_nom,tipo,empleado,tercero,cc,valor,estado,sector,id,cod_fun,cuenta_presu) VALUES ('".$_POST['varini']."','PE','$rowt[1]','$rowi[0]','$rowt[34]','$rowt[12]','S','PR','$idsalud','$rowt[38]', '$cuenta')";
											mysqli_query($linkbd,$sqlrins);
										}
										if($rowt[14]>0)//********FONDO SOLIDARIDAD EMPLEADO *****
										{
											$idsalud=selconsecutivo('humnomina_saludpension','id');
											$sqli="SELECT descripcion FROM hum_funcionarios WHERE item = 'NUMAFP' AND codfun='$rowt[38]' AND estado='S'";
											$resi = mysqli_query($linkbd,$sqli);
											$rowi =mysqli_fetch_row($resi);
											$cuenta=buscacuentapresupuestalccp($rowt[36],$rowt[38],'1','','');
											$sqlrins="INSERT INTO  humnomina_saludpension (id_nom,tipo,empleado,tercero,cc,valor,estado,sector,id,cod_fun,cuenta_presu) VALUES ('".$_POST['varini']."','FS','$rowt[1]','$rowi[0]','$rowt[34]','$rowt[14]','S','PR','$idsalud','$rowt[38]', '$cuenta')";
											mysqli_query($linkbd,$sqlrins);
										}
										if($rowt[11]>0)//******** SALUD EMPLEADOR *******
										{
											$idsalud=selconsecutivo('humnomina_saludpension','id');
											$sqli="SELECT descripcion FROM hum_funcionarios WHERE item = 'NUMEPS' AND codfun='$rowt[38]' AND estado='S'";
											$resi = mysqli_query($linkbd,$sqli);
											$rowi =mysqli_fetch_row($resi);
											$cuenta=buscacuentapresupuestalccp($tsaludemr,$rowt[38],'2','N/A');
											$sqlrins="INSERT INTO  humnomina_saludpension (id_nom,tipo,empleado,tercero,cc,valor,estado,sector,id,cod_fun,cuenta_presu) VALUES ('".$_POST['varini']."','SR','$rowt[1]','$rowi[0]','$rowt[34]','$rowt[11]','S','','$idsalud','$rowt[38]', '$cuenta')";
											mysqli_query($linkbd,$sqlrins);
										}
										if($rowt[13]>0)//******** PENSIONES EMPLEADOR *******
										{
											$idsalud=selconsecutivo('humnomina_saludpension','id');
											$sqli="SELECT descripcion FROM hum_funcionarios WHERE item = 'NUMAFP' AND codfun='$rowt[38]' AND estado='S'";
											$resi = mysqli_query($linkbd,$sqli);
											$rowi =mysqli_fetch_row($resi);
											$cuenta=buscacuentapresupuestalccp($tpensionemr,$rowt[38],'2',$rowt[27]);
											$sqlrins="INSERT INTO  humnomina_saludpension (id_nom,tipo,empleado,tercero,cc,valor,estado,sector,id,cod_fun,cuenta_presu) VALUES ('".$_POST['varini']."','PR','$rowt[1]','$rowi[0]','$rowt[34]','$rowt[13]','S','PR','$idsalud','$rowt[38]', '$cuenta')";
											mysqli_query($linkbd,$sqlrins);
										}
									}
								}
								$sumatotal = $sumasaludfu + $sumasaludem + $sumapensionfu + $sumapensionem + $sumafondosol;
								echo"
								<div class='content' style='overflow-x:hidden'>
										<table class='inicio'>
											<tr class='titulos'>
												<td>C&oacute;digo</td>
												<td>Aportes Salud y pension</td>
												<td style='width:10%'>Porcentaje</td>
												<td style='width:10%'>Valor</td>
												<td>descripci&oacute;n</td>
											</tr>
											<tr class='zebra1'>
												<td>07</td>
												<td>SALUD EMPLEADOR</td>
												<td>8.50000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumasaludem,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra2'>
												<td>08</td>
												<td>SALUD EMPLEADO</td>
												<td>4.00000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumasaludfu,0)."&nbsp;</td>
												<td>APORTES EMPLEADO</td>
											</tr>
											<tr class='zebra1'>
												<td>09</td>
												<td>PENSION EMPLEADOR</td>
												<td>12.00000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumapensionem,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra2'>
												<td>10</td>
												<td>PENSION EMPLEADO</td>
												<td>4.00000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumapensionfu,0)."&nbsp;</td>
												<td>APORTES EMPLEADO</td>
											</tr>
											<tr class='zebra1'>
												<td>10</td>
												<td>FONDO SOLIDARIDAD</td>
												<td>Ind/Fu</td>
												<td style='text-align:right;'>$ ".number_format($sumafondosol,0)."&nbsp;</td>
												<td>APORTES EMPLEADO</td>
											</tr>
											<tr class='titulos'>
												<td colspan='3' style='text-align:right;'>TOTAL :</td>
												<td style='text-align:right;'>$ ".number_format($sumatotal,0)."&nbsp;</td>
												<td></td>
											</tr>";
								
							}
							else{echo "<h3 class='example1'>Error agrega numero de nomina en inicio</h3>";}
						}break;
						case '2':	//Recalcular los aportes Parafiscales
						{
							if($_POST['varini']!='')
							{
								$pf[]=array();
								$pfn[]=array();
								//**** carga parametros de nomina
								$sqlrtp = "SELECT * FROM humparametrosliquida";
								$resptp = mysqli_query($linkbd,$sqlrtp);
								$rowtp = mysqli_fetch_row($resptp);
								$tcajacomp=$rowtp[17];
								$ticbf=$rowtp[18];
								$tsena=$rowtp[19];
								$titi=$rowtp[20];
								$tesap=$rowtp[21];
								$tarp=$rowtp[22];
								if(@$_POST['varfin']=='SI')
								{
									//******Borrar tabla parafiscales
									$sqld="DELETE FROM humnomina_parafiscales WHERE id_nom='".$_POST['varini']."'";
									$resd=mysqli_query($linkbd,$sqld);
								}
								$sqlrg="SELECT * FROM humnomina WHERE id_nom='".$_POST['varini']."'";
								$respg=mysqli_query($linkbd,$sqlrg);
								$rowg=mysqli_fetch_row($respg);
								$fecha=$rowg[1];
								$vigencia=$rowg[7];
								$sumaarl = $sumaccf = $sumasena = $sumaicbf = $sumaintec = $sumaesap  = 0;
								$sqlrt="SELECT * FROM humnomina_det WHERE id_nom='".$_POST['varini']."'";
								$respt = mysqli_query($linkbd,$sqlrt);
								while ($rowt =mysqli_fetch_row($respt)) 
								{
									$cuantapresu=buscacuentapresupuestalccp($titi,$rowt[38],'2','N/A','');
									@$pf[$titi][$cuantapresu]+=$rowt[25];//institec
									$verifica=esta_en_array($pfn[$titi], $cuantapresu);
									if($verifica==0){$pfn[$titi][] = $cuantapresu;}
									$cuantapresu=buscacuentapresupuestalccp($tarp,$rowt[38],'2','N/A','');
									@$pf[$tarp][$cuantapresu]+=$rowt[30];//arl
									$verifica=esta_en_array($pfn[$tarp], $cuantapresu);
									if($verifica==0){$pfn[$tarp][] = $cuantapresu;}
									$cuantapresu=buscacuentapresupuestalccp($tcajacomp,$rowt[38],'2','N/A','');
									@$pf[$tcajacomp][$cuantapresu]+=$rowt[22];//ccf
									$verifica=esta_en_array($pfn[$tcajacomp], $cuantapresu);
									if($verifica==0){$pfn[$tcajacomp][] = $cuantapresu;}
									$cuantapresu=buscacuentapresupuestalccp($tsena,$rowt[38],'2','N/A','');
									@$pf[$tsena][$cuantapresu]+=$rowt[23];//sena
									$verifica=esta_en_array($pfn[$tsena], $cuantapresu);
									if($verifica==0){$pfn[$tsena][] = $cuantapresu;}
									$cuantapresu=buscacuentapresupuestalccp($ticbf,$rowt[38],'2','N/A','');
									@$pf[$ticbf][$cuantapresu]+=$rowt[24];//icbf
									$verifica=esta_en_array($pfn[$ticbf], $cuantapresu);
									if($verifica==0){$pfn[$ticbf][] = $cuantapresu;}
									$cuantapresu=buscacuentapresupuestalccp($tesap,$rowt[38],'2','N/A','');
									@$pf[$tesap][$cuantapresu]+=$rowt[26];//esap
									$verifica=esta_en_array($pfn[$tesap], $cuantapresu);
									if($verifica==0){$pfn[$tesap][] = $cuantapresu;}
									$sumaarl+=$rowt[30];
									$sumaccf+=$rowt[22];
									$sumasena+=$rowt[23];
									$sumaicbf+=$rowt[24];
									$sumaintec+=$rowt[25];
									$sumaesap+=$rowt[26];
									if(@$_POST['varfin']=='SI')
									{
										//CAJAS DE COMPENSACION
										$cuantapresu = buscacuentapresupuestalccp($tcajacomp,$rowt[38],'2','N/A','');
										$porcentaje = buscaporcentajeparafiscalindividual($rowt[38],'CCF');
										buscaporcentajeparafiscalindividual($row[4],'CCF');
										$nuevoid = selconsecutivo('humnomina_parafiscales','id');
										$sqlr="INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu, id, codfun) VALUES ('".$_POST['varini']."', '$tcajacomp', '$porcentaje', '$rowt[22]', '$rowt[34]', 'S', '$cuantapresu', '$nuevoid', '$rowt[38]')";
										mysqli_query($linkbd,$sqlr);
										//ICBF
										$cuantapresu = buscacuentapresupuestalccp($ticbf,$rowt[38],'2','N/A','');
										$porcentaje = buscaporcentajeparafiscalindividual($rowt[38],'ICBF');
										$nuevoid = selconsecutivo('humnomina_parafiscales','id');
										$sqlr = "INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu, id, codfun) VALUES ('".$_POST['varini']."', '$ticbf', '$porcentaje', '$rowt[24]', '$rowt[34]', 'S', '$cuantapresu', '$nuevoid', '$rowt[38]')";
										mysqli_query($linkbd,$sqlr);
										//SENA
										$cuantapresu = buscacuentapresupuestalccp($tsena,$rowt[38],'2','N/A','');
										$porcentaje = buscaporcentajeparafiscalindividual($rowt[38],'SENA');
										$nuevoid = selconsecutivo('humnomina_parafiscales','id');
										$sqlr = "INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu, id, codfun) VALUES ('".$_POST['varini']."', '$tsena', '$porcentaje', '$rowt[23]', '$rowt[34]', 'S', '$cuantapresu','$nuevoid','$rowt[38]')";
										mysqli_query($linkbd,$sqlr);
										//ITI
										$cuantapresu = buscacuentapresupuestalccp($titi,$rowt[38],'2','N/A','');
										$porcentaje = buscaporcentajeparafiscalindividual($rowt[38],'INTE');
										$nuevoid = selconsecutivo('humnomina_parafiscales','id');
										$sqlr = "INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu, id, codfun) VALUES ('".$_POST['varini']."', '$titi', '$porcentaje', '$rowt[25]', '$rowt[34]', 'S', '$cuantapresu','$nuevoid','$rowt[38]')";
										mysqli_query($linkbd,$sqlr);
										//ESAP
										$cuantapresu = buscacuentapresupuestalccp($tesap,$rowt[38],'2','N/A','');
										$porcentaje = buscaporcentajeparafiscalindividual($rowt[38],'ESAP');
										$nuevoid = selconsecutivo('humnomina_parafiscales','id');
										$sqlr = "INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu, id, codfun) VALUES ('".$_POST['varini']."', '$tesap', '$porcentaje', '$rowt[26]', '$rowt[34]', 'S','$cuantapresu','$nuevoid','$rowt[38]')";
										mysqli_query($linkbd,$sqlr);
										//ARL
										$cuantapresu = buscacuentapresupuestalccp($tarp,$rowt[38],'2','N/A','');
										$porcentaje = porcentajearl($rowt[38]);
										$nuevoid = selconsecutivo('humnomina_parafiscales','id');
										$sqlr="INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu, id, codfun) VALUES ('".$_POST['varini']."', '$tarp', '$porcentaje', '$rowt[30]', '$rowt[34]', 'S', '$cuantapresu','$nuevoid','$rowt[38]')";
										mysqli_query($linkbd,$sqlr);
									}
								}
								if(@$_POST['varfin']=='SIPI')
								{
									for($x=0;$x<count($pfn[$tcajacomp]);$x++)//CAJAS DE COMPENSACION
									{
										if(@$pf[$tcajacomp][$pfn[$tcajacomp][$x]]>0)
										{
											$nuevoid=selconsecutivo('humnomina_parafiscales','id');
											$sqlr="INSERT INTO humnomina_parafiscales (id_nom,id_parafiscal,porcentaje,valor,cc,estado, cuentapresu,id,codfun) VALUES ('".$_POST['varini']."','$tcajacomp','4.00000','".@$pf[$tcajacomp][$pfn[$tcajacomp][$x]]."','01', 'S','".$pfn[$tcajacomp][$x]."','$nuevoid','0')";
											mysqli_query($linkbd,$sqlr);
										}
									}
									for($x=0;$x<count($pfn[$ticbf]);$x++)//ICBF
									{
										if(@$pf[$ticbf][$pfn[$ticbf][$x]]>0)
										{
											$nuevoid=selconsecutivo('humnomina_parafiscales','id');
											$sqlr="INSERT INTO humnomina_parafiscales (id_nom,id_parafiscal,porcentaje,valor,cc,estado, cuentapresu,id,codfun) VALUES ('".$_POST['varini']."','$ticbf','3.00000','".@$pf[$ticbf][$pfn[$ticbf][$x]]."','01','S','".$pfn[$ticbf][$x]."','$nuevoid','0')";
											mysqli_query($linkbd,$sqlr);
										}
									}
									for($x=0;$x<count($pfn[$tsena]);$x++)//SENA
									{
										if(@$pf[$tsena][$pfn[$tsena][$x]]>0)
										{
											$nuevoid=selconsecutivo('humnomina_parafiscales','id');
											$sqlr="INSERT INTO humnomina_parafiscales (id_nom,id_parafiscal,porcentaje,valor,cc,estado, cuentapresu,id,codfun) VALUES ('".$_POST['varini']."','$tsena','0.50000','".@$pf[$tsena][$pfn[$tsena][$x]]."','01','S','".$pfn[$tsena][$x]."','$nuevoid','0')";
											mysqli_query($linkbd,$sqlr);
										}
									}
									for($x=0;$x<count($pfn[$titi]);$x++)//ITI
									{
										if(@$pf[$titi][$pfn[$titi][$x]]>0)
										{
											$nuevoid=selconsecutivo('humnomina_parafiscales','id');
											$sqlr="INSERT INTO humnomina_parafiscales (id_nom, id_parafiscal, porcentaje, valor, cc, estado, cuentapresu,id,codfun) VALUES ('".$_POST['varini']."','$titi','1.00000','".@$pf[$titi][$pfn[$titi][$x]]."','01','S','".$pfn[$titi][$x]."','$nuevoid','0')";
											mysqli_query($linkbd,$sqlr);
										}
									}
									for($x=0;$x<count($pfn[$tesap]);$x++)//ESAP
									{
										if(@$pf[$tesap][$pfn[$tesap][$x]]>0)
										{
											$nuevoid=selconsecutivo('humnomina_parafiscales','id');
											$sqlr="INSERT INTO humnomina_parafiscales (id_nom,id_parafiscal,porcentaje,valor,cc,estado, cuentapresu,id,codfun) VALUES ('".$_POST['varini']."','$tesap','0.50000','".@$pf[$tesap][$pfn[$tesap][$x]]."','01','S','".$pfn[$tesap][$x]."','$nuevoid','0')";
											mysqli_query($linkbd,$sqlr);
										}
									}
									for($x=0;$x<count($pfn[$tarp]);$x++)//ARL
									{
										if(@$pf[$tarp][$pfn[$tarp][$x]]>0)
										{
											$nuevoid=selconsecutivo('humnomina_parafiscales','id');
											$sqlr="INSERT INTO humnomina_parafiscales (id_nom,id_parafiscal,porcentaje,valor,cc,estado, cuentapresu,id,codfun) VALUES ('".$_POST['varini']."','$tarp','0.52220','".@$pf[$tarp][$pfn[$tarp][$x]]."','01','S','".$pfn[$tarp][$x]."','$nuevoid','0')";
											mysqli_query($linkbd,$sqlr);
										}
									}
								}
								$sumatotal = $sumaarl + $sumaccf + $sumasena + $sumaicbf + $sumaintec + $sumaesap;
								echo"
								<div class='content' style='overflow-x:hidden'>
										<table class='inicio'>
											<tr class='titulos'>
												<td>C&oacute;digo</td>
												<td>Aportes Parafiscales</td>
												<td style='width:10%'>Porcentaje</td>
												<td style='width:10%'>Valor</td>
												<td>descripci&oacute;n</td>
											</tr>
											<tr class='zebra1'>
												<td>01</td>
												<td>CAJAS DE COMPENSACION FAMILIAR</td>
												<td>4.00000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumaccf,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra2'>
												<td>02</td>
												<td>ICBF</td>
												<td>3.00000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumaicbf,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra1'>
												<td>03</td>
												<td>SENA</td>
												<td>0.50000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumasena,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra2'>
												<td>04</td>
												<td>INSTITUTOS TECNICOS</td>
												<td>1.00000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumaintec,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra1'>
												<td>05</td>
												<td>ESAP</td>
												<td>0.50000 %</td>
												<td style='text-align:right;'>$ ".number_format($sumaesap,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='zebra2'>
												<td>06</td>
												<td>ARL</td>
												<td>Ind/Fun</td>
												<td style='text-align:right;'>$ ".number_format($sumaarl,0)."&nbsp;</td>
												<td>APORTES EMPRESA</td>
											</tr>
											<tr class='titulos'>
												<td colspan='3' style='text-align:right;'>TOTAL :</td>
												<td style='text-align:right;'>$ ".number_format($sumatotal,0)."&nbsp;</td>
												<td></td>
											</tr>";
								
							}
							else{echo "<h3 class='example1'>Error agrega numero de nomina en inicio</h3>";}
						}break;
						case '3':	//Recalcular presupuesto
						{
							if($_POST['varini']!='')
							{
								//**** carga parametros de nomina
								$sqlrtp = "SELECT * FROM humparametrosliquida";
								$resptp = mysqli_query($linkbd,$sqlrtp);
								$rowtp = mysqli_fetch_row($resptp);
								$tcajacomp=$rowtp[17];
								$ticbf=$rowtp[18];
								$tsena=$rowtp[19];
								$titi=$rowtp[20];
								$tesap=$rowtp[21];
								$tarp=$rowtp[22];
								$tsaludemr=$rowtp[23];
								$tpensionemr=$rowtp[25];
								$pfcp=array();
								$sqlrg="SELECT * FROM humnomina WHERE id_nom='".$_POST['varini']."'";
								$respg=mysqli_query($linkbd,$sqlrg);
								$rowg=mysqli_fetch_row($respg);
								$fecha=$rowg[1];
								$vigencia=$rowg[7];
								$cont=0;
								$sqlrt="SELECT idfuncionario,tipopago,totaldev,saludemp,pensionemp,tipofondopension,arp,cajacf,sena,icbf,instecnicos,esap FROM humnomina_det WHERE id_nom='".$_POST['varini']."'";
								$respt = mysqli_query($linkbd,$sqlrt);
								while ($rowt =mysqli_fetch_row($respt)) 
								{
									$cont++;
									@ $pfcp[buscacuentapresupuestalccp($rowt[1],$rowt[0],'1','')]+=$rowt[2];//neto apagar
									@ $pfcp[buscacuentapresupuestalccp($tsaludemr,$rowt[0],'2','N/A')]+=$rowt[3];//salud empresa
									@ $pfcp[buscacuentapresupuestalccp($tpensionemr,$rowt[0],'2',$rowt[5])]+=$rowt[4];//pension empresa
									@ $pfcp[buscacuentapresupuestalccp($tarp,$rowt[0],'2','N/A')]+=$rowt[6];//arl
									@ $pfcp[buscacuentapresupuestalccp($tcajacomp,$rowt[0],'2','N/A')]+=$rowt[7];//ccf
									@ $pfcp[buscacuentapresupuestalccp($tsena,$rowt[0],'2','N/A')]+=$rowt[8];//sena
									@ $pfcp[buscacuentapresupuestalccp($ticbf,$rowt[0],'2','N/A')]+=$rowt[9];//icbf
									@ $pfcp[buscacuentapresupuestalccp($titi,$rowt[0],'2','N/A')]+=$rowt[10];//institec
									@ $pfcp[buscacuentapresupuestalccp($tesap,$rowt[0],'2','N/A')]+=$rowt[11];//esap
								}
								echo"
									<div class='content' style='overflow-x:hidden'>
										<table class='inicio'>
											<tr>
												<td class='titulos'>Cuenta Presupuestal</td>
												<td class='titulos'>Nombre Cuenta Presupuestal</td>
												<td class='titulos'>Fuente</td>
												<td class='titulos'>Proyecto</td>
												<td class='titulos'>Valor</td>
												<td class='titulos' style='width:5%'>Saldo</td>
											</tr>";
								$totalrubro=0;
								$iter="zebra1";
								$iter2="zebra2";
								foreach($pfcp as $k => $valrubros)
								{
									$datoscuenta=explode('<_>', $k);
									$ncta=nombrecuentapresu($datoscuenta[0]);
									if($valrubros>0)
									{
										$saldo=$fuente="";
										$fuente=verificarsaldocuentas($datoscuenta[0],$vigencia,$valrubros,$datoscuenta[1]);
										$conta=count($fuente);
										for($x=0;$x<$conta;$x++)
										{
											$datosfuente = explode('<->', $fuente[$x]);
											if(count($datosfuente)==1)
											{
												$verificaNO = explode('-', $datosfuente);
												if($verificaNO[0]=='NO'){$nfuente='NO';}
												else {$nfuente=$datosfuente[0];}
												$saldo="SIN SALDO";
												$color=" style='text-align:center;background-color :#901; color:#fff' ";
												$nfuente=$datosfuente[0];
												$valfuente=$valrubros;
											}
											else
											{
												$saldo="OK";
												$color=" style='text-align:center;background-color :#092; color:#fff' ";
												$nfuente=$datosfuente[0];
												$valfuente=$datosfuente[1];
											}
											$nomfuente='';
											if($datoscuenta[1]!='' && $datoscuenta[1]!='NO'){$nomfuente=nombrefuente($datosfuente[0],'I');}
											else {$nomfuente=nombrefuente($datosfuente[0],'F');}
											echo "
											<input type='hidden' name='rubrosp[]' value='$datoscuenta[0]'/>
											<input type='hidden' name='nrubrosp[]' value='".strtoupper($ncta)."'/>
											<input type='hidden' name='fuente[]' value='$nfuente'/>
											<input type='hidden' name='nproyecto[]' value='$datoscuenta[1]'/>
											<input type='hidden' name='vrubrosp[]' value='$valfuente'/>
											<input type='hidden' name='vsaldo[]' value='$saldo'/>
											<tr class='$iter'>
												<td>$datoscuenta[0]</td>
												<td>".strtoupper($ncta)."</td>
												<td>$nfuente - $nomfuente</td>
												<td>$datoscuenta[1]</td>
												<td style='text-align:right;'>".number_format($valfuente,0)."</td>
												<td $color>".$saldo."</td>
											</tr>";
											$totalrubro+=$valfuente;
											$aux=$iter;
											$iter=$iter2;
											$iter2=$aux;
										}
									}
								}
								echo"
										<tr class='$iter'>
											<td></td>
											<td style='text-align:right;'>Total:</td>
											<td style='text-align:right;'>".number_format($totalrubro,2)."</td>
										</tr>
									</tabla>
								</div>";
								if(@$_POST['varfin']=='SI')
								{
									$sqld="DELETE FROM humnom_presupuestal WHERE id_nom = '".$_POST['varini']."'";
									mysqli_query($linkbd,$sqld);
									$conta = count($_POST['rubrosp']);
									for($x = 0; $x < $conta; $x++)
									{
										$idnompresu = selconsecutivo('humnom_presupuestal','id');
										$sqlhum_presu = "INSERT INTO humnom_presupuestal (id_nom, cuenta, valor, estado, fuente, proyecto, medio_pago, id, producto, indicador, bpin) VALUES ('".$_POST['varini']."', '".$_POST['rubrosp'][$x]."', '".$_POST['vrubrosp'][$x]."', 'S', '".$_POST['fuente'][$x]."', '".$_POST['nproyecto'][$x]."', 'CSF', '$idnompresu', '', '', '')";
										mysqli_query($linkbd,$sqlhum_presu);
									}
									$sqlpresu = "SELECT cdp, rp FROM hum_nom_cdp_rp WHERE nomina='".$_POST['varini']."'";
									$respresu = mysqli_query($linkbd,$sqlpresu);
									$rowpresu = mysqli_fetch_row($respresu);
									$numcdp = $rowpresu[0];
									$numrp = $rowpresu[1];
									if($numcdp != '')
									{
										$sqlrescdp = "UPDATE ccpetcdp SET valor = '$totalrubro', saldo = '".-1 * $totalrubro."' WHERE vigencia = '$vigencia' AND consvigencia = '$numcdp'";
										mysqli_query($linkbd,$sqlrescdp);
										$sqld="DELETE FROM ccpetcdp_detalle WHERE vigencia = '$vigencia' AND consvigencia = '$numcdp'";
										mysqli_query($linkbd,$sqld);
										$conta = count($_POST['rubrosp']);
										for($x = 0; $x < $conta; $x++)
										{
											$productoservicio = producto_servicio_nomina($_POST['rubrosp'][$x],$vigencia);
											$sqlcdp_det = "INSERT INTO ccpetcdp_detalle (id_cdpdetalle, vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, tipo_mov, indicador_producto, medio_pago, proyecto, codigo_vigenciag, codigo_politicap, bpim) VALUES (null, '$vigencia', '$numcdp', '".$_POST['rubrosp'][$x]."', '$productoservicio[0]', '".$_POST['fuente'][$x]."', '".$_POST['vrubrosp'][$x]."', 'S', '0', '0', '201', '$productoservicio[1]', '$productoservicio[2]', '".$_POST['nproyecto'][$x]."', '1','$productoservicio[3]','$productoservicio[4]')";
											mysqli_query($linkbd,$sqlcdp_det);
										}
									}
									if($numrp != '')
									{
										$sqlresrp = "UPDATE ccpetrp SET valor = '$totalrubro', saldo = '$totalrubro' WHERE vigencia = '$vigencia' AND consvigencia = '$numrp'";
										mysqli_query($linkbd,$sqlresrp);
										$sqld = "DELETE FROM ccpetrp_detalle WHERE vigencia = '$vigencia' AND consvigencia = '$numrp'";
										mysqli_query($linkbd,$sqld);
										$conta = count($_POST['rubrosp']);
										for($x = 0; $x < $conta; $x++)
										{
											$productoservicio = producto_servicio_nomina($_POST['rubrosp'][$x],$vigencia);
											$sqlrp_det = "INSERT INTO ccpetrp_detalle (id_cdpdetalle, vigencia, consvigencia, cuenta, productoservicio, fuente, valor, estado, saldo, saldo_liberado, tipo_mov, indicador_producto, medio_pago, proyecto, codigo_vigenciag, codigo_politicap, bpim) VALUES (null, '$vigencia', '$numrp', '".$_POST['rubrosp'][$x]."', '$productoservicio[0]', '".$_POST['fuente'][$x]."', '".$_POST['vrubrosp'][$x]."', 'S', '".$_POST['vrubrosp'][$x]."', '0', '201', '$productoservicio[1]', '$productoservicio[2]', '".$_POST['nproyecto'][$x]."', '1','$productoservicio[3]','$productoservicio[4]')";
											mysqli_query($linkbd,$sqlrp_det);
										}
									}
									
								}
							}
						}break;
						case '4':	//
						{
							if($_POST['varini']!='' && $_POST['varfin']!='')
							{
								$sqlr="SELECT id_orden,cuentap,id_det FROM tesoegresosnomina_det WHERE id_egreso BETWEEN '".$_POST['varini']."' AND '".$_POST['varfin']."'";
								$res = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($res)) 
								{
									$sqlr1="SELECT fuente FROM humnom_presupuestal WHERE id_nom = '$row[0]' AND cuenta = '$row[1]'";
									$res1 = mysqli_query($linkbd,$sqlr1);
									$row1 = mysqli_fetch_row($res1);
									$sqlr2="UPDATE tesoegresosnomina_det SET fuente = '$row1[0]' WHERE id_det = '$row[2]'";
									$res2 = mysqli_query($linkbd,$sqlr2);
								}
								echo "<h3 class='example1'>Ajustes realizados</h3>";
							}
						}break;
						case '5':	//
						{
							if($_POST['varini']=='SI')
							{
								$sqlr="SELECT id,cuenta,proyecto FROM humnom_presupuestal WHERE proyecto <> ''";
								$res = mysqli_query($linkbd,$sqlr);
								while ($row =mysqli_fetch_row($res))
								{
									$sqlr1="SELECT indicador_producto FROM ccpproyectospresupuesto_presupuesto WHERE codproyecto = '$row[2]' AND rubro = '$row[1]'";
									$res1 = mysqli_query($linkbd,$sqlr1);
									$row1 =mysqli_fetch_row($res1);
									$producto = substr($row1[0], 0, 7);
									$sqlr2="UPDATE humnom_presupuestal SET producto = '$producto',indicador = '$row1[0]' WHERE id = '$row[0]'";
									$res2 = mysqli_query($linkbd,$sqlr2);
								}echo "<h3 class='example1'>Ajustes realizados</h3>";
							}
						}break;
					}
				}
			?> 
			</div>
		</form>
	</body>
</html>