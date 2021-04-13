<?php
require"comun.inc";
require"funciones.inc";
require"conversor.php";
require"serviciospublicos.inc";
session_start();
?>
<html xmlns="http://www.w3.org/1999/xhtml">
<head>
<meta http-equiv="Content-Type" content="text/html" />
<meta http-equiv="X-UA-Compatible" content="IE=9" />
<title>:: SPID - Servicios Publicos</title>
<script>

function validar()
{	
	if (isNaN(form2.cod_usuario.value))
		{alert ("Solo se pueden digitar numeros");
			form2.cod_usuario.focus();}					
	if(form2.cod_usuario.value!="")
		{document.form2.oculto.value='1'
		document.form2.submit();}
}
</script>
<script>
function pdf()
{
document.form2.action="serv-pdfrecaja.php";
document.form2.target="_BLANK";
document.form2.submit(); 
document.form2.action="";
document.form2.target="";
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
<script language="JavaScript1.2">
function validar2()
{
document.form2.oculto.value='3'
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
  <td colspan="3" class="cinta"><a href="serv-abonos.php" ><img src="imagenes/add.png" alt="Nuevo" /></a>  <a href="#" onClick="guardar()"><img src="imagenes/guarda.png"  alt="Guardar" /></a> <a href="serv-buscaabonos.php"><img src="imagenes/busca.png" alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a><a href="<?php echo "archivos/".$_SESSION[usuario]."reporteclientes.csv"; ?>" target="_blank"><img src="imagenes/csv.png"  alt="csv"></a><a href="#" <?php if($_POST[oculto]==2) { ?>onClick="pdf()" <?php } ?>> <img src="imagenes/print.png"  alt="Buscar" /></a></td></tr>	
</table><tr><td colspan="3" class="tablaprin"> 
 <form name="form2" method="post" action="serv-abonos.php">
 <?php
$linkbd=conectar_bd();
 $vigusu=vigencia_usuarios($_SESSION[cedulausu]);
 $_POST[vigencia]=$vigusu;
if(!$_POST[oculto])
{
$check1="checked";
	$fec=date("d/m/Y");
	//$_POST[vigencia]=$vigencia;
	$sqlr="select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
	{
	 $_POST[cuentacaja]=$row[0];
	}	
} 
	$sqlr="select max(id_recibos) from servreciboscaja  ";
	//echo $sqlr;
		$res=mysql_query($sqlr,$linkbd);
		while($r=mysql_fetch_row($res))
		 {
	 	 $concecc=$r[0];	  
		 }
	$_POST[idcomp]=$concecc+1;

 ?>
<table  class="inicio" align="center" >
<tr >
        <td class="titulos" colspan="6">:. Buscar Clientes </td>
        <td  class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
      </tr>
<tr>
<td class="saludo1">No Abono</td><td><input name="idcomp" value="<?php echo $_POST[idcomp]?>" type="text" size="5" readonly><input name="intereses" type="hidden" value="<?php echo $_POST[intereses]?>" ></td>
<td class="saludo1">Fecha</td>
<td><input name="fecha" type="date"  value="<?php echo $_POST[fecha]; ?>" onKeyUp="return tabular(event,this) " ></td>
<td class="saludo1">Vigencia:</td>
		  <td colspan="2" ><input type="text" id="vigencia" name="vigencia" size="8" value="<?php echo $_POST[vigencia]?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>   </td>
</tr>     
<tr>
<td class="saludo1">Recaudado:</td><td><input name="tiporec" type="hidden"  value='5'> <select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" onChange="validar2()" >
         <option value="caja" <?php if($_POST[modorec]=='caja') echo "SELECTED"; ?>>Caja</option>
          <option value="banco" <?php if($_POST[modorec]=='banco') echo "SELECTED"; ?>>Banco</option>
        </select>
       </td><td colspan="2"> <?php
		  if ($_POST[modorec]=='banco')
		   {
		?>
         <select id="banco" name="banco"  onChange="validar2()" onKeyUp="return tabular(event,this)">
	      <option value="">Seleccione....</option>
		  <?php
	$linkbd=conectar_bd();
	$sqlr="select tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' ";
	$res=mysql_query($sqlr,$linkbd);
	while ($row =mysql_fetch_row($res)) 
				    {
					echo "<option value=$row[1] ";
					$i=$row[1];
					 if($i==$_POST[banco])
			 			{
						 echo "SELECTED";
						 $_POST[nbanco]=$row[4];
						  $_POST[ter]=$row[5];
						 $_POST[cb]=$row[2];
						 }
					  echo ">".$row[2]." - Cuenta ".$row[3]."</option>";	 	 
					}	 	
	?>
            </select>
       <input name="cb" type="hidden" value="<?php echo $_POST[cb]?>" ><input type="hidden" id="ter" name="ter" value="<?php echo $_POST[ter]?>" > <input type="text" id="nbanco" name="nbanco" value="<?php echo $_POST[nbanco]?>" size="30" readonly>
          </td>
        <?php
		   }
		?> 
<td class="saludo1" >Concepto:</td><td colspan="2"><input name="concepto" size="80" type="text" value="<?php echo $_POST[concepto] ?>" onKeyUp="return tabular(event,this)"></td>		
</tr> 
      <tr >
        <td  class="saludo1">Cod. Usuario:</td>
        <td ><input name="cod_usuario" type="text" id="cod_usuario" value="<?php echo $_POST[cod_usuario]?>"><a href="#" onClick="mypop=window.open('clientes2_ventana.php?ti=1','','menubar=0,scrollbars=yes, toolbar=no, location=no, width=700px,height=500px');mypop.focus();"><img src="imagenes/buscarep.png" alt="Buscar" onClick=""/></a>
        </td>
         <td  class="saludo1">Usuario: </td>
          <td>
          	<input name="tercero" type="text" id="tercero" value="<?php echo $_POST[tercero]?>" size="10" readonly >
            <input name="ntercero" type="text" id="ntercero" value="<?php echo $_POST[ntercero]?>" size="35" readonly >
          </td>
        <td  class="saludo1">Estados: </td>
        <td colspan="2"><select name="estado_factura" id"estado_factura"> 
            <option value="">::: Seleccione Estado ::: </option>
            <option value="S">ACTIVAS</option>
            <option value="P">PAGADAS </option>
            <option value="V">VENCIDAS </option>
            <option value="N">ANULADAS</option>
            </select>  
           <input name="oculto" type="hidden" value="<?php echo $_POST[oculto]?>"><input name="cuentacaja" type="hidden" value="<?php echo $_POST[cuentacaja]?>" >  
         <input type="button" name="buscar" id="buscar" value="  Buscar  " onClick="validar()"></td>    
        </tr>                      
    </table>
 <div class="subpantallac4">
      <?php
	 
	  $oculto=$_POST[oculto];
	  if($_POST[oculto]=='1' || $_POST[oculto]=='2' || $_POST[oculto]=='3')
		{
         $crit1=" ";
         $con=1;
		$_POST[tercero] = buscatercero($_POST[cedula_usuario]);
		if($_POST[oculto]==1)
		 {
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
		 $_POST[dabonos]= array();  
		 }
$sqlr1="SELECT servfacturas.id_factura, servfacturas.estado, servfacturas.liquidaciongen, servfacturas.vigencia, servfacturas.mes, servfacturas.mes2, servreciboscaja.estado, servreciboscaja.id_recibos, servreciboscaja.fecha, servreciboscaja.estado, (SELECT SUM(valorliquidacion)
FROM servliquidaciones_det
WHERE id_liquidacion = servfacturas.id_factura and codusuario='".$_POST[cod_usuario]."'), (SELECT SUM(saldo)
FROM servliquidaciones
WHERE id_liquidacion = servfacturas.id_factura and codusuario='".$_POST[cod_usuario]."')
FROM servfacturas
LEFT JOIN servreciboscaja ON servfacturas.id_factura = servreciboscaja.id_recaudo
WHERE servfacturas.codusuario =  '".$_POST[cod_usuario]."' and servfacturas.estado LIKE '%$_POST[estado_factura]%'
ORDER BY  servfacturas.id_factura DESC";	

//echo "$sqlr1";
$resp1 = mysql_query($sqlr1,$linkbd);
$ntr = mysql_num_rows($resp1);
echo "<table class='inicio' align='center' ><tr><td colspan='13' class='titulos'>.: Resultados Busqueda:</td></tr><tr><td colspan='13'>Ingresos Encontrados: $ntr</td></tr><tr><td width='50' class='titulos2'>Item</td><td width='70' class='titulos2'>Numero Factura</td><td width='50' class='titulos2'>Ciclo</td><td width='50' class='titulos2'>Vigencia</td><td width='50' class='titulos2'>Mes Inicial</td><td width='50' class='titulos2'>Mes Final</td><td width='70' class='titulos2'>Documento Usuario</td><td width='250'class='titulos2'>Nombre Usuario</td>
<td width='80' class='titulos2'>Valor</td><td width='50' class='titulos2'>Estado Factura</td><td width='50' class='titulos2'>Recibo Caja</td><td width='100' class='titulos2'>Fecha Recibo</td><td width='70' class='titulos2'>Estado Recibo</td></tr>";	
$iter='zebra1s';
$iter2='zebra2s';
$namearch="archivos/".$_SESSION[usuario]."reporteclientes.csv";
$Descriptor1 = fopen($namearch,"w+"); 
fputs($Descriptor1,"NUMERO FACTURA;CICLO;VIGENCIA;MES INICIAL;MES FINAL;COD USUARIO;NOMBRE USUARIO;VALOR;ESTADO FACTURA;RECIBO CAJA;FECHA RECIBO;ESTADO RECIBO\r\n");
 while ($row =mysql_fetch_row($resp1)) 
 {	  
  if ($row[1]=='P'){$estadofac = "<img src='imagenes/dinero3.png' alt='Pagada' />";}
  if ($row[1]=='V'){$estadofac = "<img src='imagenes/dinerob3.png' alt='Vencida' />";}
  if ($row[1]=='S'){$estadofac = "<img src='imagenes/confirm.png' alt='Activa' />";}
  if ($row[1]=='N'){$estadofac = "<img src='imagenes/del2.png' alt='Anulada' />";}
  if ($row[1]=='A'){$estadofac = "<img src='imagenes/yellow_ball.png' alt='Abonada' />";}

  if ($row[9]== '' || $row[9] == NULL){$estadorec = "------";}
  if ($row[9]=='S'){$estadorec ="<img src='imagenes/confirm.png' alt='Pagada' />";}


  if ($row[7]== '' || $row[7] == NULL){$row[7]= "------";}
  if ($row[8]== '' || $row[8] == NULL){$row[8]= "------";}
   $estch="";
   if( $row[1]=='S' || $row[1]=='A')
   {
    $estch=' ENABLED';	
	if($row[0]>$factiva)
	{
	$factiva=$row[0];
	$_POST[idrecaudo]=$factiva;
	}
   }
   else
   {
    $estch=' DISABLED';	
   }	
	$chk="";
	if(esta_en_array($_POST[facturas], $row[0]))
	$chk=" checked";
	echo "<tr class='$iter' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\"><td>$con</td><td>$row[0]</td><td>$row[2]</td><td>$row[3]</td><td>$row[4]</td><td>$row[5]</td><td>$_POST[cedula_usuario]</td><td>$_POST[tercero] </td><td align='right'>".number_format(($row[10]+$row[11]),2,",",".")."</td><td align='center'>$estadofac</td><td align='center'>$row[7]</td><td align='center'>".($row[8])."</td><td align='center'>$estadorec</td></tr>";
  echo "<input type='hidden' name='numeros_fac[]' value= '".$row[0]."'><input type='hidden' name='ciclos[]' value= '".$row[2]."'><input type='hidden' name='vigencias[]' value= '".$row[3]."'><input type='hidden' name='meses[]' value= '".$row[4]."'><input type='hidden' name='mesesfinales[]' value= '".$row[5]."'><input type='hidden' name='codigos[]' value= '".$_POST[cod_usuario]."'><input type='hidden' name='terceros' value= '".$_POST[tercero]."'>
  <input type='hidden' name='valores[]' value= '".$row[10]."'></td><input type='hidden' name='estados_fac[]' value= '".$row[1]."'><input type='hidden' name='recibos_caja[]' value= '".$row[7]."'><input type='hidden' name='fechas_recibos[]' value= '".$row[8]."'><input type='hidden' name='estados_rec[]' value= '".$row[9]."'>";

	fputs($Descriptor1,$row[0].";".$row[2].";".$row[3].";".$row[4].";".$row[5].";".$_POST[cod_usuario].";".$_POST[tercero].";".($row[10]+$row[11]).";".$row[1].";".$row[7].";".$row[8].";".$row[9]."\r\n");
	 $con+=1;
	 $aux=$iter;
	 $iter=$iter2;
	 $iter2=$aux;
 }
 fclose($Descriptor1);
 echo"</table>";
}
?>
</div>
 <div class="subpantallac5">
<table class="inicio">
<tr><td class="titulos" colspan="12">Detalle Deuda <input name="idrecaudo" value="<?php echo $_POST[idrecaudo]?>" type="hidden" size="5" readonly></td></tr>
<tr><td class="titulos2">Codigo</td><td class="titulos2">Servicio</td><td class="titulos2">Cargo Fijo</td><td class="titulos2">Tarifa</td><td class="titulos2">Subsidio</td><td class="titulos2">Descuento</td><td class="titulos2">Contribucion</td><td class="titulos2">Saldo Anterior</td><td class="titulos2">Valor Mes</td><td class="titulos2">Intereses</td><td class="titulos2">Total</td><td class="titulos2">Valor Abono</td></tr>
<?php
$sqlr="select servliquidaciones_det.servicio, servliquidaciones_det.valorliquidacion, servliquidaciones_det.estrato, servliquidaciones.saldo, servliquidaciones.codusuario, servliquidaciones.tercero, servliquidaciones.id_liquidacion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$factiva and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion AND servliquidaciones.ESTADO='S'";
		$res=mysql_query($sqlr,$linkbd);
		//echo "$sqlr";
		while ($row =mysql_fetch_row($res)) 
	 	{	
		$_POST[intereses]=$row[3];
		$_POST[codcatastral]=$row[1];		
	  	$_POST[concepto]=$row[17].'USUARIO '.$row[4];	
	  	$_POST[valorecaudo]=$row[8];		
	  	$_POST[totalc]=$row[8];	
	  	$_POST[tercero]=$row[5];	
		$_POST[liquidacion]=$row[6];
		$_POST[codigousuario]=$row[4];
	  	$_POST[ntercero]=buscatercero($row[5]);
		}
if($_POST[oculto]==1 )
{
$sqlr="select servliquidaciones_det.servicio, servliquidaciones_det.saldo, servliquidaciones_det.estrato, servliquidaciones_det.valorliquidacion, servliquidaciones_det.cargofijo, servliquidaciones_det.tarifa, servliquidaciones_det.subsidio, servliquidaciones_det.descuento, servliquidaciones_det.contribucion, servliquidaciones_det.abono from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$factiva and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion order by servliquidaciones_det.servicio ASC";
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
			//if($_POST[oculto]==1)	
			$_POST[dabonos][]=$row[3]-$row[9];
			//$tam=count($_POST[dcoding]);
			//$valorint=round($_POST[intereses]/$tam,2);					
			//$_POST[dinteres][]=$valorint;	
			//echo 	$valorint; 	
			}
}			
  		$_POST[totalc]=0;
		$_POST[totalab]=0;
		$iter1="zebra1";
		$iter2="zebra2";
		$tam=count($_POST[dcoding]);
		//echo "".$tam
		$valorint=round($_POST[intereses]/$tam,2);
		 for ($x=0;$x<count($_POST[dcoding]);$x++)
		 {		 
		 $_POST[dinteres][]=$valorint;	
		 $total=$valorint+$_POST[dvalores][$x];
		 echo "<tr class='$iter1'><td ><input name='dcoding[]' value='".$_POST[dcoding][$x]."' type='text' size='2' readonly></td><td><input name='dncoding[]' value='".$_POST[dncoding][$x]."' type='text' size='40' readonly></td><td><input name='dcargofijos[]' value='".$_POST[dcargofijos][$x]."' type='text' size='12' readonly></td><td><input name='dtarifas[]' value='".$_POST[dtarifas][$x]."' type='text' size='12' readonly></td><td><input name='dsubsidios[]' value='".$_POST[dsubsidios][$x]."' type='text' size='15' readonly></td><td><input name='ddescuentos[]' value='".$_POST[ddescuentos][$x]."' type='text' size='12' readonly></td><td><input name='dcontribuciones[]' value='".$_POST[dcontribuciones][$x]."' type='text' size='12' readonly></td><td><input name='dsaldos[]' value='".$_POST[dsaldos][$x]."' type='text' size='12' readonly></td><td><input name='dvalores[]' value='".$_POST[dvalores][$x]."' type='text' size='12' readonly></td><td><input name='dinteres[]' value='".$_POST[dinteres][$x]."' type='text' size='12' readonly></td><td><input name='dtotales[]' value='".$total."' type='text' size='12' readonly></td><td><input name='dabonos[]' value='".($_POST[dabonos][$x])."' type='text' size='10' onKeyPress='javascript:return solonumeros(event)' ></td></tr>";
		 $_POST[totalc]=$_POST[totalc]+$total;
		 $_POST[totalab]+=$_POST[dabonos][$x];
		 $_POST[totalcf]=number_format($_POST[totalc],0);
		 $aux=$iter1;
		 $iter1=$iter2;
		 $iter2=$aux;
		 }
 		$resultado = convertir($_POST[totalc],"PESOS");
		$_POST[letras]=$resultado." PESOS M/CTE";
	 echo "<tr class='$iter1'><td colspan='9'></td><td >Total</td><td ><input name='totalcf' type='text' value='$_POST[totalcf]' size='12' readonly><input name='totalc' type='hidden' value='$_POST[totalc]'></td><td ><input name='totalab' type='text' value='$_POST[totalab]' size='10' readonly></td></tr>";
