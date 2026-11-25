<?php
ini_set('max_execution_time', 3600);
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");

$maxVersion = ultimaVersionIngresosCCPET();
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1">
    <meta name="viewport" content="user-scalable=no">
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
            document.form2.action = "ccp-ejecucioningresosexcel.php";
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

    <style>
        label {
            font-size: 13px;
        }

        input {
            height: calc(1em + 0.6rem + 0.5px) !important;
            font-size: 14px !important;
            margin-top: 4px !important;
        }
    </style>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>
    <div class="loading" id="divcarga"><span>Cargando...</span></div>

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
            <button type="button" onClick="location.href='ccp-ejecucionpresupuestal.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>

    <form name="form2" method="post">

        <input type="hidden" name="oculto" value="<?php echo $_POST['oculto'] ?>">

        <div class="row" style="margin: 1px 10px 0px;">
            <div class="col-12">
                <div class="row" style="border-radius:2px; background-color: #E1E2E2;">
                    <div class="col-md-2" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0;">Secci&oacute;n Presupuestal: </label>
                    </div>
                    <div class="col-md-2" style="padding: 4px">

                        <select name="unidadEjecutora" id="unidadEjecutora" style="font-size: 10px; margin-top:4px" class="form-control select" onChange="validar()" onKeyUp="return tabular(event,this)">
                            <option value=''>Todos</option>
                            <?php
                            $sqlr = "select *from pptoseccion_presupuestal where estado='S'";
                            $res = mysqli_query($linkbd, $sqlr);
                            while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                                echo "<option value=$row[0] ";
                                $i = $row[0];
                                if ($i == $_POST['unidadEjecutora']) {
                                    echo "SELECTED";
                                }
                                echo ">" . $row[0] . " - " . $row[2] . "</option>";
                            }
                            ?>
                        </select>
                    </div>
                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0;">Medio pago: </label>
                    </div>
                    <div class="col-md-1" style="padding: 4px">

                        <select name="medioDePago" id="medioDePago" style="font-size: 10px; margin-top:4px" class="form-control select" onChange="validar()" onKeyUp="return tabular(event,this)">
                            <option value=''>Todos</option>
                            <option value='CSF' <?php if ($_POST['medioDePago'] == 'CSF') echo "SELECTED"; ?>>CSF</option>
                            <option value='SSF' <?php if ($_POST['medioDePago'] == 'SSF') echo "SELECTED"; ?>>SSF</option>
                        </select>

                    </div>

                    <div class="col-md-2" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0; ">Vigencia del gasto: </label>
                    </div>
                    <div class="col-md-2" style="padding: 4px">
                        <select name="selectVigenciaGasto" id="selectVigenciaGasto" onChange="validar()" class="form-control select" style="font-size: 10px; margin-top:4px">
                            <option value=''>Todas</option>
                            <?php
                            $sqlr = "select *from ccpet_vigenciadelgasto ";
                            $res = mysqli_query($linkbd, $sqlr);
                            while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                                echo "<option value=$row[1] ";
                                $i = $row[1];
                                if ($i == $_POST['selectVigenciaGasto']) {
                                    echo "SELECTED";
                                }
                                echo ">" . $row[1] . " - " . $row[2] . "</option>";
                            }
                            ?>
                        </select>
                    </div>

                    <!-- <div class="col-md-1" style="display: grid; align-content:center;">
                                    <label for="" style="margin-bottom: 0;">Vigencia: </label>
                                </div>
                                <div class="col-md-1" style="display: grid; align-content:center;">
                                    <select v-model="vigencia" style="width:100%" v-on:Change="cambiaCriteriosBusqueda" class="form-control" style = "font-size: 10px; margin-top:4px">
                                        
                                        <option v-for="year in years" :value="year[0]">{{ year[0] }}</option>
                                    </select>
                                </div> -->

                </div>

                <div class="row" style="border-radius:2px; background-color: #E1E2E2; ">
                    <div class="col-md-2" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0;">Fecha inicial:</label>
                    </div>
                    <div class="col-md-2" style="padding: 1px">
                        <div class="row">
                            <div class="col-md-8" style="padding: 1px; margin-left: 15px;">
                                <input type="text" id="fc_1198971545" name="fechaini" value="<?php echo $_POST['fechaini']; ?>" class="form-control input" title="DD/MM/YYYY" onChange="" placeholder="DD/MM/YYYY">
                            </div>
                            <div class="col-md-2" style="padding: 2px; padding-top: 8px">
                                <a href="#" onClick="displayCalendarFor('fc_1198971545'); ocultarTabla()" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
                            </div>
                        </div>

                    </div>

                    <div class="col-md-1" style="display: grid; align-content:center;">
                        <label for="" style="margin-bottom: 0;">Fecha Final:</label>
                    </div>
                    <div class="col-md-2" style="padding: 1px">
                        <div class="row">
                            <div class="col-md-8" style="padding: 1px; margin-left: 15px;">
                                <input type="text" id="fc_1198971546" name="fechafin" class="form-control input" value="<?php echo $_POST['fechafin']; ?>" title="DD/MM/YYYY" onChange="" placeholder="DD/MM/YYYY">
                            </div>
                            <div class="col-md-2" style="padding: 2px; padding-top: 8px">
                                <a href="#" onClick="displayCalendarFor('fc_1198971546'); ocultarTabla()" tabindex="3" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a>
                            </div>
                        </div>

                    </div>
                    <div class="col-md-2">
                        <button type="button" class="btn btn-success btn-sm" onClick="generarEjecucion()">Generar</button>
                    </div>

                </div>
            </div>
        </div>

        <div class="subpantalla" style="height:420px; width:99.6%; padding:10px !important; background-color: white;">
            <table v-if="show_table_search" class="table table-hover">
                <thead>
                    <tr style="font-size: 90%; background-color: #5AD59C; ">
                        <th style="border-radius: 5px 0px 0px 0px !important;">Detalle</th>
                        <th>C&oacute;digo</th>
                        <th>Nombre</th>
                        <th>Presupuesto inicial</th>
                        <th>Adici&oacute;n</th>
                        <th>Reducci&oacute;n</th>
                        <th>Definitivo</th>
                        <th>Superavit fiscal</th>
                        <th>Recaudos Anteriores</th>
                        <th>Recaudos de consulta</th>
                        <th>Total recaudos</th>
                        <th>Saldo por recaudar</th>
                        <th style="border-radius: 0px 5px 0px 0px !important;">En ejecucion</th>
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

                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
                        $fechaIni = '' . $fecha[3] . '-' . $fecha[2] . '-' . $fecha[1] . '';

                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fechaf);
                        $fechaFin = '' . $fechaf[3] . '-' . $fechaf[2] . '-' . $fechaf[1] . '';

                        $vigencia = $fecha[3];

                        $sql = "SELECT codigo, nombre, tipo FROM cuentasingresosccpet WHERE municipio=1 AND version='$maxVersion' ORDER BY id ASC";

                        $res = mysqli_query($linkbd, $sql);
                        $i = 0;

                        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                            $recaudoPorCuenta = 0;
                            $totalRecaudoCuenta = 0;
                            $saldoPorRecaudar = 0;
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

                            if ($_POST['selectVigenciaGasto'] == '') {
                                $_POST['selectVigenciaGasto'] = '%';
                            }

                            $arregloGastos = reporteIngresosCcpet($rubro, $_POST['unidadEjecutora'], $_POST['medioDePago'], $vigencia, $fechaIni, $fechaFin, '%', $_POST['selectVigenciaGasto']);

                            $recaudoPorCuenta = generaRecaudoCcpet($row[0], $vigencia, $vigencia, $fechaIni, $fechaFin);

                            $totalRecaudoCuenta = $recaudoPorCuenta;

                            $saldoPorRecaudar = $arregloGastos[3] - $totalRecaudoCuenta;

                            $enEjecucion = round((($totalRecaudoCuenta / $arregloGastos[3]) * 100), 2);

                            if ($arregloGastos[0] > 0 || $arregloGastos[1] > 0) {
                                $nombreCuenta = buscaNombreCuentaCCPET($row[0], 1);
                                $cuentas[$row[0]]["numCuenta"] = $row[0];
                                $cuentas[$row[0]]["nomCuenta"] = "$nombreCuenta";
                                $cuentas[$row[0]]["tipo"] = $row[2];
                                $cuentas[$row[0]]["presuInicial"] = $arregloGastos[0];
                                $cuentas[$row[0]]["adicion"] = $arregloGastos[1];
                                $cuentas[$row[0]]["reduccion"] = $arregloGastos[2];
                                $cuentas[$row[0]]["presuDefinitivo"] = $arregloGastos[3];
                                $cuentas[$row[0]]["superavit"] = 0;
                                $cuentas[$row[0]]["recaudosAnteriores"] = 0;
                                $cuentas[$row[0]]["RecaudoPorCuenta"] = $recaudoPorCuenta;
                                $cuentas[$row[0]]["TotalRecaudo"] = $totalRecaudoCuenta;
                                $cuentas[$row[0]]["saldo"] = $saldoPorRecaudar;
                                $cuentas[$row[0]]["enEjecucion"] = $enEjecucion;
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
                            $presupuestoDefinitivo = $cuentas[$key]['presuDefinitivo'];
                            $superavit = $cuentas[$key]['superavit'];
                            $recaudosAnteriores = $cuentas[$key]['recaudosAnteriores'];
                            $recaudoPorCuenta = $cuentas[$key]['RecaudoPorCuenta'];
                            $totalRecaudo = $cuentas[$key]['TotalRecaudo'];
                            $saldo = $cuentas[$key]['saldo'];
                            $enEjecucion = $cuentas[$key]['enEjecucion'];
                            $style = '';
                            $negrilla = 'font-weight: normal;';
                            if ($tipo == 'A') {
                                $negrilla = 'font-weight: bold;';
                            }
                            if ($_POST['unidadEjecutora'] == '%') {
                                $_POST['unidadEjecutora'] = '';
                            }


                            echo "
                                <tr style='$negrilla font-size: 90%; $style'>
                                    <td style='padding-left: 40px; padding-top: 15px'>";
                            if ($tipo == 'C') {
                                echo "<a onClick='verDetalleIngresos($i, \"$numeroCuenta\",\"$_POST[unidadEjecutora]\",\"$_POST[medioDePago]\",\"$vigencia\",\"$fechaIni\",\"$fechaFin\")' style='cursor:pointer;'>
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
                                    <td style='width:300px% !important;'>" . number_format((float) ($presupuestoDefinitivo ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($superavit ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($recaudosAnteriores ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($recaudoPorCuenta ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($totalRecaudo ?? 0), 2, ',', '.') . "</td>
                                    <td style='width:300px% !important;'>" . number_format((float) ($saldo ?? 0), 2, ',', '.') . "</td>
                                    <td style='width: 300px'>" . $enEjecucion . "%</td>
                                    
                                </tr>
                                <input type='hidden' name='codigo[]' value='$numeroCuenta'>
                                <input type='hidden' name='nombre[]' value='$nombreCuenta'>
                                <input type='hidden' name='tipo[]' value='$tipo'>
                                <input type='hidden' name='presupuestoInicial[]' value='$presupuestoInicial'>
                                <input type='hidden' name='adicion[]' value='$adicion'>
                                <input type='hidden' name='reduccion[]' value='$reduccion'>
                                <input type='hidden' name='presupuestoDefinitivo[]' value='$presupuestoDefinitivo'>
                                <input type='hidden' name='superavit[]' value='$superavit'>
                                <input type='hidden' name='recaudosAnteriores[]' value='$recaudosAnteriores'>
                                <input type='hidden' name='recaudoPorCuenta[]' value='$recaudoPorCuenta'>
                                <input type='hidden' name='totalRecaudo[]' value='$totalRecaudo'>
                                <input type='hidden' name='saldo[]' value='$saldo'>
                                <input type='hidden' name='enEjecucion[]' value='$enEjecucion'>
                                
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