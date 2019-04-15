<?php
require_once "../comun.inc";
require_once "../funciones.inc";
$linkbd=conectar_bd();	

$tipocom=$_POST['tipocom'];
$numtipo=$_POST['numtipo'];
$vigencia=$_POST['vigencia'];

$tabla='<table width="70%">
	<tr>
		<td>Cuenta</td>
		<td>Tercero</td>
		<td>Detalle</td>
		<td align="center">Valor</td>
	</tr>';
	$sql="SELECT cuenta, tercero, detalle, valdebito FROM pptocomprobante_det WHERE vigencia='$vigencia' AND tipo_comp='$tipocom' AND numerotipo='$numtipo'";
	$result=mysql_query($sql, $linkbd);
	while($row=mysql_fetch_array($result)){
		$tabla.='<tr>
			<td class="cssdeta">'.$row[0].'</td>
			<td class="cssdeta">'.$row[1].'</td>
			<td class="cssdeta">'.$row[2].'</td>
			<td class="cssdeta" align="right">'.number_format($row[3],2).'</td>
		</tr>';
	}
$tabla.='</table>';
	
$data_row = array('detalle'=>$tabla);
header('Content-Type: application/json');
echo json_encode($data_row);

?>