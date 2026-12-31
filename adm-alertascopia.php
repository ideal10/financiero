<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
titlepag();
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script>
		function checktodos() {
			cali = document.getElementsByName('bloqueados[]');
			for (var i = 0; i < cali.length; i++) {
				if (document.getElementById("todos").checked == true) {
					cali.item(i).checked = true;
					document.getElementById("todos").value = 1;
				} else {
					cali.item(i).checked = false;
					document.getElementById("todos").value = 0;
				}
			}
		}

		function guardar() {
			if (confirm("Esta Seguro de Guardar")) {
				document.form2.oculto.value = 2;
				document.form2.submit();
			}
		}
	</script>

</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'adm']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'adm']); ?>

	<span id="todastablas2"></span>

		<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
			<div class="d-flex">
			<button type="button" onclick="location.href='adm-alertascopia.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Buscar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
				</svg>
			</button>
			<button type="button" onClick="mypop=window.open('adm-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>

	<form name="form2" method="post" action="">

		<?php
		if (!$_POST['oculto']) {

			$sqlr = "select valor_inicial from dominios where dominios.nombre_dominio='HORA_ALERTA'";
			$resp = mysqli_query($linkbd, $sqlr);
			$fila = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;
			//ereg( "([0-9]{2,4})-([0-9]{1,2})-([0-9]{1,2})", $fila[0],$fecha);
			//$fechaf=$fecha[3]."/".$fecha[2]."/".$fecha[1];
			$_POST['horac'] = $fila[0];
			$fecha = preg_split('/:/', $fila[0]);
			$chekt = " checked ";
			//echo "h".$fecha[0]." m".$fecha[1];
			$_POST['hora'] = $fecha[0];
			$_POST['minutos'] = $fecha[1];
		}
		?>

		<table class="inicio" align="center">
			<tr>
				<td class="titulos" colspan="2">:: Configurar Alertas Copia de Seguridad</td>
			</tr>

			<tr>
				<td class="saludo3">:&middot; Hora Alerta Programada:</td>
				<td width="80%">
					<select name="hora">
						<option value="">Hora..</option>

						<?php
						for ($x = 0; $x <= 23; $x++) {
							$t = "";
							$t = "0" . $x;
							echo "<option value='" . substr($t, -2) . "'";
							if ($_POST['hora'] == substr($t, -2)) {
								echo " SELECTED ";
							}
							echo ">" . substr($t, -2) . "</option>";
						}
						?>
					</select> :

					<select name="minutos">
						<option value="">Minutos..</option>

						<?php
						for ($x = 0; $x <= 59; $x++) {
							$t = "0" . $x;
							echo "<option value='" . substr($t, -2) . "'";

							if ($_POST['minutos'] == substr($t, -2)) {
								echo " SELECTED ";
							}

							echo ">" . substr($t, -2) . "</option>";
						}
						?>
					</select>

					<input name="horac" type="hidden" id="horac" value="<?php echo $_POST['horac'] ?>">
					<input name="oculto" type="hidden" id="oculto" value="1">
				</td>
			</tr>
		</table>

		<?php
		$oculto = $_POST['oculto'];

		if ($_POST['oculto'] == '2') {
			echo "<div class='subpantallac3'>";
			$sqlr = "delete from  dominios where dominios.NOMBRE_DOMINIO='ALERTA_USUARIOS'";
			mysqli_query($linkbd, $sqlr);
			// ereg( "([0-9]{1,2})/([0-9]{1,2})/([0-9]{2,4})", $_POST[fecha],$fechas);
			$fechan = $_POST['hora'] . ":" . $_POST['minutos'];
			$sqlr = "update  dominios set dominios.valor_inicial='$fechan'  where dominios.NOMBRE_DOMINIO='HORA_ALERTA'";
			if (!mysqli_query($linkbd, $sqlr))
				echo "<table class='inicio'><tr><td class='saludo1'><center>No se ha Actualizado la Hora de Activacion de la Alerta " . $fechan . " Error: " . mysqli_error($linkbd) . " <img src='imagenes/alert.png'></center></td></tr></table>";
			else
				echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado la Hora de Activacion de la Alerta " . $fechan . " <img src='imagenes/confirm.png'></center></td></tr></table>";
			$tam = count((array) $_POST['id']);
			for ($x = 0; $x < $tam; $x++) {
				if (!esta_en_array($_POST['bloqueados'], $_POST['id'][$x]))
					$fechad = $_POST['fechau'][$x];
				else
					$fechad = $_POST['fecha'];
				preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $fechad, $fechas);
				// $fechad=$fechas[3]."-".$fechas[2]."-".$fechas[1];
				$sqlr = "insert into dominios (dominios.valor_inicial,dominios.valor_final,dominios.NOMBRE_DOMINIO) values ('$fechan','" . $_POST['id'][$x] . "','ALERTA_USUARIOS')";
				if (!mysqli_query($linkbd, $sqlr)) {
					echo "<table class='inicio'><tr><td class='saludo1'><center>No se ha Actualizado la Fecha de Bloqueo del Usuario " . $_POST['nombres'][$x] . " Error: " . mysqli_error($linkbd) . " <img src='imagenes/alert.png'></center></td></tr></table>";
				} else {
					echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha Actualizado la Fecha de Bloqueo del Usuario " . $_POST['nombres'][$x] . " <img src='imagenes/confirm.png'></center></td></tr></table>";
				}
			}
			echo "</div>";
		}
		?>
		<div class="subpantalla" style="height:68.5%; width:99.6%; overflow-x:hidden;">
			<table class="inicio" align="center">
				<tr>
					<td class="titulos" colspan="7">:: Usuarios </td>
				</tr>
				<tr>
					<td class="titulos2">Id</td>
					<td class="titulos2">Nombre</td>
					<td class="titulos2">Documento</td>
					<td class="titulos2">Usuario</td>
					<td class="titulos2">Perfil</td>
					<td class="titulos2">
						<center>Activar Gral<input id="todos" type="checkbox" name="todos" value="1" onClick="checktodos()" <?php echo $chekt;  ?>></center>
					</td>
				</tr>
				<?php
				$linkbd = conectar_v7();
				$sqlr = "Select usuarios.usu_usu,usuarios.cc_usu, roles.nom_rol from usuarios, roles where usuarios.id_rol=roles.id_rol";
				$resp = mysqli_query($linkbd, $sqlr);
				$i = 1;
				$idf = 1198971546;
				$co = "saludo1a";
				$co2 = "saludo2";
				while ($r = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null) {
					$idf += 1;
					preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $r[2], $fecha);
					$fechab = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
					$chk = "";
					$esta = buscadominio("ALERTA_USUARIOS", $r[0]);
					//$esta=buscadominio("ALERTA_USUARIOS",$r[0]);
					if (esta_en_array($_POST['bloqueados'], $r[0]) || !$_POST['oculto'])
						$chk = " checked ";
					echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
 <td><input type='hidden' name='id[]' value='$r[0]'>$i</td><td><input type='hidden' name='nombres[]' value='$r[0]'>$r[0]</td><td>$r[1]</td><td>$r[0]</td><td>$r[4]</td><td><center><input type='checkbox' name='bloqueados[]' value='$r[0]' " . $chk . "></center></td></tr>";
					$i += 1;
					$aux = $co;
					$co = $co2;
					$co2 = $aux;
				}
				?>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>