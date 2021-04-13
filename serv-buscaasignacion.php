<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd=conectar_v7();
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	error_reporting(E_ALL);
	ini_set('display_errors', '1');
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html;" charset="iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal.10 - Servicios P&uacute;blicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="jquery-1.11.0.min.js"></script> 
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function verUltimaPos(idcta, filas, filtro)
			{
				console.log("si entro");
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag<=0)||(numpag=="")){numpag=0;}
				if((limreg==0)||(limreg=="")){limreg=10;}
				numpag++;
				location.href="serv-editarasignacion.php?idban="+idcta+"&scrtop="+scrtop+"&totreg="+filas+"&altura="+altura+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){document.getElementById('ventanam').src="";}
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta2.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function funcionmensaje(){}
			function respuestaconsulta(estado,pregunta)
			{
				if(estado=="S")
				{
					switch(pregunta)
					{
						case "1":	document.form2.cambioestado.value="1";break;
						case "2":	document.form2.cambioestado.value="0";break;
					}
				}
				else
				{
					switch(pregunta)
					{
						case "1":	document.form2.nocambioestado.value="1";break;
						case "2":	document.form2.nocambioestado.value="0";break;
					}
				}
				document.form2.submit();
			}
		</script>
		<?php 
			titlepag();
			$scrtop= @ $_GET['scrtop'];
			if($scrtop=="") $scrtop=0;
			echo"<script>
				window.onload=function(){
					$('#divdet').scrollTop(".$scrtop.")
				}
			</script>";
			$gidcta=@ $_GET['idcta'];
			if(isset($_GET['filtro'])){
				$_POST['codigo']=$_GET['filtro'];
			}
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='serv-asignacion.php'" class="mgbt"/>
					<img src="imagenes/guardad.png" class="mgbt1"/>
					<img src="imagenes/busca.png" title="Buscar" onClick="location.href='serv-buscaasignacion.php'" class="mgbt"/>
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("serv");?>" class="mgbt">
				</td>
			</tr>
		</table>
		<?php
			if(@ $_POST['oculto']=="")
			{
				$_POST['numres']=10;$_POST['numpos']=0;$_POST['nummul']=0;
			}
			if(@ $_GET['numpag']!="")
			{
				if(@ $_POST['oculto']!=2)
				{
					$_POST['numres']=$_GET['limreg'];
					$_POST['numpos']=$_GET['limreg']*($_GET['numpag']-1);
					$_POST['nummul']=$_GET['numpag']-1;
				}
			}
			else
			{
				if(@ $_POST['nummul']=="")
				{
					$_POST['numres']=10;
					$_POST['numpos']=0;
					$_POST['nummul']=0;
				}
			}
		?>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" action="">
			<input type="hidden" name="numres" id="numres" value="<?php echo @ $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo @ $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo @ $_POST['nummul'];?>"/>
			<input type="hidden" name="oculto" id="oculto" value="1">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6">:: Buscar Asignaciones</td>
					<td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01">:: Matricula:</td>
					<td>
						<input type="search" name="codigo" id="codigo" value="<?php echo @ $_POST['codigo'];?>" style='width:100%;height:30px;'/>
					</td>
					<td class="tamano01">:: Nombre:</td>
					<td>
						<input type="search" name="nombre" id="nombre" value="<?php echo @ $_POST['nombre'];?>" style='width:100%;height:30px;'/>
					</td>
					<td style="padding-bottom:0px;"><em class="botonflecha" onClick="limbusquedas();">Buscar</em></td>
					<td></td>
				</tr> 
			</table>
			<div class="subpantallac5" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
			<?php
				$crit1='';
				$crit2='';

				if(@$_POST['codigo']!=''){
					$crit1="WHERE concat_ws(' ',a.id_clientes) LIKE '%".$_POST['codigo']."%'";
				} elseif(isset($_POST['nombre'])){
					$crit1="WHERE concat_ws(' ',t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial) LIKE '%".$_POST['nombre']."%'";
				}	
				
				$cond2="";
				if (@ $_POST['numres']!="-1"){$cond2="LIMIT ".$_POST['numpos'].", ".$_POST['numres']; }

				$sqlr="SELECT a.id, a.id_clientes, a.id_frecuencia, a.id_medidor, a.id_servicio, a.fecha_activacion, a.estado, t.cedulanit, t.nombre1, t.nombre2, t.apellido1, t.apellido2, t.razonsocial FROM terceros t INNER JOIN srvclientes c ON t.id_tercero= c.id_tercero INNER JOIN srvasignacion_servicio a ON a.id_clientes = c.id $crit1 ORDER BY id DESC $cond2";
				//$sqlr="SELECT * FROM srvasignacion_servicio $crit1 ORDER BY id DESC $cond2";
				$resp1 = mysqli_query($linkbd,$sqlr);
				$_POST['numtop']=mysqli_num_rows($resp1);
				$nuncilumnas=ceil($_POST['numtop']/$_POST['numres']);

				$resp = mysqli_query($linkbd,$sqlr);
				$con=1;
				$numcontrol=$_POST['nummul']+1;
				if(($nuncilumnas==$numcontrol)||(@ $_POST['numres']=="-1"))
				{
					$imagenforward="<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
					$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;' >";
				}
				else 
				{
					$imagenforward="<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if((@ $_POST['numpos']==0)||(@ $_POST['numres']=="-1"))
				{
					$imagenback="<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
					$imagensback="<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
				}
				else
				{
					$imagenback="<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
					$imagensback="<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				$con=1;

				echo "
					<table class='inicio'>
						<tr>
							<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='10'"; if (@ $_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
								<option value='20'"; if (@ $_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
								<option value='30'"; if (@ $_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
								<option value='50'"; if (@ $_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
								<option value='100'"; if (@ $_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
								<option value='-1'"; if (@ $_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
							</select>
						</td>
						</tr>
						<tr><td colspan='5'>Asignaciones Encontradas: ".$_POST['numtop']."</td></tr>
						<tr style='text-align:center;'>
							<td class='titulos2' >C&oacute;digo</td>
							<td class='titulos2' >Matr&iacute;cula</td>
							<td class='titulos2' >C&eacute;dula/Nit</td>
							<td class='titulos2' >Nombre</td>
							<td class='titulos2' >Serial Medidor</td>
							<td class='titulos2' >Referencia Medidor</td>
							<td class='titulos2' >Servicio</td>
							<td class='titulos2' >Frecuencia de Cobro</td>
							<td class='titulos2' >Fecha Activaci&oacute;n</td>
							<td class='titulos2' >Estado</td>
 						</tr>";
						$iter='saludo1a';
						$iter2='saludo2';
						$filas=1;
						while ($row =mysqli_fetch_array($resp))
						{
							if($row['estado'] == 'S')
							{
								$imgsem = "src = 'imagenes/sema_verdeON.jpg' title = 'Activo'";
								$coloracti = "#0F0";  
								$_POST['lswitch1'][$row[0]] = 0;
							}
							else
							{
								$imgsem = "src = 'imagenes/sema_rojoON.jpg' title = 'Inactivo'";
								$coloracti = "#C00";
								$_POST['lswitch1'][$row[0]] = 1;
							}
							
							$con2=$con+ $_POST['numpos'];
							if($gidcta!="")
							{
								if($gidcta==$row['id']){$estilo='background-color:yellow';}
								else {$estilo="";}
							}
							else {$estilo="";}
							$idcta=$row['id'];
							$numfil="'$filas'";
							$filtro="'".@ $_POST['codigo']."'";

							$sqlr0 = "SELECT nombre FROM srvfrecuencias WHERE id = '".$row['id_frecuencia']."'";
							$resp0 = mysqli_query($linkbd,$sqlr0);
							$row0 =mysqli_fetch_assoc($resp0);

							$sqlr1 = "SELECT serial,referencia  FROM srvmedidores WHERE id = '".$row['id_medidor']."' AND estado='S' AND asignacion='S'";
							$resp1 = mysqli_query($linkbd,$sqlr1);
							$row1 =mysqli_fetch_assoc($resp1);

							$sqlr2 = "SELECT id_tercero  FROM srvclientes WHERE id = '".$row['id_clientes']."'";
							$resp2 = mysqli_query($linkbd,$sqlr2);
							$row2 =mysqli_fetch_assoc($resp2);

							/* $sqlr3 = "SELECT id_tercero, cedulanit, nombre1, nombre2, apellido1, apellido2, razonsocial  FROM terceros WHERE id_tercero = ".$row2['id_tercero']." $crit2";
							$resp3 = mysqli_query($linkbd,$sqlr3);
							$row3 =mysqli_fetch_assoc($resp3); */
							
							$sqlr4 = "SELECT nombre  FROM srvservicios WHERE id = '".$row['id_servicio']."'";
							$resp4 = mysqli_query($linkbd,$sqlr4);
							$row4 =mysqli_fetch_assoc($resp4);

							$nombreCompleto = $row['nombre1'].' '.$row['nombre2'].' '.$row['apellido1'].' '.$row['apellido2'];
                            if ($row['razonsocial']!='') {
                                $nombreCompleto = $row['razonsocial'];
                            }

							echo"<tr class='$iter' onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo'>
								<td class='icoop'>".$row['id']."</td>
								<td class='icoop'>".str_pad($row[1], 10, "0", STR_PAD_LEFT)."</td>
								<td class='icoop'>".$row['cedulanit']."</td>
								<td class='icoop' style='width:auto;'>".$nombreCompleto."</td>
								<td class='icoop'>".$row1['serial']."</td>
								<td class='icoop'>".$row1['referencia']."</td>
								<td class='icoop'>".$row4['nombre']."</td>
								<td class='icoop'>".$row0['nombre']."</td>
								<td class='icoop'>".$row['fecha_activacion']."</td>
								<td class='icoop' style='text-align:center; width:auto;'>
									<img $imgsem style='width:20px'/>
								</td>
							</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
							$filas++;
						}
						if (@ $_POST['numtop']==0)
						{
							echo "
							<table class='inicio'>
								<tr>
									<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda <img src='imagenes\alert.png' style='width:25px'></td>
								</tr>
							</table>";
						}
						echo"
					</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a>$imagensback</a>&nbsp;
								<a>$imagenback</a>&nbsp;&nbsp;";
				if($nuncilumnas<=9){$numfin=$nuncilumnas;}
				else{$numfin=9;}
				for($xx = 1; $xx <= $numfin; $xx++)
				{
					if($numcontrol<=9){$numx=$xx;}
					else{$numx=$xx+($numcontrol-9);}
					if($numcontrol==$numx){echo"<a onClick='saltocol(\"$numx\")'; style='color:#24D915;cursor:pointer;'> $numx </a>";}
					else {echo"<a onClick='saltocol(\"$numx\")'; style='color:#000000;cursor:pointer;'> $numx </a>";}
				}
				echo"			&nbsp;&nbsp;<a>$imagenforward</a>
								&nbsp;<a>$imagensforward</a>
							</td>
						</tr>
					</table>";	
			?>
			<input type="hidden" name="ocules" id="ocules" value="<?php echo @ $_POST['ocules'];?>">
			<input type="hidden" name="actdes" id="actdes" value="<?php echo @ $_POST['actdes'];?>">
			<input type="hidden" name="numtop" id="numtop" value="<?php echo @ $_POST['numtop'];?>" />
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>