<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();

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
		<script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<script>
			var anterior;
			function ponprefijo(dato1,dato2,dato3,dato4,dato5)
			{ 
				parent.document.form2.idcargoad.value =dato1;
				parent.document.form2.nomcargoad.value =dato2;
				parent.document.form2.cargo.value = dato3;
				parent.document.form2.nivsal.value = dato4;
				parent.document.form2.asigbas.value = dato5;
				parent.document.form2.asigbas2.value = formatNumber.new(dato5, "$ ");
				//parent.document.form2.cc.focus();
				parent.despliegamodal2("hidden");
			}
		</script>
		<?php titlepag();?>
	</head>
	<body>
		<form action="" method="post" enctype="multipart/form-data" name="form2">
			<?php if($_POST['oculto'] == ""){$_POST['numpos'] = 0;$_POST['numres'] = 10;$_POST['nummul'] = 0;}?>
			<table  class="inicio" align="center">
				<tr>
					<td class="titulos" colspan="4">:: Buscar Cargo Administrativo</td>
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
				$sqlr = "SELECT codcargo, nombrecargo, clasificacion FROM planaccargos WHERE estado = 'S' $crit1 $crit2";
				$resp = mysqli_query($linkbd,$sqlr);
				$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
				$sqlr = "SELECT codcargo, nombrecargo, clasificacion FROM planaccargos WHERE estado = 'S' $crit1 $crit2 ORDER BY codcargo LIMIT ".$_POST['numpos'].",".$_POST['numres'];
				$resp = mysqli_query($linkbd,$sqlr);
				$con = 1;
				$numcontrol = \App\LegacyNumber::of($_POST['nummul'])+1;
				if($nuncilumnas == $numcontrol)
				{
					$imagenforward="<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward="<img src='imagenes/skip_forward02.png' style='width:16px' >";
				}
				else 
				{
					$imagenforward="<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward="<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if(\App\LegacyNumber::of($_POST['numpos'])==0)
				{
					$imagenback="<img src='imagenes/back02.png' style='width:17px'>";
					$imagensback="<img src='imagenes/skip_back02.png' style='width:16px'>";
				}
				else
				{
					$imagenback="<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
					$imagensback="<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				echo "
				<table class='inicio' align='center' width='99%'>
				<tr>
					<td colspan='2' class='titulos'>.: Resultados Busqueda:</td>
					<td class='submenu'>
						<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
							<option value='10'"; if ($_POST['renumres']=='10'){echo 'selected';} echo ">10</option>
							<option value='20'"; if ($_POST['renumres']=='20'){echo 'selected';} echo ">20</option>
							<option value='30'"; if ($_POST['renumres']=='30'){echo 'selected';} echo ">30</option>
							<option value='50'"; if ($_POST['renumres']=='50'){echo 'selected';} echo ">50</option>
							<option value='100'"; if ($_POST['renumres']=='100'){echo 'selected';} echo ">100</option>
						</select>
					</td>
				</tr>
				<tr><td colspan='3'>Centro Costo Encontrados: ".$_POST['numtop']."</td></tr>
				<tr>
					<td class='titulos2' width='10%'>Codigo</td>
					<td class='titulos2' width='80%'>Nombre</td>
					<td class='titulos2' width='10%'>Estado</td>
				</tr>";	
				$iter='saludo1a';
				$iter2='saludo2';
				while ($row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) 
				{
					$ncc=$row[1];
					$sqlrns='SELECT s.nombre,'.\Modules\GestionHumana\NivelSalarial\NivelSalarialRepository::valorSql((int) date('Y'))." FROM humnivelsalarial s WHERE s.id_nivel = '$row[2]'";
					$respns = mysqli_query($linkbd,$sqlrns);
					$rowns = $respns instanceof \mysqli_result ? mysqli_fetch_row($respns) : null;
					$nombreca = $row[1];
	 				echo" 
					<tr class='$iter' onClick=\"javascript:ponprefijo('$row[0]','$nombreca','$row[2]','$rowns[0]','$rowns[1]')\" >
						<td>$row[0]</td>
						<td>".strtoupper($nombreca)."</td>
						<td style='text-align:right;'>$&nbsp;".number_format((float) ($rowns[1] ?? 0), 2, ',', '.')."</td>
					</tr>";
	 				$aux=$iter;
	 				$iter=$iter2;
	 				$iter2=$aux;
 				}
				if (\App\LegacyNumber::of($_POST['numtop'])==0)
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
								<a href='#'>$imagensback</a>&nbsp;
								<a href='#'>$imagenback</a>&nbsp;&nbsp;";
				if($nuncilumnas<=9){$numfin=$nuncilumnas;}
				else{$numfin=9;}
				for($xx = 1; $xx <= $numfin; $xx++)
				{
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
			<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop'];?>"/>
		</form>
	</body>
</html>
