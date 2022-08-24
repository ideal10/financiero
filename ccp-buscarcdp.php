<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang=es>
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Presupuesto</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type='text/javascript' src='JQuery/jquery-2.1.4.min.js'></script>
		<script>
			function verUltimaPos(is, filas, filtro){
				var scrtop = $('#divdet').scrollTop();
				var altura = $('#divdet').height();
				var numpag = $('#nummul').val();
				var limreg = $('#numres').val();
				if((numpag <= 0) || (numpag == "")){numpag = 0;}
				if((limreg == 0) || (limreg == "")){limreg = 10;}
				numpag++;
				location.href = "ccp-cdpVisualizar.php?is="+is+"&vig="+vigusu;
			}
			function selexcel(){
				tipocdp = document.form2.tabgroup1.value;
				switch(tipocdp)	{
					case "1":	document.form2.action="ccp-buscacdpexcel.php";break;
					case "2":	document.form2.action="ccp-buscacdpexcelr.php";break;
					case "3":	document.form2.action="ccp-buscacdpexcelpr.php";break;
				}
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
			function selpdf(){
				tipocdp = document.form2.tabgroup1.value;
				switch(tipocdp){
					case "1":	document.form2.action="ccp-buscacdppdf.php";break;
					case "2":	document.form2.action="ccp-buscacdppdfr.php";break;
					case "3":	document.form2.action="ccp-buscacdppdfpr.php";break;
				}
				document.form2.target="_BLANK";
				document.form2.submit();
				document.form2.action="";
				document.form2.target="";
			}
		</script>
		<?php 
			titlepag();
			$scrtop=$_GET['scrtop'];
			if($scrtop=="") $scrtop=0;
			echo"<script>
				window.onload=function(){
					$('#divdet').scrollTop(".$scrtop.")
				}
			</script>";
			$gidcta=$_GET['idcta'];
			if(isset($_GET['filtro'])){
				$_POST['nombre']=$_GET['filtro'];
			}
		?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr>
				<script>barra_imagenes("ccpet");</script>
				<?php cuadro_titulos();?>
			</tr>
			<tr><?php menu_desplegable("ccpet");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='ccp-gestioncdp.php'" class="mgbt">
					<img src="imagenes/guardad.png" class="mgbt1">
					<img src="imagenes/busca.png" title="Buscar" onClick="document.form2.submit();" class="mgbt">
					<img src="imagenes/nv.png" title="Nueva Ventana" onClick="<?php echo paginasnuevas("ccpet");?>" class="mgbt">
					<img src="imagenes/print.png" title="Imprimir" style="width:29px;" onClick="selpdf()" class="mgbt">
					<img src="imagenes/excel.png" title="Excell"  onclick="selexcel()" class="mgbt">
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="location.href='#'" class="mgbt">
				</td>
			</tr>
		</table>
		<form name="form2" method="post" action="ccp-buscarcdp.php">
			<?php
				if ($_POST['oculto'] == "")	{
					$_POST['iddeshff'] = 0;
					$_POST['tabgroup1'] = 1;
				}
				switch($_POST['tabgroup1']){
					case 1:	$check1 = 'checked';break;
					case 2:	$check2 = 'checked';break;
					case 3:	$check3 = 'checked';break;
				}
			?>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="9">:: Buscar .: Certificado Disponibilidad Presupuestal</td>
					<td class="cerrar" style='width:7%' onClick="location.href='ccp-principal.php'">Cerrar</td>
				</tr>
				<input type="hidden" name="oculto" id="oculto" value="1">
				<input type="hidden" name="iddeshff" id="iddeshff" value="<?php echo $_POST['iddeshff'];?>">
				<tr>
					<td class="saludo1">Vigencia:</td>
					<td><input type="search" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" onKeyUp="return tabular(event,this)"></td>
					<td class="saludo1">Numero:</td>
					<td><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero'] ?>" onKeyUp="return tabular(event,this)"></td>
					<td  class="saludo1" >Fecha Inicial: </td>
					<td>
						<input type="search" name="fechaini" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971545');" autocomplete="off" onChange="">
					</td>
					<td class="saludo1" >Fecha Final: </td>
					<td>
						<input type="search" name="fechafin"  id="fc_1198971546" title="DD/MM/YYYY"  value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" onDblClick="displayCalendarFor('fc_1198971546');" autocomplete="off" onChange="">
					</td> 
					<td><em class="botonflechaverde" onClick="document.form2.submit();">Buscar</em></td>
				</tr>
			</table>
			<input type="hidden" name="iddesh" id="iddesh" value="<?php echo $_POST['iddesh'];?>">
			<?php
				$vigusu = vigencia_usuarios($_SESSION['cedulausu']);
				if($_POST['oculto'] == '4'){
					$sqlr="SELECT * FROM ccpetcdp WHERE idcdp='".$_POST['iddesh']."' AND vigencia='$vigusu'";
					$resp = mysqli_query($linkbd,$sqlr);
					$row = mysqli_fetch_row($resp);
					{
						$idrp = $row[1];
						$sqlr = "SELECT * FROM ccpetcdp_detalle WHERE consvigencia = '".$_POST['iddesh']."' AND vigencia = '$vigusu'";
						$resp2 = mysqli_query($linkbd,$sqlr);
						while($row2 = mysqli_fetch_row($resp2)){
							$sqlr = "UPDATE ccpet_cuentasccpet_inicial SET saldos= saldos + $row2[5] WHERE cuenta='$row2[3]' AND vigencia = '$vigusu'";
							mysqli_query($linkbd,$sqlr);
							$sqlr = "UPDATE ccpet_cuentasccpet_inicial SET saldoscdprp= saldoscdprp + $row2[5] WHERE cuenta = '$row2[3]' AND vigencia = '$vigusu'";
							mysqli_query($linkbd,$sqlr);
						}
						$sqlr = "DELETE FROM ccpet_cdp WHERE consvigencia='".$_POST['iddesh']."' AND vigencia = '$vigusu'";
						mysqli_query($linkbd,$sqlr);
						$sqlr = "DELETE FROM ccpet_rp WHERE idcdp = '".$_POST['iddesh']."' AND vigencia = '$vigusu'";
						mysqli_query($linkbd,$sqlr);
					}
					$sqlr = "DELETE FROM ccpetcdp_detalle WHERE consvigencia = '$_POST[iddesh]' AND vigencia = '$vigusu'";
					mysqli_query($linkbd,$sqlr);
					$sqlr = "DELETE FROM humnom_rp WHERE consvigencia = '$idrp' AND vigencia = '$vigusu'";
					mysqli_query($linkbd,$sqlr);
					$sqlr = "UPDATE hum_nom_cdp_rp SET rp = '0', cdp = '0' WHERE rp = '$idrp' AND cdp = '".$_POST['iddesh']."' AND vigencia = '$vigusu'";
					mysqli_query($linkbd,$sqlr);
				}
				if ($_POST['vigencia'] != ""){
					$crit1 = " AND vigencia = '".$_POST['vigencia']."' ";
				}else{
					$crit1 = " AND vigencia = '$vigusu' ";
				}
				if ($_POST['numero'] != ""){
					$crit2 = " AND consvigencia like '%".$_POST['numero']."%' ";
				}else{
					$crit2 = " ";
				}
				if ($_POST['fechaini'] != "" and $_POST['fechafin'] != ""){
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'],$fecha);
					$fechai = $fecha[3]."-".$fecha[2]."-".$fecha[1];
					preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'],$fecha);
					$fechaf = $fecha[3]."-".$fecha[2]."-".$fecha[1];
					$crit3 = " AND fecha between '$fechai' and '$fechaf'  ";
				}else{
					$crit3 = " ";
				}
			?>
			<div class="tabsmeci" style="height:64.5%; width:99.6%;">
				<div class="tab">
					<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1;?> >
					<label for="tab-1">CDP General</label>
					<div class="content" style="overflow:hidden;">        
						<?php
							$sqlr = "SELECT * FROM ccpetcdp WHERE estado<>'R' AND tipo_mov='201' $crit1 $crit2 $crit3  ORDER BY consvigencia DESC";
							$resp = mysqli_query($linkbd,$sqlr);
							$ntr = mysqli_num_rows($resp);
							$con = 1;
							echo "
							<table class='tablamv'>
								<thead>
									<tr style='text-align:left;'><th class='titulos' colspan='7'>.: Resultados Busqueda: $ntr</th></tr>
									<tr>
										<th class='titulosnew00' style='width:5%'>Vigencia</th>
										<th class='titulosnew00' style='width:4%'>Numero</th>
										<th class='titulosnew00' style='width:10%'>Valor CDP</th>
										<th class='titulosnew00' style='width:10%'>Saldo</th>
										<th class='titulosnew00' style='width:15%'>Solicita</th>
										<th class='titulosnew00'>Objeto</th>
										<th class='titulosnew00' style='width:7%'>Fecha</th>
										<th class='titulosnew00' style='width:4%'>Estado</th>
									</tr>
								</thead>
								<tbody style='max-height: 49vh;'>";	
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							$filas = 1;
							while ($row = mysqli_fetch_row($resp)){
								switch ($row[5]){
									case "S":	$imgsem = "src='imagenes/sema_verdeON.jpg' title='Activo'";break;
									case "N":	$imgsem = "src='imagenes/sema_verdeR.jpg' title='Anulado'";break;
									case "C":	$imgsem = "src='imagenes/sema_amarilloON.jpg' title='Completo'";break;
									case "R":	$imgsem = "src='imagenes/sema_rojoON.jpg' title='Reversado'";break;
								}
								if($gidcta != ""){
									if($gidcta == $row[0]){$estilo = 'background-color:#FF9';}
									else {$estilo = "";}
								}
								else{$estilo = "";}
								$idcta = "'$row[0]'";				
								$is = "'$row[2]'";
								$numfil = "'$filas'";
								$sqlrp = "SELECT SUM(valor) FROM ccpetrp WHERE estado <> 'N' AND estado <> 'R' AND tipo_mov = '201' AND vigencia = '$row[1]' AND idcdp = '$row[2]'";
								$resrp = mysqli_query($linkbd,$sqlrp);
								$numrp = mysqli_num_rows($resrp);
								$rowrp = mysqli_fetch_row($resrp);
								if($numrp > 0){
									$valtotalrp = $rowrp[0];
								}else{
									$valtotalrp = 0;
								}
								$saldocdp = $row[4] - $valtotalrp;
								echo "
								<tr class='$iter' onDblClick=\"location.href='ccp-cdpVisualizar.php?is=$row[2]&vig=$row[1]'\" style='text-transform:uppercase; $estilo' >
										<td style='width:5%'>$row[1]</td>
										<td style='width:4%'>$row[2]</td>
										<td style='text-align:right; width:10%'>$".number_format($row[4],2)."</td>
										<td style='text-align:right; width:10%'>$".number_format($saldocdp,2)."</td>
										<td style='width:15%'>$row[6]</td>
										<td>$row[7]</td>
										<td style='text-align:center; width:7%;'>".date('d-m-Y',strtotime($row[3]))."</td>
										<td style='text-align:center; width:4%;'><img $imgsem style='width:18px'/></td>
									</tr>";
								$con+= 1;
								$aux = $iter;
								$iter = $iter2;
								$iter2 = $aux;
							}
							echo"</tbody>
							</table>";
						?>
					</div>
				</div>
				<div class="tab">
					<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2;?> >
					<label for="tab-2">CDP Reversados</label>
					<div class="content" style="overflow-x:hidden;">       
						<?php
							$sqlr = "SELECT TB1.*, (SELECT TB2.valor FROM ccpet_cdp TB2 WHERE TB2.consvigencia = TB1.consvigencia AND TB2.estado <> 'R' AND TB2.tipo_mov = '201' AND TB2.vigencia = TB1.vigencia) FROM ccpet_cdp TB1 WHERE TB1.estado = 'R' AND TB1.tipo_mov = '401' $crit1 $crit2 $crit3 ORDER BY TB1.consvigencia DESC";
							$resp = mysqli_query($linkbd,$sqlr);
							$ntr = mysqli_num_rows($resp);
							$con = 1;
							echo "
							<table class='tablamv'>
								<thead>
									<tr style='text-align:left;'><th colspan='8' class='titulos'>.: Resultados Busqueda: $ntr</th></tr>
									<tr>
										<th class='titulosnew00' style='width:5%'>Vigencia</th>
										<th class='titulosnew00' style='width:4%'>Numero</th>
										<th class='titulosnew00' style='width:10%'>Valor CDP</th>
										<th class='titulosnew00' style='width:10%'>Valor Reintegrado</th>
										<th class='titulosnew00' style='width:15%'>Reintegrado Por:</th>
										<th class='titulosnew00'>Detalle</th>
										<th class='titulosnew00' style='width:14%'>Fecha Reintegro</th>
										<th class='titulosnew00' style='width:4%'>Estado</th>
									</tr>
								</thead>
								<tbody style='max-height: 49vh;'>";
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							while ($row =mysqli_fetch_row($resp)){
								$sqlr1 = "SELECT sum(saldo) from ccpetcdp_detalle where consvigencia = $row[2] and vigencia = $row[1] AND (tipo_mov = '401' OR tipo_mov = '402')";
								$resp1 = mysqli_query($linkbd,$sqlr1);
								$row1 = mysqli_fetch_row($resp1);
								echo "
									<tr class='$iter' onDblClick=\"location.href='ccp-cdpVisualizar.php?is=$row[2]&vig=$row[1]'\" style='text-transform:uppercase; $estilo'>
										<td style='width:5%'>$row[1]</td>
										<td style='width:4%'>$row[2]</td>
										<td style='text-align:right; width:10%;'>$".number_format($row[10],2)."</td>
										<td style='text-align:right; width:10%;'>$".number_format($row1[0],2)."</td>
										<td style='width:15%'>&nbsp;$row[6]</td>
										<td>$row[7]</td>
										<td style='text-align:center; width:14%;'>".date('d-m-Y',strtotime($row[3]))."</td>
										<td style='text-align:center; width:4%;'><img src='imagenes/sema_rojoON.jpg' title='Reversado' style='width:18px'/></td>
									</tr>";
								$con += 1;
								$aux = $iter;
								$iter = $iter2;
								$iter = $aux;
							}
							echo"
								</tbody>
							</table>";
						?> 
					</div>
				</div>
				<div class="tab">
					<input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3;?> >
					<label for="tab-3">CDP Reversados Parciales</label>
					<div class="content" style="overflow:hidden;">    
						<?php
							$sqlr="SELECT TB1.*,(SELECT TB2.valor FROM ccpet_cdp TB2 WHERE TB2.consvigencia=TB1.consvigencia AND TB2.estado<>'R' AND TB2.tipo_mov='201' AND TB2.vigencia=TB1.vigencia) FROM ccpet_cdp TB1 WHERE TB1.estado='R' AND TB1.tipo_mov='402' $crit1 $crit2 $crit3 ORDER BY TB1.consvigencia DESC";
							$resp = mysqli_query($linkbd,$sqlr);
							$ntr = mysqli_num_rows($resp);
							$con = 1;
							echo "
							<table class='tablamv'>
								<thead>
									<tr style='text-align:left;'><th colspan='8' class='titulos'>.: Resultados Busqueda: $ntr</th></tr>
									<tr>
										<th class='titulosnew00' style='width:5%'>Vigencia</th>
										<th class='titulosnew00' style='width:4%'>Numero</th>
										<th class='titulosnew00' style='width:10%'>Valor CDP</th>
										<th class='titulosnew00' style='width:10%'>Valor Reintegrado</th>
										<th class='titulosnew00' style='width:15%'>Reintegrado Por:</th>
										<th class='titulosnew00'>Detalle</th>
										<th class='titulosnew00' style='width:14%'>Fecha Reintegro</th>
										<th class='titulosnew00' style='width:4%'>Estado</th>
									</tr>
								</thead>
								<tbody style='max-height: 49vh;'>";	
							$iter = 'saludo1a';
							$iter2 = 'saludo2';
							while ($row = mysqli_fetch_row($resp)){
								$sqlr1="SELECT sum(saldo) from ccpetcdp_detalle where consvigencia=$row[2] and vigencia=$row[1] AND (tipo_mov='401' OR tipo_mov='402')";
								$resp1 = mysqli_query($linkbd,$sqlr1);
								$row1 = mysqli_fetch_row($resp1);
								echo "
								<tr class='$iter' onDblClick=\"location.href='ccp-cdpVisualizar.php?is=$row[2]&vig=$row[1]'\" style='text-transform:uppercase; $estilo' >
									<td style='width:5%'>$row[1]</td>
									<td style='width:4%'>$row[2]</td>
									<td style='text-align:right; width:10%;'>$".number_format($row[10],2)."</td>
									<td style='text-align:right; width:10%;'>$".number_format($row1[0],2)."</td>
									<td style='width:15%'>&nbsp;$row[6]</td>
									<td>$row[7]</td>
									<td style='text-align:center; width:14%;'>".date('d-m-Y',strtotime($row[3]))."</td>
									<td style='text-align:center; width:4%;'><img src='imagenes/sema_rojoON.jpg' title='Reversado' style='width:18px'/></td>
								</tr>";
								$con+=1;
								$aux=$iter;
								$iter=$iter2;
								$iter2=$aux;
							}
							echo"
								</tbody>
							</table>";
						?>   
					</div>
				</div>
				
			</div> 
		</form>
	</body>
</html>