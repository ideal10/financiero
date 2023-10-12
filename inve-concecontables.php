<?php
	header("Cache-control: no-cache, no-store, must-revalidate");
	header("Content-Type: text/html;charset=utf8");
  
	require "comun.inc";
	require "funciones.inc";
	require "conversor.php";
	require "validaciones.inc";
  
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
		<title>:: IDEAL 10 - Contabilidad</title>
		<link href="favicon.ico" rel="shortcut icon"/>
        <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
        <script type="text/javascript" src="css/programas.js"></script>
	</head>
	<body>
		<IFRAME src="alertas.php" name="alertas" id="alertas" style="display:none"></IFRAME>
		<span id="todastablas2"></span>
		<table>
    		<tr><script>barra_imagenes("cont");</script><?php cuadro_titulos();?></tr>	 
    		<tr><?php menu_desplegable("cont");?></tr>
			<tr>
 				<td colspan="3" class="cinta">
                    <a class="mgbt"><img src="imagenes/add2.png"/></a>
                    <a class="mgbt"><img src="imagenes/guardad.png"/></a>
                    <a class="mgbt"><img src="imagenes/buscad.png"/></a>
                    <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda"/></a>
                    <a onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
                    <a onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="tooltip bottom mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a">
                    <a href="cont-programacioncontable.php" class="mgbt"><img src="imagenes/iratras.png" title="Atr&aacute;s"></a>
                </td>
			</tr>
     	</table>
		<form name="form2" method="post" action="">
    		<table class="inicio">
     			<tr>
        			<td class="titulos" colspan="1">.: Configuracion Contable </td>
        			<td class="cerrar" style="width:7%;"><a href="inve-principal.php">&nbsp;Cerrar</a></td>
      			</tr>
    			<tr>
					<td>
						<ol id="lista2">
						    <li onClick="location.href='inve-buscaconceconentalmacen.php'" style="cursor:pointer;">Parametros Contables Entradas de Almacen </li>
							<li onClick="location.href='inve-buscaconcecontablesalmacen.php'" style="cursor:pointer;"> Parametros Contables Deterioros NICSP </li>
							<li onClick="location.href='inve-buscaconceconsalalmacen.php'" style="cursor:pointer;">Parametros Contables Ajuste Cobro a Responsable</li>
							<li onClick="location.href='inve-destinoSalidas.php'" style="cursor:pointer;">Parametros Contables Destino Salidas de Almacen</li>
							<li onClick="location.href='inve-buscaconcecondonacion.php' " style="cursor:pointer;">Parametros Contables Entrada por Donacion</li>
							<li onClick="location.href='inve-buscaconceconajuste.php'" style="cursor:pointer;">Parametros Contables Entrada por Ajuste</li>
							<li onClick="location.href='inve-buscarConceptosSalidaTraslado'" style="cursor:pointer;">Parametros Contables Salida por traslado</li>
						</ol>
					</td>
				</tr>
    		</table>
		</form>
	</body>
</html>