?>
</table>
</div>
<?php
if($_POST[oculto]==2)
 {
  $bloq=bloqueos($_SESSION[cedulausu],$_POST[fecha]);	
	if($bloq>=1)
	{
		$sqlr="select max(id_recibos) from servreciboscaja  ";
	//echo $sqlr;
		$res=mysql_query($sqlr,$linkbd);
		while($r=mysql_fetch_row($res))
		 {
	 	 $concecc=$r[0];	  
		 }
	 	$concecc+=1;
		if($_POST[modorec]=='caja')
			  	{				 
					$cuentacb=$_POST[cuentacaja];
					$cajas=$_POST[cuentacaja];
					$cbancos="";
			  	}
				if($_POST[modorec]=='banco')
			    {
					$cuentacb=$_POST[banco];				
					$cajas="";
					$cbancos=$_POST[banco];
			    }
		$sqlr="Insert into  servreciboscaja (id_comp,fecha,vigencia,id_recaudo,recaudado,cuentacaja,cuentabanco,valor,estado,tipo) values (0,'$_POST[fecha]','$vigusu',$factiva,'$_POST[modorec]','$cajas','$cbancos',$_POST[totalab],'S','5')";
		mysql_query($sqlr,$linkbd);
		 //echo "<br>$sqlr";
		 $idcomp=mysql_insert_id();
		$tam=count($_POST[dabonos]);
		for($x=0;$x<$tam;$x++)
		{
		 $dif=$_POST[dtotales][$x]-$_POST[dabonos][$x];
		 echo "<br>Dif:".$dif." >> ".$_POST[dtotales][$x]."-".$_POST[dabonos][$x];
		  $sqlr="insert into servreciboscaja_det (id_recibos,ingreso,cargofijo,tarifa,subsidio,descuento,contribucion,saldoanterior,intereses,subtotal,valor,estado) values($idcomp,'".$_POST[dcoding][$x]."',".$_POST[dcargofijos][$x].",'".$_POST[dtarifas][$x]."',".$_POST[dsubsidios][$x].",'".$_POST[ddescuentos][$x]."',".$_POST[dcontribuciones][$x].",'".$_POST[dsaldos][$x]."',".$_POST[dinteres][$x].", ".$_POST[dvalores][$x].",".$_POST[dabonos][$x].",'S')";
		  mysql_query($sqlr,$linkbd);  
		 //echo "<br>$sqlr";
		 $sqlr="UPDATE SERVLIQUIDACIONES_det SET ABONO=ABONO+".$_POST[dabonos][$x]." WHERE ID_LIQUIDACION=$factiva and servicio='".$_POST[dcoding][$x]."'";
		mysql_query($sqlr,$linkbd);
		//echo "<br>$sqlr";		
		}		
		$sqlr="UPDATE SERVLIQUIDACIONES SET ESTADO='A' WHERE FACTURA=$factiva";
		mysql_query($sqlr,$linkbd);
		//echo "<br>$sqlr";
		$sqlr="update servfacturas set estado='A' WHERE id_factura=$factiva";
		mysql_query($sqlr,$linkbd);
		//echo "<br>$sqlr";	
			//modificar el saldo del tercero
		$sqlr="update servclientes set intereses=intereses-".array_sum($_POST[dinteres])." WHERE codigo='$_POST[cod_usuario]'";
		mysql_query($sqlr,$linkbd);
		//echo "<br>$sqlr";		
	}
	else
	{
	 echo "<div class='inicio'><img src='imagenes\alert.png'> No Tiene los Permisos para Modificar este Documento</div>";
	} 
 }
?> 
 </form>
</td></tr>     
</table>
</body>
</html>