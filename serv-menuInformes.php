<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header('Cache-control: private');
date_default_timezone_set('America/Bogota');
if (!checkPermisoLegacy("r", "serv-menuInformes.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="uft8" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Servicios publicos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>

    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onClick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <div class="subpantalla" style="height:70%; overflow-x: hidden; float:left;">
        <table class="inicio">
            <tr>
                <td class="titulos" colspan="2">.: Parametros Facturación </td>
                <td class="cerrar" style="width:7%;"><a href="serv-principal.php">Cerrar</a></td>
            </tr>

            <tr>
                <td>
                    <ol id="lista2">
                        <li onClick="location.href='serv-informeUsuarios'" style="cursor:pointer;">Informe de usuarios</li>
                        <li onClick="location.href='serv-informeIngresosNew'" style="cursor:pointer;">Informe de recaudo generalizado por servicio</li>
                        <li onClick="location.href='serv-reporte_facturacion'" style="cursor:pointer;">Informe de Facturación</li>
                        <li onClick="location.href='serv-informeSubsidios'" style="cursor:pointer;">Informe de subsidios</li>
                        <li onClick="location.href='serv-informeSubsidiosPorUsuario.php'" style="cursor:pointer;">Informe de subsidios por usuario</li>
                        <li onClick="location.href='serv-reporte-suspensiones'" style="cursor:pointer;">Informe suspensiones</li>
                        <li onClick="location.href='serv-reporte_cartera'" style="cursor:pointer;">Informe cartera por usuario</li>
                        <li onClick="location.href='serv-reporteCarteraIntereses'" style="cursor:pointer;">Informe cartera por usuario capital e intereses</li>
                        <li onClick="location.href='serv-menuSUI'" style="cursor:pointer;">Informes SUI</li>
                        <li onClick="location.href='serv-historicoConsumos'" style="cursor:pointer;">Historico de lecturas</li>
                        <li onClick="location.href='serv-verEstadoCartera'" style="cursor:pointer;">Estado de cartera</li>
                        <li onClick="location.href='serv-reporteRecaudos'" style="cursor:pointer;">Reporte de recaudos por periodo</li>
                        <li onClick="location.href='serv-reporteRecaudosPorServicio'" style="cursor:pointer;">Informe de recaudo por servicio y periodo</li>
                        <li onClick="location.href='serv-reporteDesincentivoAcueducto'" style="cursor:pointer;">Informe de desincentivo en acueducto por periodo liquidado</li>
                        <li onClick="location.href='serv-reporteVIATAseo'" style="cursor:pointer;">Informe de VIAT en aseo por periodo liquidado</li>
                        <li onClick="location.href='serv-reporteSeguimientoRecaudos'" style="cursor:pointer;">Informe de seguimiento de recaudos</li>
                        <li onclick="location.href='serv-informeRecaudosConceptos.php'" style="cursor:pointer;">Informe de recaudos por conceptos</li>
                    </ol>
                </td>
            </tr>
        </table>
    </div>

    </div>
    </div>
</body>

</html>