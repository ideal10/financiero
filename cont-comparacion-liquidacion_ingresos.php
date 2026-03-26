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

			function despliegamodal2(_valor,_num){
				document.getElementById("bgventanamodal2").style.visibility = _valor;
				if(_valor == "hidden"){
					document.getElementById('ventana2').src = "";
				}else{
					document.getElementById('ventana2').src = "cuentasgral-ventana01.php?objeto=ncuenta&nobjeto=nomcuenta";
				}
			}
			function resaltarFila(idFila, color) {
				var fila = document.getElementById(idFila);
				if (fila) {
					fila.style.backgroundColor = color;
					// Opcional: resaltar también todas las celdas de la fila
					var celdas = fila.getElementsByTagName('td');
					for (var i = 0; i < celdas.length; i++) {
						celdas[i].style.backgroundColor = color;
					}
				}
			}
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
		<div id="cargando" style="position:absolute;left: 46%; bottom: 45%">
			<img src="imagenes/loading.gif" style=" width: 80px; height: 80px"/>
		</div>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr>
				<script>barra_imagenes("cont");</script>
				<?php cuadro_titulos();?>
			</tr>
			<tr>
				<?php menu_desplegable("cont");?>
			</tr>
		</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='cont-comparacion-nomina_egreso.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path></svg>
			</button>
			<button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span class="group-hover:text-white">Agenda</span>
				<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path></svg>
			</button>
			<button type="button" onclick="mypop=window.open('cont-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path></svg>
			</button>
			<button type="button" onclick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
			<span>Exportar PDF</span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512"><!-- !Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path></svg>
			</button>
			<button type="button" onclick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512"><!--!Font Awesome Free 6.5.1 by @fontawesome - https://fontawesome.com License - https://fontawesome.com/license/free Copyright 2024 Fonticons, Inc. --><path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path></svg>
			</button>
			<button type="button" onclick="location.href='cont-estadoComprobantesComparacion.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atras</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path></svg>
			</button>
		</div>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" id="form2" method="post">
		
			<?php
				if($_POST['oculto'] == '') {
					$_POST['agrupado'] = '0';
					$_POST['tipoB'] = '0';
				}
				$configuraciones = [
					'grupo1' => [28, 14],
					'grupo2' => [26, 25],
					'grupo3' => [3, 5],
					'grupo4' => [1, 5],
					'grupo5' => [2, 5],
					'grupo6' => [15, 6]
				];
			?>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="8">Comparación Ingresos Liquidacion - Recibos de caja</td>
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
						<input type="search" name="ncuenta"  id="ncuenta" value="<?php echo $_POST['ncuenta']; ?>" onKeyUp="return tabular(event,this) " maxlength="9" style="text-align: center;" onchange="nombrecuenta()"; onDblClick="despliegamodal2('visible');" class="colordobleclik" autocomplete="off"/>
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
					<td class="tamano01" >Tipo: </td>
					<td>
						<select name="tipoB" onKeyUp="return tabular(event,this)" style="width:96%;">
							<?php 
								echo"<option value='0'";
								if($_POST['tipoB'] == '0'){ 
									echo "SELECTED";
									$grupoSeleccionado = 'grupo0';
								} 
								echo ">0 - Sin Indicador</option>";

								echo"<option value='1'";
								if($_POST['tipoB'] == '1'){ 
									echo "SELECTED";
									$grupoSeleccionado = 'grupo1';
								} 
								echo ">1 - Recaudo Transferencia</option>";

								echo"<option value='2'";
								if($_POST['tipoB'] == '2'){ 
									echo "SELECTED";
									$grupoSeleccionado = 'grupo2';
								} 
								echo ">2 - Ingresos Internos</option>";

								echo"<option value='3'";
								if($_POST['tipoB'] == '3'){ 
									echo "SELECTED";
									$grupoSeleccionado = 'grupo3';
								} 
								echo ">4 - Reconocimiento ICA</option>";

								echo"<option value='4'";
								if($_POST['tipoB'] == '4'){ 
									echo "SELECTED";
									$grupoSeleccionado = 'grupo4';
								} 
								echo ">4 - Reconocimiento Predial</option>";

								echo"<option value='5'";
								if($_POST['tipoB'] == '5'){ 
									echo "SELECTED";
									$grupoSeleccionado = 'grupo5';
								} 
								echo ">5 - Otros Ingresos</option>";

								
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
			<div class="subpantalla" style="height:55%; width:99.6%; margin-top:0px; overflow-x:hidden">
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
						<!-- <td >Saldo Ant.</td> -->
						<td >Debito</td>
						<td >Credito</td>
						<!-- <td >Nuevo Saldo</td> -->
						<td >Recaudo</td>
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

								if(in_array($vtipocomps[$x], $configuraciones[$grupoSeleccionado]) || $grupoSeleccionado == 'grupo0'){
									$estilo_td = "class='saludo3'";

									$idvalida = $ncomps[$x];
									$idStyle = "id = '$vtipocomps[$x]_$idvalida'";
									echo "
									<tr $estilo $idStyle>
										<td $estilo_td>" . $fechas[$x] . "</td>
										<td $estilo_td>" . $tipocomps[$x] . "</td>
										<td $estilo_td>" . $idvalida . "</td>
										<td $estilo_td>" . $ccs[$x] . "</td>
										<td $estilo_td>" . $nterceros[$x] . "</td>
										<td $estilo_td>" . $detalles[$x] . "</td>";
										/* <td $estilo_td>" . number_format($saldanteriores[$x], 2) . "</td> */
									echo"
										<td $estilo_td>" . number_format($debitos[$x], 2) . "</td>
										<td $estilo_td>" . number_format($creditos[$x], 2) . "</td>";
										/* <td $estilo_td>" . number_format($nuevosaldos[$x], 2) . "</td>"; */
									switch ($vtipocomps[$x]){
										case 28:{
											$vnominas = '';
											$valorvk = 0;
											
											$sqlvl = "SELECT id_recaudo
											FROM tesorecaudotransferencia
											WHERE idcomp = '$idvalida' AND estado = 'S'";
											$resvl = mysqli_query($linkbd, $sqlvl);
											while($rowvl = mysqli_fetch_row($resvl)){
												$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
												FROM comprobante_det det
												INNER JOIN comprobante_cab cab
												ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
												WHERE det.tipo_comp = '14' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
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
												<td $estilo_td onmouseover=\"resaltarFila('14_$vnominas', 'yellow')\" onmouseout=\"resaltarFila('14_$vnominas', '')\">" . $vnominas . "</td>
												<td $estilo_td>" . number_format($valorvk, 2) . "</td>
												<td $estilo_td>" . number_format($diferencia, 2) . "</td>
											</tr>";

										}break;

										case 26:{
											$vnominas = '';
											$valorvk = 0;
											$sqlvl = "SELECT id_recibos
											FROM tesosinreciboscaja
											WHERE id_recaudo = '$idvalida' AND estado = 'S'";
											$resvl = mysqli_query($linkbd, $sqlvl);
											while($rowvl = mysqli_fetch_row($resvl)){
												$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
												FROM comprobante_det det
												INNER JOIN comprobante_cab cab
												ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
												WHERE det.tipo_comp = '25' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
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
												<td $estilo_td onmouseover=\"resaltarFila('25_$vnominas', 'yellow')\" onmouseout=\"resaltarFila('14_$vnominas', '')\">" . $vnominas . "</td>
												<td $estilo_td>" . number_format($valorvk, 2) . "</td>
												<td $estilo_td>" . number_format($diferencia, 2) . "</td>
											</tr>";

										}break;

										case 3:{
											$vnominas = '';
											$valorvk = 0;
											$sqlvl = "SELECT id_recibos
											FROM tesoreciboscaja
											WHERE id_recaudo = '$idvalida' AND tipo = '2' AND estado = 'S'";
											$resvl = mysqli_query($linkbd, $sqlvl);
											while($rowvl = mysqli_fetch_row($resvl)){
												$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
												FROM comprobante_det det
												INNER JOIN comprobante_cab cab
												ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
												WHERE det.tipo_comp = '5' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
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
												<td $estilo_td onmouseover=\"resaltarFila('14_$vnominas', 'yellow')\" onmouseout=\"resaltarFila('5_$vnominas', '')\">" . $vnominas . "</td>
												<td $estilo_td>" . number_format($valorvk, 2) . "</td>
												<td $estilo_td>" . number_format($diferencia, 2) . "</td>
											</tr>";

										}break;

										case 1:{
											$vnominas = '';
											$valorvk = 0;
											$sqlvl = "SELECT id_recibos
											FROM tesoreciboscaja
											WHERE id_recaudo = '$idvalida' AND tipo = '1' AND estado = 'S'";
											$resvl = mysqli_query($linkbd, $sqlvl);
											while($rowvl = mysqli_fetch_row($resvl)){
												$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
												FROM comprobante_det det
												INNER JOIN comprobante_cab cab
												ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
												WHERE det.tipo_comp = '5' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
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
												<td $estilo_td onmouseover=\"resaltarFila('14_$vnominas', 'yellow')\" onmouseout=\"resaltarFila('5_$vnominas', '')\">" . $vnominas . "</td>
												<td $estilo_td>" . number_format($valorvk, 2) . "</td>
												<td $estilo_td>" . number_format($diferencia, 2) . "</td>
											</tr>";

										}break;
										
										case 2:{
											$vnominas = '';
											$valorvk = 0;
											$sqlvl = "SELECT id_recibos
											FROM tesoreciboscaja
											WHERE id_recaudo = '$idvalida' AND tipo = '2' AND estado = 'S'";
											$resvl = mysqli_query($linkbd, $sqlvl);
											while($rowvl = mysqli_fetch_row($resvl)){
												$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
												FROM comprobante_det det
												INNER JOIN comprobante_cab cab
												ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
												WHERE det.tipo_comp = '5' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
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
												<td $estilo_td onmouseover=\"resaltarFila('14_$vnominas', 'yellow')\" onmouseout=\"resaltarFila('5_$vnominas', '')\">" . $vnominas . "</td>
												<td $estilo_td>" . number_format($valorvk, 2) . "</td>
												<td $estilo_td>" . number_format($diferencia, 2) . "</td>
											</tr>";

										}break;

										case 15:{
											$vnominas = '';
											$valorvk = 0;
											$sqlvl = "SELECT id_pago
											FROM tesopagotercerosvigant
											WHERE id_pago = '$idvalida'  AND estado = 'S'";
											$resvl = mysqli_query($linkbd, $sqlvl);
											while($rowvl = mysqli_fetch_row($resvl)){
												$sqlvk = "SELECT SUM(det.valdebito), SUM(det.valcredito), det.numerotipo
												FROM comprobante_det det
												INNER JOIN comprobante_cab cab
												ON det.numerotipo = cab.numerotipo AND det.tipo_comp = cab.tipo_comp
												WHERE det.tipo_comp = '6' AND det.numerotipo = '$rowvl[0]' AND det.cuenta = '$vncuenta' AND cab.estado = '1'";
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
												<td $estilo_td onmouseover=\"resaltarFila('14_$vnominas', 'yellow')\" onmouseout=\"resaltarFila('5_$vnominas', '')\">" . $vnominas . "</td>
												<td $estilo_td>" . number_format($valorvk, 2) . "</td>
												<td $estilo_td>" . number_format($diferencia, 2) . "</td>
											</tr>";

										}break;

										default:{
											echo "
											<td $estilo_td> - </td>
											<td $estilo_td> - </td>
											<td $estilo_td> - </td>
										</tr>";
										}
									}
								}else{
									$estilo_td = "class='saludo3' style='background-color: #e6b33d;'";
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
