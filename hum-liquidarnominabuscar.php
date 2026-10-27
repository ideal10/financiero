<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require 'funcionesnomima.inc';
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Gesti&oacute;n humana</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function deshacerli(idliq){
				document.getElementById('desdel').value=idliq;
				despliegamodalm('visible','4','Esta seguro de DESHACER la liquidación de nomina Nº '+idliq,'1');
			}
			function botanular(idliq){
				document.getElementById('desdel').value=idliq;
				despliegamodalm('visible','4','Esta seguro de ANULAR la liquidación de nomina Nº '+idliq,'2');
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta){
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){document.getElementById('ventanam').src="";}
				else{
					switch(_tip){
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function funcionmensaje(){document.location.href = "";}
			function respuestaconsulta(pregunta)
			{
				switch(pregunta){
					case "1":	document.getElementById('oculto').value='3';
								document.getElementById('form2').submit();
								break;
					case "2":	document.getElementById('oculto').value='4';
								document.getElementById('form2').submit();
								break;
				}
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none;"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("hum");?></tr>
		</table>
			<div class="bg-white group-btn p-1">
				<button type="button" onClick="location.href='hum-nominacrear.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
					<span>Nuevo</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
					</svg>
				</button>
				<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
					<span>Guardar</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
					</svg>
				</button>
				<button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
					<span>Buscar</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
					</svg>
				</button>
				<button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
					<span>Agenda</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
					</svg>
				</button>
				<button type="button" onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
					<span>Nueva ventana</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
					</svg>
				</button>
				<button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
					<span>Duplicar pantalla</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
					</svg>
				</button>
				<button type="button" onClick="location.href='hum-menunomina.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
					<span>Atrás</span>
					<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
						<path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
					</svg>
				</button>
			</div>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
			<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
			</IFRAME>
		</div>
		</div>
		<form name="form2" id="form2" method="post" action="hum-liquidarnominabuscar.php">
			<?php if($_POST['oculto']==""){$_POST['numpos']=0;$_POST['numres']=10;$_POST['nummul']=0;}?>
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="6" >.: Buscar nomina liquidada</td>
					<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td  class="saludo1">Liquidaci&oacute;n:</td>
					<td ><input type="text" name="numero" id="nuemro" value="<?php echo $_POST['numero'];?>" ></td>
				</tr>
			</table>
			<input type="hidden" name="oculto" id="oculto" value="1" />
			<input type="hidden" name="desdel" id="desdel" value="<?php echo $_POST['desdel'];?>"/>
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<?php
				if($_POST['oculto'] == "3"){
					$sqlr = "DELETE FROM humnomina WHERE id_nom = '".$_POST['desdel']."'";//1
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM hum_nom_cdp_rp WHERE nomina = '".$_POST['desdel']."'";//2
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humcomprobante_cab WHERE numerotipo = '".$_POST['desdel']."'";//3
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humnomina_det WHERE id_nom = '".$_POST['desdel']."'";//4
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humcomprobante_det WHERE numerotipo = '".$_POST['desdel']."'";//5
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humnomina_saludpension WHERE id_nom = '".$_POST['desdel']."'";//6
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humnominaretenemp WHERE id_nom = '".$_POST['desdel']."'";//7
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humnomina_parafiscales WHERE id_nom = '".$_POST['desdel']."'";//8
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humnom_presupuestal WHERE id_nom = '".$_POST['desdel']."'";//9
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE hum_prenomina SET num_liq = '' WHERE num_liq = '".$_POST['desdel']."'";//10
					mysqli_query($linkbd,$sqlr);
				}
				if($_POST['oculto'] == "4"){
					$sqlr = "UPDATE humnomina SET estado = 'N' WHERE id_nom = '".$_POST['desdel']."'";//1
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE hum_nom_cdp_rp SET estado = 'N' WHERE nomina = '".$_POST['desdel']."'";//2
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humcomprobante_cab SET estado = '0' WHERE numerotipo = '".$_POST['desdel']."'";//3
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humnomina_det SET estado = 'N' WHERE id_nom = '".$_POST['desdel']."'";//4
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humcomprobante_det SET estado = '0' WHERE numerotipo = '".$_POST['desdel']."'";//5
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humnomina_saludpension SET estado = 'N' WHERE id_nom = '".$_POST['desdel']."'";//6
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humnominaretenemp SET estado = 'N' WHERE id_nom = '".$_POST['desdel']."'";//7
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humnomina_parafiscales SET estado = 'N' WHERE id_nom = '".$_POST['desdel']."'";//8
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE humnom_presupuestal SET estado = 'N' WHERE id_nom = '".$_POST['desdel']."'";//9
					mysqli_query($linkbd,$sqlr);
				}
				if ($_POST['numero'] != ""){$crit1 = "AND id_nom like '%".$_POST['numero']."%'";}
				else {$crit1 = " ";}
				$sqlr = "SELECT * FROM humnomina WHERE estado != '' AND cc = '00' $crit1";
				$resp = mysqli_query($linkbd,$sqlr);
				$_POST['numtop'] = mysqli_num_rows($resp);
				$nuncilumnas = ceil($_POST['numtop']/$_POST['numres']);
				if ($_POST['numres'] != "-1"){$cond2="LIMIT ".$_POST['numpos'].", ".$_POST['numres']; }
				else{$cond2='';}
				$sqlr = "SELECT * FROM humnomina WHERE estado != '' AND cc = '00' $crit1 ORDER BY id_nom DESC $cond2";
				$resp = mysqli_query($linkbd,$sqlr);
				$ntr = mysqli_num_rows($resp);
				$con = 1;
				$numcontrol = $_POST['nummul']+1;
				if($nuncilumnas == $numcontrol || ($_POST['numres'] == "-1")){
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
				}
				else{
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if($_POST['numpos'] == 0 || ($_POST['numres'] == "-1")){
					$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
					$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
				}
				else{
					$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
					$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				echo "
				<table class='inicio' align='center' >
					<tr>
						<td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
						<td class='submenu'>
							<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
								<option value='10'"; if ($_POST['renumres'] == '10'){echo 'selected';} echo ">10</option>
								<option value='20'"; if ($_POST['renumres'] == '20'){echo 'selected';} echo ">20</option>
								<option value='30'"; if ($_POST['renumres'] == '30'){echo 'selected';} echo ">30</option>
								<option value='50'"; if ($_POST['renumres']=='50' ){echo 'selected';} echo ">50</option>
								<option value='100'"; if ($_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
								<option value='-1'"; if ($_POST['renumres']=='-1'){echo 'selected';} echo ">Todos</option>
							</select>
						</td>
					</tr>
					<tr><td colspan='10'>Liquidaciones Encontradas: ".$_POST['numtop']."</td></tr>
					<tr>
						<td class='titulos2' style='width:5%'>N&deg; Nomina</td>
						<td class='titulos2' style='width:8%'>Fecha</td>
						<td class='titulos2' style='width:10%'>Periodo</td>
						<td class='titulos2' style='width:10%'>Mes</td>
						<td class='titulos2'>CC</td>
						<td class='titulos2' style='width:8%'>Vigencia</td>
						<td class='titulos2' style='width:4%'>Estado</td>
						<td class='titulos2' style='width:4%'>Deshacer</td>
						<td class='titulos2' style='width:4%'>Anular</td>
						<td class='titulos2' style='width:4%'>Ver</td>
					</tr>";	
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($row = mysqli_fetch_row($resp)){
					$con2 = $con + $_POST['numpos'];
					$sqlr2 = "SELECT count(*) FROM humnomina_aprobado WHERE estado = 'S' AND id_nom = '$row[0]'";
					$resp2 = mysqli_query($linkbd,$sqlr2);
					$row2 = mysqli_fetch_row($resp2);
					$conc = $row2[0];
					$sqlrp = "SELECT nombre FROM humperiodos WHERE id_periodo='$row[2]'";
					$rowp = mysqli_fetch_row(mysqli_query($linkbd,$sqlrp));
					$vmes = mesletras($row[3]);
					$sqlrcc = "SELECT T1.descripcion FROM hum_novedadespagos_cab AS T1 INNER JOIN hum_prenomina AS T2 ON T1.prenomina = T2.codigo WHERE num_liq = '$row[0]'";
					$rowcc = mysqli_fetch_row(mysqli_query($linkbd,$sqlrcc));
					$vcc = $rowcc[0];
					$sqlrdel = "SELECT IF((SELECT id_nom from humnomina_aprobado where id_nom='$row[0]'),'SI','NO');";
					$rowdel = mysqli_fetch_row(mysqli_query($linkbd,$sqlrdel));
					if($rowdel[0] == "NO"){$imganu = "src='imagenes/anular.png' title='Anular' onClick='botanular(\"$row[0]\");'";}
					else {$imganu = "src='imagenes/anulard.png' title='No se puede Anular'";}
					switch ($row[8]){
						case "P":	$imgsem = "src='imagenes/sema_verdeON.jpg' title='Aprobada'";break;
						case "S":	$imgsem = "src='imagenes/sema_amarilloON.jpg' title='Activa'";break;
						case "N":	$imgsem = "src='imagenes/sema_rojoON.jpg' title='Anulada'";
					}
					$sqlrdes = "SELECT IF((SELECT id from hum_nom_cdp_rp where nomina='$row[0]' AND (cdp='0' OR cdp='' OR cdp IS NULL)),'SI','NO');";
					$rowdes = mysqli_fetch_row(mysqli_query($linkbd,$sqlrdes));
					$conid = selconsecutivo('humnomina','id_nom')-1;
					//if($conid==$row[0] && $rowdes[0]=="SI")
					if($rowdes[0] == "SI"){
						$imgdes = "src='imagenes/flechades.png' title='Deshacer Liquidacion' onClick='deshacerli(\"$row[0]\");'";
						$imgedi = "src='imagenes/b_edit.png' title='Editar' onClick=\"location.href='hum-ajusteredondeos.php?idnomi=$row[0]'\"";
					}
					else{
						$imgdes = "src='imagenes/flechadesd.png' title='No se puede Deshacer'";
						$imgedi = "src='imagenes/lupa02.png' title='Ver' onClick=\"location.href='hum-liquidarnominamirar.php?idnomi=$row[0]'\"";
					}
					echo "
					<tr class='$iter' style='text-transform:uppercase' onDblClick=\"location.href='hum-liquidarnominamirar.php?idnomi=$row[0]'\">
						<td>$row[0]</td>
						<td>$row[1]</td>
						<td>$rowp[0]</td>
						<td>$vmes</td>
						<td>$vcc</td>
						<td>$row[7]</td>
						<td style='text-align:center;'><img $imgsem style='width:18px'/></td>
						<td style='text-align:center;cursor:pointer;'><img $imgdes style='width:18px'/> </td>
						<td style='text-align:center;cursor:pointer;'><img $imganu style='width:20px'/> </td>
						<td style='text-align:center;cursor:pointer;'><img $imgedi style='width:20px'/> </td>
						</tr>";
					$con+=1;
					$aux=$iter;
					$iter=$iter2;
					$iter2=$aux;
				}
				echo"
					</table>
					<table class='inicio'>
						<tr>
							<td style='text-align:center;'>
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
				if($nuncilumnas<=9){$numfin=$nuncilumnas;}
				else{$numfin=9;}
				for($xx = 1; $xx <= $numfin; $xx++){
					if($numcontrol<=9){$numx=$xx;}
					else{$numx=$xx+($numcontrol-9);}
					if($numcontrol==$numx){echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";}
					else {echo"<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";}
				}
				echo"			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
								&nbsp;<a href='#'>$imagensforward</a>
							</td>
						</tr>
					</table>";
			?>
			</div>
			<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop'];?>" />
		</form> 
	</body>
</html>
