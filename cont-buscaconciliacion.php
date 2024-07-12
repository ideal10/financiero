<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	ini_set('max_execution_time',3600);

	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
	date_default_timezone_set("America/Bogota");
?>
<script>
	function direccionaCuentaGastos(row){
		var cell = row.getElementsByTagName("td")[1];
		var id = cell.innerHTML;
		var fec = document.form2.fechai.value.split("/");
		var fec1 = document.form2.fechaf.value.split("/");
		if(fec==''){
			alert("Falta digitar las fechas");
		}else{
			let fechai = fec[2]+"-"+fec[1]+"-"+fec[0];
			let fechaf = fec1[2]+"-"+fec1[1]+"-"+fec1[0];
			window.open("cont-conciliacion.php?cod="+id+"&fec="+fechai+"&fec1="+fechaf);
		}
	}
</script>
<!DOCTYPE > 
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script>
			$(window).load(function () {
				$('#cargando').hide();
			});
			function excell(){
				document.form2.action = "cont-conciliacionexcel.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
			function pdf(){
				document.form2.action = "pdfreporteconciliacion.php";
				document.form2.target = "_BLANK";
				document.form2.submit(); 
				document.form2.action = "";
				document.form2.target = "";
			}
			function buscar(){
				document.form2.oculto.value = "2";
				document.form2.submit();
			}
			function despliegamodal2(_valor,_tipo,_saldo,_salcal,_difer){
				document.getElementById("bgventanamodal2").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventana2').src="";
				}else {
					let fecha1 = document.getElementById('fc_1198971545').value;
					let fecha2 = document.getElementById('fc_1198971546').value;
					document.getElementById('ventana2').src="cont-archivos_extractos.php?cuenta=" + _tipo + "&fecha1=" + fecha1 + "&fecha2=" + fecha2 + "&saldoex=" + _saldo + "&saldocal=" + _salcal + "&difer=" + _difer;
				}
			}
			function ultimodiaMes(){
				let fecha1 = document.getElementById('fc_1198971545').value.split("/");
				let ultimodia = new Date(fecha1[2], fecha1[1], 0).getDate();
				document.getElementById('fc_1198971546').value = ultimodia + "/" + fecha1[1] + "/" + fecha1[2];
			}
		</script>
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
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='cont-buscaconciliacion.php'" class="mgbt"/>
					<img src="imagenes/guardad.png" class="mgbt1"/>
					<img src="imagenes/buscad.png" class="mgbt1"/>
					<img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"/>
					<img src="imagenes/nv.png" title="Nueva ventana" class="mgbt" onClick="mypop=window.open('principal.php','',''); mypop.focus();">
					<img src="imagenes/print.png" title="imprimir" class="mgbt" onClick="pdf()">
					<img src="imagenes/excel.png" title="Excel" onClick="excell()" class="mgbt">
					<img src="imagenes/iratras.png" title="Atr&aacute;s"  onClick="location.href='cont-conciliacion.php'" class="mgbt">
				</td>
			</tr>
		</table>
		<form name="form2" id="form2" method="post"> 
			<?php
				if($_POST['oculto'] == ''){
					$_POST['fechai'] = date("01/m/Y");
					$fechafv = new DateTime();
					$fechafv->modify('last day of this month');
					$_POST['fechaf'] = $fechafv->format('d/m/Y');
				}
			?>
			<table class="inicio ancho">
				<tr>
					<td colspan='8' class='titulos'>.: Buscar Conciliacion</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:3cm;">Fecha Inicial:</td>
					<td style="width:15%;"><input type="text" name="fechai" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechai']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" autocomplete="off" onChange="ultimodiaMes();" onDblClick="displayCalendarFor('fc_1198971545');"></td>
					<td class="saludo1" style="width:3cm;">Fecha Final:</td>
					<td style="width:15%;"><input type="text" name="fechaf" id="fc_1198971546" title="DD/MM/YYYY" value="<?php echo $_POST['fechaf']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" readonly  autocomplete="off" onChange=""  style="text-align:center;"></td>
					<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="buscar()">Buscar</em></td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<table class='tablamv3'>
				<?php
					$fanio = $_POST['anio'];
					$fecha = $_POST['fechai'];
					$ffecha = $_POST['fechaf'];
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechai'],$fechatt);
					$fechaini = $fechatt[3]."-".$fechatt[2]."-".$fechatt[1];
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaf'],$fechatt);
					$fechafin = $fechatt[3]."-".$fechatt[2]."-".$fechatt[1];
					echo "
					<thead>	
						<tr style='text-align:Center;'>
							<th class='titulosnew00' style='width:3%;'></th>
							<th class='titulosnew00' style='width:10%;'>Cuenta Contable</th>
							<th class='titulosnew00' style='width:20%;'>Banco</th>
							<th class='titulosnew00' style='width:14%;'>Saldo Extracto</th>
							<th class='titulosnew00' style='width:14%;'>Saldo Extracto Calc</th>
							<th class='titulosnew00' style='width:14%;'>Diferencia</th>
							<th class='titulosnew00' style='width:14%;'>Saldo Libros</th>
							<th class='titulosnew00' style='width:11%;'>Extractos</th>
						</tr>
					</thead>
					<tbody style='height:60vh;'>";
					if($fecha != '' && $ffecha != '' && $_POST['oculto'] == '2'){
						$sqlr="SELECT estado, cuenta, tipo, nombre FROM cuentasnicsp WHERE cuenta LIKE '1110%' AND (tipo = 'Auxiliar' OR tipo = 'AUXILIAR') ORDER BY cuenta";
						$resp = mysqli_query($linkbd, $sqlr);
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$filas = 1;
						$cont = 1;
						while ($row = mysqli_fetch_row($resp)){
							$sql2 = "SELECT archivo FROM cont_extractos_conciliacion WHERE cuenta = '$row[1]' AND fechaini = '$fechaini' AND fechafin = '$fechafin' AND estado = 'S'";
							$res2 = mysqli_query($linkbd, $sql2);
							$row2 = mysqli_fetch_row($res2);
							if($row2[0] != ''){
								$nomarchivo = $row2[0];
							}else{
								$nomarchivo = '';
							}
							$sqlr1 = "SELECT * FROM conciliacion_cab WHERE cuenta = '$row[1]' AND periodo1 = '$fechaini' AND periodo2 = '$fechafin'";
							$resp1 = mysqli_query($linkbd, $sqlr1);
							$row1 = mysqli_fetch_row($resp1);
							$num_cols = mysqli_num_fields($resp1);
							$val = round($row1[1],2);
							$dif = $val - $row1[2];
							$dif = round($dif,2);
							$dif = abs($dif);
							if($dif <= 1){
								$dif = 0;
							}
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
							$estilo = '';
							$sqlrbook = "SELECT  det.cuenta, (SUM(det.valdebito)-SUM(det.valcredito)) as saldof 
							FROM comprobante_cab AS cab 
							INNER JOIN comprobante_det AS det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
							WHERE det.cuenta = '$row[1]' AND cab.fecha BETWEEN '' AND '$fechafin' AND cab.estado = '1' 
							GROUP BY det.cuenta 
							ORDER BY cab.tipo_comp, cab.numerotipo, det.id_det, cab.fecha";
							$resbook = mysqli_query($linkbd, $sqlrbook);
							$saldoperant = 0;	
							while ($rowbook = mysqli_fetch_row($resbook)){
								$saldoperant = $rowbook[1];
							}
							$saldoperant = round($saldoperant,2);
							if($dif < 1 && $val != 0 && $num_cols > 0){
								$estilo = 'background-color:#84b6f4';
								$estado = "Conciliado";
							}
							if($dif>1){
								$estilo = 'background-color:#fdfd96';
								$estado = "En Proceso";
							}
							if(($dif>1) and ($dif<10000) ){
								$estilo = 'background-color:#fdfd96';
								$estado = "En Proceso";
							}
							if($row1[2] == '' || $num_cols == 0){
								$estilo = 'background-color:#fdcae1';
								$estado = "Sin Conciliar";
								$row1[2] = 0;
							}
							if($dif<1 && $val==0 && $row1[2]==0 && $saldoperant==0 && $num_cols > 0){
								$estilo = '';
								$estado = "Conciliado";
							}
							if ($val != 0 || $row1[2] != 0 || $saldoperant != 0)
							{
								if($nomarchivo != ''){
									$imgdescarga = "<a href='informacion/extractos/$nomarchivo' target='_blank'><img src='imagenes/descargar_pdf.png' style='height:25px; width:25px;' title='Descargar Extracto'></a>";
								}else{
									$imgdescarga = "<img src='imagenes/descargar_pdf2.png' style='height:25px; width:25px;' title='Sin Extracto'/>";
								}
								echo"<tr class='$iter' ondblclick='direccionaCuentaGastos(this)' style='$estilo' title='$estado'>
										<td style='width:3.2%;'>$cont</td>
										<td style='width:10%;'>$row[1]</td>
										<td style='width:20.3%;'>$row[3]</td>
										<td style='width:14%;text-align:right;'>$".number_format($val,2,',','.')."</td>
										<td style='width:14.2%;text-align:right;'>$".number_format($row1[2],2,',','.')."</td>
										<td style='width:14.2%;text-align:right;'>$".number_format($dif,2,',','.')."</td>
										<td style='width:14.1%;text-align:right;'>$".number_format($saldoperant,2,',','.')."</td>
										<td style='width:5.5%;text-align:center;'><img src='imagenes/subir_archivo.png' class='icoop' title='Subir Extracto Bancario' onClick=\"despliegamodal2('visible','$row[1]','$val','$row1[2]','$dif')\" style='height:25px; width:25px;'/></td>
										<td style='width:5.5%;text-align:center;'>$imgdescarga</td>
									</tr>
									<input type='hidden' name='concepto1[]' value='".$row[1]."'/>
									<input type='hidden' name='concepto2[]' value='".$row[3]."'/>
									<input type='hidden' name='concepto3[]' value='$".number_format($val,2,',','.')."'/>
									<input type='hidden' name='concepto4[]' value='$".number_format($row1[2],2,',','.')."'/>
									<input type='hidden' name='concepto5[]' value='$".number_format($dif,2,',','.')."'/>
									<input type='hidden' name='concepto6[]' value='$".number_format($saldoperant,2,',','.')."'/>
									<input type='hidden' name='concepto7[]' value='".$estado."'/>
									";
								$cont+=1;
								$filas++;
							}
						}
					}elseif($_POST['oculto'] != ''){
						echo"
						<script>
							Swal.fire({
								icon: 'info',
								title: 'Debe ingresar fechas para el informe',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						</script>
						";

					}
				?>
			</table>
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>
