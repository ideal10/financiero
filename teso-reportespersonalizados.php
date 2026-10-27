<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require "comun.inc";
require "funciones.inc";
require "validaciones.inc";

if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

date_default_timezone_set("America/Bogota");
?>

<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Tesorer&iacute;a</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script>
        $(window).load(function() {
            $('#cargando').hide();
        });

        function excell() {
            document.form2.action = "cont-reportepersonalizadosexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }

        function generar() {
            document.form2.bc.value = '1';
            document.form2.submit();
        }

        function despliegamodal2(_valor, v) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
                document.form2.submit();
            } else {
                if (v == 1) {
                    document.getElementById('ventana2').src = "registro-ventana02.php?vigencia=" + document.form2.vigencia.value;
                } else if (v == 2) {
                    document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=solicita";
                } else if (v == 3) {
                    document.getElementById('ventana2').src = "registro-ventana03.php?vigencia=" + document.form2.vigencia.value;
                }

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

        function funcionmensaje() {

        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = 2;
                    document.form2.submit();
                    document.form2.action = "pdfcdp.php";
                    break;
            }
        }
    </script>
</head>

<body>
    <div id="cargando" style=" position:absolute;left: 46%; bottom: 45%">
        <img src="imagenes/loading.gif" style=" width: 80px; height: 80px" />
    </div>
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>

    <span id="todastablas2"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("teso");
            </script>
            <?php cuadro_titulos(); ?>
        </tr>
        <tr>
            <?php menu_desplegable("teso"); ?>
        </tr>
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
            <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="excell()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('teso-principal.php','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
        </div>
    <form name="form2" method="post" action="">
        <?php
        $sqlReporte = "";
        $nombreReporte = "";
        ?>
        <table class='inicio' align='center'>
            <tr>
                <td colspan='8' class='titulos'>.: Reportes personalizados</td>
            </tr>
            <tr>
                <td class="saludo1" style="width:15%">Buscar Reporte personalizado:</td>
                <td>
                    <select name="report" onChange="document.form2.submit();" onKeyUp="return tabular(event,this)" style="width:100%;">
                        <option value="">Seleccione ...</option>
                        <?php
                        $sqlr = "SELECT * FROM meci_reportepersonalizado WHERE sist_cod='4' ORDER BY id_reporte";
                        $res = mysqli_query($linkbd, $sqlr);
                        while ($row = ($res ? mysqli_fetch_row($res) : null)) {
                            if ($row[0] == $_POST['report']) {
                                echo "<option value='$row[0]' SELECTED>$row[4]</option>";
                                $sqlReporte = $row[5];
                                $nombreReporte = $row[4];
                            } else {
                                echo "<option value='$row[0]'>$row[4]</option>";
                            }
                        }
                        ?>
                    </select>
                    <input type="hidden" value="0" name="bc">
                </td>
                <?php

                $findmeTer   = ':ptercero';
                $posTer = strpos($sqlReporte, $findmeTer);
                $findme   = ':pfechaini';
                $pos = strpos($sqlReporte, $findme);
                $findid   = ':pid';
                $posid = strpos($sqlReporte, $findid);
                if ($posTer == true) {
                ?>
                    <td class="saludo1">.: Tercero:</td>
                    <td>
                        <input type="text" name="tercero" id="tercero" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['tercero'] ?>" onClick="document.getElementById('tercero').focus();document.getElementById('tercero').select();" style="width:80%">&nbsp;<a onClick="despliegamodal2('visible',2);" title="Listado Terceros"><img src="imagenes/find02.png" style="width:20px;cursor:pointer;" /></a>
                        <input type="hidden" value="0" name="bt">
                    </td>
                    <td>
                        <input type="text" name="ntercero" id="ntercero" value="<?php echo $_POST['ntercero'] ?>" style="width:100%" readonly>
                    </td>
                    <?php
                    if ($pos == false) {
                    ?>
                        <td><em class="botonflecha" onClick="generar()">Genera tu reporte</em></td>
                    <?php
                    }
                } elseif ($posid == true) {
                    ?>
                    <td class="saludo1">.: Codigo:</td>
                    <td>
                        <input type="text" name="codigo" id="codigo" onKeyUp="return tabular(event,this)" onBlur="buscater(event)" value="<?php echo $_POST['codigo'] ?>" style="width:80%">
                    </td>
                    <?php
                    if ($pos == false && $posTer == false) {
                    ?>
                        <td><em class="botonflecha" onClick="generar()">Genera tu reporte</em></td>
                    <?php
                    }
                } elseif ($posTer == false && $pos == false) {
                    ?>
                    <td><em class="botonflecha" onClick="generar()">Genera tu reporte</em></td>
                <?php
                }
                ?>

            </tr>
            <tr>
                <?php
                if ($pos == true) {
                ?>
                    <td class="saludo1" style="width:3cm;">Fecha Inicial:</td>
                    <td style="width:15%;"><input name="fechai" type="text" id="fc_1198971545" title="YYYY-MM-DD" value="<?php echo $_POST['fechai']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fc_1198971545');" class="icobut" /></td>
                    <td class="saludo1" style="width:3cm;">Fecha Final:</td>
                    <td style="width:15%;"><input name="fechaf" type="text" id="fc_1198971546" title="YYYY-MM-DD" value="<?php echo $_POST['fechaf']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10">&nbsp;<img src="imagenes/calendario04.png" style="width:20px; cursor:pointer;" title="Calendario" onClick="displayCalendarFor('fc_1198971546');" class="icobut" /></td>
                    <td><em class="botonflecha" onClick="generar()">Genera tu reporte</em></td>
                <?php
                }
                ?>


            </tr>
        </table>
        <div class="subpantallac5" style="height:65%; width:99.6%; margin-top:0px; overflow-x:hidden" id="divdet">
            <table class='inicio' align='center'>
                <?php

                if ($_POST['bc'] == 1) {

                    if ($pos == true) {
                        if ($_POST['fechai'] == '' || $_POST['fechaf'] == '') {
                            echo "<script>despliegamodalm('visible','1','Falta seleccionar la fecha ');</script>";
                        } else {
                            $sqlReporte = str_replace(":pfechaini", "'" . $_POST['fechai'] . "'", $sqlReporte);
                            $sqlReporte = str_replace(":pfechafin", "'" . $_POST['fechaf'] . "'", $sqlReporte);
                        }
                    }

                    if ($posTer == true) {
                        if ($_POST['tercero'] == '') {
                            echo "<script>despliegamodalm('visible','1','Falta seleccionar el tercero ');</script>";
                        } else {
                            $sqlReporte = str_replace(":ptercero", "'" . $_POST['tercero'] . "'", $sqlReporte);
                        }
                    }
                    if ($posid == true) {
                        if ($_POST['codigo'] == '') {
                            echo "<script>despliegamodalm('visible','1','Falta seleccionar el codigo ');</script>";
                        } else {
                            $sqlReporte = str_replace(":pid", "'" . $_POST['codigo'] . "'", $sqlReporte);
                        }
                    }
                    $result = mysqli_query($linkbd, $sqlReporte);
                    echo $sqlReporte . "<br>";

                    $cantColum = mysqli_num_fields($result);
                ?>
                    <input type="hidden" name="cantColum1" id="cantColum1" value="<?php echo $cantColum ?> ">
                    <input type="hidden" name="nombreReporte" id="nombreReporte" value="<?php echo $nombreReporte ?> ">
                <?php

                    $i = 0;
                    echo "	<tr class='titulos'>";
                    $metadatos = mysqli_fetch_fields($result);
                    foreach ($metadatos as $val) {
                        echo "
                                        <td>" . $val->name . "</td>
                                        <input type='hidden' name='titulo_" . $i . "[]' id='titulo_" . $i . "[]' value='" . $val->name . "' />
                                    ";
                        $i++;
                    }
                    /* while ($i < $cantColum) 
                            {
                                $metadatos = mysqli_fetch_fields($result);
                                echo "
                                        <td>".$metadatos->name."</td>
                                        <input type='hidden' name='titulo_".$i."[]' id='titulo_".$i."[]' value='".$metadatos->name."' />
                                    ";

                                $i++;
                            } */
                    echo "<tr>";
                    $iter = 'saludo1b';
                    $iter2 = 'saludo2b';
                    $filas = 1;
                    while ($row = ($result ? mysqli_fetch_row($result) : null)) {
                        echo "<tr class='$iter' style='$stilo; $stado; cursor: hand' text-rendering: optimizeLegibility; ondblclick='direccionaCuentaGastos(this)'>";
                        $x = 0;
                        while ($x < $cantColum) {
                            echo "
                                            <td>" . $row[$x] . "</td>
                                            <input type='hidden' name='registro_" . $x . "[]' id='registro_" . $x . "[]' value='" . $row[$x] . "' />
                                        ";
                            $x++;
                        }
                        echo "</tr>";

                        $con += 1;
                        $aux = $iter;
                        $iter = $iter2;
                        $iter2 = $aux;
                        $filas++;
                    }
                }
                ?>
            </table>
        </div>
    </form>
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
            </IFRAME>
        </div>
    </div>
</body>

</html>