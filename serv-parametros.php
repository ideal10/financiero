<?php
require "comun.inc";
require "funciones.inc";
sesion();
$_SESSION["usuario"] ;
$_SESSION["perfil"] ;
$_SESSION["linkset"] ;
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?><html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: IDEAL 10 - Servicios Publicos</title>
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
function agregar()
{ document.form2.action="verperfiles.php";
  document.form2.oculto.value="";
  document.form2.submit();
  }

function habilitar(chkbox) 
{ 
 habdesv=document.getElementsByName('habdes[]');
 chks=document.getElementsByName('asigna[]');
for (var i=0;i < cali.length;i++) 
{ 
 if(chks.item(i)==chkbox)
  {
   if (chkbox.checked==true)
     {
		habdesv.item(i).value="1";
	//	alert("cabio"+habdesv.item(i).value)
	 }
	else
	habdesv.item(i).value="0";
	//	alert("cabio"+habdesv.item(i).value)

  }
}
} 

function validar(formulario)
{
document.form2.submit();
}

function buscater(e)
 {	
if (document.form2.tercero.value!="")
{
 document.form2.bt.value='1';
//	 alert('ddddd');
 document.form2.submit();
 }
 }
//************* genera reporte ************
//***************************************
function guardar()
{

if (document.form2.tipo.value!='')
  {
	if (confirm("Esta Seguro de Guardar"))
  	{
  	document.form2.oculto.value=2;
  	document.form2.submit();
  	}
  }
  else{
  alert('Faltan datos para completar el registro');
  	document.form2.razon.focus();
  	document.form2.razon.select();
  }
}
</script>
<?php titlepag();?>
<script type="text/javascript"src="css/programas.js"></script>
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
  <td colspan="3" class="cinta"><a href="serv-parametros.php"><img src="imagenes/add.png"  alt="Nuevo" /></a>  <a href="#" onClick="guardar()" ><img src="imagenes/guarda.png" alt="Guardar"/></a> <img src="imagenes/buscad.png" alt="Buscar" /> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td></tr></table>		  
<tr><td colspan="3" class="tablaprin" > 
<form name="form2" method="post" >
<?php
$linkbd=conectar_v7();
if($_POST['oculto']=="")
 {
	  					 $_POST['diacorte']=1;
  $sqlr="Select * from servparametros";
			// echo $sqlr;
		 			$resp = mysqli_query($linkbd,$sqlr);
				    while ($row =mysqli_fetch_row($resp)) 
				    {						 
					 $_POST['tipo']=$row[1];
					 $_POST['rangofact']=$row[2];
 					 $_POST['diacorte']=$row[3];
					 $_POST['cargof']=$row[4];
					 $_POST['interes']=$row[5];
					 $_POST['diaplazo']=$row[6];
					 $_POST['obs']=$row[7];
					}
 }
 if($_POST['bt']=='1')
			 {
			  $nresul=buscatercero($_POST['tercero']);
			  $_POST['regimen']=buscaregimen($_POST['tercero']);	
			  if($nresul!='')
			   {
			  $_POST['ntercero']=$nresul;
  				if($_POST['regimen']==1)
				 $_POST['iva']=round($_POST['valor']-$_POST['valor']/(1.16),1);	
				 else
				 $_POST['iva']=0;	
				 $_POST['base']=$_POST['valor']-$_POST['iva'];				 
			  }
			 else
			 {
			  $_POST['ntercero']="";
			  }
			 }
