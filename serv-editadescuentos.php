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

function validar()
{
document.form2.submit();
}

function agregardetalle()
{
if(document.form2.valor.value!="")
{ 
				document.form2.agregadet.value=1;
	//			document.form2.chacuerdo.vavlue=2;
	  	document.form2.oculto.value=1;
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
if (document.form2.codigo.value!='' && document.form2.nombre.value!='')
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
  <td colspan="3" class="cinta"><a href="serv-subsidios.php" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#"  onClick="guardar();"><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="serv-buscasubsidios.php"> <img src="imagenes/busca.png"  alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
</tr>		  
</table>
<tr><td colspan="3" class="tablaprin" align="center"> 
<?php
$vigencia=date(Y);
$linkbd=conectar_bd();
 $vigusu=vigencia_usuarios($_SESSION[cedulausu]); 
 ?>	
<?php
//echo "occ:".$_POST[oculto];
if($_POST[oculto]=="")
{
		 $sqlr="select *from servdescuentos where  servdescuentos.codigo='$_GET[idr]' ";
//echo $sqlr;
 $cont=0;
 	$resp = mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($resp))
	{	 $_POST[codigo]=$row[0];
		 $_POST[nombre]=$row[1]; 	
 	 	 $_POST[cuenta]=$row[3];
  	 	 $_POST[ncuenta]=buscacuentapres($row[3],1);
		 $_POST[concecont]=$row[2];
		 $_POST[servicios]=$row[4];		 
	}
	//***detalle
	 $sqlr="select *from servdescuentos_det where  servdescuentos_det.codigo='$_GET[idr]' ";
//echo $sqlr;
	 $cont=0;
 	$resp = mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($resp))
	{
		 $_POST[dtipo][]=$row[2];
		 $_POST[destrato][]=$row[3];	
		 $_POST[dnestrato][]=strtoupper(buscaestrato_servicios($row[3]));
		 $_POST[dranini][]=$row[4];
		 $_POST[dranfin][]=$row[5];
		 $_POST[dtiposv][]=$row[6];		 			 
		  $_POST[dvalores][]=$row[7];
	}	 
}
?>

 <form name="form2" method="post" action="">
 <?php //**** busca cuenta
  			if($_POST[bc]!='')
			 {
			  $nresul=buscacuentapres($_POST[cuenta],1);			
			  if($nresul!='')
			   {
			  $_POST[ncuenta]=$nresul;
			   }
			  else
			  {
			   $_POST[ncuenta]="";	
			   }
			 }
			 
			 ?>
 
    <table class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="8">.: Agregar Subsidios</td><td width="112" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr  >
	  <td width="90" class="saludo1">Codigo:        </td>
        <td width="180"><input name="codigo" type="text" value="<?php echo $_POST[codigo]?>" maxlength="2" size="2" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)">      		  <input type="hidden" value="1" name="oculto">	  </td>
        <td width="147" class="saludo1">Nombre Descuento:        </td>
        <td width="644"><input name="nombre" type="text" value="<?php echo $_POST[nombre]?>" size="80" onKeyUp="return tabular(event,this)"> </td>
        <td class="saludo1">Servicio:</td>
        <td>
        	<select name="servicios"   onKeyUp="return tabular(event,this)">
    		  <option value="">Seleccione ....</option>
	<?php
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
       </tr> 
       <tr>
       	  <tr>
	  <td width="12%" class="saludo1">Concepto Contable:</td>
	  <td colspan="6"><select name="concecont" id="concecont" >
				  <option value="-1">Seleccione ....</option>
					<?php
					 $sqlr="Select * from conceptoscontables  where modulo='10' and tipo='SP' order by codigo";
		 		$resp = mysql_query($sqlr,$linkbd);
				while ($row =mysql_fetch_row($resp)) 
				{
				$i=$row[0];
				echo "<option value=$row[0] ";
				if($i==$_POST[concecont])
			 	{
				 echo "SELECTED";
				 $_POST[concecontnom]=$row[0]." - ".$row[3]." - ".$row[1];
				 }
				echo " >".$row[0]." - ".$row[3]." - ".$row[1]."</option>";	  
			     }   
				?>
		  </select><input id="concecontnom" name="concecontnom" type="hidden" value="<?php echo $_POST[concecontnom]?>" ></td>
		  
	  </tr>
		  <tr><td class="saludo1">Cuenta presupuestal: </td>
          <td colspan="3" valign="middle" ><input type="text" id="cuenta" name="cuenta" size="20" onKeyPress="javascript:return solonumeros(event)" 
		  onKeyUp="return tabular(event,this)" onBlur="buscacta(event)" value="<?php echo $_POST[cuenta]?>" onClick="document.getElementById('cuenta').focus();document.getElementById('cuenta').select();"><input type="hidden" value="" name="bc" id="bc"><a href="#" onClick="mypop=window.open('cuentasppto-ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a>            <input name="ncuenta" type="text" value="<?php echo $_POST[ncuenta]?>" size="80" readonly></td></tr>
      </table>
      	<table class="inicio">
	<tr><td colspan="8" class="titulos2">Crear Detalle Concepto</td></tr>
    	<tr>
        <td class="saludo1">Tipo Liquidacion:</td><td><select name="tipo" onChange="validar()">
      		  <option value="">Seleccione ....</option>
		   <option value="1" <?php if($_POST[tipo]=='1') echo "SELECTED"; ?>>1 - Estrato</option>
          <option value="2" <?php if($_POST[tipo]=='2') echo "SELECTED"; ?>>2 - Unidad</option>
		  </select></td>
          <?php
		  if($_POST[tipo]==1)
  		  {
		  ?>
		<td class="saludo1">Estratos:</td><td >
	<select name="estrato"   onKeyUp="return tabular(event,this)" <?php echo $chk?>>
    		  <option value="">Seleccione ....</option>
			<?php
				$linkbd=conectar_bd();
				$sqlr="select *from servestratos where estado='S'";
				$res=mysql_query($sqlr,$linkbd);
				while ($row =mysql_fetch_row($res)) 
				    {
					echo "<option value=$row[0] ";
					$i=$row[0];
		
					 if($i==$_POST[estrato])
			 			{
						 echo "SELECTED";
						 $nomestrato=strtoupper($row[0]." - ".$row[2]." - ".$row[1]);
						 }
					  echo ">".strtoupper($row[0]." - ".$row[2]." - ".$row[1])."</option>";	 	 
					}	 	
			?>
   </select>
	 </td>
     <?php
		  }
	 ?>        
        <?php
		  if($_POST[tipo]==2)
  		  {
		?>
        <td class="saludo1">Rango Inicial (Consumo):</td><td><input type="text" name="rangoini" value="<?php echo $_POST[rangoini]?>" size="5"></td><td class="saludo1">Rango Final (Consumo):</td><td><input type="text" name="rangofin" value="<?php echo $_POST[rangofin]?>" size="5"></td>
        <?php
		  }
        ?>
                <td class="saludo1">Tipo Valor</td><td>
        <select name="tipov" onChange="">
      		  <option value="">Seleccione ....</option>
		   <option value="V" <?php if($_POST[tipov]=='V') echo "SELECTED"; ?>>V - Numerico ($)</option>
          <option value="P" <?php if($_POST[tipov]=='P') echo "SELECTED"; ?>>P - Porcentaje (%)</option>
		  </select>        
        </td>
        <td class="saludo1">Valor:</td><td><input type="text" name="valor" value="<?php echo $_POST[valor]?>" size="10"><input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()" ><input type="hidden" value="0" name="agregadet">
		  <?php
		if (!$_POST[oculto])
		 {
		 ?>
		<script>
    	//document.form2.cc.focus();
		</script>	
		<?php
		}
		
		if($_POST[bc]=='1')
			 {
			  $nresul=buscacuentapres($_POST[cuenta],1);
			  if($nresul!='')
			   {
			  $_POST[ncuenta]=$nresul;
  			  ?>
			  <script>
			  document.getElementById('debcred').focus();</script>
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
		  </td>
	</tr>
	</table>
         <div class="subpantallac">
	   <table class="inicio">
	   	   <tr><td colspan="7" class="titulos">Detalle Subsidios</td></tr>                  
		<tr><td class="titulos2">Tipo</td><td class="titulos2">Estrato</td><td class="titulos2">Rango Inicial (Consumo)</td><td class="titulos2">Rango Final (Consumo)</td><td class="titulos2">Tipo Valor</td><td class="titulos2">Valor</td><td class="titulos2"><img src="imagenes/del.png" ><input type='hidden' name='elimina' id='elimina'></td></tr>
		<?php 		
		if ($_POST[elimina]!='')
		 { 
		 //echo "<TR><TD>ENTROS :".$_POST[elimina]."</TD></TR>";
		 $posi=$_POST[elimina];		  
 		 unset($_POST[dtipo][$posi]);	
 		 unset($_POST[destrato][$posi]);			 
 		 unset($_POST[dnestrato][$posi]);			 		 
  		 unset($_POST[dranini][$posi]);	
 		 unset($_POST[dranfin][$posi]);			 
 		 unset($_POST[dtiposv][$posi]);			 		 		 
		 unset($_POST[dvalores][$posi]);			  		 
		 $_POST[dtipo]= array_values($_POST[dtipo]); 		 
		 $_POST[destrato]= array_values($_POST[destrato]); 		 		 
		 $_POST[dnestrato]= array_values($_POST[dnestrato]); 		 		 		 
		 $_POST[dranini]= array_values($_POST[dranini]); 		 
		 $_POST[dranfin]= array_values($_POST[dranfin]); 		 		 
 		 $_POST[dtiposv]= array_values($_POST[dtiposv]); 		 		 
		 $_POST[dvalores]= array_values($_POST[dvalores]); 		 		 		 		 		 
		 }	 
		 if ($_POST[agregadet]=='1')
		 {
		 $_POST[dtipo][]=$_POST[tipo];
		 $_POST[destrato][]=$_POST[estrato];	
		 $_POST[dnestrato][]=$nomestrato;
		 $_POST[dranini][]=$_POST[rangoini];
		 $_POST[dranfin][]=$_POST[rangofin];
 		 $_POST[dtiposv][]=$_POST[tipov];				  			 
		 $_POST[valor]=str_replace(".","",$_POST[valor]);		 		
		  $_POST[dvalores][]=$_POST[valor];
		 $_POST[agregadet]=0;
		  ?>
		 <script>
		 document.form2.valor.value="0";			
		 </script>         
		  <?php
		  }
		  $_POST[totalc]=0;
		 for ($x=0;$x<count($_POST[dtipo]);$x++)
		 {		 
		 echo "<tr><td class='saludo1'><input name='dtipo[]' value='".$_POST[dtipo][$x]."' type='text' size='4' readonly></td><td class='saludo1'><input name='destrato[]' value='".$_POST[destrato][$x]."' type='text' size='4' readonly><input name='dnestrato[]' value='".$_POST[dnestrato][$x]."' type='text' size='25' readonly></td><td class='saludo1'><input name='dranini[]' value='".$_POST[dranini][$x]."' type='text' size='4' readonly></td><td class='saludo1'><input name='dranfin[]' value='".$_POST[dranfin][$x]."' type='text' size='4' readonly></td><td class='saludo1'><input name='dtiposv[]' value='".$_POST[dtiposv][$x]."' type='text' size='10' readonly></td><td class='saludo1'><input name='dvalores[]' value='".$_POST[dvalores][$x]."' type='text' size='15' readonly></td><td class='saludo1'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
		 $_POST[totalc]=$_POST[totalc]+$_POST[dvalores][$x];
		 $_POST[totalcf]=number_format($_POST[totalc],2);
		 }
		?> 
	   </table></div>       
    </form>
  <?php
$oculto=$_POST['oculto'];
//echo "oc:".$oculto;
if($_POST[oculto]=='2')
{
$linkbd=conectar_bd();
if ($_POST[nombre]!="")
 {
 $nr="1";
 $sqlr="delete from servdescuentos where codigo='$_POST[codigo]'";
 mysql_query($sqlr,$linkbd);
 $sqlr="delete from servdescuentos_det where codigo='$_POST[codigo]'";
 mysql_query($sqlr,$linkbd);
 $sqlr="INSERT INTO servdescuentos (codigo,nombre,concecont,cuentap,codservicio,estado)VALUES ('$_POST[codigo]','".strtoupper($_POST[nombre])."','$_POST[concecont]' ,'$_POST[cuenta]','$_POST[servicios]','S')";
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
  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Descuento con Exito <img src='imagenes/confirm.png' ></center></td></tr></table>";
	for($x=0;$x<count($_POST[dtipo]);$x++)
	 {
	$sqlr="insert into servdescuentos_det (codigo,tipo,estrato,rango1,rango2,tipov,valor,estado) values('$_POST[codigo]','".$_POST[dtipo][$x]."', '".$_POST[destrato][$x]."','".$_POST[dranini][$x]."','".$_POST[dranfin][$x]."','".$_POST[dtiposv][$x]."',".$_POST[dvalores][$x].",'S')";	  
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
		  echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha almacenado el Detalle del Descuento con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
		 }
	 }
  }
 }
}
?> </td></tr>
     
</table>
</body>
</html>