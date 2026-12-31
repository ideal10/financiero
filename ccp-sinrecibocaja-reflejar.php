<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
require 'conversor.php';
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>

    <script>
        function validar() {
            document.form2.submit();
        }

        function guardar() {

            if (document.form2.fecha.value != '' && ((document.form2.modorec.value == 'banco' && document.form2.banco.value != '') || (document.form2.modorec.value == 'caja'))) {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.submit();
                }
            } else {
                alert('Faltan datos para completar el registro');
                document.form2.fecha.focus();
                document.form2.fecha.select();
            }
        }

        function adelante() {

            if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
                document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
                document.form2.action = "ccp-sinrecibocaja-reflejar.php";
                document.form2.submit();
            }
        }

        function atrasc() {
            if (document.form2.ncomp.value > 1) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = document.form2.ncomp.value - 1;
                document.form2.idcomp.value = document.form2.idcomp.value - 1;
                document.form2.action = "ccp-sinrecibocaja-reflejar.php";
                document.form2.submit();
            }
        }

        function validar2() {
            document.form2.oculto.value = 1;
            document.form2.ncomp.value = document.form2.idcomp.value;
            document.form2.action = "ccp-sinrecibocaja-reflejar.php";
            document.form2.submit();
        }
    </script>

    <script src="css/programas.js"></script>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css" rel="stylesheet" type="text/css" />
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='ccp-buscasinrecibocaja-reflejar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Reflejar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='ccp-reflejar.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <tr>
        <td colspan="3" class="tablaprin" align="center">
            <form name="form2" method="post" action="">
                <?php


                if ($_GET['idrecibo'] != "") {
                    echo "<script>document.getElementById('codrec').value=$_GET[idrecibo];</script>";
                }
                $sqlr = "SELECT id_recibos, id_recaudo, vigencia FROM tesosinreciboscaja ORDER BY id_recibos DESC";
                $res = mysqli_query($linkbd, $sqlr);
                $r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                $_POST['maximo'] = $r[0];
                $vigusu = $r[2];
                $vigencia = $vigusu;
                if (!$_POST['oculto']) {
                    $check1 = "checked";
                    $fec = date("d/m/Y");
                    $_POST['vigencia'] = $vigencia;
                    if ($_POST['codrec'] != "" || $_GET['idrecibo'] != "") {
                        if ($_POST['codrec'] != "") {
                            $sqlr = "SELECT id_recibos,id_recaudo FROM  tesoreciboscaja WHERE id_recibos='$_POST[codrec]'";
                        } else {
                            $sqlr = "SELECT id_recibos,id_recaudo FROM  tesoreciboscaja WHERE id_recibos='$_GET[idrecibo]'";
                        }
                    } else {
                        $sqlr = "SELECT id_recibos,id_recaudo FROM  tesosinreciboscaja ORDER BY id_recibos DESC";
                    }
                    $res = mysqli_query($linkbd, $sqlr);
                    $r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                    $_POST['ncomp'] = $r[0];
                    $_POST['idcomp'] = $r[0];
                    $_POST['idrecaudo'] = $r[1];
                    if ($_GET['idrecibo'] != "") {
                        $_POST['idcomp'] = $_GET['idrecibo'];
                        $_POST['ncomp'] = $_GET['idrecibo'];
                    }
                }
                $sqlr = "SELECT * FROM tesosinreciboscaja WHERE id_recibos=$_POST[idcomp]";
                $res = mysqli_query($linkbd, $sqlr);
                while ($r = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                    $_POST['tiporec'] = $r[10];
                    $_POST['idrecaudo'] = $r[4];
                    $_POST['ncomp'] = $r[0];
                    $_POST['modorec'] = $r[5];
                }
                switch ($_POST['tabgroup1']) {
                    case 1:
                        $check1 = 'checked';
                        break;
                    case 2:
                        $check2 = 'checked';
                        break;
                    case 3:
                        $check3 = 'checked';
                }
                ?>
                <input name="encontro" type="hidden" value="<?php echo $_POST['encontro'] ?>">
                <?php
                switch ($_POST['tiporec']) {
                    case 3:
                        $sqlr = "SELECT * FROM tesosinrecaudos WHERE tesosinrecaudos.id_recaudo=$_POST[idrecaudo] AND 3=$_POST[tiporec]";
                        $_POST['encontro'] = "";
                        $res = mysqli_query($linkbd, $sqlr);
                        while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                            $_POST['concepto'] = $row[6];
                            $_POST['valorecaudo'] = $row[5];
                            $_POST['totalc'] = $row[5];
                            $_POST['tercero'] = $row[4];
                            $_POST['ntercero'] = buscatercero($row[4]);
                            $_POST['encontro'] = 1;
                            $_POST['medio_pago'] = $row[10] == 2 ? 'SSF' : 'CSF';
                        }
                        $sqlr = "SELECT * FROM tesosinreciboscaja WHERE id_recibos=$_POST[idcomp] ";
                        $res = mysqli_query($linkbd, $sqlr);
                        $row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                        $_POST['fecha'] = $row[2];
                        $_POST['estadoc'] = $row[9];
                        if ($row[9] == 'N') {
                            $_POST['estado'] = "ANULADO";
                            $_POST['estadoc'] = '0';
                        } else {
                            $_POST['estadoc'] = '1';
                            $_POST['estado'] = "ACTIVO";
                        }

                        $_POST['modorec'] = $row[5];
                        $_POST['banco'] = $row[7];
                        preg_match("/([0-9]{4})\-([0-9]{2})\-([0-9]{2})/", $_POST['fecha'], $fecha);
                        $_POST['fecha'] = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
                        $vigusu = $fecha[1];
                        break;
                }

                ?>
                <table class="inicio">
                    <tr>
                        <td class="titulos" colspan="6">Interfaz Ingresos Internos CCPET </td>
                        <td style="width:7%;" class="cerrar"><a href="ccpet-principal.php">Cerrar</a></td>
                    </tr>
                    <tr>
                        <td class="saludo1" style="width:2.5cm;">No Recibo:</td>
                        <td style="width:10%;">
                            <a href="#" onClick="atrasc()"><img src="imagenes/back.png" alt="anterior" align="absmiddle"></a>
                            <input name="cuentacaja" type="hidden" value="<?php echo $_POST['cuentacaja'] ?>">
                            <input name="idcomp" type="text" style="width:50%;" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " onBlur="validar2()">
                            <input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
                            <a href="#" onClick="adelante()"><img src="imagenes/next.png" alt="siguiente" align="absmiddle"></a>
                            <input type="hidden" value="a" name="atras"><input type="hidden" value="s" name="siguiente">
                            <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
                        </td>
                        <td class="saludo1" style="width:2.5cm;">Fecha:</td>
                        <td style="width:10%;">
                            <input name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
                        </td>
                        <td class="saludo1" style="width:2.5cm;">Vigencia:</td>
                        <td style="width:38%;">
                            <input type="text" id="vigencia" name="vigencia" size="8" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
                            <input type="text" name="estado" value="<?php echo $_POST['estado'] ?>" readonly>
                            <input type="hidden" name="estadoc" value="<?php echo $_POST['estadoc'] ?>" readonly>
                            <input type="hidden" name="medio_pago" value="<?php echo $_POST['medio_pago'] ?>" readonly>
                        </td>
                        <td></td>
                    </tr>
                    <tr>
                        <td class="saludo1" style="width:2.5cm;"> Recaudo:</td>
                        <td style="width:10%;">
                            <select name="tiporec" id="tiporec" onKeyUp="return tabular(event,this)" onChange="validar()">
                                <?php
                                switch ($_POST['tiporec']) {
                                    case "3":
                                        echo "<option value='3' SELECTED>Ingresos internos</option>";
                                        break;
                                }
                                ?>
                            </select>
                        </td>
                        <td class="saludo1">No Liquid:</td>
                        <td>
                            <input type="text" id="idrecaudo" name="idrecaudo" value="<?php echo $_POST['idrecaudo'] ?>" size="30" onKeyUp="return tabular(event,this)" onChange="validar()" readonly>
                        </td>
                        <td class="saludo1">Recaudado en:</td>
                        <td style="width:38%;">
                            <select name="modorec" id="modorec" onKeyUp="return tabular(event,this)" onChange="validar()" style="width:16%;">
                                <?php
                                if ($_POST['modorec'] == 'banco') {
                                    echo "<option value='banco' SELECTED>Banco</option>";
                                } else {
                                    echo "<option value='caja' SELECTED>Caja</option>";
                                }
                                ?>
                            </select>
                            <?php
                            if ($_POST['modorec'] == 'banco') {
                            ?>
                                <select id="banco" name="banco" onChange="validar()" onKeyUp="return tabular(event,this)" style="width:83%;">
                                    <?php
                                    $sqlr = "SELECT tesobancosctas.estado,tesobancosctas.cuenta,tesobancosctas.ncuentaban,tesobancosctas.tipo,terceros.razonsocial,tesobancosctas.tercero FROM tesobancosctas,terceros WHERE tesobancosctas.tercero=terceros.cedulanit AND tesobancosctas.estado='S' ";
                                    $res = mysqli_query($linkbd, $sqlr);
                                    while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                                        echo "<option value=$row[1] ";
                                        if ($row[1] == $_POST['banco']) {
                                            echo "<option value='$row[1]' SELECTED>$row[2] - Cuenta $row[3] - $row[4]</option>";
                                            $_POST['nbanco'] = $row[4];
                                            $_POST['ter'] = $row[5];
                                            $_POST['cb'] = $row[2];
                                        }
                                    }
                                    ?>
                                </select>
                                <input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
                                <input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
                                <input type="hidden" id="nbanco" name="nbanco" value="<?php echo $_POST['nbanco'] ?>" size="40" readonly>
                            <?php
                            }
                            ?>
                        </td>

                    </tr>
                    <tr>
                        <td class="saludo1" style="width:2.5cm;">Concepto:</td>
                        <td colspan="5">
                            <input name="concepto" style="width:100%;" type="text" value="<?php echo $_POST['concepto'] ?>" onKeyUp="return tabular(event,this)" readonly>
                        </td>
                    </tr>
                    <tr>
                        <td class="saludo1" style="width:2.5cm;">Valor:</td>
                        <td>
                            <input type="text" id="valorecaudo" name="valorecaudo" value="<?php echo number_format((float) ($_POST['valorecaudo'] ?? 0), 2, ',', '.') ?>" style="width:100%; text-align:right;" onKeyUp="return tabular(event,this)" readonly>
                        </td>
                        <td class="saludo1">Documento: </td>
                        <td>
                            <input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
                        </td>
                        <td class="saludo1">Contribuyente:</td>
                        <td>
                            <input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" readonly>
                            <input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>"><input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
                        </td>
                    </tr>
                </table>
                <input type="hidden" value="1" name="oculto">
                <input type="hidden" value="<?php echo $_POST['trec'] ?>" name="trec">
                <input type="hidden" value="0" name="agregadet">
                <div class="subpantallac7">
                    <?php
                    if ($_POST['encontro'] == '1') {
                        switch ($_POST['tiporec']) {
                            case 3: ///*****************otros recaudos *******************
                                $_POST['trec'] = 'OTROS RECAUDOS';
                                $sqlr = "SELECT * FROM tesosinrecaudos_det WHERE tesosinrecaudos_det.id_recaudo=$_POST[idrecaudo] AND 3=$_POST[tiporec]";
                                $_POST['dcoding'] = [];
                                $_POST['dncoding'] = [];
                                $_POST['dvalores'] = [];
                                $_POST['dnSeccion'] = [];
                                $_POST['dSeccion'] = [];
                                $_POST['dCuentaPres'] = [];
                                $res = mysqli_query($linkbd, $sqlr);
                                while ($row = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null) {
                                    $_POST['dcoding'][] = $row[2];
                                    $sqlr2 = "SELECT nombre FROM tesoingresos WHERE codigo='" . $row[2] . "'";
                                    $res2 = mysqli_query($linkbd, $sqlr2);
                                    $row2 = $res2 instanceof \mysqli_result ? mysqli_fetch_row($res2) : null;
                                    $_POST['dncoding'][] = $row2[0];
                                    $_POST['dvalores'][] = $row[3];
                                    $_POST['dCuentaPres'][] = $row[8];
                                    $_POST['dSeccion'][] = $row[7];
                                    $_POST['dnSeccion'][] = buscarNombreSeccion($row[7]);
                                    $_POST['dFuente'][] = $row[6];
                                }
                                break;
                        }
                    }
                    ?>
                    <table class="inicio">
                        <tr>
                            <td colspan="4" class="titulos">Detalle Ingresos Internos</td>
                        </tr>
                        <tr>
                            <td class="titulos2">Codigo</td>
                            <td class="titulos2">Ingreso</td>
                            <td class="titulos2">Sección Presupuestal</td>
                            <td class="titulos2">Valor</td>
                        </tr>
                        <?php
                        $_POST['totalc'] = 0;
                        $iter = 'saludo1a';
                        $iter2 = 'saludo2';
                        for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                            echo "<tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor; this.style.backgroundColor='#a4f4cf';\" onMouseOut=\"this.style.backgroundColor=anterior\">
                                    <td style='width:10%'>
                                        <input name='dcoding[]' value='" . $_POST['dcoding'][$x] . "' type='hidden'>" . $_POST['dcoding'][$x] . "
                                    </td>
                                    <td>
                                        <input name='dncoding[]' value='" . $_POST['dncoding'][$x] . "' type='hidden'>" . $_POST['dncoding'][$x] . "
                                    </td>
                                    <td style = 'width:30%'>
                                        " . $_POST['dSeccion'][$x] . " - " . $_POST['dnSeccion'][$x] . "
                                        <input name='dSeccion[]' value='" . $_POST['dSeccion'][$x] . "' type='hidden'>
                                        <input name='dnSeccion[]' value='" . $_POST['dnSeccion'][$x] . "' type='hidden'>
                                        <input name='dCuentaPres[]' value='" . $_POST['dCuentaPres'][$x] . "' type='hidden'>
                                        <input name='dFuente[]' value='" . $_POST['dFuente'][$x] . "' type='hidden'>
                                    </td>
                                    <td style='width:20%' align='right'>
                                        <input name='dvalores[]' value='" . $_POST['dvalores'][$x] . "' type='hidden'>$ " . number_format((float) ($_POST['dvalores'][$x] ?? 0), 2, ',', '.') . "
                                    </td>
                                </tr>";
                            $_POST['totalc'] = \App\LegacyNumber::of($_POST['totalc']) + \App\LegacyNumber::of($_POST['dvalores'][$x]);
                            $_POST['totalcf'] = number_format((float) ($_POST['totalc'] ?? 0), 2);
                            $aux = $iter;
                            $iter = $iter2;
                            $iter2 = $aux;
                        }
                        $resultado = convertir($_POST['totalc']);
                        $_POST['letras'] = $resultado . " PESOS M/CTE";
                        echo "<tr class='$iter'>
                                <td></td>
                                <td align='right'>Total</td>
                                <td align='right'>
                                    <input name='totalcf' type='hidden' value='$_POST[totalcf]'>
                                    <input name='totalc' type='hidden' value='$_POST[totalc]'>
                                    $ " . number_format((float) ($_POST['totalc'] ?? 0), 2, ',', '.') . "
                                </td>
                            </tr>
                            <tr class='titulos2'>
                                <td>Son:</td>
                                <td colspan='5'>
                                    <input name='letras' type='hidden' value='$_POST[letras]' size='90'>
                                    " . $_POST['letras'] . "
                                </td>
                            </tr>";
                        ?>
                    </table>
                </div>
                <?php
                if ($_POST['oculto'] == '2') {
                    switch ($_POST['tiporec']) {
                        case 3: //**************INGRESOS INTERNOS

                            $sqlr = "DELETE FROM pptosinrecibocajappto WHERE idrecibo=$_POST[idcomp]";
                            mysqli_query($linkbd, $sqlr);
                            $consec = $_POST['idcomp'];
                            $idcomp = $consec;
                            echo "<table class='inicio'><tr><td class='saludo1'><center>Se ha reflejado a presupuesto el Ingreso Propio con Exito <img src='imagenes/confirm.png'><script></script></center></td></tr></table>";

                            for ($x = 0; $x < count((array) $_POST['dcoding']); $x++) {
                                //***** BUSQUEDA INGRESO ********
                                $sqlri = "SELECT * FROM tesoingresos_det WHERE codigo='" . $_POST['dcoding'][$x] . "' AND estado='S' AND seccion = '" . $_POST['dSeccion'][$x] . "' AND cuentapres = '" . $_POST['dCuentaPres'][$x] . "' AND vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det WHERE codigo='" . $_POST['dcoding'][$x] . "' AND seccion = '" . $_POST['dSeccion'][$x] . "' AND estado='S') AND cuentapres != ''";
                                $resi = mysqli_query($linkbd, $sqlri);
                                $rowi = $resi instanceof \mysqli_result ? mysqli_fetch_row($resi) : null;
                                /* while($rowi=mysqli_fetch_row($resi))
                                    { */
                                if ($rowi[6] != "") {
                                    $porce = $rowi[5];
                                    $valor = round(\App\LegacyNumber::of($_POST['dvalores'][$x]) * ($porce / 100), 2);

                                    if ($valor > 0) {
                                        $sqlrFuente = "SELECT fuente FROM tesoingresos_fuentes WHERE codigo = '" . $_POST['dcoding'][$x] . "' AND estado = 'S'";
                                        $respFuente = mysqli_query($linkbd, $sqlrFuente);
                                        $rowFuente = $respFuente instanceof \mysqli_result ? mysqli_fetch_row($respFuente) : null;
                                        $fuente = $rowFuente[0] == '' ? $_POST['dFuente'][$x] : $rowFuente[0];
                                        $sqlr = "INSERT INTO pptosinrecibocajappto (cuenta, idrecibo, valor, vigencia, fuente, productoservicio, seccion_presupuestal, medio_pago, vigencia_gasto) VALUES('$rowi[6]', $_POST[idcomp], $valor, '$_POST[vigencia]', '$rowFuente[0]', '$rowi[7]', '" . $_POST['dSeccion'][$x] . "', '" . $_POST['medio_pago'] . "', '1')";
                                        mysqli_query($linkbd, $sqlr);
                                    }
                                }
                                /* } */
                            }
                            break;
                    } //*****fin del switch
                } //**fin del oculto 
                ?>
            </form>
        </td>
    </tr>
    </div>
    </div>
</body>

</html>