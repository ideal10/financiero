<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
	$scroll=$_GET['scrtop'];
	$totreg=$_GET['totreg'];
	$idcta=$_GET['idcta'];
	$altura=$_GET['altura'];
	$filtro="'".$_GET['filtro']."'";
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Gesti&oacute;n humana</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet">
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
        <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function guardar(){
					Swal.fire({
						icon: 'question',
						title: '¿Esta Seguro de guardar?',
						showDenyButton: true,
						confirmButtonText: 'Guardar',
						confirmButtonColor: '#01CC42',
						denyButtonText: 'Cancelar',
						denyButtonColor: '#FF121A',
					}).then(
						(result) => {
							if (result.isConfirmed){
								document.getElementById('oculto').value = "2";
								document.form2.submit();
							}else if (result.isDenied){
								Swal.fire({
									icon: 'info',
									title: 'No se guardo',
									confirmButtonText: 'Continuar',
									confirmButtonColor: '#FF121A',
									timer: 2500
								});
							}
						}
					)
			}
			function despliegamodal2(_valor,_nven){
				document.getElementById("bgventanamodal2").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventana2').src="";
				} else {
					switch (_nven){ 
						case "1":	
							document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=icbf&nobjeto=nicbf&nfoco=sena";break;
						case "2":	
							document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=sena&nobjeto=nsena&nfoco=iti";break;
						case "3":	
							document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=iti&nobjeto=niti&nfoco=cajas";break;
						case "4":	
							document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=cajas&nobjeto=ncajas&nfoco=esap";break;
						case "5":	
							document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=esap&nobjeto=nesap&nfoco=indiceinca";break;
						case "6":	
							document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=arp&nobjeto=narp&nfoco=arp";break;	
					}
				}
			}
			function despliegamodalm(_valor,_tip,mensa,pregunta){
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden"){
					document.getElementById('ventanam').src="";
					switch(document.getElementById('valfocus').value)
					{
						case "0":	break;
						case "1": 	document.getElementById('valfocus').value='0';
									document.getElementById('nicbf').value='';
									document.getElementById('icbf').focus();
									document.getElementById('icbf').select();break;
						case "2": 	document.getElementById('valfocus').value='0';
									document.getElementById('nsena').value='';
									document.getElementById('sena').focus();
									document.getElementById('sena').select();break;
						case "3": 	document.getElementById('valfocus').value='0';
									document.getElementById('niti').value='';
									document.getElementById('iti').focus();
									document.getElementById('iti').select();break;
						case "4": 	document.getElementById('valfocus').value='0';
									document.getElementById('ncajas').value='';
									document.getElementById('cajas').focus();
									document.getElementById('cajas').select();break;
						case "5": 	document.getElementById('valfocus').value='0';
									document.getElementById('nivsal').value='';
									document.getElementById('nesap').value='';
									document.getElementById('esap').focus();
									document.getElementById('esap').select();break;
						case "6": 	document.getElementById('valfocus').value='0';
									document.getElementById('arp').focus();
									document.getElementById('arp').select();break;
					}
				}
				else
				{
					switch(_tip)
					{
						case "1":	document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":	document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":	document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":	document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function busquedas(_nbus){
				switch(_nbus){
					case "1":
						if (document.getElementById('icbf').value!=""){
							document.getElementById('banbus').value = "1";
							document.form2.submit();
						}break;
					case "2":	
						if (document.getElementById('sena').value!=""){
							document.getElementById('banbus').value = "2";
							document.form2.submit();
						}break;
					case "3":	
						if (document.getElementById('iti').value!=""){
							document.getElementById('banbus').value = "3";
							document.form2.submit();
						}break;
					case "4":	
						if (document.getElementById('cajas').value!=""){
							document.getElementById('banbus').value = "4";
							document.form2.submit();
						}break;
					case "5":	
						if (document.getElementById('esap').value!=""){
							document.getElementById('banbus').value = "5";
							document.form2.submit();
						}break;
					case "6":	
						if (document.getElementById('arp').value!=""){
							document.getElementById('banbus').value = "6";
							document.form2.submit();
						}break;
				}
			}
			function adelante(scrtop, numpag, limreg, filtro, totreg){
				var codig = document.form2.id.value;
				var maxim = document.form2.maximo.value;
				codig=parseFloat(codig)+1;
				if(codig <= maxim){
					location.href = "hum-editatablasfiscales.php?idvig="+codig+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&totreg="+totreg+"&filtro="+filtro;
				}
			}
			function atrasc(scrtop, numpag, limreg, filtro, totreg){
				var codig = document.form2.id.value;
				var minim = document.form2.minimo.value;
				codig = parseFloat(codig)-1;
				if(codig >= minim){
					location.href = "hum-editatablasfiscales.php?idvig="+codig+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&totreg="+totreg+"&filtro="+filtro;
				}
			}
			function iratras(scrtop, numpag, limreg, filtro){
				var idcta = document.getElementById('id').value;
				location.href = "hum-buscatablasfiscales.php?idcta="+idcta+"&scrtop="+scrtop+"&numpag="+numpag+"&limreg="+limreg+"&filtro="+filtro;
			}
			function cambiocheck(id){
				switch(id){
					case "1":
						if(document.getElementById('idswauxali').value=='S'){
							document.getElementById('idswauxali').value = 'N';
						} else {
							document.getElementById('idswauxali').value='S';
						}reak;
					case "2":	
						if(document.getElementById('idswauxtra').value=='S'){
							document.getElementById('idswauxtra').value='N';
						} else {
							document.getElementById('idswauxtra').value='S';
						}break;
				}
				document.form2.submit();
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<?php
			$numpag = $_GET['numpag'];
			$limreg = $_GET['limreg'];
			$scrtop = 26 * $totreg;
		?>
		<table>
			<tr><script>barra_imagenes("hum");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("hum");?></tr>
			<tr>
				<td colspan="3" class="cinta">
                    <img src="imagenes/add.png" title="Nuevo" onClick="location.href='hum-tablasfiscales.php'" class="mgbt"/>
					<img src="imagenes/guarda.png" title="Guardar" onClick="guardar()" class="mgbt"/>
                    <img src="imagenes/busca.png" title="Buscar" onClick="location.href='hum-buscatablasfiscales.php'" class="mgbt"/>
                    <img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"/>
                    <img src="imagenes/nv.png" title="Nueva ventana"  onClick="mypop=window.open('hum-principal.php','','');mypop.focus();" class="mgbt">
                    <img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"/>
                    <img src="imagenes/iratras.png" title="Atr&aacute;s" onClick="iratras(<?php echo "$scrtop, $numpag, $limreg, $filtro"; ?>)" class="mgbt"/>
                </td>
			</tr>
		</table>
		<div id="bgventanamodalm" class="bgventanamodalm">
			<div id="ventanamodalm" class="ventanamodalm">
				<IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
			</div>
		</div>
		<form name="form2" method="post" >
			<input type="hidden" name="valfocus" id="valfocus" value="0"/>
			<?php
				
				if($_POST['oculto']==""){
					$sqlr = "SELECT * FROM admfiscales WHERE id='".$_GET['idvig']."'";
					$cont = 0;
					$resp = mysqli_query($linkbd,$sqlr);
					while ($row = mysqli_fetch_row($resp)){
						$_POST['id'] = $row[0];
						$_POST['vigencia'] = $row[1];
						$_POST['uvt'] = $row[2];
						$_POST['salario'] = $row[3];
						$_POST['transporte'] = $row[4];
						$_POST['alimentacion'] = $row[5];
						$_POST['bfsol'] = $row[6];
						$_POST['btransporte'] = $row[8];
						$_POST['balimentacion'] = $row[7];
						$_POST['estado'] = $row[9];
						$_POST['icbf'] = $row[10];
						$_POST['nicbf'] = buscatercero($row[10]);
						$_POST['sena'] = $row[11];
						$_POST['nsena'] = buscatercero($row[11]);
						$_POST['iti'] = $row[12];
						$_POST['niti'] = buscatercero($row[12]);
						$_POST['cajas'] = $row[13];
						$_POST['ncajas'] = buscatercero($row[13]);
						$_POST['esap'] = $row[14];
						$_POST['nesap'] = buscatercero($row[14]);
						$_POST['arp'] = $row[15];
						$_POST['narp'] = buscatercero($row[15]);
					}	
					$sqlb = "SELECT MIN(id),MAX(id) FROM admfiscales";
					$resb = mysqli_query($linkbd,$sqlb);
					$rowb = mysqli_fetch_array($resb);
					$_POST['maximo'] = $rowb[1];
					$_POST['minimo'] = $rowb[0];
				}
			?>
			<table class="inicio ancho">
				<tr>
					<td class="titulos" colspan="8">.: Tablas fiscales</td>
					<td class="cerrar" style="width:7%" onClick="location.href='hum-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:3.5cm">:: 	Vigencia:</td>
					<td style="width:12%">
						<img src="imagenes/back.png" onClick="atrasc(<?php echo "$scrtop, $numpag, $limreg, $filtro, $totreg";?>)" class="icobut" title="Anterior"/>&nbsp;<input type="text" name="vigencia" value="<?php echo $_POST['vigencia']?>" maxlength="4" onKeyPress="javascript:return solonumeros(event)" style="width:60%">&nbsp;<img src="imagenes/next.png"  onClick="adelante(<?php echo "$scrtop, $numpag, $limreg, $filtro, $totreg";?>)" class="icobut" title="Sigiente"/>
					</td>
					<td class="saludo1" style="width:3.5cm">:: UVT:</td>
					<td style="width:12%"><input name="uvt" type="text" value="<?php echo $_POST['uvt']?>"  onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
					<td class="saludo1" style="width:3.5cm">:: Salario m&iacute;nimo:</td>
					<td style="width:12%"><input name="salario" type="text" value="<?php echo $_POST['salario']?>" onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
					<td class="saludo1" style="width:3.5cm">:: Base F Solidaridad:</td>
					<td><input name="bfsol" type="text" value="<?php echo $_POST['bfsol']?>"  onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
				</tr>
				<tr>
					<td class="saludo1">:: Subsidio transporte:</td>
					<td><input name="transporte" type="text" value="<?php echo $_POST['transporte']?>" onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
					<td class="saludo1">:: Subsidio alimentaci&oacute;n:</td>
					<td><input name="alimentacion" type="text" value="<?php echo $_POST['alimentacion']?>" onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
					<td class="saludo1">:: Base aux transporte:</td>
					<td><input name="btransporte" type="text" value="<?php echo $_POST['btransporte']?>" onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
					<td class="saludo1">:: Base aux alimentaci&oacute;n:</td>
					<td><input name="balimentacion" type="text" value="<?php echo $_POST['balimentacion']?>"  onKeyPress="javascript:return solonumeros(event)" style="width:100%"></td>
				</tr>
				<tr><td class="titulos" colspan="8">.: Empresas prestadoras de servicios</td></tr>
				<tr>
					<td class="saludo1">:: ARL:</td>
					<td><input id="arp" name="arp" type="text" value="<?php echo $_POST['arp']?>" onKeyUp="return tabular(event,this)" style="width:100%" onChange="busquedas('6')" onDblClick="despliegamodal2('visible','6');" class="colordobleclik" autocomplete="off"/></td>
					<td colspan="2"><input id="narp" name="narp" type="text" value="<?php echo $_POST['narp']?>" onKeyUp="return tabular(event,this)" style="width:100%" readonly></td>
					<td class="saludo1">.: ICBF:</td>
					<td><input id="icbf" name="icbf" type="text" value="<?php echo $_POST['icbf']?>" onKeyUp="return tabular(event,this)" style="width:100%" onChange="busquedas('1')" onDblClick="despliegamodal2('visible','1');" class="colordobleclik" autocomplete="off"/></td>
					<td colspan="2"><input id="nicbf" name="nicbf" type="text" value="<?php echo $_POST['nicbf']?>" onKeyUp="return tabular(event,this)" style="width:100%" readonly></td>
				</tr>
				<tr>
					<td class="saludo1">.: SENA:</td>
					<td><input id="sena" name="sena" type="text" value="<?php echo $_POST['sena']?>" onKeyUp="return tabular(event,this)" style="width:100%" onChange="busquedas('2')" onDblClick="despliegamodal2('visible','2');" class="colordobleclik" autocomplete="off" onDblClick="despliegamodal2('visible','2');" class="colordobleclik" autocomplete="off"/></td>
					<td colspan="2"><input id="nsena" name="nsena" type="text" value="<?php echo $_POST['nsena']?>"  onKeyUp="return tabular(event,this)" style="width:100%" readonly> </td>
					<td class="saludo1">.: Institutos Tecnicos:</td>
					<td><input id="iti" name="iti" type="text" value="<?php echo $_POST['iti']?>" onKeyUp="return tabular(event,this)" style="width:100%" onChange="busquedas('3')" onDblClick="despliegamodal2('visible','3');" class="colordobleclik" autocomplete="off"/></td>
					<td colspan="2"><input id="niti" name="niti" type="text" value="<?php echo $_POST['niti']?>" onKeyUp="return tabular(event,this)" style="width:100%" readonly> </td>
				</tr>
				<tr>
					<td class="saludo1">.: Caja de Compensacion:</td>
					<td><input id="cajas" name="cajas" type="text" value="<?php echo $_POST['cajas']?>" onKeyUp="return tabular(event,this)" style="width:100%" onChange="busquedas('4')" onDblClick="despliegamodal2('visible','4');" class="colordobleclik" autocomplete="off"/></td>
					<td colspan="2"><input id="ncajas" name="ncajas" type="text" value="<?php echo $_POST['ncajas']?>" onKeyUp="return tabular(event,this)" style="width:100%" readonly></td>
					<td class="saludo1">.: ESAP:</td>
					<td><input id="esap" name="esap" type="text" value="<?php echo $_POST['esap']?>" onKeyUp="return tabular(event,this)" style="width:100%" onChange="busquedas('5')" onDblClick="despliegamodal2('visible','5');" class="colordobleclik" autocomplete="off"/></td>
					<td colspan="2"><input id="nesap" name="nesap" type="text" value="<?php echo $_POST['nesap']?>" onKeyUp="return tabular(event,this)" style="width:100%" readonly></td>
				</tr>    
			</table>
			<input type="hidden" name="maximo" id="maximo" value="<?php echo $_POST['maximo'] ?>"/>
			<input type="hidden" name="minimo" id="minimo" value="<?php echo $_POST['minimo'] ?>"/>
			<input type="hidden" name="id" id="id" value="<?php echo $_POST['id']?>"/>

			<input type="hidden" name="banbus" id="banbus" value=""/>
			<input type="hidden" name="oculto" id="oculto" value="1">
			<?php
			if($_POST['banbus']!='')
				{
					switch ($_POST['banbus']) 
					{ 
						case '1':	
							$nresul=buscatercero($_POST['icbf']);
							if($nresul!='')
							{echo"<script>document.getElementById('nicbf').value='$nresul';</script>";}
							else
							{echo"<script>document.getElementById('valfocus').value='1';despliegamodalm('visible','2','Documento Incorrecto');</script>";}break;
						case '2':	
							$nresul=buscatercero($_POST['sena']);
							if($nresul!='')
							{echo"<script>document.getElementById('nsena').value='$nresul';</script>";}
							else
							{echo"<script>document.getElementById('valfocus').value='2';despliegamodalm('visible','2','Documento Incorrecto');</script>";}break;
						case '3':	
							$nresul=buscatercero($_POST['iti']);
							if($nresul!='')
							{echo"<script>document.getElementById('niti').value='$nresul';</script>";}
							else
							{echo"<script>document.getElementById('valfocus').value='3';despliegamodalm('visible','2','Documento Incorrecto');</script>";}break;
						case '4':	
							$nresul=buscatercero($_POST['cajas']);
							if($nresul!='')
							{echo"<script>document.getElementById('ncajas').value='$nresul';</script>";}
							else
							{echo"<script>document.getElementById('valfocus').value='4';despliegamodalm('visible','2','Documento Incorrecto');</script>";}break;
						case '5':	
							$nresul=buscatercero($_POST['esap']);
							if($nresul!='')
							{echo"<script>document.getElementById('nesap').value='$nresul';</script>";}
							else
							{echo"<script>document.getElementById('valfocus').value='5';despliegamodalm('visible','2','Documento Incorrecto');</script>";}break;
						case '6':	
							$nresul=buscatercero($_POST['arp']);
							if($nresul!='')
							{echo"<script>document.getElementById('narp').value='$nresul';document.getElementById('narp').focus();</script>";}
							else
							{echo"<script>document.getElementById('valfocus').value='6';despliegamodalm('visible','2','Documento Incorrecto');</script>";}break;
					}
				}
				if($_POST['oculto']=="2")
				{
					if($_POST['swauxali']=="" || $_POST['swauxali']=="N"){$valswauxali='N';}
					else{$valswauxali='S';}
					if($_POST['swauxtra']=="" || $_POST['swauxtra']=="N"){$valswauxtra='N';}
					else{$valswauxtra='S';}
					$sqlr="UPDATE admfiscales SET uvt='".$_POST['uvt']."', salario='".$_POST['salario']."', transporte = '".$_POST['transporte']."', alimentacion='".$_POST['alimentacion']."', bfsol='".$_POST['bfsol']."', balimentacion='".$_POST['balimentacion']."',btransporte='".$_POST['btransporte']."', icbf='".$_POST['icbf']."', sena='".$_POST['sena']."', iti='".$_POST['iti']."', cajas='".$_POST['cajas']."', esap='".$_POST['esap']."', indiceinca='".$_POST['arp']."',anauxalim='$valswauxali', anauxtrans='$valswauxtra' WHERE vigencia='".$_POST['vigencia']."' ";
					if (!mysqli_query($linkbd,$sqlr))
					{echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD admfiscales');</script>";}
					else {echo"<script>despliegamodalm('visible','3','Se ha Actualizado La informacion a la Vigencia $_POST[vigencia]');</script>";}
					$_POST['oculto']="1";
				}
			?>
		</form>
		<div id="bgventanamodal2">
			<div id="ventanamodal2">
				<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
			</div>
		</div>
	</body>
</html>
