<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

	<script>
		function validar() {
			document.form2.submit();
		}

		function ponprefijo(codigo, nombre, archivo, valor, desc) {
			parent.document.form2.codproyecto.value = codigo;
			parent.document.form2.nproyecto.value = nombre;
			// parent.document.form2.nomarchadj.value =archivo;
			parent.document.form2.valorproyecto.value = valor;
			parent.document.form2.descripcion.value = desc;
			parent.document.form2.bcproyectos.value = '1'
			// parent.document.form2.buscameta.value='1'
			parent.despliegamodal2("hidden");
			parent.document.form2.submit();
		}
	</script>
	<?php titlepag(); ?>
</head>

<body>
	<form name="form2" method="post">
		<input type="hidden" name="ncodigo" id="ncodigo" value="<?php echo $_POST['ncodigo'] ?>">
		<input type="hidden" name="nproductos" id="nproductos" value="<?php echo $_POST['nproductos'] ?>">
		<?php if ($_POST['oculto'] == "") {
			$_POST['numpos'] = 0;
			$_POST['numres'] = 10;
			$_POST['nummul'] = 0;
			$_POST['ntipos'] = "";
			$_POST['npadre'];
		} ?>

		<table class="inicio" style="width:99.4%;">
			<tr>
				<td class="titulos" colspan="4">:: Busqueda por BPIM</td>
				<td class="cerrar" style="width:10%;"><a onClick="parent.despliegamodal2('hidden');" href="#">&nbsp;Cerrar</a></td>
			</tr>
			<tr>
				<td class="saludo1" style="width:2.5cm;">:: Nombre del Proyecto:</td>
				<td>
					<input type="text" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:60%;" />
					<input type="button" name="Submit" value="Buscar" onClick="buscaref()">
				</td>
			</tr>
		</table>
		<input type="hidden" name="ntipos" id="ntipos" value="<?php echo $_POST['ntipos'] ?>">
		<input type="hidden" name="npadre" id="npadre" value="<?php echo $_POST['npadre'] ?>">
		<input type="hidden" name="oculto" id="oculto" value="1" />
		<input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
		<input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
		<input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
		<div class="subpantallac" style="height:85.4%; width:99.1%; overflow-x:hidden;">
			<?php
			//if ($_POST[oculto]=='2')
			{
				$vigenciaUsuario = vigencia_usuarios($_SESSION['cedulausu']);

				$co = 'saludo1a';
				$co2 = 'saludo2';
				if ($_POST['nombre'] != "") {
					$crit2 = "AND nombre LIKE '%$_POST[nombre]%' ";
				}

				$sqlr = "SELECT * FROM ccpproyectospresupuesto WHERE vigencia = '$vigenciaUsuario' AND estado = 'S' AND aprobado = 'N' $crit2 ORDER BY id ASC";
				$resp = mysqli_query($linkbd, $sqlr);
				$_POST['numtop'] = $resp instanceof \mysqli_result ? mysqli_num_rows($resp) : null;
				$nuncilumnas = ceil(\App\LegacyNumber::divide($_POST['numtop'], $_POST['numres']));
				$sqlr = "SELECT * FROM ccpproyectospresupuesto WHERE vigencia = '$vigenciaUsuario' AND estado = 'S' AND aprobado = 'N' $crit2 ORDER BY id ASC LIMIT $_POST[numpos],$_POST[numres]";
				$resp = mysqli_query($linkbd, $sqlr);
				$numcontrol = \App\LegacyNumber::of($_POST['nummul']) + 1;
				if ($nuncilumnas == $numcontrol) {
					$imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
					$imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
				} else {
					$imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
					$imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
				}
				if (\App\LegacyNumber::of($_POST['numpos']) == 0) {
					$imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
					$imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
				} else {
					$imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
					$imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
				}
				echo "
 					<table class='inicio'>
						<tr>
							<td colspan='3' class='titulos'>.: Resultados Busqueda:</td>
							<td class='submenu'>
								<select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
									<option value='10'";
				if ($_POST['renumres'] == '10') {
					echo 'selected';
				}
				echo ">10</option>
									<option value='20'";
				if ($_POST['renumres'] == '20') {
					echo 'selected';
				}
				echo ">20</option>
									<option value='30'";
				if ($_POST['renumres'] == '30') {
					echo 'selected';
				}
				echo ">30</option>
									<option value='50'";
				if ($_POST['renumres'] == '50') {
					echo 'selected';
				}
				echo ">50</option>
									<option value='100'";
				if ($_POST['renumres'] == '100') {
					echo 'selected';
				}
				echo ">100</option>
								</select>
							</td>
						</tr>
						<tr><td colspan='4'>Proyectos Encontrados: $_POST[numtop]</td></tr>
 						<tr>
						 	<td class='titulos' style='width:5%'>Id</td>
							<td class='titulos' style='width:10%'>Codigo</td>
							<td class='titulos'>Nombre</td>
							<td class='titulos' style='width:10%'>Vigencia</td>
						</tr>";
				while ($r = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					echo "
						<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\"onMouseOut=\"this.style.backgroundColor=anterior\" onClick=\"ponprefijo('$r[2]','$r[4]','$r[8]','$r[6]','$r[5]')\" style='text-transform:uppercase'>

							<td>$r[0]</td>
							<td>$r[2]</td>
							<td>$r[4]</td>
							<td>$r[3]</td>
						</tr>";
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				echo "
						</table>
						<table class='inicio'>
							<tr>
								<td style='text-align:center;'>
									<a href='#'>$imagensback</a>&nbsp;
									<a href='#'>$imagenback</a>&nbsp;&nbsp;";
				if ($nuncilumnas <= 9) {
					$numfin = $nuncilumnas;
				} else {
					$numfin = 9;
				}
				for ($xx = 1; $xx <= $numfin; $xx++) {
					if ($numcontrol <= 9) {
						$numx = $xx;
					} else {
						$numx = $xx + ($numcontrol - 9);
					}
					if ($numcontrol == $numx) {
						echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
					} else {
						echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
					}
				}
				echo "			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
									&nbsp;<a href='#'>$imagensforward</a>
								</td>
							</tr>
						</table>";
			}
			?>
		</div>
		<input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
	</form>
</body>

</html>