<?php
/**
 * RETIRED: Estado comprobantes > Estructura now lives at
 * contabilidad/herramientas/estado-comprobantes/estructura
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/EstadoComprobantesMenuController.php).
 * About twenty legacy screens link back here, so this page forwards them. The code below is kept only as a record.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/estructura');
exit;
?>
<?php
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
        	<div class="d-flex">
            <button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='cont-estadocomprobantes.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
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
                            <li onClick="location.href='contabilidad/herramientas/estado-comprobantes/comprobantes-descuadrados'" style="cursor:pointer;">Comprobantes Descuadrados</li>
                            <li onClick="location.href='cont-compdescuadradoscc.php'" style="cursor:pointer;">Comprobantes Descuadrados por centros de costos</li>
                            <li onClick="location.href='cont-comprobantessincontabilizacion.php'" style="cursor:pointer;">Comprobantes sin Contabilizaci&oacute;n</li>
                            <li onClick="location.href='cont-compsincuenta.php'" style="cursor:pointer;">Comprobantes Sin Cuenta Contable</li>
                            <li onClick="location.href='cont-compsinutilizar.php'" style="cursor:pointer;">Comprobante Sin Utilizar</li>
                            <li onClick="location.href='cont-companulados.php'" style="cursor:pointer;">Comprobante Anulados</li>
                            <li onClick="location.href='cont-compincompleto.php'" style="cursor:pointer;">Comprobante Incompleto</li>
                            <li onClick="location.href='cont-compcompleto.php'" style="cursor:pointer;">Comprobante Completos</li>
                            <li onClick="location.href='contabilidad/herramientas/estado-comprobantes/razonabilidad-saldos-finales'" style="cursor:pointer;">Razonabilidad saldos finales</li>
                            <li onClick="location.href='cont-variacionesRelativas.php'" style="cursor:pointer;">Variaciones relativas</li>
                            <li onClick="location.href='cont-cuentasdiferentesvig.php'" style="cursor:pointer;">Cuentas no auxiliares</li>
                            <li onClick="location.href='cont-cuentasnoexistentes.php'" style="cursor:pointer;">Cuentas no existentes en el catalogo.</li>
                            <li onClick="location.href='cont-cabecerarepetida.php'" style="cursor:pointer;">Cabeceras repetidas.</li>
                            <li onClick="location.href='cont-comprobantesnegativos.php'" style="cursor:pointer;">Comprobantes negativos.</li>
                        </ol>
                    </td>
                </tr>
            </table>
        </div>
    </form>
    </div>
    </div>
</body>

</html>