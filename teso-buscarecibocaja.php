<?php //V 1000 12/12/16 ?> 
<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd=conectar_v7();	
	$linkbd -> set_charset("utf8");		
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
   	 	<link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css" rel="stylesheet" type="text/css"/>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
   		<script type="text/javascript" src="css/programas.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script>
			function verUltimaPos(idcta, filas, filtro1, filtro2, filtro3, filtro4)
			{
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag<=0)||(numpag=="")){numpag=0;}
				if((limreg==0)||(limreg=="")){limreg=10;}
				numpag++;
				location.href="teso-recibocajaver.php?idrecibo="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro1="+filtro1+"&filtro2="+filtro2+"&filtro3="+filtro3+"&filtro4="+filtro4;
			}
        	function eliminar(idr)
			{
  				if (confirm("Esta Seguro de Eliminar el Recibo de Caja"))
				{
					document.form2.oculto.value=2;
					document.form2.var1.value=idr;
					document.form2.submit();
            	}
       		}
			function crearexcel()
			{
				document.form2.action="teso-recibodecajaexcel.php";
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
			function archivocsv()
			{
				document.form2.action= "archivos/<?php echo $_SESSION['usuario'];?>-reporterecibos.csv";
				document.form2.target="_BLANK";
				document.form2.submit(); 
				document.form2.action="";
				document.form2.target="";
			}
			function buscarbotonfiltro()
            {
                if((document.form2.fecha.value != "" && document.form2.fecha2.value == "") || (document.form2.fecha.value == "" && document.form2.fecha2.value != "")){
                    alert("Falta digitar fecha");
                }else{
                    document.getElementById('numpos').value=0;
                    document.getElementById('nummul').value=0;
                    document.form2.submit();
                }
                
            }
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
  				<td colspan="3" class="cinta">
					<a onClick="location.href='teso-recibocaja.php'" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a class="mgbt"><img src="imagenes/buscad.png"/></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="<?php echo paginasnuevas("teso");?>" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"/></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a onclick="crearexcel()" class="mgbt"><img src="imagenes/excel.png" title="Excel"/></a>
					<a class="mgbt"><img src="imagenes/csv.png" style="width:29px;height:25px;" title="csv" onClick="archivocsv();"/></a>
				</td>
			</tr>	
  		</table>

        <?php
		if($_GET['numpag']!="")
		{
			$oculto=$_POST['oculto'];
			if($oculto!=2)
			{
				$_POST['numres']=$_GET['limreg'];
				$_POST['numpos']=$_GET['limreg']*($_GET['numpag']-1);
				$_POST['nummul']=$_GET['numpag']-1;
			}
		}
		else
		{
			if($_POST['nummul']=="")
			{
				$_POST['numres']=10;
				$_POST['numpos']=0;
				$_POST['nummul']=0;
			}
		}
		?>
 		<form name="form2" method="post" action="teso-buscarecibocaja.php">
		 	<?php 

				if($_POST['bandera'] == "")
				{
					if(isset($_GET['filtro1']))
					{
						$_POST['nombre'] = $_GET['filtro1'];
					}
						
					if(isset($_GET['filtro2']))
					{
						$_POST['fecha'] = $_GET['filtro2'];
					}
						
					if(isset($_GET['filtro3']))
					{  
						$_POST['fecha2'] = $_GET['filtro3'];
					}

					if(isset($_GET['filtro4']))
					{
						$_POST['tiporec']=$_GET['filtro4'];
					}

					$_POST['bandera'] = 1;
					echo "<script>document.form2.bandera.value = 1; 
					document.form2.submit();</script>";
				}

				$fech1=split("/",$_POST['fecha']);
				$fech2=split("/",$_POST['fecha2']);
				$f1=$fech1[2]."-".$fech1[1]."-".$fech1[0];
				$f2=$fech2[2]."-".$fech2[1]."-".$fech2[0];

				$scrtop=$_GET['scrtop'];
				if($scrtop=="") $scrtop=0;
				echo"<script>
					window.onload=function(){
						$('#divdet').scrollTop(".$scrtop.")
					}
				</script>";
				$gidcta=$_GET['idcta'];

			?>   

			<input type="hidden" name="bandera" id="bandera" value="1"/>
    		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			
			<table  class="inicio" align="center" >
      			<tr>
        			<td class="titulos" colspan="13">:. Buscar Recibos de Caja</td>
        			<td class="cerrar" style="width:2cm;"><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
              	</tr>
              	<tr>
				  	<td style="width:3.5cm" class="saludo1">N&uacute;mero recibo: </td>
    				<td style="width:20%"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre'];?>" style="width:95%;height:30px;"/></td>
					<td class="saludo1" style="width:2.5cm;">Fecha inicial:</td>
       				<td style="width:10%;"><input name="fecha"  type="text" value="<?php echo $_POST['fecha']?>" maxlength="10" onchange="" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/></td>
       				<td class="saludo1" style="width:2.5cm;">Fecha final:</td>
       				<td style="width:10%;"><input name="fecha2" type="text" value="<?php echo $_POST['fecha2']?>" maxlength="10" onchange="" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut"/></td>
                 	
                    <td class="saludo1" style="width:2.5cm;height:1cm;">Tipo Recaudo:</td>
                    <td >
						<select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()" style="width:95%;height:30px;">
							<option value=""> Seleccione ...</option>
							<option value="1" <?php if($_POST['tiporec']=='1') echo "SELECTED"; ?>>Predial</option>
							<option value="2" <?php if($_POST['tiporec']=='2') echo "SELECTED"; ?>>Industria y Comercio</option>
							<option value="3" <?php if($_POST['tiporec']=='3') echo "SELECTED"; ?>>Otros Recaudos</option>
						</select>
					</td>
					<td style=" padding-bottom:0px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
				</tr>
    		</table> 

			<input type="hidden" name="oculto" id="oculto"  value="1" />
            <input type="hidden" name="var1" id="var1" value=<?php echo $_POST['var1'];?> />  
    		<input type="hidden" name="fecham1" id="fecham1" value="<?php echo $_POST['fecham1']; ?>"/>
    		<input type="hidden" name="fecham2" id="fecham2" value="<?php echo $_POST['fecham2']; ?>"/>
			
			<div class="subpantallac5" style="height:64.5%; width:99.6%; overflow-x:hidden;" id="divdet">
				<?php
					$vigusu=vigencia_usuarios($_SESSION['cedulausu']);
					
					$_POST['fecham1']=$f1;
					$_POST['fecham2']=$f2;

                    if($_POST['oculto']==2)
                    {
						$sqlr="SELECT * FROM tesoreciboscaja WHERE id_recibos=$_POST[var1]";
                        $resp = mysqli_query($linkbd,$sqlr);
                        $row=mysqli_fetch_row($resp);
                        //********Comprobante contable en 000000000000
                        $sqlr="UPDATE comprobante_cab SET total_debito=0,total_credito=0,estado='0' WHERE tipo_comp='5' AND numerotipo=$row[0]";
                        mysqli_query($linkbd,$sqlr);
                        $sqlr="UPDATE comprobante_det SET valdebito=0,valcredito=0 WHERE id_comp='5 $row[0]'";
                        mysqli_query($linkbd,$sqlr);
                        $sqlr="UPDATE pptocomprobante_cab SET estado='0' WHERE tipo_comp='16' AND numerotipo=$row[0]";
                        mysqli_query($linkbd,$sqlr);
                        //********PREDIAL O RECAUDO SE ACTIVA COLOCAR 'S'
                        if($row[10]=='1')
                        {
                            $sqlr="UPDATE tesoliquidapredial SET estado='N' WHERE id_predial=$row[4]";
                            mysqli_query($linkbd,$sqlr);
                            $sqlr="SELECT * FROM tesoliquidapredial WHERE id_predial=$row[4] ";
                            $respr = mysqli_query($linkbd,$sqlr);
                            $rowr=mysqli_fetch_row($respr);
                            $sqlr="SELECT * FROM tesoliquidapredial_det WHERE id_predial=$row[4] ";	   
                            $resprd = mysqli_query($linkbd,$sqlr);
                            while($rowrd=mysqli_fetch_row($resprd))
                            {
                                $sqlr="UPDATE tesoprediosavaluos SET estado='S' WHERE codigocatastral='$rowr[1]' AND ord='$rowr[19]' AND tot='$rowr[20]' AND vigencia=$rowrd[1] ";
                                mysqli_query($linkbd,$sqlr);
                            }
                        }
                        if($row[10]=='2')
                        {
                            $sqlr="update tesoindustria set estado='S' where id_industria=$row[4]";
                            mysqli_query($linkbd,$sqlr);		 
                        }
                        if($row[10]=='3')
                        {
                            $sqlr="update tesorecaudos set estado='S' where id_recaudo=$row[4]";
                            mysqli_query($linkbd,$sqlr);
                        } 
                        //******** RECIBO DE CAJA ANULAR 'N'	 
                        $sqlr="update tesoreciboscaja set estado='N' where id_recibos=$row[0]";
                        mysqli_query($linkbd,$sqlr);
                        $sqlr="select * from pptorecibocajappto where idrecibo=$row[0]";
                        $resp=mysqli_query($linkbd,$sqlr);
                        while($r=mysqli_fetch_row($resp))
						{
                        	$sqlr="update pptocuentaspptoinicial set ingresos=ingresos-$r[3] where cuenta='$r[1]'";
                        	mysqli_query($linkbd,$sqlr);
                    	}	
                   	 	$sqlr="delete from pptorecibocajappto where idrecibo=$row[0]";
                    	$resp=mysqli_query($linkbd,$sqlr); 
					}

                	$oculto=$_POST['oculto'];

                	$crit1 = "";
					$crit2 = "";
					$crit3 = "";

                	if ($_POST['nombre'] != ""){$crit1=" AND id_recibos LIKE '$_POST[nombre]' ";}

					if($_POST['tiporec'] != ""){$crit2=" AND tipo = '$_POST[tiporec]' ";}

					//sacar el consecutivo 
					
					$sqlr="SELECT * FROM tesoreciboscaja WHERE estado<>'' AND tipo_mov != '301' $crit1 $crit2 ORDER BY id_recibos DESC";
					if(isset($_POST['fecha']) && isset($_POST['fecha2'])){
						if(!empty($_POST['fecha']) && !empty($_POST['fecha2'])){
							$sqlr="SELECT * FROM tesoreciboscaja WHERE estado<>'' AND tipo_mov != '301' $crit1 $crit2 AND fecha between '$f1' AND '$f2' ORDER BY id_recibos DESC";
						}
					}

					$resp = mysqli_query($linkbd,$sqlr);
					$ntr = mysqli_num_rows($resp);

					$_POST['numtop']=$ntr;

					$nuncilumnas=ceil($_POST['numtop']/$_POST['numres']);

					$cond2="";

					if ($_POST['numres']!="-1"){
						$cond2="LIMIT $_POST[numpos], $_POST[numres]";
					}

					$sqlr="SELECT * FROM tesoreciboscaja WHERE estado<>'' AND tipo_mov != '301' $crit1 $crit2 ORDER BY id_recibos DESC $cond2";
					if(isset($_POST['fecha']) && isset($_POST['fecha2'])){
						if(!empty($_POST['fecha']) && !empty($_POST['fecha2'])){
							$sqlr="SELECT * FROM tesoreciboscaja WHERE estado<>'' AND tipo_mov != '301' and fecha between '$f1' AND '$f2' $crit1 $crit2 ORDER BY id_recibos DESC $cond2";
						}
					}
					
					$resp = mysqli_query($linkbd,$sqlr);
					$numcontrol=$_POST['nummul']+1;
					if(($nuncilumnas==$numcontrol)||($_POST['numres']=="-1"))
					{
						$imagenforward="<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px' >";
					}
					else
					{
						$imagenforward="<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if(($_POST['numpos']==0)||($_POST['numres']=="-1"))
					{
						$imagenback="<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback="<img src='imagenes/skip_back02.png' style='width:16px'>";
					}
					else
					{
						$imagenback="<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback="<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}
					$con=1;
					echo "
					<table class='inicio' align='center' >
						<tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'"; if ($_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
									<option value='20'"; if ($_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
									<option value='30'"; if ($_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
									<option value='50'"; if ($_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
									<option value='100'"; if ($_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
									<option value='-1'"; if ($_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
								</select>
							</td>
						</tr>
						<tr>
							<td colspan='10' id='RecEnc'>Recibos de caja encontrados: $ntr2</td>
						</tr>
						<tr style='text-align:center;'>
							<td class='titulos2' style='width:5%'>No Recibo</td>
							<td class='titulos2'>Concepto</td>
							<td class='titulos2' style='width:7%'>Fecha</td>
							<td class='titulos2'>Doc. Contribuyente</td>
							<td class='titulos2'>Contribuyente</td>
							<td class='titulos2' style='width:10%'>Valor</td>
							<td class='titulos2'>No Liquid.</td>
							<td class='titulos2' style='width:10%'>Tipo</td>
							<td class='titulos2'>Estado</td>
							<td class='titulos2' width='4%'><center>Ver</td>
						</tr>";	
					$iter='saludo1a';
					$iter2='saludo2';
					$filas=1;
					$tipos=array('Predial','Industria y Comercio','Otros Recaudos');
					$namearch="archivos/".$_SESSION['usuario']."-reporterecibos.csv";
					$Descriptor1 = fopen($namearch,"w+"); 
					fputs($Descriptor1,"RECIBO;CONCEPTO;FECHA;Doc Tercero;TERCERO;VALOR;NO LIQUIDACION;TIPO;ESTADO\r\n");

					if($_POST['fecha'] == '' && $_POST['fecha2'] == '' && $_POST['nombre'] == '')
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Utilice el filtro de busqueda</td>
							</tr>
						</table>";
                        $nuncilumnas = 0;
					}
					elseif(mysqli_num_rows($resp) == 0 || mysqli_num_rows($resp) == '0')
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
							</tr>
						</table>";
					}
					else
					{
						while ($row =mysqli_fetch_row($resp))
						{
							$ntr2 = $ntr;
							
							echo "<script>document.getElementById('RecEnc').innerHTML = 'Recibos de caja encontrados: $ntr2'</script>";

							if($row[10]==1){$sqlrt="select tercero from tesoliquidapredial where tesoliquidapredial.idpredial=$row[4]";}
							if($row[10]==2){$sqlrt="select tercero from tesoindustria where $row[4]=tesoindustria.id_industria";}
							if($row[10]==3){$sqlrt="select tercero from tesorecaudos where tesorecaudos.id_recaudo=$row[4]";}
							$rest=mysqli_query($linkbd,$sqlrt);
							$rowt=mysqli_fetch_row($rest);	 	
							$ntercero=buscatercero($rowt[0]);
							fputs($Descriptor1,"$row[0];$row[11];$row[2];$rowt[0];$ntercero;$row[8];$row[4];".$tipos[$row[10]-1].";$row[9]\r\n");
							if($gidcta!="")
							{
								if($gidcta==$row[0]){$estilo='background-color:yellow';}
								else{$estilo="";}
							}
							else{$estilo="";}	
							$idcta="'$row[0]'";
							$numfil="'$filas'";

							$filtro1 ="'$_POST[nombre]'";
							$filtro2 ="'$_POST[fecha]'";
							$filtro3 ="'$_POST[fecha2]'";
							$filtro4 ="'$_POST[tiporec]'";

							echo"

							<input type='hidden' name='nreciboE[]' value='".$row[0]."'/>
							<input type='hidden' name='conceptoE[]' value='".$row[11]."' />
							<input type='hidden' name='fechaE[]' value='".$row[2]."' />
							<input type='hidden' name='numContribuyenteE[]' value='".$rowt[0]."' />
							<input type='hidden' name='nomContribuyenteE[]' value='$ntercero' />
							<input type='hidden' name='valorE[]' value='".number_format($row[8],2)."' />
							<input type='hidden' name='nliquiE[]' value='".$row[4]."' />
							<input type='hidden' name='tipoE[]' value='".$tipos[$row[10]-1]."' /> 
							
							";
							
							if ($row[9]=='S')
							{
								echo"
								<input type='hidden' name='estadoE[]' value='ACTIVO'>";
							}
							if ($row[9]=='N')
							{
								echo"
								<input type='hidden' name='estadoE[]' value='ANULADO'>";
							}
							if ($row[9]=='P')
							{
								echo"
								<input type='hidden' name='estadoE[]' value='PAGO'>";
							}

							if ($row[9]=='R')
							{
								echo"
								<input type='hidden' name='estadoE[]' value='REVERSADO'>";
							}
							
							echo"

							<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"
						onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2, $filtro3, $filtro4)\" style='text-transform:uppercase; $estilo' >
								<td style='text-align:center;'	>$row[0]</td>
								<td>$row[11]</td>
								<td>$row[2]</td>
								<td>$rowt[0]</td>
								<td>$ntercero</td>
								<td style='text-align:right'>$ ".number_format($row[8],2)."</td>
								<td style='text-align:center'>$row[4]</td>
								<td>&nbsp;".$tipos[$row[10]-1]."</td>";
								if ($row[9]=='S'){echo "<td ><center><img src='imagenes/sema_verdeON.jpg' style='width:18px;'></center></td>";}
								if ($row[9]=='N'){echo "<td ><center><img src='imagenes/sema_rojoON.jpg' style='width:18px;'></center></td>";}
								if ($row[9]=='R'){echo "<td ><center><img src='imagenes/reversado.png' title='Reversado' style='width:18px;'></center></td>";}
								echo"
								<td style='text-align:center;'>
									<a onClick=\"verUltimaPos($idcta, $numfil, $filtro1, $filtro2, $filtro3, $filtro4)\" style='cursor:pointer;'>
										<img src='imagenes/lupa02.png' style='width:18px' title='Ver'>
									</a>
								</td>
							</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
							$filas++;
						}
					}
            		echo"</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
								if($nuncilumnas<=9){$numfin=$nuncilumnas;}
								else{$numfin=9;}
								for($xx = 1; $xx <= $numfin; $xx++)
								{
									if($numcontrol<=9){$numx=$xx;}
									else{$numx=$xx+($numcontrol-9);}
									if($numcontrol==$numx){echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";}
									else {echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";}
								}
								echo"&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
				?>
			</div>
		</form> 
	</body>
</html>