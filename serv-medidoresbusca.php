<?php
require"comun.inc";
require"funciones.inc";
session_start();
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: Spid - Servicios P&uacute;blicos</title>
<script>
//************* ver reporte ************
//***************************************
function verep(idfac)
{
  document.form1.oculto.value=idfac;
  document.form1.submit();
  }
//************* genera reporte ************
//***************************************
function genrep(idfac)
{
  document.form2.oculto.value=idfac;
  document.form2.submit();
  }
//************* genera reporte ************
//***************************************
function guardar()
{
if (document.form2.documento.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
  	}
  }
  else{
  alert('Faltan datos para completar el registro');
  }
 }
 
function eliminar_inf(codigo)
{
	document.getElementById('iddel').value=codigo;
	document.getElementById('ocudel').value="1";
	document.form2.submit();
}

function despliegamodal(_valor)
			{document.getElementById("bgventanamodal3").style.visibility=_valor;}

function validar(formulario)
{
document.form2.action="cont-terceros.php";
document.form2.submit();
}
</script>
<script type="text/javascript" src="css/programas.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
        <tr>
  <td colspan="3" class="cinta"><a href="serv-medidores.php" ><img src="imagenes/add.png"  alt="Nuevo" border="0" /></a> <a href="#"  onClick="guardar()"><img src="imagenes/guarda.png"  alt="Guardar" /></a> <a href="#" onClick="document.form2.submit()"><img src="imagenes/busca.png"  alt="Buscar" border="0" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
</tr>
</table>	
<tr><td colspan="4" class="tablaprin"> 
 <form name="form2" method="post" action="serv-medidoresbusca.php">
<table  class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="5">:: Buscar Medidor </td>
        <td width="11%" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr >
        <td width="3%" class="saludo1">C&oacute;digo:</td>
        <td width="10%"><input name="codigo" type="text" value=""   maxlength="10">
        </td>
        <td width="4%" class="saludo1">Cliente:</td>
        <td width="10%">
        	<input name="cliente" type="text" id="cliente" style="width:100%" value="" >
          	<input name="oculto" type="hidden" value="1">
            <input name="ocudel" id="ocudel" type="hidden" value="<?php echo $_POST[ocudel]?>">
            <input name="iddel" id="iddel" type="hidden" value="<?php echo $_POST[iddel]?>">
         </td>
          <td width="15%"></td>
          <td width="2%"></td>
       </tr>                       
    </table>
    <div class="subpantallac5">
      <?php
		  if($_POST['ocudel']=="1")
		{
			$linkbd=conectar_bd();
			$sqlr="select * from servmedidores where codigo=".$_POST[iddel]." and cliente='' ";  
			$res=mysql_query($sqlr,$linkbd);  
			if (mysql_num_rows($res) == 1)  
			{  
				$sqlr ="DELETE FROM servmedidores WHERE codigo=".$_POST[iddel];
				if(mysql_query($sqlr,$linkbd)){ ?> <script> alert("El Medidor se Elimino con exito");</script><?php }
			}
			else {?> <script>despliegamodal('visible');</script><?php }
			$_POST['ocudel']="2";
		}
$oculto=$_POST['oculto'];
if($_POST[oculto])
{
$linkbd=conectar_bd();
$crit1=" ";
$crit2=" ";
if ($_POST[codigo]!="")
$crit1=" and (servmedidores.codigo like '%".$_POST[codigo]."%') ";
if ($_POST[cliente]!="")
$crit2=" and servmedidores.cliente like '%$_POST[cliente]%' ";
//sacar el consecutivo 
$sqlr="select *from servmedidores where servmedidores.estado<>'' ".$crit1.$crit2." order by servmedidores.codigo";
// echo "<div><div>sqlr:".$sqlr."</div></div>";
$resp = mysql_query($sqlr,$linkbd);
$ntr = mysql_num_rows($resp);
$con=1;
echo "<table class='inicio' align='center' width='80%'>
	<tr>
		<td colspan='10' class='titulos'>.: Resultados Busqueda:</td>
	</tr>
	<tr>
		<td colspan='5'>Encontrados: $ntr</td>
	</tr>
	<tr>
		<td width='5%' class='titulos2'>C&oacute;digo</td>
		<td class='titulos2'>Fabricante</td>
		<td class='titulos2'>Marca</td>
		<td class='titulos2'>Serial</td>
		<td class='titulos2'>Di&aacute;metro</td>
		<td class='titulos2'>Cliente</td>
		<td class='titulos2'>Fecha Activaci&oacute;n</td>
		<td class='titulos2' width='5%'>Estado</td>
		<td class='titulos2' width='5%'>Editar</td>
		<td class='titulos2' width='5%'>Eliminar</td>
	</tr>";	
//echo "nr:".$nr;
$iter='saludo1';
$iter2='saludo2';
 while ($row =mysql_fetch_row($resp)) 
 {
	 echo "
	 	<tr >
	 		<td class='$iter'>".strtoupper($row[0])."</td>
			<td class='$iter'>".utf8_decode(strtoupper($row[2]))."</td>
			<td class='$iter'>$row[3] </td>
			<td class='$iter'>$row[4] </td>
			<td class='$iter'>$row[6] </td>
			<td class='$iter'>$row[8] </td>
			<td class='$iter'>$row[7] </td>
			<td class='$iter'>$row[9] </td>
			<td class='$iter'><a href='serv-medidoresedita.php?idproceso=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td>
			<td class='$iter'><a href='#' onClick='eliminar_inf(\"".$row[0]."\");'><center><img src='imagenes/del.png'></center></a></td>
		</tr>";
	 $con+=1;
	 $aux=$iter;
	 $iter=$iter2;
	 $iter2=$aux;
 }
 echo"</table>";
 	
	
}
?></div></form>
</td></tr>     
</table>
</body>
</html>