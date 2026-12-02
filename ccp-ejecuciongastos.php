<?php
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6 
date_default_timezone_set("America/Bogota");

$maxVersion = ultimaVersionGastosCCPET();
?>

<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 SAS - Presupuesto</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/funciones.js"></script>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="JQuery/jquery-1.12.0.min.js"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.0/css/bootstrap.min.css" integrity="sha384-9aIt2nRpC12Uk9gS9baDl411NQApFmC26EwAOH8WgZl5MYYxFfc+NcPb1dKGj7Sk" crossorigin="anonymous">

    <link href="https://maxcdn.bootstrapcdn.com/font-awesome/4.7.0/css/font-awesome.min.css" rel="stylesheet">
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <?php titlepag(); ?>

    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function excell() {
            document.form2.action = "ccp-ejecuciongastosexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function excell1() {
            document.form2.action = "ccp-ejecuciongastosexcel1.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function validar() {
            document.form2.submit();
        }

        function generarEjecucion() {
            document.form2.oculto.value = '3';
            document.form2.submit();
        }
    </script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onClick="location.href='#'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='#'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onClick='excell1()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel Acumulado</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='ccp-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <div class="row" style="margin: 5px 4px 0px">
        <div class="col-12">
            <form name="form2" method="post">
                <div class="loading" id="divcarga"><span>Cargando...</span></div>
                <input type="hidden" name="oculto" value="<?php echo $_POST['oculto'] ?>">

                <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">

                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Fecha ini: </label>
                    </div>
                    <div class="col-2 container--crear__datos container row">
                        <div class="col-9">
                            <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>" class="form-control imput--fecha" aria-describedby="basic-addon1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" style="margin-top:5px;">
                        </div>
                        <div class="col-2">
                            <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario">
                                <img src="imagenes/calendario04.png" style="width:30px; padding-top:5px;padding-left: -5px;" /></a>
                        </div>
                    </div>

                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Fecha fin: </label>
                    </div>
                    <div class="col-2 container--crear__datos container row">
                        <div class="col-9">
                            <input type="text" name="fechafin" value="<?php echo @$_POST['fechafin']; ?>" class="form-control imput--fecha" aria-describedby="basic-addon1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" style="margin-top:5px;">
                        </div>
                        <div class="col-2">
                            <a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario">
                                <img src="imagenes/calendario04.png" style="width:30px; padding-top:5px;padding-left: -5px;" /></a>
                        </div>
                    </div>


                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Unidad: </label>
                    </div>
                    <div class="col-md-1" style="padding: 4px">
                        <select name="unidadEjecutora" id="unidadEjecutora" style="width:85%;" class="form-control select" onChange="validar()" onKeyUp="return tabular(event,this)">
                            <option value=''>Todos</option>
                            <?php
                            $sqlr = "select *from pptouniejecu where estado='S'";
                            $res = mysqli_query($linkbd, $sqlr);
                            while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                                echo "<option value=$row[0] ";
                                $i = $row[0];
                                if ($i == $_POST['unidadEjecutora']) {
                                    echo "SELECTED";
                                }
                                echo ">" . $row[0] . " - " . $row[1] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-2" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; font-weight: bold">Medio de pago: </label>
                    </div>
                    <div class="col-md-1" style="padding: 4px">
                        <select name="medioDePago" id="medioDePago" style="width:85%;" class="form-control select" onChange="validar()" onKeyUp="return tabular(event,this)">
                            <option value=''>Todos</option>
                            <option value='CSF' <?php if ($_POST['medioDePago'] == 'CSF') echo "SELECTED"; ?>>CSF</option>
                            <option value='SSF' <?php if ($_POST['medioDePago'] == 'SSF') echo "SELECTED"; ?>>SSF</option>
                        </select>
                    </div>

                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <button type="button" class="btn btn-primary" name="Generar" id="Generar" onClick="generarEjecucion()">
                            Generar
                        </button>
                    </div>
                </div>
        </div>
    </div>
    <div class="subpantalla" style="height:450px; width:99.6%; padding:10px !important; background-color: white;">
        <table v-if="show_table_search" class="table table-hover">
            <thead>
                <tr style="font-size: 90%; background-color: #5AD59C; ">
                    <th style="border-radius: 5px 0px 0px 0px !important;">Detalle</th>
                    <th>C&oacute;digo</th>
                    <th>Nombre</th>
                    <th>Inicial</th>
                    <th>Adici&oacute;n</th>
                    <th>Reducci&oacute;n</th>
                    <th>Credito</th>
                    <th>Contracredito</th>
                    <th>Definitivo</th>
                    <th>Disponibilidad</th>
                    <th>Compromiso</th>
                    <th>Obligacion</th>
                    <th>Pago</th>
                    <th style="border-radius: 0px 5px 0px 0px !important;">Saldo</th>
                </tr>
            </thead>
            <tbody>
                <?php

                if ($_POST['oculto'] == "") {
                    echo "<script>document.getElementById('divcarga').style.display='none';</script>";
                }

                if ($_POST['oculto'] == '3') {
                    $crit2 = '';
                    $vigencia = '';
                    $critinv2 = '';

                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                    $fechaIni = '' . $fecha[3] . '-' . $fecha[2] . '-' . $fecha[1] . '';

                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fechaf);
                    $fechaFin = '' . $fechaf[3] . '-' . $fechaf[2] . '-' . $fechaf[1] . '';

                    $vigencia = $fecha[3];

                    $sql = "SELECT codigo, nombre, tipo FROM cuentasccpet WHERE municipio=1 AND version='$maxVersion' ORDER BY id ASC";
                    $res = mysqli_query($linkbd, $sql);
                    $i = 0;

                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $valorTotal = 0;
                        $valorCxp = 0;
                        $valorEgreso = 0;
                        $rubro = '';
                        $negrilla = 'font-weight: normal;';
                        $rubro = $row[0];

                        if ($row[2] == 'A') {
                            $rubro = $row[0] . '%';
                            $negrilla = 'font-weight: bold;';
                        }

                        if ($_POST['unidadEjecutora'] == '') {
                            $_POST['unidadEjecutora'] = '%';
                        }

                        $arregloGastos = reporteGastosCcpet($rubro, $_POST['unidadEjecutora'], $_POST['medioDePago'], $vigencia, $fechaIni, $fechaFin);

                        if ($arregloGastos[0] > 0 || $arregloGastos[1] > 0 || $arregloGastos[3] > 0) {
                            $nombreCuenta = buscaNombreCuentaCCPET($row[0]);
                            $cuentas[$row[0]]["numCuenta"] = $row[0];
                            $cuentas[$row[0]]["nomCuenta"] = "$nombreCuenta";
                            $cuentas[$row[0]]["tipo"] = $row[2];
                            $cuentas[$row[0]]["presuInicial"] = $arregloGastos[0];
                            $cuentas[$row[0]]["adicion"] = $arregloGastos[1];
                            $cuentas[$row[0]]["reduccion"] = $arregloGastos[2];
                            $cuentas[$row[0]]["credito"] = $arregloGastos[3];
                            $cuentas[$row[0]]["conCredito"] = $arregloGastos[4];
                            $cuentas[$row[0]]["presuDefinitivo"] = $arregloGastos[5];
                            $cuentas[$row[0]]["cdp"] = $arregloGastos[6];
                            $cuentas[$row[0]]["rp"] = $arregloGastos[7];
                            $cuentas[$row[0]]["cxp"] = $arregloGastos[8];
                            $cuentas[$row[0]]["egreso"] = $arregloGastos[9];
                            $cuentas[$row[0]]["saldo"] = $arregloGastos[10];
                        }
                    }

                    $i = 0;

                    foreach ($cuentas as $key => $value) {
                        $numeroCuenta = $cuentas[$key]['numCuenta'];
                        $nombreCuenta = $cuentas[$key]['nomCuenta'];
                        $tipo = $cuentas[$key]['tipo'];
                        $presupuestoInicial = $cuentas[$key]['presuInicial'];
                        $adicion = $cuentas[$key]['adicion'];
                        $reduccion = $cuentas[$key]['reduccion'];
                        $credito = $cuentas[$key]['credito'];
                        $contracredito = $cuentas[$key]['conCredito'];
                        $presupuestoDefinitivo = $cuentas[$key]['presuDefinitivo'];
                        $cdp = $cuentas[$key]['cdp'];
                        $rp = $cuentas[$key]['rp'];
                        $cxp = $cuentas[$key]['cxp'];
                        $egreso = $cuentas[$key]['egreso'];
                        $saldo = $cuentas[$key]['saldo'];
                        $style = '';
                        if (round($saldo, 0) < 0 || round($rp, 0) > round($cdp, 0) || round($egreso, 0) > round($cxp, 0) || round($cxp, 0) > round($rp, 0)) {
                            $style = 'background: yellow';
                        }
                        $negrilla = 'font-weight: normal;';
                        if ($tipo == 'A') {
                            $negrilla = 'font-weight: bold;';
                        }
                        if ($_POST['unidadEjecutora'] == '%') {
                            $_POST['unidadEjecutora'] = '';
                        }

                        $compromisoEnEjecucion = $rp - $cxp;
                        $cuentasPorPagar = $cxp - $egreso;


                        echo "
                                <tr style='$negrilla font-size: 90%; $style'>
                                    <td style='padding-left: 40px; padding-top: 15px'>";
                        if ($tipo == 'C') {
                            echo "<a onClick='verDetalleGastos($i, \"$numeroCuenta\",\"$_POST[unidadEjecutora]\",\"$_POST[medioDePago]\",\"$vigencia\",\"\",\"$fechaIni\",\"$fechaFin\")' style='cursor:pointer;'>
                                        <img id='img" . $i . "' style='width: 15px;' src='imagenes/plus.gif'>
                                        </a> 
                                        ";
                        }
                        echo "
                                    </td>
                                    <td>$numeroCuenta</td>
                                    <td>$nombreCuenta</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($presupuestoInicial ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($adicion ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($reduccion ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($credito ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($contracredito ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($cdp ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($rp ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($cxp ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($egreso ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($saldo ?? 0), 2, ',', '.') . "</td>
                                    
                                </tr>
                                <input type='hidden' name='codigo[]' value='$numeroCuenta'>
                                <input type='hidden' name='nombre[]' value='$nombreCuenta'>
                                <input type='hidden' name='tipo[]' value='$tipo'>
                                <input type='hidden' name='presupuestoInicial[]' value='$presupuestoInicial'>
                                <input type='hidden' name='adicion[]' value='$adicion'>
                                <input type='hidden' name='reduccion[]' value='$reduccion'>
                                <input type='hidden' name='credito[]' value='$credito'>
                                <input type='hidden' name='contracredito[]' value='$contracredito'>
                                <input type='hidden' name='presupuestoDefinitivo[]' value='$presupuestoDefinitivo'>
                                <input type='hidden' name='cdp[]' value='$cdp'>
                                <input type='hidden' name='rp[]' value='$rp'>
                                <input type='hidden' name='cxp[]' value='$cxp'>
                                <input type='hidden' name='egreso[]' value='$egreso'>
                                <input type='hidden' name='saldo[]' value='$saldo'>
                                <input type='hidden' name='compromisoEnEjecucion[]' value='$compromisoEnEjecucion'>
                                <input type='hidden' name='cuentasPorPagar[]' value='$cuentasPorPagar'>
                                
                                <tr cellspacing='0' cellpadding='0' style = ''>
                                    <td align='center' style='padding: 0px !important; border: 0px'></td>
                                    <td colspan='13' align='right' style='padding: 0px !important; border: 0px'>
                                        <div id='detalle" . $i . "' style='display:none;'></div>
                                    </td>
                                </tr>";

                        $i++;
                    }

                    echo "<script>document.getElementById('divcarga').style.display='none';</script>";
                }
                ?>
                </form>
            </tbody>
        </table>
    </div>
    </div>
    </div>
</body>

</html>