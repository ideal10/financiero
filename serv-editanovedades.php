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
//if (document.form2.codigo.value!='' && document.form2.nombre.value!='')
if (document.form2.codigo.value!='' && document.form2.nombre.value!='' && document.form2.servicios.value!='' && document.form2.novedad.value!='' && document.form2.tercero.value!='' && document.form2.deuda.value>0 && document.form2.cuotas.value>0 && document.form2.fecha.value!='')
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
  <td colspan="3" class="cinta"><a href="serv-novedades.php" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#"  onClick="guardar();"><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="serv-buscanovedades.php"> <img src="imagenes/busca.png"  alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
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
 		 $fec=date("d/m/Y");
		 $_POST[fecha]=$fec; 	
 	 	 $_POST[tipo]='S';
		 $_POST[deuda]=0;
		 $_POST[cuotas]=0;
		 $_POST[vcuotas]=0;		 		  			 
		 $_POST[valor]=0;	
		  $sqlr="select * from servnovedades where id=$_GET[idr]";
		 //echo $sqlr;
		  $res=mysql_query($sqlr,$linkbd);
		  while($row=mysql_fetch_row($res))
		  {
		     $_POST[codigo]=$row[0];		  
			 $_POST[fecha]=$row[3]; 	
		 	 $_POST[nombre]=$row[2];
		 	 $_POST[servicios]=$row[5];
		 	 $_POST[novedad]=$row[4];			 
			 $_POST[tercero]=$row[1];
			 $_POST[deuda]=$row[6];
			 $_POST[cuotas]=$row[7];
			 $_POST[vcuotas]=$row[9];		 		  			 
			 $_POST[valor]=$row[3];	
			 $_POST[habilita]=$row[11];	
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
        <td class="titulos" colspan="8">.: Agregar Cobros Adicionales</td><td class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr  >
	  <td  class="saludo1">Codigo:        </td>
        <td ><input name="codigo" type="text" value="<?php echo $_POST[codigo]?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly>        </td>
        <td class="saludo1">Fecha:</td><td ><input name="fecha" type="date"  value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) "  maxlength="10">         </td>
        <td  class="saludo1">Descripcion: </td>
        <td ><input name="nombre" type="text" value="<?php echo $_POST[nombre]?>" size="80" onKeyUp="return tabular(event,this)">        <input name="oculto" type="hidden" value="1">		  </td>
        <td class="saludo1">Habilitar</td><td><select name="habilita">
		   <option value="H" <?php if($_POST[habilita]=='H') echo "SELECTED"; ?>>Habilitado</option>
             <option value="D" <?php if($_POST[habilita]=='D') echo "SELECTED"; ?>>Deshabilitado</option>
		  </select></td>
       </tr> 
      </table>
	    <table class="inicio">
	   <tr><td colspan="8" class="titulos">Detalle Cobros Adicionales</td></tr>                  
        <tr>	     
            <td class="saludo1">Servicio:</td>
        <td colspan="1">
        	<select name="servicios"   onKeyUp="return tabular(event,this)" onChange="validar()">
    		  <option value="">Seleccione ....</option>
	<?php
	$linkbd=conectar_bd();
	$sqlr="select *from servservicios ";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
				    {
					echo "<option value='$row[0]' ";
					$i='$row[0]';		
					 if(0==strcmp($row[0],$_POST[servicios]))
			 			{
						 echo "SELECTED";
						 }
					  echo ">".strtoupper($row[0]." - ".$row[1])."</option>";	 	 
					}	 	
	?>
   </select>
        </td>  
	  <td class="saludo1">Novedad:</td>
	  <td colspan="3" ><select name="novedad" id="novedad" >
				  <option value="-1">Seleccione ....</option>
					<?php
					 $sqlr="Select * from  servotroservicios where estado='S' order by codigo";
		 		$resp = mysql_query($sqlr,$linkbd);
				while ($row =mysql_fetch_row($resp)) 
				{
				$i=$row[0];
				echo "<option value=$row[0] ";
				if($i==$_POST[novedad])
			 	{
				 echo "SELECTED";
				 $_POST[novedadnom]=$row[0]." - ".$row[3]." - ".$row[1];
				 }
				echo " >".$row[0]." - ".$row[3]." - ".$row[1]."</option>";	  
			     }   
				?>
		  </select><input id="novedadnom" name="novedadnom" type="hidden" value="<?php echo $_POST[novedadnom]?>" ></td>        
          </tr>                
	  		  <tr>
	  		    <td class="saludo1">Cod Cliente:</td><td colspan="6" ><input id="tercero" type="text" name="tercero" size="12" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST[tercero]?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();"><input type="hidden" value="0" name="bt">
            <a href="#" onClick="mypop=window.open('serviciosclientes-ventana.php?objeto=tercero&nobjeto=ntercero&servicio=<?php echo $_POST[servicios]?>','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a><input id="ntercero" name="ntercero" type="text" value="<?php echo $_POST[ntercero]?>" size="100" readonly></td></tr>
         <tr>
		  <td   class="saludo1">Deuda:</td><td ><input id="deuda" type="text" name="deuda" value="<?php echo $_POST[deuda]?>" size="15" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="calcular()" readonly></td>
             <td class="saludo1">Cuotas:</td><td><input id="cuotas" type="number" name="cuotas" value="<?php echo $_POST[cuotas]?>" size="3" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" min=1 onBlur="calcular()" readonly></td>
          <td  class="saludo1">Valor Cuota:</td><td ><input id="vcuotas" type="text" name="vcuotas" value="<?php echo $_POST[vcuotas]?>" size="12" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" readonly></td>
	  </tr>
    </table>
	 <?php
			//**** busca cuenta
			if($_POST[bc]!='')
			 {
			  $nresul=buscacuenta($_POST[cuenta]);
			  if($nresul!='')
			   {
			  $_POST[ncuenta]=$nresul;
  			  ?>
			<script>
			  document.getElementById('cuentap').focus();
			  document.getElementById('cuentap').select();
			  document.getElementById('bc').value='';
			  </script>
			  <?php
			  }
			 else
			 {
			  $_POST[ncuenta]="";
			  ?>
			  <script>alert("Cuenta Incorrecta");document.form2.cuenta.focus();</script>
			  <?php
			  }
			 }
		?>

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
			  document.getElementById('retencion').focus();document.getElementById('retencion').select();</script>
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
    
    </form>
  <?php
