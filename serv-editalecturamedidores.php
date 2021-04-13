<?php
require"comun.inc";
require"funciones.inc";
session_start();
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml"><head>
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
function buscacta(e)
 {
if (document.form2.cuenta.value!="")
{
 document.form2.bc.value='1';
 document.form2.submit();
 }
 }
 
function buscactap(e)
 {
if (document.form2.cuentap.value!="")
{
 document.form2.bcp.value='1';
 document.form2.submit();
 }
 }

function validar()
{
document.form2.submit();
}

function agregardetalle()
{
if(  document.form2.concecont.value!="")
{ 
				document.form2.agregadet.value=1;
	//			document.form2.chacuerdo.vavlue=2;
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
if (document.form2.codigo.value!='' && document.form2.servicios.value!=''  && document.form2.tercero.value!=''  && document.form2.lectura.value>0)
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
  	}
  }
 else{
  alert('Faltan datos para completar el registro');
  	document.form2.codigo.focus();
  	document.form2.codigo.select();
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

function calcular()
{
cuota=document.getElementById('cuotas').value;
tdeuda=document.getElementById('deuda').value;	
total=tdeuda/cuota;
document.getElementById('vcuotas').value=total;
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
  <td colspan="3" class="cinta"><a href="serv-lecturamedidores.php" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#"  onClick="guardar();"><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="serv-buscalecturamedidores.php"> <img src="imagenes/busca.png"  alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
</tr>		  
</table>
<tr><td colspan="3" class="tablaprin" align="center"> 
<?php
$vigencia=date(Y);
$linkbd=conectar_bd();
 ?>	
<?php
if(!$_POST[oculto])
{
 		  $sqlr="select * from servlecturamedidores where cod_lectura=$_GET[idr]";
		 //echo $sqlr;
		  $res=mysql_query($sqlr,$linkbd);
		  while($row=mysql_fetch_row($res))
		  {
		     $_POST[codigo]=$row[0];		  
			 $_POST[fecha]=$row[1]; 	
		 	 $_POST[tercero]=$row[2];
			  $tercero= buscaclienteserv($_POST[tercero]);
			  $nresul=buscatercero($tercero);
			 $_POST[ntercero]=$tercero." - ".$nresul;
		 	 $_POST[nombre]=$row[5];
		 	 $_POST[servicios]=$row[3];
		 	 $_POST[lectura]=$row[4];			 
			}	 	  
}
?>

 <form name="form2" method="post" action="">
<?php  //***** busca tercero
			 if($_POST[bt]=='1')
			 {
			  $tercero= buscaclienteserv($_POST[tercero]);
			  $nresul=buscatercero($tercero); 
			  if($nresul!='')
			   {
			  $_POST[ntercero]=$tercero." - ".$nresul;  	
			  }
			 else
			 {
			  $_POST[ntercero]="";
			  }
			 }
			 ?>
 
    <table class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="8">.: Agregar Lectura Medidores</td><td class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr  >
	  <td  class="saludo1">Codigo Lectura:</td>
        <td ><input name="codigo" type="text" value="<?php echo $_POST[codigo]?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>        </td>
        <td class="saludo1">Fecha:</td><td ><input name="fecha" type="date" id="fc_1198971545" title="DD/MM/YYYY" size="10" value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) " >   </td>      <td class="saludo1">Servicio:</td>
        <td colspan="1"><input id="servicios" name="servicios" type="text" size="2" maxlength="2" value="<?php echo $_POST[servicios]?>" onKeyUp="return tabular(event,this)">
        </td>     
       </tr> 	  
	  		    <td class="saludo1">Cod Cliente:</td><td colspan="1" ><input id="tercero" type="text" name="tercero" size="12" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST[tercero]?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();"><input type="hidden" value="0" name="bt">
            <a href="#" onClick="mypop=window.open('serviciosclientes-ventana.php?objeto=tercero&nobjeto=ntercero&servicio=<?php echo $_POST[servicios]?>','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a></td><td colspan="2"><input id="ntercero" name="ntercero" type="text" value="<?php echo $_POST[ntercero]?>" size="100" readonly></td>
             <td class="saludo1">Valor Lectura:</td><td><input id="lectura" type="number" name="lectura" value="<?php echo $_POST[lectura]?>" size="3" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" min=0 onBlur=""></td>
            </tr>
         <tr>
 <td  class="saludo1">Descripcion:        </td>
        <td  colspan="3"><input name="nombre" type="text" value="<?php echo $_POST[nombre]?>" size="120" onKeyUp="return tabular(event,this)"> <input name="oculto" type="hidden" value="1">	</td>	<td><input type="button" value="Guardar" name="guardac" onClick="guardar()"></td> </tr>
    </table>

	 <?php
			 //***** busca tercero
			 if($_POST[bt]=='1')
			 {
			  $tercero= buscaclienteserv($_POST[tercero]);
			  $nresul=buscatercero($tercero);
			  if($nresul!='')
			   {
			  $_POST[ntercero]=$tercero." - ".$nresul;  	
  				?>
			  <script>
			  document.getElementById('lectura').focus();document.getElementById('lectura').select();</script>
			  <?php
			  }
			 else
			 {
			  $_POST[ntercero]="";
			  ?>
			  <script>
				alert("Tercero Incorrecto o no Existe, como Usuario de Servicios Publicos");				  
		  		document.form2.tercero.focus();	
			  </script>
			  <?php
			  }
			 }
		?>
    <?php
if(!$_POST[oculto])
{
	?>
	<script>			
	  document.form2.fecha.focus();	
	</script>    
    <?php
}
?>
    </form>
  <?php
$oculto=$_POST['oculto'];
if($_POST[oculto]=='2')
{
$linkbd=conectar_bd();
if ($_POST[codigo]!="" and $_POST[tercero]!="" and $_POST[lectura]!="" and  $_POST[servicios]!="")
 {
//	ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
	//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];	 
	$fechaf=$_POST[fecha];
	$sqlr="delete from servlecturamedidores  where  cod_lectura='$_POST[codigo]' ";	
	mysql_query($sqlr,$linkbd);
	 $sqlr="select  count(*) from servlecturamedidores  where cliente='$_POST[tercero]' and servicio='$_POST[servicios]' and fecha='$fechaf'";
		 //echo $sqlr;
		  $res=mysql_query($sqlr,$linkbd);
		  $row=mysql_fetch_row($res);
		  $existe=$row[0];
	if ($existe<=0)
	{
	 $nr="1";
	 $sqlr="INSERT INTO servlecturamedidores (cod_lectura,fecha,cliente,servicio,valormedicion,obs,estado)VALUES ('$_POST[codigo]','$fechaf','$_POST[tercero]','$_POST[servicios]',$_POST[lectura],'".$_POST[nombre]."','S')";
 //echo "sqlr:".$sqlr;
	  if (!mysql_query($sqlr,$linkbd))
		{
		 echo "<table class='inicio'><tr><td class='saludo1'><center><font color=blue><img src='imagenes/alert.png' > Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petición: <br><font color=red><b>$sqlr</b></font></p>";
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
		  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado la Lectura con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
		  ?>
		  <script >
			function recarga() 
				{
			var pagina="serv-lecturamedidores.php";
			location.href=pagina;
				} 
			setTimeout ("recarga()", 2000);
		 </script>
    <?php
  		}
	}
	else
	{
	   echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha almacenado la Lectura con Exito, ya existe una lectura anterior<img src='imagenes/alert.png' ></center></td></tr></table>"; 	
	   ?>
       <script>			
	  document.form2.fecha.focus();	
	</script> 
	<?php	   
	}
 }
else
 {
  echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear la Lectura <img src='imagenes/alert.png' ></center></td></tr></table>";
 }
}
?> </td></tr>
     
</table>
</body>
</html>