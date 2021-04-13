<?php
require"comun.inc";
require"funciones.inc";
session_start();
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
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
if (document.form2.numero.value!='' && document.form2.nombre.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
  	}
  }
 else{
  alert('Faltan datos para completar el registro');
  	document.form2.numero.focus();
  	document.form2.numero.select();
  }
 }

function clasifica(formulario)
{
//document.form2.action="presu-recursos.php";
document.form2.submit();
}

function agregardetalle()
{
if(document.form2.barrios.value!=""  )
 {
document.form2.agregadet.value=1;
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

function buscacta(e)
 {
if (document.form2.cuenta.value!="")
{
 document.form2.bc.value='1';
 document.form2.submit();
 }
 }

function buscacc(e)
 {
if (document.form2.cc.value!="")
{
 document.form2.bcc.value='1';
 document.form2.submit();
 }
 }

function validar2()
{
//   alert("Balance Descuadrado");
document.form2.oculto.value=2;
document.form2.action="teso-concecontablescausa.php";
document.form2.submit();
}

function validar()
{
document.form2.submit();
}
</script>
<script type="text/javascript" src="css/programas.js"></script>
<script type="text/javascript" src="css/calendario.js"></script>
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
  <td colspan="3" class="cinta"><a href="serv-rutas.php" ><img src="imagenes/add.png"  alt="Nuevo" border="0" /></a> <a href="#"  onClick="guardar()"><img src="imagenes/guarda.png"  alt="Guardar" /></a> <a href="serv-buscarutas.php"><img src="imagenes/busca.png"  alt="Buscar" border="0" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
</tr></table>
<tr><td colspan="3" class="tablaprin"> 
<?php
$vigencia=date(Y);
 $linkbd=conectar_bd();
if($_POST[oculto]=="")
{	
	$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
	$sqlr="select *from servrutas where codigo='$_GET[idr]'";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	    $_POST[numero]=$row[0];
		$_POST[id]=$row[0];
		$_POST[nombre]=$row[1];
		$_POST[estado]=$row[2];		
	}		 
	$sqlr="select servrutas_barrios.id_barrio, servbarrios.nombre from servrutas_barrios, servbarrios where ruta='$_GET[idr]' and servrutas_barrios.id_barrio=servbarrios.id";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	    $_POST[dbarrios][]=$row[0];
		$_POST[dnbarrios][]=$row[1];		
	}		
	
}
?>
 <form name="form2" method="post" action=""> 
<?php //**** busca cuenta
  			if($_POST[bc]=='1')
			 {
			  $nresul=buscacuenta($_POST[cuenta]);
			  if($nresul!='')
			   {
			  $_POST[ncuenta]=$nresul;  	
			  }
			 else
			 {
			  $_POST[ncuenta]="";
			  }
			 }
			  //**** busca centro costo
  			if($_POST[bcc]=='1')
			 {
			  $nresul=buscacentro($_POST[cc]);
			  if($nresul!='')
			   {
			  $_POST[ncc]=$nresul;
  	
			  }
			 else
			 {
			  $_POST[ncc]="";
			  }
			 }
			 ?>
    <table class="inicio" align="center"  >
      <tr >
        <td class="titulos" colspan="8">.: Crear Rutas</td>
        <td width="61" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr  >
		<td width="119" class="saludo1">Codigo:</td>
          <td width="197" valign="middle" ><input type="text" id="numero" name="numero" size="10" onKeyUp="return tabular(event,this)" value="<?php echo $_POST[numero]?>" onClick="document.getElementById('numero').focus();document.getElementById('numero').select();" ><input name="id" type="hidden" value="<?php echo $_POST[id]?>">  </td>
		 <td width="119" class="saludo1">Descripcion:</td>
          <td width="197" valign="middle" ><input type="text" id="nombre" name="nombre" size="80" 
		  onKeyUp="return tabular(event,this)" value="<?php echo $_POST[nombre]?>" onClick="document.getElementById('acuerdo').focus();document.getElementById('acuerdo').select();"></td>
          <td class="saludo1">Activo:
        </td>
          <td><select name="estado" id="estado" >
          <option value="S" <?php if($_POST[estado]=='S') echo "SELECTED"?>>SI</option>
          <option value="N" <?php if($_POST[estado]=='N') echo "SELECTED"?>>NO</option>
        </select>
	    </tr>
	<tr><td class="saludo1">Barrios:</td><td colspan="2">
	<select name="barrios" onKeyUp="return tabular(event,this)">
    <option value="">Seleccione Barrio...</option>
	<?php
	$linkbd=conectar_bd();
	$sqlr="select *from servbarrios order by nombre";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
				    {
					echo "<option value=$row[0] ";
					$i=$row[0];
		
					 if($i==$_POST[barrios])
			 			{
						 echo "SELECTED";
						 $_POST[nbarrios]=$row[1];
						 }
					  echo ">".$row[0]." - ".$row[1]."</option>";	 	 
					}	 	
	?>
   </select><input type="hidden" name="nbarrios" value="<?php echo $_POST[nbarrios]?>">
