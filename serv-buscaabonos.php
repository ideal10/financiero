<?php
require"comun.inc";
require"funciones.inc";
session_start();
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: SPID - Servicios Publicos</title>
<script>
//************* ver reporte ************

function verep(idfac)
{document.form1.oculto.value=idfac; document.form1.submit(); }
//************* genera reporte ************
function genrep(idfac)
{document.form2.oculto.value=idfac;document.form2.submit();}

function buscacta(e)
 {
	if (document.form2.cuenta.value!="")
	{document.form2.bc.value='1';document.form2.submit();}
 }

function validar()
{document.form2.submit();}

function buscater(e)
 {
	if (document.form2.tercero.value!="")
	{document.form2.bt.value='1';document.form2.submit();}
 }

function agregardetalle()
{
if(document.form2.numero.value!="" &&  document.form2.valor.value>0 &&  document.form2.banco.value!=""  )
{ 
				document.form2.agregadet.value=1;
	//			document.form2.chacuerdo.value=2;
				document.form2.submit();
 }
 else {
 alert("Falta informacion para poder Agregar");
 }
}

function eliminar(variable)
{
if (confirm("Esta Seguro de Eliminar"))
  {
document.form2.elimina.value=variable;
//eli=document.getElementById(elimina);
vvend=document.getElementById('elimina');
//eli.value=elimina;
vvend.value=variable;
document.form2.submit();
}
}
//************* genera reporte ************
function guardar()
{
if (document.form2.fecha.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
  	}
  }
  else{
  alert('Faltan datos para completar el registro');
  	document.form2.fecha.focus();
  	document.form2.fecha.select();
  }
}

function pdf()
{
document.form2.action="teso-pdfconsignaciones.php";
document.form2.target="_BLANK";
document.form2.submit(); 
document.form2.action="";
document.form2.target="";
}
</script>
<script type="text/javascript" src="css/calendario.js"></script>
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
  <td colspan="3" class="cinta"><a href="serv-abonos.php" ><img src="imagenes/add.png" alt="Nuevo" /></a> <img src="imagenes/guardad.png" alt="Guardar" /> <a onClick="document.form2.submit();" href="#"><img src="imagenes/busca.png" alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td></tr>	
</table><tr><td colspan="3" class="tablaprin"> 
 <form name="form2" method="post" action="serv-buscaabonos.php">
<table  class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="6">:. Buscar Abonos</td>
        <td width="139" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr >
        <td width="162" class="saludo1">CC/NIT:</td>
        <td ><input name="numero" type="text" value="" size="20" >
        </td>
         <td width="131" class="saludo1">Nombre Empleado: </td>
    <td ><input name="nombre" type="text" value="" size="80" ></td>
  
	   
          <input name="oculto" type="hidden" value="1">
        </tr>                       
    </table>    </form> <div class="subpantallac5">
      <?php
$oculto=$_POST['oculto'];
if($_POST[oculto])
{
$linkbd=conectar_bd();
$crit1=" ";
$crit2=" ";
if ($_POST[numero]!="")
$crit1=" and humretenempleados.empleado like '%".$_POST[numero]."%' ";
if ($_POST[nombre]!="")
$crit2=" and humretenempleados.nombre like '%".$_POST[nombre]."%'  ";
//sacar el consecutivo 
//$sqlr="select *from pptosideforigen where".$crit1.$crit2." order by pptosideforigen.codigo";
	$sqlr="select *from humretenempleados where humretenempleados.estado<>''".$crit1.$crit2." order by humretenempleados.id";

 //echo "<div><div>sqlr:".$sqlr."</div></div>";
$resp = mysql_query($sqlr,$linkbd);
$ntr = mysql_num_rows($resp);
$con=1;

echo "<table class='inicio' align='center' ><tr><td colspan='12' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='2'>Variables Encontradas: $ntr</td></tr><tr><td class='titulos2'>Codigo</td><td class='titulos2'>Descripcion</td><td class='titulos2'>CC/Nit</td><td class='titulos2'>Empleado</td><td class='titulos2'>Fecha</td><td class='titulos2'>Valor</td><td class='titulos2'>Valor Cuota</td><td class='titulos2'>Cuotas Faltantes</td><td class='titulos2'>Total Cuotas</td><td class='titulos2'>HABILITADO</td><td class='titulos2' width='5%'><center>Anular</td><td class='titulos2' width='5%'><center>Editar</td></tr>";	
//echo "nr:".$nr;<td class='titulos2'>Fecha</td>
$iter='saludo1';
$iter2='saludo2';
 while ($row =mysql_fetch_row($resp)) 
 {
	 $nemp=buscatercero($row[4]);
	echo "<tr ><td class='$iter'>$row[0]</td><td class='$iter'>$row[1]</td><td class='$iter'>$row[4]</td><td class='$iter'>$nemp</td><td class='$iter'>$row[3]</td><td class='$iter'>$row[5]</td><td class='$iter'>$row[8]</td><td class='$iter'>$row[7]</td><td class='$iter'>$row[6]</td><td class='$iter'>$row[10]</td><td class='$iter'><a href='#'><center><img src='imagenes/anular.png'></center></a></td><td class='$iter'><a href='hum-editalibranzas.php?idr=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
	 $con+=1;
	 $aux=$iter;
	 $iter=$iter2;
	 $iter2=$aux;
	
 }
 echo"</table>";
}
?></div>
 <br><br>
</td></tr>     
</table>
</body>
</html>