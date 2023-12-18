<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");

	require "comun.inc";
	require "funciones.inc";

	$linkbd = conectar_v7();
	$linkbd -> set_charset("utf8");

	session_start();
    date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang="es">
	<head>
		<meta charset="utf-8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
		<meta name="viewport" content="user-scalable=no">
		<title>:: IDEAL 10 - Tesoreria</title>
		<link href="favicon.ico" rel="shortcut icon"/>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
			<tr><script>barra_imagenes("teso");</script><?php cuadro_titulos();?></tr>
			<tr><?php menu_desplegable("teso");?></tr>
			<tr>
				<td colspan="3" class="cinta">
					<img src="imagenes/add2.png" class="mgbt1">
					<img src="imagenes/guardad.png" class="mgbt1">
					<img src="imagenes/buscad.png" class="mgbt1">
					<img src="imagenes/agenda1.png" title="Agenda" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt">
					<img src="imagenes/nv.png" title="Nueva ventana" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="mgbt">
					<img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt">
				</td>
			</tr>
		</table>
		<form name="form2" method="post" action="">
			<div style="overflow-y: scroll; height: 78%">
				<table class="inicio">
					<tr>
						<td class="titulos" colspan="2">.: Clasifiaci&oacute;n predial</td>
						<td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
					</tr>
					<tr><td class="titulos2" colspan="3">Gesti&oacute;n Clasifiaci&oacute;n predial</td></tr>
					<tr>
                        <td>
                            <ol id="lista2">
                                <table>
                                    <tr>
                                        <td>
                                            <li onClick="location.href='teso-tiposunidadpredial.php'" class="mgbt3">Tipos de unidad para cobro predial</li>
                                            <li onClick="location.href='teso-clasificacion.php'" class="mgbt3">Nombre del clasificador</li>
                                            <li onClick="location.href='teso-clasificacionpredial.php'" class="mgbt3">Clasificaci&oacute;n predial</li>
                                            <li onClick="location.href='teso-editaunidadpredial.php'" class="mgbt3">Unidad predial</li>
                                            <li onClick="location.href='#'" class="mgbt3">Tasificaci&oacute;n predial</li>
                                        </td>
                                    </tr>
                                </table>
                            </ol>
                        </td>
					</tr>
				</table>
			</div>
		</form>
	</body>
</html>
