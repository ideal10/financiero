<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require 'comun.inc';
require 'funciones.inc';
sesion();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
error_reporting(E_ALL);
ini_set('display_errors', '1');
if (@$_POST['oculto'] == "") {
	$_POST['codid'] = $_GET['cod'];
	$sqlarc = "SELECT nomarchivo FROM adm_ayuda_det WHERE estado='S' AND tipo='D' AND idayuda='" . $_POST['codid'] . "'";
	$resarc = mysqli_query($linkbd, $sqlarc);
	$rowarc = $resarc instanceof \mysqli_result ? mysqli_fetch_row($resarc) : null;
	$_POST['archidoc'] = App\Storage::uploads()->url("informacion/ayudas/fijo/" . basename((string) $rowarc[0]));
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>Reproductor de Video</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
</head>

<body>
	<input type="hidden" name="codid" id="codid" value="<?php echo $_POST['codid']; ?>" />
	<input type="hidden" name="archidoc" id="archidoc" value="<?php echo htmlspecialchars($_POST['archidoc']); ?>" />
	<input type="hidden" name="oculto" id="oculto" value="1" />
	<embed src="<?php echo htmlspecialchars($_POST['archidoc']); ?>" type="application/pdf" width="100%" height="100%" />
	<script type='text/javascript'>
		document.oncontextmenu = function() {
			return false
		}
	</script>
</body>

</html>