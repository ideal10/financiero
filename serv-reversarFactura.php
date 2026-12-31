<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=iso-8859-1");
require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IDEAL 10 - Servicios publicos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

    <style>
    </style>

    <script>
        function despliegamodal2(_valor, _table) {
            document.getElementById('bgventanamodal2').style.visibility = _valor;

            if (_table == 'srvmedidores') {
                document.getElementById('ventana2').src = 'medidores-ventana.php?table=' + _table;
            } else if (_table == 'srvclientes') {
                document.getElementById('ventana2').src = 'ventana-clienteservicio.php?table=' + _table;
            }
        }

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
            var idban = document.getElementById('numeroFactura').value;
            var corte = document.getElementById('corte').value;

            document.location.href = "serv-verFacturacion.php?idban=" + idban + '&corte=' + corte;
        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = '2';
                    document.form2.submit();
                    break;
            }
        }

        function guardar() {
            var consecutivo = document.getElementById('consecutivo').value;
            var numeroFactura = document.getElementById('numeroFactura').value;
            var fecha = document.getElementById('fecha').value;
            var concepto = document.getElementById('concepto').value;

            if (consecutivo.trim() != '' && numeroFactura.trim() != '' && fecha.trim() != '' && concepto.trim() != '') {
                despliegamodalm('visible', '4', 'Esta seguro de reversar la factura?', '1');
            } else {
                despliegamodalm('visible', '2', 'Falta información para realizar la reversion');
            }
        }

        function atras() {
            var idban = document.getElementById('numeroFactura').value;
            var corte = document.getElementById('corte').value;

            document.location.href = "serv-verFacturacion.php?idban=" + idban + '&corte=' + corte;
        }
    </script>
</head>

