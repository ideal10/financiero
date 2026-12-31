<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
$linkbd = conectar_bd();
$linkbd_v7 = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
header("Content-Type: text/html;charset=iso-8859-1");
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>IDEAL 10 - Presupuesto</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>

    <script>
        function guardar() {
            if (document.form2.vigencia.value != '' && document.form2.fecha.value != '' && document.form2.solicita.value != '') {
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

        function validar(formulario) {
            var x = document.getElementById("tipomov").value;
            document.form2.movimiento.value = x;
            document.form2.action = "ccp-cdpver.php";
            document.form2.submit();
        }

        function pdf() {
            document.form2.action = "pdfccpetcdp.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function finaliza() {
            if (confirm("Confirme Guardando el Documento, al completar el Proceso")) {
                document.form2.fin.value = 1;
                document.form2.fin.checked = true;
            } else {
                document.form2.fin.value = 0;
            }
            document.form2.fin.checked = false;
        }

        function capturaTecla(e) {
            var tcl = (document.all) ? e.keyCode : e.which;
            if (tcl == 115) {
                alert(tcl);
                return tabular(e, elemento);
            }
        }

        function adelante() {
            if (parseFloat(document.form2.ncomp.value) < parseFloat(document.form2.maximo.value)) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = parseFloat(document.form2.ncomp.value) + 1;
                document.form2.idcomp.value = parseFloat(document.form2.idcomp.value) + 1;
                document.form2.action = "ccp-cdpver.php";
                document.form2.submit();
            }
        }

        function atrasc() {
            if (document.form2.ncomp.value > 1) {
                document.form2.oculto.value = 1;
                document.form2.ncomp.value = document.form2.ncomp.value - 1;
                document.form2.idcomp.value = document.form2.idcomp.value - 1;
                document.form2.action = "ccp-cdpver.php";
                document.form2.submit();
            }
        }

        function validar2() {
            document.form2.oculto.value = 1;
            document.form2.ncomp.value = document.form2.idcomp.value;
            document.form2.action = "ccp-cdpver.php";
            document.form2.submit();
        }

        function desplegarmodal(_valor, pos) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                document.getElementById('ventana2').src = "fuentesCuipo-ventana.php?pos=" + pos;
            }
        }

        function despliegamodal2(_valor, ventana, pos) {

            document.getElementById("bgventanamodal2").style.visibility = _valor;

            if (_valor == "hidden" && ventana == "") {
                document.getElementById('ventana2').src = "";
            } else if (ventana == 1) {
                document.getElementById('ventana2').src = "ccp-proyectos.php";
            } else if (ventana == 2) {
                document.getElementById('ventana2').src = "vigenciaGasto-ventana.php?pos=" + pos;
            } else if (ventana == 3) {
                document.getElementById('ventana2').src = "politicaP-ventana.php?pos=" + pos;
            }
        }
    </script>

    <?php titlepag(); ?>

