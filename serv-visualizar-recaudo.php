<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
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
    <title>IDEAL 10 - Servicios publicos</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

    <script>
        function pdf() {
            document.form2.action = "serv-pdf-recaudo.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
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
            <button type="button" onclick="location.href='serv-crear-recaudo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="location.href='serv-buscar-recaudo.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="location.href='serv-buscar-recaudo.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
            $codigoRecaudo = $_GET['codRec'];

            $sqlRecaudo = "SELECT RF.codigo_recaudo, RF.id_cliente, RF.cod_usuario, RF.documento, RF.suscriptor, RF.numero_factura, RF.fecha_recaudo, RF.medio_pago, RF.numero_cuenta, RF.concepto, RF.valor_pago, RF.usuario, RF.estado FROM srv_recaudo_factura AS RF WHERE RF.codigo_recaudo = $codigoRecaudo";
            $rowRecaudo = ($legacyQueryResult = mysqli_query($linkbd, $sqlRecaudo)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

            $_POST['numeroRecaudo'] = $rowRecaudo['codigo_recaudo'];
            $_POST['numeroFactura'] = $rowRecaudo['numero_factura'];
            $_POST['codUsuario'] = $rowRecaudo['cod_usuario'];
            $_POST['documento'] = $rowRecaudo['documento'];
            $_POST['nombreSuscriptor'] = $rowRecaudo['suscriptor'];
            $_POST['fecha'] = date('d-m-Y', strtotime($rowRecaudo['fecha_recaudo']));
            $_POST['valorFacturaVisible'] = "$" . number_format((float) ($rowRecaudo['valor_pago'] ?? 0), 2);
            $_POST['valorFactura'] = $rowRecaudo['valor_pago'];
            $_POST['concepto'] = $rowRecaudo['concepto'];
            $_POST['modoRecaudo'] = $rowRecaudo['medio_pago'];

            $sqlBancos = "SELECT ncuentaban FROM tesobancosctas WHERE cuenta = '$rowRecaudo[numero_cuenta]'";
            $rowBancos = ($legacyQueryResult = mysqli_query($linkbd, $sqlBancos)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $_POST['cuentaRecaudo'] = $rowBancos[0];

            $_POST['estado'] = $rowRecaudo['estado'];
            $_POST['letras'] = convertirdecimal($_POST['valorFactura'], '.');

            if ($_POST['modoRecaudo'] == "banco") {
                $sqlBanco = "SELECT nombre FROM cuentasnicsp WHERE cuenta = '$rowRecaudo[numero_cuenta]' ";
                $rowBanco = ($legacyQueryResult = mysqli_query($linkbd, $sqlBanco)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                $_POST['cuentaBanco'] = $rowBanco['nombre'];
            }

            $sqlCorte = "SELECT id_corte FROM srvcortes_detalle WHERE numero_facturacion = $_POST[numeroFactura]";
            $rowCorte = ($legacyQueryResult = mysqli_query($linkbd, $sqlCorte)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

            $sql = "SET lc_time_names = 'es_ES'";
            mysqli_query($linkbd, $sql);

            $sqlr = "SELECT numero_corte, UPPER(MONTHNAME(fecha_inicial)), UPPER(MONTHNAME(fecha_final)), YEAR(fecha_inicial), YEAR(fecha_final) FROM srvcortes WHERE numero_corte = $rowCorte[0]";
            $resp = mysqli_query($linkbd, $sqlr);
            $row = $resp instanceof \mysqli_result ? mysqli_fetch_row($resp) : null;

            $corte = $row[0] . " - " . $row[1] . " " . $row[3] . " - " . $row[2] . " " . $row[4];

            $_POST['descripcion'] = "Recaudo completo de la factura numero $_POST[numeroFactura] del corte liquidado $corte";
        }
        ?>
        <div>
            <table class="inicio ancho">
                <tr>
                    <td class="titulos" colspan="6">.: Recaudo Facturación</td>
                    <td class="cerrar" style="width:7%" onClick="location.href='serv-principal.php'">Cerrar</td>
                </tr>
            </table>

            <div class="subpantalla" style="height:30%; width:99.5%; float:left; overflow: hidden;">
                <table class="inicio grande">
                    <tr>
                        <td class="titulos" colspan="9">Datos Recaudo: </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width:10%;">Número de Recaudo:</td>
                        <td style="width:10%;">
                            <input type="text" name="numeroRecaudo" id="numeroRecaudo" value="<?php echo @$_POST['numeroRecaudo']; ?>" style="width:100%;text-align:center;" readonly />
                        </td>

                        <td class="tamano01" style="width:10%;">N° de Factura:</td>

                        <td style="width:15%;">
                            <input type="text" name="numeroFactura" id="numeroFactura" value="<?php echo @$_POST['numeroFactura']; ?>" style="text-align:center; width:100%;" readonly />
                        </td>

                        <td class="tamano01" style="width: 10%;">Código Usuario:</td>
                        <td style="width: 15%">
                            <input type="text" name='codUsuario' id='codUsuario' value="<?php echo @$_POST['codUsuario']; ?>" style="text-align:center; width: 100%;" readonly />

                            <input type="hidden" name="id_cliente" id="id_cliente" value="<?php echo $_POST['id_cliente'] ?>">
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01" style="width: 10%;">Documento Suscriptor: </td>
                        <td>
                            <input type="text" name="documento" id="documento" value="<?php echo @$_POST['documento']; ?>" style="text-align: center; width: 100%;" readonly />
                        </td>

                        <td class="tamano01" style="width: 10%;">Suscriptor: </td>
                        <td>
                            <input type="text" name="nombreSuscriptor" id="nombreSuscriptor" value="<?php echo @$_POST['nombreSuscriptor']; ?>" style="text-align: center; width: 100%;" readonly />
                        </td>

                        <td class="tamano01" style="width:10%;">Fecha:</td>
                        <td style="width:15%;">
                            <input type="text" name="fecha" id="fecha" value="<?php echo @$_POST['fecha'] ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" style="height:30px;text-align:center;width:90%;" readonly />
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01">Valor Factura: </td>
                        <td>
                            <input type="text" name="valorFacturaVisible" id="valorFacturaVisible" value="<?php echo $_POST['valorFacturaVisible'] ?>" style="text-align:center; width: 100%;" readonly>
                            <input type="hidden" name="valorFactura" id="valorFactura" value="<?php echo $_POST['valorFactura'] ?>">
                        </td>

                        <td class="tamano01">Concepto de pago:</td>
                        <td colspan="3">
                            <input type="text" name="concepto" id="concepto" value="<?php echo @$_POST['concepto']; ?>" style="width:100%;height:30px;" readonly />
                        </td>
                    </tr>

                    <tr>
                        <td class="tamano01">Recaudo en:</td>
                        <td>
                            <input type="text" name="modoRecaudo" id="modoRecaudo" value="<?php echo @$_POST['modoRecaudo']; ?>" style="width:100%;height:30px;text-align:center;text-transform:uppercase;" readonly />
                        </td>

                        <td class="tamano01">Nombre cuenta:</td>
                        <td>
                            <input type="text" name="cuentaBanco" id="cuentaBanco" value="<?php echo @$_POST['cuentaBanco']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
                        </td>

                        <td class="tamano01">Número de cuenta:</td>
                        <td>
                            <input type="text" name="cuentaRecaudo" id="cuentaRecaudo" value="<?php echo @$_POST['cuentaRecaudo']; ?>" style="width:100%;height:30px;text-align:center;" readonly />
                        </td>
                    </tr>
                </table>
            </div>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1" />
        <input type="hidden" name="bc" id="bc" value="1" />
        <input type="hidden" name="estado" id="estado" value="<?php echo $_POST['estado'] ?>" />
        <input type="hidden" name="letras" id="letras" value="<?php echo $_POST['letras'] ?>" />
        <!-- <input type="hidden" name="cuentaBanco" id="cuentaBanco" value="<?php echo $_POST['cuentaBanco'] ?>"/> -->
        <input type="hidden" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" />

        <?php
        if (@$_POST['oculto'] == "2") {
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