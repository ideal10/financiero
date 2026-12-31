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
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "serv-buscarLiquidacionNew.php")) {
    header("location: index2");
    die();
}
$scroll = $_GET['scrtop'];
$totreg = $_GET['totreg'];
$idcta = $_GET['idcta'];
$altura = $_GET['altura'];
$filtro = "'" . $_GET['filtro'] . "'";
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta http-equiv="Content-type" content="text/html; charset=utf8" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Servicios publicos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

    <script>
        <?php
        $sqlfactura = "SELECT nombre FROM srvarchivospdf WHERE id='1' ";
        $resfactura = mysqli_query($linkbd, $sqlfactura);
        $rowfactura = $resfactura instanceof \mysqli_result ? mysqli_fetch_row($resfactura) : null;
        echo "
				function pdf()
				{
					document.form2.action='" . $rowfactura[0] . "';
					document.form2.target='_BLANK';
					document.form2.submit(); 
					document.form2.action='';
					document.form2.target='';
				}";
        ?>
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
            <button type="button" onclick="location.href='serv-buscarLiquidacionNew.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='serv-buscarLiquidacionNew.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
        $idCliente = $_GET['cliente'];
        $numeroFactura = $_GET['factura'];

        if (@$_POST['oculto'] == "") {
            $sqlCliente = "SELECT id_tercero, cod_usuario, cod_catastral, id_estrato, zona_uso, id_ruta, codigo_ruta FROM srvclientes WHERE id = '$idCliente'";
            $rowCliente = ($legacyQueryResult = mysqli_query($linkbd, $sqlCliente)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlEstrato = "SELECT descripcion, tipo FROM srvestratos WHERE id = $rowCliente[3]";
            $rowEstrato = ($legacyQueryResult = mysqli_query($linkbd, $sqlEstrato)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlTipoUso = "SELECT nombre FROM srvtipo_uso WHERE id = $rowEstrato[1]";
            $rowTipoUso = ($legacyQueryResult = mysqli_query($linkbd, $sqlTipoUso)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlZonaUso = "SELECT nombre FROM srvusozona WHERE id = $rowCliente[4]";
            $rowZonaUso = ($legacyQueryResult = mysqli_query($linkbd, $sqlZonaUso)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlDireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id = $idCliente";
            $rowDireccion = ($legacyQueryResult = mysqli_query($linkbd, $sqlDireccion)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlRuta = "SELECT nombre FROM srvrutas WHERE id = $rowCliente[5]";
            $rowRuta = ($legacyQueryResult = mysqli_query($linkbd, $sqlRuta)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlCorteDet = "SELECT id_corte, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $numeroFactura";
            $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sqlCorte = "SELECT fecha_inicial, fecha_final, fecha_limite_pago, fecha_impresion FROM srvcortes WHERE numero_corte = $rowCorteDet[0]";
            $rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorte)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $_POST['fechaImpresion'] = $rowCorte[3];
            $_POST['documentoSuscriptor'] = buscaDocumentoTerceroConId($rowCliente[0]);
            $_POST['nombreSuscriptor'] = buscaNombreTerceroConId($rowCliente[0]);
            $_POST['codUsuario'] = $rowCliente[1];
            $_POST['codCatastral'] = $rowEstrato[0];
            $_POST['estrato'] = $rowEstrato[0];
            $_POST['tipoUso'] = $rowTipoUso[0];
            $_POST['zonaUso'] = $rowZonaUso[0];
            $_POST['direccion'] = $rowDireccion[0];
            $_POST['ruta'] = $rowRuta[0];
            $_POST['codigoRuta'] = $rowCliente[6];
            $_POST['numeroFactura'] = $numeroFactura;
            $_POST['fechaInicial'] = $rowCorte[0];
            $_POST['fechaFinal'] = $rowCorte[1];
            $_POST['fechaLimite'] = $rowCorte[2];
            $_POST['idCorte'] = $rowCorteDet[0];
            $_POST['facturas'] = $numeroFactura;
            $_POST['facturaFinal'] = $numeroFactura;
            switch ($rowCorteDet[1]) {
                case 'S':
                    $_POST['estadoPago'] = "PAGO PENDIENTE";
                    break;

                case 'P':
                    $_POST['estadoPago'] = "PAGO REALIZADO";
                    break;

                case 'V':
                    $_POST['estadoPago'] = "PAGO VENCIDO";
                    break;

                case 'R':
                    $_POST['estadoPago'] = "REVERSADO";
                    break;

                case 'A':
                    $_POST['estadoPago'] = "ACUERDO DE PAGO";
                    break;

                default:
                    $_POST['estadoPago'] = "NO APLICA";
                    break;
            }

            $sqlFacturas = "SELECT cargo_f, consumo_b, consumo_c, consumo_s, subsidio_cf, subsidio_cb, subsidio_cc, subsidio_cs, contribucion_cf, contribucion_cb, contribucion_cc, contribucion_cs, deuda_anterior, abonos, acuerdo_pago, venta_medidor, interes_mora, alumbrado, estado, id_servicio, desincentivo FROM srvfacturas WHERE num_factura = $numeroFactura AND estado = 'ACTIVO'";
            $resFacturas = mysqli_query($linkbd, $sqlFacturas);
            while ($rowFacturas = $resFacturas instanceof \mysqli_result ? mysqli_fetch_row($resFacturas) : null) {
                $cf = number_format((float) ($rowFacturas[0] ?? 0), 2, '.', '');
                $cb = number_format((float) ($rowFacturas[1] ?? 0), 2, '.', '');
                $cc = number_format((float) ($rowFacturas[2] ?? 0), 2, '.', '');
                $cs = number_format((float) ($rowFacturas[3] ?? 0), 2, '.', '');
                $sb_cf = number_format((float) ($rowFacturas[4] ?? 0), 2, '.', '');
                $sb_cb = number_format((float) ($rowFacturas[5] ?? 0), 2, '.', '');
                $sb_cc = number_format((float) ($rowFacturas[6] ?? 0), 2, '.', '');
                $sb_cs = number_format((float) ($rowFacturas[7] ?? 0), 2, '.', '');
                $cb_cf = number_format((float) ($rowFacturas[8] ?? 0), 2, '.', '');
                $cb_cb = $rowFacturas[9] + $rowFacturas[10] + $rowFacturas[11];
                $cb_cb = number_format((float) ($cb_cb ?? 0), 2, '.', '');
                $deuda_anterior = number_format((float) ($rowFacturas[12] ?? 0), 2, '.', '');
                $abonos = number_format((float) ($rowFacturas[13] ?? 0), 2, '.', '');
                $acuero_p = number_format((float) ($rowFacturas[14] ?? 0), 2, '.', '');
                $venta_m = number_format((float) ($rowFacturas[15] ?? 0), 2, '.', '');
                $interes_m = number_format((float) ($rowFacturas[16] ?? 0), 2, '.', '');
                $desincentivo = number_format((float) ($rowFacturas[20] ?? 0), 2, '.', '');

                $subTotal = $cf + $cb + $cc + $cs + $cb_cf + $cb_cb + $cb_cc + $cb_cs + $deuda_anterior + $acuero_p + $venta_m + $interes_m - $sb_cf - $sb_cb - $sb_cc - $sb_cs - $abonos + $desincentivo;
                $total += $subTotal;
            }
            $total = ($total / 100);
            $total = ceil($total);
            $total = $total * 100;
            $total = number_format((float) ($total ?? 0), 2, '.', '');
            $_POST['valorTotal'] = $total;
        }
        ?>
        <div>
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="10">.: Datos de Usuario</td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 10%;">Documento Usuario</td>
                    <td style="width: 9%;">
                        <input type="text" name="documentoSuscriptor" id="documentoSuscriptor" value="<?php echo @$_POST['documentoSuscriptor']; ?>" style="text-align:center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Nombre Suscriptor</td>
                    <td style="width: 9%;">
                        <input type="text" name="nombreSuscriptor" id="nombreSuscriptor" value="<?php echo @$_POST['nombreSuscriptor']; ?>" style="width: 309%;" readonly />
                    </td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 10%;">Código Usuario</td>
                    <td>
                        <input type="text" name="codUsuario" id="codUsuario" value="<?php echo @$_POST['codUsuario']; ?>" style="text-align:center;" readonly />

                        <input type="hidden" name="idCorte" value="<?php echo $_POST['idCorte'] ?>">
                        <input type="hidden" name="facturas" value="<?php echo $_POST['facturas'] ?>">
                        <input type="hidden" name="facturaFinal" value="<?php echo $_POST['facturaFinal'] ?>">
                    </td>

                    <td class="tamano01" style="width: 10%;">Código Catastral</td>
                    <td>
                        <input type="text" name="codCatastral" id="codCatastral" value="<?php echo @$_POST['codCatastral']; ?>" style="text-align:center;" readonly />
                    </td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 10%;">Estrato</td>
                    <td>
                        <input type="text" name="estrato" id="estrato" value="<?php echo @$_POST['estrato']; ?>" style="text-align:center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Tipo de uso</td>
                    <td>
                        <input type="text" name="tipoUso" id="tipoUso" value="<?php echo @$_POST['tipoUso']; ?>" style="text-align:center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Zona de uso</td>
                    <td style="width: 28%;">
                        <input type="text" name="zonaUso" id="zonaUso" value="<?php echo @$_POST['zonaUso']; ?>" style="text-align:center;" readonly />
                    </td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 10%;">Dirección</td>
                    <td>
                        <input type="text" name="direccion" id="direccion" value="<?php echo @$_POST['direccion']; ?>" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Ruta</td>
                    <td>
                        <input type="text" name="ruta" id="ruta" value="<?php echo @$_POST['ruta']; ?>" style="text-align:center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Código Ruta</td>
                    <td style="width: 28%;">
                        <input type="text" name="codigoRuta" id="codigoRuta" value="<?php echo @$_POST['codigoRuta']; ?>" style="text-align:center;" readonly />
                    </td>
                </tr>
            </table>

            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="7">.: Información de Factura</td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 10%;">Número Factura</td>
                    <td style="width: 9%;">
                        <input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo @$_POST['numeroFactura']; ?>" style="text-align: center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Valor Total</td>
                    <td style="width: 9%;">
                        <input type="text" name="valorTotal" id="valorTotal" value="<?php echo @$_POST['valorTotal']; ?>" style="text-align: center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Estado Pago</td>
                    <td style="width: 29%;">
                        <input type="text" name="estadoPago" id="estadoPago" value="<?php echo @$_POST['estadoPago']; ?>" style="text-align: center;" readonly />
                    </td>
                </tr>

                <tr>
                    <td class="tamano01" style="width: 10%;">Inicio Periodo Liquidación</td>
                    <td>
                        <input type="text" name="fechaInicial" id="fechaInicial" value="<?php echo @$_POST['fechaInicial']; ?>" style="text-align: center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Final Periodo Liquidación</td>
                    <td>
                        <input type="text" name="fechaFinal" id="fechaFinal" value="<?php echo @$_POST['fechaFinal']; ?>" style="text-align: center;" readonly />
                    </td>

                    <td class="tamano01" style="width: 10%;">Fecha Limite de Pago</td>
                    <td style="width: 29%;">
                        <input type="text" name="fechaLimite" id="fechaLimite" value="<?php echo @$_POST['fechaLimite']; ?>" style="text-align: center;" readonly />
                    </td>
                </tr>
            </table>
        </div>

        <div class="subpantalla" style="overflow-x: hidden;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="21">.: Informaci&oacute;n Servicios</td>
                </tr>

                <tr class="titulos2" style="text-align: center; height: 30px;">
                    <td>Servicio</td>
                    <td>Lectura Anterior</td>
                    <td>Lectura Actual</td>
                    <td>Consumo</td>
                    <td>Cargo Fijo</td>
                    <td>Consumo Basico</td>
                    <td>Consumo Complementario</td>
                    <td>Consumo Suntuario</td>
                    <td>Subsidio CF</td>
                    <td>Subsidio CB</td>
                    <td>Subsidio CC</td>
                    <td>Subsidio CS</td>
                    <td>Contribución CF</td>
                    <td>Contribución Consumo</td>
                    <td>Acuerdo de Pago</td>
                    <td>Venta Medidor</td>
                    <td>Desincentivo</td>
                    <td>Deuda Anterior</td>
                    <td>Interes mora</td>
                    <td>Abono</td>
                    <td>Total</td>
                </tr>

                <?php
                $iter  = 'saludo1a';
                $iter2 = 'saludo2';

                $sqlCorteDet = "SELECT id_corte, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = $numeroFactura";
                $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
                $corteActual = $rowCorteDet[0];
                $corteAnterior = $corteActual - 1;

                $sqlFacturas = "SELECT cargo_f, consumo_b, consumo_c, consumo_s, subsidio_cf, subsidio_cb, subsidio_cc, subsidio_cs, contribucion_cf, contribucion_cb, contribucion_cc, contribucion_cs, deuda_anterior, abonos, acuerdo_pago, venta_medidor, interes_mora, alumbrado, estado, id_servicio, desincentivo FROM srvfacturas WHERE num_factura = $numeroFactura AND estado = 'ACTIVO' ORDER BY id_servicio ASC";
                $resFacturas = mysqli_query($linkbd, $sqlFacturas);
                while ($rowFacturas = $resFacturas instanceof \mysqli_result ? mysqli_fetch_row($resFacturas) : null) {
                    $lecturaAnt = buscaLectura($idCliente, $corteAnterior, $rowFacturas[19]);
                    $lecturaAct = buscaLectura($idCliente, $corteActual, $rowFacturas[19]);
                    $consumo = buscaConsumo($idCliente, $corteActual, $rowFacturas[19]);
                    $cf = $rowFacturas[0];
                    $cb = $rowFacturas[1];
                    $cc = $rowFacturas[2];
                    $cs = $rowFacturas[3];
                    $sb_cf = $rowFacturas[4];
                    $sb_cb = $rowFacturas[5];
                    $sb_cc = $rowFacturas[6];
                    $sb_cs = $rowFacturas[7];
                    $cb_cf = $rowFacturas[8];
                    $cb_cb = $rowFacturas[9] + $rowFacturas[10] + $rowFacturas[11];
                    $deuda_anterior = $rowFacturas[12];
                    $abonos = $rowFacturas[13];
                    $acuero_p = $rowFacturas[14];
                    $venta_m = $rowFacturas[15];
                    $interes_m = $rowFacturas[16];
                    $desincentivo = $rowFacturas[20];

                    $sqlServicio = "SELECT nombre FROM srvservicios WHERE id = $rowFacturas[19]";
                    $rowServicio = ($legacyQueryResult = mysqli_query($linkbd, $sqlServicio)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                    $servicio = $rowServicio[0];

                    $subTotal = $cf + $cb + $cc + $cs + $cb_cf + $cb_cb + $cb_cc + $cb_cs + $deuda_anterior + $acuero_p + $venta_m + $interes_m + $alumbrado - $sb_cf - $sb_cb - $sb_cc - $sb_cs - $abonos + $desincentivo;
                ?>
                    <tr class='<?php echo $iter ?>' style='text-align:center; text-transform:uppercase; height: 30px;'>

                        <td><?php echo $servicio ?></td>
                        <td><?php echo $lecturaAnt ?></td>
                        <td><?php echo $lecturaAct ?></td>
                        <td><?php echo $consumo ?></td>
                        <td><?php echo number_format((float) ($cf ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($cb ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($cc ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($cs ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($sb_cf ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($sb_cb ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($sb_cc ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($sb_cs ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($cb_cf ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($cb_cb ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($acuero_p ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($venta_m ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($desincentivo ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($deuda_anterior ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($interes_m ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($abonos ?? 0), 2, ".", ",") ?></td>
                        <td><?php echo number_format((float) ($subTotal ?? 0), 2, ".", ",") ?></td>
                    </tr>
                <?php
                    $total += $subTotal;
                    $aux = $iter;
                    $iter = $iter2;
                    $iter2 = $aux;
                }

                $_POST['valorTotal'] = $total;
                ?>
            </table>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1" />

        <?php
        if (@$_POST['oculto'] == "") {

            $sqlCorteDet = "SELECT id_corte, estado_pago FROM srvcortes_detalle WHERE numero_facturacion = '$_GET[factura]'";
            $rowCorteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorteDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $_POST['idCorte'] = $rowCorteDet[0];
            $_POST['facturaFinal'] = $_GET['factura'];
            $_POST['facturas'] = $_GET['factura'];

            $sqlcorte = "SELECT fecha_impresion,fecha_inicial,fecha_final FROM srvcortes WHERE numero_corte = '" . $_POST['idCorte'] . "'";
            $rescorte = mysqli_query($linkbd, $sqlcorte);
            $rowcorte = $rescorte instanceof \mysqli_result ? mysqli_fetch_row($rescorte) : null;
            echo "
					<input type='hidden' name='fechaimpresion' id='fechaimpresion' value='$rowcorte[0]'/>
					<input type='hidden' name='fechainicial' id='fechainicial' value='$rowcorte[1]'/>
					<input type='hidden' name='fechafinal' id='fechafinal' value='$rowcorte[2]'/>
					";
            $c = $totalfact = $bancliente = 0;
            $totalcli = \App\LegacyNumber::of($_POST['facturaFinal']) - \App\LegacyNumber::of($_POST['facturas']) + 1;
            for ($x = $_POST['facturas']; $x <= $_POST['facturaFinal']; $x++) {

                $totalfact++;
                $c += 1;
                $sqlser = "SELECT id FROM srvservicios ORDER BY id";
                $respser = mysqli_query($linkbd, $sqlser);
                while ($rowser = $respser instanceof \mysqli_result ? mysqli_fetch_row($respser) : null) {
                    $sqldet = "SELECT id_tipo_cobro,credito,debito,id_cliente,tipo_movimiento,id_servicio FROM srvdetalles_facturacion WHERE numero_facturacion='$x' AND id_servicio='$rowser[0]'";
                    $resdet = mysqli_query($linkbd, $sqldet);
                    while ($rowdet = $resdet instanceof \mysqli_result ? mysqli_fetch_row($resdet) : null) {
                        $dettotal = $rowdet[1] - $rowdet[2];
                        echo "<input type='hidden' name='servicio" . $x . "[" . $rowser[0] . "][" . $rowdet[0] . "_" . $rowdet[4] . "]' value='$dettotal'/>";
                        if ($bancliente != $rowdet[3]) {
                            $bancliente = $rowdet[3];
                            $sqlmedidor = "SELECT id_medidor FROM srvasignacion_servicio WHERE id_clientes = '$rowdet[3]' AND id_servicio = '1' AND estado = 'S'";
                            $resmedidor = mysqli_query($linkbd, $sqlmedidor);
                            $rowmedidor = $resmedidor instanceof \mysqli_result ? mysqli_fetch_row($resmedidor) : null;
                            echo "<input type='hidden' name='medidorfactura[$x]' id='medidorfactura[$x]' value='$rowmedidor[0]'/>";

                            $sqlusoacueducto = "SELECT cargo_fijo, consumo FROM srvasignacion_servicio WHERE id_clientes = '$rowdet[3]' AND id_servicio = '1' AND estado = 'S'";
                            $resusoacueducto = mysqli_query($linkbd, $sqlusoacueducto);
                            $rowusoacueducto = $resusoacueducto instanceof \mysqli_result ? mysqli_fetch_row($resusoacueducto) : null;
                            echo "<input type='hidden' name='usoacueductocf[$x]' id='usoacueductocf[$x]' value='$rowusoacueducto[0]'/>";
                            echo "<input type='hidden' name='usoacueductocs[$x]' id='usoacueductocs[$x]' value='$rowusoacueducto[1]'/>";

                            $sqlusoalcantarillado = "SELECT cargo_fijo, consumo FROM srvasignacion_servicio WHERE id_clientes = '$rowdet[3]' AND id_servicio = '2' AND estado = 'S'";
                            $resusoalcantarillado = mysqli_query($linkbd, $sqlusoalcantarillado);
                            $rowusoalcantarillado = $resusoalcantarillado instanceof \mysqli_result ? mysqli_fetch_row($resusoalcantarillado) : null;
                            echo "<input type='hidden' name='usoalcantarilladocf[$x]' id='usoalcantarilladocf[$x]' value='$rowusoalcantarillado[0]'/>";
                            echo "<input type='hidden' name='usoalcantarilladocs[$x]' id='usoalcantarilladocs[$x]' value='$rowusoalcantarillado[1]'/>";

                            $sqlusaseo = "SELECT cargo_fijo, consumo FROM srvasignacion_servicio WHERE id_clientes = '$rowdet[3]' AND id_servicio = '3' AND estado = 'S'";
                            $resusoaseo = mysqli_query($linkbd, $sqlusaseo);
                            $rowusoaseo = $resusoaseo instanceof \mysqli_result ? mysqli_fetch_row($resusoaseo) : null;
                            echo "<input type='hidden' name='usoaseocf[$x]' id='usoaseocf[$x]' value='$rowusoaseo[0]'/>";
                            echo "<input type='hidden' name='usoaseocs[$x]' id='usoaseocs[$x]' value='$rowusoaseo[1]'/>";

                            $sqlcliente = "SELECT cod_usuario, id_estrato, id_tercero, id_barrio, cod_catastral, estado, id_ruta FROM srvclientes WHERE id='$rowdet[3]'";
                            $rescliente = mysqli_query($linkbd, $sqlcliente);
                            $rowcliente = $rescliente instanceof \mysqli_result ? mysqli_fetch_row($rescliente) : null;
                            echo "<input type='hidden' name='codigocliente[$x]' id='codigocliente[$x]' value='$rowcliente[0]'/>";

                            echo "<input type='hidden' name='codigocatastral[$x]' id='codigocatastral[$x]' value='$rowcliente[4]'/>";

                            echo "<input type='hidden' name='estadocliente[$x]' id=estadocliente[$x]' value='$rowcliente[5]'/>";

                            echo "<input type='hidden' name='codruta[$x]' id=codruta[$x]' value='$rowcliente[6]'/>";

                            $sqlestrato = "SELECT descripcion,uso FROM srvestratos WHERE id='$rowcliente[1]'";
                            $resestrato = mysqli_query($linkbd, $sqlestrato);
                            $rowestrato = $resestrato instanceof \mysqli_result ? mysqli_fetch_row($resestrato) : null;
                            echo "<input type='hidden' name='estratocliente[$x]' id='estratocliente[$x]' value='$rowestrato[0]'/>";

                            echo "<input type='hidden' name='estratoclientenum[$x]' id='estratoclientenum[$x]' value='$rowcliente[1]'/>";

                            $sqlusosuelo = "SELECT nombre FROM srvusosdesuelo WHERE id='$rowestrato[1]'";
                            $resusosuelo = mysqli_query($linkbd, $sqlusosuelo);
                            $rowusosuelo = $resusosuelo ? mysqli_fetch_row($resusosuelo) : null;
                            echo "<input type='hidden' name='usosuelocliente[$x]' id='usosuelocliente[$x]' value='$rowusosuelo[0]'/>";

                            $sqltercero = "SELECT nombre1,nombre2,apellido1,apellido2,razonsocial FROM terceros WHERE id_tercero='$rowcliente[2]'";
                            $restercero = mysqli_query($linkbd, $sqltercero);
                            $rowtercero = $restercero instanceof \mysqli_result ? mysqli_fetch_row($restercero) : null;
                            if ($rowtercero[4] != '') {
                                echo "<input type='hidden' name='tercerocliente[$x]' id='tercerocliente[$x]' value='$rowtercero[4]'/>";
                            } else {
                                echo "<input type='hidden' name='tercerocliente[$x]' id='tercerocliente' value='" . $rowtercero[0] . " " . $rowtercero[1] . " " . $rowtercero[2] . " " . $rowtercero[3] . "'/>";
                            }

                            $sqldireccion = "SELECT direccion FROM srvdireccion_cliente WHERE id='$rowdet[3]'";
                            $resdireccion = mysqli_query($linkbd, $sqldireccion);
                            $rowdireccion = $resdireccion instanceof \mysqli_result ? mysqli_fetch_row($resdireccion) : null;
                            echo "<input type='hidden' name='direccioncliente[$x]' id='direccioncliente[$x]' value='$rowdireccion[0]'/>";

                            $sqlbarrio = "SELECT nombre FROM srvbarrios WHERE id='$rowcliente[3]'";
                            $resbarrio = mysqli_query($linkbd, $sqlbarrio);
                            $rowbarrio = $resbarrio instanceof \mysqli_result ? mysqli_fetch_row($resbarrio) : null;
                            echo "<input type='hidden' name='barriocliente[$x]' id='barriocliente[$x]' value='$rowbarrio[0]'/>";

                            $sqlconsumo = "SELECT GROUP_CONCAT(consumo ORDER BY corte DESC SEPARATOR '<->') FROM srvlectura WHERE id_servicio = '1' AND id_cliente = '$rowdet[3]' AND corte <= " . $_POST['idCorte'];
                            $resconsumo = mysqli_query($linkbd, $sqlconsumo);
                            $rowconsumo = $resconsumo instanceof \mysqli_result ? mysqli_fetch_row($resconsumo) : null;
                            echo "<input type='hidden' name='consumocliente[$x]' id='consumocliente[$x]' value='$rowconsumo[0]'/>";

                            $sqlobservacion = "SELECT codigo_observacion FROM srv_asigna_novedades WHERE id_cliente = '$rowdet[3]' AND corte = '$_POST[idCorte]' AND estado = 'S' ";
                            $resobservacion = mysqli_query($linkbd, $sqlobservacion);
                            $rowobservacion = $resobservacion instanceof \mysqli_result ? mysqli_fetch_row($resobservacion) : null;

                            $sqlNovedadCab = "SELECT descripcion, afecta_facturacion FROM srv_tipo_observacion WHERE codigo_observacion = '$rowobservacion[0]'";
                            $rowNovedadCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlNovedadCab)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                            echo "<input type='hidden' name='observacion[$x]' id='observacion[$x]' value='$rowNovedadCab[0]'/>";

                            if ($rowNovedadCab[1] == 'S') {

                                $sqlNovedadDet = "SELECT cargo_fijo, consumo FROM srv_observacion_det WHERE codigo_observacion = '$rowobservacion[0]' AND id_servicio = 1 AND estado = 'S' ";
                                $rowNovedadDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlNovedadDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                                echo "<input type='hidden' name='novedadAcueductoCF[$x]' id='novedadAcueductoCF[$x]' value='$rowNovedadDet[0]'/>";
                                echo "<input type='hidden' name='novedadAcueductoCS[$x]' id='novedadAcueductoCS[$x]' value='$rowNovedadDet[1]'/>";

                                $sqlNovedadDet = "SELECT cargo_fijo, consumo FROM srv_observacion_det WHERE codigo_observacion = '$rowobservacion[0]' AND id_servicio = 2 AND estado = 'S' ";
                                $rowNovedadDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlNovedadDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                                echo "<input type='hidden' name='novedadAlcantarilladoCF[$x]' id='novedadAlcantarilladoCF[$x]' value='$rowNovedadDet[0]'/>";
                                echo "<input type='hidden' name='novedadAlcantarilladoCS[$x]' id='novedadAlcantarilladoCS[$x]' value='$rowNovedadDet[1]'/>";

                                $sqlNovedadDet = "SELECT cargo_fijo, consumo FROM srv_observacion_det WHERE codigo_observacion = '$rowobservacion[0]' AND id_servicio = 3 AND estado = 'S' ";
                                $rowNovedadDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlNovedadDet)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                                echo "<input type='hidden' name='novedadAseoCF[$x]' id='novedadAseoCF[$x]' value='$rowNovedadDet[0]'/>";
                                echo "<input type='hidden' name='novedadAseoCS[$x]' id='novedadAseoCS[$x]' value='$rowNovedadDet[1]'/>";
                            } else {
                                echo "<input type='hidden' name='novedadAcueductoCF[$x]' id='novedadAcueductoCF[$x]' value='S'/>";
                                echo "<input type='hidden' name='novedadAcueductoCS[$x]' id='novedadAcueductoCS[$x]' value='S'/>";

                                echo "<input type='hidden' name='novedadAlcantarilladoCF[$x]' id='novedadAlcantarilladoCF[$x]' value='S'/>";
                                echo "<input type='hidden' name='novedadAlcantarilladoCS[$x]' id='novedadAlcantarilladoCS[$x]' value='S'/>";

                                echo "<input type='hidden' name='novedadAseoCF[$x]' id='novedadAseoCF[$x]' value='S'/>";
                                echo "<input type='hidden' name='novedadAseoCS[$x]' id='novedadAseoCS[$x]' value='S'/>";
                            }

                            $sqlAcuerdoPago = "SELECT valor_cuota, valor_acuerdo, valor_liquidado FROM srv_acuerdo_cab WHERE id_cliente = '$rowdet[3]' AND estado_acuerdo = 'Activo'";
                            $resAcuerdoPago = mysqli_query($linkbd, $sqlAcuerdoPago);
                            $rowAcuerdoPago = $resAcuerdoPago instanceof \mysqli_result ? mysqli_fetch_row($resAcuerdoPago) : null;

                            if ($rowAcuerdoPago[0] != '') {
                                $saldoPendiente = $rowAcuerdoPago[1] - $rowAcuerdoPago[2];
                            } else {
                                $saldoPendiente = 0;
                            }

                            echo "<input type='hidden' name='saldoPendiente[$x]' id='saldoPendiente[$x]' value='$saldoPendiente'/>";

                            $sqlLectura = "SELECT GROUP_CONCAT(lectura_medidor ORDER BY corte DESC SEPARATOR '<->') FROM srvlectura WHERE id_servicio = '1' AND id_cliente = '$rowdet[3]' AND corte <= " . $_POST['idCorte'];
                            $resLectura = mysqli_query($linkbd, $sqlLectura);
                            $rowLectura = $resLectura instanceof \mysqli_result ? mysqli_fetch_row($resLectura) : null;
                            echo "<input type='hidden' name='lecturaMedidor[$x]' id='lecturaMedidor[$x]' value='$rowLectura[0]'/>";

                            $sqlpordescf = "SELECT subsidio FROM srvcargo_fijo WHERE id_estrato = '$rowcliente[1]' AND id_servicio = '1'";
                            $respordescf = mysqli_query($linkbd, $sqlpordescf);
                            $rowpordescf = $respordescf instanceof \mysqli_result ? mysqli_fetch_row($respordescf) : null;
                            echo "<input type='hidden' name='porsubacueductofijo[$x]' id='porsubacueductofijo[$x]' value='$rowpordescf[0]'/>";

                            $sqlpordescc = "SELECT subsidio, costo_unidad FROM srvtarifas WHERE id_estrato = '$rowcliente[1]' AND id_servicio = '1' AND subsidio <> 0";
                            $respordescc = mysqli_query($linkbd, $sqlpordescc);
                            $rowpordescc = $respordescc instanceof \mysqli_result ? mysqli_fetch_row($respordescc) : null;
                            echo "<input type='hidden' name='porsubacueducto[$x]' id='porsubacueducto[$x]' value='$rowpordescc[0]'/>";
                            echo "<input type='hidden' name='costosubacueducto[$x]' id='costosubacueducto[$x]' value='$rowpordescc[1]'/>";

                            $sqlpordescf = "SELECT subsidio FROM srvcargo_fijo WHERE id_estrato = '$rowcliente[1]' AND id_servicio = '2'";
                            $respordescf = mysqli_query($linkbd, $sqlpordescf);
                            $rowpordescf = $respordescf instanceof \mysqli_result ? mysqli_fetch_row($respordescf) : null;
                            echo "<input type='hidden' name='porsubalcantarilladofijo[$x]' id='porsubalcantarilladofijo[$x]' value='$rowpordescf[0]'/>";

                            $sqlpordescc = "SELECT subsidio, costo_unidad FROM srvtarifas WHERE id_estrato = '$rowcliente[1]' AND id_servicio = '2' AND subsidio <> 0";
                            $respordescc = mysqli_query($linkbd, $sqlpordescc);
                            $rowpordescc = $respordescc instanceof \mysqli_result ? mysqli_fetch_row($respordescc) : null;
                            echo "<input type='hidden' name='porsubalcantarillado[$x]' id='porsubalcantarillado[$x]' value='$rowpordescc[0]'/>";
                            echo "<input type='hidden' name='costosubalcantarillado[$x]' id='costosubalcantarillado[$x]' value='$rowpordescc[1]'/>";

                            $sqlpordesaseo = "SELECT subsidio, costo_unidad FROM srvcostos_estandar WHERE id_estrato = '$rowcliente[1]' AND id_servicio = '3'";
                            $respordesaseo = mysqli_query($linkbd, $sqlpordesaseo);
                            $rowpordesaseo = $respordesaseo instanceof \mysqli_result ? mysqli_fetch_row($respordesaseo) : null;
                            echo "<input type='hidden' name='porsubaseo[$x]' id='porsubaseo[$x]' value='$rowpordesaseo[0]'/>";
                            echo "<input type='hidden' name='costosubaseo[$x]' id='costosubaseo[$x]' value='$rowpordesaseo[1]'/>";

                            $contadorFacturasVencidas = 0;
                            $sqlFacturasVencidas = "SELECT estado_pago FROM srvcortes_detalle WHERE id_cliente = $rowdet[3] AND id_corte < '$_POST[idCorte]' ORDER BY id_corte DESC ";
                            $resFacturasVencidas = mysqli_query($linkbd, $sqlFacturasVencidas);
                            while ($rowFacturasVencidas = $resFacturasVencidas instanceof \mysqli_result ? mysqli_fetch_row($resFacturasVencidas) : null) {

                                if ($rowFacturasVencidas[0] == 'V') {
                                    $contadorFacturasVencidas += 1;
                                } else {
                                    break;
                                }
                            }
                            echo "<input type='hidden' name='facVencidas[$x]' id='facVencidas[$x]' value='$contadorFacturasVencidas'/>";
                        }
                    }
                }
                $porcentaje = $c * 100 / $totalcli;
                echo "
						<script>
							progres='" . round($porcentaje) . "';callprogress(progres);
							document.getElementById('totalfacturas').value=$totalfact;
						</script>";
                flush();
                ob_flush();
                usleep(5);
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