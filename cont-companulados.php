<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");
?>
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
        <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			$(window).load(function () {
				$('#cargando').hide();
                const fechaInicial = new Date(new Date().getFullYear(),0,1).toISOString().split("T")[0];
                const fechaFinal = new Date().toISOString().split("T")[0];
                const arrFechaInicial =fechaInicial.split("-");
                const arrFechaFinal =fechaFinal.split("-");
                document.querySelector("#fc_1198971545").value = arrFechaInicial[2]+"/"+arrFechaInicial[1]+"/"+arrFechaInicial[0];
                document.querySelector("#fc_1198971546").value = arrFechaFinal[2]+"/"+arrFechaFinal[1]+"/"+arrFechaFinal[0];
			});

			function buscar()
			{
					document.form2.oculto.value=2;
					document.form2.action="cont-companulados.php";
					document.form2.submit();
			}
			function reflejar(linkref,consecutivo)
			{
				if(linkref!='#')
				{
					window.open(""+linkref+"?consecutivo="+consecutivo);
				}

			}
			function direccionaComprobante(idCat,tipo_compro,num_compro)
			{
				window.open("cont-buscacomprobantes.php?idCat="+idCat+"&tipo_compro="+tipo_compro+"&num_compro="+num_compro);
			}
		</script>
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
			<tr class="cinta">
  				<td colspan="3" class="cinta">
	  				<a class="mgbt"><img src="imagenes/add2.png"/></a>
	  				<a class="mgbt"><img src="imagenes/guardad.png"/></a>
	  				<a class="mgbt"><img src="imagenes/buscad.png"/></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
	  				<a href="#" class="mgbt" onClick="<?php echo paginasnuevas("cont");?>"><img src="imagenes/nv.png" title="Nueva ventana"></a>
                    <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
	  				<a href="cont-estadoComprobantesEstructura.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
  				</td>
         	</tr>
		</table>

		<form name="form2" method="post" action="cont-companulados.php">
  			<table  align="center" class="inicio" >
      			<tr>
        			<td class="titulos" colspan="8" >.: Comprobantes Anulados</td>
        			<td  class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
      			</tr>
      			<tr>
       				<td class="saludo1" style="width:10%;">Mes Inicial:</td>
        			<td style="width:10%;">
						<input type="text" name="fecha" value="<?php echo $_POST['fecha']?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" readonly/>

					</td>
        			<td class="saludo1" style="width:10%;">Mes Final: </td>
        			<td style="width:10%;">
						<input type="text" name="fecha2" value="<?php echo $_POST['fecha2']?>" onchange=""  maxlength="10" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:100%;" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" readonly/>
					</td>
		 			<td  class="saludo1" style="width:3cm;">Tipo Comprobante:</td>
          			<td style="width:25%;">
                    	<select name="tipocomprobante" onKeyUp='return tabular(event,this)' onChange="validar()" style="width:100%;">
		 					<option value="">Seleccion Tipo Comprobante</option>
		   					<?php
  		   						$sqlr="SELECT * FROM tipo_comprobante WHERE estado='S' ORDER BY nombre";
		 						$resp = mysqli_query($linkbd, $sqlr);
								while ($row = mysqli_fetch_row($resp))
								{
									if($row[3]==$_POST['tipocomprobante'])
			 						{
										$_POST['ntipocomp']=$row[1];
				 						echo "<option value='$row[3]' SELECTED>$row[1]</option>";
									}
									else {echo "<option value='$row[3]'>$row[1]</option>";}
			     				}
		  					?>
		  				</select>
                 	</td>
                 	<input type="hidden" value="0" name="oculto" >
					<td>
						<em class='botonflechaverde' onClick="buscar()" style='float:rigth;'>Buscar</em>
					</td>
				</tr>
 			</table>
			<?php
 				if ($_POST['oculto']=='2') {
 			?>
			<div class="subpantalla" style="height:64%; width:99.6%; overflow-x:hidden;">
	 			<table class='inicio' >
					<tr><td colspan='9' class='titulos'>.: Comprobantes Anulados</td></tr>
					<tr>
						<td class='titulos2'>TIPO COMPROBANTE</td>
						<td class='titulos2' >COMPROBANTE</td>
						<td class='titulos2' style='width: 7%;'>FECHA</td>
						<td class='titulos2'>CUENTA</td>
						<td class='titulos2'>TERCERO</td>
						<td class='titulos2'>CONCEPTO</td>
						<td class='titulos2'>DEBITO</td>
						<td class='titulos2'>CREDITO</td>
						<td class='titulos2' style='width: 5%;'>REFLEJAR</td>
					</tr>
					<?php
						$script1='';
						if ($_POST['tipocomprobante']!='') {
							$script1="AND comprobante_det.tipo_comp='$_POST[tipocomprobante]'";
						}

						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha'],$fecha);
						$fechaf1=$fecha[3]."-".$fecha[2]."-".$fecha[1];
						preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/",$_POST['fecha2'],$fecha);
						$fechaf2=$fecha[3]."-".$fecha[2]."-".$fecha[1];

						$vigusu=vigencia_usuarios($_SESSION['cedulausu']);
						$sqlr="SELECT * FROM comprobante_det, comprobante_cab
							WHERE (comprobante_cab.estado='0' OR comprobante_det.estado='0')
							AND comprobante_det.numerotipo=comprobante_cab.numerotipo
							AND comprobante_det.tipo_comp=comprobante_cab.tipo_comp
							AND comprobante_cab.fecha BETWEEN '$fechaf1' AND '$fechaf2' $script1";
						//echo $sqlr;
						$res=mysqli_query($linkbd, $sqlr);
						$co="zebra1";
						$co2="zebra2";
						$sumad=0;
						$sumac=0;
						while($row=mysqli_fetch_row($res)){
							$sqlr2="SELECT * FROM tipo_comprobante WHERE estado='S' AND codigo='$row[11]'";
							//echo $sqlr2.'<br>';
	 						$resp2 = mysqli_query($linkbd, $sqlr2);
							$row2 = mysqli_fetch_row($resp2);
							switch($row[11])
							{
								case '5':
									$linkreflejar="cont-recibocaja-reflejar.php";
									break;
								case '17':
									$linkreflejar="cont-pagonominaver-reflejar.php";
									break;
								case '6':
									$linkreflejar="cont-girarcheques-reflejar.php";
									break;
								case '2':
									$linkreflejar="cont-recaudos-reflejar.php";
									break;
								case '11':
									$linkreflejar="cont-egreso-reflejar.php";
									break;
								case '31':
									$linkreflejar="cont-exentos-reflejar.php";
									break;
								case '26':
									$linkreflejar="cont-sinrecaudos-reflejar.php";
									break;
								case '4':
									$linkreflejar="cont-liquidarnomina-regrabar.php";
									break;
								case '20':
									$linkreflejar="cont-sinsituacion-reflejar.php";
									break;
								case '21':
									$linkreflejar="cont-buscasinsituacionegreso.php";
									break;
								case '3':
									$linkreflejar="cont-industriaver-reflejar.php";
									break;
								case '12':
									$linkreflejar="cont-pagoterceros-reflejar.php";
									break;
								case '14':
									$linkreflejar="cont-recaudotransferencia-reflejar.php";
									break;
								case '28':
									$linkreflejar="cont-recaudotransferencialiquidar-reflejar.php";
									break;
								case '15':
									$linkreflejar="cont-pagotercerosvigant-reflejar.php";
									break;
								default:
									$linkreflejar="#";
							}
							echo "<tr class='$co' ondblclick='direccionaComprobante($row2[5],$row2[3],$row[12])' style=\"cursor: hand\" onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
									onMouseOut=\"this.style.backgroundColor=anterior\" style='text-transform:uppercase'>
									<td>$row2[1]</td>
									<td align='center'>$row[12]</td>
									<td align='center'>$row[16]</td>
									<td>$row[2]</td>
									<td>".buscatercero($row[3])."</td>
									<td>$row[5]</td>
									<td align='right'>$".number_format($row[7],2)."</td>
									<td align='right'>$".number_format($row[8],2)."</td>
									<td style='text-align:center;'><img src='imagenes/reflejar1.png' class='icoop' title='Ver' onClick=\"reflejar('$linkreflejar','$row[12]');\"/></td>
								</tr>";
							$aux=$co;
							$co=$co2;
							$co2=$aux;
							$sumad+=$row[7];
							$sumac+=$row[8];
						}

						echo "<tr>
						<td class='titulos2' align='center' colspan='6' >TOTAL</td>
						<td class='titulos2' align='right'>$".number_format($sumad,2)."</td>
						<td class='titulos2' align='right'>$".number_format($sumac,2)."</td>
						</tr>";
					?>

				</table>
			</div>
			<?php
 			}
 			?>
		</form>
	</body>
</html>
