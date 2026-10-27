<?php
ini_set('max_execution_time', 3600);
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");

?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-Type" content="text/html" charset="iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>:: IDEAL 10 - Tesoreria</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function guardar() {
            if (document.form2.periodo.value != '') {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.listar.value = 2;
                    document.form2.submit();
                }
            } else {
                alert('Seleccione un MES para realizar la Depreciaci�n');
            }
        }


        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        function buscacc(e) {
            if (document.form2.cc.value != "") {
                document.form2.bcc.value = '1';
                document.form2.submit();
            }
        }

        function validar() {
            document.form2.submit();
        }

        function buscaract() {
            //alert("Balance Descuadrado");
            document.form2.listar.value = 2;
            document.form2.submit();
        }

        function excell() {
            document.form2.action = "teso-reporteidentificadosexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>

    <?php titlepag(); ?>
</head>

<body>
    <table>
        <tr>
            <script>
                barra_imagenes("teso");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("teso"); ?></tr>
    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" onclick="location.href='teso-reporteidentificados.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='teso-reporteidentificados.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onClick='excell()' class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atr&aacute;s</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
    <form name="form2" method="post" action="">
        <div class="loading" id="divcarga"><span>Cargando...</span></div>
        <?php //**** busca cuenta
        if ($_POST['bc'] == '1') {
            $nresul = buscacuenta($_POST['cuenta']);
            if ($nresul != '') {
                $_POST['ncuenta'] = $nresul;
            } else {
                $_POST['ncuenta'] = "";
            }
        }
        //**** busca centro costo
        if ($_POST['bcc'] == '1') {
            $nresul = buscacentro($_POST['cc']);
            if ($nresul != '') {
                $_POST['ncc'] = $nresul;
            } else {
                $_POST['ncc'] = "";
            }
        }
        ?>
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="8">.: Reporte de identificados</td>
                <td class="cerrar" style="width:5%;"><a href="teso-principal.php">Cerrar</a></td>
            </tr>
            <tr>
                <td class="saludo1" style="width:10%;">Fecha Inicial:</td>
                <td style="width:10%;">
                    <input type="text" name="fecha1" value="<?php echo $_POST['fecha1'] ?>" maxlength="10" onchange="" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                </td>
                <td class="saludo1" style="width:10%;">Fecha Final:</td>
                <td style="width:10%;">
                    <input name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" onchange="" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971546" onKeyDown="mascara(this,'/',patron,true)" style="width:75%;" title="DD/MM/YYYY" />&nbsp;<a href="#" onClick="displayCalendarFor('fc_1198971546');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                </td>
                <td class="saludo1" style="width:5%;">.: Estado:</td>
                <td style="width:30%">
                    <select name="estado" id="estado" style="width: 100%">
                        <option value="">Seleccione ....</option>
                        <option value="I" <?php if ($_POST['estado'] == 'I') echo "SELECTED" ?>>Identificado</option>
                        <option value="S" <?php if ($_POST['estado'] == 'S') echo "SELECTED" ?>>Por identificar</option>
                    </select>
                </td>
                <input name="oculto" type="hidden" value="1">
                </td>
                <td style=" padding-bottom: 0em"><input type="hidden" name="listar" id="listar" value="<?php echo $_POST['listar'] ?>" /><em class="botonflecha" onClick="buscaract()">Buscar</em></td>
            </tr>
            <tr>

            </tr>
        </table>
        <div class="subpantalla" style="height:66.5%; width:99.6%;">
            <table class="inicio">
                <tr>
                    <td class="titulos" colspan="7">Listado de Identificados</td>
                </tr>
                <tr>
                    <td class="titulos2">No Comprobante</td>
                    <td class="titulos2">Concepto</td>
                    <td class="titulos2">Tercero</td>
                    <td class="titulos2">Cuenta bancaria</td>
                    <td class="titulos2">Fecha</td>
                    <td class="titulos2">Valor</td>
                    <td class="titulos2">Estado</td>
                </tr>
                <?php
                if ($_POST['listar'] == '2') {
                    $vigenciaRp = 0;
                    if ($_POST['fecha1'] != '') {
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha1'], $fech1);

                        $f1 = $fech1[3] . "-" . $fech1[2] . "-" . $fech1[1];
                        $vigenciaRp = $fech1[3];
                        if ($_POST['fecha2'] != '') {
                            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fech2);
                            $f2 = $fech2[3] . "-" . $fech2[2] . "-" . $fech2[1];
                            $criterio = " AND fecha between '$f1' AND '$f2'";
                        } else {
                            $criterio = " AND fecha >= '$f1'";
                        }
                    } else if ($_POST['fecha2'] != '') {
                        preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fech2);
                        $f2 = $fech2[3] . "-" . $fech2[2] . "-" . $fech2[1];
                        $vigenciaRp = $fech1[3];
                        $criterio = " AND fecha <= '$f2'";
                    } else {
                        $criterio = "";
                        $vigenciaRp = date('Y');
                    }

                    if ($_POST['estado'] != '') {
                        $criterio2 = " and estado='$_POST[estado]'";
                    }

                    $sqlr = "SELECT * FROM tesosinidentificar WHERE tipo_mov='201' $criterio $criterio2 ORDER BY id_recaudo DESC";
                    //echo $sqlr."<br>";
                    $row = view($sqlr);
                    $tama = count(is_array($row ?? null) ? $row : []);
                    $con = 0;
                    $co = "zebra1";
                    $co2 = 'zebra2';

                    while ($con < $tama) {
                        $estadoComp = "";
                        $estiloC = "";
                        if ($row[$con]['estado'] == 'S') {
                            $estadoComp = "POR IDENTIFICAR";
                            $estiloC = "background-color: #F85D3C;";
                        } else {
                            $sqlrIdentificado = "SELECT id FROM tesoidentificar WHERE idcomp = '" . $row[$con]['id_recaudo'] . "'";
                            $respIdentificado = mysqli_query($linkbd, $sqlrIdentificado);
                            $rowIdentificado = ($respIdentificado ? mysqli_fetch_row($respIdentificado) : null);

                            $estadoComp = "IDENTIFICADO: " . $rowIdentificado[0];
                            $estiloC = "background-color: #45F93D;";
                        }

                        $tercero = buscatercero($row[$con]['tercero']);
                        echo "<tr class='$co' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\" onMouseOut=\"this.style.backgroundColor=anterior\" >
                    <td style='width:7%; text-align:center;'>" . $row[$con]['id_recaudo'] . "</td>
                    <td>" . $row[$con]['concepto'] . "</td>
                    <td>" . $row[$con]['tercero'] . " - " . $tercero . "</td>
                    <td style='width:8%'>" . $row[$con]['ncuentaban'] . "</td>
                    <td style='width:8%'>" . $row[$con]['fecha'] . "</td>
                    <td style='width:10%'> $ " . number_format($row[$con]['valortotal'], 2) . "</td>
                    <td style='width:10%; $estiloC'>" . $estadoComp . "</td></tr>";
                        echo "
                        <input type='hidden' name='id_recaudo[]' id='id_recaudo[]' value='" . $row[$con]['id_recaudo'] . "'>
                        <input type='hidden' name='concepto[]' id='concepto[]' value='" . $row[$con]['concepto'] . "'>
                        <input type='hidden' name='tercero[]' id='tercero[]' value='" . $row[$con]['tercero'] . "'>
                        <input type='hidden' name='fecha[]' id='fecha[]' value='" . $row[$con]['fecha'] . "'>
                        <input type='hidden' name='ncuentaban[]' id='ncuentaban[]' value='" . $row[$con]['ncuentaban'] . "'>
                        <input type='hidden' name='valor[]' id='valor[]' value='" . $row[$con]['valortotal'] . "'>
                        <input type='hidden' name='estadoComp[]' id='estadoComp[]' value='" . $estadoComp . "'>
                        ";
                        $aux = $co;
                        $co = $co2;
                        $co2 = $aux;

                        $con += 1;
                    }
                }
                ?><script>
                    document.getElementById('divcarga').style.display = 'none';
                </script>
            </table>
        </div>

    </form>
</body>

</html>