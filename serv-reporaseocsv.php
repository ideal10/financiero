<?php
header("content-disposition: attachment;filename=facturacionaseo.xls");
header("Content-Type: application/vnd.ms-excel");
header("Expires: 0");
header("Cache-Control: must-revalidate, post-check=0, pre-check=0");
require"comun.inc";
require"funciones.inc";
require"serviciospublicos.inc";
session_start();
$vigencias=$_GET['vigencias'];
$mes=$_GET['mes'];
?>
<html>
<body>
	<?php
 	$meses=array('','Enero','Febrero','Marzo','Abril','Mayo','Junio','Julio','Agosto','Septiembre','Octubre','Noviembre','Diciembre');
	$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
	$vigencia=$vigusu;
  	$vact=$vigusu;  
    $crit1=" ";
    $con=1;
	$crit2 = "where servliquidaciones_det.id_liquidacion=servliquidaciones.id_liquidacion and servliquidaciones_det.servicio LIKE '03'";
	//$crit3 = "and servliquidaciones_det.estrato LIKE '%".$_POST[select_estrato]."%'";
	$crit4 = "and servliquidaciones.vigencia = ".$vigencias." and (servliquidaciones.mes=$mes or  servliquidaciones.mesfin=$mes)";
	$crit5 = "order by servliquidaciones.codusuario, servliquidaciones.id_liquidacion";
	$sqlr1="select DISTINCT servliquidaciones.vigencia,servliquidaciones.mes,servliquidaciones.mesfin,servliquidaciones.codusuario,servliquidaciones.id_liquidacion, servliquidaciones_det.servicio, servliquidaciones_det.estrato, servliquidaciones_det.tarifa,servliquidaciones_det.subsidio,servliquidaciones_det.contribucion, servliquidaciones.fecha,servliquidaciones_det.valorliquidacion from servliquidaciones_det, servliquidaciones ".$crit2." ".$crit3." ".$crit4." ".$crit5."";		
	$linkbd=conectar_bd();
	$resp1 = mysql_query($sqlr1,$linkbd);
	$ntr = mysql_num_rows($resp1);
//echo  "sq:".$sqlr1;
echo "<table class='inicio' align='center' >
	<tr>
		<td width='150' class='titulos2'>NUID</td>
		<td width='150' class='titulos2'>No.Cuenta</td>
		<td width='50' class='titulos2'>Codigo Depto</td>
		<td width='50' class='titulos2'>Codigo Mpio</td>
		<td width='50' class='titulos2'>Zona IGAC</td>
		<td width='50' class='titulos2'>Sector IGAC</td>
		<td width='50' class='titulos2'>Mza IGAC</td>
		<td width='50' class='titulos2'>Predio IGAC</td>
		<td width='50' class='titulos2'>Cond. IGAC</td>
		<td width='150' class='titulos2'>Fecha Expedici&oacute;n</td>
		<td width='50' class='titulos2'>NUAP</td>
		<td width='150' class='titulos2'>Inicio Per&iacute;odo</td>
		<td width='100' class='titulos2'>Factura</td>
		<td width='50' class='titulos2'>Multiusuario</td>
		<td width='50' class='titulos2'>Refacturacion</td>
		<td width='50' class='titulos2'>No. Factura</td>
		<td width='50' class='titulos2'>Ubicacion</td>
		<td width='50' class='titulos2'>Clase de Uso</td>
		<td width='50' class='titulos2'>Cod. Clase de Uso</td>
		<td width='50' class='titulos2'>Cod. Producción</td>
		<td width='50' class='titulos2'>Hogar Comunitario</td>
		<td width='50' class='titulos2'>Días facturados</td>
		<td width='50' class='titulos2'>Tipo de Aforo</td>
		<td width='50' class='titulos2'>Producción del Suscriptor</td>
		<td class='titulos2'>Subsidio </td>
		<td class='titulos2'>Reliquidacion </td>
		<td class='titulos2'>Mora </td>
		<td class='titulos2'>Intereses </td>
		<td class='titulos2'>Saldo a Favor Usuario </td>
		<td class='titulos2'>Valor Total</td>
		<td class='titulos2'>Pagos del Cliente</td>
		<td class='titulos2'>Fx Recolección</td>
		<td class='titulos2'>Fx Barrido</td>
		<td class='titulos2'>Tarifa</td>
		<td class='titulos2'>Dirección</td>
		<td class='titulos2'>Facturación Conjunta</td>
		<td class='titulos2'>Facturación Subsidio</td>
		<td class='titulos2'>Dcto Recolección</td>
		<td class='titulos2'>Km de cuneta adicional</td>
	</tr>";	
	$iter='zebra1';
	$iter2='zebra2';
	$total=0;
 	while ($row =mysql_fetch_row($resp1)) {	
		//$servicios = buscar_servicio($row[1]);
     	//$estratos = buscaestrato_servicios($row[2]);
 		$sqlr="select *from servclientes where codigo='$row[3]'";
		$respc=mysql_query($sqlr,$linkbd);
		$rowc =mysql_fetch_row($respc);
		//echo $sqlr;
		echo "<tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\">
			<td >$rowc[2]</td>
			<td >$row[3]</td>
			<td>50</td>
			<td>223</td>
			<td>".substr($rowc[2],0,2)."</td>
			<td>".substr($rowc[2],2,2)."</td>
			<td>".substr($rowc[2],4,4)."</td>
			<td>".substr($rowc[2],8,4)."</td>
			<td>".substr($rowc[2],12,3)."</td>
			<td>$row[10]</td>
			<td>27488</td>
			<td>1-$row[1]-$row[0]</td>
			<td>$row[4]</td>
			<td></td>
			<td></td>
			<td></td>
			<td>2</td>";
			if(($rowc[3]>10)&&($rowc[3]<15))
				echo"<td>R</td>";
			else
				echo"<td>NR</td>";
			if($rowc[3]==11)
				echo"<td>1 Bajo-Bajo</td>";
			elseif($rowc[3]==12)
				echo"<td>2 Bajo</td>";
			elseif($rowc[3]==13)
				echo"<td>3 Medio-Bajo</td>";
			elseif($rowc[3]==14)
				echo"<td>4 Medio</td>";
			else
				echo"<td>No Residencial</td>";
			echo"<td>1</td>
			<td></td>
			<td>30</td>
			<td>1</td>
			<td>000000000.0000</td>
			<td>$row[8]</td>
			<td>0</td>
			<td>0</td>
			<td>0</td>
			<td>0</td>
			<td>$row[11]</td>
			<td>$row[11]</td>
			<td>0</td>
			<td>0</td>
			<td>$row[11]</td>
			<td>$rowc[4]</td>
			<td>0</td>
			<td>0</td>
			<td>0</td>
			<td>0</td>";
		echo"</tr>";	
 	}
 	echo"</table>";
 	?>
</body>
</html>