$oculto=$_POST['oculto'];
if($_POST[oculto]=='2')
{
$linkbd=conectar_bd();
if ($_POST[nombre]!="")
 {
	//ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
	//$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];	
	$fechaf=$_POST[fecha]; 
 $nr="1";
 //$sqlr="INSERT INTO servnovedades (id,cliente,descripcion,fecha,cod_otroserv,servicio,deuda,ncuotas,sncuotas,valorcuota,estado,habilitado)VALUES ('$_POST[codigo]','$_POST[tercero]','".$_POST[nombre]."','$fechaf','$_POST[novedad]','$_POST[servicios]',$_POST[deuda],$_POST[cuotas],$_POST[cuotas],$_POST[vcuotas],'S','H')";
 $sqlr="UPDATE servnovedades set id='$_POST[codigo]',cliente='$_POST[tercero]',descripcion='".$_POST[nombre]."',fecha='$fechaf',cod_otroserv='$_POST[novedad]',servicio='$_POST[servicios]',deuda=$_POST[deuda],ncuotas=$_POST[cuotas],valorcuota=$_POST[vcuotas], habilitado='$_POST[habilita]'  where id='$_POST[codigo]'";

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
  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Cobro Adicional con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
  }	
 }
else
 {
  echo "<table class='inicio'><tr><td class='saludo1'><center>Falta informacion para Crear el  Cobro Adicional <img src='imagenes/confirm.png' ></center></td></tr></table>";
 }
}
?> </td></tr>
     
</table>
</body>
</html>