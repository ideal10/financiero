<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_bd();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>:: Spid - Contabilidad</title>
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/css3.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <?php titlepag(); ?>
</head>
<style>

</style>

<body>

    <span id="todastablas2"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("presu");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("presu"); ?></tr>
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
            <button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
        </div>
    <form name="form2" method="post" action="">
        <table class="inicio">
            <tr>
                <td class="titulos" colspan="2">.: REPORTES FUT</td>
                <td class="cerrar" style="width:7%;"><a href="presu-principal.php">&nbsp;Cerrar</a></td>
            </tr>
            <tr>
                <td class="titulos2" colspan="3">REPORTES FUT</td>
            </tr>
            <tr>
                <td style="width:35%;background:url(imagenes/imgfut.jpg);background-repeat:no-repeat; background-position:center;">
                    <ol id="lista3">
                        <li onClick="location.href='presu-reportesfut01.php'" style="cursor:pointer;">CGR PERSONAL Y COSTOS</li>
                        <li onClick="location.href='presu-reportesfut02.php'" style="cursor:pointer;">CGR PRESUPUESTAL</li>
                        <li onClick="location.href='presu-reportesfut03.php'" style="cursor:pointer;">CONPES PRIMERA INFANCIA</li>
                        <li onClick="location.href='presu-reportesfut04.php'" style="cursor:pointer;">DESPLAZADOS 1</li>
                        <li onClick="location.href='presu-reportesfut05.php'" style="cursor:pointer;">DESPLAZADOS 2</li>
                        <li onClick="location.href='presu-reportesfut06.php'" style="cursor:pointer;">FUT CIERRE FISCAL</li>
                        <li onClick="location.href='presu-reportesfut07.php'" style="cursor:pointer;">FUT CUENTAS POR PAGAR</li>
                        <li onClick="location.href='presu-reportesfut08.php'" style="cursor:pointer;">FUT DEUDA PUBLICA</li>
                        <li onClick="location.href='presu-reportesfut09.php'" style="cursor:pointer;">FUT EJECUCI�N DEL FONDO DE SALUD</a></li>
                        <li onClick="location.href='presu-reportesfut10.php'" style="cursor:pointer;">FUT EXCEDENTES LIQUIDEZ</li>
                        <li onClick="location.href='presu-reportesfut11.php'" style="cursor:pointer;">FUT GASTOS DE INVERSI�N</li>
                        <li onClick="location.href='presu-reportesfut12.php'" style="cursor:pointer;">FUT GASTOS FUNCIONAMIENTO</li>
                        <li onClick="location.href='presu-reportesfut13.php'" style="cursor:pointer;">FUT INDICADORES DE CALIDAD</li>

                    </ol>
                </td>
                <td style="width:35%;background:url(imagenes/imgfut.jpg);background-repeat:no-repeat; background-position:center;">
                    <ol start="14" id="lista3" style="counter-reset: li 13;">
                        <li onClick="location.href='presu-reportesfut14.php'" style="cursor:pointer;">FUT INGRESOS</li>
                        <li onClick="location.href='presu-reportesfut15.php'" style="cursor:pointer;">FUT REGISTRO PRESUPUESTAL</li>
                        <li onClick="location.href='presu-reportesfut16.php'" style="cursor:pointer;">FUT RESERVAS</li>
                        <li onClick="location.href='presu-reportesfut17.php'" style="cursor:pointer;">FUT SERVICIO DEUDA</li>
                        <li onClick="location.href='presu-reportesfut18.php'" style="cursor:pointer;">FUT TESORER�A FONDO DE SALUD</li>
                        <li onClick="location.href='presu-reportesfut19.php'" style="cursor:pointer;">FUT VICTIMAS 1</li>
                        <li onClick="location.href='presu-reportesfut20.php'" style="cursor:pointer;">FUT VIGENCIAS FUTURAS</li>
                        <li onClick="location.href='presu-reportesfut21.php'" style="cursor:pointer;">REGALIAS 1</li>
                        <li onClick="location.href='presu-reportesfut22.php'" style="cursor:pointer;">REGALIAS 2</li>
                        <li onClick="location.href='presu-reportesfut23.php'" style="cursor:pointer;"> CIERRE FISCAL</li>
                        <li onClick="location.href='presu-reportesfut24.php'" style="cursor:pointer;"> GASTOS</li>
                        <li onClick="location.href='presu-reportesfut25.php'" style="cursor:pointer;"> INGRESOS</li>
                        <li onClick="location.href='presu-reportesfut26.php'" style="cursor:pointer;"> TRANSFERENCIAS</li>
                    </ol>
                </td>

            </tr>
        </table>
    </form>
</body>

</html>