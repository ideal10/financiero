<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require 'funcionessp.inc';
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: SPID - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function procesos($tip)
			{	
				document.form2.oculto.value=3;	
				document.form2.submit();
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
			function funcionmensaje(){}
			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":	document.form2.oculto.value=3;	
								document.form2.submit();break;
				}
			}
			function callprogress(vValor)
			{
				document.getElementById("getprogress").innerHTML = vValor;
				document.getElementById("getProgressBarFill").innerHTML = '<div class="ProgressBarFill" style="width: '+vValor+'%;"></div>';				
				document.getElementById("titulog1").style.display='block';
				document.getElementById("progreso").style.display='block';
				document.getElementById("getProgressBarFill").style.display='block';
				if (vValor==100){document.getElementById("titulog2").style.display='block';}
			}
		</script>
		<?php titlepag(); ?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add2.png" class="mgbt1"/><img src="imagenes/guardad.png" class="mgbt1"/><img src="imagenes/busca.png" title="Buscar" class="mgbt"/><img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"/><img src="imagenes/iratras.png" title="Menu Gesti&oacute;n Predial" class="mgbt" onClick="location.href='teso-gestionpredial.php'"/></td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
				</IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">correr cacharros</td>
					<td class="cerrar" style='width:7%'><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
				</tr>
				<tr>
					<td class="saludo1" style="width:4cm;">No. Recaudo Inicial:</td>
					<td style="width:4cm;"><input type="text" name="recaudo" value="<?php echo $_POST['recaudo']?>"/></td>
					<td class="saludo1" style="width:4cm;">correr codigo:</td>
					<td><input type="button" name="buscapredios"  value=" Generar " onClick="procesos(1)"/></td>
					<td>
						<div id='titulog1' style='display:none; float:left'></div>
						<div id='progreso' class='ProgressBar' style='display:none; float:left'>
							<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
							<div id='getProgressBarFill'></div>
						</div>
					</td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'];?>"/>
			<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
				if($_POST['oculto'] == 3)
				{
					$facini = $_POST['recaudo'];
					$fecha_limite = strtotime("01-04-2022 21:00:00");
					$sql = "SELECT MAX(id_liquidacion) FROM servliquidaciones";
					$res = mysqli_query($linkbd,$sql);
					$row = mysqli_fetch_row($res);
					$facfin = $row[0];
					for($xx = $facini; $xx <= $facfin; $xx++)
					{
						$sql1 = "SELECT fecha, codusuario, vigencia FROM servliquidaciones WHERE id_liquidacion = '$xx' AND (estado <> 'N' AND estado <> 'R' ) ORDER BY id_liquidacion";
						$res1 = mysqli_query($linkbd,$sql1);
						$row1 = mysqli_fetch_row($res1);
						$nomter = buscar_nomtercerosp($row1[1]);
						$fecha_recibo = strtotime($row1[0]);
						if($fecha_limite > $fecha_recibo){$fechag = "2022-04-01";}
						else {$fechag = $row1[0];}
						$sql2 = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total, total_debito, total_credito, diferencia, estado) VALUES ('$xx', '40', '$fechag', 'LIQUIDACION SERVICIOS PUBLICOS USUARIO $row1[1] $nomter', 0, 0, 0, 0, '1')";
						mysqli_query($linkbd,$sql2);
						$sql3 = "SELECT servicio, cargofijo, tercero, tarifa, subsidio FROM servliquidaciones_det WHERE id_liquidacion = '$xx' ORDER BY servicio";
						$res3 = mysqli_query($linkbd,$sql3);
						while ($row3 = mysqli_fetch_row($res3))
						{
							//tarifas
							$valortarcf = $row3[1] + $row3[3];
							$centrocosto = buscaservicio_cc($row3[0]);
							if($valortarcf > 0)
							{
								$concepto = buscaconcepto_sp($row3[0],'TR');
								$cuentascon = concepto_cuentas($concepto,'SP','10',$centrocosto,$fechag);
								$tm = count($cuentascon);
								for($x = 0; $x < $tm; $x++)
								{
									$debito = $credito = 0;
									if($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'S'){$debito = $valortarcf; $credito = 0;}
									if($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'N'){$debito = 0; $credito = $valortarcf;}
									$sql4 = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo) VALUES ('40 $xx', '".$cuentascon[$x][0]."', '$row3[2]', '$centrocosto', 'TARIFA SERVICIO: $row3[0]', '', '$debito', '$credito', '1' ,'$row1[2]', '40', '$xx')";
									mysqli_query($linkbd,$sql4);
								}
							}
							//subsidios
							if($row3[4] > 0)
							{
								$concepto = buscaconcepto_sp($row3[0],'SB');
								$cuentascon = concepto_cuentas($concepto,'SP','10',$centrocosto,$fechag);
								$tm = count($cuentascon);
								for($x = 0; $x < $tm; $x++)
								{
									$debito = $credito = 0;
									if($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'S'){$debito = $row3[4]; $credito = 0;}
									if($cuentascon[$x][1] == 'N' && $cuentascon[$x][2] == 'N'){$debito = 0; $credito = $row3[4];}
									$sql5 = "INSERT INTO comprobante_det (id_comp, cuenta, tercero, centrocosto, detalle, cheque, valdebito, valcredito, estado, vigencia, tipo_comp, numerotipo) VALUES ('40 $xx', '".$cuentascon[$x][0]."', '$row3[2]', '$centrocosto', 'SUBSIDIO SERVICIO: $row3[0]', '','$debito', '$credito', '1' ,'$row1[2]','40','$xx')";
									mysqli_query($linkbd,$sql5);
								}
							}
						}
						
					}
				}
			?>
			</div>
		</form>
	</body>
</html>