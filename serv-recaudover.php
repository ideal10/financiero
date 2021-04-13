<?php
	require "comun.inc";
	require "funciones.inc";
	require "validaciones.inc";
	require "conversor.php";
	session_start();
	$linkbd=conectar_bd();
	//cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: SPID- Servicios Publicos</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
		<link href="css/css3.css" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script>
			function validar(){document.form2.submit();}
			function pdf()
			{
				document.form2.action="serv-pdfrecaja.php";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
			function adelante()
			{
				if(parseFloat(document.form2.ncomp.value)<parseFloat(document.form2.maximo.value))
 				{
					document.form2.oculto.value=1;
					document.form2.ncomp.value=parseFloat(document.form2.ncomp.value)+1;
					document.form2.idcomp.value=parseFloat(document.form2.idcomp.value)+1;
					document.form2.action="serv-recaudover.php";
					document.form2.submit();
				}
				else
				{
	   				alert();// alert("Balance Descuadrado"+parseFloat(document.form2.maximo.value));
				}
			}
			function atrasc()
			{
				if(document.form2.ncomp.value>1)
 				{
					document.form2.oculto.value=1;
					document.form2.ncomp.value=document.form2.ncomp.value-1;
					document.form2.idcomp.value=document.form2.idcomp.value-1;
					document.form2.action="serv-recaudover.php";
					document.form2.submit();
 				}
			}
			function validar2()
			{
				document.form2.oculto.value=1;
				document.form2.ncomp.value=document.form2.idcomp.value;
				document.form2.action="serv-recaudover.php";
				document.form2.submit(); 
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
  				<td colspan="3" class="cinta"><img src="imagenes/add.png" title="Nuevo" onClick="location.href='serv-recaudo.php'" class="mgbt"/><img src="imagenes/guardad.png"  class="mgbt1"/><img src="imagenes/busca.png" title="Buscar" onClick="location.href='serv-buscarecaudo.php'" class="mgbt"/><img src="imagenes/nv.png" title="Nueva ventana"  onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="mgbt"/><img src="imagenes/print.png" title="Imprimir" onClick="pdf()"/></td>
			</tr>		  
		</table>
		<form name="form2" method="post" action=""> 
			<?php
                $vigusu=vigencia_usuarios($_SESSION[cedulausu]);
                $vigencia=$vigusu;
                //$_POST[tiporec]=4;
                $sqlr="select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
                $res=mysql_query($sqlr,$linkbd);
                while ($row =mysql_fetch_row($res)){$_POST[cuentacaja]=$row[0];}
                $_POST[tipovista]=1;	
                //*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
                if(!$_POST[oculto])
                {   
                    $fec=date("d/m/Y");
                    $_POST[vigencia]=$vigencia;
                    $sqlr="select valor_inicial from dominios where nombre_dominio='CUENTA_CAJA'";
                    $res=mysql_query($sqlr,$linkbd);
                    while ($row =mysql_fetch_row($res)){$_POST[cuentacaja]=$row[0];}	
                    $sqlr="select max(id_recibos) from servreciboscaja ";
                    $res=mysql_query($sqlr,$linkbd);
                    $consec=0;
                    while($r=mysql_fetch_row($res)){$_POST[maximo]=$r[0];}
                    $_POST[idcomp]=$_GET[idr];
                    $_POST[ncomp]=$_POST[idcomp]; 
                }
                $sqlr="select * from servreciboscaja where id_recibos=$_POST[idcomp]";
                $res=mysql_query($sqlr,$linkbd);
                $consec=0;
                while($r=mysql_fetch_row($res))
                {
                    $_POST[idrecaudo]=$r[4];	 
                    $_POST[fecha]=$r[2];
                    $_POST[modorec]=$r[5];
                    $_POST[banco]=$r[7];	   
                    $_POST[estado]=$r[9];
                    $_POST[tiporec]=$r[10];
                    if($_POST[estado]=='S'){$_POST[estadoc]="ACTIVO";}
                    else {$_POST[estadoc]="ANULADO";}
                }
            ?>
 			<input name="encontro" type="hidden" value="<?php echo $_POST[encontro]?>" >
            <input name="cobrorecibo" type="hidden" value="<?php echo $_POST[cobrorecibo]?>" >
            <input name="vcobrorecibo" type="hidden" value="<?php echo $_POST[vcobrorecibo]?>" >
            <input name="tcobrorecibo" type="hidden" value="<?php echo $_POST[tcobrorecibo]?>" > 
            <input name="codcatastral" type="hidden" value="<?php echo $_POST[codcatastral]?>" >
			<?php 
 				//if($_POST[oculto])
 				{
					switch($_POST[tiporec]) 
  	 				{
	  					case 4:
							$sqlr="select * from servfacturas where id_factura='$_POST[idrecaudo]' and 4='$_POST[tiporec]'";
							$_POST[encontro]="";
							$res=mysql_query($sqlr,$linkbd);
							while ($row =mysql_fetch_row($res)) 
							{
								$nliqui=$row[0];
								$tercero=$row[0];
							}
							$sqlr="select servliquidaciones_det.servicio, servliquidaciones_det.valorliquidacion, servliquidaciones_det.estrato, servliquidaciones.saldo, servliquidaciones.codusuario, servliquidaciones.tercero, servliquidaciones.id_liquidacion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$_POST[idrecaudo] and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion ";
							$res=mysql_query($sqlr,$linkbd);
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
								if ($_POST[ntercero]=='')
								{
									$sqlr2="select *from tesopredios where cedulacatastral='".$row[1]."' ";
									$resc=mysql_query($sqlr2,$linkbd);
									$rowc =mysql_fetch_row($resc);
									$_POST[ntercero]=$rowc[6];
								}	
								$_POST[encontro]=1;
							}
							break;
	  					case 5:
	  						$sqlr="select * from  servfacturas where id_factura=$_POST[idrecaudo]  and 5=$_POST[tiporec]";
  	 						$_POST[encontro]="";
	  						$res=mysql_query($sqlr,$linkbd);
							while ($row =mysql_fetch_row($res)) 
	 						{
	      						$nliqui=$row[0];
		  						$tercero=$row[0];
							}
							$sqlr="select servliquidaciones_det.servicio, servliquidaciones_det.valorliquidacion, servliquidaciones_det.estrato, servliquidaciones.saldo, servliquidaciones.codusuario, servliquidaciones.tercero, servliquidaciones.id_liquidacion from servliquidaciones, servliquidaciones_det where servliquidaciones.factura=$_POST[idrecaudo] and servliquidaciones.id_liquidacion=servliquidaciones_det.id_liquidacion ";
							$res=mysql_query($sqlr,$linkbd);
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
								$_POST[encontro]=1;
							}
	  						break;
					}
 				}
			?>
    		<table class="inicio" align="center" >
      			<tr >
        			<td class="titulos" colspan="7">Recibo de Caja</td>
       				<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
      			</tr>
      			<tr>
                	<input type="hidden" name="codigousuario" value="<?php echo $_POST[codigousuario]?>"/>
                    <input type="hidden" name="liquidacion" value="<?php echo $_POST[liquidacion]?>"/>
                    <input type="hidden" name="intereses" value="<?php echo $_POST[intereses]?>"/>
                   	<input type="hidden" name="tipovista" value="<?php echo $_POST[tipovista]?>"/>
               		<input type="hidden" name="cuentacaja" value="<?php echo $_POST[cuentacaja]?>"/>
                	<input type="hidden" name="ncomp" value="<?php echo $_POST[ncomp]?>"/>
                	<input type="hidden" value="a" name="atras"/>
                 	<input type="hidden" value="s" name="siguiente"/>
                 	<input type="hidden" value="<?php echo $_POST[maximo]?>" name="maximo"/>
        			<td class="saludo1" style='width:3cm'>No Recibo:</td>
        			<td style='width:12.5%'><img src="imagenes/back.png" onClick="atrasc()" class="icobut" title="Anterior"/>&nbsp;<input type="text" name="idcomp" value="<?php echo $_POST[idcomp]?>" onBlur="validar2()" style='width:55%'/>&nbsp;<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut"></td>
	  				<td class="saludo1" style='width:3cm'>Fecha:</td>
        			<td style='width:10%'><input type="date" name="fecha" value="<?php echo $_POST[fecha]?>" style='width:100%' readonly/></td>
         			<td class="saludo1" style='width:3cm'>Vigencia:</td>
                    <td style='width:25%'>
                        <input type="text" id="vigencia" name="vigencia" value="<?php echo $_POST[vigencia]?>" readonly/>&nbsp;<input type="text" name="estadoc" value="<?php echo $_POST[estadoc]?>" readonly/>   
                        <input type="hidden" name="estado" value="<?php echo $_POST[estado]?>"/>    
                    </td>	
                    <td rowspan="5" ></td>
        		</tr>
      			<tr>
                    <td class="saludo1"> Recaudo:</td>
                    <td> 
                        <select name="tiporec" id="tiporec" style='width:100%'>
                            <?php
                                if($_POST[tiporec]=='4'){echo" <option value='4' SELECTED>Factura Servicios</option> ";}
                                elseif($_POST[tiporec]=='5'){echo"<option value='5' SELECTED>Abono Factura Servicios</option>";}
                            ?>        
                        </select>
                    </td>
                    <td class="saludo1">No Factura:</td>
                    <td><input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST[idrecaudo]?>" style='width:100%' readonly/></td>
                    <td class="saludo1">Valor:</td>
                    <td><input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo $_POST[valorecaudo]?>" readonly/></td>
                </tr>
                <tr>
                    <td class="saludo1">Recaudado en:</td>
                    <td > 
                        <select name="modorec" id="modorec" style='width:100%'>
                            <?php
                                if($_POST[modorec]=='caja'){echo "<option value='caja' SELECTED>Caja</option>";}
                                elseif($_POST[modorec]=='banco'){echo "<option value='banco' SELECTED>Banco</option>";}
                            ?>
                        </select>
                    </td>
                    <?php
                        if ($_POST[modorec]=='banco')
                        {
                            echo"
                            <td colspan='2'>
                                <select id='banco' name='banco' style='width:100%'>";
                            $sqlr="SELECT T1.estado,T1.cuenta,T1.ncuentaban,T1.tipo,T2.razonsocial,T1.tercero FROM tesobancosctas T1, terceros T2 WHERE T1.tercero=T2.cedulanit AND T1.estado='S' ";
                            $res=mysql_query($sqlr,$linkbd);
                            while ($row =mysql_fetch_row($res)) 
                            {
                                if($row[1]==$_POST[banco])
                                {
                                    echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3]</option>";
                                    $_POST[nbanco]=$row[4];
                                    $_POST[ter]=$row[5];
                                    $_POST[cb]=$row[2];
                                }
                            }	 	
                            echo"
                                </select>
                                <input type='hidden' name='cb' value='$_POST[cb]'/>
                                <input type='hidden' id='ter' name='ter' value='$_POST[ter]'/> 	
                            </td>
                            <td colspan='2'><input type='text' id='nbanco' name='nbanco' value='$_POST[nbanco]' style='width:100%' readonly></td>";
                        }
                    ?> 
                </tr>
                <tr>
                    <td class="saludo1">Concepto:</td>
                    <td colspan="5"><input type="text" name="concepto" value="<?php echo $_POST[concepto] ?>" style='width:100%' readonly/></td>
                </tr>
                <tr>
                    <td  class="saludo1">Documento: </td>
                    <td ><input type="text" name="tercero" value="<?php echo $_POST[tercero]?>" style='width:100%' readonly/></td>
                    <td class="saludo1">Contribuyente:</td>
                    <td colspan="3">
                        <input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST[ntercero]?>" style='width:100%' readonly/>
                        <input type="hidden" id="cb" name="cb" value="<?php echo $_POST[cb]?>"/>
                        <input type="hidden" id="ct" name="ct" value="<?php echo $_POST[ct]?>"/>
                    </td>
                    <input type="hidden" name="oculto" value="1"/>
                    <input type="hidden" name="trec" value="<?php echo $_POST[trec]?>"/>
                    <input type="hidden" name="agregadet" value="0"/>
                </tr>
            </table>
     		<div class="subpantallac7">
      			<?php 
 					switch($_POST[tiporec]) 
  	 				{
	    				case 4: ///*****************otros recaudos *******************
	  	 					$_POST[trec]='Factura Servicios';	 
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
							$_POST[dtotales]= array(); 		 
		 					$sqlr="select * from servreciboscaja_det where id_recibos=$_POST[idcomp] order by ingreso";
		  					$res=mysql_query($sqlr,$linkbd);
		 					while ($row =mysql_fetch_row($res)) 
							{
								$_POST[dcoding][]=$row[2];	
								$_POST[dncoding][]=buscar_servicio($row[2]);			 		
								$_POST[dcargofijos][]=$row[3];	
								$_POST[dtarifas][]=$row[4];	
								$_POST[dsubsidios][]=$row[5];	
								$_POST[ddescuentos][]=$row[6];							
								$_POST[dcontribuciones][]=$row[7];	
								$_POST[dsaldos][]=$row[8];	
								$_POST[dvalores][]=$row[10];	
								$_POST[dtotales][]=$row[11];	
								$_POST[dinteres][]=$row[9];	
							}
							break;
						case 5: ///*****************otros recaudos *******************
	  	 					$_POST[trec]='Abono Factura Servicios';	 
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
							$_POST[dtotales]= array(); 		 
		 					$sqlr="select * from servreciboscaja_det where id_recibos=$_POST[idcomp] order by ingreso";
		  					$res=mysql_query($sqlr,$linkbd);
		  					while ($row =mysql_fetch_row($res)) 
							{
								$_POST[dcoding][]=$row[2];	
								$_POST[dncoding][]=buscar_servicio($row[2]);			 		
								$_POST[dcargofijos][]=$row[3];	
								$_POST[dtarifas][]=$row[4];	
								$_POST[dsubsidios][]=$row[5];	
								$_POST[ddescuentos][]=$row[6];							
								$_POST[dcontribuciones][]=$row[7];	
								$_POST[dsaldos][]=$row[8];	
								$_POST[dvalores][]=$row[10];	
								$_POST[dtotales][]=$row[11];	
								$_POST[dinteres][]=$row[9];	
							}
							break;	
   					}
 				?>
	   			<table class="inicio">
                    <tr><td colspan="11" class="titulos">Detalle Factura</td></tr>                  
                    <tr>
                        <td class="titulos2">Codigo</td>
                        <td class="titulos2">Servicio</td>
                        <td class="titulos2">Cargo Fijo</td>
                        <td class="titulos2">Tarifa</td>
                        <td class="titulos2">Subsidio</td>
                        <td class="titulos2">Descuento</td>
                        <td class="titulos2">Contribucion</td>
                        <td class="titulos2">Saldo Anterior</td>
                        <td class="titulos2">Valor</td>
                        <td class="titulos2">Intereses</td>
                        <td class="titulos2">Total</td>
                    </tr>
		  			<?php
		  				$_POST[totalc]=0;
						$iter1="zebra1";
						$iter2="zebra2";
						$tam=count($_POST[dcoding]);
						$valorint=round($_POST[intereses]/$tam,2);
						for ($x=0;$x<count($_POST[dcoding]);$x++)
		 				{		 
		 					echo "
							<tr class='$iter1'>
								<input type='hidden' name='dcoding[]' value='".$_POST[dcoding][$x]."'/>
								<input type='hidden' name='dncoding[]' value='".$_POST[dncoding][$x]."'/>
								<input type='hidden' name='dcargofijos[]' value='".$_POST[dcargofijos][$x]."'/>
								<input type='hidden' name='dtarifas[]' value='".$_POST[dtarifas][$x]."'/>
								<input type='hidden' name='dsubsidios[]' value='".$_POST[dsubsidios][$x]."'/>
								<input type='hidden' name='ddescuentos[]' value='".$_POST[ddescuentos][$x]."'/>
								<input type='hidden' name='dcontribuciones[]' value='".$_POST[dcontribuciones][$x]."'/>
								<input type='hidden' name='dsaldos[]' value='".$_POST[dsaldos][$x]."'/>
								<input type='hidden' name='dvalores[]' value='".$_POST[dvalores][$x]."'/>
								<input type='hidden' name='dinteres[]' value='".$_POST[dinteres][$x]."'/>
								<input type='hidden' name='dtotales[]' value='".$_POST[dtotales][$x]."'/>
								<td>".$_POST[dcoding][$x]."</td>
								<td>".$_POST[dncoding][$x]."</td>
								<td style='text-align:right;'>$".number_format($_POST[dcargofijos][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dtarifas][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dsubsidios][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[ddescuentos][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dcontribuciones][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dsaldos][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dvalores][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dinteres][$x],2,',','.')."</td>
								<td style='text-align:right;'>$".number_format($_POST[dtotales][$x],2,',','.')."</td>
							</tr>";
		 					$_POST[totalc]=$_POST[totalc]+$_POST[dtotales][$x];
		 					$_POST[totalcf]=number_format($_POST[totalc],2);
		 					$aux=$iter1;
		 					$iter1=$iter2;
		 					$iter2=$aux;
		 				}
 						$resultado = convertir($_POST[totalc],"PESOS");
						$_POST[letras]=$resultado." PESOS M/CTE";
						echo "
							
							<input type='hidden' name='totalcf' value='$_POST[totalcf]'/>
							<input type='hidden' name='totalc' value='$_POST[totalc]'/>
							<input type='hidden' name='letras' value='$_POST[letras]'/>
							<script>document.getElementById('valorecaudo').value=$_POST[totalc];</script>
							<tr class='$iter1'>
								<td colspan='10' style='text-align:right;'>Total:</td>
								<td style='text-align:right;'>$".number_format($_POST[totalc],2,',','.')."</td>
							</tr>
							<tr class='titulos2'>
								<td>Son:</td>
								<td colspan='10'>$_POST[letras]</td>
							</tr>";
		?> 
	   </table></div>
	  <?php
