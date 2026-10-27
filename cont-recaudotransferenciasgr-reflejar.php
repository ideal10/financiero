<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "conversor.php";
require "validaciones.inc";
require 'Helpers/HelperVarios.php';
require 'Librerias/core/Helpers.php';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

session_start();
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />

    <script>
        //************* ver reporte ************
        //***************************************
        function verep(idfac) {
            document.form1.oculto.value = idfac;
            document.form1.submit();
        }

        //************* genera reporte ************
        //***************************************
        function genrep(idfac) {
            document.form2.oculto.value = idfac;
            document.form2.submit();
        }

        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        //aqui inicia el codigo incrustado

        function adelante() {
            var maximo = document.form2.maximo.value;
            //alert(maximo);
            var actual = document.form2.idcomp.value;
            if (parseFloat(maximo) > parseFloat(actual)) {
                var idcta = parseFloat(document.form2.idcomp.value) + 1;
                location.href = "cont-recaudotransferenciasgr-reflejar.php?idrecaudo=" + idcta;
            }
        }

        function atrasc() {
            var actual = document.form2.idcomp.value;
            if (0 < parseFloat(actual)) {
                var idcta = document.form2.idcomp.value - 1;
                location.href = "cont-recaudotransferenciasgr-reflejar.php?idrecaudo=" + idcta;
            }
        }

        function iratras() {
            location.href = "<?=URL?>/contabilidad/herramientas/reflejar/menu";
        }

        //aqui termina el codigo incrustado

        function validar() {
            document.form2.submit();
        }

        function buscater(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bt.value = '1';
                document.form2.submit();
            }
        }

        function agregardetalle() {
            if (document.form2.codingreso.value != "" && document.form2.valor.value > 0) {
                document.form2.agregadet.value = 1;
                //document.form2.chacuerdo.value=2;
                document.form2.submit();
            } else {
                alert("Falta informacion para poder Agregar");
            }
        }

        function eliminar(variable) {
            if (confirm("Esta Seguro de Eliminar")) {
                document.form2.elimina.value = variable;
                //eli=document.getElementById(elimina);
                vvend = document.getElementById('elimina');
                //eli.value=elimina;
                vvend.value = variable;
                document.form2.submit();
            }
        }

        //************* genera reporte ************
        //***************************************
        function guardar() {
            ingresos2 = document.getElementsByName('dcoding[]');
            if (document.form2.fecha.value != '' && ingresos2.length > 0) {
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

        function pdf() {
            document.form2.action = "teso-pdfrecaudostrans.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function buscater(e) {
            if (document.form2.tercero.value != "") {
                document.form2.bt.value = '1';
                document.form2.submit();
            }
        }

        function buscaing(e) {
            if (document.form2.codingreso.value != "") {
                document.form2.bin.value = '1';
                document.form2.submit();
            }
        }

        function despliegamodal2(_valor) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                document.getElementById('ventana2').src = "ingresos-ventana.php?ti=I&modulo=4";
            }
        }
    </script>
        <script src="css/programas.js"></script>
        <script src="css/calendario.js"></script>
        <link href="css/css2.css" rel="stylesheet" type="text/css" />
        <link href="css/css3.css" rel="stylesheet" type="text/css" />
        <link href="css/tabs.css" rel="stylesheet" type="text/css" />
<style>
    /* 1. Reducimos un poco la altura para que la tabla de abajo no quede tan lejos */
    .tabsmeci {
        height: 320px !important; /* Antes era 420px */
        position: relative !important;
    }

    /* 2. El contenido de las pestañas */
    .tabsmeci .content {
        bottom: 0 !important;
        right: 0 !important;
        
        /* Ajustamos el top para que la tabla quede más cerca de los botones */
        top: 32px !important; /* Antes era 40px */
        
        overflow-y: auto !important; 
        overflow-x: hidden !important; 
        padding-top: 0px !important; /* Quitamos este padding para que no se separe */
    }

    /* 3. Aseguramos que las pestañas siempre estén al frente */
    .tabsmeci label {
        z-index: 100 !important;
        position: relative !important;
    }
    
    /* 4. Un ajuste para que el label de la pestaña activa se vea bien */
    .tabsmeci .tab {
        margin: 0 !important;
    }
</style>
</head>

