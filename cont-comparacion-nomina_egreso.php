<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";
	require "funcionesSP.inc.php";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
	date_default_timezone_set("America/Bogota");
	$_POST['fechaini'] = isset($_POST['fechaini']) && $_POST['fechaini'] != "" ? $_POST['fechaini'] : "01/01/".date("Y");
	$_POST['fechafin'] = isset($_POST['fechafin']) && $_POST['fechafin'] != "" ? $_POST['fechafin'] : date("d/m/Y");
?>
<!DOCTYPE >
<html lang="en">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
		<script>
			function generarInforme() {

				var fechaInicial = document.getElementById('fechaini').value;
				var fechaFinal = document.getElementById('fechafin').value;

				if (fechaInicial != '' && fechaFinal != '') {

					if (fechaInicial <= fechaFinal) {

						document.form2.oculto.value='2';
						document.form2.submit();
					}
					else {
						Swal.fire({
							icon: 'warning',
							title: 'Fecha inicial debe ser menor a la fecha final'
						})
					}
				}
				else {
					Swal.fire({
						icon: 'warning',
						title: 'Ingrese ambas fechas'
					})
				}
			}

			function nombrecuenta(){
				document.form2.oculto.value = '3';
				document.form2.submit();
			}
			
			function direccionaComprobante(idCat,tipo_compro,num_compro) {

				window.open("cont-buscacomprobantes.php?idCat="+idCat+"&tipo_compro="+tipo_compro+"&num_compro="+num_compro);
			}

			$(window).load(function () {
				$('#cargando').hide();
			});
		</script>

		<?php

			$scrtop = @ $_GET['scrtop'];
			if($scrtop == "") $scrtop=0;
			echo"<script>
					window.onload=function()
					{
						$('#divdet').scrollTop(".$scrtop.")
					}
				</script>";
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px"/>
		</div>
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("cont");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<a href="#" class="mgbt"><img src="imagenes/add.png"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
					<a href="#" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a href="cont-estadoComprobantesComparacion.php" class="mgbt"><img src="imagenes/iratras.png" title="Atrás"></a>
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
				if($_POST['oculto'] == '') {
					$_POST['agrupado'] = '0';
				}
			?>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="8">Comparación Liquidación de nomina - egresos</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>

				<tr>
					<td  class="tamano01" >Fecha Inicial: </td>
					<td>
						<input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" />
					</td>

					<td class="tamano01" >Fecha Final: </td>
					<td>
						<input type="search" name="fechafin"  id="fechafin" title="DD/MM/YYYY"  value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" />
					</td>

					<td class="tamano01" >Cuenta: </td>
					<td>
						<input type="search" name="ncuenta"  id="ncuenta" value="<?php echo $_POST['ncuenta']; ?>" onKeyUp="return tabular(event,this) " maxlength="9" autocomplete="off" style="text-align: center;" onchange="nombrecuenta()"; />
					</td>
					<td style="width:30%">
						<input type="text" name="nomcuenta"  id="nomcuenta" value="<?php echo $_POST['nomcuenta']; ?>" onKeyUp="return tabular(event,this) " autocomplete="off" style="text-align: center;width:100%" readonly />
					</td>
				</tr>
				<tr>
					<td class="tamano01" >Agrupado: </td>
					<td>
						<select name="agrupado" onKeyUp="return tabular(event,this)" style="width:96%;">
							<?php 
								if($_POST['agrupado'] == '0'){
									echo"<option value='0' SELECTED>NO</option>
									<option value='1'>SI</option>";
								} else {
									echo"<option value='0'>NO</option>
									<option value='1' SELECTED>SI</option>";
								}
							?>
						</select>
					</td>
					<td style="padding-bottom:0px" colspan="4">
						<em class="botonflechaverde" id="filtro" onclick="generarInforme();">Generar Informe</em>
					</td>
				</tr>

				<tr>
					<?php
						echo"
							<td>
								<div id='titulog1' style='display:none; float:left'></div>
								<div id='progreso' class='ProgressBar' style='display:none; float:left'>
									<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
									<div id='getProgressBarFill'></div>
								</div>
							</td>";
					?>
				</tr>
			</table>

			<div class="subpantalla" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden">
				<table class='inicio'>
					<tr>
						<td colspan='90' class='titulos'>Resultados Busqueda:</td>
					</tr>
					<tr class="titulos2" style='text-align:center;'>
						<td >Fecha</td>
						<td >Tipo Comp</td>
						<td >No Comp</td>
						<td >CC</td>
						<td >Tercero</td>
						<td >Detalle</td>
						<td >Saldo Ant.</td>
						<td >Debito</td>
						<td >Credito</td>
						<td >Nuevo Saldo</td>
						<td >Egreso</td>
						<td >Valor</td>
						<td >Diferencia</td>
					</tr>

					<?php
						if(isset($_POST['oculto']) && $_POST['oculto'] == '3'){
							$nc = buscacuenta($_POST['ncuenta']);
							if ($nc != ''){
								echo "<script>document.form2.nomcuenta.value = '$nc';</script>";
							} else {
								echo "<script>document.form2.nomcuenta.value = 'cuenta no disponible';</script>";
							}
						}

						$co="zebra1";
						$co2="zebra2";
						if(isset($_POST['oculto']) && $_POST['oculto'] == '2') {
							$codigoComprobante = 4; // tipo de comprobante - liquidacion Noomina en contabilidad
							$sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
							$rowIdCat = mysqli_fetch_assoc(mysqli_query($linkbd, $sqlIdCat));

							$fec = explode("/", $_POST['fechaini']);
							$fechaInicial = $fec[2].'-'.$fec[1].'-'.$fec[0];
							$fechaf = $fechaInicial;
							$agetra = $fec[2];

							$fechafa = $agetra."-01-01";
							$fechafa2 = mktime(0,0,0,$fec[1],$fec[0],$fec[2]);
							$fechafa2 = date('Y-m-d',$fechafa2-((24*60*60)));

							$fec = explode("/", $_POST['fechafin']);
							$fechaFinal = $fec[2].'-'.$fec[1].'-'.$fec[0];
							$fechaf2 = $fechaFinal;
							$f2 = mktime(0,0,0,$fec[1],$fec[0],$fec[2]);

							$cuentav=array();
							$vncuenta = $_POST['ncuenta'];
							$nconsolidado = '1';
							$ntipocc = 'N';
							$ncierre = '1';
							$ncc = '';
							$nresumido = $_POST['agrupado'];

							$sqlr1 = "SELECT cuentacentral FROM contcuentashomologacion WHERE cuentaexterna = '$vncuenta'";
							$rs = mysqli_query($linkbd, $sqlr1);
							while($row=mysqli_fetch_row($rs)){
								$cuentav[] = $row[0]; 
							}

							if($nconsolidado  == '1'){
								$critcons = "";
							} else {
								$critcons = "AND det.tipo_comp <> 19 ";
							}
							if($nconsolidado  != '1'){
								$critcons2 = "";
								if($ntipocc  == 'N' ){
									$critcons2="";
								} else {
									$sqlrcc = "SELECT id_cc FROM centrocosto WHERE entidad = 'N'";
									$rescc = mysqli_query($linkbd, $sqlrcc);
									while($rowcc = mysqli_fetch_row($rescc)){ 
										$critcons2.= "AND det.centrocosto <> '$rowcc[0]'";
									}
								}
							}

							$sumad=0;
							$sumac=0;
							$inicial = 0;
							$saldant = 0;
							$compinicial = 0;
							$compini = 0;

							if($ncierre == '1'){
								$critconscierre = "";
							} else {
								$critconscierre = "AND det.tipo_comp <> 13 ";
							}

							$condicioninic = "";
							$condicioninic2 = "";
							if((substr($fechaf,0,4) == $agetra)){
								$condicioninic2 = "AND cab.tipo_comp <> '7'";
							}
							$cuentanterior='';
							for($j=0;$j<count($cuentav);$j++){
								$cuentanterior = $cuentanterior."OR det.cuenta='$cuentav[$j]'";
							}

							if(strlen($vncuenta) > 8){
								$sqlr = "SELECT det.cuenta,(SUM(det.valdebito)-SUM(det.valcredito)) AS saldof FROM comprobante_cab cab,comprobante_det det WHERE det.cuenta='$vncuenta' AND det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo  AND cab.estado = '1' AND cab.tipo_comp = '102' $condicioninic $critcons $critcons2 AND det.centrocosto LIKE '%$ncc%' AND det.cuenta != '' GROUP BY det.cuenta ORDER BY cab.tipo_comp, cab.numerotipo,det.id_det ";
								$res = mysqli_query($linkbd, $sqlr);
								$row = mysqli_fetch_row($res);
								$compini = $row[1];
							}

							$sqlr = "SELECT det.cuenta,(sum(det.valdebito)-sum(det.valcredito)) AS saldof FROM comprobante_cab cab,comprobante_det det WHERE det.cuenta = '$vncuenta' AND cab.fecha BETWEEN '' AND '$fechafa2' AND det.tipo_comp = cab.tipo_comp AND (det.valdebito > 0 OR det.valcredito > 0) AND det.numerotipo = cab.numerotipo AND cab.tipo_comp <> '102' AND cab.tipo_comp <> '100' AND cab.tipo_comp <> '101' AND cab.tipo_comp <> '103' and cab.tipo_comp <> '104' AMD cab.estado = '1'  $critcons $critcons2 AND det.centrocosto LIKE '%$ncc%' AND det.cuenta!='' ORDER BY cab.tipo_comp, cab.numerotipo, det.id_det";
							$res = mysqli_query($linkbd, $sqlr);
							$saldoperant = 0;
							while ($row = mysqli_fetch_row($res)){
								$saldoperant = $row[1];
							}

							$saldant = round($compini+$saldoperant,2);
							$compinicial = $saldant;

							$vigFec = explode('-', $fechaf);

							$docReversados = [];
							//Validar comprobantes de reversion
							if($_POST['sinReversion'] == 1){
								//buscar los comprobantes revesados con sus pares

								$sqrlRev = "SELECT tipo_comp, numerotipo FROM comprobante_cab WHERE tipo_comp > 2000 AND fecha between '$fechaf' AND '$fechaf2' AND estado = '1' ORDER BY tipo_comp, numerotipo";
								$resRev = mysqli_query($linkbd, $sqrlRev);
								while($rowRev = mysqli_fetch_row($resRev)){
									array_push($docReversados,"{$rowRev[0]} {$rowRev[1]}");
									array_push($docReversados, ($rowRev[0]-2000)." ".$rowRev[1]);
								}
							}

							$condicionRev = " AND det.id_comp NOT IN ('".implode("','", $docReversados)."') ";
							$condicionIni = "";
							if($vigFec[0] > 2017){
								$condicionIni = "AND cab.tipo_comp <> '7'";
							}

							$fechas = array();
							$vtipocomps = array();
							$tipocomps = array();
							$ncomps = array();
							$ccs = array();
							$terceros = array();
							$nterceros = array();
							$detalles = array();
							$saldanteriores = array();
							$debitos = array();
							$creditos = array();
							$nuevosaldos = array();

							if($nresumido == 1){
								$sqlr = "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, det.cuenta, det.tercero, det.centrocosto, det.detalle, sum(det.valdebito), sum(det.valcredito) 
								FROM comprobante_cab cab,comprobante_det det
								WHERE det.cuenta='$vncuenta' 
								AND  cab.fecha BETWEEN '$fechaf' 
								AND '$fechaf2' 
								AND det.tipo_comp=cab.tipo_comp 
								AND det.numerotipo=cab.numerotipo  
								AND cab.estado='1' $condicionRev $condicionIni 
								AND cab.tipo_comp<>'102' 
								AND cab.tipo_comp<>'103' 
								AND cab.tipo_comp<>'101' 
								$critcons $critcons2 $critconscierre 
								AND det.centrocosto LIKE '%$ncc%' 
								AND det.cuenta!='' 
								GROUP BY cab.numerotipo, cab.tipo_comp 
								ORDER BY cab.fecha ASC ";
							} else {
								$sqlr = "SELECT cab.numerotipo, cab.tipo_comp, cab.fecha, cab.concepto, 
									det.cuenta, det.tercero, det.centrocosto, det.detalle, 
									SUM(det.valdebito) as valdebito, 
									SUM(det.valcredito) as valcredito
								FROM comprobante_cab cab, comprobante_det det 
								WHERE det.cuenta='$vncuenta' 
								AND cab.fecha BETWEEN '$fechaf' AND '$fechaf2' 
								AND det.tipo_comp=cab.tipo_comp 
								AND det.numerotipo=cab.numerotipo  
								AND cab.estado='1' 
								$condicionRev $condicionIni 
								AND cab.tipo_comp<>'102' 
								AND cab.tipo_comp<>'103' 
								AND cab.tipo_comp<>'101' 
								$critcons $critcons2 $critconscierre 
								AND det.centrocosto LIKE '%$ncc%' 
								AND det.cuenta!='' 
								GROUP BY det.tercero, det.id_comp
								HAVING COUNT(DISTINCT det.id_comp) = 1
								ORDER BY cab.fecha ASC , cab.tipo_comp ASC ";
							}
							$res = mysqli_query($linkbd, $sqlr);
							while($row = mysqli_fetch_row($res)){
								$sqlr = "SELECT * FROM tipo_comprobante WHERE codigo = $row[1]";
								$res2 = mysqli_query($linkbd, $sqlr);
								$row2 = mysqli_fetch_row($res2);
								$nt = buscatercero($row[5]); 
								$ns = $saldant + $row[8] - $row[9];
								$nc = buscacuenta($row[4]);
								/* echo "
									<input type='hidden' name='cuentas[]' value='$row[4]'>
									<input type='hidden' name='ncuentas[]' value='$nc'>
									<input type='hidden' name='fechas[]' value='$row[2]'>
									<input type='hidden' name='tipocomps[]' value='$row2[1]'>
									<input type='hidden' name='ncomps[]' value='$row[0]'>
									<input type='hidden' name='ccs[]' value='$row[6]'>
									<input type='hidden' name='terceros[]' value='$row[5]'>
									<input type='hidden' name='nterceros[]' value='$nt'>
									<input type='hidden' name='detalles[]' value='$row[7]'>
									<input type='hidden' name='saldanteriores[]' value='$saldant'>
									<input type='hidden' name='debitos[]' value='$row[8]'>
									<input type='hidden' name='creditos[]' value='$row[9]'>
									<input type='hidden' name='nuevosaldos[]' value='$ns'>"; */

								$fechas[] = $row[2];
								$vtipocomps[] = $row[1];
								$tipocomps[] = $row2[1];
								$ncomps[] = $row[0];
								$ccs[] = $row[6];
								$terceros[] = $row[5];
								$nterceros[] = $nt;
								$detalles[] = $row[7];
								$saldanteriores[] = $saldant;
								$debitos[] = $row[8];
								$creditos[] = $row[9];
								$nuevosaldos[] = $ns;

								$sumad+=$row[8];
								$sumac+=$row[9];
								$saldant=$ns;
							}
							for ($x = 0;$x < count($fechas);$x++){
								if($vtipocomps[$x] == '4' && $vtipocomps[$x] == '17'){
									$estilo = "";
								}else{
									$estilo = "style='background-color: #e6b33d';'";
								}
								echo "
								<tr $estilo>
									<td class='saludo3'>" . $fechas[$x] . "</td>
									<td class='saludo3'>" . $tipocomps[$x] . "</td>
									<td class='saludo3'>" . $ncomps[$x] . "</td>
									<td class='saludo3'>" . $ccs[$x] . "</td>
									<td class='saludo3'>" . $nterceros[$x] . "</td>
									<td class='saludo3'>" . $detalles[$x] . "</td>
									<td class='saludo3'>" . number_format($saldanteriores[$x], 2) . "</td>
									<td class='saludo3'>" . number_format($debitos[$x], 2) . "</td>
									<td class='saludo3'>" . number_format($creditos[$x], 2) . "</td>
									<td class='saludo3'>" . number_format($nuevosaldos[$x], 2) . "</td>";

								if($vtipocomps[$x] == 4){
									

									$sqltn = "SELECT id_solicitud, id_aprob FROM humnomina_aprobado WHERE id_nom = $ncomps[$x] AND estado = 'S'";
									$restn = mysqli_query($linkbd, $sqltn);
									$rowtn = mysqli_fetch_row($restn);
									if($rowtn[0] == 0){
										$idvalida = $ncomps[$x];
									}else{
										$idvalida = $rowtn[1];
									}

									$vnominas = '';
									$valorvk = 0;

									$sqlvl = "SELECT DISTINCT det.id_egreso
									FROM tesoegresosnomina_det det
									INNER JOIN tesoegresosnomina cab
									ON det.id_egreso = cab.id_egreso
									WHERE det.id_orden = '$idvalida' AND det.tercero = '$terceros[$x]' AND cab.estado = 'S'";
									$resvl = mysqli_query($linkbd, $sqlvl);
									while($rowvl = mysqli_fetch_row($resvl)){
										$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
										FROM comprobante_det det
										INNER JOIN comprobante_cab cab
										ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
										WHERE det.tipo_comp = '17' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
										$resvk = mysqli_query($linkbd, $sqlvk);
										$rowvk = mysqli_fetch_row($resvk);
										$valorvk += $rowvk[0] - $rowvk[1];
										if ($vnominas == ''){
											$vnominas = $rowvk[2];
										} else {
											$vnominas = $vnominas . " - " . $rowvk[2];
										}
									}
									$diferencia = $creditos[$x] - $debitos[$x] - $valorvk ;
									echo "
										<td class='saludo3'>" . $vnominas . "</td>
										<td class='saludo3'>" . number_format($valorvk, 2) . "</td>
										<td class='saludo3'>" . number_format($diferencia, 2) . "</td>
									</tr>";
								}else{
									echo "
										<td class='saludo3'> - </td>
										<td class='saludo3'> - </td>
										<td class='saludo3'> - </td>
									</tr>";
								}
							}
						}
					?>

				</table>
			</div>

			<input type="hidden" name="oculto" id="oculto" value="1" />
			<input type="hidden" name="diferencia" id="diferencia" value="0" />
			<input type="hidden" name="codigoComprobante" id="codigoComprobante" value="0">

		</form>

		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>

	</body>
</html>
