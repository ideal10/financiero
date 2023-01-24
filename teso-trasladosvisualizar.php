<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	sesion();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet"/>
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function buscacta(e){
				if (document.form2.cuenta.value != ""){
					document.form2.bc.value = '1';
					document.form2.submit();
				}
			}
			function validar(){
				document.form2.submit();
			}
			function buscater(e){
				if (document.form2.tercero.value != ""){
					document.form2.bt.value = '1';
					document.form2.submit();
				}
			}
			function pdf(){
				document.form2.action = "teso-pdftraslados.php";
				document.form2.target = "_BLANK";
				document.form2.submit();
				document.form2.action = "";
				document.form2.target = "";
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta){
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventanam').src="";
				}else{
					switch(_tip){
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function funcionmensaje(){
				//document.location.href = "hum-liquidarnominamirar.php?idnomi="+document.form2.idcomp.value;
			}
			function respuestaconsulta(pregunta){
				switch(pregunta){
					case "1":
						document.form2.oculto.value = 2;
						document.form2.submit();
						break;
					case "2":
						document.form2.oculto.value = 9;
						document.form2.submit();
						break;
				}
			}
			function atrasc(){
				let codig = document.form2.idcomp.value;
				let minim = document.form2.minimo.value;
				codig = parseFloat(codig)-1;
				if(codig >= minim){location.href = "teso-trasladosvisualizar.php?idr=" + codig + "&dc=" + codig; }
			}
			function adelante(){
				let codig = document.form2.idcomp.value;
				let maxim = document.form2.maximo.value;
				codig = parseFloat(codig)+1;
				if(codig <= maxim){location.href = "teso-trasladosvisualizar.php?idr=" + codig + "&dc=" + codig;}
			}
			function iratras(){
				let codig  = document.form2.idcomp.value;
				let scrtop = document.form2.scrtop.value;
				location.href = "teso-buscatraslados.php?idr=" + codig + "&scrtop=" + scrtop;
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
			<tr class="cinta">
				<td colspan="3" class="cinta">
					<img src="imagenes/add.png" title="Nuevo" onClick="location.href='teso-traslados.php'" class="mgbt"><img src="imagenes/guardad.png" title="Guardar" class="mgbt1">
					<img src="imagenes/busca.png" title="Buscar" onClick="location.href='teso-buscatraslados.php'" class="mgbt">
					<img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt">
					<img src="imagenes/nv.png" title="Nueva ventana" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt">
					<img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt">
					<img src="imagenes/print.png"  title="Imprimir" onClick="pdf()" class="mgbt">
					<img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="iratras()" class="mgbt">
				</td>
			</tr>
		</table>
			<div id="bgventanamodalm" class="bgventanamodalm">
				<div id="ventanamodalm" class="ventanamodalm">
					<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
				</div>
		</div>
		<?php
			if(!$_POST['oculto']){
				$_POST['idcomp'] = $_GET['idr'];
				$_POST['scrtop'] = $_GET['scrtop'];
				$sqltt = "SELECT codigo FROM redglobal WHERE tipo = 'IN'";
				$restt = mysqli_query($linkbd,$sqltt);
				$rowtt = mysqli_fetch_row($restt);
				$unidadlocal = $rowtt[0];
				$sqlr = "SELECT fecha, concepto, origen, estado FROM tesotraslados_cab WHERE id_consignacion = '".$_POST['idcomp']."'";
				$res = mysqli_query($linkbd,$sqlr);
				$row = mysqli_fetch_row($res);
				$_POST['fecha'] = $row[0];
				$_POST['concepto'] = $row[1];
				$_POST['dorigen'] = $row[2];
				switch($row[3]){
					case 'S':	
						$_POST['estadoc'] = 'ACTIVO';
						$color=" style='background-color:#0CD02A ;color:#fff'";    
						break;
					case 'C':	
						$_POST['estadoc'] = 'COMPLETO'; 	 				
						$color=" style='background-color:#00CCFF ; color:#fff'"; 
						break;
					case 'N':	
						$_POST['estadoc'] = 'ANULADO'; 
						$color=" style='background-color:#aa0000 ; color:#fff'";
						break;
					case 'R':	
						$_POST['estadoc'] = 'REVERSADO'; 
						$color=" style='background-color:#aa0000 ; color:#fff'";
						break;
				}
				$sqlb = "SELECT MIN(id_consignacion),MAX(id_consignacion) FROM tesotraslados_cab";
				$resb = mysqli_query($linkbd,$sqlb);
				$rowb = mysqli_fetch_array($resb);
				$_POST['maximo'] = $rowb[1];
				$_POST['minimo'] = $rowb[0];
				$sqlorigen = "SELECT base, nombre, usuario FROM redglobal WHERE codigo = '$row[2]'";
				$resorigen = mysqli_query($linkbd,$sqlorigen);
				$roworigen = mysqli_fetch_row($resorigen);
				$_POST['baseorigen'] = $roworigen[0];
				$_POST['norigen'] = $roworigen[1];
				$_POST['userorigen'] = $roworigen[2];
				$linkmulti = conectar_Multi($_POST['baseorigen'],$_POST['userorigen']);
				$linkmulti -> set_charset("utf8");
				$sqlr = "SELECT tipo_traslado, destino_ext, ntransaccion, cco, ncuentaban1, tercero1, ccd, ncuentaban2, tercero2, valor FROM tesotraslados WHERE id_trasladocab = '".$_POST['idcomp']."'";
				$res = mysqli_query($linkbd,$sqlr);
				while ($row = mysqli_fetch_row($res)){
					$_POST['dtipotraslado'][] = $row[0];
					$_POST['ddestino'][] = $row[1];
					$sqldest = "SELECT nombre, base FROM redglobal WHERE codigo = '$row[1]'";
					$resdest = mysqli_query($linkbd,$sqldest);
					$rowdest = mysqli_fetch_row($resdest);
					$_POST['dndestino'][] = $rowdest[0];
					$_POST['dbase'][] = $rowdest[1];
					$_POST['dconsig'][] = $row[2];
					$_POST['dccs'][] = $row[3];
					$sqlcc1 = "SELECT nombre FROM centrocosto WHERE estado = 'S' AND id_cc = '$row[3]'";
					$rescc1 = mysqli_query($linkmulti,$sqlcc1);
					$rowcc1 = mysqli_fetch_row($rescc1);
					$_POST['dccnombre'][] = $rowcc1[0];
					$_POST['dcbs'][] = $row[4];
					$sqlcuen1 = "SELECT razonsocial FROM terceros AS T2 WHERE T2.cedulanit = '$row[5]'";
					$rescuen1 = mysqli_query($linkmulti,$sqlcuen1);
					$rowcuen1 = mysqli_fetch_row($rescuen1);
					$_POST['dnbancos'][] = $rowcuen1[0];
					$_POST['dccs2'][] = $row[6];
					$sqlcc2 = "SELECT nombre FROM centrocosto WHERE estado = 'S' AND id_cc = '$row[6]'";
					if($row[1]!=''){
						$rescc2 = mysqli_query($linkmulti,$sqlcc2);
					}else{
						$rescc2 = mysqli_query($linkbd,$sqlcc2);
					}
					$rowcc2 = mysqli_fetch_row($rescc2);
					$_POST['dccnombre2'][] = $rowcc2[0];
					$_POST['dcbs2'][] = $row[7];
					$sqlcuen2 = "SELECT razonsocial FROM terceros AS T2 WHERE T2.cedulanit = '$row[8]'";
					if($row[1]!=''){
						$rescuen2 = mysqli_query($linkmulti,$sqlcuen2);
					}else{
						$rescuen2 = mysqli_query($linkbd,$sqlcuen2);
					}
					$rowcuen2 = mysqli_fetch_row($rescuen2);
					$_POST['dnbancos2'][] = $rowcuen2[0];
					$_POST['dvalores'][] = $row[9];
				}
				if($_POST['dorigen'] != ''){
					if($unidadlocal == $_POST['dorigen']){
						$imagentipo = "<img src='imagenes/salida01.gif' style='height:30px;'>";
					}else{
						$imagentipo = "<img src='imagenes/entrada01.gif' style='height:30px;'>";
					}
				}else{
					$imagentipo = '';
				}
			}
			preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'],$fecha);
			$_POST['vigencia'] = $fecha[3];
			$linkmulti = conectar_Multi($_POST['baseorigen'],$_POST['userorigen']);
			$linkmulti -> set_charset("utf8");
		?>
		<form name="form2" method="post" action="">
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="6">.: Agregar Traslados</td>
					<td class="cerrar" style="width:7%" onClick="location.href='teso-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="tamano01" style="width:2.5cm;">Numero Comp:</td>
					<td style="width:12%"><img src="imagenes/back.png" onClick="atrasc()" class="icobut" title="Anterior"/>&nbsp;<input type="text" name="idcomp" id="idcomp" value="<?php echo $_POST['idcomp']?>" style="width:60%;" readonly>&nbsp;<img src="imagenes/next.png" onClick="adelante()" class="icobut" title="Sigiente"/></td>
					<input type="hidden" name="cuentatraslado" value="<?php echo $_POST['cuentatraslado']?>">
					<td class="tamano01" style="width:3cm;">Fecha:</td>
					<td style="width:12%"><input type="text" id="fecha" name="fecha" value="<?php echo $_POST['fecha']?>" m style="width:98%;" readonly></td>
					<td style="width:12%">
						<input name="estadoc" type="text" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" <?php echo $color; ?> readonly>
					</td>
					<td><?php echo $imagentipo;?></td>
				</tr>
				<tr>
					<td class="tamano01">Concepto Traslado:</td>
					<td colspan="5"><input type="text" name="concepto" value="<?php echo $_POST['concepto']?>"onKeyUp="return tabular(event,this)" style="width:100%;height:30px;" readonly></td>
				</tr>
			</table>
			<input type="hidden" name="agregadet" value="0">
			<input type="hidden" name="oculto"value="1">
			<input type="hidden" name="vigencia" value="<?php echo $_POST['vigencia'];?>">
			<input type='hidden' name='dorigen' value="<?php echo $_POST['dorigen'];?>">
			<input type='hidden' name='norigen' value="<?php echo $_POST['norigen'];?>">
			<input type='hidden' name='baseorigen' value="<?php echo $_POST['baseorigen'];?>">
			<input type='hidden' name='userorigen' value="<?php echo $_POST['userorigen'];?>">
			<input type="hidden" name="maximo" id="maximo" value="<?php echo $_POST['maximo'] ?>"/>
			<input type="hidden" name="minimo" id="minimo" value="<?php echo $_POST['minimo'] ?>"/>
			<input type="hidden" name="scrtop" id="scrtop" value="<?php echo $_POST['scrtop'] ?>"/>
			
			<script>
				document.form2.valor.focus();
				document.form2.valor.select();
			</script>
			<div class="subpantalla">
				<table class="inicio">
					<tr><td colspan="9" class="titulos">Detalle Traslados</td></tr>
					<tr class="titulos2">
						<td>Tipo</td>
						<td>No Transacci&oacute;n</td>
						<td>Origen</td>
						<td>CC-Origen</td>
						<td>Cuenta Bancaria Origen</td>
						<td>Destino</td>
						<td>CC-Destino</td>
						<td>Cuenta Bancaria Destino</td>
						<td>Valor</td>
					</tr>
					<?php
						$_POST['totalc'] = 0;
						$iter = 'saludo1a';
						$iter2 = 'saludo2';
						for ($x = 0; $x < count($_POST['dtipotraslado']); $x++){
							switch($_POST['dtipotraslado'][$x]){
								case "INT": 
									$tipotraslado = 'Interno';
									$nomorigen = $_POST['dorigen']." - ".$_POST['norigen'];
									$nomdestino = $_POST['dorigen']." - ".$_POST['norigen'];;
									break;
								case "EXT":	
									$tipotraslado = 'Externo';
									$nomorigen = $_POST['dorigen']." - ".$_POST['norigen'];
									$nomdestino = $_POST['ddestino'][$x]." - ".$_POST['dndestino'][$x];
									break;
								case "sdf":
									$tipotraslado = 'No Definido';
									$nomorigen = '--';
									$nomdestino = '--';
							}
							echo "
								<input type='hidden' name='dnbancos[]' value='".$_POST['dnbancos'][$x]."'>
								<input type='hidden' name='dconsig[]' value='".$_POST['dconsig'][$x]."'>
								<input type='hidden' name='dccs[]' value='".$_POST['dccs'][$x]."'>
								<input type='hidden' name='dccnombre[]' value='".$_POST['dccnombre'][$x]."'>
								<input type='hidden' name='dcbs[]' value='".$_POST['dcbs'][$x]."'>
								<input type='hidden' name='dbancos[]' value='".$_POST['dbancos'][$x]."'>
								<input type='hidden' name='dcts[]' value='".$_POST['dcts'][$x]."'>
								<input type='hidden' name='dccs2[]' value='".$_POST['dccs2'][$x]."'>
								<input type='hidden' name='dccnombre2[]' value='".$_POST['dccnombre2'][$x]."'>
								<input type='hidden' name='dcts2[]' value='".$_POST['dcts2'][$x]."'>
								<input type='hidden' name='dnbancos2[]' value='".$_POST['dnbancos2'][$x]."'>
								<input type='hidden' name='dbancos2[]' value='".$_POST['dbancos2'][$x]."'>
								<input type='hidden' name='dcbs2[]' value='".$_POST['dcbs2'][$x]."'>
								<input type='hidden' name='dvalores[]' value='".$_POST['dvalores'][$x]."'>
								<input type='hidden' name='dtipotraslado[]' value='".$_POST['dtipotraslado'][$x]."'>
								<input type='hidden' name='ddestino[]' value='".$_POST['ddestino'][$x]."'>
								<input type='hidden' name='dndestino[]' value='".$_POST['dndestino'][$x]."'>
								<input type='hidden' name='dbase[]' value='".$_POST['dbase'][$x]."'>
								<input type='hidden' name='dorigen[]' value='".$_POST['dorigen'][$x]."'>
							<tr class='$iter'>
								<td>$tipotraslado</td>
								<td>".$_POST['dconsig'][$x]."</td>
								<td>$nomorigen</td>
								<td>".$_POST['dccs'][$x]." - ".$_POST['dccnombre'][$x]."</td>
								<td>".$_POST['dcbs'][$x]." - ".$_POST['dnbancos'][$x]."</td>
								<td>$nomdestino</td>
								<td>".$_POST['dccs2'][$x]." - ".$_POST['dccnombre2'][$x]."</td>
								<td>".$_POST['dcbs2'][$x]." - ".$_POST['dnbancos2'][$x]."</td>
								<td style='text-align:right;'>$ ".number_format($_POST['dvalores'][$x],0)."&nbsp;</td>
							</tr>";
							$_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
							$_POST['totalcf'] = number_format($_POST['totalc'],2,".",",");
							$aux = $iter;
							$iter = $iter2;
							$iter2 = $aux;
						}
						$resultado = convertir($_POST['totalc']);
						$_POST['letras'] = $resultado." Pesos";
						echo "
						<input type='hidden' name='totalcf' type='text' value='".$_POST['totalcf']."'>
						<input type='hidden' name='totalc' value='".$_POST['totalc']."'>
						<input type='hidden' name='letras' value='".$_POST['letras']."'>
						<tr>
							<td colspan='6'></td>
							<td class='saludo2'>Total</td>
							<td class='saludo2'>".$_POST['totalcf']."</td>
						</tr>
						<tr><td colspan='5'>Son: ".$_POST['letras']."</td></tr>";
					?>
				</table>
			</div>
		</form>
	</body>
</html>