?>
  <table  class="inicio" align="center" >
    <tr >
      <td class="titulos" colspan="4">Parametrizacion</td>
      <td width='9%' class='cerrar'><a href='serv-principal.php'>Cerrar</a></td>
    </tr>
    <tr >
      <td class="saludo1" >Tipo Facturacion:</td>
      <td><select name="tipo" >
       <option value="">Seleccione ...</option>
			  <option value="1" <?php if($_POST['tipo']=='1') echo "SELECTED"?>>Costo Medio</option>
			  <option value="2" <?php if($_POST['tipo']=='2') echo "SELECTED"?>>Medicion</option>
		  </select>  <input type="hidden" value="0" name="oculto"></td>
          <td class="saludo1">Rango Facturacion:</td><td>
        <select name="rangofact" >
       <option value="">Seleccione ...</option>
       <?php
	   	$sqlr="select *from dominios where nombre_dominio='SERV_PERIODOS_FACT' order by valor_inicial";
		$resp=mysqli_query($linkbd,$sqlr);
		while($r=mysqli_fetch_row($resp))
		 {
			echo "<option value='$r[0]' "; 
			$i=$r[0];
			if($i==$_POST['rangofact'])
			 {
			  echo " selected";
			 }
			 echo ">$r[0] - $r[2] </option";
		  }
	   ?>
		  </select>  
          </td></tr>
		  <tr>
          <td class="saludo1">Dia Corte Facturacion</td><td><input name="diacorte" type="number" value="<?php echo $_POST['diacorte']?>" maxlength="2" size="2" min=1 max=30 onKeyPress="solonumeros(this)"></td>
    <td class="saludo1">Aplicar Cargo Fijo:</td>
    <td><select name="cargof" >
       <option value="">Seleccione ...</option>
			  <option value="S" <?php if($_POST['cargof']=='S') echo "SELECTED"?>>Aplicar (S)</option>
			  <option value="N" <?php if($_POST['cargof']=='N') echo "SELECTED"?>>No Aplicar (N)</option>
              </select>
       </td></tr>
	   <tr>
       <td class="saludo1">Aplicar Cobro Intereses:</td>
    <td><select name="interes" >
       <option value="">Seleccione ...</option>
			  <option value="S" <?php if($_POST['interes']=='S') echo "SELECTED"?>>Aplicar (S)</option>
			  <option value="N" <?php if($_POST['interes']=='N') echo "SELECTED"?>>No Aplicar (N)</option>
              </select>
       </td>
       <td class="saludo1">Dias Plazo Pago:</td><td><input name="diaplazo" type="number" value="<?php echo $_POST['diaplazo']?>" maxlength="2" size="2" min=1 max=30 onKeyPress="solonumeros(this)"></td></tr>
	   <tr>
	   <td class="saludo1">Observaciones Factura:</td><td colspan="3"><input name="obs" maxlength="300" value="<?php echo $_POST['obs']?>" type="text" size="150"></td>
</tr>
      </table>
      <?php
	  if($_POST['bt']=='1')
			 {
			  $nresul=buscatercero($_POST['tercero']);
			  $_POST['regimen']=buscaregimen($_POST['tercero']);	
			  if($nresul!='')
			   {
			  $_POST['ntercero']=$nresul;
			    }
			 else
			 {
			  $_POST['ntercero']="";
			  ?>
			  <script>
				alert("Tercero Incorrecto o no Existe")				   		  	
		  		document.form2.tercero.focus();	
			  </script>
			  <?php
			  }
			 }
			?>
<?php
$oculto=$_POST['oculto'];
if($oculto=="2")
{
$linkbd=conectar_v7();
$sqlr="delete from servparametros";
mysqli_query($linkbd,$sqlr);
$sqlr="insert into servparametros (tipofact, periodo,diacorte,cargoconsumo,cobrointeres,diasplazo,observacion) values ('$_POST[tipo]', '$_POST[rangofact]', '$_POST[diacorte]', '$_POST[cargof]','$_POST[interes]','$_POST[diaplazo]','$_POST[obs]')";
//$resp=oci_parse ($linkbd, $sqlr);
//oci_execute ($resp);
//echo $sqlr."<br>";
if(!mysqli_query($linkbd,$sqlr))
 {
echo "<table class='inicio'><tr><td class='saludo1'><center>No Se ha Actualizado la informacion <img src='imagenes/alert.png'></center></td></tr></table>";
 }
 else
 {
echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";	 
 }
//oci_free_statement($resp);
//oci_close($linkdb);
}
?>
</form>
</td></tr>   
</table>
</body>
</html>