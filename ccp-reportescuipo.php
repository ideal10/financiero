<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	ini_set('max_execution_time', 720);
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal - Presupuesto</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function pdf()
			{
				document.form2.action = "pdfejecuciongastos.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
			function excell()
			{
				document.form2.action = "presu-ejecuciongastosexcel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
		</script>
		<script>
			function callprogress(vValor)
			{
				document.getElementById("getprogress").innerHTML = vValor;
				document.getElementById("getProgressBarFill").innerHTML = '<div class="ProgressBarFill" style="width: '+vValor+'%;"></div>';
				//document.getElementById("titulog1").style.display='block';
				document.getElementById("progreso").style.display='block';
				document.getElementById("getProgressBarFill").style.display='block';
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr>
				<script>barra_imagenes("ccpet");</script><?php cuadro_titulos(); ?></tr>
			<tr><?php menu_desplegable("ccpet"); ?></tr>
			<tr>
				<?php
					$informes = [];
					$informes[1] = "538";
					$informes[2] = "539";
					$informes[3] = "540";
					$informes[4] = "541";
					$informes[5] = "543";
					$informes[6] = "544";
				?>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo"  onClick="mypop=window.open('ccp-reportescuipo.php','','');mypop.focus()" class="mgbt"/>
					<img src="imagenes/guardad.png" title="Guardar" class="mgbt1"/>
					<img src="imagenes/busca.png" title="Buscar" onClick="document.form2.submit()" class="mgbt"/>
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"/>
					<img src="imagenes/print.png" title="imprimir" onClick="pdf()" class="mgbt">
					<a href="<?php echo "archivos/" . $_SESSION['usuario'] . "informecgr" . $fec . ".csv"; ?>"
							target="_blank" class="mgbt"><img src="imagenes/csv.png" title="cs"></a>
					<a href="descargartxt.php?id=<?php echo $informes[$_POST['reporte']] . ".txt"; ?>&dire=archivos" target="_blank" class="mgbt"><img src="imagenes/contraloria.png" title="contraloria"></a>
				</td>
			</tr>
		</table>
		<form name="form2" method="post" action="ccp-reportescuipo.php">
			<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				if ($_POST['bc'] != '')
				{
					$nresul = buscacuentapres($_POST['cuenta'], 2);
					if ($nresul != '')
					{
						$_POST['ncuenta'] = $nresul;
						$sqlr = "SELECT * FROM pptocuentaspptoinicial WHERE cuenta='".$_POST['cuenta']."' AND vigencia='$vigusu'";
						$res = mysqli_query($linkbd,$sqlr);
						$row = mysqli_fetch_row($res);
						$_POST['valor'] = $_POST['valor2'] = $row[5];
					} else
					{
						$_POST['ncuenta'] = "";
					}
				}
				$sqlr = "SELECT * FROM configbasica WHERE estado='S'";
				$res = mysqli_query($linkbd,$sqlr);
				while ($row = mysqli_fetch_row($res))
				{
					$_POST['nitentidad'] = $row[0];
					$_POST['entidad'] = $row[1];
					$_POST['codent'] = $row[8];
				}
		?>
		<table align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="7">.: Reportes CUIPIO</td>
				<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
			</tr>
			<tr>
				<td class="tamano01" style="width:2.5cm;">Reporte:</td>
				<td>
					<select name="reporte" id="reporte" style="width:98%;height:30px;">
						<option value="-1">Seleccione ....</option>
						<option value="1" <?php if ($_POST['reporte'] == '1') echo "selected" ?>>F50.1 PROGRAMACI&Oacute;N DE
							INGRESOS
						</option>
						<option value="2" <?php if ($_POST['reporte'] == '2') echo "selected" ?>>F50.2 EJECUCI&Oacute;N DE
							INGRESOS
						</option>
						<option value="3" <?php if ($_POST['reporte'] == '3') echo "selected" ?>>F50.4: PROGRAMACI&Oacute;N DE
							GASTOS - VIGENCIA ACTUAL
						</option>
						<option value="4" <?php if ($_POST['reporte'] == '4') echo "selected" ?>>F50.5: PROGRAMACI&Oacute;N DE
							GASTOS - RESERVAS
						</option>
						<option value="5" <?php if ($_POST['reporte'] == '5') echo "selected" ?>>F50.7: EJECUCI&Oacute;N DE
							GASTOS - VIGENCIA ACTUAL
						</option>
						<option value="6" <?php if ($_POST['reporte'] == '6') echo "selected" ?>>F50.8: EJECUCI&Oacute;N DE
							GASTOS - RESERVAS
						</option>
					</select>
				</td>
				<td class="tamano01" style="width:2.5cm;">Periodos:</td>
				<td>
					<select name="periodos" id="periodos" onChange="validar()" style="width:98%;height:30px;">
						<option value="">Sel..</option>
						<?php
							$sqlr = "SELECT * FROM chip_periodos WHERE estado='S' ORDER BY id";
							$resp = mysqli_query($linkbd,$sqlr);
							while ($row = mysqli_fetch_row($resp))
							{
								if ($row[0] == $_POST['periodos'])
								{
									echo "<option value=$row[0] SELECTED>$row[2]</option>";
									$_POST['periodo'] = $row[1];
									$_POST['cperiodo'] = $row[2];
								} else
								{
									echo "<option value=$row[0]>$row[2]</option>";
								}
							}
						?>
					</select>
					<input type="hidden" name="periodo" value="<?php echo $_POST['periodo'] ?>">
					<input type="hidden" name="cperiodo" value="<?php echo $_POST['cperiodo'] ?>" style="width:45%;" readonly>
				</td>
				<td class="tamano01" style="width:2.5cm;">Codigo Entidad:</td>
				<td><input name="codent" type="text" value="<?php echo $_POST['codent'] ?>" style="width:98%;height:30px;"></td>
				<td style="padding-bottom:0px"><em class="botonflecha" onClick="document.form2.submit()">Generar</em></td>
				<input type="hidden" value="1" name="oculto">
			</tr>
		</table>
		
			<?php
				if ($_POST['bc'] != '')//**** busca cuenta
				{
					$nresul = buscacuentapres($_POST['cuenta'], 2);
					if ($nresul != '')
					{
						$_POST['ncuenta'] = $nresul;
						$sqlr = "SELECT * FROM pptocuentaspptoinicial WHERE cuenta='".$_POST['cuenta']."' AND vigencia='$vigusu' AND vigenciaf='$vigusu'";
						$res = mysqli_query($linkbd,$sqlr);
						$row = mysqli_fetch_row($res);
						$_POST['valor'] = $_POST['valor2'] = $row[5];
						echo"<script>document.form2.fecha.focus();document.form2.fecha.select();</script>";
					}
					else
					{
						$_POST['ncuenta'] = "";
						echo"<script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
					}
				}
				//**** para sacar la consulta del balance se necesitan estos datos ********
				//**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final
				$oculto = $_POST['oculto'];
				if ($_POST['oculto'])
				{
					$acumulado = 0;
					switch ($_POST['reporte'])
					{
						case 1:
						{
							$numid=$c=0;
							$maxVersion = ultimaVersionIngresosCCPET();
							$namearch = "archivos/" . $_SESSION['usuario'] . "informecgr" . $fec . ".csv";
							$Descriptor1 = fopen($namearch, "w+");
							$namearch2 = "archivos/" . $informes[$_POST['reporte']] . ".txt";
							$Descriptor2 = fopen($namearch2, "w+");
							echo "
							<div class='subpantallap' style='height:66.5%; width:99.6%;overflow-x:hidden'>
								<table class='inicio' align='center'>
									<tr>
										<td colspan='4' class='titulos'>.: F50.1  PROGRAMACI&Oacute;N DE INGRESOS:</td>
									</tr>
									<tr>
										<td style='width:20%;' id='totalcuentas'>Resultados Encontrados:</td>
										<td colspan='3'>
											<div id='progreso' class='ProgressBar' style='display:none; float:left'>
												<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
												<div id='getProgressBarFill'></div>
											</div>
										</td>
									</tr>
									<tr style='text-align:center;'>
										<td class='titulos2' colspan='2'  style='font-size:14px;'>&Aacute;RBOL DE CONCEPTOS</td>
										<td class='titulos2' style='width:15%;font-size:14px;'>PRESUPUESTO INICIAL</td>
										<td class='titulos2'style='width:15%;font-size:14px;'>PRESUPUESTO DEFINITIVO</td>
									</tr>";
							
							$mes1 = substr($_POST['periodo'], 1, 2);
							$mes2 = substr($_POST['periodo'], 3, 2);
							$_POST['fecha'] = '01' . '/' . $mes1 . '/' . $vigusu;
							$_POST['fecha2'] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $vigusu;
							ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'], $fecha);
							$fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'], $fecha);
							$fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
							
							fputs($Descriptor1, "S;".$_POST['codent'].";".$_POST['periodo'].";".$vigusu.";A_PROGRAMACION_DE_INGRESOS\r\n");
							fputs($Descriptor1, "S;ARBOL DE CONCEPTOS; PRESUPUESTO INICIAL; PRESUPUESTO DEFINITIVO\r\n");
							fputs($Descriptor2, "S\t" . $_POST['codent'] . "\t" . $_POST['periodo'] . "\t" . $vigusu . "\tA_PROGRAMACION_DE_INGRESOS\r\n");
							
							$sqlr = "DROP TABLE usr_session";
							mysqli_query($linkbd,$sqlr);
							$sqlr = "CREATE TEMPORARY TABLE usr_session (id int(11),codigocuenta varchar(100),nombrecuenta varchar(200), initransp double,inicuin double,iniservicios double,iniingresos double,adicion double,reduccion double)";
							mysqli_query($linkbd,$sqlr);
							$sqlcta ="SELECT codigo, nombre FROM cuentasingresosccpet WHERE municipio=1 AND version = '$maxVersion' AND tipo = 'C' ORDER BY id ASC";
							$rescta = mysqli_query($linkbd,$sqlcta);
							$totalcli=mysqli_num_rows($rescta);
							while ($rowcta = mysqli_fetch_row($rescta))
							{
								$numid++;
								$c++;
								$sqlinitransp = "SELECT SUM(valor) FROM ccpetinicialingresosbienestransportables WHERE cuenta = '$rowcta[0]' AND vigencia = '$vigusu'";
								$resinitransp = mysqli_query($linkbd,$sqlinitransp);
								$rowinitransp = mysqli_fetch_row($resinitransp);
								if($rowinitransp[0] != ''){$valinitransp=$rowinitransp[0];}
								else {$valinitransp = 0;}
								
								$sqlinicuin = "SELECT SUM(valor) FROM ccpetinicialingresoscuin WHERE cuenta = '$rowcta[0]' AND vigencia = '$vigusu'";
								$resinicuin = mysqli_query($linkbd,$sqlinicuin);
								$rowinicuin = mysqli_fetch_row($resinicuin);
								if($rowinicuin[0] != ''){$valinicuin=$rowinicuin[0];}
								else {$valinicuin = 0;}
								
								$sqliniserv = "SELECT SUM(valor) FROM ccpetinicialserviciosingresos WHERE cuenta = '$rowcta[0]' AND vigencia = '$vigusu'";
								$resiniserv = mysqli_query($linkbd,$sqliniserv);
								$rowiniserv = mysqli_fetch_row($resiniserv);
								if($rowiniserv[0] != ''){$valiniserv = $rowiniserv[0];}
								else {$valiniserv = 0;}
								
								$sqliniingre = "SELECT SUM(valor) FROM ccpetinicialvaloringresos WHERE cuenta = '$rowcta[0]' AND vigencia = '$vigusu'";
								$resiniingre = mysqli_query($linkbd,$sqliniingre);
								$rowiniingre = mysqli_fetch_row($resiniingre);
								if($rowiniingre[0] != ''){$valiniingre = $rowiniingre[0];}
								else {$valiniingre = 0;}
								
								$sqladicion = "
								SELECT SUM(T1.valorcsf + T1.valorssf) FROM ccpetadicion_inversion_detalles AS T1 
								INNER JOIN ccpetadicion_inversion AS T2 
								ON T1.codproyecto = T2.id 
								INNER JOIN ccpetacuerdos AS T3
								ON T2.id_acuerdo = T3.id_acuerdo
								WHERE T1.rubro= '$rowcta[0]' AND T3.vigencia = '$vigusu' AND T3.fecha BETWEEN '$fechai' AND '$fechaf'
								GROUP BY T1.rubro";
								$resadicion = mysqli_query($linkbd,$sqladicion);
								$rowadicion = mysqli_fetch_row($resadicion);
								if($rowadicion[0] != ''){$valadicion = $rowadicion[0];}
								else {$valadicion = 0;}
								
								$sqlreduccion = "SELECT SUM(valor) FROM ccpetreducciones WHERE cuenta = '$rowcta[0]' AND vigencia = '$vigusu' AND fecha BETWEEN '$fechai' AND '$fechaf'";
								$resreduccion = mysqli_query($linkbd,$sqlreduccion);
								$rowreduccion = mysqli_fetch_row($resreduccion);
								if($rowreduccion[0] != ''){$valreduccion = $rowreduccion[0];}
								else {$valreduccion = 0;}
								
								$sqltabla = "INSERT INTO usr_session (id,codigocuenta,nombrecuenta,initransp,inicuin,iniservicios, iniingresos,adicion,reduccion) VALUES ('$numid','$rowcta[0]','$rowcta[1]','$valinitransp','$valinicuin', '$valiniserv','$valiniingre','$valadicion','$valreduccion')";
								mysqli_query($linkbd,$sqltabla);
								
								$porcentaje = $c * 100 / $totalcli;
								echo"
								<script>
									progres='".round($porcentaje)."';callprogress(progres);
									document.getElementById('totalcuentas').innerHTML='Resultados Encontrados: $numid / $totalcli';
								</script>";
								flush();
								ob_flush();
								usleep(5);
							}
							$iter = "filas01";
							$iter2 = "filas02";
							$sqlver="SELECT * FROM usr_session ORDER BY id ASC";
							$resver = mysqli_query($linkbd,$sqlver);
							while ($rowver = mysqli_fetch_row($resver))
							{
								$sumaini = $rowver[3] + $rowver[4] + $rowver[5] + $rowver[6];
								$sumatotal = $sumaini + $rowver[7] - $rowver[8];
								if(($sumaini > 0)||($sumatotal > 0))
								{
									echo "
									<tr class=$iter>
										<td>$rowver[1]</td>
										<td>$rowver[2]</td>
										<td style='text-align:right;'>$".number_format($sumaini,2,',','.')."</td>
										<td style='text-align:right;'>$".number_format($sumatotal,2,',','.')."</td>
									</tr>";
									$aux=$iter;
									$iter=$iter2;
									$iter2=$aux;
									fputs($Descriptor1, "D;".$rowver[1].";".$sumaini.";".$sumatotal. "\r\n");
									fputs($Descriptor2, "D\t".$rowver[1]."\t".$sumaini."\t".$sumatotal."\r\n");
								}
							}
							echo "
								</table>
							</div>
							";
							fclose($Descriptor1);
							fclose($Descriptor2);
							echo "<script>document.getElementById('progreso').style.display='none';</script>";
							
						}break;
						case 2: //	EJECUCION INGRESOS
						{
							unset ($numerocuenta,$nombrecuenta,$varcpc,$varnorma1,$varnorma2,$varnorma3,$varnorma4,$valdestiesp, $varfuentes,$vartercerochip,$varpolpublicas,$valrecactualscf,$valrecactualccf,$valrecanteriorscf, $valrecanteriorccf,$valtotalcuenta);
							$numid=$c=$idtemporal=0;
							$namearch = "archivos/".$_SESSION['usuario']."informecgr".$fec.".csv";
							$Descriptor1 = fopen($namearch, "w+");
							$namearch2 = "archivos/".$informes[$_POST['reporte']].".txt";
							$Descriptor2 = fopen($namearch2, "w+");
							echo "
							<div class='subpantallap' style='height:66.5%; width:99.6%;'>
								<table class='inicio' align='center' '>
									<tr>
										<td colspan='16' class='titulos'>.: F50.2  EJECUCI&Oacute;N DE INGRESOS:</td>
									</tr>
									<tr>
										<td style='width:20%;' id='totalcuentas'>Resultados Encontrados:</td>
										<td colspan='3'>
											<div id='progreso' class='ProgressBar' style='display:none; float:left'>
												<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
												<div id='getProgressBarFill'></div>
											</div>
										</td>
									</tr>
									<tr>
										<td class='titulos2' colspan='2'>&Aacute;RBOL DE CONCEPTOS</td>
										<td class='titulos2'>CPC</td>
										<td class='titulos2'>APLICA DESTINACIÓN ESPECIFICA</td>
										<td class='titulos2'>TIPO DE NORMA QUE DEFINE LA DESTINACION</td>
										<td class='titulos2'>NUMERO DE LA NORMA</td>
										<td class='titulos2'>FECHA DE LA NORMA</td>
										<td class='titulos2'>VALOR DESTINACION ESPECIFICA</td>
										<td class='titulos2'>FUENTES DE FINANCIACION</td>
										<td class='titulos2'>TERCEROS (CODIGO CHIP)</td>
										<td class='titulos2'>POLITICA PUBLICA</td>
										<td class='titulos2'>RECAUDO DE VIGENCIA ACTUAL SIN SITUACION DE FONDOS</td>
										<td class='titulos2'>RECAUDO DE VIGENCIA ACTUAL CON SITUACIÓN DE FONDOS</td>
										<td class='titulos2'>RECAUDO DE VIGENCIA ANTERIOR SIN SITUACION DE FONDOS</td>
										<td class='titulos2'>RECAUDO DE VIGENCIA ANTERIOR CON SITUACION DE FONDOS</td>
										<td class='titulos2'>TOTAL RECAUDO</td>
									</tr>";
							$mes1 = substr($_POST['periodo'], 1, 2);
							$mes2 = substr($_POST['periodo'], 3, 2);
							$_POST['fecha'] = "01/01/$vigusu";
							$_POST['fecha2'] = intval(date("t", $mes2))."/$mes2/$vigusu";
							ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha'], $fecha);
							$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
							ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fecha2'], $fecha);
							$fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
	
							fputs($Descriptor1, "S;".$_POST['codent'].";".$_POST['periodo'].";".$vigusu.";B_EJECUCION_DE_INGRESOS\r\n");
							fputs($Descriptor1, "S;Codigo;Recurso;Origen;Destino;Situacion de fondos; No Reg Recaudos;Entidad Reciproca; Acto Admin; Recaudos;Devoluciones; Reversion Recaudos;Recaudos Vig Anteriores; REVERSION DE RECAUDOS DE VIGENCIAS ANT. (Dif de ingresos tributarios)\r\n");
							fputs($Descriptor2, "S\t".$_POST['codent']."\t".$_POST['periodo']."\t".$vigusu. "\tB_EJECUCION_DE_INGRESOS\r\n");
							
							$sqlr = "DROP TABLE usr_session";
							mysqli_query($linkbd,$sqlr);
							$sqlr = "CREATE TEMPORARY TABLE usr_session (id int(11), codigocuenta varchar(100), nombrecuenta varchar(200), cpc varchar(100), aplicadestinacion varchar(2),tiponorma int(11), numeronorma varchar(50), fechanorma date, valordestinacionesp double, fuente varchar(10), tercerochip varchar(10), politicapublica varchar(10), recaudoactualscf double, recaudoactualccf double, recaudoanteriorscf double, recaudoanteriorccf double, totalrecaudo double)";
							mysqli_query($linkbd,$sqlr);
							
							$sqlcta ="SELECT codigo, nombre FROM cuentasingresosccpet WHERE municipio=1 AND version = '$maxVersion' AND tipo = 'C' ORDER BY id ASC";
							$rescta = mysqli_query($linkbd,$sqlcta);
							$totalcli=mysqli_num_rows($rescta);
							while ($rowcta = mysqli_fetch_row($rescta))
							{
								$numid++;
								$c++;
								$sqlnormas = "SELECT aplicade,tiponorma,numeronorma,fechanorma FROM ccpecuentastiponormas WHERE cuenta = '$rowcta[0]' AND estado='S'";
								$resnormas = mysqli_query($linkbd,$sqlnormas);
								$rownormas = mysqli_fetch_row($resnormas);
								$sqlreccaja="
								SELECT prc.valor, prc.fuente, prc.productoservicio
								FROM pptorecibocajappto AS prc
								INNER JOIN tesoreciboscaja AS trc
								ON trc.id_recibos = prc.idrecibo AND prc.cuenta = '$rowcta[0]'
								WHERE prc.vigencia = '$vigusu' AND NOT(trc.estado = 'N' OR trc.estado = 'R') AND NOT(prc.tipo = 'R' OR prc.tipo = 'P') AND trc.fecha BETWEEN '$fechai' AND '$fechaf'";//1
								$resreccaja = mysqli_query($linkbd, $sqlreccaja);
								while ($rowreccaja=mysqli_fetch_row($resreccaja))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									if($rowreccaja[2]!=''){$varcpc[]=$rowreccaja[2];}
									{$varcpc[]='NO APLICA';}
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($rowreccaja[1]!=''){$varfuentes[]=$rowreccaja[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowreccaja[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowreccaja[0];
								}
								$sqlsinreccaja="
								SELECT psrc.valor, psrc.fuente, psrc.productoservicio
								FROM pptosinrecibocajappto AS psrc
								INNER JOIN tesosinreciboscaja AS tsrc
								ON tsrc.id_recibos = psrc.idrecibo AND psrc.cuenta = '$rowcta[0]'
								WHERE psrc.vigencia = '$vigusu' AND NOT(tsrc.estado = 'N' OR tsrc.estado = 'R') AND tsrc.fecha BETWEEN '$fechai' AND '$fechaf'";//2
								$ressinreccaja=mysqli_query($linkbd, $sqlsinreccaja);
								while ($rowsinreccaja=mysqli_fetch_row($ressinreccaja))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									if($rowsinreccaja[2]!=''){$varcpc[]=$rowsinreccaja[2];}
									{$varcpc[]='NO APLICA';}
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($rowsinreccaja[1]!=''){$varfuentes[]=$rowsinreccaja[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowsinreccaja[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowsinreccaja[0];
								}
								$sqlingssf="
								SELECT pissf.valor
								FROM pptoingssf AS pissf
								INNER JOIN tesossfingreso_cab AS tissf
								ON pissf.idrecibo = tissf.id_recaudo AND pissf.cuenta = '$rowcta[0]'
								WHERE pissf.vigencia = '$vigusu' AND NOT(tissf.estado = 'N' OR tissf.estado = 'R') AND tissf.vigencia = '$vigusu' AND tissf.fecha BETWEEN '$fechai' AND '$fechaf'";//3
								$resingssf=mysqli_query($linkbd, $sqlingssf);
								while ($rowingssf=mysqli_fetch_row($resingssf))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowingssf[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowingssf[0];
								}
								$sqlnotasban="
								SELECT pnb.valor
								FROM pptonotasbanppto AS pnb
								INNER JOIN tesonotasbancarias_cab AS tnp
								ON tnp.id_comp = pnb.idrecibo AND pnb.cuenta = '$rowcta[0]'
								WHERE pnb.vigencia = '$vigusu' AND NOT(tnp.estado = 'R' OR tnp.estado = 'N') AND tnp.vigencia = '$vigusu' AND tnp.fecha BETWEEN '$fechai' AND '$fechaf'";//4
								$resnotasban=mysqli_query($linkbd, $sqlnotasban);
								while ($rownotasban=mysqli_fetch_row($resnotasban))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rownotasban[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rownotasban[0];
								}
								$sqlrecatrans="
								SELECT pitp.valor, pitp.fuente, pitp.productoservicio
								FROM pptoingtranppto AS pitp
								INNER JOIN tesorecaudotransferencia AS titp
								ON pitp.idrecibo = titp.id_recaudo AND pitp.cuenta = '$rowcta[0]'
								WHERE pitp.vigencia = '$vigusu' AND NOT(titp.estado = 'N' OR titp.estado = 'R') AND titp.fecha BETWEEN '$fechai' AND '$fechaf' ";//5
								$resrecatrans=mysqli_query($linkbd, $sqlrecatrans);
								while ($rowrecatrans=mysqli_fetch_row($resrecatrans))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									if($rowrecatrans[2]!=''){$varcpc[]=$rowrecatrans[2];}
									{$varcpc[]='NO APLICA';}
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($rowrecatrans[1]!=''){$varfuentes[]=$rowrecatrans[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowrecatrans[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowrecatrans[0];
								}
								$sqlrecatransgr="
								SELECT pitp.valor
								FROM pptoingtranpptosgr AS pitp
								INNER JOIN tesorecaudotransferenciasgr AS titp
								ON pitp.idrecibo = titp.id_recaudo AND pitp.cuenta = '$rowcta[0]'
								WHERE pitp.vigencia = '$vigusu' AND NOT(titp.estado = 'N' OR titp.estado = 'R') AND titp.fecha BETWEEN '$fechai' AND '$fechaf' ";//6
								$resrecatransgr=mysqli_query($linkbd, $sqlrecatransgr);
								while ($rowrecatransgr=mysqli_fetch_row($resrecatransgr))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowrecatransgr[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowrecatransgr[0];
								}
								$sqlretencionE="
								SELECT prc.valor, prc.fuente, prc.productoservicio
								FROM pptoretencionpago AS prc
								INNER JOIN tesoegresos AS trc 
								ON trc.id_egreso = prc.idrecibo AND prc.cuenta = '$rowcta[0]'
								WHERE prc.vigencia = '$vigusu' AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$fechai' AND '$fechaf' AND trc.tipo_mov = '201' AND prc.tipo = 'egreso' AND NOT EXISTS (SELECT 1 FROM tesoegresos tra WHERE tra.id_egreso = trc.id_egreso AND tra.tipo_mov = '401') ";//7
								$resretencionE=mysqli_query($linkbd, $sqlretencionE);
								while ($rowretencionE=mysqli_fetch_row($resretencionE))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									if($rowretencionE[2]!=''){$varcpc[]=$rowretencionE[2];}
									{$varcpc[]='NO APLICA';}
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($rowretencionE[1]!=''){$varfuentes[]=$rowretencionE[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowretencionE[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowretencionE[0];
								}
								$sqlretencionO="
								SELECT prc.valor, prc.fuente, prc.productoservicio
								FROM pptoretencionpago AS prc
								INNER JOIN tesoordenpago AS trc 
								ON trc.id_orden = prc.idrecibo AND prc.cuenta = '$rowcta[0]'
								WHERE AND prc.vigencia = '$vigusu' AND NOT(trc.estado='N') AND trc.fecha BETWEEN '$fechai' AND '$fechaf' AND trc.tipo_mov = '201' AND prc.tipo = 'orden' AND NOT EXISTS (SELECT 1 FROM tesoordenpago tca WHERE tca.id_orden = trc.id_orden  AND tca.tipo_mov = '401') ";//8
								$resretencionO=mysqli_query($linkbd, $sqlretencionO);
								while ($rowretencionO=mysqli_fetch_row($resretencionO))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									if($rowretencionO[2]!=''){$varcpc[]=$rowretencionO[2];}
									{$varcpc[]='NO APLICA';}
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($rowretencionO[1]!=''){$varfuentes[]=$rowretencionO[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowretencionO[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowretencionO[0];
								}
								$sqlsuperavit="
								SELECT psd.valor
								FROM pptosuperavit AS ps
								INNER JOIN pptosuperavit_detalle AS psd
								ON ps.consvigencia = psd.consvigencia AND psd.cuenta = '$rowcta[0]';
								WHERE psd.vigencia = '$vigusu' AND NOT(ps.estado = 'N' OR psd.estado = 'R') AND ps.fecha BETWEEN '$fechai' AND '$fechaf' ";//9
								$ressuperavit=mysqli_query($linkbd, $sqlsuperavit);
								while ($rowsuperavit=mysqli_fetch_row($ressuperavit))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowsuperavit[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowsuperavit[0];
								}
								$sqlreservas="
								SELECT psd.valor
								FROM pptoreservas ps
								INNER JOIN pptoreservas_det psd
								ON ps.consvigencia = psd.consvigencia AND psd.cuenta = '$rowcta[0]'
								WHERE psd.vigencia = '$vigusu' AND NOT(ps.estado = 'N' OR psd.estado = 'R') AND ps.fecha BETWEEN '$fechai' AND '$fechaf'";//10
								$resreservas=mysqli_query($linkbd, $sqlreservas);
								while ($rowreservas=mysqli_fetch_row($resreservas))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowreservas[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowreservas[0];
								}
								$sqlingpresu="
								SELECT SUM(psd.valor)
								FROM pptoingresopresupuesto AS ps
								INNER JOIN pptoingresopresupuesto_det AS psd
								ON ps.consvigencia = psd.consvigencia AND psd.cuenta = '$rowcta[0]'
								WHERE psd.vigencia = '$vigusu' AND NOT(ps.estado = 'N' OR psd.estado='R') AND ps.fecha BETWEEN '$fechai' AND '$fechaf'";//11
								$resingpresu=mysqli_query($linkbd, $sqlingpresu);
								while ($rowingpresu=mysqli_fetch_row($resingpresu))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowingpresu[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowingpresu[0];
								}
								$sqlsp="
								SELECT TB2.valor
								FROM tesosinreciboscajasp AS TB1
								INNER JOIN pptosinrecibocajaspppto AS TB2
								ON TB1.id_recibos = TB2.idrecibo AND TB1.vigencia = TB2.vigencia AND TB2.cuenta = '$rowcta[0]'
								WHERE TB1.estado = 'S' AND TB2.vigencia = '$vigusu' AND TB1.fecha BETWEEN '$fechai' AND '$fechaf' ";//12
								$ressp=mysqli_query($linkbd, $sqlsp);
								while ($rowsp=mysqli_fetch_row($ressp))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowsp[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowsp[0];
								}
								$sqlrsp="
								SELECT T1.valor
								FROM servreciboscaja_det AS T1
								INNER JOIN servreciboscaja AS T2
								ON T2.id_recibos = T1.id_recibos AND T1.cuentapres = '$rowcta[0]'
								WHERE T2.estado = 'S' AND T2.vigencia = '$vigusu' AND T2.fecha BETWEEN '$fechai' AND '$fechaf'";//13
								$resrsp=mysqli_query($linkbd, $sqlrsp);
								while ($rowrsp=mysqli_fetch_row($resrsp))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									$varfuentes[]='NO APLICA';
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowrsp[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowrsp[0];
								}
								$sqlavit = "
								SELECT tsad.valor, tsad.fuente
								FROM tesosuperavit AS tsa
								INNER JOIN tesosuperavit_det AS tsad
								ON tsa.id = tsad.id_tesosuperavit AND tsad.rubro = '$rowcta[0]'
								WHERE tsa.estado = 'S' AND tsa.vigencia = '$vigusu' AND tsa.fecha BETWEEN '$fechai' AND '$fechaf'";//14
								$resavit=mysqli_query($linkbd, $sqlavit);
								while ($rowavit=mysqli_fetch_row($resavit))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($resavit[1]!=''){$varfuentes[]=$resavit[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$resavit[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$resavit[0];
								}
								$sqlReservas = "
								SELECT tsad.valor,tsad.fuente
								FROM tesoreservas AS tsa
								INNER JOIN tesoreservas_det AS tsad
								ON tsa.id = tsad.id_reserva AND tsad.rubro = '$rowcta[0]'
								WHERE tsa.estado = 'S' AND tsa.vigencia = '$vigusu' AND tsa.fecha BETWEEN '$fechai' AND '$fechaf'";//15
								$resReservas=mysqli_query($linkbd, $sqlReservas);
								while ($rowReservas=mysqli_fetch_row($resReservas))
								{
									$numerocuenta[]=$rowcta[0];
									$nombrecuenta[]=$rowcta[1];
									$varcpc[]='NO APLICA';
									$varnorma1[]=$rownormas[0];
									$varnorma2[]=$rownormas[1];
									$varnorma3[]=$rownormas[2];
									$varnorma4[]=$rownormas[3];
									$valdestiesp[]='';
									if($rowReservas[1]!=''){$varfuentes[]=$rowReservas[1];}
									else {$varfuentes[]='NO APLICA';}
									$vartercerochip[]='';
									$varpolpublicas[]='';
									$valrecactualscf[]=0;
									$valrecactualccf[]=$rowReservas[0];
									$valrecanteriorscf[]=0;
									$valrecanteriorccf[]=0;
									$valtotalcuenta[]=$rowReservas[0];
								}
								
								$porcentaje = $c * 100 / $totalcli;
								echo"
								<script>
									progres='".round($porcentaje)."';callprogress(progres);
									document.getElementById('totalcuentas').innerHTML='Recolectando Información: $numid / $totalcli';
								</script>";
								flush();
								ob_flush();
								usleep(5);
							}
							$iter = "zebra1";
							$iter2 = "zebra2";
							$c=0;
							$totalcli=count($numerocuenta);
							for($xx=0;$xx<$totalcli;$xx++)
							{
								$c++;
								$idtemporal++;
								$sqltabla2 = "INSERT INTO usr_session (id,codigocuenta,nombrecuenta,cpc,aplicadestinacion,tiponorma, numeronorma,fechanorma,valordestinacionesp,fuente,tercerochip,politicapublica,recaudoactualscf, recaudoactualccf, recaudoanteriorscf,recaudoanteriorccf,totalrecaudo) VALUES ('$idtemporal','$numerocuenta[$xx]','$nombrecuenta[$xx]','$varcpc[$xx]','$varnorma1[$xx]', '$varnorma2[$xx]','$varnorma3[$xx]','$varnorma4[$xx]','$valdestiesp[$xx]','$varfuentes[$xx]','$vartercerochip[$xx]','$varpolpublicas[$xx]','$valrecactualscf[$xx]','$valrecactualccf[$xx]','$valrecanteriorscf[$xx]', '$valrecanteriorccf[$xx]','$valtotalcuenta[$xx]')";
								mysqli_query($linkbd,$sqltabla2);
								$porcentaje = $c * 100 / $totalcli;
								echo"
								<script>
									progres='".round($porcentaje)."';callprogress(progres);
									document.getElementById('totalcuentas').innerHTML='Procesando Información $c / $totalcli';
								</script>";
								flush();
								ob_flush();
								usleep(1);
							}
							$c=0;
							$sqlver="SELECT id,codigocuenta,nombrecuenta,cpc,aplicadestinacion,tiponorma,numeronorma,fechanorma, SUM(valordestinacionesp),fuente,tercerochip,politicapublica,SUM(recaudoactualscf), SUM(recaudoactualccf), SUM(recaudoanteriorscf),SUM(recaudoanteriorccf),SUM(totalrecaudo) FROM usr_session GROUP BY codigocuenta,cpc,fuente ORDER BY id ASC";
							$resver = mysqli_query($linkbd,$sqlver);
							$totalcli=mysqli_num_rows($resver);
							while ($rowver = mysqli_fetch_row($resver))
							{
								$c++;
								$porcentaje = $c * 100 / $totalcli;
								switch ($rowver[5])
								{
									case "0":	$tiponorma="No Aplica";break;
									case "1":	$tiponorma="Decreto";break;
									case "2":	$tiponorma="Acuerdo";break;
									case "3":	$tiponorma="Ordenanza";break;
									case "4":	$tiponorma="Resolución";
								}
								$fechapartes = explode('-', $rowver[7]);
								$fechainforme = "$fechapartes[2]-$fechapartes[1]-$fechapartes[0]";
								echo "
								<tr class=$iter>
									<td style='width:10%;'>$rowver[1]</td>
									<td>$rowver[2]</td>
									<td>$rowver[3]</td>
									<td>$rowver[4]</td>
									<td>$tiponorma</td>
									<td>$rowver[6]</td>
									<td>$fechainforme</td>
									<td>$rowver[8]</td>
									<td>$rowver[9]</td>
									<td>$rowver[10]</td>
									<td>$rowver[11]</td>
									<td style='text-align:right;'>$".number_format($rowver[12],2,',','.')."</td>
									<td style='text-align:right;'>$".number_format($rowver[13],2,',','.')."</td>
									<td style='text-align:right;'>$".number_format($rowver[14],2,',','.')."</td>
									<td style='text-align:right;'>$".number_format($rowver[15],2,',','.')."</td>
									<td style='text-align:right;'>$".number_format($rowver[16],2,',','.')."</td>
								</tr>
								<script>
									progres='".round($porcentaje)."';callprogress(progres);
									document.getElementById('totalcuentas').innerHTML='Visualizar Información $c / $totalcli';
								</script>";
								flush();
								ob_flush();
								usleep(1);
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
								fputs($Descriptor1, "D;".$rowver[1].";".$rowver[3].";".$rowver[4].";".$rowver[5].";".$rowver[6].";". $fechainforme.";".$rowver[8].";".$rowver[9].";".$rowver[10].";".$rowver[11].";".$rowver[12].";".$rowver[13]. ";".$rowver[14].";".$rowver[15].";".$rowver[16]."\r\n");
								fputs($Descriptor2, "D\t".$rowver[1]."\t".$rowver[3]."\t".$rowver[4]."\t".$rowver[5]."\t".$rowver[6]."\t". $fechainforme."\t".$rowver[8]."\t".$rowver[9]."\t".$rowver[10]."\t".$rowver[11]."\t".$rowver[12]."\t". $rowver[13]."\t".$rowver[14]."\t".$rowver[15]."\t".$rowver[16]."\r\n");
							}
							echo "
								</table>
							</div>";
							fclose($Descriptor1);
							fclose($Descriptor2);
							echo "<script>document.getElementById('progreso').style.display='none';</script>";
							/*

								
								if ($codigo != '' && $vitot != '0' && $codigo != '-1' && $recurso != '-1')
								{
									echo "<tr class='$iter'><td >$codigo</td><td >$recurso</td><td >$origen</td><td>$destino</td><td >$situacion</td><td >1</td><td >$tercero</td><td >1</td><td >" . number_format($vitot, "2", ",", ".") . "</td><td >0</td><td >0</td><td>0</td><td >0</td></tr>";
									$aux = $iter;
									$iter = $iter2;
									$iter2 = $aux;
									fputs($Descriptor1, "D;" . $codigo . ";" . $recurso . ";" . $origen . ";" . $destino . ";" . $situacion . ";1;" . $tercero . ";1;" . round($vitot) . ";0;0;0;0\r\n");
									fputs($Descriptor2, "D\t" . $codigo . "\t" . $recurso . "\t" . $origen . "\t" . $destino . "\t" . $situacion . "\t1\t" . $tercero . "\t1\t" . round($vitot) . "\t0\t0\t0\t0\r\n");
								}
							*/
							echo "</table>";
							
							fclose($Descriptor1);
							fclose($Descriptor2);
							break;
						}
                    case 3:  //PROGRAMACION DE GASTOS
                        $namearch = "archivos/" . $_SESSION[usuario] . "informecgr" . $fec . ".csv";
                        $Descriptor1 = fopen($namearch, "w+");
                        $namearch2 = "archivos/" . $informes[$_POST[reporte]] . ".txt";
                        $Descriptor2 = fopen($namearch2, "w+");
                        echo "<table class='inicio' align='center' '>
			<tr>
			<td colspan='16' class='titulos'>.: F50.1  PROGRAMACI&Oacute;N DE INGRESOS:</td>
			</tr>
			<tr>
			<td colspan='5'>Resultados Encontrados: $ntr</td>
			</tr>
			<tr>
			<td class='titulos2' >Codigo</td>
			<td class='titulos2' >Recurso</td>
			<td class='titulos2'>Origen</td>
			<td class='titulos2' >Destino</td>
			<td class='titulos2'>Finalidad</td>
			<td class='titulos2'>Inicial</td>
			<td class='titulos2'>Adicion</td>
			<td class='titulos2'>Reduccion</td>
			<td class='titulos2'>Cancelaciones</td>
			<td class='titulos2'>Creditos</td>
			<td class='titulos2'>Contracreditos</td>
			<td class='titulos2'>Aplazamiento</td>
			<td class='titulos2'>Desplazamiento</td>
			<td class='titulos2'>Definitivo</td>
			<td class='titulos2'>Disponibilidades</td></tr>";

                        $mes1 = substr($_POST[periodo], 1, 2);
                        $mes2 = substr($_POST[periodo], 3, 2);
                        $_POST[fecha] = '01/01/' . $vigusu;
                        $_POST[fecha2] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $vigusu;

                        ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha], $fecha);
                        $fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2], $fecha);
                        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

                        $linkbd = conectar_bd();
                        $sqlr1 = "select codcontaduria from configbasica";
                        $res1 = mysql_query($sqlr1, $linkbd);
                        $rowr = mysql_fetch_row($res1);
                        $res1 = $rowr[0];

                        $sqlr = "create  temporary table usr_session (id int(11),codigo varchar(100),recurso varchar(10),origen varchar(10),destino varchar(10),finalidad varchar(10),acto varchar(10),inicial double,adicion double,reduccion double,creditos double,contracreditos double,definitivo double,cdps double)";
                        mysql_query($sqlr, $linkbd);

                        $sqlr2 = "Select distinct cuenta, tipo, vigencia, vigenciaf from pptocuentas 
	where clasificacion NOT LIKE '%ingresos%' and  (vigencia='" . $vigusu . "' or vigenciaf='$vigusu') and (tipo='Auxiliar' OR tipo='auxiliar') order by cuenta";

                        $pctas = [];
                        $tpctas = [];
                        $pctasvig1 = [];
                        $pctasvig2 = [];
                        $cuentanp = [];
                        $acum = 0;
                        $i = 0;
                        $rescta = mysql_query($sqlr2, $linkbd);
                        while ($row = mysql_fetch_row($rescta))
                        {
                            if ($row[0] != "")
                            {
                                $pctas[] = $row[0];
                                $tpctas[$row[0]] = $row[1];
                                $pctasvig1[$row[0]] = $row[2];
                                $pctasvig2[$row[0]] = $row[3];
                            }
                        }
                        mysql_free_result($rescta);

                        $i = 0;
                        fputs($Descriptor1, "S;" . $_POST[codent] . ";" . $_POST[periodo] . ";" . $vigusu . ";PROGRAMACIONDEGASTOS\r\n");
                        fputs($Descriptor1, "S;Codigo;Recurso;Origen;Destino;Finalidad; Inicial;Adicion; Reduccion; Cancelaciones;Creditos; Contracreditos;Aplazamiento; Desplazamiento;Definitivo;Disponibilidades)\r\n");
                        //fputs($Descriptor1,"S;$res1; 1$mesini$mesfinal; $vigusu; PROGRAMACION DE INGRESOS; ".date("Y-m-d")." \r\n");
                        //fputs($Descriptor1,"D; Codigo; Recurso; Origen; Destino; Situacion de Fondos; Acto Admin; Inicial; Adicion; Reduccion; Creditos; Contracredito; Aplazamientos; Desplazamientos; Definitivo\r\n");
                        fputs($Descriptor2, "S\t" . $_POST[codent] . "\t" . $_POST[periodo] . "\t" . $vigusu . "\tPROGRAMACIONDEGASTOS\r\n");
                        //\tfputs($Descriptor2,"S|$res1| 1$mesini$mesfinal| $vigusu| PROGRAMACION DE INGRESOS| ".date("Y-m-d")." \r\n");
                        //fputs($Descriptor2,"D| Codigo| Recurso| Origen| Destino| Situacion de Fondos| Acto Admin| Inicial| Adicion| Reduccion| Creditos| Contracredito| Aplazamientos| Desplazamientos| Definitivo\r\n");
                        for ($x = 0; $x < count($pctas); $x++)
                        {
                            $crit1 = " ";
                            $crit2 = " ";
                            $crit3 = " ";
                            $crit4 = " ";
                            $crit5 = " ";
                            $adicion = 0;
                            $pi = 0;
                            $reduccion = 0;
                            $cuentas = $row[0];


                            //**** codigo
                            $sqlr = "Select distinct cuenta,nombre, sidefclas, sidefrecur, sideforigen, sidefdest, sideftercero, sidefgasto, sidefgastofin, sidefdep, sideffondos  from pptocuentas where cuenta='" . $pctas[$x] . "' and (vigenciaf=$vigusu or vigencia=$vigusu)";
                            //echo $sqlr;
                            $resi = mysql_query($sqlr, $linkbd);
                            $rowi = mysql_fetch_row($resi);
                            $cuenta = $rowi[0];
                            $nomcuenta = $rowi[1];
                            $codigo = $rowi[2];
                            $recurso = $rowi[3];
                            $origen = $rowi[4];
                            $destino = $rowi[5];
                            $situacion = $rowi[10];
                            $finalidad = $rowi[8];
                            $acto = 1;
                            if ($codigo == '' || $codigo == '-1')
                            {
                                $cuentanp[] = $cuenta;
                                //echo $sqlr;
                            }


                            //*****ppto inicial ****************************************************************************************************************************************************
                            $pi = 0;
                            $cdps = 0;
                            $adicion = 0;
                            $reduccion = 0;
                            $definitivo = 0;

                            $arregloCuenta = generaReporteGastos($pctas[$x], $pctasvig1[$pctas[$x]], $fechai, $fechaf, "N", $pctasvig1[$pctas[$x]], $pctasvig1[$pctas[$x]], "S");
                            //****ppto inicial
                            $pi += $arregloCuenta[0];
                            //*** adiciones ***
                            $adicion += $arregloCuenta[1];
                            //*** reducciones ***
                            $reduccion += $arregloCuenta[2];
                            //*** CREDITOS ***
                            $tipo = 0;
                            $tipo1 = 0;
                            $tipo += $arregloCuenta[3];
                            //*** Contracredito ***
                            $tipo1 += $arregloCuenta[4];
                            //*** DISPONIBILIDADES ***
                            $cdps += $arregloCuenta[6];
                            //DEFINITIVOO*****************
                            $definitivo = $arregloCuenta[5];
                            if (empty($pi) || is_null($pi))
                            {
                                $pi = 0;
                            }
                            if (empty($adicion) || is_null($adicion))
                            {
                                $adicion = 0;
                            }
                            if (empty($reduccion) || is_null($reduccion))
                            {
                                $reduccion = 0;
                            }
                            if (empty($tipo) || is_null($tipo))
                            {
                                $tipo = 0;
                            }
                            if (empty($tipo1) || is_null($tipo1))
                            {
                                $tipo1 = 0;
                            }
                            if (empty($cdps) || is_null($cdps))
                            {
                                $cdps = 0;
                            }
                            if (empty($definitivo) || is_null($definitivo))
                            {
                                $definitivo = 0;
                            }
                            $sqlr = "insert into usr_session (id,codigo,recurso,origen,destino,finalidad,acto,inicial,adicion,reduccion,creditos,contracreditos,definitivo,cdps) values($i,'" . $codigo . "','" . $recurso . "','" . $origen . "','" . $destino . "','" . $finalidad . "',''," . $pi . ",$adicion,$reduccion,$tipo,$tipo1,$definitivo,$cdps)";
                            mysql_query($sqlr, $linkbd);
                        }
                        $sqlr = "select DISTINCT codigo,recurso,origen,destino,finalidad,acto,sum(inicial),sum(adicion),sum(reduccion),sum(creditos),sum(contracreditos),sum(definitivo),sum(cdps) from usr_session group by codigo,recurso,origen,destino order by codigo ";
                        $rest = mysql_query($sqlr, $linkbd);
                        $disp = 0;
                        while ($rowt = mysql_fetch_row($rest))
                        {
                            $codigo = $rowt[0];
                            $recurso = $rowt[1];
                            $origen = $rowt[2];
                            $destino = $rowt[3];
                            $finalidad = $rowt[4];
                            $acto = $rowt[5];
                            $pi = $rowt[6];
                            $adicion = $rowt[7];
                            $reduccion = $rowt[8];
                            $credito = $rowt[9];
                            $contracredito = $rowt[10];
                            $definitivo = $rowt[11];
                            $disp = $rowt[12];
                            //$codigo=$rowt[1];
                            if ($codigo != '' && !($definitivo == '0' && $pi == '0' && $adicion == '0' && $reduccion == '0' && $credito == '0' && $contracredito == '0') && $codigo != '-1')
                            {
                                echo "<tr class='$iter'><td >$codigo</td><td >$recurso</td><td >$origen</td><td>$destino</td><td >$finalidad</td><td >" . number_format($pi, "2", ",", ".") . "</td><td >" . number_format($adicion, "2", ",", ".") . "</td><td>" . number_format($reduccion, "2", ",", ".") . "</td><td >0</td><td >" . number_format($credito, "2", ",", ".") . "</td><td>" . number_format($contracredito, "2", ",", ".") . "</td><td >0</td><td>0</td><td >" . number_format($definitivo, "2", ",", ".") . "</td><td >" . number_format($disp, "2", ",", ".") . "</td></tr>";

                                $aux = $iter;
                                $iter = $iter2;
                                $iter2 = $aux;
                                fputs($Descriptor1, "D;" . $codigo . ";" . $recurso . ";" . $origen . ";" . $destino . ";" . $finalidad . ";" . round($pi) . ";" . round($adicion) . ";" . round($reduccion) . ";0;" . round($credito) . ";" . round($contracredito) . ";0;0;" . round($definitivo) . ";" . round($disp) . ";0\r\n");
                                fputs($Descriptor2, "D\t" . $codigo . "\t1\t" . $recurso . "\t" . $origen . "\t" . $destino . "\t" . $finalidad . "\t" . round($pi) . "\t" . round($adicion) . "\t" . round($reduccion) . "\t0\t" . round($credito) . "\t" . round($contracredito) . "\t0\t0\t" . round($definitivo) . "\t" . round($disp) . "\t0\r\n");
                            }
//echo "nr:".$nr;
                        }
                        echo "</table>";
                        for ($d = 0; $d < count($cuentanp); $d++)
                        {
                            echo "<div class='saludo1'>No Parametrizada: $cuentanp[$d]</div>";
                        }
                        fclose($Descriptor1);
                        fclose($Descriptor2);
                        break;

                    case 4:  //PROGRAMACION DE GASTOS - RESERVAS
                        $namearch = "archivos/" . $_SESSION[usuario] . "informecgr" . $fec . ".csv";
                        $Descriptor1 = fopen($namearch, "w+");
                        $namearch2 = "archivos/" . $informes[$_POST[reporte]] . ".txt";
                        $Descriptor2 = fopen($namearch2, "w+");
                        echo "<table class='inicio' align='center' '>
			<tr>
			<td colspan='16' class='titulos'>.: F50.1  PROGRAMACI&Oacute;N DE GASTOS:</td>
			</tr>
			<tr>
			<td colspan='5'>Resultados Encontrados: $ntr</td>
			</tr>
			<tr>
			<td class='titulos2' >Codigo</td>
			<td class='titulos2' >Recurso</td>
			<td class='titulos2'>Origen</td>
			<td class='titulos2' >Destino</td>
			<td class='titulos2'>Finalidad</td>
			<td class='titulos2'>Inicial</td>
			<td class='titulos2'>Adicion</td>
			<td class='titulos2'>Reduccion</td>
			<td class='titulos2'>Cancelaciones</td>
			<td class='titulos2'>Creditos</td>
			<td class='titulos2'>Contracreditos</td>
			<td class='titulos2'>Aplazamiento</td>
			<td class='titulos2'>Desplazamiento</td>
			<td class='titulos2'>Definitivo</td>
			<td class='titulos2'>Disponibilidades</td></tr>";

                        $mes1 = substr($_POST[periodo], 1, 2);
                        $mes2 = substr($_POST[periodo], 3, 2);
                        $_POST[fecha] = '01/01/' . $vigusu;
                        $_POST[fecha2] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $vigusu;

                        ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha], $fecha);
                        $fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2], $fecha);
                        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

                        $linkbd = conectar_bd();
                        $sqlr1 = "select codcontaduria from configbasica";
                        $res1 = mysql_query($sqlr1, $linkbd);
                        $rowr = mysql_fetch_row($res1);
                        $res1 = $rowr[0];

                        $sqlr = "create  temporary table usr_session (id int(11),codigo varchar(100),recurso varchar(10),origen varchar(10),destino varchar(10),finalidad varchar(10),acto varchar(10),inicial double,adicion double,reduccion double,creditos double,contracreditos double,definitivo double,cdps double)";
                        mysql_query($sqlr, $linkbd);

                        $sqlr2 = "Select distinct cuenta, tipo, vigencia, vigenciaf from pptocuentas 
	where clasificacion NOT LIKE '%ingresos%' and  (vigencia='" . $vigusu . "' or vigenciaf='$vigusu') and (tipo='Auxiliar' OR tipo='auxiliar') order by cuenta";
                        //echo "$sqlr2";
                        $pctas = [];
                        $tpctas = [];
                        $pctasvig1 = [];
                        $pctasvig2 = [];
                        $cuentanp = [];
                        $i = 0;
                        $rescta = mysql_query($sqlr2, $linkbd);
                        while ($row = mysql_fetch_row($rescta))
                        {
                            if ($row[0] != "")
                            {
                                $pctas[] = $row[0];
                                $tpctas[$row[0]] = $row[1];
                                $pctasvig1[$row[0]] = $row[2];
                                $pctasvig2[$row[0]] = $row[3];
                            }
                        }
                        mysql_free_result($rescta);

                        $i = 0;
                        fputs($Descriptor1, "S;" . $_POST[codent] . ";" . $_POST[periodo] . ";" . $vigusu . ";PROGRAMACIONDEGASTOS\r\n");
                        fputs($Descriptor1, "S;Codigo;Recurso;Origen;Destino;Finalidad; Inicial;Adicion; Reduccion; Cancelaciones;Creditos; Contracreditos;Aplazamiento; Desplazamiento;Definitivo;Disponibilidades)\r\n");
                        //fputs($Descriptor1,"S;$res1; 1$mesini$mesfinal; $vigusu; PROGRAMACION DE INGRESOS; ".date("Y-m-d")." \r\n");
                        //fputs($Descriptor1,"D; Codigo; Recurso; Origen; Destino; Situacion de Fondos; Acto Admin; Inicial; Adicion; Reduccion; Creditos; Contracredito; Aplazamientos; Desplazamientos; Definitivo\r\n");
                        fputs($Descriptor2, "S\t" . $_POST[codent] . "\t" . $_POST[periodo] . "\t" . $vigusu . "\tPROGRAMACIONDEGASTOS\r\n");
                        //\tfputs($Descriptor2,"S|$res1| 1$mesini$mesfinal| $vigusu| PROGRAMACION DE INGRESOS| ".date("Y-m-d")." \r\n");
                        //fputs($Descriptor2,"D| Codigo| Recurso| Origen| Destino| Situacion de Fondos| Acto Admin| Inicial| Adicion| Reduccion| Creditos| Contracredito| Aplazamientos| Desplazamientos| Definitivo\r\n");
                        for ($x = 0; $x < count($pctas); $x++)
                        {
                            $crit1 = " ";
                            $crit2 = " ";
                            $crit3 = " ";
                            $crit4 = " ";
                            $crit5 = " ";
                            $adicion = 0;
                            $pi = 0;
                            $reduccion = 0;
                            $cuentas = $row[0];


                            //**** codigo
                            $sqlr = "Select distinct cuenta,nombre, sidefclas, sidefrecur, sideforigen, sidefdest, sideftercero, sidefgasto, sidefgastofin, sidefdep, sideffondos  from pptocuentas where cuenta='" . $pctas[$x] . "' and (vigenciaf=$vigusu or vigencia=$vigusu)";
                            //echo $sqlr;
                            $resi = mysql_query($sqlr, $linkbd);
                            $rowi = mysql_fetch_row($resi);
                            $cuenta = $rowi[0];
                            $nomcuenta = $rowi[1];
                            $codigo = $rowi[2];
                            $recurso = $rowi[3];
                            $origen = $rowi[4];
                            $destino = $rowi[5];
                            $situacion = $rowi[10];
                            $finalidad = $rowi[8];
                            $acto = 1;
                            if ($codigo == '' || $codigo == '-1')
                            {
                                $cuentanp[] = $cuenta;
                                //echo $sqlr;
                            }


                            //*****ppto inicial ****************************************************************************************************************************************************
                            $pi = 0;
                            $cdps = 0;
                            $adicion = 0;
                            $reduccion = 0;
                            //$arregloCuenta=generaVectorCuenta($pctas[$x],$pctasvig1[$pctas[$x]],$fechaf);
                            $arregloCuenta = generaReporteGastos($pctas[$x], $pctasvig1[$pctas[$x]], $fechai, $fechaf, "N", $pctasvig1[$pctas[$x]], $pctasvig1[$pctas[$x]], "S");
                            //****ppto inicial
                            $pi += $arregloCuenta[0];
                            //*** adiciones ***
                            $adicion += $arregloCuenta[1];
                            //*** reducciones ***
                            $reduccion += $arregloCuenta[2];
                            //*** CREDITOS ***
                            $tipo = 0;
                            $tipo1 = 0;
                            $tipo += $arregloCuenta[3];
                            //*** Contracredito ***
                            $tipo1 += $arregloCuenta[4];
                            //*** DISPONIBILIDADES ***
                            $cdps += $arregloCuenta[6];
                            //DEFINITIVOO*****************
                            $definitivo = $arregloCuenta[5];


                            $sqlr = "insert into usr_session (id,codigo,recurso,origen,destino,finalidad,acto,inicial,adicion,reduccion,creditos,contracreditos,definitivo,cdps) values($i,'" . $codigo . "','" . $recurso . "','" . $origen . "','" . $destino . "','" . $finalidad . "',''," . $pi . ",$adicion,$reduccion,$tipo,$tipo1,$definitivo,$cdps)";
                            mysql_query($sqlr, $linkbd);
                        }
                        $sqlr = "select DISTINCT codigo,recurso,origen,destino,finalidad,acto,sum(inicial),sum(adicion),sum(reduccion),sum(creditos),sum(contracreditos),sum(definitivo),sum(cdps) from usr_session group by codigo,recurso,origen,destino order by codigo ";
                        $rest = mysql_query($sqlr, $linkbd);
                        $disp = 0;
                        while ($rowt = mysql_fetch_row($rest))
                        {
                            $codigo = $rowt[0];
                            $recurso = $rowt[1];
                            $origen = $rowt[2];
                            $destino = $rowt[3];
                            $finalidad = $rowt[4];
                            $acto = $rowt[5];
                            $pi = $rowt[6];
                            $adicion = $rowt[7];
                            $reduccion = $rowt[8];
                            $credito = $rowt[9];
                            $contracredito = $rowt[10];
                            $definitivo = $rowt[11];
                            $disp = $rowt[12];
                            //$codigo=$rowt[1];
                            if ($codigo != '' && !($definitivo == '0' && $pi == '0' && $adicion == '0' && $reduccion == '0' && $credito == '0' && $contracredito == '0') && $codigo != '-1')
                            {
                                echo "<tr class='$iter'><td >$codigo</td><td >$recurso</td><td >$origen</td><td>$destino</td><td >$finalidad</td><td >" . number_format($pi, "2", ",", ".") . "</td><td >" . number_format($adicion, "2", ",", ".") . "</td><td>" . number_format($reduccion, "2", ",", ".") . "</td><td >0</td><td >" . number_format($credito, "2", ",", ".") . "</td><td>" . number_format($contracredito, "2", ",", ".") . "</td><td >0</td><td>0</td><td >" . number_format($definitivo, "2", ",", ".") . "</td><td >" . number_format($disp, "2", ",", ".") . "</td></tr>";

                                $aux = $iter;
                                $iter = $iter2;
                                $iter2 = $aux;
                                fputs($Descriptor1, "D;" . $codigo . ";" . $recurso . ";" . $origen . ";" . $destino . ";" . $finalidad . ";" . round($pi) . ";" . round($adicion) . ";" . round($reduccion) . ";0;" . round($credito) . ";" . round($contracredito) . ";0;0;" . round($definitivo) . ";" . round($disp) . ";0\r\n");
                                fputs($Descriptor2, "D\t" . $codigo . "\t1\t" . $recurso . "\t" . $origen . "\t" . $destino . "\t" . $finalidad . "\t" . round($pi) . "\t" . round($adicion) . "\t" . round($reduccion) . "\t0\t" . round($credito) . "\t" . round($contracredito) . "\t0\t0\t" . round($definitivo) . "\t" . round($disp) . "\t0\r\n");
                            }
//echo "nr:".$nr;
                        }
                        echo "</table>";
                        for ($d = 0; $d < count($cuentanp); $d++)
                        {
                            echo "<div class='saludo1'>No Parametrizada: $cuentanp[$d]</div>";
                        }
                        fclose($Descriptor1);
                        fclose($Descriptor2);
                        break;


                    case 5: //**EJECUCION DE GASTOS
                        $namearch = "archivos/" . $_SESSION[usuario] . "informecgr" . $fec . ".csv";
                        $Descriptor1 = fopen($namearch, "w+");
                        $namearch2 = "archivos/" . $informes[$_POST[reporte]] . ".txt";
                        $Descriptor2 = fopen($namearch2, "w+");
                        echo "<table class='inicio' align='center' '><tr><td colspan='21' class='titulos'>.: F50.1  EJECUCION DE GASTOS:</td></tr><tr><td colspan='21'>Resultados Encontrados: $ntr</td></tr><tr><td class='titulos2' >Codigo</td><td class='titulos2' >Dependencia</td><td class='titulos2' >Recurso</td><td class='titulos2'>Origen</td><td class='titulos2' >Destino</td><td class='titulos2'>Finalidad Gasto</td><td class='titulos2'>Situacion de Fondos</td><td class='titulos2'>N Registro Compromiso</td><td class='titulos2'>N Registro Obligacion</td><td class='titulos2'>N pago</td><td class='titulos2'>Entidad Reciproca</td><td class='titulos2'>Compromiso con Anticipo Pactados</td><td class='titulos2'>Compromiso sin Anticipo Pactados</td><td class='titulos2'>Reversion Gastos Comprometidos</td><td class='titulos2'>Gastos Obligados</td><td class='titulos2'>Reversion Gastos Obligados</td><td class='titulos2'>Pagos</td><td class='titulos2'>Anulacion Pagos</td><td class='titulos2'>Reservas Presupuestales</td><td class='titulos2'>Cuentas por Pagar</td><td class='titulos2'>Obligaciones Por Ejecutar</td></tr>";

                        $mes1 = substr($_POST[periodo], 1, 2);
                        $mes2 = substr($_POST[periodo], 3, 2);
                        $_POST[fecha] = '01/01/' . $vigusu;
                        $_POST[fecha2] = intval(date("t", $mes2)) . '/' . $mes2 . '/' . $vigusu;

                        ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha], $fecha);
                        $fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        ereg("([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha2], $fecha);
                        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

                        $linkbd = conectar_bd();
                        $sqlr1 = "select codcontaduria from configbasica";
                        $res1 = mysql_query($sqlr1, $linkbd);
                        $rowr = mysql_fetch_row($res1);
                        $res1 = $rowr[0];

                        $sqlr = "create  temporary table usr_session (id int(11),codigo varchar(100),dependencia varchar(100),recurso varchar(10),origen varchar(10),destino varchar(10),finalidad varchar(10),situacion varchar(10),entidad varchar(20),compconant double,compsinant double,revgascomp double,obligacion double,revobligacion double,pagos double,anulapagos double,reservas double,cxp double,obligaxeje double)";
                        mysql_query($sqlr, $linkbd);

                        $sqlr2 = "Select distinct cuenta, tipo, vigencia, vigenciaf,clasificacion from pptocuentas 
	where clasificacion NOT LIKE '%ingresos%' AND clasificacion NOT LIKE '%reservas-gastos%' and  (vigencia='" . $vigusu . "' or vigenciaf='$vigusu') and (tipo='Auxiliar' OR tipo='auxiliar') order by cuenta";
//echo "$sqlr2";
                        $pctas = [];
                        $tpctas = [];
                        $pctasvig1 = [];
                        $pctasvig2 = [];
                        $cuentanp = [];
                        $i = 0;
                        $rescta = mysql_query($sqlr2, $linkbd);
                        while ($row = mysql_fetch_row($rescta))
                        {
                            if ($row[0] != "")
                            {
                                $pctas[] = $row[0];
                                $tpctas[$row[0]] = $row[1];
                                $pctasvig1[$row[0]] = $row[2];
                                $pctasvig2[$row[0]] = $row[3];
                                $clasicuen[$row[0]] = $row[4];
                            }
                        }
                        mysql_free_result($rescta);

                        $i = 0;
                        fputs($Descriptor1, "S;" . $_POST[codent] . ";" . $_POST[periodo] . ";" . $vigusu . ";EJECUCIONDEGASTOS\r\n");
                        fputs($Descriptor1, "S;Codigo;Dependencia;Recurso;Origen;Destino; Finalidad Gasto;Situacion de Fondos; N Registro Compromiso; N Registro Obligacion;N pago; Entidad Reciproca;Compromiso con Anticipo Pactados; Compromiso sin Anticipo Pactados;Reversion Gastos Comprometidos	;Gastos Obligados;Reversion Gastos Obligados;Pagos;Anulacion Pagos;Reservas Presupuestales;Cuentas por Pagar;Obligaciones Por Ejecutar \r\n");
                        //fputs($Descriptor1,"S;$res1; 1$mesini$mesfinal; $vigusu; PROGRAMACION DE INGRESOS; ".date("Y-m-d")." \r\n");
                        //fputs($Descriptor1,"D; Codigo; Recurso; Origen; Destino; Situacion de Fondos; Acto Admin; Inicial; Adicion; Reduccion; Creditos; Contracredito; Aplazamientos; Desplazamientos; Definitivo\r\n");
                        fputs($Descriptor2, "S\t" . $_POST[codent] . "\t" . $_POST[periodo] . "\t" . $vigusu . "\tEJECUCIONDEGASTOS\r\n");
                        //\tfputs($Descriptor2,"S|$res1| 1$mesini$mesfinal| $vigusu| PROGRAMACION DE INGRESOS| ".date("Y-m-d")." \r\n");
                        //fputs($Descriptor2,"D| Codigo| Recurso| Origen| Destino| Situacion de Fondos| Acto Admin| Inicial| Adicion| Reduccion| Creditos| Contracredito| Aplazamientos| Desplazamientos| Definitivo\r\n");
                        for ($x = 0; $x < count($pctas); $x++)
                        {
                            $crit1 = " ";
                            $crit2 = " ";
                            $crit3 = " ";
                            $crit4 = " ";
                            $crit5 = " ";
                            $adicion = 0;
                            $pi = 0;
                            $reduccion = 0;
                            $cuentas = $row[0];


                            //**** codigo
                            $sqlr = "Select distinct cuenta,nombre, sidefclas, sidefrecur, sideforigen, sidefdest, sideftercero, sidefgasto, sidefgastofin, sidefdep, sideffondos  ,sidefdep from pptocuentas where cuenta='" . $pctas[$x] . "' and (vigenciaf=$vigusu or vigencia=$vigusu)";

                            //echo $sqlr;
                            $resi = mysql_query($sqlr, $linkbd);
                            $rowi = mysql_fetch_row($resi);
                            $cuenta = $rowi[0];
                            $nomcuenta = $rowi[1];
                            $codigo = $rowi[2];
                            $recurso = $rowi[3];
                            $origen = $rowi[4];
                            $destino = $rowi[5];
                            $finalidad = $rowi[8];
                            $tercero = $rowi[6];
                            $situacion = $rowi[10];
                            $dependencia = $rowi[11];
                            $acto = 1;
                            if ($codigo == '' || $codigo == '-1')
                            {
                                $cuentanp[] = $cuenta;
                                //echo $sqlr;
                            }
                            //*****ppto inicial ********
                            $pi = 0;
                            $oblig = 0;
                            $rps = 0;
                            $pagos = 0;
                            $cxp = 0;
                            $oblxeje = 0;

                            //$arregloCuenta=generaVectorCuenta($pctas[$x],$pctasvig1[$pctas[$x]],$fechaf);
                            $arregloCuenta = generaReporteGastos($pctas[$x], $pctasvig1[$pctas[$x]], $fechai, $fechaf, "N", $pctasvig1[$pctas[$x]], $pctasvig1[$pctas[$x]], "S");
                            $pdef = $arregloCuenta[5];
                            $reser = $arregloCuenta[7] - $arregloCuenta[8];
                            $pagos += $arregloCuenta[9];
                            $oblig += $arregloCuenta[8];
                            $rps += $arregloCuenta[7];
                            $cxp = $oblig - $pagos;
                            $oblxeje = $rps - $oblig;
                            $i += 1;


                            $sqlr = "insert into usr_session (id,codigo,dependencia,recurso,origen,destino,finalidad,situacion,entidad,compconant,compsinant,revgascomp,obligacion ,revobligacion,pagos,anulapagos,reservas,cxp,obligaxeje) values($i,'" . $codigo . "','" . $dependencia . "','" . $recurso . "','" . $origen . "','" . $destino . "','" . $finalidad . "','" . $situacion . "','" . $tercero . "',0," . $rps . ",0,$oblig,0,$pagos,0,0,$cxp,$oblxeje)";
                            mysql_query($sqlr, $linkbd);
                        }
                        $sqlr = "select DISTINCT codigo,dependencia,recurso,origen,destino,finalidad,situacion,entidad,sum(compconant),sum(compsinant),sum(revgascomp),sum(obligacion),sum(revobligacion),sum(pagos),sum(anulapagos),sum(reservas),sum(cxp) ,sum(obligaxeje)  from usr_session group by codigo,dependencia,recurso,origen,destino order by codigo ";
//	$sqlr="select * from usr_session order by codigo ";
                        //echo "<br>".$sqlr;
                        $rest = mysql_query($sqlr, $linkbd);
                        while ($rowt = mysql_fetch_row($rest))
                        {
                            $codigo = $rowt[0];
                            $recurso = $rowt[2];
                            $origen = $rowt[3];
                            $destino = $rowt[4];
                            $situacion = $rowt[6];
                            if ($situacion == '1')
                                $situacion = 'C';
                            else
                                $situacion = 'S';
                            $rpsc = $rowt[8];
                            $rp = $rowt[9];
                            $revrp = $rowt[10];
                            $obliga = $rowt[11];
                            $revobliga = $rowt[12];
                            $pag = $rowt[13];
                            $anpag = $rowt[14];
                            $rese = $rowt[15];
                            $cx = $rowt[16];
                            $oxe = $rowt[17];

                            $finalidad = $rowt[5];
                            $tercero = $rowt[7];
                            if ($tercero == '0')
                            {
                                $tercero = '000000000000000';
                            }
                            $dependencia = $rowt[1];
                            if ($codigo != '' && !($obliga == '0' && $revobliga == '0' && $pag == '0') && $codigo != '-1')
                            {
                                echo "<tr class='$iter'>
				<td >$codigo</td>
				<td >$dependencia</td>
				<td >$recurso</td>
				<td >$origen</td>
				<td>$destino</td>
				<td >$finalidad</td>
				<td >$situacion</td>
				<td >1</td>
				<td >1</td>
				<td >1</td>
				<td >$tercero</td>
				<td >" . number_format($rpsc, "2", ",", ".") . "</td>
				<td >" . number_format($rp, "2", ",", ".") . "</td>
				<td>" . number_format($revrp, "2", ",", ".") . "</td>
				<td >" . number_format($obliga, "2", ",", ".") . "</td>
				<td>" . number_format($revobliga, "2", ",", ".") . "</td>
				<td >$pag</td>
				<td>$anpag</td>
				<td >" . number_format($rese, "2", ",", ".") . "</td>
				<td >" . number_format($cx, "2", ",", ".") . "</td>
				<td >" . number_format($oxe, "2", ",", ".") . "</td>
		</tr>";
                                $aux = $iter;
                                $iter = $iter2;
                                $iter2 = $aux;
                                fputs($Descriptor1, "D;" . $codigo . ";" . $dependencia . ";" . $recurso . ";" . $origen . ";" . $destino . ";" . $finalidad . ";" . $situacion . ";1;1;1;$tercero;" . $rpsc . ";" . $rp . ";" . $revrp . ";" . $obliga . ";" . $revobliga . ";" . $pag . ";" . $anpag . ";" . $rese . ";" . $cx . ";" . $oxe . "\r\n");

                                fputs($Descriptor2, "D\t" . $codigo . "\t1\t" . $dependencia . "\t" . $recurso . "\t" . $origen . "\t" . $destino . "\t" . $finalidad . "\t" . $situacion . "\t1\t1\t1\t" . $tercero . "\t" . $rpsc . "\t" . $rp . "\t" . $revrp . "\t" . $obliga . "\t" . $revobliga . "\t" . $pag . "\t" . $anpag . "\t" . $rese . "\t" . $cx . "\t" . $oxe . "\r\n");
                                //fputs($Descriptor2,"D\t".$codigo."\t1\t".$recurso."\t".$origen."\t".$destino."\t".$situacion."\t1\t".$pi."\t".$adicion."\t".$reduccion."\t".$credito."\t".$contracredito."\t0\t0\t".$definitivo."\t".$disp."\r\n");
                            }
//echo "nr:".$nr;
                        }
                        echo "</table>";
                        for ($d = 0; $d < count($cuentanp); $d++)
                        {
                            echo "<div class='saludo1'>No Parametrizada: $cuentanp[$d]</div>";
                        }
                        fclose($Descriptor1);
                        fclose($Descriptor2);
                        break;


                }
            }
        ?>
    </div>
</form>
</td></tr>
</table>
</body>
</html>