<?php titlepag(); ?>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'serv']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'serv']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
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
            <button type="button" onclick="atras()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
        </div>
    </div>

    <form name="form2" method="post" action="">
        <?php
        if (@$_POST['oculto'] == '') {
            $_POST['consecutivo'] = selconsecutivo('srvreversion_factura', 'id');
            $_POST['numeroFactura'] = $_GET['cd'];
            $_POST['corte'] = $_GET['corte'];
        }
        ?>

        <div>
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="6">.: Reversi&oacute;n Factura</td>

                    <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 3cm;">Consecutivo:</td>
                    <td style="width: 15%;">
                        <input type="text" name="consecutivo" id="consecutivo" value="<?php echo $_POST['consecutivo'] ?>" style="height: 30px; text-align:center; width: 98%;" readonly>
                    </td>

                    <td class="tamano01" style="width: 3cm;">Numero Factura:</td>
                    <td style="width: 15%;">
                        <input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo $_POST['numeroFactura'] ?>" style="height: 30px; text-align:center; width: 98%;" readonly>
                    </td>

                    <td class="tamano01" style="width: 3cm;">Fecha de Reversi&oacute;n:</td>
                    <td>
                        <input type="text" name="fecha" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fecha" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="width:80%;height: 30px; text-align:center;" readonly>&nbsp;
                        <img src="imagenes/calendario04.png" onClick="displayCalendarFor('fecha');" title="Calendario" class="icobut" />
                    </td>
                </tr>

                <tr>
                    <td class="tamano01">Concepto de Reversi&oacute;n:</td>
                    <td colspan="5">
                        <input type="text" name="concepto" id="concepto" value="<?php echo $_POST['concepto'] ?>" style="height: 30px; width:100%">
                    </td>
                </tr>
            </table>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1">
        <input type="hidden" name="corte" id="corte" value="<?php echo $_POST['corte'] ?>">

    </form>

    <?php
    if (@$_POST['oculto'] == '2') {
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $f);
        $fecha = "$f[3]-$f[2]-$f[1]";
        $vigencia = $f[3];
        mysqli_begin_transaction($linkbd);

        //Primero hacer la reversión en el kardex
        $sqlFacturacion = "SELECT * FROM srvdetalles_facturacion WHERE numero_facturacion = $_POST[numeroFactura] ORDER BY id_tipo_cobro ASC";
        $resFacturacion = mysqli_query($linkbd, $sqlFacturacion);
        while ($rowFacturacion = $resFacturacion instanceof \mysqli_result ? mysqli_fetch_assoc($resFacturacion) : null) {
            switch ($rowFacturacion['id_tipo_cobro']) {
                case 1:
                    $cargoFijo = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$cargoFijo', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 2:
                    $consumoBasico = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$consumoBasico', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 3:
                    $consumoConLectura = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$consumoConLectura', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 4:
                    $otroCobro = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$otroCobro', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 5:
                    $subsidio = $rowFacturacion['debito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '$subsidio', '0', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 6:
                    $exoneracion = $rowFacturacion['debito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '$exoneracion', '0', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 7:
                    $contribucion = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$contribucion', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 8:
                    $saldoAnterior = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$saldoAnterior', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                case 9:
                    $acuerdoPago = $rowFacturacion['credito'];
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES('$rowFacturacion[corte]', '$rowFacturacion[id_cliente]', '$rowFacturacion[numero_facturacion]', '301', '$fecha', '$rowFacturacion[id_servicio]', '$rowFacturacion[id_tipo_cobro]', '0', '$acuerdoPago', '0', 'S')";
                    mysqli_query($linkbd, $sql);
                    break;

                default:
                    $sinIdentificar = $rowFacturacion['credito'] - $rowFacturacion['debito'];
                    break;
            }
        }

        //Cambio de estado de factura a reversado
        $sqlCorte = "UPDATE srvcortes_detalle SET estado_pago = 'R' WHERE numero_facturacion = '$_POST[numeroFactura]'";
        mysqli_query($linkbd, $sqlCorte);

        $sqlCorte = "SELECT * FROM srvcortes_detalle WHERE numero_facturacion = '$_POST[numeroFactura]'";
        $resCorte = mysqli_query($linkbd, $sqlCorte);
        $rowCorte = $resCorte instanceof \mysqli_result ? mysqli_fetch_assoc($resCorte) : null;

        $tercero = '';
        $cuenta = [];
        $cc = [];
        $valdebito = [];
        $valcredito = [];

        //reversado en contabilidad de la facturacion
        $sqlBuscaComprobantes = "SELECT * FROM comprobante_det WHERE id_comp = '29 $_POST[numeroFactura]'";
        $resBuscaComprobantes = mysqli_query($linkbd, $sqlBuscaComprobantes);
        while ($rowBuscaComprobantes = $resBuscaComprobantes instanceof \mysqli_result ? mysqli_fetch_assoc($resBuscaComprobantes) : null) {
            $tercero = $rowBuscaComprobantes['tercero'];
            $cuenta[] = $rowBuscaComprobantes['cuenta'];
            $cc[] = $rowBuscaComprobantes['centrocosto'];
            $valdebito[] = $rowBuscaComprobantes['valdebito'];
            $valcredito[] = $rowBuscaComprobantes['valcredito'];
        }

        /*
         * The reversal voucher (type 2029, numbered as the reversal document) is written through
         * VoucherStore in the same transaction as the reversal; a refused voucher rolls it all back.
         */
        $sqlReversarFactura = "INSERT INTO srvreversion_factura (corte, factura_origen, motivo, fecha) VALUES ('$rowCorte[id_corte]', '$_POST[numeroFactura]', '$_POST[concepto]', '$fecha')";
        if (mysqli_query($linkbd, $sqlReversarFactura)) {
            $consecutivoReversion = (int) mysqli_insert_id($linkbd);
            $voucherKey = new \Modules\Contabilidad\Comprobante\ComprobanteKey(2029, $consecutivoReversion);
            $draft = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::open($voucherKey, $fecha, 'Reversado Facturacion corte ' . ($corte ?? '') . " de la factura numero $_POST[numeroFactura]");
            for ($i = 0; $i < count($cuenta); $i++) {
                if ($valdebito[$i] != 0) {
                    $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuenta[$i], (string) $tercero, (string) $cc[$i], "Reversado de la factura $_POST[numeroFactura]", 0.0, (float) $valdebito[$i]));
                } elseif ($valcredito[$i] != 0) {
                    $draft->add(\Modules\Contabilidad\Comprobante\ComprobanteLine::of((string) $cuenta[$i], (string) $tercero, (string) $cc[$i], "Reversado de la factura $_POST[numeroFactura]", (float) $valcredito[$i], 0.0));
                }
            }
            if ($draft->lines() === []) {
                /* The original has no lines: no reversal voucher is written (the store refuses an empty one). */
                \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::forget($voucherKey);
                mysqli_commit($linkbd);
                echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
            } elseif (($resultado = \Modules\Contabilidad\Comprobante\LegacyComprobanteDrafts::saveForUser($voucherKey, $linkbd, (string) ($_SESSION['cedulausu'] ?? '')))['status']) {
                $sqlReversar = "INSERT INTO comprobante_rev (tipo_comprobante_origen, num_comprobante_origen, tipo_comprobante_rev, num_comprobante_rev) VALUES ('29', '$_POST[numeroFactura]', '2029', '$consecutivoReversion')";
                mysqli_query($linkbd, $sqlReversar);
                mysqli_commit($linkbd);
                echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
            } else {
                mysqli_rollback($linkbd);
                echo "<script>despliegamodalm('visible','2',encodeURIComponent(" . json_encode('No se pudo ejecutar la peticion: ' . $resultado['msg'], JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) . "));</script>";
            }
        } else {
            mysqli_rollback($linkbd);
            echo "<script>despliegamodalm('visible','2','No se pudo ejecutar la peticion: $e');</script>";
        }
    }
    ?>
    </div>
    </div>
</body>

</html>