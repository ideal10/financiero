<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
    header("Cache-control: no-cache, no-store, must-revalidate");
    header("Content-Type: text/html;charset=uft8");

    require "comun.inc";
    require "funciones.inc";
    require_once 'Helpers/HelperVarios.php';
	require_once 'Librerias/core/Helpers.php';
	require_once "funcionesSP.inc.php";
    
    $linkbd = conectar_v7();
    $linkbd->set_charset("utf8");

    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
	<meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
	<link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
	<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
	<script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>

    <script>
        function buscaOrden() {
            document.form2.submit();
        }

        function anterior() {

            var ordenAnterior = document.form2.anterior.value;

            if (ordenAnterior != "") {
                document.form2.consecutivo.value = parseInt(ordenAnterior);
                document.form2.submit();
            }
        }

        function siguiente() {

            var ordenSiguiente = document.form2.siguiente.value;

            if (ordenSiguiente != "") {
                document.form2.consecutivo.value = parseInt(ordenSiguiente);
                document.form2.submit();
            }
        }

        function reflejar() {
            Swal.fire({
                icon: 'question',
                title: 'Seguro que quieres reflejar?',
                showDenyButton: true,
                confirmButtonText: 'Guardar',
                denyButtonText: 'Cancelar',
            }).then((result) => {
                if (result.isConfirmed) {
                    document.form2.oculto.value = '2';
                    document.form2.submit();
                }
            })
        }
    </script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='cont-ordenactivacion-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Agenda</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Duplicar pantalla</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
                </svg>
            </button>
            <button type="button" onClick="reflejar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Reflejar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='<?=URL?>/contabilidad/herramientas/reflejar/menu'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>

    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>

    <?php

    if (!$_POST['oculto']) {
        $query = "SELECT codigo FROM acticrearact ORDER BY codigo DESC LIMIT 1";
        $row = ($legacyQueryResult = mysqli_query($linkbd, $query)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $_POST['consecutivo'] = $row['codigo'];
    }

    $sqlAnterior = "SELECT codigo FROM acticrearact WHERE codigo = (SELECT MAX(codigo) FROM acticrearact WHERE codigo < '$_POST[consecutivo]')";
    $rowAnterior = ($legacyQueryResult = mysqli_query($linkbd, $sqlAnterior)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $_POST['anterior'] = $rowAnterior['codigo'];

    $sqlSiguiente = "SELECT codigo FROM acticrearact WHERE codigo = (SELECT MIN(codigo) FROM acticrearact WHERE codigo > '$_POST[consecutivo]')";
    $rowSiguiente = ($legacyQueryResult = mysqli_query($linkbd, $sqlSiguiente)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    $_POST['siguiente'] = $rowSiguiente['codigo'];

    $sqlCabActivo = "SELECT codigo, fechareg, documento, valor, estado, origen FROM acticrearact WHERE codigo = '$_POST[consecutivo]' ORDER BY codigo DESC LIMIT 1";
    $rowCabActivo = ($legacyQueryResult = mysqli_query($linkbd, $sqlCabActivo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

    switch ($rowCabActivo['estado']) {
        case 'S':
            $_POST['estadoc'] = $estado = "ACTIVO";
            $estilo = "background-color:#0CD02A; color:white; text-align:center;";
            break;

        case 'N':
            $_POST['estadoc'] = $estado = "ANULADO";
            $estilo = "background-color:#FF0000; color:white; text-align:center;";
            break;

        case 'R':
            $_POST['estadoc'] = $estado = "REVERSADO";
            $estilo = "background-color:#FF0000; color:white; text-align:center;";
            break;
    }

    $_POST['consecutivo'] = $rowCabActivo['codigo'];
    $_POST['fecha'] = date("d-m-Y", strtotime($rowCabActivo['fechareg']));
    $_POST['origen'] = $rowCabActivo['origen'];
    $_POST['rp'] = $rowCabActivo['documento'];
    $_POST['valorTotal'] = "$ " . number_format((float) ($rowCabActivo['valor'] ?? 0), (int) ($_SESSION["ndecimales"] ?? 0), $_SESSION["spdecimal"], $_SESSION["spmillares"]);
    $_POST['estado'] = $estado;
    ?>

    <form name="form2" method="post" action="">

        <input type="hidden" value="1" name="oculto">
        <input type="hidden" name="anterior" id="anterior" value="<?php echo $_POST['anterior'] ?>">
        <input type="hidden" name="siguiente" id="siguiente" value="<?php echo $_POST['siguiente'] ?>">

        <table class="inicio">
            <tr>
                <td class="titulos" colspan="12">:: Reflejar orden de activación PPE</td>
                <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
            </tr>

            <tr>
                <td style="width:2.5cm" class="tamano01">Número orden: </td>
                <td style="width:10%">
                    <a href="#" onclick="anterior();"><img src="imagenes/back.png" alt="anterior"></a>
                    <input type="text" name="consecutivo" id="consecutivo" value="<?php echo $_POST['consecutivo'] ?>" onblur="buscaOrden();" style="width:50%; text-align:center;">
                    <a href="#" onclick="siguiente();"><img src="imagenes/next.png" alt="siguiente"></a>
                </td>

                <td style="width:2.5cm" class="tamano01">Fecha: </td>
                <td>
                    <input type="text" id="fecha" name="fecha" value="<?php echo $_POST['fecha'] ?>" style="text-align:center;" readonly>
                </td>

                <td style="width:2.5cm" class="tamano01">Origen: </td>
                <td>
                    <input type="text" id="origen" name="origen" value="<?php echo $_POST['origen'] ?>" style="text-align:center;" readonly>
                </td>

                <td style="width:2.5cm" class="tamano01">Registro: </td>
                <td>
                    <input type="text" id="rp" name="rp" value="<?php echo $_POST['rp'] ?>" style="text-align:center;" readonly>
                </td>

                <td style="width:2.5cm" class="tamano01">Valor total: </td>
                <td>
                    <input type="text" id="valorTotal" name="valorTotal" value="<?php echo $_POST['valorTotal'] ?>" style="text-align:center;" readonly>
                </td>

                <td style="width:2.5cm" class="tamano01">Estado: </td>
                <td>
                    <input type="text" id="estado" name="estado" value="<?php echo $_POST['estado'] ?>" style="<?php echo $estilo ?>" readonly>
                    <input type="hidden" id="estadoc" name="estadoc" value="<?php echo $_POST['estadoc'] ?>">
                </td>
            </tr>
        </table>

        <div class='subpantalla' style='height:64vh; width:99.2%; margin-top:0px; overflow-x:hidden; resize: vertical;'>
            <table class='inicio'>
                <thead>
                    <tr>
                        <th class="titulosnew00" style="width:10%;">Placa</th>
                        <th class="titulosnew00">Nombre</th>
                        <th class="titulosnew00" style="width:5%;">Clase</th>
                        <th class="titulosnew00" style="width:5%;">Grupo</th>
                        <th class="titulosnew00" style="width:5%;">Tipo</th>
                        <th class="titulosnew00" style="width:5%;">Prototipo</th>
                        <th class="titulosnew00" style="width:5%;">Dependencia</th>
                        <th class="titulosnew00" style="width:5%;">Ubicación</th>
                        <th class="titulosnew00" style="width:5%;">Disposición</th>
                        <th class="titulosnew00" style="width:5%;">CC</th>
                        <th class="titulosnew00" style="width:10%;">Valor</th>
                        <th class="titulosnew00" style="width:10%;">Cuenta Debito</th>
                        <th class="titulosnew00" style="width:10%;">Cuenta Credito</th>
                        <th class="titulosnew00" style="width:5%;">Estado</th>
                    </tr>
                </thead>

                <?php
                    $infoDetalle = [];
                    $sqlDetalles = "SELECT placa, nombre, clasificacion, grupo, tipo, prototipo, area, ubicacion, dispoact, cc, valor, YEAR(fechact), estadoactivo FROM acticrearact_det WHERE codigo = '$_POST[consecutivo]'";
                    $resDetalles = mysqli_query($linkbd, $sqlDetalles);
                    while ($rowDetalles = $resDetalles instanceof \mysqli_result ? mysqli_fetch_assoc($resDetalles) : null) {

                        /* Buscamos cuenta debito que es la que esta programada para cada activo - programacion activos fijos
                        Para encontrar la columna cuenta activo debemos tomar los primeros 6 digitos de la placa, disposicion y cc */
                        $tipo = substr($rowDetalles['placa'], 0, 6);

                        $sqlDebito = "SELECT cuenta_activo FROM acti_activos_det WHERE tipo LIKE '$tipo' AND disposicion_activos = '$rowDetalles[dispoact]' AND centro_costos LIKE '$rowDetalles[cc]'";
                        $rowDebito = ($legacyQueryResult = mysqli_query($linkbd, $sqlDebito)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                        /* Buscamos la cuenta credito que depende del origen del 1 - 4 van por registro presupuestral y de 5 en adelante
                        se busca por origen de activos*/

                        if ($_POST['origen'] < 4) {
                            $vigencia = $rowDetalles['YEAR(fechact)'];

                            $sqlCredito = "SELECT cuenta_debito FROM ccpetdc_detalle WHERE idrp = '$_POST[rp]' AND vigencia = '$vigencia'";
                            $rowCredito = ($legacyQueryResult = mysqli_query($linkbd, $sqlCredito)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                            $cuentaCredito = $rowCredito['cuenta_debito'];
                        } else if ($_POST['origen'] == 4) {

                            $sqlConceptosContables = "SELECT CC.codigo, CC.nombre, CCD.cuenta FROM conceptoscontables AS CC INNER JOIN conceptoscontables_det AS CCD ON CCD.codigo = CC.codigo WHERE CC.modulo = 5 AND CC.tipo = 'CT' AND CCD.tipo = 'CT' AND CCD.cc = '01' ORDER BY CCD.fechainicial DESC";
                            $rowConceptosContables = ($legacyQueryResult = mysqli_query($linkbd, $sqlConceptosContables)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                            $cuentaCredito = $rowConceptosContables[2];
                        } else if ($_POST['origen'] > 4) {

                            $codigo = $_POST['origen'] - 4;

                            if ($codigo <= 9) {
                                $codigo = '0' . $codigo;
                            }

                            $sqlCredito = "SELECT cuenta FROM actiorigenes_det WHERE codigo = '$codigo' AND credito = 'S' AND estado = 'S'";
                            $rowCredito = ($legacyQueryResult = mysqli_query($linkbd, $sqlCredito)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                            $cuentaCredito = $rowCredito['cuenta'];
                        }
                        $numeroFormateado = "$ " . number_format((float) ($rowDetalles['valor'] ?? 0), (int) ($_SESSION["ndecimales"] ?? 0), $_SESSION["spdecimal"], $_SESSION["spmillares"]);

                        echo <<<HTML
                        <tbody>
                            <tr class="saludo1a">
                                <td style="width:5%; text-align:center;">{$rowDetalles['placa']}</td>
                                <td style="text-align:center;">{$rowDetalles['nombre']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['clasificacion']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['grupo']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['tipo']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['prototipo']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['area']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['ubicacion']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['dispoact']}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['cc']}</td>
                                <td style="width:10%; text-align:center;">{$numeroFormateado}</td>
                                <td style="width:10%; text-align:center;">{$rowDebito['cuenta_activo']}</td>
                                <td style="width:10%; text-align:center;">{$cuentaCredito}</td>
                                <td style="width:5%; text-align:center;">{$rowDetalles['estadoactivo']}</td>
                            </tr>
                        </tbody>
                        HTML;
                        $infoDetalle[] = "{$rowDetalles['placa']}|{$rowDetalles['nombre']}|{$rowDetalles['clasificacion']}|{$rowDetalles['grupo']}|{$rowDetalles['tipo']}|{$rowDetalles['prototipo']}|{$rowDetalles['area']}|{$rowDetalles['ubicacion']}|{$rowDetalles['dispoact']}|{$rowDetalles['cc']}|{$numeroFormateado}|{$rowDebito['cuenta_activo']}|{$cuentaCredito}|{$rowDetalles['estadoactivo']}";
                    }
                ?>
            </table>
        </div>
    </form>

    <?php
    if ($_POST['oculto'] == '2') {

        $tipoComprobante = "70";

        $sqlr = "SELECT nit FROM configbasica WHERE estado='S'";
        $row = ($legacyQueryResult = mysqli_query($linkbd, $sqlr)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

        $nit = $row['nit'];
        $consecutivo = $_POST['consecutivo'];

        /* The voucher (type 70) is written through VoucherStore, keeping its stored date and status. */
        $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey((int) $tipoComprobante, (int) $consecutivo);
        $voucherReader = new \Modules\Contabilidad\Comprobante\ComprobanteReader($linkbd);
        $cabeceraActiva = $voucherReader->activeHeader($voucherKey);
        $fechasCabecera = $voucherReader->headerDates($voucherKey);
        $fechaComprobante = $cabeceraActiva?->date ?? ($fechasCabecera[0] ?? date('Y-m-d', strtotime((string) $rowCabActivo['fechareg'])));
        $comprobanteActivo = $cabeceraActiva !== null || $fechasCabecera === [];
        $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fechaComprobante, "Orden de activacion numero $_POST[consecutivo]", replaces: true);

        $sqlDetalles = "SELECT placa, nombre, clasificacion, grupo, tipo, prototipo, area, ubicacion, dispoact, cc, valor, YEAR(fechact), estadoactivo FROM acticrearact_det WHERE codigo = '{$_POST['consecutivo']}'";
        $resDetalles = mysqli_query($linkbd, $sqlDetalles);
        while ($rowDetalles = $resDetalles instanceof \mysqli_result ? mysqli_fetch_assoc($resDetalles) : null) {

            $vigencia = $rowDetalles['YEAR(fechact)'];
            $tipo = substr($rowDetalles['placa'], 0, 6);

            $sqlDebito = "SELECT cuenta_activo FROM acti_activos_det WHERE tipo LIKE '$tipo' AND disposicion_activos = '$rowDetalles[dispoact]' AND centro_costos LIKE '$rowDetalles[cc]'";
            $rowDebito = ($legacyQueryResult = mysqli_query($linkbd, $sqlDebito)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $cuentaDebito = $rowDebito['cuenta_activo'];
            /* Buscamos la cuenta credito que depende del origen del 1 - 4 van por registro presupuestral y de 5 en adelante
            se busca por origen de activos*/

            if ($_POST['origen'] < 4) {
                $sqlCredito = "SELECT cuenta_debito FROM ccpetdc_detalle WHERE idrp = '$_POST[rp]' AND vigencia = '$vigencia'";
                $rowCredito = ($legacyQueryResult = mysqli_query($linkbd, $sqlCredito)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                $cuentaCredito = $rowCredito['cuenta_debito'];
            } else if ($_POST['origen'] == 4) {

                $sqlConceptosContables = "SELECT CC.codigo, CC.nombre, CCD.cuenta FROM conceptoscontables AS CC INNER JOIN conceptoscontables_det AS CCD ON CCD.codigo = CC.codigo WHERE CC.modulo = 5 AND CC.tipo = 'CT' AND CCD.tipo = 'CT' AND CCD.cc = '01' ORDER BY CCD.fechainicial DESC";
                $rowConceptosContables = ($legacyQueryResult = mysqli_query($linkbd, $sqlConceptosContables)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                $cuentaCredito = $rowConceptosContables[2];
            } else if ($_POST['origen'] > 4) {

                $codigo = $_POST['origen'] - 4;

                if ($codigo <= 9) {
                    $codigo = '0' . $codigo;
                }

                $sqlCredito = "SELECT cuenta FROM actiorigenes_det WHERE codigo = '$codigo' AND credito = 'S' AND estado = 'S'";
                $rowCredito = ($legacyQueryResult = mysqli_query($linkbd, $sqlCredito)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                $cuentaCredito = $rowCredito['cuenta'];
            }

            //Debito
            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaDebito, (string) $nit, (string) $rowDetalles['cc'], (string) $rowDetalles['nombre'], (float) $rowDetalles['valor'], 0.0, ['asset_number' => (float) $rowDetalles['placa']]));

            //Credito
            $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuentaCredito, (string) $nit, (string) $rowDetalles['cc'], (string) $rowDetalles['nombre'], 0.0, (float) $rowDetalles['valor'], ['asset_number' => (float) $rowDetalles['placa']]));
        }

        if ($draft->lines() === []) {
            /* No lines: no voucher is written, the stored one is deleted. */
            \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
            $resultado = ['status' => true, 'msg' => ''];
            if ($fechasCabecera !== []) {
                try {
                    (new \Modules\Contabilidad\Comprobante\ComprobanteStore($linkbd))->delete($voucherKey, \Modules\Contabilidad\Comprobante\WriteGuard::forUser(new \Modules\Contabilidad\PeriodoCerrado($linkbd), (string) $_SESSION['cedulausu']));
                } catch (\Modules\Contabilidad\Comprobante\InvalidComprobanteWrite $e) {
                    $resultado = ['status' => false, 'msg' => $e->getMessage()];
                }
            }
        } else {
            $resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::reflectForUser($voucherKey, $linkbd, (string) $_SESSION['cedulausu'], $comprobanteActivo);
        }
        if (! $resultado['status']) {
            echo "
        <script>
            Swal.fire({
                icon: 'error',
                title: 'Error!',
                text: " . json_encode($resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . ",
                confirmButtonText: 'Continuar',
                confirmButtonColor: '#FF121A'
            });
        </script>";
        } else {

        $ordenActivacion = $_POST['consecutivo'];
        $fechaActivacion = $_POST['fecha'];
        $origenActivacion = $_POST['origen'];
        $registroActivacion = $_POST['rp'];
        $valorActivacion = $_POST['valorTotal'];
        $estadoActivacion =$_POST['estadoc'];


        $info = [
            "cabecera" => [
                "Orden|$ordenActivacion",
                "Fecha |$fechaActivacion",
                "Origen|$origenActivacion",
                "Registro|$registroActivacion",
                "Valor|$valorActivacion",
                "Estado|$estadoActivacion",
            ],
            "detalle" => [
                "columnas"  => ["Placa","Nombre","Clase","Grupo","Tipo","Prototipo","Dependencia","Ubicación","Disposición","CC","Valor","Cuenta debito","Cuenta credito","Estado"],
                "contenido" => $infoDetalle,
            ]
        ];

        HelperVarios::auditoria($ordenActivacion, 'reflejar',"reflejar orden de activación",$info);

        echo "
        <script>
            Swal.fire({
                icon: 'success',
                title: 'Reflejado exitoso!',
                }).then((result) => {
                if (result.value) {
                    document.form2.submit();
                } 
            })
        </script>";
        }
    }
    ?>
    </div>
    </div>
</body>

</html>