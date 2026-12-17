<?php
/**
 * RETIRED: Estado comprobantes > Comparación >
 * Comparar liquidación recaudo transferencia - contabilidad now lives at
 * contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-recaudo-transferencia
 * (app/Http/Controllers/Contabilidad/Herramientas/EstadoComprobantes/CompararIngresosContabilidadController.php,
 * Modules\Contabilidad\ComparacionIngresos), which lists the same rows and
 * exports them to Excel. Only this page and the legacy comparison menus
 * (which forward to the new one) link here, so this page only forwards.
 * The code below is kept only as a record.
 * See docs/es/comparar-ingresos-contabilidad.md.
 */
header('Location: contabilidad/herramientas/estado-comprobantes/comparar-liquidacion-recaudo-transferencia');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "funcionesSP.inc.php";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
$_POST['fechaini'] = isset($_POST['fechaini']) && $_POST['fechaini'] != "" ? $_POST['fechaini'] : "01/01/" . date("Y");
$_POST['fechafin'] = isset($_POST['fechafin']) && $_POST['fechafin'] != "" ? $_POST['fechafin'] : date("d/m/Y");
?>
<!DOCTYPE>
<html lang="en">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3n.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="jquery-1.11.0.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script>
        function generarInforme() {

            var fechaInicial = document.getElementById('fechaini').value;
            var fechaFinal = document.getElementById('fechafin').value;

            if (fechaInicial != '' && fechaFinal != '') {

                if (fechaInicial <= fechaFinal) {

                    document.form2.oculto.value = '2';
                    document.form2.submit();
                } else {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Fecha inicial debe ser menor a la fecha final'
                    })
                }
            } else {
                Swal.fire({
                    icon: 'warning',
                    title: 'Ingrese ambas fechas'
                })
            }
        }

        function direccionaComprobante(idCat, tipo_compro, num_compro) {

            window.open("contabilidad/procesos/comprobantes/buscar/" + idCat + "/" + tipo_compro + "/" + num_compro);
        }

        $(window).load(function() {
            $('#cargando').hide();
        });
    </script>

    <?php

    $scrtop = @$_GET['scrtop'];
    if ($scrtop == "") $scrtop = 0;
    echo "<script>
					window.onload=function()
					{
						$('#divdet').scrollTop(" . $scrtop . ")
					}
				</script>";
    ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

    <span id="todastablas2"></span>
    <div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
        <img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
    </div>
    <table>
        <!-- <tr>
				<td colspan="3" class="cinta">
					<a href="#" class="mgbt"><img src="imagenes/add.png"/></a>
					<a class="mgbt"><img src="imagenes/guardad.png" title="Guardar"/></a>
					<a href="#" class="mgbt"><img src="imagenes/busca.png" title="Buscar"/></a>
					<a onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img src="imagenes/agenda1.png" title="Agenda" /></a>
					<a onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="mgbt"><img src="imagenes/nv.png" title="Nueva ventana"></a>
					<a onclick="mypop=window.open('<?php echo $url2; ?>','','');mypop.focus();" class="mgbt"><img src="imagenes/duplicar_pantalla.png" title="Duplicar pesta&ntilde;a"></a>
                    <a href="cont-estadoComprobantesComparacion.php" class="mgbt"><img src="imagenes/iratras.png" title="Atrás"></a>
				</td>
			</tr> -->
    </table>

    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex">
        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="window.location.href='cont-comparacion-liquidacionRecaudoTransferencia.php'">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z" />
            </svg>
        </button>
        <!-- <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" v-on:Click="guardarCdp">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"/></svg>
            </button> -->
        <!-- <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" @click="window.location.href='ccp-informeCDP.php'">
                <span>Buscar</span>
                <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"  viewBox="0 -960 960 960" ><path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"/></svg>
            </button> -->
        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('cont-principal.php','',''); mypop.focus();">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z" />
            </svg>
        </button>
        <button type="button" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center" onclick="mypop=window.open('cont-comparacion-liquidacionRecaudoTransferencia.php','','');mypop.focus();">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z"></path>
            </svg>
        </button>
        <!-- <button type="button" @click="excel()"
                class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg class="fill-black group-hover:fill-white w-4 h-4" xmlns="http://www.w3.org/2000/svg"
                    viewBox="0 0 384 512">
                    <path
                        d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z">
                    </path>
                </svg>
            </button> -->
        <button type="button" class="btn btn-success d-flex justify-between align-items-center" onclick="window.location.href='cont-estadoComprobantesComparacion.php'">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z" />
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
        <table class="inicio ancho">
            <tr>
                <td class="titulos" colspan="7">Comparación Liquidación recaudo transferencia tesoreria - contabilidad</td>
                <td class="cerrar" style="width:7%" onClick="location.href='cont-principal.php'">Cerrar</td>
            </tr>

            <tr>
                <td class="tamano01" style="width:10%;">Fecha Inicial: </td>
                <td style="width:10%;">
                    <input type="search" name="fechaini" id="fechaini" title="DD/MM/YYYY" value="<?php echo $_POST['fechaini']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechaini');" autocomplete="off" onChange="" style="text-align: center;" />
                </td>

                <td class="tamano01" style="width:10%;">Fecha Final: </td>
                <td style="width:10%;">
                    <input type="search" name="fechafin" id="fechafin" title="DD/MM/YYYY" value="<?php echo $_POST['fechafin']; ?>" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" maxlength="10" class="colordobleclik" placeholder="DD/MM/YYYY" onDblClick="displayCalendarFor('fechafin');" autocomplete="off" onChange="" style="text-align: center;" />
                </td>

                <td style="padding-bottom:0px">
                    <em class="botonflechaverde" id="filtro" onclick="generarInforme();">Generar Informe</em>
                </td>

                <td class="saludo1" style="width:10%;">Convenciones: </td>
                <td>
                    <!-- <span style="background-color: #f96831; margin: 5px; padding: 5px;">Reversado</span> -->
                    <span style="background-color: #e6b33d; margin: 5px; padding: 5px;">Diferencias</span>
                    <span style="background-color: #50c8c6; margin: 5px; padding: 5px;">Sin causacion contable</span>
                    <span style="background-color: #df2a33; margin: 5px; padding: 5px;">Anulado</span>
                </td>
            </tr>

            <tr>
                <?php
                echo "
							<td>
								<div id='titulog1' style='display:none; float:left'></div>
								<div id='progreso' class='ProgressBar' style='display:none; float:left'>
									<div class='ProgressBarText'><span id='getprogress'></span>&nbsp;% </div>
									<div id='getProgressBarFill'></div>
								</div>
							</td>";
                ?>
            </tr>
        </table>

        <div class="subpantalla" style="height:69%; width:99.6%; margin-top:0px; overflow-x:hidden">
            <table class='inicio'>
                <tr>
                    <td colspan='90' class='titulos'>Resultados Busqueda:</td>
                </tr>
                <tr class='titulos ' style='text-align:center;'>
                    <td colspan="4">Tesoreria</td>
                    <td colspan="1">Contabilidad</td>
                    <td colspan="1">Herramientas</td>
                </tr>
                <tr class="titulos2" style='text-align:center;'>
                    <td style="width: 10%;">Id recaudo</td>
                    <td style="width: 10%;">Fecha</td>
                    <td>Concepto</td>
                    <td style="width: 10%;">Valor Ingreso</td>
                    <td style="width: 10%;">Valor contabilidad</td>
                    <td style="width: 10%;">Diferencia</td>
                </tr>

                <?php
                $co = "zebra1";
                $co2 = "zebra2";
                if (isset($_POST['oculto']) && $_POST['oculto'] == '2') {
                    $codigoComprobante = 28; // tipo de comprobante - Recaudo Transferencia en contabilidad
                    $sqlIdCat = "SELECT id_cat FROM tipo_comprobante WHERE codigo = '$codigoComprobante'";
                    $rowIdCat = ($legacyQueryResult = mysqli_query($linkbd, $sqlIdCat)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;


                    $fec = explode("/", $_POST['fechaini']);
                    $fechaInicial = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

                    $fec = explode("/", $_POST['fechafin']);
                    $fechaFinal = $fec[2] . '-' . $fec[1] . '-' . $fec[0];

                    $sqlReciboCaja = "SELECT id_recaudo, fecha FROM  tesorecaudotransferencialiquidar WHERE estado != 'N' AND fecha BETWEEN '$fechaInicial' AND '$fechaFinal' ORDER BY id_recaudo ASC";
                    $resReciboCaja = mysqli_query($linkbd, $sqlReciboCaja);
                    while ($rowReciboCaja = $resReciboCaja instanceof \mysqli_result ? mysqli_fetch_assoc($resReciboCaja) : null) {

                        $valorTotalRecibo = 0;

                        $sqlComprobanteCab = "SELECT concepto FROM comprobante_cab WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[id_recaudo]";
                        $rowComprobanteCab = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteCab)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                        $sqlReciboCajaDetalles = "SELECT SUM(valor) FROM  tesorecaudotransferencialiquidar_det WHERE id_recaudo = $rowReciboCaja[id_recaudo] AND estado  = 'S'";
                        $rowReciboCajaDetalles = ($legacyQueryResult = mysqli_query($linkbd, $sqlReciboCajaDetalles)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                        $valorTotalRecibo = $rowReciboCajaDetalles[0];

                        $sqlComprobanteDet = "SELECT SUM(valdebito), SUM(valcredito) FROM comprobante_det WHERE tipo_comp = $codigoComprobante AND numerotipo = $rowReciboCaja[id_recaudo] AND valdebito > 0";
                        $rowComprobanteDet = ($legacyQueryResult = mysqli_query($linkbd, $sqlComprobanteDet)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                        $valorBanco = $rowComprobanteDet['SUM(valdebito)'] - $rowComprobanteDet['SUM(valcredito)'];

                        $diferencia = $valorTotalRecibo - $valorBanco;

                        $estilo = "";

                        /* if ($diferencia <= -100 || $diferencia >= 100) {
                                    $estilo = "background-color: #FE5050;";
                                } */
                        if (round($diferencia, 2) != 0) {
                            if (str_starts_with($rowComprobanteCab['concepto'], 'ESTE DOCUMENTO NO REQUIERE CAUSACION CONTABLE')) {
                                $estilo = "background-color: #50c8c6;";
                            } else {
                                $estilo = "background-color: #e6b33d;";
                            }
                        }

                ?>
                        <tr class='<?php echo $co ?>' style="text-transform:uppercase; text-align:center; <?php echo $estilo; ?>" ondblclick="direccionaComprobante(<?php echo $rowIdCat['id_cat'] ?>, <?php echo $codigoComprobante ?>, <?php echo $rowReciboCaja['id_recaudo'] ?>);">
                            <td> <?php echo $rowReciboCaja['id_recaudo'] ?> </td>
                            <td> <?php echo date('d-m-Y', strtotime($rowReciboCaja['fecha'])) ?> </td>
                            <td style="text-align: left;"> <?php echo $rowComprobanteCab['concepto'] ?> </td>
                            <td> $ <?php echo number_format(round($valorTotalRecibo, 2), 2, ',', '.') ?> </td>
                            <td> $ <?php echo number_format((float) ($valorBanco ?? 0), 2, ',', '.') ?> </td>
                            <td> $ <?php echo number_format(round($diferencia, 2), 2, ',', '.') ?> </td>
                        </tr>
                <?php
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;
                    }
                }
                ?>

            </table>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1" />
        <input type="hidden" name="diferencia" id="diferencia" value="0" />
        <input type="hidden" name="codigoComprobante" id="codigoComprobante" value="0">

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