<input type="button" name="agrega" value="  Agregar  " onClick="agregardetalle()" ><input type="hidden" value="0" name="agregadet">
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
			  $nresul=buscacuenta($_POST[cuenta]);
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
	 //*** centro  costo
			 if($_POST[bcc]=='1')
			 {
			  $nresul=buscacentro($_POST[cc]);
			  if($nresul!='')
			   {
			  $_POST[ncc]=$nresul;
  			  ?>
			  <script>
			  document.getElementById('cuenta').focus();document.getElementById('cuenta').select();</script>
			  <?php
			  }
			 else
			 {
			  $_POST[ncc]="";
			  ?>
			  <script>alert("Centro de Costos Incorrecto");document.form2.cc.focus();</script>
			  <?php
			  }
			 }
		
		?>
		  <input type="hidden" value="0" name="oculto">	
		  </td>
	</tr>
	</table><div class="subpantallac">
	<table class="inicio">
	<tr><td class="titulos" colspan="6">Detalle Ruta</td></tr>
	<tr><td class="titulos2">Barrio</td><td class="titulos2">Nombre Barrio</td><td class="titulos2"><img src="imagenes/del.png" ><input type='hidden' name='elimina' id='elimina'></td></tr>
	<?php
			 
	if ($_POST[elimina]!='')
		 { 
		 $posi=$_POST[elimina];
		 unset($_POST[dbarrios][$posi]);
 		 unset($_POST[dnbarrios][$posi]);
		 $_POST[dbarrios]= array_values($_POST[dbarrios]); 
		 $_POST[dnbarrios]= array_values($_POST[dnbarrios]); 		 		 
		 }
	
	if ($_POST[agregadet]=='1')
		 {
		  if(!esta_en_array($_POST[dbarrios],$_POST[barrios]))	 
		   {
		  $cuentacred=0;
		  $cuentadeb=0;
		  $diferencia=0;
		 $_POST[dbarrios][]=$_POST[barrios];
		 $_POST[dnbarrios][]=$_POST[nbarrios];
		 $_POST[agregadet]=0;
		  ?>
		 <script>
		  		//document.form2.cuenta.focus();	
				document.form2.nombre.select();
				document.form2.nombre.value="";
		 </script>
		 <?php
		  }
		 }
		 for ($x=0;$x< count($_POST[dbarrios]);$x++)
		 {echo "<tr><td class='saludo2'  ><input name='dbarrios[]' value='".$_POST[dbarrios][$x]."' type='text' size='2'></td><td class='saludo2'><input name='dnbarrios[]' value='".$_POST[dnbarrios][$x]."' type='text' size='50' readonly></td><td class='saludo2'><a href='#' onclick='eliminar($x)'><img src='imagenes/del.png'></a></td></tr>";
		 }	 
		 ?>
	<tr></tr>
	</table>
	</div>
</form>
	<?php 
	//********** GUARDAR EL COMPROBANTE ***********
	if($_POST[oculto]=='2')	
		{
		//rutina de guardado cabecera
		$linkbd=conectar_bd();
		ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
		$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];		
		$sqlr="update servrutas set descripcion='".utf8_decode($_POST[nombre])."', estado='$_POST[estado]', codigo='$_POST[numero]' where codigo='$_POST[id]'";
		//$sqlr="insert into servrutas (codigo,descripcion,estado) values ('$_POST[numero]','$_POST[nombre]','S')";
		if(!mysql_query($sqlr,$linkbd))
		 {
		   echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha Almacenado con Exito la Ruta, Error:".mysql_error($linkbd)."  <img src='imagenes/alert.png'></center></td></tr></table>";
		 }
		 else
		 {
		$sqlr="delete from servrutas_barrios where ruta='$_POST[id]'"; 
		mysql_query($sqlr,$linkbd);
		 echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Almacenado con Exito La Ruta <img src='imagenes/confirm.png'></center></td></tr></table>";
	  //**** crear el detalle del concepto
		for($x=0;$x<count($_POST[dbarrios]);$x++) 
		 {
		  $sqlr="insert into servrutas_barrios (ruta,id_barrio,estado) values ('$_POST[numero]','".$_POST[dbarrios][$x]."','S')";
		  $res=mysql_query($sqlr,$linkbd);
		 }
		 }	
	   }
	?>	
</td></tr>     
</table>
</body>
</html>