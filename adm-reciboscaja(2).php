<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
$_POST['oculto2'] = $_GET['oculto2'];
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>:: Spid - Administracion</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="jquery-1.11.0.min.js"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script>
		function crearexcel() {

		}

		function validar() {
			document.getElementById('oculto').value = '3';
			document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
	<style type="text/css">
		#valores tbody tr:nth-child(even) {
			background: #ffffff !important
		}

		#valores tbody tr:nth-child(odd) {
			background: #eee !important
		}

		#valores tbody tr:nth-child(even):hover {
			background: linear-gradient(#40f3ff, #40b3ff 70%, #40f3ff) !important
		}

		#valores tbody tr:nth-child(odd):hover {
			background: linear-gradient(#40f3ff, #40b3ff 70%, #40f3ff) !important
		}
	</style>
</head>

<body>

	<span id="todastablas2"></span>
	<table>
		<tr>
			<script>
				barra_imagenes("adm");
			</script><?php cuadro_titulos(); ?>
		</tr>
		<tr><?php menu_desplegable("adm"); ?></tr>
	</table>
		<div class="bg-white group-btn p-1">
			<button type="button" onclick="location.href='teso-ingresos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
			<button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Exportar Excel</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
					<path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
				</svg>
			</button>
			<button type="button" onclick="location.href='adm-comparacomprobantes-presu.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
				<span>Atr&aacute;s</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
				</svg>
			</button>
		</div>
	<form name="form2" method="post" action="<?php echo $_SERVER['PHP_SELF']; ?>">
		<input type="hidden" name="nn[]" id="nn[]" value="<?php echo $_POST['nn'] ?>">


		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
		// $sqlr="select count(*) from tesoegresos T, comprobante_cab C where T.id_egreso=C.numerotipo and C.tipo_comp=6 order by T.id_egreso ";
		// $r=mysql_query($sqlr,$linkbd);
		// $row =mysql_fetch_row($r);
		// $ntr=$row[0];
		$queryDate1 = "";
		$queryDate2 = "";
		if (isset($_POST['fechafin']) and isset($_POST['fechaini'])) {

			if (!empty($_POST['fechaini']) and !empty($_POST['fechafin'])) {
				$fechaInicial = date('Y-m-d', strtotime($_POST['fechaini']));
				$fechaFinal = date('Y-m-d', strtotime($_POST['fechafin']));
				$queryDate1 = "WHERE E.fecha>='" . $fechaInicial . "' and E.fecha<='" . $fechaFinal . "'";
				$queryDate2 = "AND E.fecha>='" . $fechaInicial . "' and E.fecha<='" . $fechaFinal . "'";
			}
		}

		$sqlr = "select count(E.id_egreso) from tesoegresos E $queryDate1";
		$r = mysql_query($sqlr, $linkbd);
		$row = mysql_fetch_row($r);
		$eet = $row[0];


		$sqlr = "select count(P.idrecibo) from tesoegresos E,pptoretencionpago P WHERE E.id_egreso=P.idrecibo AND P.tipo='egreso' $queryDate2";
		$r = mysql_query($sqlr, $linkbd);
		$row = mysql_fetch_row($r);
		$eec = $row[0];
		//CODIGO PARA INSERTAR VALOR DEL EGRESO EN LA TABLA PPTOCOMPROBNTE_CAB
		//------------------------------------------------------------------------------------------
		/*
					$sqlr="select count(*) from tesoordenpago C";
					$r=mysql_query($sqlr,$linkbd);
                    $row =mysql_fetch_row($r);
                    $eec=$row[0];

                        echo utf8_decode ("
                            <table class='inicio' align='center'>
                                <tr>
                                    <td colspan='6' class='titulos'>.: Resultados Busqueda:</td>
                                </tr>
                                <tr>
                                    <td colspan='6'>Egresos Encontrados: Tesoreria: $eet - Presupuesto: $eec</td>
                                </tr>");	
                        
						
						echo "<tr class='titulos ' style='text-align:center;'>
								<td></td>
								<td></td>
								<td >Tesoreria</td>
								<td colspan='2' >Presupuesto</td>
							</tr>
							<tr class='titulos' style='text-align:center;'>
								<td style='width:7%;'>Id Egreso</td>
								<td style='width:68%;'>Concepto</td>
								<td style='width:6.8%;'>Valor Total</td>
								<td style='width:7%;'>Total Debito</td>
								<td style='width:7%;'>Total Credito</td>
							</tr>
						</table>";
						$iter='saludo1b';
                        $iter2='saludo2b';
						$filas=1;
					?>
			<div class="subpantallac5" style="height:40%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
				<table class='inicio' align='center'>
					<?php
						$sqlr="select T.id_egreso, T.concepto, T.valortotal, C.valorpagar, T.estado, C.id_orden from tesoegresos T, tesoordenpago C where T.id_orden=C.id_orden  order by T.id_egreso";	
						$resp=mysql_query($sqlr,$linkbd);
                        while ($row =mysql_fetch_row($resp)) 
                        {
							$stilo="";
							if(($row[2]!=$row[3])){
								$stilo="background-color:#FF9";
							}
							$stado="";
							if($row[5]=='N'){
								$stado="color:red";
							}
                            echo"<tr class='$iter' style='$stilo; $stado;' >
	                                <td style='width:7%;'>$row[0]</td>
	                                <td>$row[1]</td>
									<td style='width:7%;' style='text-align:right;'>".number_format($row[2])."</td>
									<td style='width:7%;' style='text-align:right;'>".number_format($row[3])."</td>
									<td style='width:7%;' style='text-align:right;'>".number_format($row[4])."</td>
								
								</tr>";
								
							$sqlr2="UPDATE pptocomprobante_cab SET total_debito='$row[3]' WHERE numerotipo='$row[0]' and tipo_comp='11'";
							mysql_query($sqlr2,$linkbd);
									
                            $con+=1;
                            $aux=$iter;
                            $iter=$iter2;
                            $iter2=$aux;
							$filas++;
                        } 
						echo "</table>";
						
						
						
                ?>
				
            </div>
			<?php
			//-----------------------------------------------------------------------------
			//FIN CODIGO PARA INSERTAR EL VALOR DE EGRESO EN LA TABLA PPTOCOMPROBNTE_CAB
			**/

		//INICIO CODIGO PARA COMPARAR EL VALOR DEL EGRESO DE TESORERIA Y PRESUPUESTO

		$iter = 'saludo1b';
		$iter2 = 'saludo2b';
		$filas = 1;
		?>
		<table width="100%" align="center" class="inicio">
			<tr>
				<td class="titulos" colspan="9">:: Buscar .: Egresos</td>
				<td class="cerrar" style='width:7%' onClick="location.href='presu-principal.php'">Cerrar</td>
				<input type="hidden" name="oculto" id="oculto" value="1">
				<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff']; ?>">
			</tr>
			<tr>
				<td class="saludo1">Fecha Inicial: </td>
				<td><input type="search" name="fechaini" id="fc_1198971545" title="YYYY/MM/DD" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
				<td class="saludo1">Fecha Final: </td>
				<td><input type="search" name="fechafin" id="fc_1198971546" title="YYYY/MM/DD" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
				<td><input type="button" name="bboton" onClick="validar()" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
			</tr>
		</table>

		<?php
		if ($_POST['oculto'] == 3) {
			echo "
<div class='subpanta' style='width:100%; margin-top:0px; overflow-x:hidden;overflow-y:scroll' id='divdet'>
			<table class='inicio' align='center'>
					 
<tr>
                                    <td colspan='11' class='titulos'>.: Resultados Busqueda:</td>
                                </tr>
                                <tr>
                                    <td colspan='11'>Egresos Encontrados: Tesoreria: $eet - Presupuesto: $eec</td>
                                </tr>
						
						 <tr class='titulos ' style='text-align:center;'>
								<td ></td>
								<td ></td>
								<td ></td>
								<td colspan='3' >Tesoreria</td>
								<td  >Presupuesto</td>
								
							</tr>
							<tr class='titulos' style='text-align:center;'>
								<td id='col1'>Id Egreso</td>
								<td id='col11'>Estado</td>
								<td id='col2'>Concepto</td>
								<td id='col3'>Valor Total</td>
								<td id='col4'>Valor a Pagar</td>
								<td id='col5'>Retenciones</td>
								<td id='col10'>Retenciones</td>
								


								

							</tr></table>
</div>";

		?>


			<tbody>
			<?php
			echo "<div class='subpantallac5' style='height:55%; width:99.6%; margin-top:0px; overflow-x:hidden;'' id='divdet'>
				<table class='inicio' align='center' id='valores' >";

			//$sqlr="select T.id_egreso, T.concepto, T.valortotal, C.valorpagar, T.estado, C.id_orden from tesoegresos T, tesoordenpago C where T.id_orden=C.id_orden  order by T.id_egreso";	
			$queryDate = "";
			if (isset($_POST['fechafin']) and isset($_POST['fechaini'])) {

				if (!empty($_POST['fechaini']) and !empty($_POST['fechafin'])) {
					$fechaInicial = date('Y-m-d', strtotime($_POST['fechaini']));
					$fechaFinal = date('Y-m-d', strtotime($_POST['fechafin']));
					$queryDate = "WHERE T.fecha>='" . $fechaInicial . "' and T.fecha<='" . $fechaFinal . "'";
				}
			}
			$sqlr = "select T.id_egreso, T.concepto, T.valortotal, T.estado, T.valorpago, T.retenciones from tesoegresos T  $queryDate group by T.id_egreso";
			$resp = mysql_query($sqlr, $linkbd);
			$arreglo = [];
			$resp = mysql_query($sqlr, $linkbd);
			while ($row = mysql_fetch_row($resp)) {
				$resultadoSuma = 0.0;
				$consulta = "select sum(valor) from pptoretencionpago where tipo='egreso' and idrecibo=$row[0]";
				$respPresu = mysql_query($consulta, $linkbd);
				while ($rowj = mysql_fetch_row($respPresu)) {
					$resultadoSuma += $rowj[0];
				}
				$stilo = "";
				$stado = "";
				if ($row[3] == 'N' || $row[3] == 'R') {
					$stado = "color:red";
				}
				$colEstado = "";
				if ($row[3] == 'S') {
					$colEstado = "Activo";
				} else if ($row[3] == 'N') {
					$colEstado = "Anulado";
				} else if ($row[3] == 'R') {
					$colEstado = "Reversado";
				} else if ($row[3] == 'C') {
					$colEstado = "Completado";
				}
				$dif_retencion = $row[5];
				if (($dif_retencion == 0 && $resultadoSuma != 0.0) || ($dif_retencion != 0 && $resultadoSuma == 0.0) && $row[3] != 'R') {
					$stado = "background: yellow !important;";
				}
				echo "<tr class='$iter' style='$stilo; $stado;' data-rel=''>
	                                <td style='width:5%;' id='1'>$row[0]</td>
	                                <td  style='width:4%;' id='11'>" . $colEstado . "</td>
	                                <td style='width:32%;' id='2'>$row[1]</td>
									<td style='text-align:right;width:3%;' id='3'>$" . number_format($row[2], 2, ',', '.') . "</td>
									<td  style='text-align:right;width:3%;' id='4'>$" . number_format($row[4], 2, ',', '.') . "</td>
									<td  style='text-align:right;width:3%;' id='5'>$" . number_format($dif_retencion, 2, ',', '.') . "</td>
									<td  style='text-align:right;width:5%;' id='10'>$" . number_format($resultadoSuma, 2, ',', '.') . "</td>
									
								
								</tr>";


				$con += 1;
				$aux = $iter;
				$iter = $iter2;
				$iter2 = $aux;
				$filas++;
				$resultadoSuma = 0.0;
			}
			echo "</table></tbody>
            </div>";
		}

		//FIN CODIGO PARA COMPARAR EL VALOR DEL EGRESO DE TESORERIA Y PRESUPUESTO 	

			?>







	</form>
	<script type="text/javascript">
		jQuery(function($) {
			if (jQuery) {

				$('#valores tbody tr:first-child td').each(function(index, el) {
					if ($(this).attr('id') == '1') {

						$('#col1').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '2') {

						$('#col2').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '3') {

						$('#col3').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '4') {

						$('#col4').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '5') {

						$('#col5').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '6') {

						$('#col6').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '7') {

						$('#col7').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '8') {

						$('#col8').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '9') {

						$('#col9').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '10') {

						$('#col10').css('width', $(this).css('width'));
					}
					if ($(this).attr('id') == '11') {

						$('#col11').css('width', $(this).css('width'));
					}
				});

				$(window).resize(function() {
					location.reload();
				});
			}

		});
	</script>
</body>

</html>