<?php 
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require"comun.inc";
	require"funciones.inc";
	session_start();
	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8">
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
		<title>:: SPID Calidad</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css">
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function ponprefijo(pref,opc,objeto,nobjeto,nfoco){
				parent.document.getElementById(''+objeto).value = pref ;
				parent.document.getElementById(''+nobjeto).value = opc ;
				parent.despliegamodal2("hidden");
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<form name="form2" method="post">
			<?php
				if($_POST['oculto'] == ""){
					$_POST['vtipo'] = $_GET['tipo'];
				}
			?>
			<table  class="inicio ancho" style="width:99.4%;" >
				<tr>
					<td class="titulos" colspan="4">:: Buscar Tercero</td>
					<td class="cerrar" style="width:7%" onClick="parent.despliegamodal2('hidden');">Cerrar</td>
				</tr>
				<tr>
					<td class="saludo1" style="width:4cm;">Documento o Nombre:</td>
					<td >
						<input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre'];?>" style="width:60%;"/>
						<em name="bboton" class="botonflecha" onClick="limbusquedas();" >Buscar</em>
					</td>
				</tr>
			</table> 
			<input type="hidden" name="oculto" id="oculto" value="1"/>
			<input type="hidden" name="vtipo" id="vtipo" value="<?php echo $_POST['vtipo']?>"/>
			<div class="subpantalla" style="height:83.5%; width:99%; overflow-x:hidden;">
				<?php
					$crit1=" ";
					$crit2=" ";
					if ($_POST['nombre'] != "")
					{$crit1="AND concat_ws(' ', nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit) LIKE '%".$_POST['nombre']."%'";}

					$sqlr = "SELECT  FROM  where  $crit1 ORDER BY ";
					$resp = mysqli_query($linkbd,$sqlr);
					
					echo "
					<table class='inicio' align='center' width='99%'>
						<tr>
							<td colspan='7' class='titulos'>.: Resultados Busqueda:</td>
						</tr>
						<tr>
							<td class='titulos2' width='2%'>Item</						<tr><td colspan='7'>Terceros Encontrados: ".$_POST['numtop']."</td></tr>
td>
							<td class='titulos2' width='30%'>RAZON SOCIAL</td>
							<td class='titulos2' width='10%'>PRIMER APELLIDO</td>
							<td class='titulos2' width='10%'>SEGUNDO APELLIDO</td>
							<td class='titulos2' width='10%'>PRIMER NOMBRE</td>
							<td class='titulos2' width='10%'>SEGUNDO NOMBRE</td>
							<td class='titulos2' width='4%'>DOCUMENTO</td>
						</tr>";	
					$iter = 'saludo1a';
					$iter2 = 'saludo2';
					while ($row = mysqli_fetch_row($resp))
					{
						$con2 = $con+ $_POST['numpos'];
						if ($row[11] == '31'){$ntercero = $row[5];}
						else {$ntercero = "$row[3] $row[4] $row[1] $row[2]";}
						$ntercero = $ntercero;
						echo "
						<tr class='$iter' onClick=\"javascript:ponprefijo('$row[12]', '$ntercero', '".$_POST['tobjeto']."', '".$_POST['tnobjeto']."', '".$_POST['tnfoco']."')\">
							<td>$con2</td>
							<td>".strtoupper($row[5])."</td>
							<td>".strtoupper($row[3])."</td>
							<td>".strtoupper($row[4])."</td>
							<td>".strtoupper($row[1])."</td>
							<td>".strtoupper($row[2])."</td>
							<td>$row[12]</td>
						</tr>";
						$con+=1;
						$aux=$iter;
						$iter=$iter2;
						$iter2=$aux;
					}
					if ($_POST['numtop'] == 0)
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
