<?php
require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require "conversor.php";
session_start();
//cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: SPID- Servicios Publicos</title>
<script>
//************* ver reporte ************
//***************************************
function verep(idfac)
{
  document.form1.oculto.value=idfac;
  document.form1.submit();
  }
</script>
<script>
//************* genera reporte ************
//***************************************
function genrep(idfac)
{
  document.form2.oculto.value=idfac;
  document.form2.submit();
  }
</script>
<script>
function buscacta(e)
 {
if (document.form2.cuenta.value!="")
{
 document.form2.bc.value='1';
 document.form2.submit();
 }
 }
</script>
<script language="JavaScript1.2">
function validar()
{
document.form2.submit();
}
</script>
<script>
function buscater(e)
 {
if (document.form2.tercero.value!="")
{
 document.form2.bt.value='1';
 document.form2.submit();
 }
 }
</script>
<script>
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
</script>
<script>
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
</script>
<script>
//************* genera reporte ************
//***************************************
function guardar()
{

if (document.form2.fecha.value!='' && ((document.form2.modorec.value=='banco' && document.form2.banco.value!='') || (document.form2.modorec.value=='caja' && document.form2.cuentacaja.value!='')) )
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
</script>
<script>
function pdf()
{
document.form2.action="serv-pdffactura.php";
document.form2.target="_BLANK";
document.form2.submit(); 
document.form2.action="";
document.form2.target="";
}
</script>
<script src="css/programas.js"></script>
<script src="css/calendario.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
<link href="css/tabs.css" rel="stylesheet" type="text/css" />
<?php titlepag();?>
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
<tr>
  <td colspan="3" class="cinta"><a href="#" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#" ><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="serv-buscarfacturas.php"> <img src="imagenes/busca.png"  alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a> <a href="#" onClick="pdf()" > <img src="imagenes/print.png"  alt="Buscar" /></a></td>
</tr>		  
</table>
<tr>
<td colspan="3" class="tablaprin" align="center"> 
<?php
//$vigencia=date(Y);
$meses=array();
$meses[1]="Enero";
$meses[2]="Febrero";
$meses[3]="Marzo";
$meses[4]="Abril";
$meses[5]="Mayo";
$meses[6]="Junio";
$meses[7]="Julio";
$meses[8]="Agosto";
$meses[9]="Septiembre";
$meses[10]="Octubre";
$meses[11]="Noviembre";
$meses[12]="Diciembre";
$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
$vigencia=$vigusu;
$linkbd=conectar_bd();
	$sqlr="select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	 $_POST[cuentacaja]=$row[0];
	}
 ?>	
<?php
	  //*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
