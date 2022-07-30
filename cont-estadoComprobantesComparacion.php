<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
	require "comun.inc";
	require "funciones.inc";
	sesion();
	$linkbd=conectar_v7();
	$linkbd -> set_charset("utf8");
	cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
	date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
		<meta http-equiv="Content-type" content="text/html; charset=utf8"/>
		<meta http-equiv="X-UA-Compatible" content="IE=9"/>
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
		<script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
		<?php titlepag();?>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
        
		<table>
			<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>	 
			<tr><?php menu_desplegable("cont");?></tr>
			<tr>
				<td colspan="3" class="cinta">
                    <a href="#"><img src="imagenes/add2.png" class="mgbt1"/></a>
                    <a href="#"><img src="imagenes/guardad.png" class="mgbt1" style="width:24px;"/></a>
                    <a href="#"><img src="imagenes/buscad.png" class="mgbt1"/></a>
                    <a href="#"><img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"/></a>
                    <a href="cont-estadocomprobantes.php"><img src="imagenes/iratras.png" title="Atrás"></a>
                </td>
			</tr>
		</table>

		<form name="form2" method="post" action="">
            <div style="height:76%; width:99.6%; overflow-x:hidden;">
                <table class="inicio">
                    <tr>
                        <td class="titulos" colspan="2">.: Comparación frente a documento origen </td>
                        <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                    </tr>

                    <tr>
                        <td style="background-repeat:no-repeat; background-position:center;">
                            <ol id="lista2">
                                <li onClick="location.href='cont-comparabancoegreso.php'" style="cursor:pointer;">Comparar Valor Banco - Egreso Neto</li>
                                <li onClick="location.href='cont-comparacxp.php'" style="cursor:pointer;">Comparar Valor CXP contabilidad - CXP Tesoreria</li>	
                                <li onClick="location.href='cont-comparabancoegresonomina.php'" style="cursor:pointer;">Comparar Valor Banco - Egreso Nomina Neto</li>
                                <li onClick="location.href='cont-reportenom_liquidacion_egresos.php'" style="cursor:pointer;">Comparar Nomina - Egresos </li>
                                <li onClick="location.href='cont-comparaegresocxp.php'" style="cursor:pointer;">Comparar cuentas de egreso y cxp en contabilidad </li>
                                <li onClick="location.href='adm-reciboscaja-cont.php'" style="cursor:pointer;">Comparar Recibo de ingreso - Contabilidad</li>
                                <li onClick="location.href='cont-comparacion-ingresosInternos-contabilidad.php'" style="cursor:pointer;">Comparar Ingresos internos - Contabilidad</li>
                                <li onClick="location.href='cont-comparacion-ingresosClasificar-contabilidad.php'" style="cursor:pointer;">Comparar Recaudo por clasificar - Contabilidad</li>
                                <li onClick="location.href='cont-comparacion-ingresosTransferencias-contabilidad.php'" style="cursor:pointer;">Comparar Recaudo por transferencias - Contabilidad</li>
                                <li onClick="location.href='cont-comparasalidasalmacencontabilidad.php'" style="cursor:pointer;">Comparar salida por reservas de almacen - contabilidad </li>
                                <li onClick="location.href='cont-comparasalidasdirectacontabilidad.php'" style="cursor:pointer;">Comparar salida directa de almacen - contabilidad </li>
                                <li onClick="location.href='cont-comparaentradacontabilidad.php'" style="cursor:pointer;">Comparar entrada de almacen - contabilidad </li>
                                <li onClick="location.href='cont-recibocajasp-cont.php'" style="cursor:pointer;">Comparar recaudo servicios publicos - Contabilidad</li>
                                <li onClick="location.href='serv-comparacion-cont-serv.php'" style="cursor:pointer;">Comparar recaudo completo servicios publicos nuevo - Contabilidad</li>
                            </ol>
                        </td>
                    </tr>
                </table>
            </div>
		</form>
	</body>
</html>