<?php
/**
 * RETIRED: Contabilidad > Auxiliar por tercero now lives at
 * contabilidad/reportes/auxiliar-tercero
 * (app/Http/Controllers/Contabilidad/Reportes/AuxiliarTerceroController.php,
 * Modules\Contabilidad\AuxiliarTercero), which gives the same numbers. The
 * code below is kept only as a record. See docs/es/auxiliar-tercero.md.
 */
header('Location: contabilidad/reportes/auxiliar-tercero');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "cont-auxiliarescontabilidad")) {
    header("location: index2");
    die();
}

?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script>
        function excell() {
            document.form2.action = "cont-auxiliarterceroexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function pdf() {
            document.form2.action = "pdfauxiliarcuentacon.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function buscatercero(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        function despliegamodal2(_valor) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                document.getElementById('ventana2').src = "terceros-ventana1.php";
            }
        }

        function despliegamodalm(_valor, _tip, mensa, pregunta) {
            document.getElementById("bgventanamodalm").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventanam').src = "";
                switch (document.getElementById('valfocus').value) {
                    case "1":
                        document.getElementById('valfocus').value = '0';
                        document.getElementById('ntercero').value = "";
                        document.getElementById('tercero').focus();
                        document.getElementById('tercero').select();
                        break;
                }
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
                }
            }
        }

        function generarbal() {
            var validacion01 = document.getElementById('fc_1198971545').value;
            var validacion02 = document.getElementById('fc_1198971546').value;
            if ((validacion01.trim() != '') && (validacion02.trim() != '') && (document.getElementById('ntercero').value != '')) {
                document.getElementById('oculto').value = '3';
                document.form2.submit()
            } else {
                despliegamodalm('visible', '2', "Falta informaci�n para poder Generar Balance")
            }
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
            <button type="button" onclick="location.href='cont-auxiliartercero.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="generarbal()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
            <button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='cont-auxiliarescontabilidad.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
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
    <form name="form2" method="post" action="cont-auxiliartercero.php">
        <input type="hidden" name="valfocus" id="valfocus" value="0" />
        <?php $vigusu = vigencia_usuarios($_SESSION['cedulausu']); ?>
        <table align="center" class="inicio">
            <tr>
                <td class="titulos" colspan="10">.: Auxilar por Tercero</td>
                <td class="cerrar" style="width:7%;"><a href="cont-principal.php">&nbsp;Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo1" style="width:10%;">Tercero:</td>
                <td style="width:11%;"><input type="text" id="tercero" name="tercero" style='width:80%' onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onBlur="buscatercero(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();">&nbsp;<a href="#" onClick="despliegamodal2('visible');"><img src="imagenes/find02.png" style="width:20px;"></a></td>
                <td><input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" readonly style='text-transform:uppercase; width:98%;'></td>
                <td class="saludo1" style="width:8%;">Fecha Inicial:</td>
                <td style="width:12%;"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" style='width:75%' value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style='width:20px;'></a></td>
                <td class="saludo1" style="width:8%;">Fecha Final: </td>
                <td style="width:12%;"><input name="fecha2" type="text" id="fc_1198971546" title="DD/MM/YYYY" style='width:75%' value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" align="absmiddle" style="width:20px;"></a></td>
            </tr>
            <tr>
                <td class="saludo1">Centro Costo:</td>
                <td colspan="2">
                    <select name="cc" onKeyUp="return tabular(event,this)">
                        <option value="">Seleccione...</option>
                        <?php
                        $sqlr = "select *from centrocosto where estado='S'";
                        $res = mysqli_query($linkbd, $sqlr);
                        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                            if ($row[0] == $_POST['cc']) {
                                echo "<option value=$row[0] SELECTED>$row[0] - $row[1]</option>";
                            } else {
                                echo "<option value=$row[0]>$row[0] - $row[1]</option>";
                            }
                        }
                        ?>
                    </select>
                    <input type="button" name="generar" value="Generar" onClick="generarbal();">
                </td>
            </tr>
        </table>
        <input type="hidden" name="bc" id="bc" value="0">
        <input type="hidden" name="oculto" id="oculto" value="1">
        <?php
        if ($_POST['bc'] == '1') {
            $nresul = buscatercero($_POST['tercero']);
            if ($nresul != '') {
                echo "<script>document.getElementById('ntercero').value='$nresul';document.getElementById('fc_1198971545').focus(); document.getElementById('fc_1198971545').select();</script>";
            } else {
                echo "<script>document.getElementById('valfocus').value='1';despliegamodalm('visible','2','Tercero Incorrecto');</script>";
            }
        }
        ?>
        <div class="subpantallac5" style="height:63%; width:99.6%; overflow-x:hidden;">
            <?php
            //**** para sacar la consulta del balance se necesitan estos datos ********
            //**** nivel, mes inicial, mes final, cuenta inicial, cuenta final, cc inicial, cc final  
            $oculto = $_POST['oculto'];
            if ($_POST['oculto'] == "3") {
                $sumad = 0;
                $sumac = 0;
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                $fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
                $fechaf2 = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                $fechafa = $vigusu . "-01-01";
                $fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
                $inicial = 0;
                $saldant = 0;
                $compinicial = 0;
                $sqlr = "select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$_POST[tercero]' and  comprobante_cab.fecha between '$fechafa' and '$fechafa2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
                $res = mysqli_query($linkbd, $sqlr);
                $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                $inicial = $row[1];
                $sqlr = "select distinct comprobante_det.cuenta,(sum(comprobante_det.valdebito)-sum(comprobante_det.valcredito)) as saldof from comprobante_cab,comprobante_det where comprobante_det.tercero='$_POST[tercero]' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp='102' AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta order by comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det ";
                $res = mysqli_query($linkbd, $sqlr);
                $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                $compinicial = $row[1] + $inicial;
                $saldant = $compinicial;
                echo "<table class='inicio' ><tr><td colspan='9' class='titulos'>Auxiliar por Cuenta</td></tr>";
                $nc = buscatercero($_POST['tercero']);
                echo "<tr><td class='titulos2'>Tercero:</td><td class='titulos2' >Nombre Tercero</td></tr><tr><td class='saludo3'>$_POST[tercero]</td><td class='saludo3' style='text-transform:uppercase'><input type='hidden' name='ncuenta' value='$nc'>$nc</td></tr></table>";
                echo "<table class='inicio' ><tr><td colspan='12' class='titulos'>Auxiliar por Tercero<input type='hidden' name='saldoinicial' value='$compinicial'></td></tr>";
                echo "<tr><td class='titulos2'>Fecha</td><td class='titulos2'>Tipo Comp</td><td class='titulos2'>No Comp</td><td class='titulos2'>CC</td><td class='titulos2'>Cuenta</td><td class='titulos2'>Nom Cuenta</td><td class='titulos2'>Tercero</td><td class='titulos2'>Detalle</td><td class='titulos2'>Saldo Ant.</td><td class='titulos2'>Debito</td><td class='titulos2'>Credito</td><td class='titulos2'>Nuevo Saldo</td></tr>";
                $sqlr = "select distinct * from comprobante_cab,comprobante_det where comprobante_det.tercero='$_POST[tercero]' and  comprobante_cab.fecha between 	'$fechaf' and '$fechaf2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' and comprobante_cab.tipo_comp<>'7' AND comprobante_det.centrocosto like '%$_POST[cc]%' GROUP BY comprobante_det.id_det order by comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
                $res = mysqli_query($linkbd, $sqlr);
                while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                    $sqlr = "select *from tipo_comprobante where codigo=$row[2]";
                    $res2 = mysqli_query($linkbd, $sqlr);
                    $row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
                    $nt = buscatercero($row[13]);
                    $nc = buscacuenta($row[12]);
                    $ns = $saldant + $row[17] - $row[18];
                    echo "<tr><td class='saludo3'><input type='hidden' name='fechas[]' value='$row[3]'>$row[3]</td><td class='saludo3'><input type='hidden' name='tipocomps[]' value='$row2[1]'>$row2[1]</td><td class='saludo3'><input type='hidden' name='ncomps[]' value='$row[1]'>$row[1]</td><td class='saludo3'><input type='hidden' name='ccs[]' value='$row[14]'>$row[14]</td><td class='saludo3'><input type='hidden' name='cuentas[]' value='$row[12]'>$row[12]</td><td class='saludo3'><input type='hidden' name='ncuentas[]' value='$nc'>$nc</td><td class='saludo3'><input type='hidden' name='terceros[]' value='$nt'>$nt</td><td class='saludo3'><input type='hidden' name='detalles[]' value='$row[15]'>$row[15]</td><td class='saludo3'><input type='hidden' name='saldanteriores[]' value='$saldant'>" . number_format((float) ($saldant ?? 0), 2) . "</td><td class='saludo3'><input type='hidden' name='debitos[]' value='$row[17]'>" . number_format((float) ($row[17] ?? 0), 2) . "</td><td class='saludo3'><input type='hidden' name='creditos[]' value='$row[18]'>" . number_format((float) ($row[18] ?? 0), 2) . "</td><td class='saludo3'><input type='hidden' name='nuevosaldos[]' value='$ns'>" . number_format((float) ($ns ?? 0), 2) . "</td></tr>";
                    $sumad += $row[17];
                    $sumac += $row[18];
                    $saldant = $ns;
                }
                $ns = $compinicial + $sumad - $sumac;
                echo "<tr><td colspan='7'></td><td>Totales:</td><td class='saludo1'><input type='hidden' name='totiniciales' value='$compinicial'>$" . number_format((float) ($compinicial ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumadebitos' value='$sumad'>$" . number_format((float) ($sumad ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='sumacreditos' value='$sumac'>$" . number_format((float) ($sumac ?? 0), 2) . "</td><td class='saludo1'><input type='hidden' name='totnuevosaldos' value='$ns'>$" . number_format((float) ($ns ?? 0), 2) . "</td></tr>";
                echo "</table>";
            }
            ?>
        </div>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>
        </div>
    </form>
    </div>
    </div>
</body>

</html>