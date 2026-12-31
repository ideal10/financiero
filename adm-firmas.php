<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$_SESSION["usuario"];
$_SESSION["perfil"];
$_SESSION["linkset"];
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
titlepag();
?>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Administración</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/tabs.css" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
	<script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
	<script>
		jQuery(function($) {
			$('#vltmindustria').autoNumeric('init');
		});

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
			<button type="button" onClick="location.href='adm-firmas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nuevo</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
				</svg>
			</button>
			<button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Guardar</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
				</svg>
			</button>
			<button type="button" onClick="<?php echo paginasnuevas("adm"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
				<span>Nueva ventana</span>
				<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
					<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
				</svg>
			</button>
		</div>
			<?php getTemplateLegacy('legacyMenuSearch'); ?>
		</div>



	<form name="form2" method="post">
		<?php
		$vigusu = vigencia_usuarios($_SESSION['cedulausu']);

		$_POST['diacorte'] = 1;
		$angu = [];
		$selregis = "SELECT id_comprobante,id_cargo FROM pptofirmas WHERE vigencia='$vigusu'";
		$resul = mysqli_query($linkbd, $selregis);
		while ($filas = $resul instanceof \mysqli_result ? mysqli_fetch_row($resul) : null) {
			$angu[] = "$filas[0]-$filas[1]";
		}

		?>
		<div style="height:68%; width:99.6%; overflow-x: scroll;">
			<table class="inicio">

				<head>
					<td class='titulos2' align="center">Cargos</td>
					<?php
					//selecciona el nombre del cargo registrado, para el titulo de la tabla
					$sqlr = "select nombrecargo from planaccargos where estado='S' order by codcargo";
					$res = mysqli_query($linkbd, $sqlr);
					$cont = count($angu);
					$k = 0;
					echo "<td class='titulos2' align='center'>BENEFICIARIO</td>";
					while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
						echo "<td class='titulos2' align='center'>$row[0]</td>";
					}
					//seleccionael nombre y el id de cada comprobante de contabilidad
					$sqlr = "select nombre,id_tipo from pptotipo_comprobante where estado='S' order by id_tipo";
					$res = mysqli_query($linkbd, $sqlr);
					?>
				</head>
				<?php
				while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
					echo "<tr>";
					echo "<td class='saludo1'>$row[0]</td>";
					//selecciona el codigo del cargo para crear los checkboxs
					$sqlr1 = "select codcargo from planaccargos where estado='S' order by codcargo";
					$res1 = mysqli_query($linkbd, $sqlr1);
					while ($row1 = $res1 instanceof \mysqli_result ? mysqli_fetch_row($res1) : null) {
						$posCargo = $row1[0] - 1;
						$pos = "$row[1]-$posCargo";
						$check = "";
						for ($f = 0; $f < $cont; $f++) {
							if ($angu[$f] == $pos) {
								$check = "checked";
							}
						}

						$k = $f + $cont;
						$_POST['select1'] = "$row[1]-$posCargo";

						echo "<td class='saludo1' align='center'><input name='selec[]' value='$_POST[select1]' type='checkbox' $check/></td>";
					}
					echo "</tr>";
				}
				?>

				</tr>
				<input type="hidden" value="0" name="oculto">
			</table>
		</div>
		<?php
		$oculto = $_POST['oculto'];
		if ($oculto == "2") {
			echo "hola";
			//recorrer el array donde se guardan los check seleccionados
			//elimina registro si existen en tabla firmas
			$delregis = "DELETE FROM pptofirmas";
			mysqli_query($linkbd, $delregis);
			foreach ($_POST['selec'] as $key => $value) {
				//varios strings de un solo string, separados por un guion
				$ang = explode("-", $value);
				//actualizar o guardar en 
				$inregis = "INSERT INTO pptofirmas (id_comprobante,id_cargo,vigencia) VALUES ('$ang[0]','$ang[1]','$vigusu')";
				mysqli_query($linkbd, $inregis);
			}
		?>
			<script>
				document.form2.oculto.value = '';
				document.form2.submit();
			</script>
		<?php
		}
		?>
	</form>
	</div>
	</div>
</body>

</html>