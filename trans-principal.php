<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "validaciones.inc";
require 'funcionesSP.inc.php';

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!isset($_SESSION["usuario"])) //*** verificar el username y el pass
{
	$users = $_POST['user'];
	$pass = $_POST['pass'];
	$sqlr = "
		SELECT T1.nom_usu,T2.nom_rol,T1.id_rol,T1.id_usu,T1.foto_usu,T1.usu_usu
		FROM usuarios AS T1
		INNER JOIN roles AS T2
		ON T1.id_rol=T2.id_rol
		WHERE T1.usu_usu='$users' AND T1.pass_usu='$pass' AND usuarios.est_usu='1'";
	$res = mysqli_query($linkbd, $sqlr);
	while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$user = $r[0];
		$perf = $r[1];
		$niv = $r[2];
		$idusu = $r[3];
		$nick = $r[5];
		$dirfoto = $r[4];
	}
	if ($user == "") //login incorrecto
	{
		header("location: index2.php");
	} else //login correcto
	{
		$_SESSION["usuario"] = [];
		$_SESSION["usuario"] = $user;
		$_SESSION["perfil"] = $perf;
		$_SESSION["idusuario"] = $idusu;
		$_SESSION["nickusu"] = $nick;
		$_SESSION["nivel"] = $niv;
		$_SESSION["linksettrans"] = [];
		if ($dirfoto == "") {
			$dirfoto = "blanco.png";
		}
		$_SESSION["fotousuario"] = App\Storage::uploads()->url("fotos/" . basename($dirfoto));
		//******************* menuss ************************
		$sqlr = "Select DISTINCT (opciones.nom_opcion),opciones.ruta_opcion, opciones.niv_opcion from rol_priv, opciones where rol_priv.id_rol=$niv
            and opciones.id_opcion=rol_priv.id_opcion group by (opciones.nom_opcion), opciones.ruta_opcion, opciones.niv_opcion order by opciones.orden";
		echo "Quepaso" . $sqlr;
		$linksethu[$x] = "";
		$res = mysqli_query($linkbd, $sqlr);
		while ($roww = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
			$_SESSION['linksettrans'][$roww[2]] .= '<li> <a onClick="location.href=\'' . $roww[1] . '\'" style="cursor:pointer;">' . $roww[0] . '</a></li>';
		}
	}
} else {
	$_SESSION["linksettrans"] = [];
	$niv = $_SESSION["nivel"];
	$sqlr = "
		SELECT DISTINCT (T2.nom_opcion),T2.ruta_opcion,T2.niv_opcion,T2.comando
		FROM rol_priv AS T1
		INNER JOIN opciones AS T2
		ON T2.id_opcion = T1.id_opcion
		WHERE T1.id_rol=$niv AND T2.modulo=14
		GROUP BY T2.nom_opcion,T2.ruta_opcion,T2.niv_opcion,T2.comando
		ORDER BY T2.orden";
	$linksethu[$x] = "";
	$res = mysqli_query($linkbd, $sqlr);
	while ($roww = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
		$_SESSION['linksettrans'][$roww[2]] .= "<li> <a onClick=\"location.href='$roww[1]'\" style='cursor:pointer;'>$roww[0] <span style='float:right'>$roww[3]</span></a></li>";
	}
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
	<meta http-equiv="Content-type" content="text/html; charset=utf8" />
	<meta http-equiv="X-UA-Compatible" content="IE=9" />
	<title>IDEAL 10 - Area de movilidad</title>
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<?php titlepag(); ?>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'trans']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'trans']); ?>

	<span id="todastablas2"></span>
	</div>
	</div>
</body>

</html>