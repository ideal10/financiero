<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
session_start();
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

function buscater(e)
 {
if (document.form2.tercero.value!="")
{
 document.form2.bt.value='1';
 document.form2.submit();
 }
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
//***************************************
function guardar()
{

if (document.form2.fecha.value!='')
  {
	if (confirm("Se generara las Facturas de este periodo, ¿Esta Seguro de Guardar?"))
  	{
  	document.form2.oculto.value=2;
	document.form2.facturacion.value=2;	
  	document.form2.submit();
  	}
  }
  else{
  alert('Faltan datos para guardar la Facturacion');
  	document.form2.fecha.focus();
  	document.form2.fecha.select();
  }
}

function pdf()
{
document.form2.action="serv-facturagrupalver.php";
document.form2.target="_BLANK";
document.form2.submit(); 
document.form2.action="";
document.form2.target="";
}

function buscar()
 {
	// alert("dsdd");
 document.form2.buscav.value='1';
 document.form2.submit();
 }

function buscaprediales()
 {
	// alert("dsdd");
 document.form2.oculto.value='1';
 document.form2.submit();
 }

function buscavigencias(objeto)
 {
	
 //document.form2.buscarvig.value='1';
vvigencias=document.getElementsByName('dselvigencias[]');
vtotalpred=document.getElementsByName("dpredial[]"); 	
vtotaliqui=document.getElementsByName("dhavaluos[]"); 	
vtotalbomb=document.getElementsByName("dimpuesto1[]"); 	
vtotalmedio=document.getElementsByName("dimpuesto2[]"); 	
vtotalintp=document.getElementsByName("dipredial[]"); 	
vtotalintb=document.getElementsByName("dinteres1[]"); 	
vtotalintma=document.getElementsByName("dinteres2[]"); 	
vtotaldes=document.getElementsByName("ddescuentos[]"); 	
sumar=0;
sumarp=0;
sumarb=0;
sumarma=0;
sumarint=0;
sumarintp=0;
sumarintb=0;
sumarintma=0;
sumardes=0;
for(x=0;x<vvigencias.length;x++)
 {
	 if(vvigencias.item(x).checked)
	 {
	 sumar=sumar+parseFloat(vtotaliqui.item(x).value);
	 sumarp=sumarp+parseFloat(vtotalpred.item(x).value);
	 sumarb=sumarb+parseFloat(vtotalbomb.item(x).value);
	 sumarma=sumarma+parseFloat(vtotalmedio.item(x).value);
	 sumarint=sumarint+parseFloat(vtotalintp.item(x).value)+parseFloat(vtotalintb.item(x).value)+parseFloat(vtotalintma.item(x).value);
	 sumarintp=sumarintp+parseFloat(vtotalintp.item(x).value);
	 sumarintb=sumarintb+parseFloat(vtotalintb.item(x).value);
	 sumarintma=sumarintma+parseFloat(vtotalintma.item(x).value);	 	 
	 sumardes=sumardes+parseFloat(vtotaldes.item(x).value);
	 }
 }

document.form2.totliquida.value=sumar;
document.form2.totliquida2.value=sumar;
document.form2.totpredial.value=sumarp;
document.form2.totbomb.value=sumarb;
document.form2.totamb.value=sumarma;
document.form2.totint.value=sumarint;
document.form2.intpredial.value=sumarintp;
document.form2.intbomb.value=sumarintb;
document.form2.intamb.value=sumarintma;
document.form2.totdesc.value=sumardes;
 }

function crearowspan(filaid)
{
alert("ingresa"+filaid);		
x=document.getElementById(''+filaid).rows;
alert("filas"+x);	
}
</script>
<?php titlepag();?>
<script type="text/javascript" src="css/calendario.js"></script>
<script type="text/javascript" src="css/programas.js"></script>
<link href="css/css2.css" rel="stylesheet" type="text/css" />
<link href="css/css3.css" rel="stylesheet" type="text/css" />
<link href="css/tabs.css" rel="stylesheet" type="text/css" />
</head>
<body>
<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
<span id="todastablas2"></span>
<table>
	<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
	<tr><?php menu_desplegable("serv");?></tr>
<tr>
  <td colspan="3" class="cinta"><a href="serv-facturaver-regrabar.php" ><img src="imagenes/add.png" alt="Nuevo"  border="0" /></a> <a href="#" onClick="guardar()" ><img src="imagenes/guarda.png"  alt="Guardar" /></a><a href="#" onClick=""> <img src="imagenes/busca.png"  alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a> <a href="#" onClick="pdf()" <?php if($_POST[oculto]==2) { ?>  <?php } ?> > <img src="imagenes/print.png"  alt="Buscar" /></a></td>
</tr>		  
</table>
<tr>
<td colspan="3" class="tablaprin" align="center"> 
<?php
$linkbd=conectar_bd();
//*** cargar parametros de liquidacion
 $sqlr="Select * from servparametros";
			// echo $sqlr;
		 			$resp = mysql_query($sqlr,$linkbd);
				    while ($row =mysql_fetch_row($resp)) 
				    {						 
					 $_POST[tipo]=$row[1];
					 $_POST[rangofact]=$row[2];
 					 $_POST[diacorte]=$row[3];
					 $_POST[cargof]=$row[4];
					 $_POST[diaplazo]=$row[6];
					 $_POST[obs]=$row[7];
					}
if($_POST[facini]=="")
{
 $sqlr="Select Max(id_liquidacion), Min(id_liquidacion) from servliquidaciones where liquidaciongen=$_POST[liquigen]";
 $res=mysql_query($sqlr,$linkbd);
 while ($row =mysql_fetch_row($res)) 
  {
	$_POST[facini]=$row[1];
	$_POST[facfin]=$row[0];				
  }					
}					
					
$_POST[nomarchivo]="facturacion/".$_POST[vigencias].$_POST[periodo].$_POST[periodo2].$_POST[servicios];
$vigusu=vigencia_usuarios($_SESSION[cedulausu]);
$vact=$vigusu;
 ?>	
 <form name="form2" method="post" action="">
 <?php
	$sqlr="select *from servservicios ";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
				    {
					echo "<input type='hidden' name='servcods[]' value='".$row[0]."'>";				
					echo "<input type='hidden' name='servnoms[]' value='".$row[1]."'>";									
					}
?> 
      <table class="inicio">
      <tr><td class="titulos" colspan="13">Facturacion Servicios</td><td  class="cerrar" ><a href="serv-principal.php">Cerrar</a></td></tr>
      <tr><td class="saludo3">Liquidacion Generada</td><td> 
      <select name="liquigen" id="liquigen" onChange="validar()" >
      <option value="">Sel..</option>
	  	<?php
         $sqlr="Select * from  servliquidaciones_gen order by id_cab desc ";
		 		$resp = mysql_query($sqlr,$linkbd);
				while ($row =mysql_fetch_row($resp)) 
				{
				$i=$row[0];
				echo "<option value=$row[0] ";
				if($i==$_POST[liquigen])
			 	{
				 echo "SELECTED";
				 $_POST[vigencias]=$row[1];
				 $_POST[periodo]=$row[2];
				 $_POST[periodo2]=$row[3];
				 $_POST[servicios]=$row[5];
				 $_POST[fecha]=$row[4];
				 }
				echo " >".$row[0]."</option>";	  
			     }   
				?>
      </select></td><td class="saludo3">Fecha Facturacion</td><td><input name="obs" type="hidden" value="<?php echo $_POST[obs]; ?>"><input name="diaplazo" type="hidden" value="<?php echo $_POST[diaplazo]; ?>"><input name="fecha" type="date"  value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) " > </td><td class="saludo3">Vigencia</td><td> 
      <select name="vigencias" id="vigencias" >
      <option value="">Sel..</option>
	  <?php	  
      for($x=$vact;$x>=$vact-2;$x--)
	   {
		 $i=$x;  
		 echo "<option  value=$x ";
		 if($i==$_POST[vigencias])
			 	{
				 echo " SELECTED";
				 }
		echo " >".$x."</option>";	    
		}
	  ?>
      </select></td>
      <td class="saludo3">
      Mes:
      </td>
      <td>
      <select name="periodo" id="periodo"  >
				  <option value="-1">Seleccione ....</option>
					<?php
					 $sqlr="Select * from meses where estado='S' ";
		 		$resp = mysql_query($sqlr,$linkbd);
				while ($row =mysql_fetch_row($resp)) 
				{
				$i=$row[0];
				echo "<option value=$row[0] ";
				if($i==$_POST[periodo])
			 	{
				 echo "SELECTED";
				 $_POST[periodonom]=$row[1];
				 $_POST[periodonom]=$row[2];
				 }
				echo " >".$row[1]."</option>";	  
			     }   
				?>
		  </select> 
          </td>
          <td class="saludo3">
      Mes Final:
      </td>
      <td>
      <select name="periodo2" id="periodo2" onChange="validar()"  >
				  <option value="-1">Seleccione ....</option>
					<?php
					 $sqlr="Select * from meses where estado='S' ";
		 		$resp = mysql_query($sqlr,$linkbd);
				while ($row =mysql_fetch_row($resp)) 
				{
				$i=$row[0];
				echo "<option value=$row[0] ";
				if($i==$_POST[periodo2])
			 	{
				 echo "SELECTED";
				 $_POST[periodonom2]=$row[1];
				 $_POST[periodonom2]=$row[2];
				 }
				echo " >".$row[1]."</option>";	  
			     }   
				?>
		  </select> 
          </td>
          <td class="saludo1">Servicio:</td>
        <td>
        	<select name="servicios"   onKeyUp="return tabular(event,this)">
    		  <option value="">Todos ....</option>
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
        </td><td>
       <input name="buscapredios" type="button" value=" Ver Liquidacion " onClick="buscaprediales()"> <input name="oculto" type="hidden" value="<?php echo $_POST[oculto] ?>"><input name="facturacion" type="hidden" value="<?php echo $_POST[facturacion] ?>"><input name="totalreg" type="hidden" value="<?php echo $_POST[totalreg] ?>"><input name="nomarchivo" type="hidden" value="<?php echo $_POST[nomarchivo]?>"></td></tr>
	   <tr><td class="saludo1">Fact Inicial</td><td><input name="facini" type="text" value="<?php echo $_POST[facini]; ?>" size="4"></td><td class="saludo1">Fact Inicial</td><td><input name="facfin" type="text" value="<?php echo $_POST[facfin]; ?>" size="4"></td></tr>
      </table>
      <div class="subpantallac5">
      <table class="inicio">
      <tr><td class="titulos" colspan="19">Clientes a Facturar</td></tr>
      <tr><td class="titulos2">Factura</td><td class="titulos2">Cod Usuario</td><td class="titulos2">Barrio</td><td class="titulos2">Ruta</td><td class="titulos2">Liquidacion</td><td class="titulos2">Direccion</td><td class="titulos2">Cedula/Nit</td><td class="titulos2">Propietario</td><td class="titulos2">Servicio</td><td class="titulos2">Estrato</td><td class="titulos2">Medicion</td><td class="titulos2">Saldo Anterior</td><td class="titulos2">Cargo Fijo</td><td class="titulos2">Tarifa</td><td class="titulos2">Subsidio</td><td class="titulos2">Valor Subsidiado</td><td class="titulos2">Descuento</td><td class="titulos2">Contribuciones</td><td class="titulos2">Valor Liquidacion</td></tr>
      <?php
	  if($_POST[oculto]>=1)
	   {
	   $multimeses=($_POST[periodo2]-$_POST[periodo])+1;
		   $nuevo="";
		   $actual="";
		   $conf=1;
		   $contador=0;
		   $ngen=0;		   
		    $iter='zebra1s';
			$iter2='zebra2s';
			//***** numero de liquidaciones 
			
			
				//echo "<br>".$sqlr."<br>";	
				$sqlr="select * from servliquidaciones where factura >= $_POST[facini] and factura<=$_POST[facfin]";
				$respn=mysql_query($sqlr,$linkbd);
				$c=1;
				//echo "<br>".$sqlr."<br>";	
			while ($rown =mysql_fetch_row($respn)) 
			{	
				$c+=1;
				$multimeses=($rown[4]-$rown[3])+1;
				$idliquidacion=$rown[0];		
				$contador=$rown[11];
				$estadofac=$rown[9];
				if ($estadofac=='V')
				$estexto='VENCIDA';
				if ($estadofac=='P')
				$estexto='PAGO';
				if ($estadofac=='S')
				$estexto='';
				if($_POST[oculto]==2 && $_POST[facturacion]==2)
				{
				//Factura cabecera	
				 $sqlr="insert into servfacturas (id_factura,vigencia,mes,mes2,codusuario,fecha,servicio,sistema,estado,liquidaciongen) values (".($contador+1).",'".$_POST[vigencias]."','".$_POST[periodo]."','".$_POST[periodo2]."','".$rown[5]."','".$_POST[fecha]."','".$_POST[servicios]."','".$_SESSION[cedulausu]."','S',$ngen)";
			 	// mysql_query($sqlr,$linkbd);	
				 //echo "<br>".$sqlr."<br>";
				}
				//$contador+=1;								
				$sqlr="select * from servliquidaciones_det where id_liquidacion=$idliquidacion";
				$resp=mysql_query($sqlr,$linkbd);
				$valortotalfac=0;
				$saldoanterior=0;
				$intereses=0;
				//echo "<br>".$sqlr."<br>";	
				while ($row =mysql_fetch_row($resp)) 
				{
				//$saldoanterior=buscasaldoanterior($row[4],$row[2]);
				$saldoanterior=$row[13];
				//***factura detalle	
				//***datos	
				$estratos=$row[5];	
				$servicios=$row[4];
				$subsidio=$row[0];
				$tarifas=$row[0];
				$cargofijo=$row[0];
				$descuentos=$row[0];
				$intereses= buscar_intereses($rown[5]);
				//$servicio=buscaservicios();
				$actual=$rown[0];
				$codcat=buscar_codcatservicios($rown[5]);
				$tipoliqser=buscaservicio_liquida($row[4]);
				//$nomter=buscatercero($row[3]);
				$nomter=buscar_nomtercerosp($rown[5]);
				$subsidio=buscasubsidio_valor($row[4],$row[5],$tipoliqser,0);
				$porsubsidio=$subsidio/100;
				//hacer funcion de calculo deudas
				
				$tarifa=buscatarifa_valor($row[4],$row[5],$tipoliqser,0);
				$descuento=buscadescuento_valor($row[4],$row[5],$tipoliqser,0)*$multimeses;
				$porcontribucion=buscacontribucion_valor($row[4],$row[5],$tipoliqser,0)*$multimeses;
				$tarifa[0]=$multimeses*$tarifa[0];
				$tarifa[1]=$multimeses*$tarifa[1];	
				$porcontribucion=$porcontribucion/100;
				$contribucion=$tarifa[0]*$porcontribucion;
				$valorsub=$tarifa[0]*$porsubsidio;
				$valortarcf=$tarifa[0]+$tarifa[1];
				$valorliq=($saldoanterior+$tarifa[0]-$valorsub+$tarifa[1]-$descuento+$contribucion);
				$centrocosto=buscaservicio_cc($row[4]);
				$bardir=buscar_barriodirecc($rown[5]);
				$barrio=buscar_barrio($bardir[0]);
				$ruta=buscar_ruta($bardir[0]);
				$estrato=buscaestrato_servicios($row[5]);
				$uso=buscar_usosuelo($estrato);
				if($nuevo!=$actual )
				{									
					$nrecibo='000000000'.$contador;
					$nrecibo=substr($nrecibo,-9);				
					$codigobar="50223".$row[2]."".$nrecibo;
					$codigof="fila_".$nuevo."";		
					$codigoc="conta_".$nuevo."";	
					$codigolk="vinculo_".$nuevo."";	
					$codigolk2="vinculo2_".$nuevo."";						
					$codvalfac=substr('0000000'.$valortotalfac,-10);						
					$codigobar="50223".$row[0]."".$nrecibo."".$codvalfac;	
					$vinculo="serv-facturaindividual.php?idfac=".$codigobar."";	
					?>
				<script>
				document.getElementById("<?php echo $codigof?>").rowSpan="<?php echo $conf?>"; 	
				document.getElementById("<?php echo $codigoc?>").rowSpan="<?php echo $conf?>"; 							
				document.getElementById("<?php echo $codigolk?>").href="<?php echo $vinculo?>";
				document.getElementById("<?php echo $codigolk2?>").href="<?php echo $vinculo?>";				               
			    </script>
                <?php	
				$valortotalfac=0;	
				$conf=1;	
				//$contador+=1;
				$nrecibo='000000000'.$contador;
				$nrecibo=substr($nrecibo,-9);				
				$codigobar="50223".$row[2]."".$nrecibo;
				
				echo "<tr class=$iter><td id=conta_$actual rowspan=$conf><a id=vinculo_$actual target='_BLANK'><div class='saludo1' >$contador</div> <div class='saludo1' >$estexto</div></a><input type='hidden' name='codigocat[$contador]' value='".$codcat."'><input type='hidden' name='estfac[$contador]' value='".$rown[9]."'> <input type='hidden' name='codigousu[$contador]' value='".$rown[5]."'> <input type='hidden' name='facturas[$contador]' value='".$contador."'><input type='hidden' name='fnomter[$contador]' value='".$nomter."'><input type='hidden' name='fdire[$contador]' value='".$bardir[1]."'><input type='hidden' name='fbarrio[$contador]' value='".$barrio."'><input type='hidden' name='frutas[$contador]' value='".$ruta."'><input type='hidden' name='fuso[$contador]' value='".$uso."'><input type='hidden' name='festrato[$contador]' value='".$estrato."'><input type='hidden' name='fintereses[$contador]' value='".$intereses."'></td><td id=fila_$actual rowspan=$conf><a href='serv-facturaindividual.php?idfac=$codigobar' id=vinculo2_$actual target='_BLANK'>$rown[5]</a></td>";								
				echo "<td>$barrio</td><td>$ruta</td><td>$rown[0]</td><td>$bardir[1]</td><td>$row[3]</td><td>$nomter</td><td>$row[4]</td><td>$row[5]</td><td>$medicion</td><td><input type='hidden' name='totalsaldoant[$contador][$row[4]]' value=$saldoanterior>$saldoanterior</td><td>$tarifa[1]</td><td>$tarifa[0]<input type='hidden' name='totalfact[$contador][$row[4]]' value=".($tarifa[0]+$tarifa[1])."></td><td>$subsidio %</td><td>$valorsub <input type='hidden' name='totalsubs[$contador][$row[4]]' value=$valorsub></td><td>$descuento</td><td><input type='hidden' name='totalcontri[$contador][$row[4]]' value=$contribucion>$contribucion</td><td>$valorliq </td></tr>";				
				$valortotalfac+=$valorliq;
				//$_POST[$contador][$row[4]]=$valorliq;
				if($_POST[oculto]==2 && $_POST[facturacion]==2)
				{				
				$sqlr="UPDATE servliquidaciones set factura=$contador where id_liquidacion=$rown[0]";
				//mysql_query($sqlr,$linkbd);	
				//echo "<br>".$sqlr."<br>";
				$sqlr="delete from comprobante_cab where numerotipo=$contador and tipo_comp=29";
				mysql_query($sqlr,$linkbd);
				$sqlr="delete from comprobante_det where numerotipo=$contador and tipo_comp=29";
				mysql_query($sqlr,$linkbd);
				$sqlr="insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ('".$contador."','29','".$_POST[fecha]."','LIQUIDACION SERVICIOS PUBLICOS USUARIO ".$row[2]." ".$nomter."',0,0,0,0,'1')";
				mysql_query($sqlr,$linkbd);
				//echo "<br>".$sqlr."<br>";
				}
				
				$aux=$iter;
	 			$iter=$iter2;
	 			$iter2=$aux;
				if($nuevo!="")
					 {
				
					 }
				$nuevo=$actual;		
				 
				}
				else
				{
				 if($nuevo==$actual)
				 {
					echo "<tr class=$iter>";
					echo "<td>$barrio</td><td>$ruta</td><td>$rown[0]</td><td>$bardir[1]</td><td>$row[3]</td><td>$nomter</td><td>$row[4]</td><td>$row[5]</td><td>$medicion</td><td>$saldoanterior <input type='hidden' name='totalsaldoant[$contador][$row[4]]' value=$saldoanterior></td><td>$tarifa[1]</td><td>$tarifa[0]<input type='hidden' name='totalfact[$contador][$row[4]]' value=".($tarifa[0]+$tarifa[1])."></td><td>$subsidio %</td><td>$valorsub <input type='hidden' name='totalsubs[$contador][$row[4]]' value=$valorsub></td><td>$descuento</td><td><input type='hidden' name='totalcontri[$contador][$row[4]]' value=$contribucion>$contribucion</td><td>$valorliq</td></tr>";			
					$valortotalfac+=$valorliq;	
				$aux=$iter;
	 			$iter=$iter2;
	 			$iter2=$aux;
					$conf+=1;
				/*	$centrocosto=buscaservicio_cc($row[3]);
					$concepto=buscaconcepto_sp($row[3],'SB');					
					$cuentascon=concepto_cuentas($concepto,'SP','10',$centrocosto);*/
					$codigof="fila_".$actual."";		
					?>
				<script>
				//
//					crearowspan(codigo);	
//alert("cd ");fila_000000001
					//	document.getElementById("<?php echo $codigof?>").rowSpan="2"; 	
                </script>
				<?php			 
				 }						
				}
				if($nuevo!=$actual )
				 {
//echo "<br>nuevo:$nuevo  act:$actual";
					 if($nuevo!="")
					 {		
					// echo "<br>nuevo:$nuevo  act:$actual  cf:$conf";									  												
					$conf=1;	
					
//					 $nuevo=$actual;
					 }
					// $contador+=1;
				 }	
/* 				if($nuevo=="")
				{			
				echo "<tr class='$iter'><td id='fila$row[0]' rowspan=$conf>$row[0] vacio</td>";			
				//	$conf+=1;					
				//$nuevo=$row[0];			
				}*/
				if($_POST[oculto]==2 && $_POST[facturacion]==2)
				{
				//tarifas
				$concepto=buscaconcepto_sp($row[4],'TR');					
				$cuentascon=concepto_cuentas($concepto,'SP','10',$centrocosto);
				$tm=count($cuentascon);
				//echo "<br>Serv:$row[3] Conc: $concepto";
				for($x=0;$x<$tm;$x++)
				{
				//echo "<br>tar cuenta : ".$cuentascon[$x][0];
				//echo "<br>tar tipo : ".$cuentascon[$x][1];
				//echo "<br>tar debito: ".$cuentascon[$x][2];	
				//echo "<br>tar credito: ".$cuentascon[$x][3];	
				if($cuentascon[$x][1]=='N' && $cuentascon[$x][2]=='S')
				{
					$debito=$valortarcf;$credito=0;
					//$sqlr="insert into servliquidaciones_det (id_liquidacion,codusuario,tercero,servicio,estrato,medicion,cargofijo,tarifa,subsidio,descuento,contribucion,valorliquidacion,saldo) values (".$contador.",'".$row[0]."','".$row[2]."','".$_POST[periodo]."','".$row[0]."','".$debito."','S')";
					//mysql_query($sqlr,$linkbd);	
					//echo "<br>".$sqlr."<br>";	
				}
				if($cuentascon[$x][1]=='N' && $cuentascon[$x][2]=='N'){$debito=0;$credito=$valortarcf;}				
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('29 $contador','".$cuentascon[$x][0]."','".$row[3]."' ,'".$centrocosto."' , 'TARIFA SERVICIO:".$row[4]."','',".$debito.",".$credito.",'1' ,'".$_POST[vigencias]."')";
				mysql_query($sqlr,$linkbd);
				//echo "<br>".$sqlr."<br>";								
				}

				//subsidios
				$concepto=buscaconcepto_sp($row[4],'SB');					
				$cuentascon=concepto_cuentas($concepto,'SP','10',$centrocosto);
				$tm=count($cuentascon);
				//echo "<br>$tm";
				//echo "<br>Serv:$row[3]  Conc: $concepto";
				$debito=0;
				$credito=0;
				for($x=0;$x<$tm;$x++)
				{
				//echo "<br>sub cuenta : ".$cuentascon[$x][0];
				//echo "<br>sub tipo : ".$cuentascon[$x][1];
				//echo "<br>sub debito: ".$cuentascon[$x][2];	
				//echo "<br>sub credito: ".$cuentascon[$x][3];					
				if($cuentascon[$x][1]=='N' && $cuentascon[$x][2]=='S'){$debito=$valorsub;$credito=0;}
				if($cuentascon[$x][1]=='N' && $cuentascon[$x][2]=='N'){$debito=0;$credito=$valorsub;}				
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito, estado, vigencia) values ('29 $contador','".$cuentascon[$x][0]."','".$row[3]."' ,'".$centrocosto."' , 'SUBSIDIO SERVICIO:".$row[4]."','',".$debito.",".$credito.",'1' ,'".$_POST[vigencias]."')";
				mysql_query($sqlr,$linkbd);
				//echo "<br>".$sqlr."<br>";
				}
				}
				}
	  		 }
				//echo $sqlr;				
				$codigof="fila_".$nuevo."";		
				$codigoc="conta_".$nuevo."";						
				$codigolk="vinculo_".$nuevo."";	
				$codigolk2="vinculo2_".$nuevo."";					
				$codvalfac=substr('0000000'.$valortotalfac,-10);
				$codigobar="50223".$row[0]."".$nrecibo."".$codvalfac;	
				$valortotalfac=0;
				$vinculo="serv-facturaindividual.php?idfac=".$codigobar."";	
				?>
				<script>
				//				
				document.getElementById("<?php echo $codigof?>").rowSpan="<?php echo $conf?>"; 		 							
				document.getElementById("<?php echo $codigoc?>").rowSpan="<?php echo $conf?>"; 	
				document.getElementById("<?php echo $codigolk?>").href="<?php echo $vinculo?>";
				document.getElementById("<?php echo $codigolk2?>").href="<?php echo $vinculo?>";
                </script>
                <?php	
				$np=0;
				//$valortotalfac=0;
	   }
	   $_POST[totalreg]=$c-1;
      ?>
      <script>
      document.form2.totalreg.value=<?php echo $c-1?>
      </script>
      </table>
      </div>      
	<?php	
	//consumo*(tarifa*(subsidio)+tarifa*Contribucion))	
	if ($_POST[oculto]=='2')
	 {
		ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
		$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	 	$linkbd=conectar_bd();
	 	$maximo=0;
	 	$numecomp=round($np/40,0);	 
	 }
    ?>
</form>
 </td></tr>
</table>
</body>
</html>