<body>

    <span id="todastablas2"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("cont");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("cont"); ?></tr>
    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" disabled class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Reflejar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M400-280h160v-80H400v80Zm0-160h280v-80H400v80ZM280-600h400v-80H280v80Zm200 120ZM265-80q-79 0-134.5-55.5T75-270q0-57 29.5-102t77.5-68H80v-80h240v240h-80v-97q-37 8-61 38t-24 69q0 46 32.5 78t77.5 32v80Zm135-40v-80h360v-560H200v160h-80v-160q0-33 23.5-56.5T200-840h560q33 0 56.5 23.5T840-760v560q0 33-23.5 56.5T760-120H400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='<?=URL?>/contabilidad/herramientas/reflejar/menu'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
    <tr>
        <td colspan="3" class="tablaprin" align="center">
            <?php
            $vigusu = vigencia_usuarios($_SESSION['cedulausu']);
            $vigencia = $vigusu;
            $_POST['vigencia'] = $vigencia;
            //*********** 11050501	CAJA PRINCIPAL esta es la cuenta que va a credito en todas las consignacones
            if (!$_POST['oculto']) {
                $_POST['tabgroup1'] = 1;
                $check1 = "checked";
                $fec = date("d/m/Y");
                $_POST['vigencia'] = $vigencia;
                $sqlr = "SELECT * FROM cuentacaja WHERE estado='S' AND vigencia=" . $vigusu;
                $res = mysqli_query($linkbd, $sqlr);
                while ($row = mysqli_fetch_row($res)) {
                    $_POST['cuentacaja'] = $row[1];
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
                if ($_GET['idrecaudo'] == '' && $_POST['idcomp'] == '') {
                    $sqlr = "SELECT * FROM tesorecaudotransferenciasgr WHERE 1 ORDER BY id_recaudo DESC";
                    $res = mysqli_query($linkbd, $sqlr);
                    $row = mysqli_fetch_row($res);
                    $_POST['idcomp'] = $row[0];
                }
                if (!$_POST['oculto']) {
                    if ($_POST['idcomp'] != '') {
                        $sqlr = "SELECT DISTINCT * FROM tesorecaudotransferenciasgr, tesorecaudotransferenciasgr_det WHERE	  tesorecaudotransferenciasgr.id_recaudo={$_POST['idcomp']} AND tesorecaudotransferenciasgr.ID_recaudo=tesorecaudotransferenciasgr_det.ID_recaudo AND tesorecaudotransferenciasgr_det.id_recaudo={$_POST['idcomp']} AND tesorecaudotransferenciasgr.tipo_mov='101'";
                        $_POST['idcomp'] = $_POST['idcomp'];
                    } else {
                        $sqlr = "SELECT DISTINCT * FROM tesorecaudotransferenciasgr, tesorecaudotransferenciasgr_det WHERE tesorecaudotransferenciasgr.id_recaudo={$_GET['idrecaudo']}  AND tesorecaudotransferenciasgr.ID_recaudo=tesorecaudotransferenciasgr_det.ID_recaudo and tesorecaudotransferenciasgr_det.id_recaudo={$_GET['idrecaudo']} and tesorecaudotransferenciasgr.tipo_mov='101'";
                        $_POST['idcomp'] = $_GET['idrecaudo'];
                    }
                    $res = mysqli_query($linkbd, $sqlr);
                    $cont = 0;

                    $total = 0;
                    while ($row = mysqli_fetch_row($res)) {
                        $_POST['tipomovimiento'] = $row[11];
                        $p1 = substr($row[1], 0, 4);
                        $p2 = substr($row[1], 5, 2);
                        $p3 = substr($row[1], 8, 2);
                        $_POST['fecha'] = $p3 . "/" . $p2 . "/" . $p1;
                        //echo "hola".$_POST[fecha];
                        $_POST['cc'] = $row[8];
                        $_POST['liquidacion'] = $row[1];
                        $_POST['dcoding'][$cont] = $row[15];
                        $_POST['banco'] = $row[3];
                        $_POST['dnbanco'] = buscatercero($row[4]);
                        $sqlNomCod = "SELECT nombre FROM tesomediodepago WHERE id = '$row[15]' AND estado = 'S'";
                        $resNomCod = mysqli_query($linkbd, $sqlNomCod);
                        $rowNomCod = mysqli_fetch_row($resNomCod);
                        $_POST['dncoding'][$cont] = $rowNomCod[0];
                        $_POST['tercero'] = $row[7];
                        $_POST['ntercero'] = buscatercero($row[7]);
                        $_POST['concepto'] = $row[5];
                        $_POST['tiporet'] = $row[12];
                        $total = $total + $row[16];
                        $_POST['totalc'] = $total;
                        $_POST['dvalores'][$cont] = $row[16];
                        $_POST['estadoc'] = $row[10];
                        $cont = $cont + 1;
                    }
                    if ($_POST['idcomp'] != '') {
                        $sqlr = "SELECT DISTINCT * FROM tesorecaudotransferenciasgr, tesorecaudotransferenciasgr_det ,tesobancosctas WHERE tesobancosctas.ncuentaban= tesorecaudotransferenciasgr.ncuentaban AND tesorecaudotransferenciasgr.id_recaudo={$_POST['idcomp']} AND tesorecaudotransferenciasgr.ID_recaudo=tesorecaudotransferenciasgr_det.ID_recaudo AND tesorecaudotransferenciasgr_det.id_recaudo={$_POST['idcomp']}";
                        $_POST['idcomp'] = $_POST['idcomp'];
                    } else {
                        $sqlr = "SELECT DISTINCT * FROM tesorecaudotransferenciasgr, tesorecaudotransferenciasgr_det ,tesobancosctas WHERE tesobancosctas.ncuentaban= tesorecaudotransferenciasgr.ncuentaban AND tesorecaudotransferenciasgr.id_recaudo={$_GET['idrecaudo']}  AND tesorecaudotransferenciasgr.ID_recaudo=tesorecaudotransferenciasgr_det.ID_recaudo AND tesorecaudotransferenciasgr_det.id_recaudo={$_GET['idrecaudo']}";
                        $_POST['idcomp'] = $_GET['idrecaudo'];
                    }
                    $res = mysqli_query($linkbd, $sqlr);
                    //$cont=0;
                    //echo $sqlr;
                    //$_POST[idcomp]=$_GET[idrecaudo];
                    //$total=0;
                    while ($row = mysqli_fetch_row($res)) {
                        /*$p1=substr($row[2],0,4);
                            $p2=substr($row[2],5,2);
                            $p3=substr($row[2],8,2);
                            $_POST[fecha]=$p3."/".$p2."/".$p1;
                            $_POST[cc]=$row[8];
                            $_POST[dcoding][$cont]=$row[13];*/
                        $_POST['banco'] = $row[19];
                        $_POST['dnbanco'] = buscatercero($row[4]);
                        /*$_POST[dncoding][$cont]=buscaingreso($row[13]);
                            $_POST[tercero]=$row[7];
                            $_POST[ntercero]=buscatercero($row[7]);
                            $_POST[concepto]=$row[6];
                            $total=$total+$row[15];
                            $_POST[totalc]=$total;
                            $_POST[dvalores][$cont]=$row[14];
                            $cont=$cont+1;		*/
                    }
                }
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
            <form name="form2" method="post" action="">
                <?php
                $sql = "SELECT id_recaudo FROM `tesorecaudotransferenciasgr` where 1 order by id_recaudo desc";
                $res = mysqli_query($linkbd, $sql);
                $row = mysqli_fetch_row($res);
                $_POST['maximo'] = $row[0];
                //echo $_POST[maximo];
                //***** busca tercero
                if ($_POST['bt'] == '1') {
                    $nresul = buscatercero($_POST['tercero']);
                    if ($nresul != '') {
                        $_POST['ntercero'] = $nresul;
                    } else {
                        $_POST['ntercero'] = "";
                    }
                }
                //******** busca ingreso *****
                //***** busca tercero
                if ($_POST['bin'] == '1') {
                    $nresul = buscaingreso($_POST['codingreso']);
                    if ($nresul != '') {
                        $_POST['ningreso'] = $nresul;
                    } else {
                        $_POST['ningreso'] = "";
                    }
                }
                ?>
                <div id="contenedor-pestanas-seguro" style="position: relative; width: 100%; display: block; clear: both;">
                    <div class="tabsmeci" style="min-height:26% !important;">
                        <div class="tab">
                            <input type="radio" id="tab-1" name="tabgroup1" value="1" <?php echo $check1; ?>>
                            <label for="tab-1">Recaudo Transferencia</label>
                            <div class="content" style="overflow: visible !important;">
                                <table class="inicio" align="center">
                                    <tr>
                                        <td class="titulos" colspan="10"> Recaudos Transferencias SGR</td>
                                        <td class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;" class="saludo1">No Recaudo:</td>
                                        <td style="width:10%;">
                                            <a href="#" onClick="atrasc()">
                                                <img src="imagenes/back.png" alt="anterior" align="absmiddle">
                                            </a>
                                            <input name="idcomp" id="idcomp" type="text" value="<?php echo $_POST['idcomp'] ?>" style="width:65%;" onKeyUp="return tabular(event,this) " readonly>
                                            <input name="ncomp" type="hidden" value="<?php echo $_POST['ncomp'] ?>">
                                            <a href="#" onClick="adelante()">
                                                <img src="imagenes/next.png" alt="siguiente" align="absmiddle">
                                            </a>
                                            <input type="hidden" value="a" name="atras">
                                            <input type="hidden" value="s" name="siguiente">
                                            <input type="hidden" value="<?php echo $_POST['tipomovimiento'] ?>" name="tipomovimiento">
                                            <input type="hidden" value="<?php echo $_POST['maximo'] ?>" name="maximo">
                                        </td>

                                        <td style="width:7%;" class="saludo1">Fecha:</td>
                                        <td style="width:10%;">
                                            <input name="fecha" type="text" id="fc_1198971545" title="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" style="width:80%;" onKeyUp="return tabular(event,this) " onKeyDown="mascara(this,'/',patron,true)" readonly>
                                        </td>
                                        <td class="saludo1">Vigencia:</td>
                                        <td>
                                            <input type="text" id="vigencia" name="vigencia" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" value="<?php echo $_POST['vigencia'] ?>" onClick="document.getElementById('tipocta').focus();document.getElementById('tipocta').select();" readonly>
                                        </td>
                                        <td style="width:10%;">
                                            <input name="estadoc" type="hidden" value="<?php echo $_POST['estadoc'] ?>">
                                            <?php

                                                $estadoc = $_POST['estadoc'] ?? '';

                                                $estados = [
                                                    'S' => ['ACTIVO', 'width:80%; background-color:#0CD02A; color:white; text-align:center;'],
                                                    'N' => ['ANULADO', 'width:80%; background-color:#FF0000; color:white; text-align:center;'],
                                                    'P' => ['PAGO', 'width:80%; background-color:#0404B4; color:white; text-align:center;'],
                                                    'R' => ['REVERSADO', 'width:80%; background-color:#FF0000; color:white; text-align:center;'],
                                                ];

                                                [$valuees, $stylest] = $estados[$estadoc] ?? ['', ''];

                                                $valueesSeguro = htmlspecialchars($valuees, ENT_QUOTES, 'UTF-8');
                                                echo "<span style='display:inline-block; $stylest'>$valueesSeguro</span>";
                                            ?>
                                        </td>
                                        <td class="saludo1" style="width:8%;">Destino:</td>
                                        <td style="width:20%;">
                                            <select name="tiporet" id="tiporet">
                                                <?php
                                                    $tiposMov = [
                                                        'N' => 'Nacional',
                                                        'D' => 'Departamental',
                                                        'M' => 'Municipal',
                                                    ];

                                                    $tipomovActual = $_POST['tiporet'] ?? '';
                                                    $textoTipomov   = $tiposMov[$tipomovActual] ?? null;

                                                    if ($textoTipomov !== null) {
                                                        $valorSeguro  = htmlspecialchars($tipomovActual, ENT_QUOTES, 'UTF-8');
                                                        $textoSeguro  = htmlspecialchars($textoTipomov,   ENT_QUOTES, 'UTF-8');
                                                        echo "<option value='$valorSeguro' selected>$textoSeguro</option>";
                                                    }
                                                ?>
                                            </select>
                                        </td>
                                    </tr>
                                    <tr>
                                        <td class="saludo1">Recaudado:</td>
                                        <td colspan="3">
                                            <select id="banco" name="banco" style="width:100%;" onChange="validar()" onKeyUp="return tabular(event,this)">
                                                <?php
                                                $sqlr = "SELECT tesobancosctas.estado, tesobancosctas.cuenta, tesobancosctas.ncuentaban, tesobancosctas.tipo, terceros.razonsocial, tesobancosctas.tercero from tesobancosctas,terceros where tesobancosctas.tercero=terceros.cedulanit and tesobancosctas.estado='S' order by tesobancosctas.cuenta";
                                                $res = mysqli_query($linkbd, $sqlr);
                                                while ($row = mysqli_fetch_row($res)) {
                                                    $i = $row[1];
                                                    $ncb = buscacuenta($row[1]);
                                                    if ($i == $_POST['banco']) {
                                                        $_POST['nbanco'] = $row[4];
                                                        $_POST['ter'] = $row[5];
                                                        $_POST['cb'] = $row[2];
                                                        $_POST['cuentaDescripcion'] =  $row[1] . "-" . substr($ncb, 0, 70) . " - Cuenta " . $row[3];
                                                        echo "<option value='$row[1]' SELECTED>{$_POST['cuentaDescripcion']}</option>";
                                                    }
                                                }
                                                ?>
                                            </select>
                                            <input name="cb" type="hidden" value="<?php echo $_POST['cb'] ?>">
                                            <input type="hidden" id="ter" name="ter" value="<?php echo $_POST['ter'] ?>">
                                            <input type="hidden" id="cuentaDescripcion" name="cuentaDescripcion" value="<?php echo $_POST['cuentaDescripcion'] ?>">
                                        </td>
                                        <td colspan="2">
                                            <input type="text" id="nbanco" name="nbanco" style="width:100%;" value="<?php echo $_POST['nbanco'] ?>" readonly>
                                        </td>
                                        <td style="width:7%;" class="saludo1">Centro Costo:</td>
                                        <td colspan='2'>
                                            <select name="cc" onChange="validar()" onKeyUp="return tabular(event,this)">
                                                <?php
                                                    $sqlr = "select *from centrocosto where estado='S'";
                                                    $res = mysqli_query($linkbd, $sqlr);
                                                    while ($row = mysqli_fetch_row($res)) {
                                                        $i = $row[0];

                                                        if ($i == $_POST['cc']) {
                                                            $_POST['ccNombre'] = "$row[0] - $row[1]";
                                                            echo "<option value='$row[0]' SELECTED>{$_POST['ccNombre']}</option>";
                                                        }
                                                    }
                                                ?>
                                            </select>
                                            <input type="hidden" id="ccNombre" name="ccNombre" value="<?php echo $_POST['ccNombre'] ?>">
                                        </td>
                                    </tr>
                                    <tr>
                                        <td style="width:10%;" class="saludo1">Concepto Recaudo:</td>
                                        <td colspan="3">
                                            <input name="concepto" type="text" value="<?php echo $_POST['concepto'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)">
                                        </td>

                                        <td style="width:7%;" class="saludo1">NIT: </td>
                                        <td style="width:5%;">
                                            <input name="tercero" type="text" value="<?php echo $_POST['tercero'] ?>" style="width:100%;" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" readonly>
                                        </td>
                                        <td class="saludo1">Contribuyente:</td>
                                        <td colspan='2'>
                                            <input type="text" id="ntercero" name="ntercero" value="<?php echo $_POST['ntercero'] ?>" onKeyUp="return tabular(event,this) " style="width:100%;" readonly>
                                            <input type="hidden" value="0" name="bt">
                                            <input type="hidden" id="cb" name="cb" value="<?php echo $_POST['cb'] ?>">
                                            <input type="hidden" id="ct" name="ct" value="<?php echo $_POST['ct'] ?>">
                                            <input type="hidden" value="1" name="oculto">
                                        </td>
                                    </tr>
                                    <tr>

                                    </tr>
                                </table>
                            </div>
                        </div>
                        <div class="tab">
                            <input type="radio" id="tab-2" name="tabgroup1" value="2" <?php echo $check2; ?>>
                            <label for="tab-2">Retencion ingresos propios</label>
                            <div class="content" style="overflow: visible !important;">
                                <table class="inicio" style="overflow:scroll">
                                    <tr>
                                        <td class="titulos" colspan="3">Detalle Comprobantes</td>
                                    </tr>
                                    <tr>
                                        <td class="titulos2">Retencion</td>
                                        <td class="titulos2">Nombre Retencion</td>
                                        <td class="titulos2">Valor</td>
                                    </tr>
                                    <input type="hidden" id="totaldes" name="totaldes" value="<?php echo $_POST['totaldes'] ?>" readonly>

                                    <?php
                                    $_POST['tiporet'] = "N";
                                    $totaldes = 0;

                                    $sqlr = "SELECT * FROM tesorecaudotransferenciaretencionsgr WHERE id_recaudo={$_POST['idcomp']}";
                                    $resd = mysqli_query($linkbd, $sqlr);
                                    $iter = 'saludo1a';
                                    $iter2 = 'saludo2';
                                    $cr = 0;

                                    while ($rowd = mysqli_fetch_row($resd)) {
                                        $_POST['tiporet'] = "M";
                                        $nresult = buscaretencion($rowd[2]);

                                        $_POST['ddescuentos'][$cr] = $rowd[2];
                                        $_POST['ddesvalores'][$cr] = $rowd[3];
                                        $_POST['dndescuentos'][$cr] = $nresult;

                                        echo "
                                            <input type='hidden' name='dndescuentos[]' value='{$_POST['dndescuentos'][$cr]}'>
                                            <input type='hidden' name='ddescuentos[]' value='{$_POST['ddescuentos'][$cr]}' >
                                            <input type='hidden' name='ddesvalores[]' value='{$_POST['ddesvalores'][$cr]}'>
                                            <tr class=$iter>
                                                <td>$rowd[2]</td>
                                                <td >$nresult</td>
                                                <td >" . number_format($rowd[3], 2) . "</td>
                                            </tr>";

                                        $var1 = $rowd[3];
                                        $var1 = $var1;
                                        $cuentavar1 = $cuentavar1 + $var1;
                                        $_POST['varto'] = number_format($cuentavar1, 2, ".", ",");
                                        $cr++;
                                    }
                                    echo "<tr >
                                            <td ></td>
                                            <td>Total:</td>
                                            <td >
                                                <input name='varto' id='varto' value='$_POST[varto]' size='10' readonly>
                                            </td>
                                            </tr>";
                                    ?>
                                    <input type='hidden' name='contrete' value="<?php echo $_POST['contrete'] ?>" />
                                    <input type='hidden' name='tiporet' value="<?php echo $_POST['tiporet'] ?>" />
                                </table>
                            </div>
                        </div>
                        <div class="tab">
                            <input type="radio" id="tab-3" name="tabgroup1" value="3" <?php echo $check3; ?>>
                            <label for="tab-3">Afectacion Presupuestal</label>
                            <div class="content" style="overflow: visible !important;">
                                <table class="inicio" style="overflow:scroll">
                                    <tr>
                                        <td class="titulos" colspan="4">Detalle Comprobantes</td>
                                    </tr>
                                    <tr>
                                        <td class="titulos2" style="width:15%">Cuenta</td>
                                        <td class="titulos2">Nombre Cuenta</td>
                                        <td class="titulos2" style="width:15%">Valor</td>
                                        <td class="titulos2" style="width:30%"></td>
                                    </tr>
                                    <input type="hidden" id="totaldes" name="totaldes" value="<?php echo $_POST['totaldes'] ?>" readonly>
                                    <?php
                                    $totaldes = 0;
                                    /*  $_POST['dcuenta'] = array();
                                    $_POST['ncuenta'] = array();
                                    $_POST['rvalor'] = array(); */
                                    $sqlr = "select *from pptoingtranpptosgr where idrecibo=$_POST[idcomp] and vigencia='" . $_POST['vigencia'] . "' and cuenta!=''";
                                    //echo $sqlr;
                                    $resd = mysqli_query($linkbd, $sqlr);

                                    $iter = 'saludo1a';
                                    $iter2 = 'saludo2';
                                    $cr = 0;
                                    $iter = 'saludo1a';
                                    $iter2 = 'saludo2';
                                    $var2 = 0;
                                    while ($rowd = mysqli_fetch_row($resd)) {
                                        $nresult = buscacuentapres($rowd[1], $rowd[4]);
                                        echo "
                                            <input type='hidden' name='dcuenta[]' value='$rowd[1]'/>
                                            <input type='hidden' name='ncuenta[]' value='$nresult'/>
                                            <input type='text' name='rvalor[]' value='$rowd[3]'/>
                                            <tr class=$iter>
                                                <td class='icoop'>$rowd[1]</td>
                                                <td class='icoop'>$nresult</td>
                                                <td class='icoop' style='text-align:right;'>" . number_format($rowd[3], 2) . "</td>
                                                <td></td>
                                            </tr>";

                                        $var2 = $rowd[3];
                                        $var2 = $var2;
                                        $cuentavar2 = $cuentavar2 + $var2;
                                        $_POST['vartot'] = number_format($cuentavar2, 2, ".", ",");
                                        $aux = $iter;
                                        $iter = $iter2;
                                        $iter2 = $aux;
                                    }
                                    echo "
                                            <input type='hidden' name='vartot' id='vartot' value='$_POST[vartot]'/>
                                            <tr >
                                                <td ></td>
                                                <td style='text-align:left;'>Total:</td>
                                                <td class='icoop' style='text-align:right;'>$_POST[vartot]</td>
                                            </tr>";

                                    ?>
                                    <input type='hidden' name='contrete' value="<?php echo $_POST['contrete'] ?>" />
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php
                //***** busca tercero
                if ($_POST['bt'] == '1') {
                    $nresul = buscatercero($_POST['tercero']);
                    if ($nresul != '') {
                        $_POST['ntercero'] = $nresul;
                ?>
                        <script>
                            document.getElementById('codingreso').focus();
                            document.getElementById('codingreso').select();
                        </script>
                    <?php
                    } else {
                        $_POST['ntercero'] = "";
                    ?>
                        <script>
                            alert("Tercero Incorrecto o no Existe")
                            document.form2.tercero.focus();
                        </script>
                    <?php
                    }
                }
                //*** ingreso
                if ($_POST['bin'] == '1') {
                    $nresul = buscaingreso($_POST['codingreso']);
                    if ($nresul != '') {
                        $_POST['ningreso'] = $nresul;
                    ?>
                        <script>
                            document.getElementById('valor').focus();
                            document.getElementById('valor').select();
                        </script>
                    <?php
                    } else {
                        $_POST['codingreso'] = "";
                    ?>
                        <script>
                            alert("Codigo Ingresos Incorrecto");
                            document.form2.codingreso.focus();
                        </script>
                <?php
                    }
                }
                ?>
                <div class="subpantalla" style="height:40%">
                    <table class="inicio">
                        <tr>
                            <td colspan="4" class="titulos">Detalle Recaudos Transferencia SGR</td>
                        </tr>
                        <tr>
                            <td class="titulos2">Codigo</td>
                            <td class="titulos2">Ingreso</td>
                            <td class="titulos2">Valor</td>
                        </tr>
                        <?php
                        $iter = 'saludo1a';
                        $iter2 = 'saludo2';
                        $_POST['totalc'] = 0;
                        for ($x = 0; $x < count($_POST['dcoding']); $x++) {
                            echo "<tr class='$iter'>
                                    <td>{$_POST['dcoding'][$x]}</td>
                                    <td>" . $_POST['dncoding'][$x] . "</td>
                                    <td>" . $_POST['dvalores'][$x] . "</td>
                                </tr>";
                            echo "<tr>
                                    <td>
                                        <input name='dcoding[]' value='{$_POST['dcoding'][$x]}' type='hidden' style='width:100%;' >
                                    </td >
                                    <td>
                                        <input name='dncoding[]' value='{$_POST['dncoding'][$x]}' type='hidden'  style='width:100%;'>
                                    </td>
                                    <td>
                                        <input name='dvalores[]' value='{$_POST['dvalores'][$x]}' type='hidden'  style='width:100%;'>
                                    </td>
                                </tr>";
                            $_POST['totalc'] = $_POST['totalc'] + $_POST['dvalores'][$x];
                            $_POST['totalcf'] = number_format($_POST['totalc'], 2);
                            $aux = $iter;
                            $iter = $iter2;
                            $iter2 = $aux;
                        }
                        $resultado = convertir($_POST['totalc']);
                        $_POST['letras'] = $resultado . " Pesos";
                        echo "<tr class='$iter'>
                                <td style='width:5%;'>
                                </td>
                                <td style='width:80%;' class='saludo2'>Total</td>
                                <td style='width:15%;' class='saludo1'>
                                    <input name='totalcf' type='text' value='$_POST[totalcf]' readonly>
                                    <input name='totalc' type='hidden' value='$_POST[totalc]'>
                                </td>
                            </tr>
                            <tr>
                                <td style='width:5%;' class='saludo1'>Son:</td>
                                <td style='width:80%;'>
                                    <input name='letras' type='text' value='$_POST[letras]' style='width:100%;' >
                                </td>
                            </tr>";
                        ?>
                    </table>
                </div>
                <?php
                if ($_POST['oculto'] == '2') {
                    if ($_POST['tipomovimiento'] == '101') {
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
                        $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                        //*********************CREACION DEL COMPROBANTE CONTABLE ***************************
                        $sqlr = "DELETE from comprobante_cab where numerotipo='$_POST[idcomp]' and tipo_comp='46'";
                        mysqli_query($linkbd, $sqlr);
                        $consec = $_POST['idcomp'];
                        if ($_POST['estadoc'] == 'S') {
                            $esta = 1;
                        } else {
                            $esta = 0;
                        }
                        //***cabecera comprobante
                        $sqlr = "INSERT into comprobante_cab (numerotipo,tipo_comp,fecha,concepto,total,total_debito,total_credito,diferencia,estado) values ($consec,46,'$fechaf','" . strtoupper($_POST['concepto']) . "',0,$_POST[totalc],$_POST[totalc],0,'$esta')";
                        mysqli_query($linkbd, $sqlr);
                        $idcomp = mysqli_insert_id($linkbd);
                        $sqlr = "DELETE from comprobante_det where id_comp=46 and numerotipo=$_POST[idcomp]";
                        mysqli_query($linkbd, $sqlr);

                        for ($x = 0; $x < count($_POST['dcoding']); $x++) {
                            $selectCuenta = "SELECT cuentacontable FROM tesomediodepago WHERE id = '" . $_POST['dcoding'][$x] . "' AND estado = 'S' LIMIT 1";
                            $resCuenta = mysqli_query($linkbd, $selectCuenta);
                            $rowCuenta = mysqli_fetch_row($resCuenta);
                            $valorcred = $_POST['dvalores'][$x];
                            $valordeb = 0;
                            $sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('46 $consec','" . $rowCuenta[0] . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','Recaudo Transferencia" . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
                            mysqli_query($linkbd, $sqlr);
                            $valordeb = $_POST['dvalores'][$x];
                            $valorcred = 0;
                            $sqlr = "insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('46 $consec','" . $_POST['banco'] . "','" . $_POST['tercero'] . "','" . $_POST['cc'] . "','Recaudo Transferencia" . strtoupper($_POST['dncoding'][$x]) . "',''," . $valordeb . "," . $valorcred . ",'1','" . $_POST['vigencia'] . "')";
                            mysqli_query($linkbd, $sqlr);

                            //***** BUSQUEDA INGRESO ********
                            /* $sqlri="Select * from tesoingresos_det where codigo='".$_POST['dcoding'][$x]."'  and vigencia=(SELECT MAX(vigencia) FROM tesoingresos_det where codigo='".$_POST['dcoding'][$x]."')";
                                $resi=mysqli_query($linkbd, $sqlri);
                                while($rowi=mysqli_fetch_row($resi))
                                {
                                    //**** busqueda concepto contable*****
                                    $sq="select fechainicial from conceptoscontables_det where codigo='".$rowi[2]."' and modulo='4' and tipo='C' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                    $re=mysqli_query($linkbd, $sq);
                                    while($ro=mysqli_fetch_assoc($re))
                                    {
                                        $_POST['fechacausa']=$ro["fechainicial"];
                                    }
                                    $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=".$rowi[2]." and tipo='C' and fechainicial='".$_POST['fechacausa']."'";
                                    $resc=mysqli_query($linkbd, $sqlrc);
                                    while($rowc=mysqli_fetch_row($resc))
                                    {
                                        $porce=$rowi[5];
                                        if($_POST['cc']==$rowc[5])
                                        {
                                            if($rowc[6]=='S')
                                            {
                                                $valorcred=$_POST['dvalores'][$x];
                                                $valordeb=0;
                                                $sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('46 $consec','".$rowc[4]."','".$_POST['tercero']."','".$_POST['cc']."','Recaudo Transferencia".strtoupper($_POST['dncoding'][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST['vigencia']."')";
                                                mysqli_query($linkbd, $sqlr);
                                                $valordeb=$_POST['dvalores'][$x];
                                                $valorcred=0;
                                                $sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('46 $consec','".$_POST['banco']."','".$_POST['tercero']."','".$_POST['cc']."','Recaudo Transferencia".strtoupper($_POST['dncoding'][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST['vigencia']."')";
                                                mysqli_query($linkbd, $sqlr);
                                            }
                                        }
                                    }

                                    if($_POST['tiporet']!='M')
                                    {
                                        $sqlSelectRetention = "SELECT TRD.conceptocausa, TRD.conceptosgr FROM tesoretenciones  AS TR, tesoretenciones_det AS TRD WHERE TR.destino='$_POST[tiporet]' AND TR.codigo=TRD.codigo AND TR.estado='S' AND TRD.conceptocausa!='-1' AND TRD.conceptocausa!='' AND TR.tipo='S' LIMIT 1";
                                        $resConsult = mysqli_query($linkbd, $sqlSelectRetention);
                                        $rowRetention = mysqli_fetch_row($resConsult);

                                        $sq="select fechainicial from conceptoscontables_det where codigo='".$rowRetention[0]."' and modulo='4' and tipo='RE' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                        $re=mysqli_query($linkbd, $sq);
                                        while($ro=mysqli_fetch_assoc($re))
                                        {
                                            $_POST['fechacausa']=$ro["fechainicial"];
                                        }
                                        $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=".$rowRetention[0]." and tipo='RE' and fechainicial='".$_POST['fechacausa']."'";
                                        $resc=mysqli_query($linkbd, $sqlrc);
                                        while($rowc=mysqli_fetch_row($resc))
                                        {
                                            if($rowc[6]=='S')
                                            {
                                                $valorcred=$_POST['dvalores'][$x];
                                                $valordeb=0;
                                                $sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('46 $consec','".$rowc[4]."','".$_POST['tercero']."','".$_POST['cc']."','Recaudo Transferencia".strtoupper($_POST['dncoding'][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST['vigencia']."')";
                                                mysqli_query($linkbd, $sqlr);
                                            }
                                        }

                                        $sq="select fechainicial from conceptoscontables_det where codigo='".$rowRetention[1]."' and modulo='4' and tipo='SR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                        $re=mysqli_query($linkbd, $sq);
                                        while($ro=mysqli_fetch_assoc($re))
                                        {
                                            $_POST['fechacausa']=$ro["fechainicial"];
                                        }
                                        $sqlrc="Select * from conceptoscontables_det where estado='S' and modulo='4' AND codigo=".$rowRetention[1]." and tipo='SR' and fechainicial='".$_POST['fechacausa']."'";
                                        $resc=mysqli_query($linkbd, $sqlrc);
                                        while($rowc=mysqli_fetch_row($resc))
                                        {
                                            if($rowc[4]!='')
                                            {
                                                $valorcred=0;
                                                $valordeb=$_POST['dvalores'][$x];
                                                $sqlr="insert into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle,cheque,valdebito,valcredito,estado,vigencia) values ('46 $consec','".$rowc[4]."','".$_POST['tercero']."','".$_POST['cc']."','Recaudo Transferencia".strtoupper($_POST['dncoding'][$x])."','',".$valordeb.",".$valorcred.",'1','".$_POST['vigencia']."')";
                                                mysqli_query($linkbd, $sqlr);
                                            }
                                        }
                                    } 
                                }*/
                        }
                        $sqlr = "DELETE FROM pptoingtranpptosgr WHERE idrecibo = '$consec' AND vigencia='$_POST[vigencia]'";
                        mysqli_query($linkbd, $sqlr);
                        for ($x = 0; $x < count($_POST['dndescuentos']); $x++) {
                            $dd = $_POST['ddescuentos'][$x];
                            $sqlr = "SELECT * from tesoretenciones_det,tesoretenciones where tesoretenciones_det.codigo=tesoretenciones.codigo and tesoretenciones.id='$dd'";
                            $resdes = mysqli_query($linkbd, $sqlr);
                            $valordes = 0;

                            while ($rowdes = mysqli_fetch_row($resdes)) {
                                /* if($rowdes[10]!='D' && $rowdes[10]!='N')
                                    { */
                                $nomDescuento = $_POST['dndescuentos'][$x];
                                $valordes = $_POST['ddesvalores'][$x];
                                $sq = "SELECT fechainicial FROM conceptoscontables_det WHERE codigo='$rowdes[3]' and modulo='$rowdes[5]' and tipo='RE' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                $re = mysqli_query($linkbd, $sq);
                                while ($ro = mysqli_fetch_assoc($re)) {
                                    $_POST['fechacausa'] = $ro["fechainicial"];
                                }
                                $sqlr = "SELECT * from conceptoscontables_det where codigo='$rowdes[3]' and modulo='$rowdes[5]' and cc='{$_POST['cc']}' and tipo='RE' and fechainicial='{$_POST['fechacausa']}'";
                                $rst = mysqli_query($linkbd, $sqlr);
                                $row1 = mysqli_fetch_assoc($rst);
                                //TERMINA BUSQUEDA CUENTA CONTABLE////////////////////////
                                if ($row1['cuenta'] != '' && $valordes > 0) {
                                    $sqlr = "INSERT into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito, valcredito, estado, vigencia) values ('46 $consec','{$row1['cuenta']}','{$_POST['tercero']}' ,'{$_POST['cc']}' , 'Descuento $nomDescuento ','',0,$valordes,'1' ,'{$_POST['vigencia']}')";
                                    mysqli_query($linkbd, $sqlr);
                                }

                                $sq = "SELECT fechainicial from conceptoscontables_det where codigo='$rowdes[9]' and modulo='$rowdes[5]' and tipo='SR' and fechainicial<'$fechaf' and cuenta!='' order by fechainicial asc";
                                $re = mysqli_query($linkbd, $sq);
                                while ($ro = mysqli_fetch_assoc($re)) {
                                    $_POST['fechacausa'] = $ro["fechainicial"];
                                }
                                $sqlr = "SELECT * from conceptoscontables_det where codigo='$rowdes[9]' and modulo='$rowdes[5]' and cc='{$_POST['cc']}' and tipo='SR' and fechainicial='{$_POST['fechacausa']}'";
                                $rst = mysqli_query($linkbd, $sqlr);
                                $row2 = mysqli_fetch_assoc($rst);
                                //TERMINA BUSQUEDA CUENTA CONTABLE////////////////////////
                                if ($row2['cuenta'] != '' && $valordes > 0) {
                                    $sqlr = "INSERT into comprobante_det (id_comp,cuenta,tercero,centrocosto,detalle, cheque,valdebito, valcredito, estado, vigencia) values ('46 $consec','{$row2['cuenta']}','{$_POST['tercero']}' ,'{$_POST['cc']}' , 'Descuento $nomDescuento','',$valordes,0,'1' ,'{$_POST['vigencia']}')";
                                    mysqli_query($linkbd, $sqlr);
                                }


                                $sqlr3 = "SELECT *FROM tesoretenciones_det_presu WHERE codigo='$rowdes[1]' ORDER BY vigencia DESC"; //echo $sqlr3;
                                $res3 = mysqli_query($linkbd, $sqlr3);
                                $row3 = mysqli_fetch_assoc($res3);

                                $sqlr = "INSERT into pptoingtranpptosgr (cuenta,idrecibo,valor,vigencia) values('{$row3['cuentapres']}',$consec,'{$_POST['ddesvalores'][$x]}','{$_POST['vigencia']}')";
                                mysqli_query($linkbd, $sqlr);
                                /* } */
                            }
                        }
                        //**** AUDITORIA**********************
                        $vigenciaRecaudo = $_POST['vigencia'];
                        $cuentaDescripcion = $_POST['cuentaDescripcion'];
                        $nombreBanco = $_POST['nbanco'];
                        $nombreCC = $_POST['ccNombre'];
                        $conceptoRecaudo = $_POST['concepto'];
                        $docuemntoRecaudo = $_POST['tercero'];
                        $nombreRecaudo =$_POST['ntercero'];

                        $cabecera = [
                            "Numero recaudo|$consec",
                            "Fecha|$fechaf",
                            "Vigencia|$vigenciaRecaudo",
                            "Estado|$valuees",
                            "Destino|$textoTipomov",
                            "Recaudado|$cuentaDescripcion",
                            "Banco|$nombreBanco",
                            "Centro de Costo|$nombreCC",
                            "Concepto|$conceptoRecaudo",
                            "Nit|$docuemntoRecaudo",
                            "Nombre|$nombreRecaudo"
                        ];

                        if (!empty($_POST['ddescuentos']) && is_array($_POST['ddescuentos'])) {

                            $totalRetenciones = number_format(array_sum($_POST['ddesvalores']), 2, ',', '.');
                            $cabecera[] = "Aplica retenciones|Si";
                            $cabecera[] = "Total retenciones|$$totalRetenciones";

                            foreach ($_POST['ddescuentos'] as $i => $codigoRetencion){
                                $nombreRetencion = $_POST['dndescuentos'][$i] ?: 'sin nombre';
                                $valoresRetencion = number_format($_POST['ddesvalores'][$i], 2, ',', '.');

                                $cabecera[] = "Retención $i|Cód: $codigoRetencion ($nombreRetencion) $$valoresRetencion";
                            }
                        }else{
                            $cabecera[] = "Aplica retenciones|No";
                            $cabecera[] = "Total retenciones|$0";
                        }

                        if (!empty($_POST['dcuenta']) && is_array($_POST['dcuenta'])) {

                            $totalPresupuesto = number_format(array_sum($_POST['rvalor']), 2, ',', '.');
                            $cabecera[] = "Aplica afectación presupuestal|Si";
                            $cabecera[] = "Total afectación presupuestal|$$totalPresupuesto";

                            foreach ($_POST['dcuenta'] as $i => $cuentaPresupuesto){
                                $nombrePresupuesto = $_POST['ncuenta'][$i] ?: 'sin nombre';
                                $valoresPresupuesto = $_POST['rvalor'][$i];
                                
                                $cabecera[] = "Afectación $i|Cuenta: $cuentaPresupuesto ($nombrePresupuesto) $$valoresPresupuesto";
                            }
                        }else{
                            $cabecera[] = "Aplica afectación presupuestal|No";
                            $cabecera[] = "Total afectación presupuestal|$0";
                        }

                        $infoDetalle = [];
                        foreach ($_POST['dcoding'] as $i => $codigoDetalle) {
                            $nombreDetalle = $_POST['dncoding'][$i];
                            $valoresDetalle = number_format($_POST['dvalores'][$i], 2, ',', '.');

                            $infoDetalle[] = "$codigoDetalle
                                |$nombreDetalle
                                |$valoresDetalle";
                        }

                        $info = [
                            "cabecera" => $cabecera,
                            "detalle" => [
                                "columnas" => ["Código","Ingreso","Valor"],
                                "contenido" => $infoDetalle,
                            ]
                        ];

                        HelperVarios::auditoria($consec, 'reflejar',"Reflejar recaudos transferencias SGR",$info);
                    } else {
                        $sqlr = "UPDATE comprobante_cab SET estado='0' WHERE numerotipo='{$_POST['idcomp']}' and tipo_comp='46'";
                        mysqli_query($linkbd, $sqlr);
                        $sqlr = "DELETE from comprobante_det where numerotipo='{$_POST['idcomp']}' and tipo_comp='46'";
                        mysqli_query($linkbd, $sqlr);
                    }

                    echo "<table  class='inicio'><tr><td class='saludo1'><center>Se ha reflejado el Recaudo con Exito <img src='imagenes/confirm.png'></center></td></tr></table>";
                }
                ?>
                <div id="bgventanamodal2">
                    <div id="ventanamodal2">
                        <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
                        </IFRAME>
                    </div>
                </div>
            </form>
        </td>
    </tr>
    </table>
</body>

</html>