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
<title>:: SPID- Servicios Publicos</title>
<script>
function buscacta(e)
 {
if (document.form2.cuenta.value!="")
{
 document.form2.bc.value='1';
 document.form2.submit();
 }
 }

function validar()
{
document.form2.submit();
}

function agregardetalle()
{
if(document.form2.tipop.value!="" )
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
//***************************************
function guardar()
{

if (document.form2.vigencia.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
	//document.form2.action="pdfcdp.php";
  	}
  }
  else{
  alert('Faltan datos para completar el registro');
  	document.form2.tercero.focus();
  	document.form2.tercero.select();
  }
}

function buscater(e)
 {
if (document.form2.tercero.value!="")
{
 document.form2.bt.value='1';
 document.form2.submit();
 }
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
  <td colspan="3" class="cinta"><a href="serv-estratos.php" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#"  onClick="guardar();"><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="serv-editaestratos.php"> <img src="imagenes/busca.png"  alt="Buscar" /></a></td>
</tr>		  
</table>
<tr><td colspan="3" class="tablaprin" align="center"> 
<form  name="form2" method="post" action="">
<?php
if($_POST[oculto]=="")
{
	$linkbd=conectar_bd();
	$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
	$_POST[vigencia]=$vigusu; 	
	$sqlr="select *from servestratos order by id";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	    $_POST[dids][]=$row[0];
		$_POST[dcuentas][]=$row[1];
		$_POST[dtcuentas][]=$row[2];		 
	}		 
}
if ($_POST[chacuerdo]=='2')
					 {
				    $_POST[dcuentas]=array();
				    $_POST[dncuetas]=array();
				    $_POST[dingresos]=array();
				    $_POST[dgastos]=array();
					$_POST[diferencia]=0;
					$_POST[cuentagas]=0;
					$_POST[cuentaing]=0;																			
					 }	
?>
 <?php if($_POST[bt]=='1')
			 {
			  $nresul=buscatercero($_POST[tercero]);
			  if($nresul!='')
			   {
			  $_POST[ntercero]=$nresul;
			  }
			 else
			 {
			  $_POST[ntercero]="";
			  }
			 }
			 
			 ?>
 
    <table class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="6">Estratos</td>
        <td width="72" class="cerrar" ><a href="teso-principal.php">  Cerrar</a></td></tr>
      <tr ><td width="60" class="saludo1">Clasificacion:</td><td width="348"><select name="tipop" onChange="validar();">
       <option value="">Seleccione ...</option>
				  <option value="urbano" <?php if($_POST[tipop]=='urbano') echo "SELECTED"?>>Urbano</option>
  				  <option value="rural" <?php if($_POST[tipop]=='rural') echo "SELECTED"?>>Rural</option>
				  </select></td>
                  <td class="saludo1">Codigo:</td><td><input type="text" value="<?php echo $_POST[nestrato]?>" name="nestrato" size="4"></td>
<td class="saludo1">Nombre:</td><td> <input type="text" value="<?php echo $_POST[nestrato]?>" name="nestrato">
<input type="button" name="agregar" id="agregar" value="   Agregar   " onClick="agregardetalle()" ><input type="hidden" value="0" name="agregadet">  <input type="hidden" value="0" name="oculto">	</td></tr>     	     
      </table>
	 	   <div class="subpantallac2">
	   <table class="inicio" style="width:35%">
	   <tr>
          <td class="titulos" colspan="3">Detalle Estratos</td>
        </tr>
		<tr>
        <td class="titulos2">Codigo</td>
		<td class="titulos2">Clasificacion</td>
		<td class="titulos2">Nombre</td>
		<td class="titulos2"><img src="imagenes/del.png"><input type='hidden' name='elimina' id='elimina'></td>
		</tr>
		<?php 
		
		  //***** busca tercero
			 if($_POST[bt]=='1')
			 {
			  $nresul=buscatercero($_POST[tercero]);
			  if($nresul!='')
			   {
			  $_POST[ntercero]=$nresul;
  				?>
			  <script>
			  document.getElementById('banco').focus();document.getElementById('banco').select();</script>
			  <?php
			  }
			 else
			 {
			  $_POST[ntercero]="";
			  ?>
			  <script>
		  		document.form2.tercero.focus();	
			  </script>
			  <?php
			  }
			  }
		if ($_POST[elimina]!='')
		 { 
		 //echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
		 $posi=$_POST[elimina];
		 unset($_POST[dids][$posi]);
 		 unset($_POST[dcuentas][$posi]);
		 unset($_POST[dtcuentas][$posi]);		 	 
		 $_POST[dcuentas]= array_values($_POST[dcuentas]); 
  		  $_POST[dtcuentas]= array_values($_POST[dtcuentas]); 		 		 		 		 		 
		 }	 
		 if ($_POST[agregadet]=='1')
		 {
	     $_POST[dcuentas][]=$_POST[nestrato];
		// $_POST[dcuentas][]=$_POST[estrato];		
		 $_POST[dtcuentas][]=$_POST[tipop];		 
		 $_POST[agregadet]=0;
		  ?>
		 <script>
		  		//document.form2.cuenta.focus();	
				document.form2.banco.value="";
				document.form2.nbanco.value="";
				document.form2.cb.value="";
				document.form2.cuenta.select();
		  		document.form2.cuenta.focus();	
		 </script>
		  <?php
		  }
		 for ($x=0;$x<count($_POST[dcuentas]);$x++)
		 {		 
		 echo "<tr><td class='saludo2'><input name='dids[]' value='".$_POST[dids][$x]."' type='text' size='10' readonly><input name='dtcuentas[]' value='".$_POST[dtcuentas][$x]."' type='text' size='10' readonly></td><td><input name='dcuentas[]' value='".$_POST[dcuentas][$x]."' type='text' size='30' readonly></td><td class='saludo2'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
		 }
		?>
	   </table>
	   </div>
	  <?php
if($_POST[oculto]=='2')
{
	$linkbd=conectar_bd();
 	ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
	$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	$sqlr="delete from servestratos";
	mysql_query($sqlr,$linkbd);
	//$sqlr="delete from tesotarifaspredial where vigencia=".$_POST[vigencia];
	//mysql_query($sqlr,$linkbd);
	//************** modificacion del presupuesto **************
	for($x=0;$x<count($_POST[dcuentas]);$x++)
	 {
	$sqlr="insert into servestratos(id,descripcion,tipo,estado) values(".$_POST[dids][$x].",'".$_POST[dcuentas][$x]."','".$_POST[dtcuentas][$x]."','S')";	  
	if (!mysql_query($sqlr,$linkbd))
	{
	 echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png'> Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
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
		  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado los Estratos con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
		  ?>
		  <script>
		  document.form2.tercero.value="";
		  document.form2.ntercero.value="";
		  </script>
		  <?php
		  }
	}	  
}

?>	
   </form>
</table>
</body>
</html>