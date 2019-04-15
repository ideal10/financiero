<?php //V 1000 12/12/16 ?> 
<?php
require "comun.inc";
require"funciones.inc";
session_start();
session_destroy();
?>
<!DOCTYPE >
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">
	<head>
	 	<meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1"/>
        <meta http-equiv="X-UA-Compatible" content="IE=9"/>
<title>:: FINANCIERO</title>
<link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
		<link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
<?php titlepag();?>
</head>
<body  style="background-repeat:repeat-x; background-image:url(imagenes/fondo.jpg)" >
<br><br><br><br><br><br>
<script >
function recarga() 
{
	var pagina="index2.php";
location.href=pagina;
} 
setTimeout ("recarga()", 1000);
</script>
<br><br><br>
<div><img src="imagenes/siglas.png" align="absmiddle"></div>
<div class="inicio" style="width:33%; box-shadow: 0 0 30px #222">
<img src="imagenes/soluciones.png" alt="SPID - G&C Tecnoinversiones SAS"> 
<div class="saludo1">Municipio</div>
<div class="saludo1">SPID Ap1 - Todos los Derechos Reservados</div>
</div>
</body>
</html>
