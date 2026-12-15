<?php 
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=9">
		<title>:: Spid - Gestion Humana</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
		<link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			var anterior;
			function ponprefijo(dato1, dato2, dato3, dato4, dato5){
				if(document.form2.ncuenta.value == 1){
					parent.document.form2.bancov.value = dato1;
					parent.document.form2.nbanco.value = dato2;
					parent.document.form2.ter.value = dato3;
					parent.document.form2.cb.value = dato4;
					parent.document.form2.banco.value = dato5;
					
				} else {
					parent.document.form2.bancov2.value = dato1;
					parent.document.form2.nbanco2.value = dato2;
					parent.document.form2.ter2.value = dato3;
					parent.document.form2.cb2.value = dato4;
					parent.document.form2.banco2.value = dato5;
				}
				parent.despliegamodal2("hidden");
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<form action="" method="post" name="form2">
			<?php if($_POST['oculto'] == ""){
				$_POST['tipotras'] = $_GET['tt'];
				$_POST['ncuenta'] = $_GET['ncuenta'];
				$_POST['cc1'] = $_GET['cc1'];
				$_POST['cc2'] = $_GET['cc2'];
				$_POST['cuenta1'] = $_GET['cuenta1'];
				$_POST['conex'] = $_GET['conex'];
			}?>
			<table  class="inicio" >
				<tr>
					<td class="titulos" colspan="4">:: Buscar Cuentas bancarias</td>
					<td class="cerrar" style="width:7%" onClick="parent.despliegamodal2('hidden');">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1">:: Cuenta:</td>
					<td>
						<input name="cuenta" type="text" id="cuenta" value="<?php echo $_POST['cuenta'];?>">
						<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
					</td>
					
				</tr>
			</table> 
			<input type="hidden" name="oculto" id="oculto" value="1">
			<input type="hidden" name="tipotras" id="tipotras" value="<?php echo $_POST['tipotras'];?>"/>
			<input type="hidden" name="ncuenta" id="ncuenta" value="<?php echo $_POST['ncuenta'];?>"/>
			<input type="hidden" name="cc1" id="cc1" value="<?php echo $_POST['cc1'];?>"/>
			<input type="hidden" name="cc2" id="cc2" value="<?php echo $_POST['cc2'];?>"/>
			<input type="hidden" name="cuenta1" id="cuenta1" value="<?php echo $_POST['cuenta1'];?>"/>
			<input type="hidden" name="conex" id="conex" value="<?php echo $_POST['conex'];?>"/>
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			<?php
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['cuenta'] != ""){
					$crit1 = "AND T1.ncuentaban LIKE '%".$_POST['cuenta']."%'";
				}else{
					$crit1 = '';
				}
				if($_POST['ncuenta'] == '2' && \App\LegacyNumber::of($_POST['tipotras']) == 1){
					if ($_POST['cc1'] == $_POST['cc2']){
						$crit2 = "AND T1.cuenta <> '".$_POST['cuenta1']."'";
					} else {
						$crit2 = '';
					}
				} else {
					$crit2 = '';
				}
				
				$sqlr = "SELECT T1.estado, T1.cuenta, T1.ncuentaban, T1.tipo, T2.razonsocial, T1.tercero FROM tesobancosctas AS T1 INNER JOIN terceros AS T2 ON T1.tercero = T2.cedulanit INNER JOIN cuentasnicsp AS T3 ON T3.cuenta = T1.cuenta WHERE T1.estado = 'S' $crit1 $crit2";
				if(\App\LegacyNumber::of($_POST['tipotras']) == 1){ 
					$resp = mysqli_query($linkbd,$sqlr);
				} else if($_POST['ncuenta'] == '1'){
					$resp = mysqli_query($linkbd,$sqlr);
				} else {
					$redcx = \App\TenantNetwork::members(['code' => (string) $_POST['conex']])[0] ?? null;
					$rowcx = $redcx === null ? null : [$redcx['codigo'], $redcx['base'], $redcx['nombre'], $redcx['usuario']];
					$linkmulti = conectar_Multi($rowcx[1], $rowcx[3]);
					$linkmulti->set_charset("utf8");
					$resp = mysqli_query($linkmulti, $sqlr);
				}
				$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$con = 1;
				echo "
				<table class='tablamv' >
					<thead>
						<tr>
							<th colspan='3' class='titulos'>.: Resultados Busqueda:</th>
						</tr>
						<tr><th colspan='3'>Centro Costo Encontrados: ".$_POST['numtop']."</th></tr>
						<tr>
							<th class='titulos2' width='10%'>No</th>
							<th class='titulos2' width='40%'>Cuenta</th>
							<th class='titulos2'>Banco</th>
							
						</tr>
					</thead>
					<tbody style='max-height: 70vh;' id='divdet'>";	
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_assoc($resp) : null){
					$cuenta = $row['ncuentaban']." - Cuenta ".$row['tipo'];
					$banco = $row['razonsocial'];
					$tercero = $row['tercero'];
					$ncuenta = $row['ncuentaban'];
					$vcuenta = $row['cuenta'];
					echo" 
					<tr class='$iter' onClick=\"javascript:ponprefijo('$cuenta', '$banco', '$tercero', '$ncuenta', '$vcuenta')\" >
						<td width='10%'>$con</td>
						<td width='40%'>$cuenta</td>
						<td>$banco</td>
					</tr>";
					$aux = $iter;
					$iter = $iter2;
					$iter2 = $aux;
					$con++;
				}
				echo"
					</tbody>
				</table>";
			?>
			<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop'];?>"/>
		</form>
	</body>
</html>
