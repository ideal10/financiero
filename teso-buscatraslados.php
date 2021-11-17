<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function crearexcel()
			{
				document.form2.action="teso-trasladosbancosexcel.php";
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
			function validar()
			{
				document.form2.submit();
			}
			function eliminar(idr)
			{
				if (confirm("Esta Seguro de Eliminar el Traslado "+idr))
				{
					document.form2.oculto.value=2; 
					document.form2.var1.value=idr;
					document.form2.submit();
				}
			}
			function pdf()
			{
				document.form2.action="teso-pdftraslados.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
			function verUltimaPos(idr, dc)
			{
					//location.href="teso-editatraslados.php?idr="+idr+"&dc="+dc;
					document.location.href="teso-trasladosvisualizar.php?idr="+idr+"&dc="+dc;
				
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add.png" title="Nuevo" onClick="location.href='teso-traslados.php'" class="mgbt"><img src="imagenes/guardad.png" class="mgbt1"><img src="imagenes/buscad.png" class="mgbt1"><img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"/><img src="imagenes/nv.png" title=" Nueva ventana" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/excel.png" title="Excel" onclick="crearexcel()" class="mgbt"></td>
			</tr>
		</table>
		<form name="form2" method="post" action="">
			<table class="inicio" align="center">
				<tr>
					<td class="titulos" colspan="7">:. Buscar Traslados de Bancos </td>
					<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</tr>
				<tr >
					<td class="tamano01" style="width:4cm;">Numero Comprobante:</td>
					<td style="width:12%"><input name="numero" type="text" value="" style="width:98%;height:30px;"></td>
					<td class="tamano01" style="width:2.5cm;">Fecha Inicial: </td>
					<td style="width:12%"><input name="fechaini" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST[fechaini]; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10" style="width:80%;height:30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"></td>
					<td class="tamano01" style="width:2.5cm;">Fecha Final: </td>
					<td style="width:12%"><input name="fechafin" type="text" id="fc_1198971546" title="DD/MM/YYYY"value="<?php echo $_POST[fechafin]; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)"  maxlength="10" style="width:80%;height:30px;">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut"></td>
					<td></td>
					<input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST[var1];?>>
					</tr>
			</table>
			<?php
				if($_POST['oculto']==2)
				{
					$sqlr="SELECT * FROM tesotraslados_cab WHERE id_consignacion = '".$_POST['var1']."'";
					$resp = mysqli_query($linkbd,$sqlr);
					$row=mysqli_fetch_row($resp);
					//********Comprobante contable en 000000000000
					$sqlr="update comprobante_cab set total_debito=0, total_credito=0,estado='0' where tipo_comp=10 and numerotipo=$row[0]";
					mysqli_query($linkbd,$sqlr);
					$sqlr="update comprobante_det set valdebito=0,valcredito=0 where id_comp='10 $row[0]'";
					mysqli_query($linkbd,$sqlr);
					$sqlr="update tesotraslados_cab set estado='N' where id_consignacion=$row[0]";
					mysqli_query($linkbd,$sqlr);
				}
			?>
			<div class="subpantallap">
				<?php
					$oculto=$_POST['oculto'];
					{
						$crit1=" ";
						$crit2=" ";
						if ($_POST['numero']!="")
						{$crit1 = " and id_consignacion like '%".$_POST['numero']."%' ";}
						if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "" )
						{
							ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechaini'],$fecha);
							$fechai = "$fecha[3]-$fecha[2]-$fecha[1]";
							ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST['fechafin'],$fecha);
							$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];
							$crit2 = "AND fecha BETWEEN '$fechai' AND '$fechaf'";
						}
						$sqlr = "SELECT * FROM tesotraslados_cab WHERE estado <>'' $crit1 $crit2 ORDER BY id_consignacion DESC";
						$resp = mysqli_query($linkbd,$sqlr);
						$ntr = mysqli_num_rows($resp);
						$con = 1;
						echo "<table class='inicio' align='center' >
								<tr><td colspan='7' class='titulos'>.: Resultados Busqueda:</td></tr>
								<tr><td colspan='7'>Traslados Encontrados: $ntr</td></tr>
								<tr>
									<td width='8%' class='titulos2'><center>No Traslado</td>
									<td class='titulos2' width='8%'><center>Fecha</td>
									<td class='titulos2'>Concepto Traslado</td>
									<td class='titulos2'>Valor</td>
									<td width='5%' class='titulos2'>Estado</td>
									<td class='titulos2' width='5%'><center>Anular</td>
								</tr>";
						$iter='zebra1';
						$iter2='zebra2';
						while ($row = mysqli_fetch_row($resp)) 
						{
						 	$sqlr="SELECT SUM(VALOR) FROM tesotraslados WHERE id_trasladocab=$row[0]";
							$resp2=mysqli_query($linkbd,$sqlr);
							$row2 =mysqli_fetch_row($resp2);
							$valor=$row2[0];
							$estilo='';
							echo"
								<input type='hidden' name='nTrasladE[]' value='".$row[0]."'>
								<input type='hidden' name='fechaE[]' value='".$row[2]."'>
								<input type='hidden' name='conceptoTrasladoE[]' value='".$row[5]."'>
								<input type='hidden' name='valorE[]' value='".number_format($row2[0],2)."'>
								";
								if ($row[4] == 'S')
								{
									echo"<input type='hidden' name='estadoE[]' value='ACTIVO'>";
								}
								if ($row[4] == 'N')
								{
									echo"<input type='hidden' name='estadoE[]' value='INACTIVO'>";
								}
								if ($row[4] == 'R')
								{
									echo"<input type='hidden' name='estadoE[]' value='INACTIVO'>";
								}
							if($_GET['idr']==$row[0]){$estilo = 'background-color:#FF9';}
							$idr="'$row[0]'";
							$dc="'$row[0]'";
							echo "<tr class='$iter' onDblClick=\"verUltimaPos($idr, $dc)\" style='text-transform:uppercase; $estilo' >
									<td style='text-align:center'>$row[0]</td>
									<td style='text-align:center'>$row[2]</td>
									<td >$row[5]</td>
									<td style='text-align:right'>".number_format($valor,2,".",",")."</td>";
							if ($row[4]=='S')
								echo "<td ><center>
										<img src='imagenes\confirm.png'></center>
									</td>
									<td >
										<a href='#' onClick=eliminar($row[0])>
											<center><img src='imagenes/anular.png'></center>
										</a>
									</td>";
							if ($row[4]=='N')
								echo "<td style='text-align:center'>
										<img src='imagenes\del3.png'>
									</td>
									<td ></td>";
								echo "</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
						}
						echo"</table>";
					}
					?>
				</div>
		</form>
	</body>
</html>