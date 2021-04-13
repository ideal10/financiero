<?php
require "comun.inc";
require"funciones.inc";
//require "encrip.inc";
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html; charset=iso-8859-1" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: Spid - Servicios P&uacute;blicos</title>
<script language="javascript">
var anterior;

function ponprefijo(pref,nombr,razons,medidor){  
	parent.document.getElementById('tercero').value =pref;
	parent.document.getElementById('medidor').value =medidor;
	if (razons==""){parent.document.getElementById('ntercero').value =nombr;}
	else {parent.document.getElementById('ntercero').value =razons;}
    parent.despliegamodal("hidden");
} 
</script> 
<script type="text/javascript" src="css/calendario.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<?php titlepag();?>
</head>
<body >
  <form action="" method="post" enctype="multipart/form-data" name="form1">
  <?php
  if($_POST[oculto]=="")
  {
  $_POST[tobjeto]=$_GET[objeto];
  $_POST[tnobjeto]=$_GET[nobjeto];
  $_POST[tserv]=$_GET[servicio];
  }
  ?>
<table  class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="4">:: Buscar Tercero</td>
      </tr>
      <tr >
        <td class="saludo1">Nombre o apellidos:
        </td>
        <td><input name="nombre" type="text" value="" size="40">
        </td>
        <td class="saludo1">Documento:
        </td>
        <td><input name="documento" type="text" id="documento" value="">			      <input type="submit" name="Submit" value="Buscar" >
          <input name="oculto" type="hidden" value="1"><input name="tserv" type="hidden" value="<?php echo $_POST[tserv]?>"><input name="tobjeto" type="hidden" value="<?php echo $_POST[tobjeto]?>"><input name="tnobjeto" type="hidden" value="<?php echo $_POST[tnobjeto]?>"></td>
       </tr>                       
    </table> </form>
      <?php
$oculto=$_POST['oculto'];
if($_POST[oculto])
{
$linkbd=conectar_bd();
$crit1=" ";
$crit2=" ";
if ($_POST[nombre]!="")
$crit1=" and (t.nombre1 like '%".$_POST[nombre]."%' or t.nombre2 like '%".$_POST[nombre]."%' or t.apellido1 like '%".$_POST[nombre]."%' or t.apellido2 like '%".$_POST[nombre]."%' or t.razonsocial like '%".$_POST[nombre]."%' or t.cedulanit like '%$_POST[documento]%) ";
if ($_POST[documento]!="")
$crit2=" and s.terceroactual like '%$_POST[documento]%' ";
//sacar el consecutivo 
$sqlr="select t.razonsocial,t.apellido1,t.apellido2,t.nombre1,t.nombre2, t.cedulanit, s.codigo, t.tipodoc, s.direccion from terceros t, servclientes s where s.terceroactual=t.cedulanit and t.estado='S'".$crit1.$crit2." order by t.apellido1,t.apellido2,t.nombre1,t.nombre2";
//	echo "<div><div>sqlr:".$sqlr."</div></div>";
$resp = mysql_query($sqlr,$linkbd);
$ntr = mysql_num_rows($resp);
$con=1;
echo "
<table class='inicio' align='center' width='99%'>
	<tr>
		<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
	</tr>
	<tr>
		<td colspan='8'>Terceros Encontrados: $ntr</td>
	</tr>
	<tr>
		<td class='titulos2' style=\"width:3%\">Item</td>
		<td class='titulos2' style=\"width:3%\">CODIGO CLIENTE</td>
		<td class='titulos2' width='30%'>DIRECCION</td>
		<td class='titulos2' width='30%'>RAZON SOCIAL</td>
		<td class='titulos2' width='40%'>CLIENTE</td>
		<td class='titulos2' width='4%'>DOCUMENTO</td>
	</tr>";	
//echo "nr:".$nr;
$iter='saludo1';
$iter2='saludo2';
 	while ($row =mysql_fetch_row($resp)) 
 	{
   		if ($row[7]=='31'){$ntercero=$row[0];}
   		else {$ntercero=$row[1].' '.$row[2].' '.$row[3].' '.$row[4];
   	}
	$nombrecom=strtoupper($row[1])." ".strtoupper($row[2])." ".strtoupper($row[3])." ".strtoupper($row[4]);
   	$sqlr2="select codigo from servmedidores where cliente=".$row[6];
	$resp2=mysql_query($sqlr2,$linkbd);
	$row2=mysql_fetch_row($resp2);
	if($row2[0]==""){$medidor="Medidor No Asignado";}
	else{$medidor=$row2[0];}
	 ?>
     <tr onClick="javascript:ponprefijo('<?php echo $row[6] ?>','<?php echo  $nombrecom ?>','<?php echo $row[0] ?>','<?php echo strtoupper($medidor) ?>')">
	 <?php 
	 echo "
	 <td class='$iter'>$con</td>
	 <td class='$iter'>".strtoupper($row[6])."</td>
	 <td class='$iter'>".strtoupper($row[8])."</td>
	 <td class='$iter'>".strtoupper($row[0])."</td>
	 <td class='$iter'>".$nombrecom."</td>
	 <td class='$iter'>$row[5]</td>
	 </tr>";
	 $con+=1;
	 $aux=$iter;
	 $iter=$iter2;
	 $iter2=$aux;
 }
 echo"</table>";
}
?>
</body>
</html>