</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'ccpet']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'ccpet']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onClick="location.href='ccp-cdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='ccp-buscacdp.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="<?php echo paginasnuevas("ccpet"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
            <button type="button" onClick="location.href='ccp-buscacdp.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>

    <?php
    $vigusu = vigencia_usuarios($_SESSION['cedulausu']);

    //***************PARTE PARA INSERTAR Y ACTUALIZAR LA INFORMACION
    $oculto = $_POST['oculto'];

    $codMovimiento = '201';
    if (isset($_POST['movimiento'])) {
        if (!empty($_POST['movimiento'])) {
            $codMovimiento = $_POST['movimiento'];
        }
    }
    if (!$_POST['oculto'] || $_POST['oculto'] == '1') {
        $_POST['vigencia'] = $vigusu;
        if ($_GET['is']) {
            $_POST['ncomp'] = $_GET['is'];
            $_POST['idcomp'] = $_GET['is'];
        }



        $sqlr = "SELECT consvigencia FROM  ccpetcdp WHERE vigencia = '$vigusu' AND tipo_mov='$codMovimiento' ORDER BY consvigencia DESC";
        $res = mysql_query($sqlr, $linkbd);
        $r = mysql_fetch_row($res);
        $_POST['maximo'] = $r[0];

        $_POST['solicita'] = "";
        $_POST['objeto'] = "";
        $_POST['estadoc'] = "";

        $sqlr = "SELECT DISTINCT * FROM ccpetcdp WHERE ccpetcdp.vigencia = '$vigusu' AND ccpetcdp.consvigencia = $_POST[ncomp] AND ccpetcdp.tipo_mov = '$codMovimiento' ";
        $res = mysql_query($sqlr, $linkbd);
        $_POST['agregadet'] = '';
        $cont = 0;
        while ($row = mysql_fetch_row($res)) {
            $_POST['vigencia'] = $row[1];
            $_POST['estado'] = $row[5];
            switch ($row[5]) {
                case 'S':
                    $_POST['estadoc'] = 'ACTIVO';
                    $color = " style='background-color:#0CD02A ;color:#fff'";
                    break;
                case 'C':
                    $_POST['estadoc'] = 'COMPLETO';
                    $color = " style='background-color:#4DD699 ; color:#fff'";
                    break;
                case 'N':
                    $_POST['estadoc'] = 'ANULADO';
                    $color = " style='background-color:#aa0000 ; color:#fff'";
                    break;
                case 'R':
                    $_POST['estadoc'] = 'REVERSADO';
                    $color = " style='background-color:#aa0000 ; color:#fff'";
                    break;
            }

            $p1 = substr($row[3], 0, 4);
            $p2 = substr($row[3], 5, 2);
            $p3 = substr($row[3], 8, 2);
            $_POST['fecha'] = $row[3];
            preg_match("#([0-9]{2,4})\\-([0-9]{1,2})\\-([0-9]{1,2})#m", $_POST['fecha'], $fecha);
            $_POST['fecha'] = $fecha[3] . "/" . $fecha[2] . "/" . $fecha[1];
            $_POST['solicita'] = $row[6];
            $_POST['objeto'] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $row[7]);
            $_POST['numero'] = $row[2];
        }

        $_POST['idproyecto'] = '';
        $_POST['codigoproy'] = '';
        $_POST['nproyecto'] = '';

        $sqlrProy_cdp = "SELECT id_proyecto FROM ccpetcdp_proyecto WHERE vigencia = '$_POST[vigencia]' AND consvigencia = '$_POST[ncomp]' AND estado != 'N'";
        $resProy_cdp = mysql_query($sqlrProy_cdp, $linkbd);
        $rowProy_cdp = mysql_fetch_row($resProy_cdp);

        $_POST['idproyecto'] = $rowProy_cdp[0];

        $sqlrProy = "SELECT codigo, nombre FROM ccpproyectospresupuesto WHERE id = '$_POST[idproyecto]'";
        $resProy = mysql_query($sqlrProy, $linkbd);
        $rowProy = mysql_fetch_row($resProy);

        $_POST['codigoproy'] = $rowProy[0];
        $_POST['nproyecto'] = $rowProy[1];

        $_POST['dcuentas']      = [];
        $_POST['dncuentas']     = [];
        $_POST['dgastos']       = [];
        $_POST['dServProduct']  = [];
        $_POST['dnServProduct'] = [];
        $_POST['dIndicador']    = [];
        $_POST['dnIndicador']   = [];
        $_POST['dfuentes']      = [];
        $_POST['dnfuentes']      = [];
        $_POST['codVigenciag']  = [];
        $_POST['nomVigenciag']  = [];
        $_POST['codPoliticap']  = [];
        $_POST['nomPoliticap']  = [];

        $sqlr = "SELECT DISTINCT * FROM ccpetcdp_detalle WHERE ccpetcdp_detalle.consvigencia = $_POST[ncomp] AND ccpetcdp_detalle.vigencia='" . $vigusu . "' AND ccpetcdp_detalle.tipo_mov = '$codMovimiento' ORDER BY CUENTA ";

        $res = mysql_query($sqlr, $linkbd);
        $_POST['agregadet'] = '';
        $cont = 0;



        while ($row = mysql_fetch_row($res)) {
            $_POST['dcuentas'][$cont] = $row[3];
            $_POST['dncuentas'][$cont] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", buscacuentaccpetgastos($row[3]));
            $_POST['dgastos'][$cont] = $row[6];
            $nproductoservicio = buscaservicioccpetgastos($row[4]);

            if ($nproductoservicio == '') {
                $nproductoservicio = buscaproductoccpetgastos($row[4]);
            }

            $sqlcodVigenciag = " SELECT nombre FROM ccpet_vigenciadelgasto WHERE codigo = '$row[14]'";
            $rescodVigenciag = mysql_query($sqlcodVigenciag, $linkbd);
            $rowcodVigenciag = mysql_fetch_row($rescodVigenciag);
            $_POST['nomVigenciag'][$cont] = $rowcodVigenciag[0];
            $_POST['codVigenciag'][$cont] = $row[14];

            $sqlcodPoliticap = " SELECT nombre FROM ccpet_politicapublica WHERE codigo = '$row[15]'";
            $rescodPoliticap = mysql_query($sqlcodPoliticap, $linkbd);
            $rowcodPoliticap = mysql_fetch_row($rescodPoliticap);
            $_POST['nomPoliticap'][$cont] = $rowcodPoliticap[0];
            $_POST['codPoliticap'][$cont] = $row[15];

            $sqlcodFuente = "SELECT nombre FROM ccpet_fuentes_cuipo WHERE codigo_fuente = '$row[5]' AND LENGTH(codigo_fuente) > 6";
            $rescodFuente = mysql_query($sqlcodFuente, $linkbd);
            $rowcodFuente = mysql_fetch_row($rescodFuente);
            $_POST['dnfuentes'][$cont] = $rowcodFuente[0];

            if ($_POST['dnfuentes'][$cont] == '') {
                $nombreFuente = buscafuenteccpet($row[5]);
                $_POST['dnfuentes'][$cont] = $nombreFuente;
            }

            $_POST['dfuentes'][$cont] = $row[5];

            $_POST['dIndicador'][$cont] = $row[11];
            $nIndicador = buscaindicadorccpet($row[11]);
            $_POST['dnIndicador'][$cont] = $nIndicador;

            $_POST['medioPago'][$cont] = $row[12];

            //$cdfuente=substr($nfuente,0,strpos($nfuente,"_"));buscafuenteccpet

            $_POST['dServProduct'][$cont] = $row[4];
            $_POST['dnServProduct'][$cont] = iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"] . "//TRANSLIT", $nproductoservicio);
            $cont = $cont + 1;
        }
    }

    ?>

    <form name="form2" method="post" action="">
        <table class="inicio" align="center" width="80%">
            <tr>
                <td class="titulos" colspan="8">.: Certificado Disponibilidad Presupuestal </td>
                <td class="cerrar" style='width:7%' onClick="location.href='ccp-principal.php'">Cerrar</td>
            </tr>
            <tr>
                <td style="width:9%;" class="saludo1">N&uacute;mero:</td>
                <input type="hidden" name="cuentacaja" value="<?php echo $_POST['cuentacaja'] ?>" />
                <input type="hidden" name="ncomp" value="<?php echo $_POST['ncomp'] ?>" />
                <input type="hidden" name="atras" value="a" />
                <input type="hidden" value="s" name="siguiente" />
                <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo" />
                <input name="numero" type="hidden" id="numero" value="<?php echo $_POST['numero'] ?>" readonly />
                <td style="width:15%;"><img src="imagenes/back.png" title="Anterior" onClick="atrasc()" class="icobut">&nbsp;<input type="text" name="idcomp" value="<?php echo $_POST['idcomp'] ?>" onKeyUp="return tabular(event,this) " style="width:50%;" onBlur="validar2()" />&nbsp;<img src="imagenes/next.png" title="Siguiente" onClick="adelante()" class="icobut" /></td>
                <td style="width:9%;" class="saludo1">Vigencia:</td>
                <td style="width:10%;"><input style="width:100%;" type="text" name="vigencia" value="<?php echo $_POST['vigencia'] ?>" readonly></td>
                <td class="saludo1" style="width:9%;">Fecha:</td>
                <td style="width:12%;"><input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:80%;" readonly>&nbsp;<img src="imagenes/calendario04.png" class="icobut" style="width:21px" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" /></a></td>
                <input type="hidden" name="chacuerdo" value="1">
                <td class="saludo1">Estado</td>
                <td>
                    <input name="estadoc" type="text" id="estadoc" value="<?php echo $_POST['estadoc'] ?>" <?php echo $color; ?> readonly>
                    <select name="tipomov" id="tipomov" onKeyUp="return tabular(event,this)" onChange="validar()" style="float:right">

                        <?php
                        $codMovimiento = '201';
                        if (isset($_POST['movimiento'])) {
                            if (!empty($_POST['movimiento'])) {
                                $codMovimiento = $_POST['movimiento'];
                            }
                        }
                        $sql = "SELECT tipo_mov FROM ccpetcdp where consvigencia=$_POST[ncomp] AND vigencia='$vigusu' ORDER BY tipo_mov";
                        $resultMov = mysql_query($sql, $linkbd);
                        $movimientos = [];
                        $movimientos["201"]["nombre"] = "201-Documento de Creacion";
                        $movimientos["201"]["estado"] = "";
                        $movimientos["401"]["nombre"] = "401-Reversion Total";
                        $movimientos["401"]["estado"] = "";
                        $movimientos["402"]["nombre"] = "402-Reversion Parcial";
                        $movimientos["402"]["estado"] = "";
                        while ($row = mysql_fetch_row($resultMov)) {
                            $mov = $movimientos[$row[0]]["nombre"];
                            $movimientos[$codMovimiento]["estado"] = "selected";
                            $state = $movimientos[$row[0]]["estado"];
                            echo "<option value='$row[0]' $state>$mov</option>";
                        }
                        $movimientos[$codMovimiento]["estado"] = "";
                        echo "<input type='hidden' id='movimiento' name='movimiento' value='$_POST[movimiento]' />";
                        ?>

                    </select>

                    <input name="estado" type="hidden" id="estado" value="<?php echo $_POST['estado'] ?>">
                </td>
            </tr>

            <tr>
                <td class="saludo1"><input type="hidden" value="1" name="oculto">Solicita:</td>
                <td colspan="3"><input name="solicita" type="text" id="solicita" onKeyUp="return tabular(event,this)" style="width:100%;" value="<?php echo $_POST['solicita'] ?>"></td>
                <td class="saludo1">Objeto:</td>
                <td colspan="3"><input name="objeto" style="width:100%;" type="text" id="objeto" onKeyUp="return tabular(event,this)" value="<?php echo htmlspecialchars($_POST['objeto']) ?>"></td>
            </tr>

            <tr>
                <td class="saludo1" style='width:8%;'>Proyecto:</td>
                <td colspan="1">
                    <input type='text' name='codigoproy' id='codigoproy' value="<?php echo $_POST['codigoproy'] ?>" style='width:70%;' readonly>
                    <input type='hidden' name='idproyecto' id='idproyecto' value="<?php echo $_POST['idproyecto'] ?>" style='width:70%;' readonly>
                    <a href='#' onClick="despliegamodal2('visible','1')"><img src='imagenes/find02.png' style='width:20px;cursor:pointer;' /></a>
                </td>
                <td colspan="6">
                    <input type='text' name='nproyecto' id='nproyecto' value="<?php echo $_POST['nproyecto'] ?>" style='width:100%;' readonly>
                </td>
            </tr>

        </table>

        <?php
        if (!$_POST['oculto']) {
            echo "<script>document.form2.fecha.focus();</script>";
        }
        //**** busca cuenta
        if ($_POST['bc'] != '') {
            $nresul = buscacuentaccpetgastos($_POST['cuenta']);
            if ($nresul != '') {
                $_POST['ncuenta'] = $nresul;
                echo "
                        <script>
                            document.getElementById('valor').focus();
                            document.getElementById('valor').select();
                        </script>";
            } else {
                $_POST['ncuenta'] = "";
                echo " <script>alert('Cuenta Incorrecta');document.form2.cuenta.focus();</script>";
            }
        }
        ?>
        <!-- TABLA CDP -->
        <div class="subpantalla" style="height:57%; width:99.6%; overflow-x:hidden;">
            <table class="inicio" width="99%">
                <tr>
                    <td class="titulos" colspan="9">Detalle CDP</td>
                </tr>
                <tr>
                    <td class="titulos2">
                        <center>Vigencia del Gasto</center>
                    </td>
                    <td class="titulos2">
                        <center>Cuenta</center>
                    </td>
                    <td class="titulos2">
                        <center>Nombre Cuenta </center>
                    </td>
                    <td class="titulos2">
                        <center>Fuente </center>
                    </td>
                    <td class="titulos2">
                        <center>Producto/Servicio </center>
                    </td>
                    <td class="titulos2">
                        <center>Indicador Producto</center>
                    </td>
                    <td class="titulos2">
                        <center>Pol&iacute;tica P&uacute;plica</center>
                    </td>
                    <td class="titulos2">
                        <center>Medio de Pago</center>
                    </td>
                    <td class="titulos2">
                        <center>Valor </center>
                    </td>
                </tr>

                <?php
                $iter1 = 'saludo1a';
                $iter2 = 'saludo2';
                for ($x = 0; $x < count((array) $_POST['dcuentas']); $x++) {
                    //$nfuente=buscafuenteppto($_POST[dcuentas][$x],$vigusu);
                    //$cdfuente=substr($nfuente,0,strpos($nfuente,"_"));
                    //$_POST[dcfuentes][]=$cdfuente;
                    //$_POST[dnServProduct][]=iconv($_SESSION["VERCARPHPINI"], $_SESSION["VERCARPHPFIN"]."//TRANSLIT",$nfuente);
                    echo "
                            <input type='hidden' name='codVigenciag[]' value='" . $_POST['codVigenciag'][$x] . "'/>
                            <input type='hidden' name='nomVigenciag[]' value='" . $_POST['nomVigenciag'][$x] . "'/>
                            <input type='hidden' name='dcuentas[]' value='" . $_POST['dcuentas'][$x] . "'/>
                            <input type='hidden' name='dncuentas[]' value='" . $_POST['dncuentas'][$x] . "'/>
                            <input type='hidden' name='dServProduct[]' value='" . $_POST['dServProduct'][$x] . "'/>
                            <input type='hidden' name='dnServProduct[]' value='" . $_POST['dnServProduct'][$x] . "'/>
                            <input type='hidden' name='dfuentes[]' value='" . $_POST['dfuentes'][$x] . "'/>
                            <input type='hidden' name='dnfuentes[]' value='" . $_POST['dnfuentes'][$x] . "'/>
							<input type='hidden' name='dIndicador[]' value='" . $_POST['dIndicador'][$x] . "'/>
							<input type='hidden' name='dnIndicador[]' value='" . $_POST['dnIndicador'][$x] . "'/>
							<input type='hidden' name='codPoliticap[]' value='" . $_POST['codPoliticap'][$x] . "'/>
                            <input type='hidden' name='nomPoliticap[]' value='" . $_POST['nomPoliticap'][$x] . "'/>
                            <input type='hidden' name='medioPago[]' value='" . $_POST['medioPago'][$x] . "'/>
                            <input type='hidden' name='dgastos[]' value='" . $_POST['dgastos'][$x] . "'/>

                            <tr class=$iter1>
                                <td style='width:10%; background-color:#F4D03F;' onDblClick='despliegamodal2(\"visible\",\"2\",$x)'> " . $_POST['codVigenciag'][$x] . " - " . $_POST['nomVigenciag'][$x] . " </td>
                                <td style='width:10%;'>" . $_POST['dcuentas'][$x] . "</td>
                                <td style='width:32%;'>" . $_POST['dncuentas'][$x] . "</td>
                                <td style='width:20%; background-color:#F4D03F;' onDblClick='desplegarmodal(\"visible\",$x)'> " . $_POST['dfuentes'][$x] . " - " . $_POST['dnfuentes'][$x] . "</td>
                                <td style='width:20%;'>" . $_POST['dServProduct'][$x] . " - " . $_POST['dnServProduct'][$x] . "</td>
								<td style='width:20%;'>" . $_POST['dIndicador'][$x] . " - " . $_POST['dnIndicador'][$x] . "</td>
                                <td style='width:20%; background-color:#F4D03F;' onDblClick='despliegamodal2(\"visible\",\"3\",$x)'> " . $_POST['codPoliticap'][$x] . " - " . $_POST['nomPoliticap'][$x] . " </td>
                                <td style='width:32%;'>" . $_POST['medioPago'][$x] . "</td>

                                <td style='width:20%;text-align:right;'>" . number_format((float) ($_POST['dgastos'][$x] ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]) . "</td>
                            </tr>";

                    $gas = $_POST['dgastos'][$x];
                    $aux = $iter1;
                    $iter1 = $iter2;
                    $iter2 = $aux;
                    $gas = $gas;
                    $cuentagas = $cuentagas + \App\LegacyNumber::of($gas);
                    $_POST['cuentagas2'] = $cuentagas;
                    $total = number_format((float) ($total ?? 0), 2, $_SESSION["spdecimal"], "");
                    $_POST['cuentagas'] = number_format((float) ($cuentagas ?? 0), 2, $_SESSION["spdecimal"], $_SESSION["spmillares"]);
                    $resultado = convertir($_POST['cuentagas2']);
                    $_POST['letras'] = $resultado . " Pesos";
                }

                echo "
                        <input type='hidden' name='cuentagas' id='cuentagas' value='$_POST[cuentagas]'/>
                        <input type='hidden' name='cuentagas2' id='cuentagas2' value='$_POST[cuentagas2]'/>
                        <input type='hidden' name='letras' id='letras' value='$_POST[letras]'/>
                        <tr class=$iter1>
                            <td colspan='8' style='text-align:right;'>Total:</td>
                            <td style='text-align:right;'>$_POST[cuentagas]</td>
                        </tr>
                        <tr>
                            <td class='saludo1'>Son:</td>
                            <td class='saludo1' colspan= '9'>$resultado</td>
                        </tr>";

                if ($_POST['oculto'] == '2') {
                    $linkbd = conectar_bd();
                    preg_match("#([0-9]{1,2})\\/([0-9]{1,2})\\/([0-9]{2,4})#m", $_POST['fecha'], $fecha);
                    $fechaf = "$fecha[3]-$fecha[2]-$fecha[1]";
                    //************** modificacion del presupuesto **************
                    $sqlr = "UPDATE ccpetcdp set objeto='$_POST[objeto]',solicita='$_POST[solicita]' where vigencia='$vigusu' and consvigencia='$_POST[idcomp]' AND tipo_mov='201'";
                    if (!mysql_query($sqlr, $linkbd)) {
                        echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
                        echo "Ocurri� el siguiente problema:<br>";
                        echo "<pre>";
                        echo "</pre></center></td></tr></table>";
                    } else {
                        echo "<table class='inicio'><tr><td class='saludo1'> Se ha almacenado el CDP con Exito <img src='imagenes\confirm.png'></center></tr></table>";
                        $sqlr = "UPDATE ccpet_comprobante_cab set concepto='$_POST[objeto]' where vigencia='$vigusu' and numerotipo='$_POST[idcomp]' and tipo_comp='6'";
                        mysql_query($sqlr, $linkbd);
                    }

                    //guardadoArray

                    for ($i = 0; $i < count((array) $_POST['codVigenciag']); $i++) {
                        $sqlr = "UPDATE ccpetcdp_detalle SET codigo_vigenciag = '" . $_POST['codVigenciag'][$i] . "', fuente = '" . $_POST['dfuentes'][$i] . "', codigo_politicap = '" . $_POST['codPoliticap'][$i] . "' WHERE  consvigencia = '" . $_POST['idcomp'] . "' AND vigencia = '" . $_POST['vigencia'] . "' AND cuenta = '" . $_POST['dcuentas'][$i] . "' AND productoservicio = '" . $_POST['dServProduct'][$i] . "' AND medio_pago = '" . $_POST['medioPago'][$i] . "' AND indicador_producto = '" . $_POST['dIndicador'][$i] . "'";

                        mysql_query($sqlr, $linkbd);
                    }

                    $sqlrRp = "SELECT consvigencia FROM ccpetrp WHERE vigencia = '$_POST[vigencia]' AND idcdp = '$_POST[idcomp]'";
                    $respRp = mysql_query($sqlrRp, $linkbd);
                    while ($rowRp = mysql_fetch_row($respRp)) {
                        for ($i = 0; $i < count((array) $_POST['codVigenciag']); $i++) {
                            $sqlr = "UPDATE ccpetrp_detalle SET codigo_vigenciag = '" . $_POST['codVigenciag'][$i] . "', fuente = '" . $_POST['dfuentes'][$i] . "', codigo_politicap = '" . $_POST['codPoliticap'][$i] . "' WHERE  consvigencia = '" . $rowRp[0] . "' AND vigencia = '" . $_POST['vigencia'] . "' AND cuenta = '" . $_POST['dcuentas'][$i] . "' AND productoservicio = '" . $_POST['dServProduct'][$i] . "' AND medio_pago = '" . $_POST['medioPago'][$i] . "' AND indicador_producto = '" . $_POST['dIndicador'][$i] . "'";
                            mysql_query($sqlr, $linkbd);
                        }

                        $sqlrCxp = "SELECT id_orden FROM tesoordenpago WHERE vigencia = '$_POST[vigencia]' AND id_rp = '$rowRp[0]'";
                        $respCxp = mysql_query($sqlrCxp, $linkbd);
                        while ($rowCxp = mysql_fetch_row($respCxp)) {
                            for ($i = 0; $i < count((array) $_POST['codVigenciag']); $i++) {
                                $sqlr = "UPDATE tesoordenpago_det SET codigo_vigenciag = '" . $_POST['codVigenciag'][$i] . "', fuente = '" . $_POST['dfuentes'][$i] . "', codigo_politicap = '" . $_POST['codPoliticap'][$i] . "' WHERE  id_orden = '" . $rowCxp[0] . "' AND vigencia = '" . $_POST['vigencia'] . "' AND cuentap = '" . $_POST['dcuentas'][$i] . "' AND productoservicio = '" . $_POST['dServProduct'][$i] . "' AND medio_pago = '" . $_POST['medioPago'][$i] . "' AND indicador_producto = '" . $_POST['dIndicador'][$i] . "'";
                                mysql_query($sqlr, $linkbd);
                            }
                        }
                    }

                    $sqlrD = "DELETE FROM ccpetcdp_proyecto WHERE vigencia = '$_POST[vigencia]' AND consvigencia = '$_POST[idcomp]'";
                    mysql_query($sqlrD, $linkbd);

                    if ($_POST['idproyecto']) {
                        $sqlr = "INSERT INTO ccpetcdp_proyecto(vigencia, consvigencia, id_proyecto, estado, tipo_mov) VALUES ('$_POST[vigencia]','$_POST[idcomp]','$_POST[idproyecto]','$_POST[estadoc]','$_POST[tipomov]')";
                        mysql_query($sqlr, $linkbd);
                    }
                } //*** if de control de guardado                
                ?>

            </table>
        </div>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>

        </div>
    </form>
    <?php

    ?>
    </div>
    </div>
