<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "cont-reflejardocsccpet")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 - Contabilidad</title>
	<link href="favicon.ico" rel="shortcut icon" />
	<link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>
	<div class="d-flex" style="height:100vh">
	<?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
	<div class="w-100 content-display">
	<?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

	<span id="todastablas2"></span>
	<div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
		<div class="d-flex"><button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span class="group-hover:text-white">Agenda</span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
			</svg>
		</button><button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
			<svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
			</svg>
		</button><button type="button" onclick="mypop=window.open('/financiero/cont-reflejardocsccpet.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
			<span><?= (!empty($data['botones']['duplicar_ventana']['nombre']) ? $data['botones']['duplicar_ventana']['nombre'] : "Duplicar ventana") ?></span>
			<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
				<path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
			</svg>
		</button></div>
		<?php getTemplateLegacy('legacyMenuSearch'); ?>
	</div>
	<form name="form2" method="post" action="">
		<div style="overflow-y: scroll; height: 78%">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Reflejar Documentos Contabilidad</td>
					<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
				</tr>
				<tr>
					<td class="titulos2" colspan="3">Reflejar Contabilidad</td>
				</tr>
				<tr>
					<td class='saludo1' width='70%'>
						<ol id="lista2">
							<table>
								<tr>
									<td>
										<?php
										/* $sqlr = "SELECT version FROM hum_parametros_nom";
												$resp = mysqli_query($linkbd, $sqlr);
												$row = mysqli_fetch_row($resp);
												if ($row[0] == 2){
													echo "
													<li onClick=\"location.href='contabilidad/herramientas/reflejar/aprobar-nomina/buscar'\" class='mgbt3'>Liquidaci&oacute;n de N&oacute;mina </li>
													<li onClick=\"location.href='contabilidad/herramientas/reflejar/egreso-nomina/buscar'\" class='mgbt3'>Egresos de N&oacute;mina</li>";
												}else{
													echo "
													<li onClick=\"location.href='cont-liquidarnomina-reflejarccpet2022.php'\" class='mgbt3'>Liquidaci&oacute;n de N&oacute;mina</li>
													<li onClick=\"location.href='cont-egresosnomina-reflejarccpet.php'\" class='mgbt3'>Egresos de N&oacute;mina</li>";
												} */
										echo "
													<li onClick=\"location.href='cont-liquidarnomina-reflejarccpet2022.php'\" class='mgbt3'>Liquidaci&oacute;n de N&oacute;mina v1</li>
													<li onClick=\"location.href='contabilidad/herramientas/reflejar/aprobar-nomina/buscar'\" class='mgbt3'>Liquidaci&oacute;n de N&oacute;mina v2</li>
													<li onClick=\"location.href='cont-egresosnomina-reflejarccpet.php'\" class='mgbt3'>Egresos de N&oacute;mina v1</li>
													<li onClick=\"location.href='contabilidad/herramientas/reflejar/egreso-nomina/buscar'\" class='mgbt3'>Egresos de N&oacute;mina v2</li>
												";
										echo "
													<li onClick=\"location.href='cont-egreso-reflejarccpet.php'\" class='mgbt3'>Liquidaci&oacute;n de cuentas por pagar</li>
													<li onClick=\"location.href='cont-egresos-multicuenta-reflejarccpet.php'\" class='mgbt3'>Egresos</li>
													<li onClick=\"location.href='contabilidad/herramientas/reflejar/traslados-bancarios/ver'\" class='mgbt3'>Traslados Bancarios</li>
													<li onClick=\"location.href='teso-liquidabienesserviciosreflejar.php'\" class='mgbt3'>Liquidar Bienes y Servicios</li>
													<li onClick=\"location.href='teso-IngresosBienesServiciosreflejar.php'\" class='mgbt3'>Ingresos Bienes y Servicios</li>
													<li onClick=\"location.href='cont-reflejarRetencionIca.php'\" class='mgbt3'>Retenciones Industria Y Comercio</li>";
										?>
									</td>
								</tr>
							</table>
						</ol>
					</td>
					<td colspan="2" rowspan="1" style="background:url(imagenes/reflejar.png); background-repeat:no-repeat; background-position:center; background-size: 100% 100%"></td>
				</tr>
			</table>
		</div>
	</form>
	</div>
	</div>
</body>

</html>