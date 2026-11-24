<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

if (!checkPermisoLegacy("r", "cont-reflejardocs")) {
	header("location: index2");
	die();
}

require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
	<meta charset="utf-8" />
	<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
	<title>IDEAL 10 SAS - Contabilidad</title>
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
	<?php
		$data['botones'] = [
			"duplicar_ventana" => ["mostrar" => true, "url" => URL_LEGACY . "/cont-reflejardocs"],
		];
		getTemplateLegacy('navButtons', $data);
	?>
	<form name="form2" method="post" action="">
		<div style="overflow-y: scroll; height: 78%">
			<table class="inicio">
				<tr>
					<td class="titulos" colspan="2">.: Reflejar Documentos Contabilidad</td>
					<td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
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
										<li><a href='cont-recibocaja-reflejar.php'>Recibos de Caja</a></li>
										<li><a href="<?= URL_LEGACY ?>/contabilidad/herramientas/liquidacion-transferencia/buscar">Liquidar Recaudo Transferencia</a></li>
										<li><a href="<?= URL_LEGACY ?>/contabilidad/herramientas/liquidacion-ingresos-internos/buscar">Liquidaci&oacute;n Ingresos Internos</a></li>
										<li><a href="<?= URL_LEGACY ?>/contabilidad/herramientas/comprobante-ingresos-internos/buscar">Ingresos Internos</a></li>
										<li><a href="<?= URL_LEGACY ?>/contabilidad/herramientas/comprobante-transferencia/buscar">Recaudo Transferencia</a></li>
										<!--<li><a href='cont-pagonominaver-reflejar.php'>Pagar N&oacute;mina</a></li> -->
										<!-- <li><a href='cont-girarcheques-reflejar.php'>Egresos</a></li> -->
										<li><a href='cont-pagotercerosvigant-reflejar.php'>Egresos no presupuestal</a></li>
										<li><a href='cont-recaudos-reflejar.php'>Liquidación otros tributos</a></li>
										<!-- <li><a href='cont-egreso-reflejar.php'>Liquidaci&oacute;n Cuentas por Pagar</a></li>  -->
										<!-- <li><a href='cont-exentos-reflejar.php'>Predial Exentos</a></li> -->
										<!-- <li><a href='cont-exoneracion-reflejar.php'>Predial Exoneraciones</a></li> -->
										<!-- <li><a href='cont-prescripcion-reflejar.php'>Prescripci&oacute;n Predial</a></li> -->
										<li><a href='cont-industriaver-reflejar.php'>Liquidaci&oacute;n Industria y Comercio</a></li>
										<li><a href="<?= URL_LEGACY ?>/contabilidad/herramientas/pago-recaudo-terceros/buscar">Pago Recaudo Terceros</a></li>
									</td>
									<td>
										
										<li><a href='cont-sinrecaudos-reflejarsp.php'>Liquidaci&oacute;n Ingresos Internos SP</a></li>
										<li><a href='cont-sinrecibocaja-reflejasp.php'>Ingresos Internos SP</a></li>
										<li><a href='cont-salidadirecta-reflejar.php'>Salida directa de almacen </a></li>
										<!-- <li><a href='cont-salidareserva-reflejar.php'>Salida por reserva de almacen </a></li> -->
										<li><a href='cont-entradacompra-reflejar.php'>Entradas por compra</a></li>
										<li><a href='cont-entradaDonacion-reflejar.php'>Entradas por donacion</a></li>
										<li><a href='cont-abono-reflejar.php'>Abonos de predial </a></li>
										<li><a href='cont-ordenactivacion-reflejar.php'>Orden de Activaci&oacute;n </a></li>
										<li><a href='cont-recaudotransferenciasgr-reflejar.php'>Recaudo transferencia SGR </a></li>
									</td>
									<td>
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