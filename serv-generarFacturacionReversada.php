<?php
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
if (!checkPermisoLegacy("u", "serv-menuFacturacion01.php")) {
    header("location: index2");
    die();
}
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>IDEAL 10 SAS - Servicios publicos</title>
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
            document.location.href = "serv-generarFacturacionReversada.php";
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
            var factura = document.getElementById('facturaReversada').value;
            if (factura.trim() != '') {
                despliegamodalm('visible', '4', 'Esta seguro de guardar?', '1');
            } else {
                despliegamodalm('visible', '2', 'Falta información para realizar el guardado');
            }
        }

        function despliega_modales(mostrar, modal) {
            document.getElementById('bgventanamodal2').style.visibility = mostrar;

            if (modal == 'factura_reversadas') {
                document.getElementById('ventana2').src = "serv-ventanaFacturasReversadas.php";
            }
        }

        function cambiocheck(id) {
            var nomid = 'valcheck' + id;
            if (document.getElementById(nomid).value != 'checked') {
                document.getElementById(nomid).value = 'S';
            } else {
                document.getElementById(nomid).value = 'N';
            }

            document.form2.reversado.value = '2';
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
            <button type="button" onclick="location.href='serv-menuFacturacion01.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
            $_POST['nueva_factura'] = selconsecutivo('srvcortes_detalle', 'numero_facturacion');
        }
        ?>

        <div>
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="6">.: Generar Factura Reversada</td>

                    <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
                </tr>

                <tr>
                    <td class="tamano01" style="width:3cm;">Fecha de creaci&oacute;n</td>

                    <td style="width:15%;">
                        <input type="text" name="fecha" id="fecha" value="<?php echo @$_POST['fecha'] ?>" maxlength="10" onKeyUp="return tabular(event,this)" id="fecha" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;width:85%;" readonly />

                        <a href="#" onClick="displayCalendarFor('fecha');" title="Calendario">
                            <img src="imagenes/calendario04.png" style="width:25px;">
                        </a>
                    </td>

                    <td class="tamano01" style="width:3cm;">Factura Reversada</td>

                    <td style="width: 15%;">
                        <input type="text" name="facturaReversada" id="facturaReversada" value="<?php echo $_POST['facturaReversada'] ?>" style="width: 98%; height: 30px; text-align:center;" class="colordobleclik" onclick="despliega_modales('visible','factura_reversadas')">
                    </td>

                    <td class="tamano01" style="width: 3cm;">Nueva factura:</td>

                    <td style="width: 15%;">
                        <input type="text" name="nueva_factura" id="nueva_factura" value="<?php echo $_POST['nueva_factura'] ?>" style="width: 98%; height: 30px; text-align:center;" readonly>
                    </td>
                </tr>
            </table>
        </div>

        <?php
        if (@$_POST['reversado'] == '2') {
            $sqlFacturacion = "SELECT * FROM srvdetalles_facturacion WHERE numero_facturacion = '$_POST[facturaReversada]' AND tipo_movimiento = '101'";
            $resFacturacion = mysqli_query($linkbd, $sqlFacturacion);
            while ($rowFacturacion = $resFacturacion instanceof \mysqli_result ? mysqli_fetch_assoc($resFacturacion) : null) {
                $_POST['servicio'][] = $rowFacturacion['id_servicio'];
                $_POST['tipo_cobro'][] = $rowFacturacion['id_tipo_cobro'];
                $_POST['valor'][] = $rowFacturacion['credito'] + $rowFacturacion['debito'];

                $sqlServicio = "SELECT nombre FROM srvservicios WHERE id = '$rowFacturacion[id_servicio]'";
                $resServicio = mysqli_query($linkbd, $sqlServicio);
                $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_assoc($resServicio) : null;

                $_POST['nombre_servicio'][] = $rowServicio['nombre'];

                $sqlTipoCobro = "SELECT nombre FROM srvtipo_cobro WHERE id = '$rowFacturacion[id_tipo_cobro]'";
                $resTipoCobro = mysqli_query($linkbd, $sqlTipoCobro);
                $rowTipoCobro = $resTipoCobro instanceof \mysqli_result ? mysqli_fetch_assoc($resTipoCobro) : null;

                $_POST['nombre_tipo_cobro'][] = $rowTipoCobro['nombre'];
            }
        }
        ?>

        <div>
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="4" height="25">Informacion de Cobros</td>
                </tr>

                <tr class="titulos2">
                    <td style="text-align:center;">Servicio</td>
                    <td style="text-align:center;">Tipo de Cobro</td>
                    <td style="text-align:center;">Valor</td>
                    <td style="text-align:center;">Agregar</td>
                </tr>

                <?php

                $iter = 'saludo1a';
                $iter2 = 'saludo2';

                for ($x = 0; $x < count((array) $_POST['servicio']); $x++) {
                    echo "
                    <tr class='$iter'>
                        <td style='text-align:center;'>" . $_POST['servicio'][$x] . " - " . $_POST['nombre_servicio'][$x] . "</td>
                        <td style='text-align:center;'>" . $_POST['tipo_cobro'][$x] . " - " . $_POST['nombre_tipo_cobro'][$x] . "</td>
                        <td style='text-align:center;'>" . number_format((float) ($_POST['valor'][$x] ?? 0), 2, ',', '.') . "</td>
                        <td style='width:7%;'>
                            <div class='rcheck'>
                                <input type='checkbox' id='valcheck$x' name='valcheck$x' value='" . $_POST["valcheck$x"] . "' " . $_POST["valcheck$x"] . " onclick='cambiocheck($x)'/>
                                <label for='valcheck$x'>Facturar</label>
                            <div>
                        </td>
                    </tr>
                    ";

                    $aux = $iter;
                    $iter = $iter2;
                    $iter2 = $aux;
                }
                ?>
            </table>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1">
        <input type="hidden" name="id_reversion" id="id_reversion" value="<?php echo $_POST['id_reversion'] ?>">
        <input type="hidden" name="reversado" id="reversado" value="<?php echo $_POST['reversado'] = '1' ?>">
        <input type="hidden" name="comprueba_agregrar" id="comprueba_agregar" value="<?php echo $_POST['comprueba_agregar'] = '1' ?>" />
    </form>

    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
        </div>
    </div>

    <?php
    if (@$_POST['oculto'] == '2') {
        $año = date('Y');
        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $f);
        $fecha = "$f[3]-$f[2]-$f[1]";
        $vigencia = $f[3];
        $codigoComprobante = '29';

        $sql = "UPDATE srvreversion_factura SET factura_nueva_reversada = '$_POST[nueva_factura]', fecha_nueva_reversada = '$fecha' WHERE id = '$_POST[id_reversion]' ";
        mysqli_query($linkbd, $sql);

        $sqlConsulta = "SELECT id_cliente, id_corte FROM srvcortes_detalle WHERE numero_facturacion = '$_POST[facturaReversada]' ";
        $resConsulta = mysqli_query($linkbd, $sqlConsulta);
        $rowConsulta = $resConsulta instanceof \mysqli_result ? mysqli_fetch_row($resConsulta) : null;

        $id_cliente = $rowConsulta[0];
        $id_corte = $rowConsulta[1];

        $sqlCorteDetalle = "INSERT INTO srvcortes_detalle (id_cliente, id_corte, numero_facturacion, estado_pago) VALUES ('$id_cliente', '$id_corte', '$_POST[nueva_factura]', 'S')";
        mysqli_query($linkbd, $sqlCorteDetalle);
        $movimiento = '101';

        for ($x = 0; $x < count((array) $_POST['servicio']); $x++) {
            if ($_POST["valcheck$x"] == 'S') {
                $vlsino = 'S';
                $valorTotal = $valorTotal + $_POST['valor'][$x];
            } else {
                $vlsino = 'N';
            }

            if ($vlsino == 'S') {
                //kardex
                if ($_POST['tipo_cobro'][$x] == '1' || $_POST['tipo_cobro'][$x] == '2' || $_POST['tipo_cobro'][$x] == '3' || $_POST['tipo_cobro'][$x] == '4' || $_POST['tipo_cobro'][$x] == '7' || $_POST['tipo_cobro'][$x] == '8' || $_POST['tipo_cobro'][$x] == '9') {
                    $queryInsert = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$id_corte', '$id_cliente', '$_POST[nueva_factura]', '$movimiento', '$fecha', '$_POST[servicio][$x]', '$_POST[tipo_cobro][$x]', '$_POST[valor][$x]', 0, 0, 'S')";
                    mysqli_query($linkbd, $queryInsert);
                } else {
                    $queryInsert = "INSERT INTO srvdetalles_facturacion (corte, id_cliente, numero_facturacion, tipo_movimiento, fecha_movimiento, id_servicio, id_tipo_cobro, credito, debito, saldo, estado) VALUES ('$id_corte', '$id_cliente', '$_POST[nueva_factura]', '$movimiento', '$fecha', '$_POST[servicio][$x]', '$_POST[tipo_cobro][$x]', 0, '$_POST[valor][$x]', 0, 'S')";
                    mysqli_query($linkbd, $queryInsert);
                }

                switch ($_POST['tipo_cobro'][$x]) {
                    case 1:
                        $sqlServicio = "SELECT concepto,cc FROM srvservicios WHERE id = " . $_POST['servicio'][$x] . "";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'SS', 10, $rowServicio[1], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Cargo Fijo','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Cargo Fijo','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 2:
                        $sqlCliente = "SELECT id_tercero, id_estrato FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT concepto_contable,centro_costo FROM srvcostos_estandar WHERE id_servicio = " . $_POST['servicio'][$x] . " AND id_estrato = '$rowCliente[1]' AND vigencia = '$año'";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'CB', 10, $rowServicio[1], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Consumo Basico','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Consumo Basico','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 3:

                        $sqlCliente = "SELECT id_tercero, id_estrato FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT concepto_contable,centro_costo FROM srvtarifas WHERE id_servicio = " . $_POST['servicio'][$x] . " AND id_estrato = '$rowCliente[1]' ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $concepto = concepto_cuentasn2($rowServicio[0], 'CL', 10, $rowServicio[1], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Consumo Basico','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Consumo Basico','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 4:
                        $sqlAsignacionOtroCobro = "SELECT id_otro_cobro FROM srvasignacion_otroscobros WHERE id_cliente = '$id_cliente' ";
                        $resAsignacionOtroCobro = mysqli_query($linkbd, $sqlAsignacionOtroCobro);
                        $rowAsignacionOtroCobro = $resAsignacionOtroCobro instanceof \mysqli_result ? mysqli_fetch_row($resAsignacionOtroCobro) : null;

                        $sqlOtroCobro = "SELECT concepto FROM srvotroscobros WHERE id = '$rowAsignacionOtroCobro[0]' ";
                        $resOtroCobro = mysqli_query($linkbd, $sqlOtroCobro);
                        $rowOtroCobro = $resOtroCobro instanceof \mysqli_result ? mysqli_fetch_row($resOtroCobro) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = " . $_POST['servicio'][$x] . " ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowOtroCobro[0], 'SO', 10, $rowServicio[0], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Consumo Basico','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[1]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Consumo Basico','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 5:
                        $sqlCliente = "SELECT id_tercero,id_estrato FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = " . $_POST['servicio'][$x] . " ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlSubsidio = "SELECT concepto FROM srvsubsidios WHERE id_estrato = '$rowCliente[1]' AND vigencia = '$año'";
                        $resSubsidio = mysqli_query($linkbd, $sqlSubsidio);
                        $rowSubsidio = $resSubsidio instanceof \mysqli_result ? mysqli_fetch_row($resSubsidio) : null;

                        $concepto = concepto_cuentasn2($rowSubsidio[0], 'SB', 10, $rowServicio[0], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Subsidio','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Subsidio','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 6:
                        $sqlAsignacionExoneracion = "SELECT id_exoneracion FROM srvasignacion_exoneracion WHERE id_cliente = '$id_cliente' ";
                        $resAsignacionExoneracion = mysqli_query($linkbd, $sqlAsignacionExoneracion);
                        $rowAsignacionExoneracion = $resAsignacionExoneracion instanceof \mysqli_result ? mysqli_fetch_row($resAsignacionExoneracion) : null;

                        $sqlExoneraciones = "SELECT concepto FROM srvexoneraciones WHERE id = '$rowAsignacionExoneracion[0]' ";
                        $resExoneraciones = mysqli_query($linkbd, $sqlExoneraciones);
                        $rowExoneraciones = $resExoneraciones instanceof \mysqli_result ? mysqli_fetch_row($resExoneraciones) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = " . $_POST['servicio'][$x] . " ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlCliente = "SELECT id_tercero FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $concepto = concepto_cuentasn2($rowExoneraciones[0], 'SE', 10, $rowServicio[0], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Exoneracion','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Facturacion Corte $id_corte de la factura $_POST[nueva_factura] Exoneracion','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;

                    case 7:
                        $sqlCliente = "SELECT id_tercero,id_estrato FROM srvclientes WHERE id = '$id_cliente' ";
                        $resCliente = mysqli_query($linkbd, $sqlCliente);
                        $rowCliente = $resCliente instanceof \mysqli_result ? mysqli_fetch_row($resCliente) : null;

                        $sqlTerceros = "SELECT cedulanit FROM terceros WHERE id_tercero = '$rowCliente[0]' ";
                        $resTerceros = mysqli_query($linkbd, $sqlTerceros);
                        $rowTerceros = $resTerceros instanceof \mysqli_result ? mysqli_fetch_row($resTerceros) : null;

                        $sqlServicio = "SELECT cc FROM srvservicios WHERE id = " . $_POST['servicio'][$x] . " ";
                        $resServicio = mysqli_query($linkbd, $sqlServicio);
                        $rowServicio = $resServicio instanceof \mysqli_result ? mysqli_fetch_row($resServicio) : null;

                        $sqlContribuciones = "SELECT concepto FROM srvcontribuciones WHERE id_estrato = '$rowCliente[1]' ";
                        $resContribuciones = mysqli_query($linkbd, $sqlContribuciones);
                        $rowContribuciones = $resContribuciones instanceof \mysqli_result ? mysqli_fetch_row($resContribuciones) : null;

                        $concepto = concepto_cuentasn2($rowContribuciones[0], 'SC', 10, $rowServicio[0], $fecha);

                        for ($z = 0; $z < count(is_countable($concepto) ? $concepto : (array) $concepto); $z++) {
                            if ($concepto[$z][3] == 'S' and $concepto[$z][2] == 'N') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Facturacion Corte $idcorte de la factura $_POST[nueva_factura] Contribucion','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($concepto[$z][3] == 'N' and $concepto[$z][2] == 'S') {
                                $sqlr = "INSERT INTO comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito, valcredito,estado,vigencia) VALUES ('$codigoComprobante $_POST[nueva_factura]','" . $concepto[$z][0] . "','$rowTerceros[0]','$rowServicio[0]','Facturacion Corte $idcorte de la factura $_POST[nueva_factura] Contribucion','',0," . $_POST['valor'][$x] . ",'1' ,'$vigencia')";
                                mysqli_query($linkbd, $sqlr);
                            }
                        }
                        break;
                }
            }
        }
        //cabecera comprobante
        $sqlComprobanteCabecera = "INSERT INTO comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total_debito, total_credito, estado) VALUES ('$_POST[nueva_factura]', '$codigoComprobante', '$fecha', 'Facturacion corte $id_corte de la factura numero $_POST[nueva_factura]', $valorTotal, $valorTotal, '1') ";
        $resp = mysqli_query($linkbd, $sqlComprobanteCabecera);
        if ($resp) {
            echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
        } else {
            echo "<script>despliegamodalm('visible','2','No se pudo ejecutar el guardado');</script>";
        }
    }
    ?>
    </div>
    </div>
</body>

</html>