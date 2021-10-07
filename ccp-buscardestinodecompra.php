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
		<meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type = "text/javascript" src = "jquery-1.11.0.min.js"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function editdc(num, edit, filas, filtro)
			{
				var scrtop=$('#divdet').scrollTop();
				var altura=$('#divdet').height();
				var numpag=$('#nummul').val();
				var limreg=$('#numres').val();
				if((numpag <= 0)||(numpag == "")){numpag = 0;}
				if((limreg == 0)||(limreg == "")){limreg = 10;}
				numpag++;
				if(edit == 0){location.href="ccp-destinodecompraeditar.php?id=" + num + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;}
				else{location.href="ccp-visualizardestinodecompra.php?idnumero="+num;}
			}
			function buscarbotonfiltro()
			{
				if((document.form2.fecha1.value != "" && document.form2.fecha2.value == "") || (document.form2.fecha1.value == "" && document.form2.fecha2.value != "")){alert("Falta digitar fecha");}
				else
				{
					document.getElementById('numpos').value=0;
					document.getElementById('nummul').value=0;
					document.form2.submit();
				}
			}
		</script>
		<?php 
			titlepag();
			$scrtop=$_GET['scrtop'];
			if($scrtop == "") $scrtop = 0;
			echo"<script>
				window.onload=function(){
					$('#divdet').scrollTop(".$scrtop.")
				}
			</script>";
			$gidcta = $_GET['idcta'];
			if(isset($_GET['filtro'])){$_POST['nombre'] = $_GET['filtro'];}
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("cont");?></tr>
			<tr>
				<td colspan="3" class="cinta"><img src="imagenes/add.png" title="Nuevo" onClick="location.href='ccp-destinodecompra.php'" class="mgbt"/><img src="imagenes/guardad.png" class="mgbt1"/><img src="imagenes/buscad.png" class="mgbt1"/><img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"/><img src="imagenes/nv.png" title="Nueva ventana"  onClick="<?php echo paginasnuevas("cont");?>" class="mgbt"/><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><a href='' class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='ccp-destinodecompra.php'" class="mgbt"/></td>
			</tr>
		</table>
		<form name="form2" method="post" action="">
			<?php
				if($_POST['oculto']=="")
				{
					
				}
				if($_GET['numpag']!="")
				{
					if($_POST['oculto']!=2)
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
			<table width="100%" align="center"  class="inicio" >
				<tr>
					<td class="titulos" colspan="9">:: Buscar destino de compra </td>
					<td class="cerrar" style='width:7%' onClick="location.href='cont-principal.php'">Cerrar</td>
					<input type="hidden" name="oculto" id="oculto" value="1">
				</tr>
				<tr>
					<td class="tamano01">N&uacute;mero o nombre:</td>
					<td><input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'];?>" style="width:98%;height:30px;"/></td>
					<td class="tamano01">Fecha inicial:</td>
					<td><input name="fecha1" type="text" value="<?php echo $_POST['fecha1']?>" maxlength="8"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" title="Calendario" class="icobut"/></td>
					<td class="tamano01">Fecha final:</td>
					<td><input name="fecha2" type="text" value="<?php echo $_POST['fecha2']?>" maxlength="8"  onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"  id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;height:30px;" title="DD/MM/YYYY" placeholder="DD/MM/YYYY"/>&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" title="Calendario" class="icobut"/></td>
					<td><input type="button" name="bboton" onClick="buscarbotonfiltro();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" /></td>
				</tr>
			</table>
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			<div class="subpantalla" style="height:65.5%; width:99.5%; overflow-x:hidden;" id="divdet">
				<?php
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha1'],$fecha);
					$fechai="$fecha[3]-$fecha[2]-$fecha[1]";
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'],$fecha);
					$fechaf="$fecha[3]-$fecha[2]-$fecha[1]";
					$crit1="";
					if ($_POST['nombre'] != ""){$crit1="AND concat_ws(' ', id, consvigencia, detalle) LIKE '%".$_POST['nombre']."%'";}
					$sqlr="SELECT id, consvigencia, tercero, detalle, fecha, vigencia, estado, editable FROM ccpetdc WHERE estado !='' $crit1 ORDER BY id DESC";
					if(isset($_POST['fecha1']) && isset($_POST['fecha2']))
					{
						if(!empty($_POST['fecha1']) && !empty($_POST['fecha2']))
						{
							$sqlr="SELECT id, consvigencia, tercero, detalle, fecha, vigencia, estado, editable FROM ccpetdc WHERE estado != '' $crit1 AND fecha BETWEEN '$fechai' AND '$fechaf' ORDER BY id DESC";
						}
					}
					$resp = mysqli_query($linkbd,$sqlr);
					$_POST['numtop']=mysqli_num_rows($resp);
					$nuncilumnas=ceil($_POST['numtop']/$_POST['numres']);
					$cond2="";
					if ($_POST['numres']!="-1"){$cond2="LIMIT ".$_POST['numpos'].",".$_POST['numres'];}
					$sqlr = "SELECT id, consvigencia, tercero, detalle, fecha, vigencia, estado, editable FROM ccpetdc WHERE estado<>'' $crit1 ORDER BY id DESC $cond2";
					if(isset($_POST['fecha1']) && isset($_POST['fecha2']))
					{
						if(!empty($_POST['fecha1']) && !empty($_POST['fecha2']))
						{
							$sqlr="SELECT id, consvigencia, tercero, detalle, fecha, vigencia, estado, editable FROM ccpetdc WHERE estado<>'' $crit1 AND fecha BETWEEN '$fechai' AND '$fechaf' ORDER BY id DESC $cond2";
						}
					}
					$resp = mysqli_query($linkbd,$sqlr);
					$con=1;
					$numcontrol=$_POST['nummul']+1;
					if(($nuncilumnas==$numcontrol)||($_POST['numres']=="-1"))
					{
						$imagenforward="<img src='imagenes/forward02.png' style='width:17px;cursor:default;'>";
						$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px;cursor:default;'>";
					}
					else
					{
						$imagenforward="<img src='imagenes/forward01.png' style='width:17px;cursor:pointer;' title='Siguiente' onClick='numsiguiente()'>";
						$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px;cursor:pointer;' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
					}
					if(($_POST['numpos']==0)||($_POST['numres']=="-1"))
					{
						$imagenback="<img src='imagenes/back02.png' style='width:17px;cursor:default;'>";
						$imagensback="<img src='imagenes/skip_back02.png' style='width:16px;cursor:default;'>";
					}
					else
					{
						$imagenback="<img src='imagenes/back01.png' style='width:17px;cursor:pointer;' title='Anterior' onClick='numanterior();'>";
						$imagensback="<img src='imagenes/skip_back01.png' style='width:16px;cursor:pointer;' title='Inicio' onClick='saltocol(\"1\")'>";
					}
					echo "
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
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
						<tr><td colspan='3'>Archivos encontrados: $_POST[numtop]</td></tr>
						<tr>
							<td class='titulos2' width='45'><center>ITEM</center></td>
							<td class='titulos2' width='45'><center>N&deg; RP</center></td>
							<td class='titulos2' ><center>N&deg; TERCERO</center></td>
							<td class='titulos2' ><center>NOMBRE TERCERO</center></td>
							<td class='titulos2' ><center>DETALLE</center></td>
							<td class='titulos2' width='80'><center>FECHA</center></td>
							<td class='titulos2' ><center>VIGENCIA</center></td>
							<td class='titulos2' ><center>ESTADO</center></td>
							<td class='titulos2' ><center>EDITABLE</center></td>
						</tr>";
					$iter='saludo1a';
					$iter2='saludo2';
					$filas = 1;
					while ($row =mysqli_fetch_row($resp))
					{
						$con2=$con+ $_POST['numpos'];
						$sqlterc = "SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE cedulanit = $row[2] ";
						$resterc = mysqli_query($linkbd,$sqlterc);
						$rowter = mysqli_fetch_row($resterc);
						if($rowter[4] != ""){$tercero = $rowter[4];}
						else {$tercero = "$rowter[0] $rowter[1] $rowter[2] $rowter[3]";}
						switch($row[6])
						{
							case 'S':	$estadoimg="<img src='imagenes/sema_verdeON.jpg' title='ACTIVO' style='width:20px;'/>";
										break;
							case 'C':	$estadoimg="<img src='imagenes/sema_azul1ON.jpg' title='COMPLETO' style='width:20px;'/>";
										break;
							case 'N':	$estadoimg="<img src='imagenes/sema_rojoON.jpg' title='ANULADO' style='width:20px;'/>";
										break;
							case 'R':	$estadoimg="<img src='imagenes/sema_rojoON.jpg' title='REVERSADO' style='width:20px;'/>";
										break;
						}
						switch($row[7])
						{
							case 0:		$guardaredit = "onClick=\"javascript:editdc('$row[0]')";
										$editarimg = "<img src='imagenes/b_edit.png' title='EDITABLE' style='width:20px;'class='icobut'/>";
										$edit = 0;
										break;
							case 1:		$guardaredit = "";
										$editarimg = "<img src='imagenes/b_editd.png' title='NO EDITABLE' style='width:20px;'/>";
										$edit = 1;
										break;
						}
						$numfil = $filas;
						$filtro = $_POST['nombre'];
						if($gidcta != "")
						{
							if($gidcta == $row[0]){$estilo = 'background-color:yellow';}
							else {$estilo = "";}
						}
						else {$estilo = "";}
						echo "
						<tr class='$iter' onClick=\"javascript:editdc('$row[0]', '$edit', '$numfil', '$filtro')\" style='text-transform:uppercase; $estilo'>
							<td style='text-align:center;'>".strtoupper($row[0])."</td>
							<td style='text-align:center;'>".strtoupper($row[1])."</td>
							<td style='text-align:center;'>".strtoupper($row[2])."</td>
							<td>".strtoupper($tercero)."</td>
							<td>".strtoupper($row[3])."</td>
							<td style='text-align:center;'>".strtoupper($row[4])."</td>
							<td style='text-align:center;'>".strtoupper($row[5])."</td>
							<td style='text-align:center;'>".strtoupper($estadoimg)."</td>
							<td  style='text-align:center;'>".strtoupper($editarimg)."</td>
						</tr>";
						$con+=1;
						$aux=$iter;
						$iter=$iter2;
						$iter2=$aux;
						$filas++;
					}
					if ($_POST['numtop']==0)
					{
						echo "
						<table class='inicio'>
							<tr>
								<td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda $tibusqueda<img src='imagenes\alert.png' style='width:25px'></td>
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
					echo "		&nbsp;&nbsp;<a>$imagenforward</a>
									&nbsp;<a>$imagensforward</a>
								</td>
							</tr>
						</table>";
				?>
			</div>
			<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop'];?>" />    
		</form>
	</body>
</html>