if(!$_POST[oculto])
{
	$check1="checked";
	$fec=date("d/m/Y");
	$_POST[vigencia]=$vigencia;
	$sqlr="select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	 $_POST[cuentacaja]=$row[0];
	}	
	
	$sqlr="select * from servparametros ";
	$res=mysql_query($sqlr,$linkbd);
	//$consec=0;
	while($r=mysql_fetch_row($res))
	 {	  
	  $_POST[diaplazo]=$r[6];
	  $_POST[obs]=$r[7];
	 }
	 $_POST[idcomp]=$consec;	
 		 $fec=date("d/m/Y");
		 $_POST[fecha]=$fec; 		 		  			 
		 $_POST[valor]=0;		 
		 		// echo "ddd".$_POST[diaplazo];
}
//echo "dddd".$_POST[oculto];
switch($_POST[tabgroup1])
{
case 1:
$check1='checked';
break;
case 2:
$check2='checked';
break;
case 3:
$check3='checked';
}
?>
 <form name="form2" method="post" action=""> 
 <input name="encontro" type="hidden" value="<?php echo $_POST[encontro]?>" >
 <input name="obs" type="hidden" value="<?php echo $_POST[obs]?>" > 
 <input name="cobrorecibo" type="hidden" value="<?php echo $_POST[cobrorecibo]?>" >
 <input name="vcobrorecibo" type="hidden" value="<?php echo $_POST[vcobrorecibo]?>" >
 <input name="tcobrorecibo" type="hidden" value="<?php echo $_POST[tcobrorecibo]?>" > 

 <?php 
 if($_POST[oculto])
 {
// echo "tiporec".$_POST[tiporec];
	switch($_POST[tiporec]) 
  	 {
	  case 4:
	  $sqlr="select *from  servfacturas where  servfacturas.id_factura=$_POST[idrecaudo] and estado ='S' and 4=$_POST[tiporec]";
  		//echo "$sqlr";
  	  $_POST[encontro]="";
	  $res=mysql_query($sqlr,$linkbd);
		while ($row =mysql_fetch_row($res)) 
	 	{
	      $nliqui=$row[0];
		  $tercero=$row[0];
		  $_POST[periodo]=$row[2];
		  $_POST[periodo2]=$row[3];
		  $_POST[fecha]=$row[5];
		}
		$sqlr="select servliquidaciones_det.servicio, servliquidaciones_det.valorliquidacion, servliquidaciones_det.estrato, servliquidaciones.saldo, servliquidaciones.codusuario, servliquidaciones.tercero, servliquidaciones.id_liquidacion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$_POST[idrecaudo] and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion AND servliquidaciones.ESTADO='S'";
		$res=mysql_query($sqlr,$linkbd);
		//echo "$sqlr";
		while ($row =mysql_fetch_row($res)) 
	 	{	
		$_POST[intereses]=$row[3];
				
	  	$_POST[concepto]=$row[4];	
	  	$_POST[valorecaudo]=$row[8];		
	  	$_POST[totalc]=$row[8];	
	  	$_POST[tercero]=$row[5];	
		$_POST[liquidacion]=$row[6];
		$_POST[codigousuario]=$row[4];
	  	$_POST[ntercero]=buscatercero($row[5]);
		
		
		
		
		if ($_POST[ntercero]=='')
		 {
		  $sqlr2="select *from tesopredios where cedulacatastral='".$row[1]."' ";
		  $resc=mysql_query($sqlr2,$linkbd);
		  $rowc =mysql_fetch_row($resc);
		   $_POST[ntercero]=$rowc[6];
		 }	
	  	$_POST[encontro]=1;
		}
	  $sqlr2="select *from terceros_servicios where consecutivo='".$_POST[codigousuario]."' ";
		  $resc=mysql_query($sqlr2,$linkbd);
		  $rowc =mysql_fetch_row($resc);
		  $_POST[codcatastral]=$rowc[1];
	  $sqlr2="select *from servclientes where codigo='".$_POST[codigousuario]."' ";
		  $resc=mysql_query($sqlr2,$linkbd);
		  $rowc =mysql_fetch_row($resc);
		  $_POST[barrio]=buscar_barrio($rowc[8]);		
		 $_POST[ruta]=buscar_ruta($rowc[8]);
		 $_POST[estrato]=$rowc[3];
		 $_POST[uso]=buscar_usosuelo($rowc[3]);
		 $_POST[direccion]=$rowc[4];
	//	$barrio=buscar_barrio($row[5]);
		    
	  break;
	  
	  case 2:
	  $sqlr="select *from tesoindustria where tesoindustria.id_industria=$_POST[idrecaudo] and estado ='S' and 2=$_POST[tiporec]";
  		//echo "$sqlr";
  	  $_POST[encontro]="";
	  $res=mysql_query($sqlr,$linkbd);
		while ($row =mysql_fetch_row($res)) 
	 	{
	  	$_POST[concepto]="Liquidacion Industria y Comercio avisos y tableros - ".$row[3];	
	  	$_POST[valorecaudo]=$row[6];		
	  	$_POST[totalc]=$row[6];	
	  	$_POST[tercero]=$row[5];	
	  	$_POST[ntercero]=buscatercero($row[5]);	
	  	$_POST[encontro]=1;
		$_POST[cuotas]=$row[9]+1;
		$_POST[tcuotas]=$row[8];
	 	}
	  
	  break;
	  
	  case 3:
	  $sqlr="select *from tesorecaudos where tesorecaudos.id_recaudo=$_POST[idrecaudo] and estado ='S' and 3=$_POST[tiporec]";
  		//echo "$sqlr";
  	  $_POST[encontro]="";
	  $res=mysql_query($sqlr,$linkbd);
		while ($row =mysql_fetch_row($res)) 
	 	{
	  	$_POST[concepto]=$row[6];	
	  	$_POST[valorecaudo]=$row[7];		
	  	$_POST[totalc]=$row[5];	
	  	$_POST[tercero]=$row[4];	
	  	$_POST[ntercero]=buscatercero($row[4]);	
	  	$_POST[encontro]=1;
	 	}
		break;	
	}
 }
 ?>
    <table class="inicio" align="center" >
      <tr >
        <td class="titulos" colspan="9">Recibo de Caja</td>
        <td width="68" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
      <tr  >
        <td  class="saludo1">Fecha Facturacion:</td>
        <td  ><input name="fecha" type="date" value="<?php echo $_POST[fecha]?>" readonly> <input name="liquidacion" type="hidden" value="<?php echo $_POST[liquidacion]?>" size='3' > <input name="intereses" type="hidden" value="<?php echo $_POST[intereses]?>" ><input name="diaplazo" type="hidden" value="<?php echo $_POST[diaplazo]?>" ><input name="cuentacaja" type="hidden" value="<?php echo $_POST[cuentacaja]?>" ><input name="idcomp" type="hidden" size="5" value="<?php echo $_POST[idcomp]?>" onKeyUp="return tabular(event,this) "  readonly><input name="periodo" type="hidden" value="<?php echo $_POST[periodo]?>" ><input name="periodo2" type="hidden" value="<?php echo $_POST[periodo2]?>" ></td>
           <td class="saludo1">Vigencia:</td>
		  <td ><input type="text" id="vigencia" name="vigencia" size="8" onKeyPress="javascript:return solonumeros(event)" 
		  onKeyUp="return tabular(event,this)"  value="<?php echo $_POST[vigencia]?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>   </td>
		  <td class="saludo1">Periodo:</td><td class="zebra1"><?php echo $meses[$_POST[periodo]]." - ".$meses[$_POST[periodo2]]  ?></td>   
        </tr>
      <tr><td class="saludo1"> Tipo:</td><td> <select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()" >
         <option value="4" <?php if($_POST[tiporec]=='4') echo "SELECTED"; ?>>Factura Servicios</option>         
        </select>
          </td>
        <td class="saludo1">No Factura:</td><td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST[idrecaudo]?>" size="30" onKeyUp="return tabular(event,this)" onBlur="validar()"> <a href="#" onClick="mypop=window.open('facturas-ventana.php?objeto=idrecaudo','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=900,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" align="absmiddle" border="0"></a> </td>
	 
       </tr>
	  <tr><td class="saludo1" >Codigo Usuario:</td><td colspan="1"><input name="concepto" size="40" type="text" value="<?php echo $_POST[concepto] ?>" onKeyUp="return tabular(event,this)" readonly=""></td><td class="saludo1" >Codigo Catastral:</td><td colspan="1"><input name="codcatastral" size="40" type="text" value="<?php echo $_POST[codcatastral] ?>" onKeyUp="return tabular(event,this)" readonly=""></td>
      <?php
	  if($_POST[tiporec]==2)
	   {
		?>   
      <td class="saludo1">No Cuota:</td><td><input name="cuotas" size="1" type="text" value="<?php echo $_POST[cuotas] ?>" readonly>/<input type="text" id="tcuotas" name="tcuotas" value="<?php echo $_POST[tcuotas]?>" size="1"  readonly ></td>
      <?php
	   }
	  ?>
	  </tr>
      <tr><td  class="saludo1">Documento: </td>
        <td ><input name="tercero" type="text" value="<?php echo $_POST[tercero]?>" size="20" onKeyUp="return tabular(event,this)" readonly>
         </td>
			  <td class="saludo1">Contribuyente:</td>
	  <td  ><input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST[ntercero]?>" size="50" onKeyUp="return tabular(event,this) "  readonly><input type="hidden" id="cb" name="cb" value="<?php echo $_POST[cb]?>" ><input type="hidden" id="ct" name="ct" value="<?php echo $_POST[ct]?>" >
	  </td><td>
	    <input type="hidden" value="1" name="oculto">
		<input type="hidden" value="<?php echo $_POST[trec]?>"  name="trec">
	    <input type="hidden" value="0" name="agregadet"></td></tr>
     <tr>
	 <td  class="saludo1">Estrato: </td>
	 <td ><input name="estrato" type="text" value="<?php echo $_POST[estrato]?>" size="10" onKeyUp="return tabular(event,this)" readonly>
         </td>
	 <td  class="saludo1">Barrio:</td>	 
	 <td ><input name="barrio" type="text" value="<?php echo $_POST[barrio]?>" size="20" onKeyUp="return tabular(event,this)" readonly>
         </td>
	 </tr>
	 <tr>
	 <td  class="saludo1">Direccion: </td>
	 <td ><input name="direccion" type="text" value="<?php echo $_POST[direccion]?>" size="20" onKeyUp="return tabular(event,this)" readonly>
         </td>
	 <td  class="saludo1">Ruta: </td>
	 <td ><input name="ruta" type="text" value="<?php echo $_POST[ruta]?>" size="10" onKeyUp="return tabular(event,this)" readonly>
	 <input name="uso" type="hidden" value="<?php echo $_POST[uso]?>">
         </td>
	 </tr>
      </table>
     <div class="subpantallac7">
      <?php 
	
 if($_POST[oculto] && $_POST[encontro]=='1')
 {
  switch($_POST[tiporec]) 
  	 {
	    case 4: ///*****************otros recaudos *******************
	  	 $_POST[trec]='Factura Servicios';	 
			// echo $_POST[tcobrorecibo];
		 $_POST[dcoding]= array(); 		 
		 $_POST[dncoding]= array(); 		 
		 $_POST[dvalores]= array(); 
		 $_POST[destratos]= array(); 
		 $_POST[dcargosfijos]= array(); 		 
		 $_POST[dtarifas]= array(); 		 
		 $_POST[dsubsidios]= array(); 
		 $_POST[ddescuentos]= array(); 
		 $_POST[dcontribuciones]= array(); 		 
		 $_POST[dsaldos]= array(); 		 
		 $_POST[dinteres]= array(); 
		 $sqlr="select servliquidaciones_det.servicio, servliquidaciones_det.saldo, servliquidaciones_det.estrato, servliquidaciones_det.valorliquidacion, servliquidaciones_det.cargofijo, servliquidaciones_det.tarifa, servliquidaciones_det.subsidio, servliquidaciones_det.descuento, servliquidaciones_det.contribucion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$_POST[idrecaudo] and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion order by servliquidaciones_det.servicio";
//echo "$sqlr";				 
		  $res=mysql_query($sqlr,$linkbd);
		  while ($row =mysql_fetch_row($res)) 
			{
			$_POST[dcoding][]=$row[0];	
			$_POST[dncoding][]=buscar_servicio($row[0]);			 		
		    $_POST[dcargofijos][]=$row[4];	
			$_POST[dtarifas][]=$row[5];	
		    $_POST[dsubsidios][]=$row[6];	
		    $_POST[ddescuentos][]=$row[7];							
			$_POST[dcontribuciones][]=$row[8];	
			$_POST[dsaldos][]=$row[1];	
			$_POST[dvalores][]=$row[3];		
			//$tam=count($_POST[dcoding]);
			//$valorint=round($_POST[intereses]/$tam,2);					
			//$_POST[dinteres][]=$valorint;	
			echo 	$valorint; 	
			}
		break;
   }
 }
 ?>
	   <table class="inicio">
	   	   <tr><td colspan="11" class="titulos">Detalle Factura</td></tr>                  
		<tr><td class="titulos2">Codigo</td><td class="titulos2">Servicio</td><td class="titulos2">Cargo Fijo</td><td class="titulos2">Tarifa</td><td class="titulos2">Subsidio</td><td class="titulos2">Descuento</td><td class="titulos2">Contribucion</td><td class="titulos2">Saldo Anterior</td><td class="titulos2">Valor</td><td class="titulos2">Intereses</td><td class="titulos2">Total</td></tr>
		  <?php
		  $_POST[totalc]=0;
		$iter1="zebra1";
		$iter2="zebra2";
		$tam=count($_POST[dcoding]);
		$valorint=round($_POST[intereses]/$tam,2);
		 for ($x=0;$x<count($_POST[dcoding]);$x++)
		 {		 
		 $_POST[dinteres][]=$valorint;	
		 	$total=$valorint+$_POST[dvalores][$x];
		 echo "<tr class='$iter1'><td ><input name='dcoding[]' value='".$_POST[dcoding][$x]."' type='text' size='2' readonly></td><td><input name='dncoding[]' value='".$_POST[dncoding][$x]."' type='text' size='40' readonly></td><td><input name='dcargofijos[]' value='".$_POST[dcargofijos][$x]."' type='text' size='12' readonly></td><td><input name='dtarifas[]' value='".$_POST[dtarifas][$x]."' type='text' size='12' readonly></td><td><input name='dsubsidios[]' value='".$_POST[dsubsidios][$x]."' type='text' size='15' readonly></td><td><input name='ddescuentos[]' value='".$_POST[ddescuentos][$x]."' type='text' size='12' readonly></td><td><input name='dcontribuciones[]' value='".$_POST[dcontribuciones][$x]."' type='text' size='12' readonly></td><td><input name='dsaldos[]' value='".$_POST[dsaldos][$x]."' type='text' size='12' readonly></td><td><input name='dvalores[]' value='".$_POST[dvalores][$x]."' type='text' size='12' readonly></td><td><input name='dinteres[]' value='".$_POST[dinteres][$x]."' type='text' size='12' readonly></td><td><input name='dtotales[]' value='".$total."' type='text' size='12' readonly></td></tr>";
		 $_POST[totalc]=$_POST[totalc]+$total;
		 $_POST[totalcf]=number_format($_POST[totalc],0);
		 $aux=$iter1;
		 $iter1=$iter2;
		 $iter2=$aux;
		 }
 			$resultado = convertir($_POST[totalc],"PESOS");
			$_POST[letras]=$resultado." PESOS M/CTE";
		 echo "<tr class='$iter1'><td colspan='9'></td><td >Total</td><td ><input name='totalcf' type='text' value='$_POST[totalcf]' size='12' readonly><input name='totalc' type='hidden' value='$_POST[totalc]'></td></tr><tr><td class='saludo1'>Son:</td><td colspan='10' ><input name='letras' type='text' value='$_POST[letras]' size='200'></td></tr>";
		?> 
	   </table></div>
</form>
 </td></tr>
</table>
</body>
</html>