<?php //V 1000 22/02/2021 ?> 
<?php
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd=conectar_v7();	
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	header("Cache-control: private"); // Arregla IE 6
	date_default_timezone_set("America/Bogota");
	$_POST['oculto2']=$_GET['oculto2'];
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
        <title>:: IDEAL 10 - Tesorer&iacute;a</title>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
        <script type="text/javascript" src="css/programas.js"></script>
		<script>
			function verUltimaPos(idcta, filas, filtro){
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag<=0)||(numpag==""))
					numpag=0;
				if((limreg==0)||(limreg==""))
					limreg=10;
				numpag++;
				location.href="teso-editaingresosVentas.php?idr="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function cambioswitch(id,valor)
			{
				if(valor==0)
				{
					if (confirm("Desea activar estado"))
					{
						document.form2.cambioestado.value="1";
					}
					else
					{
						document.form2.nocambioestado.value="1"
					}
				}
				else
				{
					if (confirm("Desea desactivar estado"))
					{
						document.form2.cambioestado.value="0";
					}
					else
					{
						document.form2.nocambioestado.value="0";
					}
				}
				document.form2.idestado.value=id;
				document.form2.submit();
			}
		</script>
        <script src="css/calendario.js"></script>
        <script>
			function anular(actdes,descri)
			{
				if (confirm("Esta seguro desea desactivar: "+descri))
				{
					document.getElementById("ocules").value="2";
					document.getElementById("actdes").value=actdes;
					document.form2.submit();
				}
			}
			function activar(actdes,descri)
			{
				if (confirm("Esta seguro desea activar: "+descri))
				{
				document.getElementById("ocules").value="3";
				document.getElementById("actdes").value=actdes;
				document.form2.submit();
				}
			}

			function crearexcel(){
				document.form2.action="teso-buscaingresosexcel.php";
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}

			function iratras()
			{
				location.href = "teso-menuIngresos.php";
			}
        </script>
		<?php titlepag();?>
        <?php
		$scrtop=$_GET['scrtop'];
		if($scrtop=="") $scrtop=0;
		echo"<script>
			window.onload=function(){
				$('#divdet').scrollTop(".$scrtop.")
			}
		</script>";
		$gidcta=$_GET['idcta'];
		if(isset($_GET['filtro']))
			$_POST['nombre']=$_GET['filtro'];
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
        <table>
            <tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
            <tr><?php menu_desplegable("teso");?></tr>
        	<tr>
  				<td colspan="3" class="cinta">
					<a href="teso-ingresosVentas.php" class="mgbt"><img src="imagenes/add.png" title="Nuevo"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png"/></a>
					<a class="mgbt"><img src="imagenes/buscad.png"/></a>
					<a href="" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a href="#" class="mgbt" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
					<a href="#" onclick="crearexcel()" class="mgbt"><img src="imagenes/excel.png" title="Excel"></a>
					<a onClick="iratras();" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
				</td>
         	</tr>	
		</table>
        <?php
		if($_GET['numpag']!=""){
			$oculto=$_POST['oculto'];
			if($oculto!=2){

				$_POST['numres']=$_GET['limreg'];
				$_POST['numpos']=$_GET['limreg']*($_GET['numpag']-1);
				$_POST['nummul']=$_GET['numpag']-1;
			}
		}
		else{
			if($_POST['nummul']==""){
				$_POST['numres']=10;
				$_POST['numpos']=0;
				$_POST['nummul']=0;
			}
		}
		?>
 		<form name="form2" method="post" action="teso-buscaingresosVentas.php">
         	<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
       		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
         	<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
         	<input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2'];?>">
            <input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'];?>">
         	<input type="hidden" name="cambioestado" id="cambioestado" value="<?php echo $_POST['cambioestado'];?>">
		    <input type="hidden" name="nocambioestado" id="nocambioestado" value="<?php echo $_POST['nocambioestado'];?>">
		    <input type="hidden" name="idestado" id="idestado" value="<?php echo $_POST['idestado'];?>">
         	<?php
				if($_POST['oculto2']=="")
				{
					$_POST['oculto2']="0";
					$_POST['cambioestado']="";
					$_POST['nocambioestado']="";
				}
				//*****************************************************************
				if($_POST['cambioestado']!="")
				{
					$linkbd=conectar_v7();
					if($_POST['cambioestado']=="1")
					{
						$sqlr="UPDATE tesoingresos_ventas SET estado='S' WHERE codigo='".$_POST['idestado']."'";
                     	mysqli_query($linkbd, $sqlr); 
					}
					else 
					{
						$sqlr="UPDATE tesoingresos_ventas SET estado='N' WHERE codigo='".$_POST['idestado']."'";
                     	mysqli_query($linkbd, $sqlr); 
					}
				}
				//*****************************************************************
				if($_POST['nocambioestado']!="")
				{
					if($_POST['nocambioestado']=="1")
					{
						$_POST['lswitch1'][$_POST['idestado']]=1;
					}
					else 
					{
						$_POST['lswitch1'][$_POST['idestado']]=0;
					}
					$_POST['nocambioestado']="";
				}

			?>
            <table  class="inicio" align="center" >
                <tr>
                    <td class="titulos" colspan="2">.: Buscar ingresos venta de bienes y servicios</td>
                    <td style="width:7%" class="cerrar" ><a href="teso-principal.php">Cerrar</a></td>
                </tr>
              	<tr>
                    <td style='width:5cm' class="saludo1">C&oacute;digo o nombre del ingreso:</td>
                    <td>
                    	<input type="text" name="nombre" id="nombre" value="<?php echo $_POST[nombre];?>" style='width:50%'/>
                    	<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
                    </td>
               	</tr>                       
            </table> 
            <div class="subpantallac5" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
                <?php
                    $vigusu=vigencia_usuarios($_SESSION['cedulausu']);
                    $oculto=$_POST['oculto'];
					$linkbd=conectar_v7();
					if($_POST['ocules']=="2")
					{
						$sqla="UPDATE tesoingresos_ventas SET estado='N' WHERE codigo='$_POST[actdes]'";
						mysqli_query($linkbd, $sqla);
						$_POST['ocules']="1";
					}
					if($_POST['ocules']=="3")
					{
						$sqla="UPDATE tesoingresos_ventas SET estado='S' WHERE codigo='$_POST[actdes]'";
						mysqli_query($linkbd, $sqla);
						$_POST['ocules']="1";
					}
                        
                    $crit1="";
                    if ($_POST['nombre']!="")
                        $crit1="AND concat_ws(' ', codigo, nombre) LIKE '%$_POST[nombre]%'";
                    //sacar el consecutivo 
                    $sqlr="SELECT * FROM tesoingresos_ventas WHERE tesoingresos_ventas.estado<>'' ".$crit1." order by tesoingresos_ventas.codigo ";
                    $resp = mysqli_query($linkbd, $sqlr);
                    $ntr = mysqli_num_rows($resp);
					$_POST['numtop']=$ntr;
					$nuncilumnas=ceil($_POST['numtop']/$_POST['numres']);

					$cond2="";
					if ($_POST['numres']!="-1"){ 
						$cond2="LIMIT $_POST[numpos], $_POST[numres]"; 
					}
					$sqlr="SELECT * FROM tesoingresos_ventas where tesoingresos_ventas.estado<>'' ".$crit1." order by tesoingresos_ventas.codigo $cond2";
					$resp = mysqli_query($linkbd, $sqlr);
					$con=1;
					$numcontrol=$_POST['nummul']+1;
					if(($nuncilumnas==$numcontrol)||($_POST['numres']=="-1")){
						$imagenforward="<img src='imagenes/forward02.png' style='width:17px'>";
						$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px' >";
					}
					else{
						$imagenforward="<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if(($_POST['numpos']==0)||($_POST['numres']=="-1")){
						$imagenback="<img src='imagenes/back02.png' style='width:17px'>";
						$imagensback="<img src='imagenes/skip_back02.png' style='width:16px'>";
					}
					else{
						$imagenback="<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
						$imagensback="<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
					}
					$con=1;
                        echo "
                            <table class='inicio' align='center'>
                                <tr>
                                    <td colspan='5' class='titulos'>.: Resultados Busqueda:</td>
									<td class='submenu'>
										<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
											<option value='10'"; if ($_POST['numres']=='10'){echo 'selected';} echo ">10</option>
											<option value='20'"; if ($_POST['numres']=='20'){echo 'selected';} echo ">20</option>
											<option value='30'"; if ($_POST['numres']=='30'){echo 'selected';} echo ">30</option>
											<option value='50'"; if ($_POST['numres']=='50'){echo 'selected';} echo ">50</option>
											<option value='100'"; if ($_POST['numres']=='100'){echo 'selected';} echo ">100</option>
											<option value='-1'"; if ($_POST['numres']=='-1'){echo 'selected';} echo ">Todos</option>
										</select>
									</td>
                                </tr>
                                <tr>
                                    <td colspan='8'>Ingresos encontrados: $ntr</td>
                                </tr>
                                <tr>
                                    <td width='150' class='titulos2'>C&oacute;digo</td>
                                    <td class='titulos2'>Nombre</td>
                                    <td class='titulos2'>Presupuesto</td>
                                    <td class='titulos2'>Concepto</td>
                                    <td class='titulos2' style=\"width:5%; text-align:center;\">Estado</td>
                                    <td class='titulos2' style=\"width:8%; text-align:center;\">Tipo ingreso</td>
                                </tr>";	
							$iter='saludo1a';
							$iter2='saludo2';
							$filas=1;
							while ($row =mysqli_fetch_row($resp)) 
							{
								$sqlr2="SELECT * FROM tesoingresos_ventas_det WHERE tesoingresos_ventas_det.estado='S' AND tesoingresos_ventas_det.codigo='$row[0]' AND tesoingresos_ventas_det.modulo=4 AND tesoingresos_ventas_det.vigencia='$vigusu'";
								$resp2 = mysqli_query($linkbd, $sqlr2);
								$row2 =mysqli_fetch_row($resp2);
								$concep=$row2[2];
								$cp=$row2[6];
								if($row[3]=="S")
								{
									$imgsem="src='imagenes/sema_verdeON.jpg' title='Activo'";
									$coloracti="#0F0";
									$_POST['lswitch1']=1;
								}
								else
								{
									$imgsem="src='imagenes/sema_rojoON.jpg' title='Inactivo'";
									$coloracti="#C00";
									$_POST['lswitch1']=0;
								}
								if($gidcta!="")
								{
									if($gidcta==$row[0]){
										$estilo='background-color:yellow';
									}
									else{
										$estilo="";
									}
								}
								else{
									$estilo="";
								}	
								$idcta="'".$row[0]."'";
								$numfil="'".$filas."'";
								$filtro="'".$_POST['nombre']."'";
								$change="<img src='imagenes/candado.png' style='width: 20px; 20px' />";
								$fondo="";
								if(!($row[0]=='01' || $row[0]=='02' || $row[0]=='03' || $row[0]=='P07' || $row[0]=='P64')){
									$change="<input type='range' name='lswitch1[]' value='".$_POST['lswitch1']."' min ='0' max='1' step ='1' style='background:$coloracti; width:70%' onChange='cambioswitch(\"".$row[0]."\",\"".$_POST['lswitch1']."\")' />";
								}else{
								//$fondo="background-color: red !important; color:white; font-weight: bold";
								}
								echo"<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo' >
	                                <td>$row[0]</td>
	                                <td>$row[1]</td>
	                                <td>$cp</td>
	                                <td>$concep</td>
	                                <td style='text-align:center;$fondo'>
	                                	$change
									</td>";
									if($row[5]=='salud')
									{
										$tipoIngreso = 'SALUD';
									}
									elseif ($row[5]=='sgr') 
									{
										$tipoIngreso = 'SGR';
									}
									elseif ($row[5]=='sgp') 
									{
										$tipoIngreso = 'SGP';
									}
									elseif ($row[5]=='educacion') 
									{
										$tipoIngreso = 'EDUCACION';
									}
									else
									{
										$tipoIngreso = 'NORMAL';
									}
									echo "<td>$tipoIngreso</td>
							</tr>";
                            $con+=1;
                            $aux=$iter;
                            $iter=$iter2;
                            $iter2=$aux;
							$filas++;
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
					echo "		&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
                ?>
            </div>
            <input type="hidden" name="ocules" id="ocules" value="<?php echo $_POST['ocules'];?>">
            <input type="hidden" name="actdes" id="actdes" value="<?php echo $_POST['actdes'];?>">
        </form> 
</body>
</html>
