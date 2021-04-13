<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=iso-8859-1");
	require"comun.inc";
	require"funciones.inc";
	require 'funcionessp.inc';
	session_start();
	$linkbd=conectar_v7();
	error_reporting(E_ALL);
	ini_set('display_errors', '1');
?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: SPID - Servicios Publicos</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			function buscater(e)
			{
				if (document.form2.tercero.value!="")
				{
					document.form2.bt.value='1';
					document.form2.submit();
				}
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("serv");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("serv");?></tr>
			<tr>
				<td colspan="3" class="cinta"><a href="serv-predios.php" ><img src="imagenes/add.png" alt="Nuevo" /></a> <img src="imagenes/guardad.png" alt="Guardar" /> <a onClick="document.form2.submit();" href="#"><img src="imagenes/busca.png" alt="Buscar" /></a> <a href="#" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();"><img src="imagenes/nv.png" alt="nueva ventana"></a></td>
			</tr>
		</table>
		<form name="form2" method="post" action="serv-buscapredios.php">
			<table class="inicio" align="center" >
				<tr>
					<td class="titulos" colspan="6">:. Buscar Clientes </td>
					<td width="139" class="cerrar" ><a href="serv-principal.php">Cerrar</a></td>
				</tr>
				<tr>
					<td width="162" class="saludo1">Codigo:</td>
					<td><input type="text" name="numero" value="" ></td>
					<td width="131" class="saludo1">Nombre: </td>
					<td><input type="text" name="nombre" value="" size="80" ></td>
					<input name="oculto" type="hidden" value="1">
				</tr>
			</table>
			<div class="subpantalla">
				<?php
					$vigusu=vigencia_usuarios($_SESSION['cedulausu']);
					if(@$_POST['oculto'])
					{
						if (@$_POST['numero']!=""){$crit1=" and servclientes.codigo like '%".$_POST['numero']."%'";}
						else {$crit1="";}
						if (@$_POST['nombre']!=""){$crit2=" and servclientes.codcatastral like '%".$_POST['nombre']."%'";}
						else {$crit2=" ";}
						$sqlr="select *from servclientes where servclientes.estado <> ' ' $crit1 $crit2 order by servclientes.codigo";
						$resp = mysqli_query($linkbd,$sqlr);
						$ntr = mysqli_num_rows($resp);
						$con=1;
						echo "
						<table class='inicio' align='center' >
							<tr><td colspan='10' class='titulos'>.: Resultados Busqueda:</td></tr>
							<tr><td colspan='10' class='saludo3'>Clientes Encontrados: $ntr</td></tr>
							<tr>
								<td width='150' class='titulos2'>Codigo</td>
								<td class='titulos2'>Tercero</td>
								<td class='titulos2'>Direccion</td>
								<td class='titulos2'>Ruta</td>
								<td class='titulos2'>Codigo Anterior</td>
								<td class='titulos2'>Estrato</td>
								<td class='titulos2'>Cod Servicios</td>
								<td class='titulos2'>Medidor</td>
								<td class='titulos2' width='5%'><center>Anular</td>
								<td class='titulos2' width='5%'><center>Editar</td>
							</tr>";	
						$iter='zebra1';
						$iter2='zebra2';
						while ($row =mysqli_fetch_row($resp)) 
						{
							$nserv=mostrarservicios($row[0]);
							$medidor=buscarmedidor($row[0]);
							$estrato=buscaestrato_servicios($row[3]);
							echo "
							<tr class='$iter'>
								<td >$row[1]$row[0]</td>
								<td >$row[5]  - ".buscatercero($row[5])."</td>
								<td >$row[4]</td>
								<td >$row[8]</td>
								<td >$row[6]</td>
								<td >$estrato</td>
								<td >$nserv</td>
								<td >$medidor</td>
								<td ><a href='#'><center><img src='imagenes/anular.png'></center></a></td>
								<td><a href='serv-editapredios.php?idr=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td>
							</tr>";
							$con+=1;
							$aux=$iter;
							$iter=$iter2;
							$iter2=$aux;
						}
						echo"</table>";
					}
				?>
			</div>
		</form>
	</body>
</html>