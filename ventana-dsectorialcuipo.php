<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require 'comun.inc';
	require 'funciones.inc';
	$linkbd=conectar_v7();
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
		<title>:: SieS</title>
		<link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
		<link href="sweetalert2/dist/sweetalert2.min.css" rel="stylesheet" />
		<script src="sweetalert2/dist/sweetalert2.min.js"></script>
		<script type="text/javascript" src="css/calendario.js"></script>
		<script type="text/javascript" src="css/programas.js"></script>
		<script>
			function guardar (){
				Swal.fire({
					icon: 'question',
					title: '¿Seguro que desea guardar?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed){
							document.form2.oculto.value = 2; 
							document.form2.submit();
						}
						else if (result.isDenied){
							Swal.fire({
								icon: 'info',
								title: 'No se guardo la información',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			}
			function agregar(){
				if(document.getElementById('dsectorial').value != "" && document.getElementById('desEsp').value != "" && document.getElementById('tNorma').value != "" && document.getElementById('dfuentes').value != "" && document.getElementById('numnorma').value != "" && document.getElementById('porcentaje').value != ""){
					document.form2.oculto.value = "4";
					document.form2.submit();
				}else {
					Swal.fire({
						icon: 'error',
						title: 'Error!',
						text: 'Faltan datos para poder agregar',
						confirmButtonText: 'Continuar',
						confirmButtonColor: '#FF121A',
						timer: 2500
					});
				}
			}
			function eliminar(variable){
				Swal.fire({
					icon: 'question',
					title: '¿Seguro que quiere eliminar?',
					showDenyButton: true,
					confirmButtonText: 'Guardar',
					confirmButtonColor: '#01CC42',
					denyButtonText: 'Cancelar',
					denyButtonColor: '#FF121A',
				}).then(
					(result) => {
						if (result.isConfirmed){
							document.getElementById('elimina').value = variable;
							document.form2.oculto.value="3";
							document.form2.submit();
						}
						else if (result.isDenied){
							Swal.fire({
								icon: 'info',
								title: 'No se elimino',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 2500
							});
						}
					}
				)
			}
		</script> 
		<?php titlepag();?>
	</head>
	<body>
		<form name="form2" method="post">
			<?php
				if($_POST['oculto']==""){
					$_POST['ncuenta'] = $_GET['cuenta'];
					$sql = "SELECT cuenta, detalle_sectorial FROM ccpecuentastiponormas_cab WHERE cuenta = '".$_POST['ncuenta']."'";
					$res = mysqli_query($linkbd,$sql);
					$_POST['nuevodoc'] = mysqli_num_rows($res);
					if($_POST['nuevodoc'] > 0){
						$row = mysqli_fetch_row($res);
						$_POST['dsectorial'] = $row[1];
						$sqld = "SELECT aplicade, tiponorma, numeronorma, fechanorma, detalle_sectorial, fuentes, porcentaje FROM ccpecuentastiponormas WHERE cuenta = '".$_POST['ncuenta']."'";
						$resd = mysqli_query($linkbd,$sqld);
						while ($rowd = mysqli_fetch_row($resd)){
							$_POST['vddestiesp'][] = $rowd[0];
							$_POST['dvtipnorma'][] = $rowd[1];
							$_POST['dvfuentes'][] = $rowd[5];
							$_POST['dvnnorma'][] = $rowd[2];
							$_POST['dvfecha'][] = $rowd[3];
							$_POST['dvprocentaje'][] = $rowd[6];
							switch($rowd[1]) {
								case 0: $_POST['dvtipnormaxx'][] = '0 - NO APLICA';break;
								case 1: $_POST['dvtipnormaxx'][] = '1 - DECRETO';break;
								case 2: $_POST['dvtipnormaxx'][] = '2 - ACUERDO';break;
								case 3: $_POST['dvtipnormaxx'][] = '3 - ORDENANZA';break;
								case 4: $_POST['dvtipnormaxx'][] = '4 - RESOLUCION';break;
								case 5: $_POST['dvtipnormaxx'][] = '5 - LEY';break;
							}
							switch($rowd[5]) {
								case '1.2.2.0.00': $_POST['dvfuentesxx'][] = '1.2.2.0.00 Ingresos corrientes de destinación especifica por acto administrativo';break;
								case '1.3.3.3.15': $_POST['dvfuentesxx'][] = '1.3.3.3.15 R.B. Sobretasa Bomberil';break;
								case '1.2.3.4.02': $_POST['dvfuentesxx'][] = '1.2.3.4.02 ICLD LEY 99 - Destino Ambiental';break;
								case '1.2.3.1.05': $_POST['dvfuentesxx'][] = '1.2.3.1.05 Impuesto - IMPUESTO - SOBRETASA POR EL ALUMBRADO PUBLICO';break;
							}
						}
					}
				}
			?>
			<table class="inicio ancho" style="width:99.5%">
				<tr>
					<td class="titulos" colspan="6">:: Informacion Normas</td>
					<td class="cerrar" style="width:7%;"><a onClick="window.close();">&nbsp;Cerrar</a></td>
				</tr>
				<tr>
					<td class="tamano01" style='width:2.5cm;'>:: Cuenta:</td>
					<td colspan="3"><input type="input" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'];?>" style='width:100%;' readonly/></td>
					<td >
				</tr>
				<tr>
					<td class="tamano01">Detalle Sectorial:</td>
					<td colspan="3">
						<select name="dsectorial" id="dsectorial" style="width:100%;height:30px;">
							<option value="">Seleccione ....</option>
							<option value="0" <?php if ($_POST['dsectorial'] == '0') echo "selected" ?>>0 - NO APLICA </option>
						
						</select>
					</td>
				</tr>
			</table> 
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<input type="hidden" name="nuevodoc" id="nuevodoc" value="<?php echo $_POST['nuevodoc']; ?>"/>
		
			<input type='hidden' name='elimina' id='elimina'/>
			<?php
				if($_POST['oculto'] == 2){
					if($_POST['nuevodoc'] == 0){
						
						$sqlr = "INSERT INTO ccpecuentastiponormas_cab(cuenta, detalle_sectorial, estado) VALUES ('".$_POST['ncuenta']."', '".$_POST['dsectorial']."', 'S')";
						mysqli_query($linkbd,$sqlr);
					}else{
						$sqlr = "UPDATE ccpecuentastiponormas_cab SET detalle_sectorial = '".$_POST['dsectorial']."' WHERE cuenta = '".$_POST['ncuenta']."'";
						mysqli_query($linkbd,$sqlr);
					}
					echo"
						<script>
							Swal.fire({
								icon: 'success',
								title: 'Se guardo con exito  la información de la cuenta N°:".$_POST['ncuenta']."',
								confirmButtonText: 'Continuar',
								confirmButtonColor: '#FF121A',
								timer: 3000
							});
						</script>";
				}
			?>
		</form>
	</body>
</html>
