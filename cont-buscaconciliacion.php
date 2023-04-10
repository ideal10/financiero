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
		var fec=document.form2.fechai.value;
		var fec1=document.form2.fechaf.value;
		if(fec==''){
			alert("Falta digitar las fechas");
		}else{
			window.open("cont-conciliacion.php?cod="+id+"&fec="+fec+"&fec1="+fec1);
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
		function excell()
		{
			document.form2.action="cont-conciliacionexcel.php";
			document.form2.target="_BLANK";
			document.form2.submit();
			document.form2.action="";
			document.form2.target="";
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
			<tr>
				<script>barra_imagenes("cont");</script>
				<?php cuadro_titulos();?>
			</tr>
			<tr>
				<?php menu_desplegable("cont");?>
			</tr>
			<tr>
				<td colspan="3" class="cinta">
				<a href="cont-buscaconciliacion.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
				<a class="mgbt"><img src="imagenes/guardad.png"/></a>
				<a class="mgbt"><img src="imagenes/buscad.png"/></a>
				<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
				<a class="mgbt" onClick="mypop=window.open('principal.php','',''); mypop.focus();"><img src="imagenes/nv.png" title="Nueva ventana"></a>
                <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a> 
                <a onClick="excell()" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
				<a href="cont-conciliacion.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a></td>
			</tr>
		</table>
		<form name="form2" method="post" action=""> 
			<table class="inicio ancho">
				<tr>
					<td colspan='8' class='titulos'>.: Buscar Conciliacion</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:3cm;">Fecha Inicial:</td>
					<td style="width:15%;"><input name="fechai" type="text" id="fc_1198971545" title="YYYY-MM-DD" value="<?php echo $_POST['fechai']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971545');"></td>
					<td class="saludo1" style="width:3cm;">Fecha Final:</td>
					<td style="width:15%;"><input name="fechaf" type="text" id="fc_1198971546" title="YYYY-MM-DD" value="<?php echo $_POST['fechaf']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" autocomplete="off" onChange="" onDblClick="displayCalendarFor('fc_1198971546');"></td>
					<td style="padding-bottom:0px"><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<table class='tablamv'>
				<?php
					$fanio = $_POST['anio'];
					$fecha = $_POST['fechai'];
					$ffecha = $_POST['fechaf'];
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
						</tr>
					</thead>
					<tbody>";
					if($fecha != '' && $ffecha != ''){
						//$sqlr="select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo, terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
						$sqlr="SELECT estado, cuenta, tipo, nombre FROM cuentasnicsp WHERE cuenta LIKE '1110%' AND (tipo = 'Auxiliar' OR tipo = 'AUXILIAR') ORDER BY cuenta";
						$resp = mysqli_query($linkbd, $sqlr);
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						$filas = 1;
						$cont = 0;
						while ($row = mysqli_fetch_row($resp)){
							$cont+=1;
							$sqlr1 = "SELECT * FROM conciliacion_cab WHERE cuenta = $row[1] AND periodo1 = '$fecha' AND periodo2 = '$ffecha'";
							$resp1 = mysqli_query($linkbd, $sqlr1);
							$row1 = mysqli_fetch_row($resp1);
							$val = round($row1[1],2);
							$dif = $val - $row1[2];
							$dif = round($dif,2);
							$dif = abs($dif);
							if($dif <= 1){
								$dif = 0;
							}
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
							$estilo = $colorl = '';
							$sqlrbook = "SELECT  det.cuenta, (SUM(det.valdebito)-SUM(det.valcredito)) as saldof 
							FROM comprobante_cab AS cab 
							INNER JOIN comprobante_det AS det ON det.tipo_comp = cab.tipo_comp AND det.numerotipo = cab.numerotipo
							WHERE det.cuenta = '$row[1]' AND cab.fecha BETWEEN '' AND '$ffecha' AND cab.estado = '1' 
							GROUP BY det.cuenta 
							ORDER BY cab.tipo_comp, cab.numerotipo, det.id_det, cab.fecha";
							$resbook = mysqli_query($linkbd, $sqlrbook);
							$saldoperant = 0;	
							while ($rowbook = mysqli_fetch_row($resbook)){$saldoperant = $rowbook[1];}
							$saldoperant=round($saldoperant,2);
							if($dif<1 && $val!=0){
								$estilo = '';
								$estado = "Conciliado";
							}
							if($dif>1){

								$estilo = 'background-color:yellow';
								$estado = "Sin Conciliar";
							}
							if(($dif>1) and ($dif<10000) ){
								$estilo = 'background-color:yellow';
								$estado = "Por Conciliar";
							}
							if($row1[2]==''){
								$estilo = 'background-color:yellow';
								$estado = "Por Conciliar";
								$row1[2] = 0;
							}
							if($dif<1 && $val==0 && $row1[2]==0 && $saldoperant==0){
								$estilo = '';
								$estado = "Conciliado";
							}
							echo"<tr class='$iter' ondblclick='direccionaCuentaGastos(this)' style='$colorl $estilo' title='$estado'>
									<td style='width:3%;'>$cont</td>
									<td style='width:10%;'>$row[1]</td>
									<td style='width:20%;'>$row[3]</td>
									<td style='width:14%;text-align:right;'>$".number_format($val)."</td>
									<td style='width:14%;text-align:right;'>$".number_format($row1[2])."</td>
									<td style='width:14%;text-align:right;'>$".number_format($dif)."</td>
									<td style='width:14%;text-align:right;'>$".number_format($saldoperant)."</td>
								</tr>";
								$nomCuenta=buscacuentacont($row[1]);
								echo "
									<input type='hidden' name='cuentaContable[]' id='cuentaContable[]' value='".$row[1]."' />
									<input type='hidden' name='cuentaBancaria[]' id='cuentaBancaria[]' value='".$row[2]."' />
									<input type='hidden' name='nombrebanco[]' id='nombrebanco[]' value='".$row[4]."' />
									<input type='hidden' name='nomCuenta[]' id='nomCuenta[]' value='".$nomCuenta."' />
									<input type='hidden' name='saldoExtracto[]' id='saldoExtracto[]' value='".$val."' />
									<input type='hidden' name='saldoExtractoCalc[]' id='saldoExtractoCalc[]' value='".$row1[2]."' />
									<input type='hidden' name='diferencia[]' id='diferencia[]' value='".$dif."' />
									<input type='hidden' name='saldoLibros[]' id='saldoLibros[]' value='".$saldoperant."' />
									<input type='hidden' name='vestados[]' id='vestados[]' value='".$estado."' />
								";
							$con+=1;
							$filas++;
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
	</body>
</html>
