<?php
/**
 * RETIRED: Contabilidad > Cierre Predial y Bomberil now lives at
 * contabilidad/procesos/cierre-predial (app/Http/Controllers/Contabilidad/Procesos/CierrePredialController.php,
 * Modules\Contabilidad\CierrePredial), which computes and saves the same voucher.
 * This page only forwards the menu option, old links and bookmarks there;
 * the code below is kept only as a record. See docs/es/cierre-predial.md.
 */
header('Location: contabilidad/procesos/cierre-predial');
exit;
?>
<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("w", "cont-cierrepredial")) {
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
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script>
        function buscactac(e) {
            if (document.form2.cuentamiles.value != "") {
                document.form2.bcc.value = '1';
                document.form2.submit();
            }
        }

        function buscactace(e) {
            if (document.form2.cuentac.value != "") {
                document.form2.bcce.value = '1';
                document.form2.submit();
            }
        }

        function buscactacd(e) {
            if (document.form2.cuentac.value != "") {
                document.form2.bccd.value = '1';
                document.form2.submit();
            }
        }

        function guardar() {
            if ((document.getElementById('ages').value != "") && (document.getElementById('cc').value != "")) {
                if (document.getElementById('oculto2').value == "1") {
                    despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
                } else {
                    despliegamodalm('visible', '2', 'Se debe "Generar" primero');
                }
            } else {
                despliegamodalm('visible', '2', 'Se debe ingresar vigencia y Centro de Costos');
            }
        }

        function generar() {
            if ((document.getElementById('ages').value != "") && (document.getElementById('cc').value != "")) {
                document.getElementById('oculto2').value = "1";
                document.form2.gencom.value = 1;
                document.form2.oculto.value = 1;
                document.form2.submit();

            } else {
                despliegamodalm('visible', '2', 'Se debe ingresar vigencia y Centro de Costos');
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

        function funcionmensaje() {}

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = 2;
                    document.form2.submit();
                    break;
            }
        }

        function valcodigo() {
            document.form2.oculto.value = "8";
            document.form2.submit();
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
    	<div class="d-flex"><button type="button" onclick="guardar()"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?= (!empty($data['botones']['guardar']['nombre']) ? $data['botones']['guardar']['nombre'] : "Guardar") ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button><button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                </path>
            </svg>
        </button><button type="button" onclick="window.open('cont-principal');"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?= (!empty($data['botones']['ventana']['nombre']) ? $data['botones']['ventana']['nombre'] : "Nueva ventana") ?></span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button><button type="button"
            onclick="mypop=window.open('/financiero/cont-cierrepredial.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span><?= (!empty($data['botones']['duplicar_ventana']['nombre']) ? $data['botones']['duplicar_ventana']['nombre'] : "Duplicar ventana") ?></span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button></div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>
    <?php
    $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
    //**** resultado
    $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EMISORA_PREDIAL'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $_POST['cuentaemipre'] = $row[0];
        $_POST['ncuentaemipre'] = buscacuenta($_POST['cuentaemipre']);
    } //**** resultado
    $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EMISORA_PREDIAL_RURAL'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $_POST['cuentaemiprerural'] = $row[0];
        $_POST['ncuentaemiprerural'] = buscacuenta($_POST['cuentaemiprerural']);
    } //**** resultado
    $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_RECEPTORA_PREDIAL'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $_POST['cuentarecpre'] = $row[0];
        $_POST['ncuentarecpre'] = buscacuenta($_POST['cuentarecpre']);
    } //**** resultado
    $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_RECEPTORA_PREDIAL_RURAL'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $_POST['cuentarecprerural'] = $row[0];
        $_POST['ncuentarecprerural'] = buscacuenta($_POST['cuentarecprerural']);
    } //**** resultado
    $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_EMISORA_BOMBERIL'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $_POST['cuentaemibom'] = $row[0];
        $_POST['ncuentaemibom'] = buscacuenta($_POST['cuentaemibom']);
    } //**** resultado
    $sqlr = "select valor_inicial from dominios where nombre_dominio='CUENTA_RECEPTORA_BOMBERIL'";
    $res = mysqli_query($linkbd, $sqlr);
    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
        $_POST['cuentarecbom'] = $row[0];
        $_POST['ncuentarecbom'] = buscacuenta($_POST['cuentarecbom']);
    } //**** resultado
    ?>
    <form name="form2" method="post" action="cont-cierrepredial.php">
        <table class="inicio">
            <tr>
                <td class="titulos" colspan="6">:: Parametros de Traslado Predial y Bomberil</td>
                <td class="cerrar" style="width:7%;"><a onClick="location.href='cont-principal.php'">Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo1">:: Vigencia Cierre:</td>
                <td>
                    <select name="ages" id="ages">
                        <option value="">Seleccione...</option>
                        <?php
                        for ($x = ($vigusu - 2); $x <= ($vigusu); $x++) {
                            if ($x == $_POST['ages']) {
                                echo "<option value='$x' SELECTED>$x</option>";
                            } else {
                                echo "<option value='$x'>$x</option>";
                            }
                        }
                        ?>
                    </select>
                    <input type="hidden" value="<?php echo $_POST['oculto'] ?>" name="oculto">
                    <input type="hidden" name="oculto2" id="oculto2" value="<?php echo $_POST['oculto2'] ?>" />
                    <input type="hidden" value="<?php echo $_POST['gencom'] ?>" name="gencom">
                </td>
                <td class="saludo1">Centro Costo:</td>
                <td>
                    <select name="cc" id="cc" onKeyUp="return tabular(event,this)">
                        <option value="">Seleccione...</option>
                        <?php
                        $sqlr = "select * from centrocosto where estado='S'";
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
                </td>
                <td>
                    <input type="button" name="genera" value=" Generar " onClick="generar()">
                    <input type="button" name="contabiliza" value=" Contabilizar " onClick="guardar()">
                    <input id="cuentaemipre" name="cuentaemipre" type="hidden"
                        value="<?php echo $_POST['cuentaemipre'] ?>" size="15"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscactacu(event)"
                        onClick="document.getElementById('cuentaemipre').focus();document.getElementById('cuentaemipre').select();"
                        readonly>
                    <input type="hidden" value="" name="bcep"><input id="ncuentaemipre" name="ncuentaemipre"
                        type="hidden" value="<?php echo $_POST['ncuentaemipre'] ?>" size="80" readonly>

                    <input id="cuentaemiprerural" name="cuentaemiprerural" type="hidden"
                        value="<?php echo $_POST['cuentaemiprerural'] ?>" size="15"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscactacu(event)"
                        onClick="document.getElementById('cuentaemiprerural').focus();document.getElementById('cuentaemiprerural').select();"
                        readonly>
                    <input type="hidden" value="" name="bcep"><input id="ncuentaemiprerural" name="ncuentaemiprerural"
                        type="hidden" value="<?php echo $_POST['ncuentaemiprerural'] ?>" size="80" readonly>
                    <input id="cuentarecpre" name="cuentarecpre" type="hidden"
                        value="<?php echo $_POST['cuentarecpre'] ?>" size="15"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscactaci(event)"
                        onClick="document.getElementById('cuentarecpre').focus();document.getElementById('cuentarecpre').select();"
                        readonly>
                    <input type="hidden" value="" name="bcrp"><input id="ncuentarecpre" name="ncuentarecpre"
                        type="hidden" value="<?php echo $_POST['ncuentarecpre'] ?>" size="80" readonly>
                    <input id="cuentarecprerural" name="cuentarecprerural" type="hidden"
                        value="<?php echo $_POST['cuentarecprerural'] ?>" size="15"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscactaci(event)"
                        onClick="document.getElementById('cuentarecprerural').focus();document.getElementById('cuentarecprerural').select();"
                        readonly>
                    <input type="hidden" value="" name="bcrp"><input id="ncuentarecprerural" name="ncuentarecprerural"
                        type="hidden" value="<?php echo $_POST['ncuentarecprerural'] ?>" size="80" readonly>
                    <input id="cuentaemibom" name="cuentaemibom" type="hidden"
                        value="<?php echo $_POST['cuentaemibom'] ?>" size="15"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscactaci(event)"
                        onClick="document.getElementById('cuentaemibom').focus();document.getElementById('cuentaemibom').select();"
                        readonly>
                    <input type="hidden" value="" name="bccd">
                    <input id="ncuentaemibom" name="ncuentaemibom" type="hidden"
                        value="<?php echo $_POST['ncuentaemibom'] ?>" size="80" readonly>
                    <input id="cuentarecbom" name="cuentarecbom" type="hidden"
                        value="<?php echo $_POST['cuentarecbom'] ?>" size="15"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscactaci(event)"
                        onClick="document.getElementById('cuentarecbom').focus();document.getElementById('cuentarecbom').select();"
                        readonly>
                    <input type="hidden" value="" name="bccd">
                    <input id="ncuentarecbom" name="ncuentarecbom" type="hidden"
                        value="<?php echo $_POST['ncuentarecbom'] ?>" size="80" readonly>
                </td>
            </tr>
        </table>
        <div class="subpantalla" style="height:67.5%; width:99.6%; overflow-x:hidden;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="7">Resultados Cierre</td>
                </tr>
                <tr>
                    <td class="titulos2">Cuenta</td>
                    <td class="titulos2">Nombre Cuenta</td>
                    <td class="titulos2">Tercero</td>
                    <td class="titulos2">Nombre Tercero</td>
                    <td class="titulos2">Debito</td>
                    <td class="titulos2">Credito</td>
                    <td class="titulos2">Saldo</td>
                </tr>
                <?php
                if ($_POST['bcc'] != '') {
                    $nresul = buscacuenta($_POST['cuentamiles']);
                    if ($nresul != '') {
                        $_POST['ncuentamiles'] = $nresul;
                        echo "<script>document.getElementById('bcc').value='';</script>";
                    } else {
                        $_POST['ncuentamiles'] = "";
                        echo "<script>alert('Cuenta Incorrecta');document.form2.cuentamiles.focus();</script>";
                    }
                }
                if ($_POST['bcce'] != '') {
                    $nresul = buscacuenta($_POST['cuentautilidad']);
                    if ($nresul != '') {
                        $_POST['ncuentautilidad'] = $nresul;
                        echo "<script>document.getElementById('bcce').value='';</script>";
                    } else {
                        $_POST['ncuentautilidad'] = "";
                        echo "<script>alert('Cuenta Incorrecta');document.form2.cuentautilidad.focus();</script>";
                    }
                }
                if ($_POST['bccd'] != '') {
                    $nresul = buscacuenta($_POST['cuentacierre']);
                    if ($nresul != '') {
                        $_POST['ncuentacierre'] = $nresul;
                        echo "<script> document.getElementById('bccd').value='';</script>";
                    } else {
                        $_POST['ncuentacierre'] = "";
                        echo "<script>alert('Cuenta Incorrecta');document.form2.cuentacierre.focus();</script>";
                    }
                }
                if ($_POST['bccde'] != '') {
                    $nresul = buscacuenta($_POST['cuentacierredef']);
                    if ($nresul != '') {
                        $_POST['ncuentacierredef'] = $nresul;
                        echo "<script>document.getElementById('bccde').value='';</script>";
                    } else {
                        $_POST['ncuentacierredef'] = "";
                        echo "<script>alert('Cuenta Incorrecta');document.form2.cuentacierredef.focus();</script>";
                    }
                }
                $oculto = $_POST['oculto'];
                if (\App\LegacyNumber::of($_POST['gencom']) == 1) {
                    //**** creamos tabla temporal para almacenar el comprobante
                    $sqlr = "create  temporary table usr_session (id int(11),cuenta varchar(20),nombrecuenta varchar(100),tercero varchar(30),cc varchar(4),debito double,credito double)";
                    mysqli_query($linkbd, $sqlr);
                    //*****************************************
                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                    $fechaf = $_POST['ages'] . "-01-01";
                    $agetra = $fecha[3];
                    $fechafa2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
                    $f1 = $fechafa2;
                    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha);
                    $fechaf2 = $_POST['ages'] . "-12-31";
                    $f2 = mktime(0, 0, 0, $fecha[2], $fecha[1], $fecha[3]);
                    //********** calcular saldo inicial ***********
                    $fechafa = $agetra . "-01-01";
                    $fechafa2 = date('Y-m-d', $fechafa2 - ((24 * 60 * 60)));
                    $co = 'saludo1a';
                    $co2 = 'saludo2';
                    $critcons = " and comprobante_det.tipo_comp <> 19 ";
                    $tsaldant = 0;
                    $totaldebs = 0;
                    $totalcreds = 0;
                    $totalsaldos = 0;
                    //*******  MOVIMIENTO PREDIAL
                    $cuenta = $_POST['cuentaemipre'];
                    $ncuenta = buscacuenta($cuenta);
                    $cuenta2 = $_POST['cuentarecpre'];
                    $ncuenta2 = buscacuenta($cuenta2);
                    $sqlr = "select distinct comprobante_det.cuenta, comprobante_det.tercero, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito)  from comprobante_cab,comprobante_det where comprobante_det.tercero like '%$_POST[tercero]%' and comprobante_det.cuenta between '$cuenta' and '$cuenta' and  comprobante_cab.fecha between 	'$fechaf' and '$fechaf2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
                    $res = mysqli_query($linkbd, $sqlr);
                    $cuentainicial = '';
                    $saldo = 0;
                    $i = 1;
                    echo "<tr class='ejemplo'><td>$cuenta</td><td colspan='6'>" . buscacuenta($cuenta) . "</td></tr>";
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $saldo = $row[2] - $row[3];
                        echo "
								<tr class='$co' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
								 	<td>$row[0]</td>
								 	<td>" . buscacuenta($row[0]) . "</td>
								 	<td>$row[1]</td>
								 	<td>" . buscatercero($row[1]) . "</td>
								 	<td style='text-align:right;'>$row[2]</td>
								 	<td style='text-align:right;'>$row[3]</td>
								 	<td style='text-align:right;'>$saldo</td></tr>";
                        if ($saldo != 0) {
                            if ($saldo < 0) {
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta . "','" . $ncuenta . "','$row[1]','01'," . abs($saldo) . ",0)";
                                mysqli_query($linkbd, $sqlr);
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta2 . "','" . $ncuenta2 . "','$row[1]','01',0," . abs($saldo) . ")";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($saldo > 0) {
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta2 . "','" . $ncuenta2 . "','$row[1]','01'," . abs($saldo) . ",0)";
                                mysqli_query($linkbd, $sqlr);
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta . "','" . $ncuenta . "','$row[1]','01',0," . abs($saldo) . ")";
                                mysqli_query($linkbd, $sqlr);
                            }
                            $i += 1;
                        }
                        $totaldebs += $row[2];
                        $totalcreds += $row[3];
                        $totalsaldos += $saldo;
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;
                    }

                    $cuenta3 = $_POST['cuentaemiprerural'];
                    $ncuenta3 = buscacuenta($cuenta3);
                    $cuenta4 = $_POST['cuentarecprerural'];
                    $ncuenta4 = buscacuenta($cuenta4);

                    $sqlr = "select distinct comprobante_det.cuenta, comprobante_det.tercero, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito)  from comprobante_cab,comprobante_det where comprobante_det.tercero like '%$_POST[tercero]%' and comprobante_det.cuenta between '$cuenta3' and '$cuenta3' and  comprobante_cab.fecha between 	'$fechaf' and '$fechaf2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
                    $res = mysqli_query($linkbd, $sqlr);
                    $cuentainicial = '';
                    $saldo = 0;
                    $i = 1;
                    echo "<tr class='ejemplo'><td>$cuenta3</td><td colspan='6'>" . buscacuenta($cuenta3) . "</td></tr>";
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $saldo = $row[2] - $row[3];
                        echo "
								<tr class='$co' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
								 	<td>$row[0]</td>
								 	<td>" . buscacuenta($row[0]) . "</td>
								 	<td>$row[1]</td>
								 	<td>" . buscatercero($row[1]) . "</td>
								 	<td style='text-align:right;'>$row[2]</td>
								 	<td style='text-align:right;'>$row[3]</td>
								 	<td style='text-align:right;'>$saldo</td></tr>";
                        if ($saldo != 0) {
                            if ($saldo < 0) {
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta3 . "','" . $ncuenta3 . "','$row[1]','01'," . abs($saldo) . ",0)";
                                mysqli_query($linkbd, $sqlr);
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta4 . "','" . $ncuenta4 . "','$row[1]','01',0," . abs($saldo) . ")";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($saldo > 0) {
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta4 . "','" . $ncuenta4 . "','$row[1]','01'," . abs($saldo) . ",0)";
                                mysqli_query($linkbd, $sqlr);
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta3 . "','" . $ncuenta3 . "','$row[1]','01',0," . abs($saldo) . ")";
                                mysqli_query($linkbd, $sqlr);
                            }
                            $i += 1;
                        }
                        $totaldebs += $row[2];
                        $totalcreds += $row[3];
                        $totalsaldos += $saldo;
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;
                    }
                    echo "<tr class='$co'><td colspan='4' style='text-align:right;'>Totales:</td><td style='text-align:right;'>$totaldebs</td><td style='text-align:right;'>$totalcreds</td><td style='text-align:right;'>$totalsaldos</td></tr>";
                    $totaldebs = 0;
                    $totalcreds = 0;
                    $totalsaldos = 0;
                    //*********MOVIMIENTO BOMBERIL
                    $cuenta = $_POST['cuentaemibom'];
                    $ncuenta = buscacuenta($cuenta);
                    $cuenta2 = $_POST['cuentarecbom'];
                    $ncuenta2 = buscacuenta($cuenta2);
                    $sqlr = "select distinct comprobante_det.cuenta, comprobante_det.tercero, sum(comprobante_det.valdebito), sum(comprobante_det.valcredito)  from comprobante_cab,comprobante_det where comprobante_det.tercero like '%$_POST[tercero]%' and comprobante_det.cuenta between '$cuenta' and '$cuenta' and  comprobante_cab.fecha between 	'$fechaf' and '$fechaf2' and comprobante_det.tipo_comp=comprobante_cab.tipo_comp and  comprobante_det.numerotipo=comprobante_cab.numerotipo  and comprobante_cab.estado='1' " . $critcons . " AND comprobante_det.centrocosto like '%$_POST[cc]%' group by comprobante_det.cuenta, comprobante_det.tercero order by comprobante_det.cuenta, comprobante_cab.fecha, comprobante_cab.tipo_comp, comprobante_cab.numerotipo,comprobante_det.id_det";
                    $res = mysqli_query($linkbd, $sqlr);
                    $cuentainicial = '';
                    $saldo = 0;
                    echo "<tr class='ejemplo'><td>$cuenta</td><td colspan='6'>" . buscacuenta($cuenta) . "</td></tr>";
                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                        $saldo = $row[2] - $row[3];
                        echo "
								<tr class='$co' style='text-transform:uppercase' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
								 	<td>$row[0]</td>
								 	<td>" . buscacuenta($row[0]) . "</td>
								 	<td>$row[1]</td>
								 	<td>" . buscatercero($row[1]) . "</td>
								 	<td style='text-align:right;'>$row[2]</td>
								 	<td style='text-align:right;'>$row[3]</td>
								 	<td style='text-align:right;'>$saldo</td></tr>";
                        if ($saldo != 0) {
                            if ($saldo < 0) {
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta . "','" . $ncuenta . "','$row[1]','01'," . abs($saldo) . ",0)";
                                mysqli_query($linkbd, $sqlr);
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta2 . "','" . $ncuenta2 . "','$row[1]','01',0," . abs($saldo) . ")";
                                mysqli_query($linkbd, $sqlr);
                            }
                            if ($saldo > 0) {
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta2 . "','" . $ncuenta2 . "','$row[1]','01'," . abs($saldo) . ",0)";
                                mysqli_query($linkbd, $sqlr);
                                $sqlr = "insert into usr_session (id,cuenta,nombrecuenta,tercero,cc,debito,credito) values($i,'" . $cuenta . "','" . $ncuenta . "','$row[1]','01',0," . abs($saldo) . ")";
                                mysqli_query($linkbd, $sqlr);
                            }
                            $i += 1;
                        }
                        $totaldebs += $row[2];
                        $totalcreds += $row[3];
                        $totalsaldos += $saldo;
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;
                    }
                    echo "<tr class='$co'><td></td><td></td><td></td><td></td><td style='text-align:right;'>$totaldebs</td><td style='text-align:right;'>$totalcreds</td><td style='text-align:right;'>$totalsaldos</td></tr>";
                }
                ?>
            </table>
        </div>
        <?php
        if (\App\LegacyNumber::of($_POST['oculto']) == 2) {
            echo "
					<div class='subpantallac4'>
						<table class='inicio'>";
            $sqlr = "select max(numerotipo) from comprobante_cab where tipo_comp=13 ";
            $res = mysqli_query($linkbd, $sqlr);
            while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                $maximo = $r[0];
            }
            $maximo += 1;
            $sqlr = "insert into comprobante_cab (numerotipo, tipo_comp, fecha, concepto, total,total_debito,total_credito,diferencia,estado) values ('$maximo','13','$fechaf2','TRASLADO SALDOS PREDIAL Y BOMBERIL VIGENCIA $_POST[ages]',0,0,0,0,'1')";
            if (mysqli_query($linkbd, $sqlr)) {
                $sqlr = "select *from usr_session ";
                $resc = mysqli_query($linkbd, $sqlr);
                while ($rowc = $resc instanceof \mysqli_result ? mysqli_fetch_row($resc) : null) {
                    $sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado, vigencia,tipo_comp,numerotipo) values ('13 $maximo', '$rowc[1]', '$rowc[3]','$rowc[4]','TRASLADO SALDO VIGENCIA $_POST[ages]','',$rowc[5],$rowc[6], '1',$_POST[ages],13,$maximo)";
                    mysqli_query($linkbd, $sqlr);
                }
                echo "<script>despliegamodalm('visible','3','Se ha almacenado el Comprobante de Cierre con Exito');</script>";
            } else {
                echo "<script>despliegamodalm('visible','2','Manejador de Errores de la Clase BD, No se pudo ejecutar la petici�n');</script>";
                $e = mysqli_error($respquery);
            }
            echo "</table></div>";
        }
        ?>
    </form>
    </div>
    </div>
</body>

</html>