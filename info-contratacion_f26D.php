<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private");
date_default_timezone_set("America/Bogota");
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <?php require 'head.php'; ?>
    <title>IDEAL 10 - Informes</title>
    <script>
        function csv() {
            document.form2.action = "info-reportecontratacion_f26D_csv.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function despliegamodalm(_valor, _tip, mensa, pregunta) {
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

        function funcionmensaje() {
            document.location.href = "cont-homologacioncuentas.php";
        }

        function generarinf() {
            if (document.form2.fechaInicial.value == "" || document.form2.fechaFinal.value == "") {
                alert("Debe seleccionar un rango de fechas");
                return false;
            } else {
                document.form2.oculto.value = 2;
                document.form2.submit();
            }
        }
    </script>
    <?php titlepag(); ?>
<link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
<link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
<script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.js'); ?>"></script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'info']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'info']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='info-contratacion_f26D.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="mypop=window.open('info-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="csv();" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar CSV</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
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
    <form name="form2" action="info-contratacion_f26D.php" method="post">
        <?php
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
        if (!$_POST['oculto']) {
            $_POST['oculto'] = 1;
        }
        $vact = $vigusu;
        $sqlr = "select *from configbasica where estado='S'";
        $res = mysqli_query($linkbd, $sqlr);
        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
            $_POST['nitentidad'] = $row[0];
            $_POST['entidad'] = $row[1];
            $_POST['codent'] = $row[8];
        }
        ?>
        <input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
        <table class="inicio ancho" align="center">
            <tr>
                <td class="titulos" width="100%" colspan="5" style="text-align: center;">Reporte para Contraloria F26D</td>
                <td class="boton02" onclick="location.href='acti-principal.php'">Cerrar</td>
            </tr>
            <tr class="centrartext" style="padding:10px">
                <td class="tamano01" style="width:15%;">Fecha Inicial:</td>
                <td style="width:10%;">
                    <input type="text" name="fechaInicial" id="fc_1198971545" value="<?php echo $_POST['fechaInicial']; ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaInicial" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik" autocomplete="off">
                </td>
                <td class="tamano01" style="width:15%;">Fecha Final:</td>
                <td style="width:10%;">
                    <input type="text" name="fechaFinal" id="fc_1198971546" value="<?php echo $_POST['fechaFinal']; ?>" onchange="" maxlength="10" onKeyUp="return tabular(event,this)" id="fechaFinal" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" style="height:30px;text-align:center;" onDblClick="displayCalendarFor('fc_1198971546');" class="colordobleclik" autocomplete="off">
                </td>

                <td style="padding-bottom:0px">
                    <em class="botonflecha" onClick="generarinf()">Generar</em>
                </td>
            </tr>
        </table>
        <?php
        if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
        ?>
            <div class="subpantallap" style="height:62.2%;width:99.6%; overflow-x:hidden;">
                <table class='inicio'>
                    <tr>
                        <td colspan='15' class='titulos'>Reporte</td>
                    </tr>
                    <tr class="centrartext">
                        <td class='titulos2' style='width:5%;'>(C) Número Del Contrato</td>
                        <td class='titulos2' style='width:5%;'>(C) Número Proceso Secop</td>
                        <td class='titulos2'>(C) Objeto Del Contrato</td>
                        <td class='titulos2' style='width:10%;'>(F) Fecha De Suscripción</td>
                        <td class='titulos2' style='width:10%;'>(F) Fecha De Inicio</td>
                        <td class='titulos2' style='width:10%;'>(D) Valor Total Del Contrato</td>
                        <td class='titulos2' style='width:5%;'>(D) Valor Financiado Con Recursos Propios</td>
                        <td class='titulos2' style='width:5%;'>(D) Valor Financiado Con Otras Fuentes</td>
                        <td class='titulos2' style='width:5%;'>(D) Valor Adiciones Con Recursos Propios</td>
                        <td class='titulos2' style='width:5%;'>(D) Valor Adiciones Otros Recursos</td>
                        <td class='titulos2' style='width:10%;'>(C) Modalidad</td>
                        <td class='titulos2' style='width:5%;'>(C) Tipo De Contrato</td>
                        <td class='titulos2' style='width:5%;'>(C) Nit O Cedula Del Contratista</td>
                        <td class='titulos2' style='width:10%;'>(C) Nombre Del Contratista</td>
                        <td class='titulos2' style='width:5%;'>(F) Fecha De Liquidación</td>
                    </tr>
                    <?php
                    /* $_POST['contrato'] = array();
                                $_POST['objeto'] = array();
                                $_POST['fecha_inicio'] = array();
                                $_POST['valor'] = array();
                                $_POST['modalidadFut'] = array();
                                $_POST['tercero'] = array();
                                $_POST['nombreTercero'] = array();
                                $_POST['afectacion'] = array(); */
                    function cambiavf($fechaf)
                    {
                        $f1 = explode("/", $fechaf);
                        $lafecha = $f1[2] . "-" . $f1[1] . "-" . $f1[0];
                        return $lafecha;
                    }

                    $tiposDeContrato = [
                        "1" => "Obra",
                        "2" => "Consultora servicio",
                        "3" => "Suministro y/o compraventa",
                        "4" => "Prestacion de servicios",
                        "5" => "Otro"
                    ];

                    $sqlrFuentesFut = "SELECT fuenteCuipo FROM ccpet_homologarfuentesf05 WHERE fuentef05 = 'RECURSOS PROPIOS'";
                    $resFuentesFut = mysqli_query($linkbd, $sqlrFuentesFut);
                    $fuentesFutPropios = [];
                    while ($rowFuentesFut = $resFuentesFut instanceof \mysqli_result ? mysqli_fetch_row($resFuentesFut) : null) {
                        array_push($fuentesFutPropios, $rowFuentesFut[0]);
                    }

                    $sql = "SELECT DISTINCT id, contrato, objeto, fecha, fecha_inicio, valor, tercero, cdp, vigencia FROM ccp_registro_contrato WHERE contrato != '' AND contrato != '0' AND fecha_inicio BETWEEN '" . cambiavf($_POST['fechaInicial']) . "' AND '" . cambiavf($_POST['fechaFinal']) . "' GROUP BY contrato ORDER BY id ASC";
                    $res = mysqli_query($linkbd, $sql);
                    $con = 1;
                    $co = "zebra1";
                    $co2 = 'zebra2';
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_assoc($res) : null) {

                        $valorTotal = 0;

                        $sqlrRp = "SELECT DET.fuente, SUM(DET.valor) as valor FROM ccpetrp CAB, ccpetrp_detalle DET WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.idcdp = '" . $row['cdp'] . "' AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND CAB.vigencia = '" . $row['vigencia'] . "' AND CAB.fecha BETWEEN '" . cambiavf($_POST['fechaInicial']) . "' AND '" . cambiavf($_POST['fechaFinal']) . "' GROUP BY DET.fuente";
                        $resRp = mysqli_query($linkbd, $sqlrRp);
                        $valorRecursosPropios = 0;
                        $valorOtrosRecursos = 0;
                        while ($rowRp = $resRp instanceof \mysqli_result ? mysqli_fetch_row($resRp) : null) {
                            if (in_array($rowRp[0], $fuentesFutPropios)) {
                                $valorRecursosPropios += $rowRp[1];
                            } else {
                                $valorOtrosRecursos += $rowRp[1];
                            }
                        }

                        $sqlAd = "SELECT DISTINCT id, contrato, objeto, fecha, fecha_inicio, sum(valor) as valor, tercero, cdp, vigencia, fecha_terminacion FROM ccp_registro_contrato WHERE contrato = '" . $row['contrato'] . "' and id != '" . $row['id'] . "' AND fecha_inicio BETWEEN '" . cambiavf($_POST['fechaInicial']) . "' AND '" . cambiavf($_POST['fechaFinal']) . "' GROUP BY contrato, tercero ORDER BY id ASC";
                        $rowAd = ($legacyQueryResult = mysqli_query($linkbd, $sqlAd)) instanceof \mysqli_result ? mysqli_fetch_assoc($legacyQueryResult) : null;

                        if ($rowAd['fecha_terminacion'] != "") {
                            $row['fecha_terminacion'] = $rowAd['fecha_terminacion'];
                        }

                        $sqlrAdRp = "SELECT DET.fuente, SUM(DET.valor) as valor FROM ccpetrp CAB, ccpetrp_detalle DET WHERE CAB.consvigencia = DET.consvigencia AND CAB.vigencia = DET.vigencia AND CAB.idcdp = '" . $rowAd['cdp'] . "' AND CAB.tipo_mov = '201' AND DET.tipo_mov = '201' AND CAB.vigencia = '" . $rowAd['vigencia'] . "' AND CAB.fecha BETWEEN '" . cambiavf($_POST['fechaInicial']) . "' AND '" . cambiavf($_POST['fechaFinal']) . "' GROUP BY DET.fuente";
                        $resAdRp = mysqli_query($linkbd, $sqlrAdRp);
                        $valorAdRecursosPropios = 0;
                        $valorAdOtrosRecursos = 0;
                        while ($rowAdRp = $resAdRp instanceof \mysqli_result ? mysqli_fetch_row($resAdRp) : null) {
                            if (in_array($rowAdRp[0], $fuentesFutPropios)) {
                                $valorAdRecursosPropios += $rowAdRp[1];
                            } else {
                                $valorAdOtrosRecursos += $rowAdRp[1];
                            }
                        }

                        $valorTotal = $row['valor'] + $rowAd['valor'];


                        $sqlSolicitud = "SELECT id_solicitud_cdp FROM ccpet_solicitud_cdp WHERE consecutivo = '" . $row['cdp'] . "' AND vigencia = '" . $row['vigencia'] . "'";
                        $rowSolicitud = ($legacyQueryResult = mysqli_query($linkbd, $sqlSolicitud)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                        $sqlPaa = "SELECT id_paa, tipo_contrato FROM plan_solicitud_cdp WHERE id = '" . $rowSolicitud[0] . "'";
                        $rowPaa = ($legacyQueryResult = mysqli_query($linkbd, $sqlPaa)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                        $sqlPlanCompras = "SELECT modalidad FROM contraplancompras_2025 WHERE codplan = '" . $rowPaa[0] . "'";
                        $rowPlanCompras = ($legacyQueryResult = mysqli_query($linkbd, $sqlPlanCompras)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                        $sqlModalidad = "SELECT nombre FROM plan_modalidad_seleccion WHERE codigo = '" . $rowPlanCompras[0] . "'";
                        $rowModalidad = ($legacyQueryResult = mysqli_query($linkbd, $sqlModalidad)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;

                        if ($rowModalidad[0] == "") {
                            $rowModalidad[0] = 'DIRECTA';
                        }
                        $modalida = explode(" ", $rowModalidad[0]);
                        $modalida = explode("_", $modalida[0]);

                        $mod = $modalida[0];
                        if (count($modalida) > 1) {
                            $mod = $modalida[1];
                        }

                        $sqlModalidadFut = "SELECT modalidad FROM contramodalidad WHERE modalidad LIKE '%" . $mod . "%' ";
                        $rowModalidadFut = ($legacyQueryResult = mysqli_query($linkbd, $sqlModalidadFut)) instanceof \mysqli_result ? mysqli_fetch_row($legacyQueryResult) : null;
                        /* if($rowModalidadFut[0] == "")
                                    {
                                        $sqlModalidadFut = "SELECT modalidad FROM contramodalidad WHERE modalidad LIKE '%".$modalida[0]."%'";
                                        $rowModalidadFut = mysqli_fetch_row(mysqli_query($linkbd, $sqlModalidadFut));
                                    } */

                        $modalidadFut = $rowModalidadFut[0];

                        $tipoContrato = $tiposDeContrato[$rowPaa[1]];

                        echo "
                                        <input type='hidden' name='contrato[]' value='$row[contrato]'>
                                        <input type='hidden' name='numSecop[]' value=''>
                                        <input type='hidden' name='objeto[]' value='$row[objeto]'>
                                        <input type='hidden' name='fecha_suscripcion[]' value='$row[fecha]'>
                                        <input type='hidden' name='fecha_inicio[]' value='$row[fecha_inicio]'>
                                        <input type='hidden' name='valorTotal[]' value='" . round($valorTotal, 2) . "'>
                                        <input type='hidden' name='valorRecursosPropios[]' value='" . round($valorRecursosPropios, 2) . "'>
                                        <input type='hidden' name='valorOtrosRecursos[]' value='" . round($valorOtrosRecursos, 2) . "'>
                                        <input type='hidden' name='valorAdRecursosPropios[]' value='" . round($valorAdRecursosPropios, 2) . "'>
                                        <input type='hidden' name='valorAdOtrosRecursos[]' value='" . round($valorAdOtrosRecursos, 2) . "'>
                                        <input type='hidden' name='modalidadFut[]' value='$modalidadFut'>
                                        <input type='hidden' name='tipoContrato[]' value='$tipoContrato'>
                                        <input type='hidden' name='tercero[]' value='$row[tercero]'>
                                        <input type='hidden' name='nombreTercero[]' value='" . buscatercero($row['tercero']) . "'>
                                        <input type='hidden' name='fecha_liquidacion[]' value='$row[fecha_terminacion]'>
                                        ";


                        echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
                                        

                                        <td class='centrartext'>$row[contrato]</td>
                                        <td class='centrartext'></td>
                                        <td>$row[objeto]</td>
                                        <td class='centrartext'>$row[fecha]</td>
                                        <td class='centrartext'>$row[fecha_inicio]</td>
                                        <td class='centrartext'>" . round($valorTotal, 2) . "</td>
                                        <td class='centrartext'>" . round($valorRecursosPropios, 2) . "</td>
                                        <td class='centrartext'>" . round($valorOtrosRecursos, 2) . "</td>
                                        <td class='centrartext'>" . round($valorAdRecursosPropios, 2) . "</td>
                                        <td class='centrartext'>" . round($valorAdOtrosRecursos, 2) . "</td>
                                        <td>$modalidadFut</td>
                                        <td>$tipoContrato</td>
                                        <td>$row[tercero]</td>
                                        <td>" . buscatercero($row['tercero']) . "</td>
                                        <td>$row[fecha_terminacion]</td>
                                    </tr>";

                        $con += 1;
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;
                        $sumavalor += $valorTotal;
                    }
                    echo "<tr class='$co' style='text-align:right;'><td colspan='5'><b>TOTALES: </b></td><td>" . number_format((float) ($sumavalor ?? 0), 2, ',', '.') . "</td></tr>";
                    ?>
                </table>
            </div>
        <?php
        }
        ?>
    </form>
    </div>
    </div>
</body>

</html>