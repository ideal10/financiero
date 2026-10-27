<?php
require "comun.inc";
require "funciones.inc";
session_start();
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>:: IDEAL 10 - Contabilidad</title>
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/css3.css" rel="stylesheet" type="text/css" />
    <style>
        ol {
            height: 425px;
            overflow-y: auto;
        }
    </style>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script>
        //************* ver reporte ************
        //***************************************
        function verep(idfac) {
            document.form1.oculto.value = idfac;
            document.form1.submit();
        }
        //************* genera reporte ************
        //***************************************
        function genrep(idfac) {
            document.form2.oculto.value = idfac;
            document.form2.submit();
        }
        //************* genera reporte ************
        //***************************************
        function guardar() {
            if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.acuerdo.value != '') {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.submit();
                }
            } else {
                alert('Faltan datos para completar el registro');
                document.form2.fecha.focus();
                document.form2.fecha.select();
            }
        }

        function clasifica(formulario) {
            //document.form2.action="presu-recursos.php";
            document.form2.submit();
        }
    </script>
    <?php titlepag(); ?>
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
            <button type="button" onclick="location.href='cont-programacioncontable.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atr&aacute;s</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
    <?php
    $vigencia = date('Y');
    ?>
    <?php
    if (!$_POST['oculto']) {
        $fec = date("d/m/Y");
        $_POST['fecha'] = $fec;
        $_POST['vigencia'] = $vigencia;
        $_POST['valoradicion'] = 0;
        $_POST['valorreduccion'] = 0;
        $_POST['valortraslados'] = 0;
        $_POST['valor'] = 0;
    }
    ?>
    <form name="form2" method="post" action="">
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="1">.: Configuracion Contable </td>
                <td width="61" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
            </tr>

            <tr>
                <td>
                    <ol id="lista2">
                        <li onclick="location.href='serv-buscaconceservicios.php'" style="cursor:pointer;">Conceptos Contables de Cargo Fijo</li>
                        <li onclick="location.href='serv-conceConsumoBasicoBuscar.php'" style="cursor:pointer;">Conceptos Contables de Consumo Basico</li>
                        <li onclick="location.href='serv-conceConsumoConLecturaBuscar.php'" style="cursor:pointer;">Conceptos Contables de Consumo con Lectura</li>
                        <li onclick="location.href='serv-buscaconcecontribuciones.php'" style="cursor:pointer;">Conceptos Contables de Contribuciones</li>
                        <li onclick="location.href='serv-buscaconcesubsidios.php'" style="cursor:pointer;">Conceptos Contables de Subsidios</li>
                        <li onclick="location.href='serv-buscaconceexoneracion.php'" style="cursor:pointer;">Conceptos Contables de Exoneracion</li>
                        <li onclick="location.href='serv-buscaconceotroscobros.php'" style="cursor:pointer;">Conceptos Contables de Otros Cobros</li>
                        <li onclick="location.href='serv-conceAcuerdoPagoBuscar.php'" style="cursor:pointer;">Conceptos Contables de Acuerdos de Pago</li>
                        <li onclick="location.href='serv-conceAnticipoBuscar.php'" style="cursor:pointer;">Conceptos Contables de Anticipo de Pago</li>
                        <li onclick="location.href='serv-conceInteresMoratorioBuscar.php'" style="cursor:pointer;">Conceptos Contables de Interes Mora</li>
                        <li onclick="location.href='serv-conce-buscaAlumbrado.php'" style="cursor:pointer;">Conceptos Contables de Alumbrado</li>
                    </ol>
                </td>

            </tr>
        </table>
    </form>
    </table>
</body>

</html>