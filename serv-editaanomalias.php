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
<title>:: Spid - Servicios Publicos</title>
<script>
//************* ver reporte ************
//***************************************
function verep(idfac)
{
  document.form1.oculto.value=idfac;document.form1.submit();
  }
//************* genera reporte ************
//***************************************
function genrep(idfac)
{
  document.form2.oculto.value=idfac;
  document.form2.submit();
  }
</script>
<script type="text/javascript" src="css/programas.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
<tr>
  <td colspan="3" class="cinta"><a href="serv-anomalias.php" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#"  onClick="document.form2.submit();"><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="serv-buscaanomalias.php"> <img src="imagenes/busca.png"  alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a> </td>
</tr>		 
</table> 
<tr><td colspan="3" class="tablaprin" align="center"> 
 <form name="form2" method="post" action="serv-anomalias.php">
 <?php
 $linkbd=conectar_bd();
if($_POST[oculto]=="")
{	
	$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
	$sqlr="select *from servanomalias where id=$_GET[idr]";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	    $_POST[id]=$row[0];
		$_POST[codigo]=$row[0];
		$_POST[nombre]=$row[1];
		$_POST[estado]=$row[2];		
	}		 
}
?>
   <table class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="6">.: Agregar Anomalias de Lectura</td>
        <td class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr  >
      <td class="saludo1">.: Codigo Anomalia de Lectuara:
        </td>
        <td><input name="codigo" type="text" value="<?php echo $_POST[codigo]?>" size="4" onKeyUp="return tabular(event,this)" readonly>
        </td>
        <td class="saludo1">.: Nombre Anomalia de Lectura:
        </td>
        <td><input name="nombre" type="text" value="<?php echo $_POST[nombre]?>" size="80" onKeyUp="return tabular(event,this)">
        </td>
        <td class="saludo1">.: Activo:
        </td>
        <td><select name="estado" id="estado" >
          <option value="S" <?php if($_POST[estado]=='S') echo "SELECTED"?>>SI</option>
          <option value="N" <?php if($_POST[estado]=='N') echo "SELECTED"?>>NO</option>
        </select> <input name="id" type="hidden" value="<?php echo $_POST[id]?>">    <input name="oculto" type="hidden" value="1">     </td>
       </tr>  
	   <tr><td></td></tr>                  
    </table>
    </form>
  <?php
$oculto=$_POST['oculto'];
if($_POST[oculto])
{
$linkbd=conectar_bd();
if ($_POST[nombre]!="")
 {
 $nr="1";
 $sqlr="update servanomalias set nombre='".utf8_decode($_POST[nombre])."', estado='$_POST[estado]' where id=$_POST[id]";
 //echo "sqlr:".$sqlr;
  if (!mysql_query($sqlr,$linkbd))
	{
	 echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
//	 $e =mysql_error($respquery);
	 echo "Ocurrió el siguiente problema:<br>";
  	 //echo htmlentities($e['message']);
  	 echo "<pre>";
     ///echo htmlentities($e['sqltext']);
    // printf("\n%".($e['offset']+1)."s", "^");
     echo "</pre></center></td></tr></table>";
	}
  else
  {
  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
  }
 }
else
 {
  echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear la Anomalia</H2></center></td></tr></table>";
 }
}
?> </td></tr>
     
</table>
</body>
</html>