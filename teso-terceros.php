<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesorer&iacute;a</title>
		<link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="JQuery/alphanum/jquery.alphanum.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function guardar()
			{
				if (document.getElementById('persona').value!="-1")
				{
					if (document.getElementById('persona').value=="1")
					{
						var validacion00=document.getElementById('documento').value;
						var validacion01=document.getElementById('razonsocial').value;
						var validacion02=document.getElementById('direccion').value;
						var validacion03=document.getElementById("contribuyente");
						var validacion04=document.getElementById("proveedor");
						var validacion05=document.getElementById("empleado");
						if(!validacion03.checked){var valcheck01="0";}
						else {var valcheck01="1";}
						if(!validacion04.checked){var valcheck02="0";}
						else {var valcheck02="1";}
						if(!validacion05.checked){var valcheck03="0";}
						else {var valcheck03="1";}
						if((validacion00.trim()!='')&&(validacion01.trim()!='')&&(validacion02.trim()!='')&&(document.getElementById('mnpio').value!="-1")&&((valcheck01=="1")||(valcheck02=="1")||(valcheck03=="1")))
						{despliegamodalm('visible','4','Esta Seguro de Guardar','1');}
						else {despliegamodalm('visible','2','Falta informacion para Crear el Tercero');}
					}
					else
					{
						var validacion00=document.getElementById('documento').value;
						var validacion01=document.getElementById('apellido1').value;
						var validacion06=document.getElementById('nombre1').value;
						var validacion02=document.getElementById('direccion').value;
						var validacion03=document.getElementById("contribuyente");
						var validacion04=document.getElementById("proveedor");
						var validacion05=document.getElementById("empleado");
						if(!validacion03.checked){var valcheck01="0";}
						else {var valcheck01="1";}
						if(!validacion04.checked){var valcheck02="0";}
						else {var valcheck02="1";}
						if(!validacion05.checked){var valcheck03="0";}
						else {var valcheck03="1";}
						if((validacion06.trim()!='')&&(validacion00.trim()!='')&&(validacion01.trim()!='')&&(validacion02.trim()!='')&&(document.getElementById('mnpio').value!="-1")&&((valcheck01=="1")||(valcheck02=="1")||(valcheck03=="1")))
						{despliegamodalm('visible','4','Esta Seguro de Guardar','1');}
						else {despliegamodalm('visible','2','Falta informacion para Crear el Tercero');}
					}
				}
				else {despliegamodalm('visible','2','Falta informacion para Crear el Tercero');}
 			}
			function validar(formulario){document.form2.action="teso-terceros.php";document.form2.submit();}
			function buscater(e){if (document.form2.documento.value!=""){document.form2.bt.value='1';document.form2.submit();}}
			function despliegamodalm(_valor,_tip,mensa,pregunta)
			{
				document.getElementById("bgventanamodalm").style.visibility=_valor;
				if(_valor=="hidden")
				{
					document.getElementById('ventanam').src="";
					if(document.getElementById('valfocus').value=="2")
					{
						document.getElementById('valfocus').value='1';
						document.getElementById('documento').focus();
					}
				}
				else
				{
					switch(_tip)
					{
						case "1":
							document.getElementById('ventanam').src="ventana-mensaje1.php?titulos="+mensa;break;
						case "2":
							document.getElementById('ventanam').src="ventana-mensaje3.php?titulos="+mensa;break;
						case "3":
							document.getElementById('ventanam').src="ventana-mensaje2.php?titulos="+mensa;break;
						case "4":
							document.getElementById('ventanam').src="ventana-consulta1.php?titulos="+mensa+"&idresp="+pregunta;break;	
					}
				}
			}
			function funcionmensaje(){document.location.href = "teso-terceros.php";}
			function respuestaconsulta(pregunta)
			{
				switch(pregunta)
				{
					case "1":
						document.form2.oculto.value="2";
						document.form2.submit();
						break;
				}
			}

			function despliegaModalBancos(_valor) {

				document.getElementById('bgventanamodal2').style.visibility = _valor;

				if(_valor == 'hidden') {
                    document.getElementById('ventana2').src = '';
                }
				else {
                    document.getElementById('ventana2').src = "teso-ventanaBancos.php";
				}
			}

			function agregaCuentaTercero() {
				
				if (document.form2.tipoCuenta.value != "" && document.form2.nombreBanco.value != "" && document.form2.codigoBanco.value != "" && form2.numeroCuenta.value != "") {

					document.form2.agregadet.value = 1;
					document.form2.submit();
				}
				else {
					despliegamodalm('visible','2','Falta informacion para agregar cuenta de bancaria');
				}
			}

			function eliminarCuenta(posicion) {
				if (confirm("Esta Seguro de Eliminar"))
				{
					document.form2.elimina.value = posicion;
					document.form2.submit();
				}
			}
 		</script>
	</head>
	<body>
        <IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
        <span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
  				<td colspan="3" class="cinta">
					<a onClick="location.href='teso-terceros.php'" class="mgbt"><img src="imagenes/add.png"  title="Nuevo" /></a>
					<a onClick="guardar()" class="mgbt"><img src="imagenes/guarda.png"  title="Guardar" /></a>
					<a onClick="location.href='teso-buscaterceros.php'"  class="mgbt"><img src="imagenes/busca.png"  title="Buscar" /></a>
					<a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
					<a onClick="<?php echo paginasnuevas("teso");?>" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
				</td>
          	</tr>
     	</table>
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"> 
                </IFRAME>
            </div>
        </div>

		
 		<form name="form2" method="post" action="">

			<?php
				if ($_POST['oculto'] == "") { 

					$_POST['tabgroup1'] = 1;
				}

				if ($_POST['agregadet'] == '1') {

					$_POST['tabgroup1'] = 2;

					//Validacion de cuenta existente
					$tipoCuenta = "";
					$codigoBanco = "";
					$numeroCuenta = "";
					$validacion = 0;

					$tipoCuenta = $_POST['tipoCuenta'];
					$codigoBanco = $_POST['codigoBanco'];
					$numeroCuenta = $_POST['numeroCuenta'];

					// $sqlCuentas = "SELECT count(id) FROM teso_cuentas_terceros WHERE tipo_cuenta = '$tipoCuenta' AND codigo_banco = '$codigoBanco' AND numero_cuenta = '$numeroCuenta'";
					// $resCuentas = mysqli_query($linkbd, $sqlCuentas);
					// $rowCuentas = mysqli_fetch_row($resCuentas);

					// if ($rowCuentas == null) {
					// 	$validacion = 0;
					// }
					// else {
					// 	$validacion = $rowCuentas[0];
					// }

					$_POST['tipoCuentas'][] = $_POST['tipoCuenta'];
					$_POST['nombreBancos'][] = $_POST['nombreBanco'];
					$_POST['codigoBancos'][] = $_POST['codigoBanco'];
					$_POST['numeroCuentas'][] = $_POST['numeroCuenta'];

					$_POST['tipoCuenta'] = "";
					$_POST['nombreBanco'] = "";
					$_POST['codigoBanco'] = "";
					$_POST['numeroCuenta'] = "";
					
					// if ($validacion == 0) {

						
					// }
					// else {
					// 	echo"<script>despliegamodalm('visible','2','No puede haber cuentas repetidas en el sistema');</script>";
					// }
				}

				if ($_POST['elimina'] != "") {

					$_POST['tabgroup1'] = 2;
					$posi=$_POST['elimina'];

					unset($_POST['tipoCuentas'][$posi]);
					unset($_POST['nombreBancos'][$posi]);
					unset($_POST['codigoBancos'][$posi]);
					unset($_POST['numeroCuentas'][$posi]);
					
					$_POST['tipoCuentas']= array_values($_POST['tipoCuentas']); 
					$_POST['nombreBancos']= array_values($_POST['nombreBancos']); 
					$_POST['codigoBancos']= array_values($_POST['codigoBancos']); 
					$_POST['numeroCuentas']= array_values($_POST['numeroCuentas']); 

					$_POST['elimina'] = "";
				}

				switch($_POST['tabgroup1'])
				{
					case 1:	
						$check1='checked';
					break;

					case 2:	
						$check2='checked';
					break;
				}
			?>

			<div class="tabsmeci" style="height:77%; width:99.6%" >
				<div class="tab" >
					<input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1;?>/>
					<label for="tab-1">Información General</label>

					<div class="content" style="overflow:hidden;">
						<table class="inicio" align="center" >
							<tr>
								<td class="titulos" colspan="5">.: Agregar Terceros</td>
								<td class="cerrar" style='width:7%'><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
							</tr>
							<tr>
								<td class="saludo1" style="width:3.5cm;">.: Tipo Persona:</td>
								<td style="width:30%">
									<select name="persona" id="persona" style="width:30%;" onChange="validar()">
										<option value="-1">...</option>
										<?php
											$sqlr="SELECT * FROM personas WHERE estado='1'";
											$resp = mysqli_query($linkbd, $sqlr);
											while ($row =mysqli_fetch_row($resp)) 
											{
												if("$row[0]"==$_POST['persona']){echo "<option value='$row[0]' SELECTED>$row[1]</option>";}
												else {echo "<option value='$row[0]'>$row[1]</option>";}	  
											}
										?>
									</select>
								</td>
								<td class="saludo1" style="width:3.5cm;">.: Regimen:</td>
								<td style="width:30%">
									<select name="regimen" id="regimen" style="width:44%;">
										<?php
											$sqlr="Select * from regimen where estado='1' order by id_regimen";
											$resp = mysqli_query($linkbd, $sqlr);
											while ($row = mysqli_fetch_row($resp)) 
											{
												if("$row[0]"==$_POST['regimen']){echo "<option value='$row[0]' SELECTED>$row[1]</option>";}
												else {echo "<option value='$row[0]'>$row[1]</option>";}	  
											} 
										?>
									</select>
								</td>
								<td rowspan="10" colspan="2"  style="background:url(imagenes/useradd02.png); background-repeat:no-repeat; background-position:right; background-size: 80% 80%"> </td>
							</tr>
							<tr>
								<td class="saludo1">.: Tipo Doc:</td>
								<td>
									<select name="tipodoc" id="tipodoc" style="width:30%;">
										<?php
											$sqlr="Select docindentidad.id_tipodocid,docindentidad.nombre from  docindentidad, documentopersona where docindentidad.estado='1' and documentopersona.persona='$_POST[persona]' and documentopersona.tipodoc=docindentidad.id_tipodocid";
											$resp = mysqli_query($linkbd, $sqlr);
											while ($row = mysqli_fetch_row($resp)) 
											{
												if("$row[0]"==$_POST['tipodoc']){echo "<option value='$row[0]' SELECTED>$row[1]</option>";}
												else {echo "<option value='$row[0]'>$row[1]</option>";}  
											}
										?>
									</select>
								</td>
								<td class="saludo1">.: Documento:</td>
								<td><input type="text" name="documento" id="documento" value="<?php echo $_POST['documento']?>" onBlur="buscater(event)"  onKeyUp="return tabular(event,this)" style="width:35%;"/>&nbsp;-&nbsp;<input type="text" name="codver" id="codver" value="<?php echo $_POST['codver']?>" style="width:6%;" readonly/></td>
							</tr>
							<tr>
								<td class="saludo1">.: Primer Apellido:</td>
								<td><input type="text" name="apellido1" id="apellido1" value="<?php echo $_POST['apellido1']?>" style="width:98%;" onKeyUp="return tabular(event,this)" /></td>
								<td class="saludo1">.: Segundo Apellido:</td>
								<td><input type="text" name="apellido2" id="apellido2" value="<?php echo $_POST['apellido2']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>
							</tr>
							<tr>
								<td class="saludo1">.: Primer Nombre:</td>
								<td><input type="text" name="nombre1" id="nombre1" value="<?php echo $_POST['nombre1']?>" style="width:98%;" onKeyUp="return tabular(event,this)"/></td>
								<td class="saludo1">.: Segundo Nombre:</td>
								<td><input type="text" name="nombre2" id="nombre2" value="<?php echo $_POST['nombre2']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>
							</tr>
							<tr>
								<td class="saludo1">.: Razon Social:</td>
								<td colspan="3"><input type="text" name="razonsocial" id="razonsocial"  value="<?php echo $_POST['razonsocial']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>	
							</tr>  
							<tr>
								<td class="saludo1">.: Direccion:</td>
								<td colspan="3"><input type="text" name="direccion" id="direccion" value="<?php echo $_POST['direccion']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>
							</tr>
							<tr>
								<td class="saludo1">.: Telefono:</td>
								<td><input type="text" name="telefono" id="telefono" value="<?php echo $_POST['telefono']?>" style="width:98%;" onKeyUp="return tabular(event,this)"/></td>
								<td class="saludo1">.: Celular:</td>
								<td><input type="text" name="celular" id="celular" value="<?php echo $_POST['celular']?>" style="width:100%;" onKeyUp="return tabular(event,this)"/></td>
							</tr>  
							<tr>
								<td class="saludo1">.: E-mail:</td>
								<td><input type="text" name="email" id="email" value="<?php echo $_POST['email']?>" style="width:98%;" onKeyUp="return tabular(event,this)"></td>
								<td class="saludo1">.: Pagina Web:</td>
								<td><input type="text" name="web" id="web" value="<?php echo $_POST['web']?>" style="width:100%;" onKeyUp="return tabular(event,this)"></td>
							</tr> 
							<tr>
								<td class="saludo1">:: Dpto :</td>
								<td>
									<select name="dpto" id="dpto" onChange="validar()">
										<option value="-1">:::: Seleccione Departamento :::</option>
										<?php
											$sqlr="Select * from danedpto order by nombredpto";
											$resp = mysqli_query($linkbd, $sqlr);
											while ($row = mysqli_fetch_row($resp)) 
											{
												if($row[1]==$_POST['dpto']){echo "<option value=$row[1] SELECTED>$row[2]</option>";}
												else {echo "<option value=$row[1]>$row[2]</option>";}  
											}
										?>
									</select>
								</td>
								<td class="saludo1">:: Municipio :</td>
								<td>
									<select name="mnpio" id="mnpio">
										<option value="-1">:::: Seleccione Municipio ::::</option>
										<?php
											$sqlr="Select * from danemnpio where  danemnpio.danedpto='$_POST[dpto]' order by nom_mnpio";
											$resp = mysqli_query($linkbd, $sqlr);
											while ($row = mysqli_fetch_row($resp)) 
											{
												if($row[2]==$_POST['mnpio']){echo "<option value=$row[2] SELECTED>$row[3]</option>";}
												echo "<option value=$row[2]>$row[3]</option>";	  
											}
										?>        
									</select> 
								</td>
							</tr> 
							<tr style="height:22px;">
								<td class="saludo1">.: Tipo Tercero:</td>
								<td colspan="3"  > 
									:: Contribuyente:&nbsp;<input type="checkbox" name="contribuyente" id="contribuyente" class="defaultcheckbox" value="1" <?php if(isset($_REQUEST['contribuyente'])){echo "checked";} ?>/>&nbsp;&nbsp;
									:: Proveedor:&nbsp;<input type="checkbox" name="proveedor" id="proveedor" class="defaultcheckbox" value="1"  <?php if(isset($_REQUEST['proveedor'])){echo "checked";} ?>/>&nbsp;&nbsp; 
									:: Empleado:&nbsp;<input type="checkbox" name="empleado" id="empleado" class="defaultcheckbox" value="1"  <?php if(isset($_REQUEST['empleado'])){echo "checked";} ?>/>
								</td>    
							</tr>               
						</table>
					</div>
				</div>

				<div class="tab">
					<input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2;?> >
					<label for="tab-2">Información Bancaria</label>

					<div class="content" style="overflow:hidden;">
						<table class="inicio" align="center" >
							<tr>
								<td class="titulos" colspan="7">.: Agregar cuenta bancaria</td>
								<td class="cerrar" style='width:7%'><a onClick="location.href='teso-principal.php'">&nbsp;Cerrar</a></td>
								<input type="hidden" name="agregadet" id="agregadet" value="0">
							</tr>

							<tr>
								<td class="saludo1">.: Tipo cuenta:</td>
								<td>
									<select name="tipoCuenta" id="tipoCuenta" style="width: 95%;">
										<option value="Corriente" <?php if($_POST['tipoCuenta']=='corriente') echo "SELECTED"; ?>>Corriente</option>
										<option value="Ahorros" <?php if($_POST['tipoCuenta']=='ahorros') echo "SELECTED"; ?>>Ahorros</option>
									</select>
								</td>

								<td class="saludo1">.: Banco:</td>
								<td>
									<input type="text" name="nombreBanco" id="nombreBanco" value="<?php echo $_POST['nombreBanco'] ?>" ondblclick="despliegaModalBancos('visible')" class="colordobleclik" style="width: 95%;" readonly>

									<input type="hidden" name="codigoBanco" id="codigoBanco" value="<?php echo $_POST['codigoBanco'] ?>">
								</td>

								<td class="saludo1">:. Número de cuenta:</td>
								<td>
									<input type="text" name="numeroCuenta" id="numeroCuenta" value="<?php echo $_POST['numeroCuenta'] ?>" style="width: 95%;" maxlength="20" autocomplete="off">
								</td>

								<td>
									<input type="button" name="bboton" onclick="agregaCuentaTercero()" value="Agregar cuenta" />
								</td>
							</tr>
						</table>

						<table class="inicio">
							<tr>
								<td class="titulos" colspan="6">Detalle cuentas bancarias</td>
							</tr>

							<tr style="text-align: center;">
								<td class="titulos2">Tipo Cuenta</td>
								<td class="titulos2">Banco</td>
								<td class="titulos2">Número cuenta</td>
								<td class="titulos2">
									<img src="imagenes/del.png" >
									<input type='hidden' name='elimina' id='elimina'>
								</td>
							</tr>

							<?php 
								for ($x=0;$_POST['numeroCuentas'] != null && $x< count($_POST['numeroCuentas']);$x++)
								{
									echo "
										<tr>
											<td class='saludo2'>
												<input name='tipoCuentas[]' value='".$_POST['tipoCuentas'][$x]."' type='text' size='18' readonly style='text-align: center; width: 99%;'>
											</td>
					
											<td class='saludo2'>
												<input name='codigoBancos[]' value='".$_POST['codigoBancos'][$x]."' type='hidden'>
												<input name='nombreBancos[]' value='".$_POST['nombreBancos'][$x]."' type='text' readonly style='text-align: center; width: 99%;'>
											</td>

											<td class='saludo2'>
												<input name='numeroCuentas[]' value='".$_POST['numeroCuentas'][$x]."' type='text' readonly style='text-align: center; width: 99%;'>
											</td>

											<td class='saludo2' style='text-align: center;'>
												<a href='#' onclick='eliminarCuenta($x)'>
												<img src='imagenes/del.png'></a>
											</td>
										</tr>
									";
								}	 
							?>
						</table>
					</div>
				</div>
			</div>

			<div id="bgventanamodal2">
				<div id="ventanamodal2">
					<IFRAME  src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
				</div>
			</div>

    		<input type="hidden" name="oculto" id="oculto" value="1"/> 
    		<input type="hidden" name="bt" id="bt" value="0"/>
            <input type="hidden" name="valfocus" id="valfocus" value="1"/> 
			<?php
 				//***** busca tercero
			 	if($_POST['bt']=='1')
			 	{
			  		$nresul=buscatercero($_POST['documento']);
			  		if($nresul!='')
			 		{			  
			  			echo"
			  				<script>
								despliegamodalm('visible','2','Ya Existe un Tercero con el No documento '+ document.getElementById('documento').value);
								document.getElementById('documento').value='';
								document.getElementById('valfocus').value='2';
			  				</script>";
			  		}
					else{echo"<script>codigover()</script>";}
			 	}	
				$valor=$_POST['persona'];
				switch ($valor) 
				{ 
   					case '1': 
						echo"
						<script>
								document.form2.nombre1.disabled = true;
								document.form2.nombre1.value = '';
								document.form2.nombre2.disabled = true;
								document.form2.nombre2.value = '';
								document.form2.apellido1.disabled = true;
								document.form2.apellido1.value = '';		
								document.form2.apellido2.disabled = true;
								document.form2.apellido2.value = '';		
								document.form2.razonsocial.disabled = false;	
								document.getElementById('nombre1').style.backgroundColor=668;
								document.getElementById('nombre2').style.backgroundColor=668;	
								document.getElementById('apellido1').style.backgroundColor=668;
								document.getElementById('apellido2').style.backgroundColor=668;
							</script>";
      					break;
   					case '2':
						echo" 
							<script>
								document.form2.nombre1.disabled = false;
								document.form2.nombre2.disabled = false;
								document.form2.apellido1.disabled = false;
								document.form2.apellido2.disabled = false;
								document.form2.razonsocial.disabled = true;
								document.form2.razonsocial.value = '';	
								document.getElementById('razonsocial').style.backgroundColor=668;
							</script>";	
      	 				break ;
   					default: 
				} 
				if($_POST['oculto']=='2')
				{
					$mxa=selconsecutivo('terceros','id_tercero');

					$sqlr="INSERT INTO terceros (id_tercero,nombre1,nombre2,apellido1,apellido2,razonsocial,direccion,telefono,celular,email,web, tipodoc,cedulanit,codver,depto,mnpio,persona,regimen,contribuyente,proveedor,empleado,estado) VALUES ('$mxa','$_POST[nombre1]','$_POST[nombre2]', '$_POST[apellido1]','$_POST[apellido2]','$_POST[razonsocial]','$_POST[direccion]','$_POST[telefono]','$_POST[celular]','$_POST[email]','$_POST[web]', $_POST[tipodoc],'$_POST[documento]','$_POST[codver]','$_POST[dpto]','$_POST[mnpio]',$_POST[persona],$_POST[regimen],'$_POST[contribuyente]', '$_POST[proveedor]','$_POST[empleado]','S')";
  					if (!mysqli_query($linkbd, $sqlr))
					{
						mysqli_query($linkbd, $sqlr);
						$e =mysqli_error($linkbd);
						echo"<script>despliegamodalm('visible','2','No se pudo ejecutar la petición: $e');</script>";
					}
  					else {
						
						for ($x=0;$x< count($_POST['numeroCuentas']);$x++) {

							$sqlCuentas = "INSERT INTO teso_cuentas_terceros (id_tercero, tipo_cuenta, codigo_banco, numero_cuenta) VALUES ('$mxa', '".$_POST['tipoCuentas'][$x]."', '".$_POST['codigoBancos'][$x]."', '".$_POST['numeroCuentas'][$x]."')";
							mysqli_query($linkbd, $sqlCuentas);
						}						
						echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
					}
 				}
			?>
            <script type="text/javascript">$('#apellido1,#apellido2,#nombre1,#nombre2').alphanum({allow: '*-_'});</script>
            <script type="text/javascript">$('#razonsocial').alphanum({allow: '&*-_'});</script>
            <script type="text/javascript">$('#direccion').alphanum({allow: '-'});</script>
            <script type="text/javascript">$('#email').alphanum({allow: '@_-.'});</script>
            <script type="text/javascript">$('#web').alphanum({allow: ':._-/&@'});</script>
            <script type="text/javascript">$('#telefono,#celular').alphanum({allow: '-',allowSpace: true, allowLatin: false});</script>
            <script type="text/javascript">$('#documento').numeric({allowThouSep: false,allowDecSep: false,allowMinus: false});</script>
		</form>
	</body>
</html>