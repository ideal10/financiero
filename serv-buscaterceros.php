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
<title>:: SPID - Servicios Publicos</title>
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

function validar(formulario)
{
document.form2.action="serv-terceros.php";
document.form2.submit();
}

function cleanForm()
{
document.form2.nombre1.value="";
document.form2.nombre2.value="";
document.form2.apellido1.value="";
document.form2.apellido2.value="";
document.form2.documento.value="";
document.form2.codver.value="";
document.form2.telefono.value="";
document.form2.direccion.value="";
document.form2.email.value="";
document.form2.web.value="";
document.form2.celular.value="";
document.form2.razonsocial.value="";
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
  <td colspan="3" class="cinta"><a href="serv-terceros.php" ><img src="imagenes/add.png" alt="Nuevo" /></a> <img src="imagenes/guardad.png" alt="Guardar" /> <a onClick="document.form2.submit();" href="#"><img src="imagenes/busca.png" alt="Buscar" /></a>  <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td></tr>	
</table>

<tr><td colspan="3" class="tablaprin"> 
 <form name="form2" method="post" action="serv-buscaterceros.php">
<table  class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="4">:: Buscar Tercero</td><td class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr >
        <td class="saludo1">:: Nombre o apellidos:
        </td>
        <td><input name="nombre" type="text" value="" size="40">
        </td>
        <td class="saludo1">:: Documento:
        </td>
        <td><input name="documento" type="text" id="documento" value="">
          <input name="oculto" type="hidden" value="1"></td>
       </tr>                       
    </table>    </form>
	<div class="subpantalla">
      <?php
$oculto=$_POST['oculto'];
if($_POST[oculto])
{
$linkbd=conectar_bd();
$crit1=" ";
$crit2=" ";
if ($_POST[nombre]!="")
$crit1=" and (terceros.nombre1 like '%".$_POST[nombre]."%' or terceros.nombre2 like '%".$_POST[nombre]."%' or terceros.apellido1 like '%".$_POST[nombre]."%' or terceros.apellido2 like '%".$_POST[nombre]."%' or terceros.razonsocial like '%".$_POST[nombre]."%') ";
if ($_POST[documento]!="")
$crit2=" and terceros.cedulanit like '%$_POST[documento]%' ";
//sacar el consecutivo 
$sqlr="select *from terceros where terceros.estado='S'".$crit1.$crit2." order by terceros.apellido1,terceros.apellido2,terceros.nombre1,terceros.nombre2";
	// echo "<div><div>sqlr:".$sqlr."</div></div>";
$resp = mysql_query($sqlr,$linkbd);
$ntr = mysql_num_rows($resp);
$con=1;
echo "<table class='inicio' align='center' width='99%'><tr><td colspan='8' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='8'>Terceros Encontrados: $ntr</td></tr><tr><td class='titulos2' width='2%'>Item</td><td class='titulos2' width='30%'>RAZON SOCIAL</td><td class='titulos2' width='10%'>PRIMER APELLIDO</td><td class='titulos2' width='10%'>SEGUNDO APELLIDO</td><td class='titulos2' width='10%'>PRIMER NOMBRE</td><td class='titulos2' width='10%'>SEGUNDO NOMBRE</td><td class='titulos2' width='4%'>DOCUMENTO</td><td class='titulos2' width='3%'>EDITAR</td></tr>";	
//echo "nr:".$nr;
$iter='saludo1';
$iter2='saludo2';
 while ($row =mysql_fetch_row($resp)) 
 {
	 echo "<tr ><td class='$iter'>$con</td><td class='$iter'>".strtoupper($row[5])."</td><td class='$iter'>".strtoupper($row[3])."</td><td class='$iter'>".strtoupper($row[4])."</td><td class='$iter'>".strtoupper($row[1])."</td><td class='$iter'>".strtoupper($row[2])."<td class='$iter'>$row[12] </td><td class='$iter'><a href='serv-editaterceros.php?idter=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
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