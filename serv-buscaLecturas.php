<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
titlepag();

?>

<!DOCTYPE>

<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-type" content="text/html; charset=utf8" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Servicios publicos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>

    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function despliegamodalm(_valor, _tip, mensa, pregunta) {
            document.getElementById("bgventanamodalm").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventanam').src = "";
            } else {
                switch (_tip) {
                    case "1":
                        document.getElementById('ventanam').src = "ventana-mensaje1.php?titulos=" + mensa;
                        break;
                    case "2":
                        document.getElementById('ventanam').src = "ventana-mensaje3.php?titulos=" + mensa;
                        break;
                    case "3":
                        document.getElementById('ventanam').src = "ventana-mensaje2.php?titulos=" + mensa;
                        break;
                    case "4":
                        document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa + "&idresp=" + pregunta;
                        break;
                }
            }
        }

        function funcionmensaje() {
            var x = window.location.search;
            location.href = "serv-editaUsuario.php" + x;
        }

        function guardar() {
            despliegamodalm('visible', '4', 'Esta Seguro de Modificar', '1');
        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = '2';
                    document.form2.submit();
                    break;
            }
            document.form2.submit();
        }

        function buscaLecturas() {
            var corteValidacion = document.getElementById('corte').value;
            var servicioValidacion = document.getElementById('servicio').value;
            var rutaValidacion = document.getElementById('ruta').value;

            if (corteValidacion != '-1') {
                if (servicioValidacion != '-1') {
                    if (rutaValidacion != '-1') {
                        document.form2.submit();
                    } else {
                        despliegamodalm('visible', '2', 'Seleccione una ruta');
                    }
                } else {
                    despliegamodalm('visible', '2', 'Seleccione un servicio');
                }
            } else {
                despliegamodalm('visible', '2', 'Seleccione un corte');
            }
        }

        function excell() {
            document.form2.action = "serv-reporteLecturasEXCEL.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>

</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='serv-lecturas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='serv-buscaLecturas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Agenda</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('serv-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Duplicar pantalla</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                </svg>
            </button>
            <button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>

    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
        </div>
    </div>

    <form name="form2" method="post" action="">
        <?php
        if (@$_POST['oculto'] == '') {
        }

        if (@$_POST['busca'] == '2') {
        }
        ?>

        <div class="container">
            <table class="inicio" style="width: 99%;">
                <tr>
                    <td class="titulos" colspan="8">Busca Lecturas</td>
                    <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 3cm;">Corte Liquidado:</td>
                    <td style="width: 20%;">
                        <select name="corte" id="corte" class="centrarSelect" style="width: 100%;">
                            <option value="-1" class="aumentarTamaño">SELECCIONE CORTE</option>
                            <?php
                            $sql = "SET lc_time_names = 'es_ES'";
                            mysqli_query($linkbd, $sql);

                            $sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte > 0";
                            $resp = mysqli_query($linkbd, $sqlr);
                            while ($resp && ($row = mysqli_fetch_row($resp))) {
                                if (@$_POST['corte'] == $row[0]) {
                                    echo "<option class='aumentarTamaño' value='$row[0]' SELECTED>$row[1] $row[3] - $row[2] $row[4]</option>";
                                } else {
                                    echo "<option class='aumentarTamaño' value='$row[0]'>$row[1] $row[3] - $row[2] $row[4]</option>";
                                }
                            }
                            ?>
                        </select>
                    </td>

                    <td class="tamano01" style="width: 3cm;">Servicio:</td>
                    <td style="width: 20%;">
                        <select name="servicio" id="servicio" class="centrarSelect" style="width: 100%;">
                            <option value="-1" class="aumentarTamaño">SELECCIONE SERVICIO</option>
                            <?php
                            $sql = "SET lc_time_names = 'es_ES'";
                            mysqli_query($linkbd, $sql);

                            $sqlServicios = "SELECT id, nombre FROM srvservicios WHERE estado = 'S' AND unidad_medida <> 'GASTOS DE OPERACION' ORDER BY id ASC";
                            $resServicios = mysqli_query($linkbd, $sqlServicios);
                            while ($resServicios && ($rowServicios = mysqli_fetch_row($resServicios))) {
                                if (@$_POST['servicio'] == $rowServicios[0]) {
                                    echo "<option class='aumentarTamaño' value='$rowServicios[0]' SELECTED>$rowServicios[1]</option>";
                                } else {
                                    echo "<option class='aumentarTamaño' value='$rowServicios[0]'>$rowServicios[1]</option>";
                                }
                            }
                            ?>
                        </select>
                    </td>

                    <td class="tamano01" style="width: 3cm;">Rutas:</td>
                    <td style="width: 20%;">
                        <select name="ruta" id="ruta" class="centrarSelect" style="width: 100%;">
                            <option value="0" class="aumentarTamaño">TODAS</option>
                            <?php
                            $sql = "SET lc_time_names = 'es_ES'";
                            mysqli_query($linkbd, $sql);

                            $sqlRutas = "SELECT id, nombre FROM srvrutas WHERE estado = 'S'";
                            $resRutas = mysqli_query($linkbd, $sqlRutas);
                            while ($resRutas && ($rowRutas = mysqli_fetch_row($resRutas))) {
                                if (@$_POST['ruta'] == $rowRutas[0]) {
                                    echo "<option class='aumentarTamaño' value='$rowRutas[0]' SELECTED>$rowRutas[1]</option>";
                                } else {
                                    echo "<option class='aumentarTamaño' value='$rowRutas[0]'>$rowRutas[1]</option>";
                                }
                            }
                            ?>
                        </select>
                    </td>

                    <td style="padding-bottom:0px">
                        <em class="botonflecha" id="filtro" onclick="buscaLecturas();">Buscar</em>
                    </td>
                </tr>
            </table>

            <div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
                <img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
            </div>

            <div class="subpantalla" style="height:70%; width:99%; overflow-x:hidden; float:left;">

                <?php
                $crit1 = '';

                if ($_POST['ruta'] != '0') {
                    $crit1 = "AND C.id_ruta = $_POST[ruta]";
                }

                $sqlServicios = "SELECT nombre FROM srvservicios WHERE id = $_POST[servicio]";
                $resServicios = mysqli_query($linkbd, $sqlServicios);
                $rowServicios = $resServicios ? mysqli_fetch_row($resServicios) : null;

                $corteAnt = (int) $_POST['corte'] - 1;
                $x = 0;

                $sqlLectura = "SELECT DISTINCT L.id_cliente, L.lectura_medidor, L.consumo, L.observacion, C.id_tercero, C.id_ruta, C.codigo_ruta, C.cod_usuario FROM srvlectura AS L INNER JOIN srvclientes AS C ON L.id_cliente = C.id WHERE corte = $_POST[corte] AND id_servicio = $_POST[servicio] $crit1 ORDER BY C.id_ruta ASC, C.codigo_ruta ASC";
                $resLectura = mysqli_query($linkbd, $sqlLectura);
                $encontrados = $resLectura ? mysqli_num_rows($resLectura) : null;
                while ($resLectura && ($rowLectura = mysqli_fetch_row($resLectura))) {
                    $sqlLecturaAnt = "SELECT lectura_medidor FROM srvlectura WHERE corte = $_POST[corte] AND id_servicio = $_POST[servicio] AND id_cliente = $rowLectura[0]";
                    $resLecturaAnt = mysqli_query($linkbd, $sqlLecturaAnt);
                    $rowLecturaAnt = $resLecturaAnt ? mysqli_fetch_row($resLecturaAnt) : null;

                    $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = $rowLectura[0]";
                    $resDireccion = mysqli_query($linkbd, $sqlDireccion);
                    $rowDireccion = $resDireccion ? mysqli_fetch_row($resDireccion) : null;

                    $sqlTercero = "SELECT nombre1, nombre2, apellido1, apellido2, razonsocial FROM terceros WHERE id_tercero = '$rowLectura[4]' ";
                    $resTercero = mysqli_query($linkbd, $sqlTercero);
                    $rowTercero = $resTercero ? mysqli_fetch_row($resTercero) : null;

                    if ($rowTercero != '') {
                        if ($rowTercero[4] == '') {
                            $nombreCompleto = $rowTercero[0] . ' ' . $rowTercero[1] . ' ' . $rowTercero[2] . ' ' . $rowTercero[3];
                        } else {
                            $nombreCompleto = $rowTercero[4];
                        }
                    }

                    if ($rowLectura[7] != '') {
                        $_POST['codUsuarios'][$x] = $rowLectura[7];
                    } else {
                        $_POST['codUsuarios'][$x] = '';
                    }

                    if ($nombreCompleto != '') {
                        $_POST['nombres'][$x] = $nombreCompleto;
                    } else {
                        $_POST['nombres'][$x] = '';
                    }

                    if ($rowLectura[5] != '') {
                        $_POST['rutas'][$x] = $rowLectura[5];
                    } else {
                        $_POST['rutas'][$x] = '';
                    }

                    if ($rowLectura[6] != '') {
                        $_POST['codigoRutas'][$x] = $rowLectura[6];
                    } else {
                        $_POST['codigoRutas'][$x] = '';
                    }

                    if ($rowDireccion[0] != '') {
                        $_POST['direcciones'][$x] = $rowDireccion[0];
                    } else {
                        $_POST['direcciones'][$x] = '';
                    }

                    $_POST['servicios'][$x] = $rowServicios[0];

                    if ($rowLecturaAnt[0] != '') {
                        $_POST['lecturasAnt'][$x] = $rowLecturaAnt[0];
                    } else {
                        $_POST['lecturasAnt'][$x] = '';
                    }

                    if ($rowLectura[1] != '') {
                        $_POST['lecturasAct'][$x] = $rowLectura[1];
                    } else {
                        $_POST['lecturasAct'][$x] = '';
                    }

                    if ($rowLectura[2] != '') {
                        $_POST['consumos'][$x] = $rowLectura[2];
                    } else {
                        $_POST['consumos'][$x] = '';
                    }

                    if ($rowLectura[3] != '') {
                        $_POST['observaciones'][$x] = $rowLectura[3];
                    } else {
                        $_POST['observaciones'][$x] = '';
                    }

                    echo "
                            <input type='hidden' name='codUsuarios[]' value='" . $_POST['codUsuarios'][$x] . "'>
                            <input type='hidden' name='nombres[]' value='" . $_POST['nombres'][$x] . "'>
                            <input type='hidden' name='rutas[]' value='" . $_POST['rutas'][$x] . "'>
                            <input type='hidden' name='codigoRutas[]' value='" . $_POST['codigoRutas'][$x] . "'>
                            <input type='hidden' name='direcciones[]' value='" . $_POST['direcciones'][$x] . "'>
                            <input type='hidden' name='servicios[]' value='" . $_POST['servicios'][$x] . "'>
                            <input type='hidden' name='lecturasAnt[]' value='" . $_POST['lecturasAnt'][$x] . "'>
                            <input type='hidden' name='lecturasAct[]' value='" . $_POST['lecturasAct'][$x] . "'>
                            <input type='hidden' name='consumos[]' value='" . $_POST['consumos'][$x] . "'>
                            <input type='hidden' name='observaciones[]' value='" . $_POST['observaciones'][$x] . "'>
                        ";


                    $x++;
                }
                ?>

                <table class="inicio grande">

                    <tr>
                        <td class="titulos" colspan="11">.: Lecturas Usuario</td>
                    </tr>

                    <tr>
                        <td colspan='4'>Barrios Encontrados: <?php echo $encontrados ?></td>
                    </tr>

                    <tr class="titulos2" style='text-align:center;'>
                        <td style="width: 7%">Código usuario</td>
                        <td style="width: 20%">Nombre Usuario</td>
                        <td style="width: 3%">Ruta</td>
                        <td style="width: 7%">Código de ruta</td>
                        <td style="width: 9%">Dirección</td>
                        <td style="width: 7%">Servicio</td>
                        <td style="width: 7%">Lectura Anterior</td>
                        <td style="width: 7%">Lectura Actual</td>
                        <td style="width: 7%">Consumo</td>
                        <td>Observación</td>
                    </tr>

                    <?php
                    $iter = 'saludo1a';
                    $iter2 = 'saludo2';

                    for ($x = 0; $x < count((array) $_POST['codUsuarios']); $x++) {
                    ?>
                        <tr class="<?php echo $iter ?>" style='text-transform:uppercase; text-align:center;'>
                            <td><?php echo $_POST['codUsuarios'][$x] ?></td>
                            <td><?php echo $_POST['nombres'][$x] ?></td>
                            <td><?php echo $_POST['rutas'][$x] ?></td>
                            <td><?php echo $_POST['codigoRutas'][$x] ?></td>
                            <td><?php echo $_POST['direcciones'][$x] ?></td>
                            <td><?php echo $_POST['servicios'][$x] ?></td>
                            <td><?php echo $_POST['lecturasAnt'][$x] ?></td>
                            <td><?php echo $_POST['lecturasAct'][$x] ?></td>
                            <td><?php echo $_POST['consumos'][$x] ?></td>
                            <td><?php echo $_POST['observaciones'][$x] ?></td>
                        </tr>
                    <?php
                        $aux = $iter;
                        $iter = $iter2;
                        $iter2 = $aux;
                    }
                    ?>
                </table>
            </div>
        </div>

        <?php
        if ($_POST['oculto'] == '2') {
        }
        ?>

        <input type="hidden" name="busca" id="busca" value="1" />
        <input type="hidden" name="oculto" id="oculto" value="1" />

        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
            </div>
        </div>


    </form>
    </div>
    </div>
</body>

</html>