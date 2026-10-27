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
    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='cont-estadocomprobantes.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atras</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>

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