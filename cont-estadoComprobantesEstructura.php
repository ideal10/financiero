<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
</head>

<body>

    <span id="todastablas2"></span>

    <table>
        <tr>
            <script>
                barra_imagenes("cont");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("cont"); ?></tr>
        <tr>
            <td colspan="3" class="cinta">
                <a href="#"><img src="imagenes/add2.png" class="mgbt1" /></a>
                <a href="#"><img src="imagenes/guardad.png" class="mgbt1" style="width:24px;" /></a>
                <a href="#"><img src="imagenes/buscad.png" class="mgbt1" /></a>
                <a href="#"><img src="imagenes/nv.png" title="Nueva Ventana" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt" /></a>
                <a href="cont-estadocomprobantes.php"><img src="imagenes/iratras.png" title="Atrás"></a>
            </td>
        </tr>
    </table>

    <form name="form2" method="post" action="">
        <div style="height:76%; width:99.6%; overflow-x:hidden;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="2">.: Estructura </td>
                    <td class="cerrar" style="width:7%" onClick="location.href='ccp-principal.php'">Cerrar</td>
                </tr>

                <tr>
                    <td style="background-repeat:no-repeat; background-position:center;">
                        <ol id="lista2">
                            <li onClick="location.href='cont-compdescuadrados.php'" style="cursor:pointer;">Comprobantes Descuadrados</li>
                            <li onClick="location.href='cont-compdescuadradoscc.php'" style="cursor:pointer;">Comprobantes Descuadrados por centros de costos</li>
                            <li onClick="location.href='cont-comprobantessincontabilizacion.php'" style="cursor:pointer;">Comprobantes sin Contabilizaci&oacute;n</li>
                            <li onClick="location.href='cont-compsincuenta.php'" style="cursor:pointer;">Comprobantes Sin Cuenta Contable</li>
                            <li onClick="location.href='cont-compsinutilizar.php'" style="cursor:pointer;">Comprobante Sin Utilizar</li>
                            <li onClick="location.href='cont-companulados.php'" style="cursor:pointer;">Comprobante Anulados</li>
                            <li onClick="location.href='cont-compincompleto.php'" style="cursor:pointer;">Comprobante Incompleto</li>
                            <li onClick="location.href='cont-compcompleto.php'" style="cursor:pointer;">Comprobante Completos</li>
                            <li onClick="location.href='cont-razonabilidadsaldofinal.php'" style="cursor:pointer;">Razonabilidad saldos finales</li>
                            <li onClick="location.href='cont-variacionesRelativas.php'" style="cursor:pointer;">Variaciones relativas</li>
                            <li onClick="location.href='cont-cuentasdiferentesvig.php'" style="cursor:pointer;">Cuentas no auxiliares</li>
                            <li onClick="location.href='cont-cuentasnoexistentes.php'" style="cursor:pointer;">Cuentas no existentes en el catalogo.</li>
                            <li onClick="location.href='cont-cabecerarepetida.php'" style="cursor:pointer;">Cabeceras repetidas.</li>
                            <li onClick="location.href='cont-comprobantesnegativos.php'" style="cursor:pointer;">Comprobantes negativos.</li>
                            <li onClick="location.href='contabilidad/herramientas/estado-comprobantes/reporte-predial-recibo-caja/reporte'" style="cursor:pointer;">Liquidaciones predial pagas sin recibo de caja.</li>
                        </ol>
                    </td>
                </tr>
            </table>
        </div>
    </form>
</body>

</html>