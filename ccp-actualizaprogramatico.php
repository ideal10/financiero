<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET[codpag],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: Ideal - Presupuesto</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
		function actualizartabla()
		{
			document.form2.oculto.value='3';
			document.form2.submit();
		}
		function callprogress(vValor)
			{
				document.getElementById("getprogress").innerHTML = vValor;
				document.getElementById("getProgressBarFill").innerHTML = '<div class="ProgressBarFill" style="width: '+vValor+'%;"></div>';
				//document.getElementById("titulog1").style.display='block';
				document.getElementById("progreso").style.display='block';
				document.getElementById("getProgressBarFill").style.display='block';
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("ccpet");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("ccpet");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add2.png" class="mgbt1"/><img src="imagenes/guardad.png" class="mgbt1" style="width:24px;"/><img src="imagenes/buscad.png" class="mgbt1"/><img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="mgbt"/></td>
			</tr>
		</table>
		<form name="form2" id="form2" method="post" enctype="multipart/form-data">
			<?php
				if($_POST['oculto']=='')
				{
					$_SESSION['nombrearchivo']='';
				}
			?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="5">.: Actualizar Programatico de Inversi&oacute;n (CUIPO_PROGRAMAT_MGA2.txt)</td>
					<td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:10%;height:31px;">:&middot;Documentos:</td>
					<td><input type="text" name="nomarch" id="nomarch" style="width:100%" value="<?php echo @$_POST['nomarch'];?>" readonly class="tamano02"/></td>
					<td >
						<div class='upload' style="height: 23px; width:30%;">
							<input type="file" name="plantillaad" onChange="document.form2.submit();" style='cursor:pointer;' title='Cargar Documento' />
							<img  src='imagenes/upload01.png' style="width:22px"/>
						</div>
					</td>
					<td style="padding-bottom:0px"><em class="botonflecha" onClick="actualizartabla();">Cargar</em></td>
					<?php
						echo"
						<td >
							<div id='progreso' class='ProgressBar' style='display:none; float:left'>
								<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
								<div id='getProgressBarFill'></div>
							</div>
						</td>";
					?>
				</tr>
			</table>
			<input type='hidden' name='oculto' id='oculto' value='1'/>
			<?php
				if (@ is_uploaded_file($_FILES['plantillaad']['tmp_name'])) 
				{
					unlink("files/".$_FILES['plantillaad']['name']);
					copy($_FILES['plantillaad']['tmp_name'],"files/".$_FILES['plantillaad']['name']);
					if (file_exists($_POST['rutaad'].$_FILES['plantillaad']['name']))
					{
						echo"<script>document.getElementById('nomarch').value='".$_FILES['plantillaad']['name']."';</script>";
					}
					else
					{
						echo"<script>despliegamodalm('visible','2','No Se pudo cargar el archivo, favor intentar de nuevo');</script>";
					}
				}
				if($_POST['oculto'] == '3')
				{
					if($_POST['nomarch']!= '')
					{
						$c=0;
						$archivo = fopen("files/".$_POST['nomarch'], "r");
						unset($contenido);
						while(!feof($archivo))
						{
							$traer = fgets($archivo);
							$linead = explode('	',$traer);
							$lineasola=explode('.', $linead[0]);
							$codigo2 = explode(' - ', $linead[1]);
							$codigo3 = explode('.', $codigo2[0]);
							$primeroscuatro=$codigo3[0].$codigo3[1].$codigo3[2];
							$contenido[$primeroscuatro] = $lineasola[0];
							echo"<script>document.getElementById('nomarch').value='';</script>";
						}
						fclose($archivo);
						unlink("files/".$_POST['nomarch']);
						$sqlmax = "SELECT MAX(version) FROM ccpetproductos";
						$resmax = mysqli_query($linkbd, $sqlmax);
						$rowmax = mysqli_fetch_row($resmax);
						$maxVersion = $rowmax[0];
						$sql = "SELECT cod_producto,id FROM ccpetproductos WHERE version = '$maxVersion' ORDER BY id";
						$res = mysqli_query($linkbd,$sql);
						$totalcli=mysqli_num_rows($res);
						while ($row = mysqli_fetch_row($res))
						{
							$c++;
							$sqlup = "UPDATE ccpetproductos SET consecuipo = '".$contenido[$row[0]]."' WHERE id = '$row[1]'";
							$resup = mysqli_query($linkbd,$sqlup);
							$porcentaje = $c * 100 / $totalcli;
							echo"
							<script>
								progres='".round($porcentaje)."';callprogress(progres);
							</script>";
							flush();
							ob_flush();
							usleep(5);
						}
					}
				}
			?>
			
		</form>
	</body>
</html>