</body>

<script>
    jQuery(function($) {
        var user = "<?php echo $_SESSION['cedulausu']; ?>";
        var bloque = '';
        $.post('peticionesjquery/seleccionavigencia.php', {
            usuario: user
        }, selectresponse);
        $('#cambioVigencia').change(function(event) {
            var valor = $('#cambioVigencia').val();
            var user = "<?php echo $_SESSION['cedulausu']; ?>";
            var confirma = confirm('�Realmente desea cambiar la vigencia?');
            if (confirma) {
                var anobloqueo = bloqueo.split("-");
                var ano = anobloqueo[0];
                if (valor < ano) {
                    if (confirm("Tenga en cuenta va a entrar a un periodo bloqueado. Desea continuar")) {
                        $.post('peticionesjquery/cambiovigencia.php', {
                            valor: valor,
                            usuario: user
                        }, updateresponse);
                    } else {
                        location.reload();
                    }
                } else {
                    $.post('peticionesjquery/cambiovigencia.php', {
                        valor: valor,
                        usuario: user
                    }, updateresponse);
                }
            } else {
                location.reload();
            }
        });

        function updateresponse(data) {
            json = eval(data);
            if (json[0].respuesta == '2') {
                alert("Vigencia modificada con exito");
            } else if (json[0].respuesta == '3') {
                lert("Error al modificar la vigencia");
            }
            location.reload();
        }

        function selectresponse(data) {
            json = eval(data);
            $('#cambioVigencia').val(json[0].vigencia);
            bloqueo = json[0].bloqueo;
        }
    });
</script>

</html>