if($_POST[oculto]=='2')
{
	$linkbd=conectar_bd();
	ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fecha);
	$fechaf=$fecha[3]."-".$fecha[2]."-".$fecha[1];
	$bloq=bloqueos($_SESSION[cedulausu],$_POST[fecha]);	
	if($bloq>=1)
	{
	//************VALIDAR SI YA FUE GUARDADO ************************
	switch($_POST[tiporec]) 
  	 {
	  case 4: //**************OTROS RECAUDOS
	$fechaf=$_POST[fecha];
	//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
//***busca el consecutivo del comprobante contable
	$concecc=0;
	$sqlr="delete from pptocomprobante_cab where tipo_comp=16 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);
	$sqlr="delete from pptocomprobante_det where tipo_comp=16 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);
	$sqlr="delete from comprobante_cab where tipo_comp=5 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);
	$sqlr="delete from comprobante_det where tipo_comp=5 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);	
	
	
		   if ($_POST[estado]=='N')
		   $estado=0;
		   else
		   $estado=1;
$sqlr="insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($_POST[idcomp],5,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'$estado')";
	mysql_query($sqlr,$linkbd);	
	   // echo "$sqlr <br>";	 	
	 $sqlr="insert into  pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values($_POST[idcomp],16,'$fechaf','RECIBO DE CAJA',$_POST[vigencia],0,0,0,'$estado')";
	 mysql_query($sqlr,$linkbd);			   
	 // $consec=$concecc;
//***cabecera comprobante
 echo "<table class='saludo1'><tr><td class='saludo1'><center>Se ha almacenado el Recibo de Caja con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
	//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
	for($x=0;$x<count($_POST[dcoding]);$x++)
	 {
		 //***** BUSQUEDA INGRESO ********
		$sqlri="Select * from servservicios where codigo='".$_POST[dcoding][$x]."' ";
	 	$resi=mysql_query($sqlri,$linkbd);
		//	echo "$sqlri <br>";	    
		while($rowi=mysql_fetch_row($resi))
		 {
		
	    //**** busqueda cuenta presupuestal*****
		//busqueda concepto contable ///SERVICIO *****************
		 $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='10' AND codigo='$rowi[2]' and tipo='SP'";
	 	 $resc=mysql_query($sqlrc,$linkbd);	  
		// 		echo "concc: $sqlrc - $_POST[cobrorecibo]<br>";	      
		while($rowc=mysql_fetch_row($resc))
		 {

			  $columna= $rowc[6];	
			  $cuentacont=$rowc[4];			 
			if($columna=='S')
			  {				 
				$valorcred=$_POST[dvalores][$x];
				$valordeb=0;
				//	echo "cuenta: $rowc[4] - $columna <br>";	      
				if($rowc[3]=='N')
			    {
			   //*****inserta del concepto contable  
			   //***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
			 $sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('".$rowi[3]."','','RECIBO CAJA ',".$valorcred.",0,1,'$_POST[vigencia]',16,'$_POST[idcomp]')";
	 	  mysql_query($sqlr,$linkbd); 
			
			$vi=$_POST[dvalores][$x];
		
			//************ FIN MODIFICACION PPTAL
			
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacont."','".$_POST[tercero]."','".$rowc[5]."','Ingreso ".strtoupper($_POST[dncoding][$x])."','',0,".$vi.",'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo $sqlr."<br>";						
					//***cuenta caja o banco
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
			   //$valordeb=$_POST[dvalores][$x]*($porce/100);
				//$valorcred=0;
				//echo "bc:$_POST[modorec] - $cuentacb";
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacb."','".$_POST[tercero]."','".$rowc[5]."','Ingreso ".strtoupper($_POST[dncoding][$x])."','',$vi,0,'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo "Conc: $sqlr <br>";					
				}
			  }
		   }	
		  //*****intereses ************* 
		   //busqueda concepto contable ///SERVICIO *****************
		   if($_POST[dinteres][$x]>0)
		   {
		 $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='10' AND codigo=".$rowi[7]." and tipo='SP'";
	 	 $resc=mysql_query($sqlrc,$linkbd);	  
		// 		echo "concc: $sqlrc - $_POST[cobrorecibo]<br>";	      
		while($rowc=mysql_fetch_row($resc))
		 {

			  $columna= $rowc[6];	
			  $cuentacont=$rowc[4];			 
			if($columna=='N')
			  {				 
				$valorcred=$_POST[dvalores][$x];
				$valordeb=0;
				//	echo "cuenta: $rowc[4] - $columna <br>";	      
				if($rowc[3]=='N')
			    {
			   //*****inserta del concepto contable  
			   //***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
			 $sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('".$rowi[3]."','','RECIBO CAJA ',".$valorcred.",0,1,'$_POST[vigencia]',16,'$_POST[idcomp]')";
	 	  mysql_query($sqlr,$linkbd); 
			
			$vi=$_POST[dinteres][$x];
		
			//************ FIN MODIFICACION PPTAL
			
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacont."','".$_POST[tercero]."','".$rowc[5]."','Ingreso INTERESES ".strtoupper($_POST[dncoding][$x])."','',0,".$vi.",'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo $sqlr."<br>";						
					//***cuenta caja o banco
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
			   //$valordeb=$_POST[dvalores][$x]*($porce/100);
				//$valorcred=0;
				//echo "bc:$_POST[modorec] - $cuentacb";
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacb."','".$_POST[tercero]."','".$rowc[5]."','Ingreso INTERESES ".strtoupper($_POST[dncoding][$x])."','',$vi,0,'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo "Conc: $sqlr <br>";					
				}
			  }
		   }	
		  }
		//********fin intereses		   
		}
	}
	break;
	
	case 5: //**************OTROS RECAUDOS
	$fechaf=$_POST[fecha];
	//*********************CREACION DEL COMPROBANTE CONTABLE ***************************
//***busca el consecutivo del comprobante contable
	$concecc=0;
	$sqlr="delete from pptocomprobante_cab where tipo_comp=16 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);
	$sqlr="delete from pptocomprobante_det where tipo_comp=16 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);
	$sqlr="delete from comprobante_cab where tipo_comp=5 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);
	$sqlr="delete from comprobante_det where tipo_comp=5 and numerotipo='$_POST[idcomp]' ";
	mysql_query($sqlr,$linkbd);	
		   if ($_POST[estado]=='N')
		   $estado=0;
		   else
		   $estado=1;
$sqlr="insert into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($_POST[idcomp],5,'$fechaf','$_POST[concepto]',0,$_POST[totalc],$_POST[totalc],0,'$estado')";
	mysql_query($sqlr,$linkbd);	
	   // echo "$sqlr <br>";	 	
	 $sqlr="insert into  pptocomprobante_cab (numerotipo,tipo_comp,fecha,concepto,vigencia,total_debito,total_credito,diferencia,estado) values($_POST[idcomp],16,'$fechaf','RECIBO DE CAJA',$_POST[vigencia],0,0,0,'$estado')";
	 mysql_query($sqlr,$linkbd);	   
	 	//echo "$sqlr <br>";	 
	 // $consec=$concecc;
//***cabecera comprobante
 echo "<table class='saludo1'><tr><td class='saludo1'><center>Se ha almacenado el Recibo de Caja con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
	//******************* DETALLE DEL COMPROBANTE CONTABLE *********************
	for($x=0;$x<count($_POST[dcoding]);$x++)
	 {
		 //***** BUSQUEDA INGRESO ********
		$sqlri="Select * from servservicios where codigo='".$_POST[dcoding][$x]."' ";
	 	$resi=mysql_query($sqlri,$linkbd);
		//	echo "$sqlri <br>";	    
		while($rowi=mysql_fetch_row($resi))
		 {
		
	    //**** busqueda cuenta presupuestal*****
		//busqueda concepto contable
		 $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='10' AND codigo=".$rowi[2]." and tipo='SP'";
	 	 $resc=mysql_query($sqlrc,$linkbd);	  
		 	//	echo "concc: $sqlrc - $_POST[cobrorecibo]<br>";	      
		while($rowc=mysql_fetch_row($resc))
		 {

			  $columna= $rowc[6];	
			  $cuentacont=$rowc[4];			 
			if($columna=='S')
			  {				 
				$valorcred=$_POST[dtotales][$x];
				$valordeb=0;
				//	echo "cuenta: $rowc[4] - $columna <br>";	      
				if($rowc[3]=='N')
			    {
				$vi=$_POST[dtotales][$x];
			   //*****inserta del concepto contable  
			   //***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
			 $sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('".$rowi[3]."','','RECIBO CAJA ',".$vi	.",0,1,'$_POST[vigencia]',16,'$_POST[idcomp]')";
	 	  mysql_query($sqlr,$linkbd); 
			
			
		
			//************ FIN MODIFICACION PPTAL
			
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacont."','".$_POST[tercero]."','".$rowc[5]."','Ingreso ".strtoupper($_POST[dncoding][$x])."','',0,".$vi.",'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo $sqlr."<br>";						
					//***cuenta caja o banco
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
			   //$valordeb=$_POST[dvalores][$x]*($porce/100);
				//$valorcred=0;
				//echo "bc:$_POST[modorec] - $cuentacb";
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacb."','".$_POST[tercero]."','".$rowc[5]."','Ingreso ".strtoupper($_POST[dncoding][$x])."','',$vi,0,'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo "Conc: $sqlr <br>";					
				}
			  }
		   }	
		    //*****intereses ************* 
		   //busqueda concepto contable ///SERVICIO *****************
		   if($_POST[dinteres][$x]>0)
		   {
		 $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='10' AND codigo=".$rowi[7]." and tipo='SP'";
	 	 $resc=mysql_query($sqlrc,$linkbd);	  
		// 		echo "concc: $sqlrc - $_POST[cobrorecibo]<br>";	      
		while($rowc=mysql_fetch_row($resc))
		 {

			  $columna= $rowc[6];	
			  $cuentacont=$rowc[4];			 
			if($columna=='N')
			  {				 
				$vi=$_POST[dinteres][$x];
				$valordeb=0;
				//	echo "cuenta: $rowc[4] - $columna <br>";	      
				if($rowc[3]=='N')
			    {
			   //*****inserta del concepto contable  
			   //***********MODIFICAR CUENTA PPTAL DE INGRESO AGREGARLE EL RECAUDO *********
			 $sqlr="insert into  pptocomprobante_det (cuenta,tercero,detalle,valdebito,valcredito,estado,vigencia,tipo_comp,numerotipo) values('".$rowi[3]."','','RECIBO CAJA ',".$vi.",0,1,'$_POST[vigencia]',16,'$_POST[idcomp]')";
	 	  mysql_query($sqlr,$linkbd); 
			
			$vi=$_POST[dinteres][$x];
		
			//************ FIN MODIFICACION PPTAL
			
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacont."','".$_POST[tercero]."','".$rowc[5]."','Ingreso INTERESES ".strtoupper($_POST[dncoding][$x])."','',0,".$vi.",'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo $sqlr."<br>";						
					//***cuenta caja o banco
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
			   //$valordeb=$_POST[dvalores][$x]*($porce/100);
				//$valorcred=0;
				//echo "bc:$_POST[modorec] - $cuentacb";
				$sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('5 $_POST[idcomp]','".$cuentacb."','".$_POST[tercero]."','".$rowc[5]."','Ingreso INTERESES ".strtoupper($_POST[dncoding][$x])."','',$vi,0,'1','".$_POST[vigencia]."')";
				mysql_query($sqlr,$linkbd);
				//echo "Conc: $sqlr <br>";					
				}
			  }
		   }	
		  }
		//********fin intereses	
		   		   
		}
		
	}	 
	break;
	//************ insercion de cabecera recaudos ************
 
	//************ insercion de cabecera recaudos ************
    } //fin de la verificacion
	 
	 
	   //********************* INDUSTRIA Y COMERCIO
	} //*****fin del switch	
	else
	 {
	  echo "<table ><tr><td class='saludo1'><center>No tiene permisos para modificar este documento <img src='imagenes/alert.png'></center></td></tr></table>";
	 }	
  //****fin if bloqueo  
  }//**fin del oculto 
?>	
</form>
 </td></tr>
</table>
</body>
</html>