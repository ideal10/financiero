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
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
		<link href="css/style.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			var anterior;
			function ponprefijo(dato1, dato2, dato3, dato4, dato5, dato6){ 
				parent.document.form2.idcomp.value = dato1;
				parent.document.form2.valor.value = dato2;
				parent.document.form2.fechaComp.value = dato3;
				parent.document.form2.idAux.value = dato4;
				parent.document.form2.vigAux.value = dato5;
				parent.document.form2.origenAux.value = dato6;
				parent.despliegamodal2("hidden");
				parent.document.form2.submit();
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<form action="" method="post" enctype="multipart/form-data" name="form2">
			<?php if($_POST['oculto'] == ""){$_POST['numpos'] = 0;$_POST['numres'] = 10;$_POST['nummul'] = 0;}?>
			<table  class="inicio" >
				<tr>
					<td class="titulos" colspan="4">:: Buscar Traslados Internos</td>
					<td class="cerrar" style="width:7%" onClick="parent.despliegamodal2('hidden');">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1">:: Nombre:</td>
					<td><input name="nombre" type="text" value="" size="40"></td>
					<td class="saludo1">:: Codigo:</td>
					<td>
						<input name="documento" type="text" id="documento" value="">
						<input type="button" name="bboton" onClick="limbusquedas();" value="&nbsp;&nbsp;Buscar&nbsp;&nbsp;" />
					</td>
				</tr>
			</table> 
			<input type="hidden" name="oculto" id="oculto" value="1">
			<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres'];?>"/>
			<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos'];?>"/>
			<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul'];?>"/>
			<?php
				$crit1 = " ";
				$crit2 = " ";
				if ($_POST['documento'] != ""){$crit1 = "AND codcargo LIKE '%".$_POST['numero']."%'";}
				if ($_POST['nombre'] != ""){$crit2 = "AND nombrecargo LIKE '%".$_POST['nombre']."%'";}
				
				/* $sqlr = "SELECT id_trasladocab, valor, fecha FROM tesotraslados WHERE tipo_traslado = 'INT' AND estado = 'S' ORDER BY id_trasladocab DESC;"; */
				$sqlr = "SELECT id_trasladocab, valor, fecha FROM tesotraslados WHERE estado = 'S' ORDER BY id_trasladocab DESC;";
				$resp = mysqli_query($linkbd,$sqlr);
				$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$con = 1;
				
				echo "
				<table class='tablamv'>
					<thead>
						<tr>
							<th colspan='3' class='titulos'>.: Resultados Busqueda: ".$_POST['numtop']."</th>
						</tr>
						<tr>
							<th class='titulos2' width='5%'>No</th>
							<th class='titulos2' width='8%'>Código</th>
							<th class='titulos2' width='70%'>Concepto</th>
							<th class='titulos2' >Valor</th>
						</tr>
					</thead>
					<tbody style='max-height: 70vh;' id='divdet'>";
				$iter = 'saludo1a';
				$iter2 = 'saludo2';
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_assoc($resp) : null){
					$vid = $row['id_trasladocab'];
					$vvalor = $row['valor'];
					$vfecha = $row['fecha'];
					
					$sql1 = "SELECT concepto, id_comp, vigencia, origen FROM tesotraslados_cab WHERE id_consignacion = '$vid'";
					$res1 = mysqli_query($linkbd,$sql1);
					$row1 = $res1 instanceof \mysqli_result ? mysqli_fetch_assoc($res1) : null;
					$vnconcepto = $row1['concepto'];
					$vidaux = $row1['id_comp'];
					$vvigencia = $row1['vigencia'];
					$vorigen = $row1['origen'];

					echo" 
					<tr class='$iter' onClick=\"javascript:ponprefijo('$vid', '$vvalor', '$vfecha', '$vidaux', '$vvigencia', '$vorigen')\" >
						<td width='5%'>$con</td>
						<td width='8%'>$vid</td>
						<td width='70%'>$vnconcepto</td>
						<td >$vvalor</td>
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
