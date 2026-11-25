<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
//error_reporting(E_ALL);
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 SAS - Servicios publicos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script>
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
            var consecutivo = document.getElementById('consecutivo').value;
            document.location.href = "serv-recaudoCompletoVisualizar.php?idban=" + consecutivo;
        }

        function actualizar() {
            document.form2.submit();
        }

        function guardar() {
            var validacionRecaudo = document.getElementById('modoRecaudo').value;
            var numeroFactura = document.getElementById('numeroFactura').value;
            var valor = document.getElementById('valor').value;
            var tipoMovimiento = document.getElementById('tipoMovimiento').value;

            if (numeroFactura == "" || valor == "" || tipoMovimiento == "" || validacionRecaudo == "-1") {
                despliegamodalm('visible', '2', 'Falta información para crear el recibo de caja');
                return false;
            }

            if (validacionRecaudo == "banco" && document.getElementById('banco').value == "") {
                despliegamodalm('visible', '2', 'Debe seleccionar cuenta bancaria');
                return false;
            }

            despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
        }

        function despliegamodal2(_valor, modal) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                if (modal == 'cuentasBancarias') {
                    document.getElementById('ventana2').src = "cuentasBancarias-ventana.php";
                }
                if (modal == 'clientes') {
                    document.getElementById('ventana2').src = "serv-ventana-recaudoClientes.php";
                }
            }
        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = '2';
                    document.form2.submit();
                    break;
            }
        }

        function buscarFactura() {
            if (document.form2.numeroFactura.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        function validar() {
            document.form2.submit();
        }
    </script>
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
            <button type="button" onclick="location.href='serv-recaudoCompleto.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='serv-recaudoCompletoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="location.href='serv-menuRecaudo.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);

        if (@$_POST['oculto'] == "") {
            $_POST['fecha_pago'] = date("d/m/Y");
            $_POST['consecutivo'] = selconsecutivo('srvrecibo_caja', 'consecutivo');
        }

        if (@$_POST['bc'] == '1') {
            $sqlConsultaFactura = "SELECT estado_pago FROM srvcortes_detalle WHERE numero_facturacion = '$_POST[numeroFactura]' ";
            $resConsultaFactura = mysqli_query($linkbd, $sqlConsultaFactura);
            $rowConsultaFactura = $resConsultaFactura instanceof \mysqli_result ? mysqli_fetch_row($resConsultaFactura) : null;

            if ($rowConsultaFactura[0] == 'S') {
                $sqlDetallesFacturacion = "SELECT id_cliente FROM srvdetalles_facturacion WHERE numero_facturacion = '" . $_POST['numeroFactura'] . "' ";
                $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                $rowDetallesFacturacion2 = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                $sqlCorteDetalles = "SELECT id_cliente,numero_facturacion,estado_pago,id_corte FROM srvcortes_detalle WHERE numero_facturacion = '" . $_POST['numeroFactura'] . "' ";
                $resCorteDetalles = mysqli_query($linkbd, $sqlCorteDetalles);
                $rowCorteDetalles = $resCorteDetalles instanceof \mysqli_result ? mysqli_fetch_row($resCorteDetalles) : null;

                $_POST['id_cliente'] = $rowCorteDetalles[0];

                if ($rowCorteDetalles[2] == 'S') {
                    $_POST['estadoPago'] = "PAGO PENDIENTE";
                } else {
                    $_POST['estadoPago'] = "FACTURA NO DISPONIBLE";
                }

                $_POST['corte'] = $rowCorteDetalles[3];

                $sqlCorte = "SELECT numero_corte,fecha_inicial,fecha_final,fecha_limite_pago,fecha_impresion,servicio FROM srvcortes WHERE numero_corte = '$rowCorteDetalles[3]' ";
                $resCorte = mysqli_query($linkbd, $sqlCorte);
                $rowCorte = $resCorte instanceof \mysqli_result ? mysqli_fetch_row($resCorte) : null;

                $sqlCliente = "SELECT id_tercero,cod_usuario,cod_catastral,id_barrio,id_estrato FROM srvclientes WHERE id = '$rowDetallesFacturacion2[0]' ";
                $resCliente = mysqli_query($linkbd, $sqlCliente);
                $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = '$rowCorteDetalles[0]' ";
                $resDireccion = mysqli_query($linkbd, $sqlDireccion);
                $rowDireccion = $resDireccion instanceof \mysqli_result ? mysqli_fetch_row($resDireccion) : null;

                $sqlTercero = "SELECT nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                $resTercero = mysqli_query($linkbd, $sqlTercero);
                $rowTercero = $resTercero instanceof \mysqli_result ? mysqli_fetch_row($resTercero) : null;

                $nombreCompleto = $rowTercero[0] . ' ' . $rowTercero[1] . ' ' . $rowTercero[2] . ' ' . $rowTercero[3];

                if ($rowTercero[4] != '') {
                    $nombreCompleto = $rowTercero[4];
                }

                $_POST['nombreCliente'] = $nombreCompleto;
                $_POST['documento'] = $rowTercero[5];
                $_POST['concepto'] = "PAGO TOTAL DE FACTURA " . $_POST['numeroFactura'] . " DEL USUARIO " . $nombreCompleto;

                $sqlAsignacionServicios = "SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes = '$rowCorteDetalles[0]' AND estado = 'S' ORDER BY id_servicio ";
                $resAsignacionServicios = mysqli_query($linkbd, $sqlAsignacionServicios);
                while ($rowAsignacionServicios = $resAsignacionServicios instanceof \mysqli_result ? mysqli_fetch_row($resAsignacionServicios) : null) {
                    /*
                            Tipo de cobro
                            1. CARGO FIJO
                            2. TARIFA SIN MEDIDOR
                            3. TARIFA CON MEDIDOR
                            4. OTROS COBROS
                            5. SUBSIDIOS
                            6. EXONERACIONES
                            */

                    $sqlServicios = "SELECT nombre FROM srvservicios WHERE id = '$rowAsignacionServicios[0]' ";
                    $resServicios = mysqli_query($linkbd, $sqlServicios);
                    $rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null;
                }

                $sqlDetallesFacturacion = "SELECT SUM(credito), SUM(debito) FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND (tipo_movimiento = '101' OR tipo_movimiento = '204')";
                $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;
                $_POST['valor'] = $rowDetallesFacturacion[0] - $rowDetallesFacturacion[1];
            } else {
                switch ($rowConsultaFactura[0]) {
                    case 'V':
                        $_POST['corte'] = '';
                        $_POST['estadoPago'] = '';
                        $_POST['concepto'] = '';
                        $_POST['valor'] = '';
                        $_POST['documento'] = '';
                        $_POST['nombreCliente'] = '';
                        $_POST['numeroFactura'] = '';
                        $_POST['banco'] = '';
                        $_POST['nbanco'] = '';

                        echo "<script>despliegamodalm('visible','2','Esta factura ya esta VENCIDA.');</script>";
                        break;

                    case 'P':
                        $_POST['corte'] = '';
                        $_POST['estadoPago'] = '';
                        $_POST['concepto'] = '';
                        $_POST['valor'] = '';
                        $_POST['documento'] = '';
                        $_POST['nombreCliente'] = '';
                        $_POST['numeroFactura'] = '';
                        $_POST['banco'] = '';
                        $_POST['nbanco'] = '';

                        echo "<script>despliegamodalm('visible','2','Esta factura ya fue PAGADA.');</script>";
                        break;

                    case 'A':
                        $_POST['corte'] = '';
                        $_POST['estadoPago'] = '';
                        $_POST['concepto'] = '';
                        $_POST['valor'] = '';
                        $_POST['documento'] = '';
                        $_POST['nombreCliente'] = '';
                        $_POST['numeroFactura'] = '';
                        $_POST['banco'] = '';
                        $_POST['nbanco'] = '';

                        echo "<script>despliegamodalm('visible','2','Esta factura se le realizo un ACUERDO DE PAGO.');</script>";
                        break;

                    default:
                        $_POST['corte'] = '';
                        $_POST['estadoPago'] = '';
                        $_POST['concepto'] = '';
                        $_POST['valor'] = '';
                        $_POST['documento'] = '';
                        $_POST['nombreCliente'] = '';
                        $_POST['numeroFactura'] = '';
                        $_POST['banco'] = '';
                        $_POST['nbanco'] = '';

                        echo "<script>despliegamodalm('visible','2','Esta no se encuentra creada.');</script>";
                        break;
                }
            }
        }

        ?>
        <table class="inicio ancho">
            <tr>
                <td class="titulos" colspan="8">.: Recibo de Caja</td>

                <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
            </tr>

            <tr>
                <td class="tamano01" style="width:10%;">Consecutivo:</td>

                <td style="width:15%;">
                    <input type="text" name="consecutivo" id="consecutivo" value="<?php echo @$_POST['consecutivo']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
                </td>

                <td class="tamano01" style="width:10%;">Corte:</td>

                <td style="width:15%;">
                    <input type="text" name="corte" id="corte" value="<?php echo @$_POST['corte']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
                </td>

                <td class="tamano01" style="width:10%;">Fecha de Pago</td>

                <td style="width:15%;">
                    <input type="text" name="fecha_pago" id="fecha_pago" value="<?php echo @$_POST['fecha_pago'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:85%;" onchange="" readonly />

                    <a href="#" onClick="displayCalendarFor('fecha_pago');" title="Calendario">
                        <img src="imagenes/calendario04.png" style="width:25px;">
                    </a>
                </td>

                <td class="tamano01" style="width: 10%;">Estado de Pago:</td>

                <td>
                    <input type="text" name="estadoPago" id="estadoPago" style="width: 100%;" value="<?php echo @$_POST['estadoPago']; ?>" readonly>
                </td>

            </tr>

            <tr>
                <td class="tamano01">Recaudo en: </td>

                <td>
                    <select name="modoRecaudo" id="modoRecaudo" style="width:100%;height:30px;" onChange="validar()" class="centrarSelect">
                        <option class="aumentarTamaño" value="-1">:: SELECCIONE TIPO DE RECAUDO ::</option>
                        <option class="aumentarTamaño" value="caja" <?php if (@$_POST['modoRecaudo'] == 'caja') echo "SELECTED"; ?>>Caja</option>
                        <option class="aumentarTamaño" value="banco" <?php if (@$_POST['modoRecaudo'] == 'banco') echo "SELECTED"; ?>>Banco</option>
                    </select>
                </td>

                <td class="tamano01">Tipo de Movimiento:</td>

                <td>
                    <select name="tipoMovimiento" id="tipoMovimiento" style="width:100%;height:30px;" value="<?php echo $_POST['tipoMovimiento'] ?>">
                        <option class='aumentarTamaño' value="201">PAGO DE FACTURA TOTAL</option>
                    </select>
                </td>

                <td class="tamano01" style="width:2cm;">N&deg; de Factura:</td>

                <td style="width:15%;">
                    <input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo @$_POST['numeroFactura']; ?>" style="width:85%;height:30px;" onblur='buscarFactura()' />
                    <a title="Cuentas presupuestales" onClick="despliegamodal2('visible', 'clientes');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
                    <input type="hidden" value="" name="bc" id="bc">
                </td>
            </tr>

            <?php
            if (@$_POST['modoRecaudo'] == 'banco') {
            ?>
                <tr>
                    <td class="saludo1">Cuenta Banco: </td>

                    <td>
                        <input type="text" id="banco" name="banco" style="width:88%" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="" value="<?php echo $_POST['banco'] ?>" onClick="document.getElementById('banco').focus();document.getElementById('banco').select();">

                        <input type="hidden" name="cuentaBancaria" id="cuentaBancaria" value="<?php echo $_POST['cuentaBancaria'] ?>">

                        <a title="Bancos" onClick="despliegamodal2('visible', 'cuentasBancarias');" style="cursor:pointer;"><img src="imagenes/find02.png" style="width:20px;" /></a>
                    </td>

                    <td colspan="2">
                        <input type="text" name="nbanco" id="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
                    </td>
                </tr>
            <?php
            }
            ?>
            <tr>
                <td class="tamano01" style="width:2cm;">Concepto:</td>

                <td style="width:15%;" colspan="3">
                    <input type="text" name="concepto" id="concepto" value="<?php echo @$_POST['concepto']; ?>" style="width:100%;height:30px;" />
                </td>

                <td class="tamano01" style="width:2cm;">Valor:</td>

                <td style="width:15%;">
                    <input type="text" name="valor" id="valor" value="<?php echo @$_POST['valor']; ?>" style="width:100%;height:30px;" readonly />
                </td>
            </tr>

            <tr>
                <td class="tamano01" style="width:2cm;">Documento:</td>

                <td style="width:15%;">
                    <input type="text" name="documento" id="documento" value="<?php echo @$_POST['documento']; ?>" style="width:100%;height:30px;" readonly />
                </td>

                <td class="tamano01" style="width:2cm;">Contribuyente:</td>

                <td style="width:15%;" colspan="3">
                    <input type="text" name="nombreCliente" id="nombreCliente" value="<?php echo @$_POST['nombreCliente']; ?>" style="width:100%;height:30px;" readonly />
                </td>
            </tr>
        </table>

        <div class="subpantalla">
            <table class="inicio">

                <?php
                if (@$_POST['oculto']) {
                    $sqlDetallesFacturacion = "SELECT id_cliente FROM srvdetalles_facturacion WHERE numero_facturacion = '" . $_POST['numeroFactura'] . "' ";
                    $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                    $rowDetallesFacturacion2 = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                    $sqlCorteDetalles = "SELECT id_cliente,numero_facturacion,estado_pago,id_corte FROM srvcortes_detalle WHERE numero_facturacion = '" . $_POST['numeroFactura'] . "' ";
                    $resCorteDetalles = mysqli_query($linkbd, $sqlCorteDetalles);
                    $rowCorteDetalles = $resCorteDetalles instanceof \mysqli_result ? mysqli_fetch_row($resCorteDetalles) : null;

                    $sqlCorte = "SELECT numero_corte,fecha_inicial,fecha_final,fecha_limite_pago,fecha_impresion,servicio FROM srvcortes WHERE numero_corte = '$rowCorteDetalles[3]' ";
                    $resCorte = mysqli_query($linkbd, $sqlCorte);
                    $rowCorte = $resCorte instanceof \mysqli_result ? mysqli_fetch_row($resCorte) : null;

                    $sqlCliente = "SELECT id_tercero,cod_usuario,cod_catastral,id_barrio,id_estrato FROM srvclientes WHERE id = '$rowDetallesFacturacion2[0]' ";
                    $resCliente = mysqli_query($linkbd, $sqlCliente);
                    $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                    $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id_cliente = '$rowCorteDetalles[0]' ";
                    $resDireccion = mysqli_query($linkbd, $sqlDireccion);
                    $rowDireccion = $resDireccion instanceof \mysqli_result ? mysqli_fetch_row($resDireccion) : null;

                    $sqlTercero = "SELECT nombre1,nombre2,apellido1,apellido2,razonsocial,cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                    $resTercero = mysqli_query($linkbd, $sqlTercero);
                    $rowTercero = $resTercero instanceof \mysqli_result ? mysqli_fetch_row($resTercero) : null;

                    $sqlAsignacionServicios = "SELECT id_servicio FROM srvasignacion_servicio WHERE id_clientes = '$rowCorteDetalles[0]' AND estado = 'S' ORDER BY id_servicio ";
                    $resAsignacionServicios = mysqli_query($linkbd, $sqlAsignacionServicios);
                    while ($rowAsignacionServicios = $resAsignacionServicios instanceof \mysqli_result ? mysqli_fetch_row($resAsignacionServicios) : null) {
                        /*
                                Tipo de cobro
                                1. CARGO FIJO
                                2. TARIFA SIN MEDIDOR
                                3. TARIFA CON MEDIDOR
                                4. OTROS COBROS
                                5. SUBSIDIOS
                                6. EXONERACIONES
                                */

                        $sqlServicios = "SELECT nombre FROM srvservicios WHERE id = '$rowAsignacionServicios[0]' ";
                        $resServicios = mysqli_query($linkbd, $sqlServicios);
                        $rowServicios = $resServicios instanceof \mysqli_result ? mysqli_fetch_row($resServicios) : null;

                        //Codigo y nombre de servicio
                        $_POST['codigoServicio'][] = $rowAsignacionServicios[0];
                        $_POST['nombreServicio'][] = $rowServicios[0];

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 1 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Cargo Fijo del servicio
                        $cargoFijo = $rowDetallesFacturacion[0];

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 3 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Valida si existe cobro por medio de medidor
                        if (isset($rowDetallesFacturacion[0])) {
                            $cobroConMedidor = $rowDetallesFacturacion[0];
                        } else {
                            $cobroConMedidor = 0;
                        }

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 2 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Valida si existe cobro sin medidor
                        if (isset($rowDetallesFacturacion[0])) {
                            $cobroSinMedidor = $rowDetallesFacturacion[0];
                        } else {
                            $cobroSinMedidor = 0;
                        }

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 11 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Valida si existe otros cobros
                        if (isset($rowDetallesFacturacion[0])) {
                            $interesMoratorio = $rowDetallesFacturacion[0];
                        } else {
                            $interesMoratorio = 0;
                        }

                        $sqlDetallesFacturacion = "SELECT debito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 5 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Valida si existe subsidios
                        if (isset($rowDetallesFacturacion[0])) {
                            $subsidios = $rowDetallesFacturacion[0];
                        } else {
                            $subsidios = 0;
                        }

                        $sqlDetallesFacturacion = "SELECT debito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 6 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Valida si existe exoneraciones
                        if (isset($rowDetallesFacturacion[0])) {
                            $exoneraciones = $rowDetallesFacturacion[0];
                        } else {
                            $exoneraciones = 0;
                        }

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 7 ";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        //Valida si existe contribuciones
                        if (isset($rowDetallesFacturacion[0])) {
                            $contribuciones = $rowDetallesFacturacion[0];
                        } else {
                            $contribuciones = 0;
                        }

                        $saldo = 0;

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 8";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        if (isset($rowDetallesFacturacion[0])) {
                            $saldo = $saldo + $rowDetallesFacturacion[0];
                        }

                        $sqlDetallesFacturacion = "SELECT credito FROM srvdetalles_facturacion WHERE corte = '$rowCorte[0]' AND id_cliente = '$rowCorteDetalles[0]' AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = '$rowAsignacionServicios[0]' AND id_tipo_cobro = 10";
                        $resDetallesFacturacion = mysqli_query($linkbd, $sqlDetallesFacturacion);
                        $rowDetallesFacturacion = $resDetallesFacturacion instanceof \mysqli_result ? mysqli_fetch_row($resDetallesFacturacion) : null;

                        if (isset($rowDetallesFacturacion[0])) {
                            $saldo = $saldo + $rowDetallesFacturacion[0];
                        }

                        $sql = "SELECT credito FROM srvdetalles_facturacion WHERE corte = $rowCorte[0] AND numero_facturacion = '$rowCorteDetalles[1]' AND id_servicio = $rowAsignacionServicios[0] AND id_tipo_cobro = 9";
                        $res = mysqli_query($linkbd, $sql);
                        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                        if (isset($row[0])) {
                            $acuerdoPago = $row[0];
                        } else {
                            $acuerdoPago = 0;
                        }

                        $valorReal = $cargoFijo + $cobroConMedidor + $cobroSinMedidor + $interesMoratorio + $contribuciones + $saldo + $acuerdoPago - $subsidios - $exoneraciones;

                        $_POST['cargoFijo'][]        = $cargoFijo;
                        $_POST['conMedidor'][]       = $cobroConMedidor;
                        $_POST['sinMedidor'][]       = $cobroSinMedidor;
                        $_POST['interesMoratorio'][] = $interesMoratorio;
                        $_POST['subsidios'][]        = $subsidios;
                        $_POST['exoneraciones'][]    = $exoneraciones;
                        $_POST['contribuciones'][]   = $contribuciones;
                        $_POST['saldo'][]            = $saldo;
                        $_POST['acuerdo'][]          = $acuerdoPago;
                        $_POST['valorReal'][]        = $valorReal;


                        $_POST['totalCargoFijo']        = $_POST['totalCargoFijo'] + $cargoFijo;
                        $_POST['totalCobroConMedidor']  = $_POST['totalCobroConMedidor'] + $cobroConMedidor;
                        $_POST['totalCobroSinMedidor']  = $_POST['totalCobroSinMedidor'] + $cobroSinMedidor;
                        $_POST['totalInteresMoratorio'] = $_POST['totalInteresMoratorio'] + $interesMoratorio;
                        $_POST['totalContribuciones']   = $_POST['totalContribuciones'] + $contribuciones;
                        $_POST['totalSubsidios']        = $_POST['totalSubsidios'] + $subsidios;
                        $_POST['totalExoneraciones']    = $_POST['totalExoneraciones'] + $exoneraciones;
                        $_POST['totalSaldo']            = $_POST['totalSaldo'] + $saldo;
                        $_POST['totalAcuerdo']          = $_POST['totalAcuerdo'] + $acuerdoPago;
                        $_POST['totalValorReal']        = $_POST['totalValorReal'] + $valorReal;
                    }
                }
                ?>

                <tr>
                    <td class="titulos" colspan="12">.: Informaci&oacute;n Servicios</td>
                </tr>

                <tr class="titulos2">
                    <td style="text-align:center;">C&oacute;digo</td>
                    <td style="text-align:center;">Servicio</td>
                    <td style="text-align:center;">Cargo Fijo</td>
                    <td style="text-align:center;">Cobro con medidor</td>
                    <td style="text-align:center;">Cobro sin medidor</td>
                    <td style="text-align:center;">Contribuciones</td>
                    <td style="text-align:center;">Subsidios</td>
                    <td style="text-align:center;">Exoneraciones</td>
                    <td style="text-align:center;">Saldos</td>
                    <td style="text-align:center;">Interes Moratorio</td>
                    <td style="text-align:center;">Acuerdos de Pago</td>
                    <td style="text-align:center;">Valor real</td>
                </tr>

                <?php
                for ($x = 0; $x < count((array) $_POST['codigoServicio']); $x++) {
                    echo "
                            <tr class='saludo1a'>
                                <td class='' style='text-align:center;width:5%;'>" . $_POST['codigoServicio'][$x] . "</td>

                                <td class='' style='text-align:center;width:10%;'>" . $_POST['nombreServicio'][$x] . "</td>

                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['cargoFijo'][$x] ?? 0), 2, ',', '.') . "</td>
                                
                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['conMedidor'][$x] ?? 0), 2, ',', '.') . "</td>
                            
                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['sinMedidor'][$x] ?? 0), 2, ',', '.') . "</td>

                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['contribuciones'][$x] ?? 0), 2, ',', '.') . "</td>
                                    
                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['subsidios'][$x] ?? 0), 2, ',', '.') . "</td>
                    
                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['exoneraciones'][$x] ?? 0), 2, ',', '.') . "</td>
                            
                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['saldo'][$x] ?? 0), 2, ',', '.') . "</td>

                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['interesMoratorio'][$x] ?? 0), 2, ',', '.') . "</td>

                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['acuerdo'][$x] ?? 0), 2, ',', '.') . "</td>
                            
                                <td class='' style='text-align:center;width:9%;'>" . number_format((float) ($_POST['valorReal'][$x] ?? 0), 2, ',', '.') . "</td>
                            </tr>";
                }

                echo "
                    <tr class='titulos2'>
                        <td style='text-align:center;' colspan='2'>Total:</td>

                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalCargoFijo'] ?? 0), 2, ',', '.') . "</td>
                        
                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalCobroConMedidor'] ?? 0), 2, ',', '.') . "</td>
                        
                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalCobroSinMedidor'] ?? 0), 2, ',', '.') . "</td>

                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalContribuciones'] ?? 0), 2, ',', '.') . "</td>
                            
                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalSubsidios'] ?? 0), 2, ',', '.') . "</td>
                            
                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalExoneraciones'] ?? 0), 2, ',', '.') . "</td>

                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalSaldo'] ?? 0), 2, ',', '.') . "</td>

                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalInteresMoratorio'] ?? 0), 2, ',', '.') . "</td>

                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalAcuerdo'] ?? 0), 2, ',', '.') . "</td>

                        <td style='text-align:center;'>" . number_format((float) ($_POST['totalValorReal'] ?? 0), 2, ',', '.') . "</td>
                    </tr>";
                ?>
            </table>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1" />
        <input type="hidden" name="id_cliente" id="id_cliente" value="<?php echo $_POST['id_cliente'] ?>" />

        <?php
        if (@$_POST['oculto'] == "2") {
            $año = date('Y');
            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha_pago'], $fecha);
            $fechaPago = "$fecha[3]-$fecha[2]-$fecha[1]";
            $consecutivo = selconsecutivo('srvrecibo_caja', 'consecutivo');

            $sqlCuentaCaja = "SELECT cuentacaja FROM tesoparametros";
            $resCuentaCaja = mysqli_query($linkbd, $sqlCuentaCaja);
            $rowCuentaCaja = $resCuentaCaja instanceof \mysqli_result ? mysqli_fetch_row($resCuentaCaja) : null;

            $sql = "SELECT credito FROM srvdetalles_facturacion WHERE numero_facturacion = '$_POST[numeroFactura]' AND id_tipo_cobro = 8";
            $res = mysqli_query($linkbd, $sql);
            $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

            if ($row[0] > 0) //validar cuando la factura tenga saldo
            {
                $sql = "SELECT * FROM srvcortes_detalle WHERE estado_pago = 'P' AND id_cliente = '$_POST[id_cliente]' ORDER BY id DESC LIMIT 1"; //buscamos el ultimo corte que se pago
                $res = mysqli_query($linkbd, $sql);
                $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;

                if ($row[0] != '') //si el cliente ya tiene pagos solo tomara las facturas que tenga vencida y aún no ha pagado
                {
                    $sql = "SELECT * FROM srvcortes_detalle WHERE estado_pago = 'V' AND id_cliente = '$_POST[id_cliente]' AND id > $row[0] "; //buscamos los cortes vencidos luego del que se pago
                    $res = mysqli_query($linkbd, $sql);
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $sqlDetalles = "SELECT id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = '$row[3]' ";
                        $resDetalles = mysqli_query($linkbd, $sqlDetalles);
                        while ($rowDetalles = $resDetalles instanceof \mysqli_result ? mysqli_fetch_row($resDetalles) : null) {
                            switch ($rowDetalles[0]) {
                                case 1:
                                    $saldoCargoFijo = $saldoCargoFijo + $rowDetalles[1];
                                    break;

                                case 2:
                                    $saldoConsumoBasico = $saldoConsumoBasico + $rowDetalles[1];
                                    break;

                                case 3:
                                    $saldoConsumoConLectura = $saldoConsumoConLectura + $rowDetalles[1];
                                    break;

                                case 4:
                                    $saldoOtroCobro = $saldoOtroCobro + $rowDetalles[1];
                                    break;

                                case 7:
                                    $saldoContribucion = $saldoContribucion + $rowDetalles[1];
                                    break;

                                case 9:
                                    $saldoAcuerdos = $saldoAcuerdos + $rowDetalles[1];
                                    break;

                                case 10:
                                    $saldoInicial = $saldoInicial + $rowDetalles[1];
                                    break;

                                case 11:
                                    $saldoMora = $saldoMora + $rowDetalles[1];
                            }
                        }
                    }
                } else //Si el cliente no ha tenido ningun pago el programa tomara todas las facturas vencidas
                {
                    $sql = "SELECT * FROM srvcortes_detalle WHERE estado_pago = 'V' AND id_cliente = '$_POST[id_cliente]'"; //buscamos los cortes vencidos luego del que se pago
                    $res = mysqli_query($linkbd, $sql);
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $sqlDetalles = "SELECT id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE numero_facturacion = '$row[3]' ";
                        $resDetalles = mysqli_query($linkbd, $sqlDetalles);
                        while ($rowDetalles = $resDetalles instanceof \mysqli_result ? mysqli_fetch_row($resDetalles) : null) {
                            switch ($rowDetalles[0]) {
                                case 1:
                                    $saldoCargoFijo = $saldoCargoFijo + $rowDetalles[1];
                                    break;

                                case 2:
                                    $saldoConsumoBasico = $saldoConsumoBasico + $rowDetalles[1];
                                    break;

                                case 3:
                                    $saldoConsumoConLectura = $saldoConsumoConLectura + $rowDetalles[1];
                                    break;

                                case 4:
                                    $saldoOtroCobro = $saldoOtroCobro + $rowDetalles[1];
                                    break;

                                case 5:
                                    $saldoSubsidio = $saldoSubsidio + $rowDetalles[2];
                                    break;

                                case 7:
                                    $saldoContribucion = $saldoContribucion + $rowDetalles[1];
                                    break;

                                case 9:
                                    $saldoAcuerdos = $saldoAcuerdos + $rowDetalles[1];
                                    break;

                                case 10:
                                    $saldoInicial = $saldoInicial + $rowDetalles[1];
                                    break;

                                case 11:
                                    $saldoMora = $saldoMora + $rowDetalles[1];
                                    break;
                            }
                        }
                    }
                }
            }

            $sqlConsultaTipoCobro = "SELECT id_servicio, id_tipo_cobro, credito, debito FROM srvdetalles_facturacion WHERE corte = $_POST[corte] AND numero_facturacion = '$_POST[numeroFactura]' AND tipo_movimiento = '101' ORDER BY id_tipo_cobro";
            $resConsultaTipoCobro = mysqli_query($linkbd, $sqlConsultaTipoCobro);

            while ($rowConsultaTipoCobro = $resConsultaTipoCobro instanceof \mysqli_result ? mysqli_fetch_row($resConsultaTipoCobro) : null) {
                if ($rowConsultaTipoCobro[2] > 0) {
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$_POST[corte]', '$_POST[id_cliente]', '$_POST[numeroFactura]', '$_POST[tipoMovimiento]', '$fechaPago', $rowConsultaTipoCobro[0], $rowConsultaTipoCobro[1], 0, $rowConsultaTipoCobro[2], 0, 'S')";
                    mysqli_query($linkbd, $sql);
                } elseif ($rowConsultaTipoCobro[3] > 0) {
                    $sql = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$_POST[corte]', '$_POST[id_cliente]', '$_POST[numeroFactura]', '$_POST[tipoMovimiento]', '$fechaPago', $rowConsultaTipoCobro[0], $rowConsultaTipoCobro[1], $rowConsultaTipoCobro[3], 0, 0, 'S')";
                    mysqli_query($linkbd, $sql);
                }

                $codigoComprobante = '30';

                //Casos de tipo de cobro 
                switch ($rowConsultaTipoCobro[1]) {
                    case 1: //comprobante det cargo fijo
                        $cargoFijo = $rowConsultaTipoCobro[2] + $saldoCargoFijo;

                        $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $fechaPago);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                //credito la cuenta credito va contra la caja o banco depende que elija la persona
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Cargo Fijo', '', '$cargoFijo', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Cargo Fijo', '', '$cargoFijo', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                //debito va con la cuenta que trae de la parametrización
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Cargo Fijo', '', 0, '$cargoFijo', '1' ,'$fecha[3]')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 2: //comprobante det consumo basico
                        $consumoBasico = $rowConsultaTipoCobro[2] + $saldoConsumoBasico;

                        $sqlCliente = "SELECT id_tercero, id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT concepto_contable,centro_costo FROM srvcostos_estandar WHERE id_servicio = '$rowConsultaTipoCobro[0]' AND id_estrato = '$rowCliente[1]'";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'CB', 10, $rowServicio[1], $fechaPago);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo Basico', '', '$consumoBasico', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo Basico', '', '$consumoBasico', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo Basico', '', 0, '$consumoBasico', '1' ,'$fecha[3]')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 3: //comprobante det consumo con lectura
                        $consumoConLectura = $rowConsultaTipoCobro[2] + $saldoConsumoConLectura;

                        $sqlCliente = "SELECT id_tercero, id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT concepto_contable,centro_costo FROM srvtarifas WHERE id_servicio = '$rowConsultaTipoCobro[0]' AND id_estrato = '$rowCliente[1]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'CL', 10, $rowServicio[1], $fechaPago);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo con Lectura', '', '$consumoConLectura', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo con Lectura', '', '$consumoConLectura', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Consumo con Lectura', '', 0, '$consumoConLectura', '1' ,'$fecha[3]')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 4: //comprobante det otros cobros
                        $otroCobro = $rowConsultaTipoCobro[2] + $saldoOtroCobro;

                        $sqlAsignacionOtroCobro = "SELECT id_otro_cobro FROM srvasignacion_otroscobros WHERE id_cliente = '$_POST[id_cliente]' ";
                        $resAsignacionOtroCobro = mysqli_query($linkbd, $sqlAsignacionOtroCobro);
                        $rowAsignacionOtroCobro = $resAsignacionOtroCobro instanceof \mysqli_result ? mysqli_fetch_row($resAsignacionOtroCobro) : null;

                        $sqlOtroCobro = "SELECT concepto FROM srvotroscobros WHERE id = '$rowAsignacionOtroCobro[0]' ";
                        $resOtroCobro = mysqli_query($linkbd, $sqlOtroCobro);
                        $rowOtroCobro = $resOtroCobro instanceof \mysqli_result ? mysqli_fetch_row($resOtroCobro) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowOtroCobro[0], 'SO', 10, $rowServicio[0], $fechaPago);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                //credito la cuenta credito va contra la caja o banco depende que elija la persona
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', '$otroCobro', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', '$otroCobro', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                //debito va con la cuenta que trae de la parametrización
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', 0, '$otroCobro', '1' ,'$fecha[3]')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 5: //comprobante det subsidios
                        $subsidio = $rowConsultaTipoCobro[3] + $saldoSubsidio;

                        $sqlCliente = "SELECT id_tercero,id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlSubsidio = "SELECT concepto FROM srvsubsidios WHERE id_estrato = '$rowCliente[1]' AND vigencia = '$año'";
                        $resSubsidio = mysqli_query($linkbd, $sqlSubsidio);
                        $rowSubsidio = $resSubsidio instanceof \mysqli_result ? mysqli_fetch_row($resSubsidio) : null;

                        $concepto = concepto_cuentasn2($rowSubsidio[0], 'SB', 10, $rowServicio[0], $fechaPago);
                        $cuentaTrece = $concepto[1][0];

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                //aquí la banco o caja
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Subsidio', '', 0, '$subsidio', '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Subsidio', '', 0, '$subsidio', '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                //aqui va le cuenta 13
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$cuentaTrece','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Subsidio', '', '$subsidio', 0, '1', $fecha[3])";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 7: //comprobante det contribución
                        $contribucion = $rowConsultaTipoCobro[2] + $saldoContribucion;

                        $sqlCliente = "SELECT id_tercero,id_estrato FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlContribuciones = "SELECT concepto FROM srvcontribuciones WHERE id_estrato = '$rowCliente[1]' ";
                        $resContribuciones = mysqli_query($linkbd, $sqlContribuciones);
                        $rowContribuciones = $resContribuciones instanceof \mysqli_result ? mysqli_fetch_row($resContribuciones) : null;

                        $concepto = concepto_cuentasn2($rowContribuciones[0], 'SC', 10, $rowServicio[0], $fechaPago);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                //credito la cuenta credito va contra la caja o banco depende que elija la persona
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Contribucion', '', '$contribucion', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Contribucion', '', '$contribucion', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                //debito va con la cuenta que trae de la parametrización
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Contribucion', '', 0, '$contribucion', '1' ,'$fecha[3]')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }

                        break;

                    case 8:
                        if ($saldoInicial != 0) {
                            $deudaInicial = $saldoInicial;

                            $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                            $resServicio = mysqli_query($linkbd, $sqlServicio);
                            $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                            $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                            $resCliente = mysqli_query($linkbd, $sqlCliente);
                            $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                            $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                            $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                            $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                            $concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $fechaPago);

                            for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                                if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                    //credito la cuenta credito va contra la caja o banco depende que elija la persona
                                    if ($_POST['modoRecaudo'] == 'caja') {
                                        $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Saldo Inicial', '', '$deudaInicial', 0, '1', $fecha[3])";
                                        mysqli_query($linkbd, $sqlr);
                                    } elseif ($_POST['modoRecaudo'] == 'banco') {
                                        $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Saldo Inicial', '', '$deudaInicial', 0, '1', $fecha[3])";
                                        mysqli_query($linkbd, $sqlr);
                                    }
                                }
                                if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                    //debito va con la cuenta que trae de la parametrización
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Saldo Inicial', '', 0, '$deudaInicial', '1' ,'$fecha[3]')";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                        }
                        break;

                    case 9: //comprobante det acuerdos de pago
                        //va la cuenta puente y la cuenta de caja o banco
                        $acuerdoPago = $rowConsultaTipoCobro[2] + $saldoAcuerdos;

                        $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $cuentapp = concepto_cuentasn2($rowServicio[0], 'AP', 10, $rowServicio[1], $fechaPago);
                        $cuentaPuente = $cuentapp[0][0];

                        if ($_POST['modoRecaudo'] == 'caja') {
                            $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Acuerdo de Pago', '', '$acuerdoPago', 0, '1', $fecha[3])";
                            mysqli_query($linkbd, $sqlr);
                        } elseif ($_POST['modoRecaudo'] == 'banco') {
                            $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Acuerdo de Pago', '', '$acuerdoPago', 0, '1', $fecha[3])";
                            mysqli_query($linkbd, $sqlr);
                        }


                        $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $cuentaPuente . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Acuerdo de Pago', '', 0, '$acuerdoPago', '1' ,'$fecha[3]')";
                        mysqli_query($linkbd, $sqlr);
                        break;

                    case 10:
                        $deudaInicial = $rowConsultaTipoCobro[2];

                        $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $fechaPago);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                //credito la cuenta credito va contra la caja o banco depende que elija la persona
                                if ($_POST['modoRecaudo'] == 'caja') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Saldo Inicial', '', '$deudaInicial', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                } elseif ($_POST['modoRecaudo'] == 'banco') {
                                    $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Saldo Inicial', '', '$deudaInicial', 0, '1', $fecha[3])";
                                    mysqli_query($linkbd, $sqlr);
                                }
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                //debito va con la cuenta que trae de la parametrización
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Saldo Inicial', '', 0, '$deudaInicial', '1' ,'$fecha[3]')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 11:
                        $interesMora = $rowConsultaTipoCobro[2] + $saldoInteresMora;

                        $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'SM', 10, $rowServicio[1], $fechaPago);

                        //credito la cuenta credito va contra la caja o banco depende que elija la persona
                        if ($_POST['modoRecaudo'] == 'caja') {
                            $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Interes Mora', '', '$interesMora', 0, '1', $fecha[3])";
                            mysqli_query($linkbd, $sqlr);
                        } elseif ($_POST['modoRecaudo'] == 'banco') {
                            $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Interes Mora', '', '$interesMora', 0, '1', $fecha[3])";
                            mysqli_query($linkbd, $sqlr);
                        }

                        //debito va con la cuenta que trae de la parametrización
                        $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[0][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Interes Mora', '', 0, '$interesMora', '1' ,'$fecha[3]')";
                        mysqli_query($linkbd, $sqlr);

                        break;
                }

                if ($rowConsultaTipoCobro[1] != 1 && $rowConsultaTipoCobro[1] != 2 && $rowConsultaTipoCobro[1] != 3 && $rowConsultaTipoCobro[1] != 4 && $rowConsultaTipoCobro[1] != 7 && $saldoOtroCobro > 0) //Otros cobros no es un pago que aparece mensualmente entonces en dado caso que la persona no haya pagado un pago de otro cobro y lo este pagando este mes con este if comprueba que no exista cobro de este mes con 7 y que si haya un saldo de otro cobro
                {
                    $otroCobro = $saldoOtroCobro;

                    $sqlAsignacionOtroCobro = "SELECT id_otro_cobro FROM srvasignacion_otroscobros WHERE id_cliente = '$_POST[id_cliente]' ";
                    $resAsignacionOtroCobro = mysqli_query($linkbd, $sqlAsignacionOtroCobro);
                    $rowAsignacionOtroCobro = $resAsignacionOtroCobro instanceof \mysqli_result ? mysqli_fetch_row($resAsignacionOtroCobro) : null;

                    $sqlOtroCobro = "SELECT concepto FROM srvotroscobros WHERE id = '$rowAsignacionOtroCobro[0]' ";
                    $resOtroCobro = mysqli_query($linkbd, $sqlOtroCobro);
                    $rowOtroCobro = $resOtroCobro instanceof \mysqli_result ? mysqli_fetch_row($resOtroCobro) : null;

                    $sqlServicio = "SELECT cc FROM srvservicios WHERE id = '$rowConsultaTipoCobro[0]' ";
                    $resServicio = mysqli_query($linkbd, $sqlServicio);
                    $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                    $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$_POST[id_cliente]' ";
                    $resCliente = mysqli_query($linkbd, $sqlCliente);
                    $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                    $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                    $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                    $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                    $concepto = concepto_cuentasn2($rowOtroCobro[0], 'SO', 10, $rowServicio[0], $fechaPago);

                    for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                        if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                            //credito la cuenta credito va contra la caja o banco depende que elija la persona
                            if ($_POST['modoRecaudo'] == 'caja') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$rowCuentaCaja[0]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', '$otroCobro', 0, '1', $fecha[3])";
                                mysqli_query($linkbd, $sqlr);
                            } elseif ($_POST['modoRecaudo'] == 'banco') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo', '$_POST[cuentaBancaria]','$rowTerceros[0]','$rowServicio[0]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', '$otroCobro', 0, '1', $fecha[3])";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                            //debito va con la cuenta que trae de la parametrización
                            $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $consecutivo','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Pago factura $_POST[numeroFactura] del corte $_POST[corte] Otro Cobro', '', 0, '$otroCobro', '1' ,'$fecha[3]')";
                            mysqli_query($linkbd, $sqlr);
                        }
                    }
                }
            }

            $totalCabecera = $cargoFijo + $consumoBasico + $consumoConLectura + $otroCobro + $contribucion;

            $sqlComprobanteCabecera = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES ('$consecutivo', '$codigoComprobante', '$fechaPago', 'Pago de corte $_POST[corte] de la factura numero $_POST[numeroFactura]', $totalCabecera, $totalCabecera, '1') ";
            mysqli_query($linkbd, $sqlComprobanteCabecera);

            // if($_POST['modoRecaudo'] == 'banco')
            // {
            //     $sqlRecaudoCab = "INSERT INTO srvrecaudo_cab (corte, id_cliente, recaudo_en, cuenta_banco, tipo_movimiento, numero_factura, concepto, fecha_pago, valor) VALUES ('$_POST[corte]', '$_POST[id_cliente]', '$_POST[modoRecaudo]', '$_POST[cuentaBancaria]', '$_POST[tipoMovimiento]', '$_POST[numeroFactura]', '$_POST[concepto]', '$fechaPago', '$_POST[valor]')";
            // }
            // elseif($_POST['modoRecaudo'] == 'caja')
            // {
            //     $sqlRecaudoCab = "INSERT INTO srvrecaudo_cab (corte, id_cliente, recaudo_en, cuenta_banco, tipo_movimiento, numero_factura, concepto, fecha_pago, valor) VALUES ('$_POST[corte]', '$_POST[id_cliente]', '$_POST[modoRecaudo]', '$rowCuentaCaja[0]', '$_POST[tipoMovimiento]', '$_POST[numeroFactura]', '$_POST[concepto]', '$fechaPago', '$_POST[valor]')";
            // }

            // mysqli_query($linkbd,$sqlRecaudoCab);

            $sqlCorteDetalles = "UPDATE srvcortes_detalle SET estado_pago = 'P' WHERE id_corte = '$_POST[corte]' AND numero_facturacion = '$_POST[numeroFactura]' ";
            mysqli_query($linkbd, $sqlCorteDetalles);

            //Trae el nombre de usuario
            $usuario = $_SESSION['usuario'];

            if ($_POST['modoRecaudo'] == 'banco') {
                $sqlReciboCaja = "INSERT INTO srvrecibo_caja (consecutivo, numero_factura, id_cliente, tipo_pago, numero_cuenta, concepto, tipo_movimiento, fecha, valor_pago, usuario) VALUES ('$consecutivo', '$_POST[numeroFactura]', '$_POST[id_cliente]', '$_POST[modoRecaudo]', '$_POST[cuentaBancaria]', '$_POST[concepto]', '$_POST[tipoMovimiento]', '$fechaPago', '$_POST[valor]', '$usuario')";
            } elseif ($_POST['modoRecaudo'] == 'caja') {
                $sqlReciboCaja = "INSERT INTO srvrecibo_caja (consecutivo, numero_factura, id_cliente, tipo_pago, numero_cuenta, concepto, tipo_movimiento, fecha, valor_pago, usuario) VALUES ('$consecutivo', '$_POST[numeroFactura]', '$_POST[id_cliente]', '$_POST[modoRecaudo]', '$rowCuentaCaja[0]', '$_POST[concepto]', '$_POST[tipoMovimiento]', '$fechaPago', '$_POST[valor]', '$usuario')";
            }

            if (mysqli_query($linkbd, $sqlReciboCaja)) {
                echo "<script>despliegamodalm('visible','1','Se ha almacenado el pago con exito');</script>";
            } else {
                echo "<script>despliegamodalm('visible','2','No se pudo ejecutar el recibo de pago, contacte con soporte');</script>";
            }
        }
        ?>
    </form>
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
        </div>
    </div>
    </div>
    </div>
</body>

</html>