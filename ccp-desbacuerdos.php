<?php
require "comun.inc";
require "funciones.inc";
require "conversor.php";

session_start();

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
header("Cache-control: private"); // Arregla IE 6
date_default_timezone_set("America/Bogota");
?>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Presupuesto</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/css3.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>

    <script>
        function verUltimaPos(idcta, filas) {
            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == ""))
                numpag = 0;
            if ((limreg == 0) || (limreg == ""))
                limreg = 10;
            numpag++;
            location.href = "presu-editaacuerdos.php?idacuerdo=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg;
        }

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

        //************* genera reporte ************
        //***************************************
        function guardar() {
            if (document.form2.documento.value != '') {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.submit();
                }
            } else {
                alert('Faltan datos para completar el registro');
            }
        }

        function validar(formulario) {
            document.form2.action = "presu-buscacdp.php";
            document.form2.submit();
        }

        function cleanForm() {
            document.form2.nombre1.value = "";
            document.form2.nombre2.value = "";
            document.form2.apellido1.value = "";
            document.form2.apellido2.value = "";
            document.form2.documento.value = "";
            document.form2.codver.value = "";
            document.form2.telefono.value = "";
            document.form2.direccion.value = "";
            document.form2.email.value = "";
            document.form2.web.value = "";
            document.form2.celular.value = "";
            document.form2.razonsocial.value = "";
        }

        function eliminar(idr, consec) {
            if (confirm("Esta Seguro de Eliminar el Acto Administrativo " + consec)) {
                document.getElementById('oculto').value = '2';
                document.form2.var1.value = idr;
                document.form2.submit();
            }
        }

        function habilitar(id_acuerdo, acuerdo) {
            if (confirm("¿Esta seguro de habilitar el acuerdo: " + acuerdo + "?")) {
                document.getElementById('hab').value = '1';
                document.form2.var1.value = id_acuerdo;
                document.form2.submit();
            }
        }
    </script>

    <?php
    $scrtop = $_GET['scrtop'];
    if ($scrtop == "") $scrtop = 0;
    echo "<script>
                window.onload=function(){
                    $('#divdet').scrollTop(" . $scrtop . ")
                }
            </script>";
    $gidcta = $_GET['idcta'];
    ?>
</head>

<body>

    <span id="todastablas2"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("ccpet");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("ccpet"); ?></tr>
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
            <button type="button" onClick="mypop=window.open('ccp-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
        </div>
    <?php
    if ($_GET['numpag'] != "") {
        $oculto = $_POST['oculto'];
        if ($oculto != 2) {
            $_POST['numres'] = $_GET['limreg'];
            $_POST['numpos'] = $_GET['limreg'] * ($_GET['numpag'] - 1);
            $_POST['nummul'] = $_GET['numpag'] - 1;
        }
    } else {
        if ($_POST['nummul'] == "") {
            $_POST['numres'] = 10;
            $_POST['numpos'] = 0;
            $_POST['nummul'] = 0;
        }
    }
    ?>
    <form name="form2" method="post" action="ccp-desbacuerdos.php">
        <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
        <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
        <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
        <input name="oculto" id="oculto" type="hidden" value="<?php echo $_POST['oculto'] ?>">
        <input name="var1" type="hidden" value="<?php echo $_POST['var1']; ?>"></td>
        <input type="hidden" name="hab" id="hab" value="<?php echo $_POST['hab']; ?>">
        <div class="subpantalla" style="height:64.5%; width:99.6%; overflow-x:hidden;" id="divdet">
            <?php
            $oculto = $_POST['oculto'];
            if ($_POST['oculto'] == 2) {
                $sqlr = "UPDATE pptoacuerdos SET estado='N' WHERE id_acuerdo='$_POST[var1]'";
                mysqli_query($linkbd, $sqlr);
            }

            if ($_POST['hab'] == 1) {
                $sqlr = "UPDATE pptoacuerdos SET estado='S' WHERE id_acuerdo='$_POST[var1]'";
                mysqli_query($linkbd, $sqlr);
            }

            $crit1 = " ";
            $crit2 = " ";
            $crit3 = " ";
            $crit4 = " ";
            $crit5 = " ";


            if ($_POST['vigencia'] != "")
                $crit1 = " and pptoacuerdos.vigencia ='$_POST[vigencia]' ";
            if ($_POST['numero'] != "")
                $crit2 = " and pptoacuerdos.consecutivo like '%$_POST[numero]%' ";

            if ($_POST['fechaini'] != "" and $_POST['fechafin'] != "") {
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechaini'], $fecha);
                $fechai = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fechafin'], $fecha);
                $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];
                $crit3 = " and pptoacuerdos.fecha between '$fechai' and '$fechaf'  ";
            }

            if ($_POST['objeto'] != "")
                $crit5 = " and pptoacuerdos.numero_acuerdo like '%" . $_POST['objeto'] . "%' ";


            $sqlr = "select *from pptoacuerdos where pptoacuerdos.estado!='A' " . $crit1 . $crit2 . $crit3 . $crit4 . $crit5 . " order by pptoacuerdos.fecha desc ";
            $resp = mysqli_query($linkbd, $sqlr);
            $ntr = mysqli_num_rows($resp);
            $_POST['numtop'] = $ntr;
            $nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);
            $cond2 = "";
            if ($_POST['numres'] != "-1") {
                $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
            }

            $sqlr = "select *from pptoacuerdos where pptoacuerdos.estado!='A' " . $crit1 . $crit2 . $crit3 . $crit4 . $crit5 . " order by pptoacuerdos.fecha desc, pptoacuerdos.consecutivo $cond2";
            $resp = mysqli_query($linkbd, $sqlr);
            $con = 1;
            $numcontrol = $_POST['nummul'] + 1;
            if ($nuncilumnas == $numcontrol) {
                $imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
                $imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
            } else {
                $imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
                $imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
            }
            if ($_POST['numpos'] == 0) {
                $imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
                $imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
            } else {
                $imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
                $imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
            }
            echo "<table class='inicio' align='center' width='80%'>
                <tr>
                    <td colspan='9' class='titulos'>.: Resultados Busqueda:</td>
                    <td class='submenu'>
                        <select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
                            <option value='10'";
            if ($_POST['renumres'] == '10') {
                echo 'selected';
            }
            echo ">10</option>
                            <option value='20'";
            if ($_POST['renumres'] == '20') {
                echo 'selected';
            }
            echo ">20</option>
                            <option value='30'";
            if ($_POST['renumres'] == '30') {
                echo 'selected';
            }
            echo ">30</option>
                            <option value='50'";
            if ($_POST['renumres'] == '50') {
                echo 'selected';
            }
            echo ">50</option>
                            <option value='100'";
            if ($_POST['renumres'] == '100') {
                echo 'selected';
            }
            echo ">100</option>
                            <option value='-1'";
            if ($_POST['renumres'] == '-1') {
                echo 'selected';
            }
            echo ">Todos</option>
                        </select>
                    </td>
                </tr>
                <tr>
                    <td colspan='10'>Acuerdos Administrativos Encontrados: $ntr</td>
                </tr>
                <tr>
                    <td width='5%' class='titulos2'>Vigencia</td>
                    <td class='titulos2'>Numero</td>
                    <td class='titulos2'>Acto Administrativo</td>
                    <td class='titulos2'>Valor Inicial</td>
                    <td class='titulos2'>Adicion</td>
                    <td class='titulos2'>Reduccion</td>
                    <td class='titulos2'>Traslado</td>
                    <td class='titulos2' width='10%'>Fecha</td>
                    <td class='titulos2' width='5%'>Estado</td>
                    <td class='titulos2' width='5%'>Habilitar</td>
                </tr>";
            $iter = 'saludo1';
            $iter2 = 'saludo2';
            $filas = 1;
            while ($row = mysqli_fetch_row($resp)) {
                if ($gidcta != "") {
                    if ($gidcta == $row[0]) {
                        $estilo = 'background-color:#FF9';
                    } else {
                        $estilo = "";
                    }
                } else {
                    $estilo = "";
                }
                $idcta = "'" . $row[0] . "'";
                $actoadm = "'" . $row[2] . "'";
                $numfil = "'" . $filas . "'";
                $dblclic = "";
                echo "<tr class='$iter' $dblclic style='text-transform:uppercase; $estilo' >

                    <td >$row[4]</td>
                    <td >$row[1]</td>
                    <td >$row[2]</td>
                    <td >" . number_format(strtoupper($row[8]), 2) . "</td>
                    <td >" . number_format(strtoupper($row[5]), 2) . "</td>
                    <td >" . number_format(strtoupper($row[6]), 2) . "</td>
                    <td >" . number_format(strtoupper($row[7]), 2) . "</td>
                    <td>$row[3]</td>";
                if ($row[9] == 'S') {
                    echo "<td>
                            <a><center><img src='imagenes/confirm.png'></center></a>
                        </td>
                        <td>
                            <a  style='cursor:pointer;'>

                            </a>
                        </td>";
                } else if ($row[9] == 'N') {
                    echo "<td>
                            <a >
                                <center><img src='imagenes/cross.png' style='width:18px' title='Anulado'></center>
                            </a>
                        </td>
                        <td>
                            <a >

                            </a>
                        </td>";
                } else {
                    echo "<td>
                            <a ><center><img src='imagenes/candado.png' style='width:18px'></center></a>
                        </td>
                        <td>
                            <a onClick=\"habilitar($idcta,$actoadm)\" style='cursor:pointer;'>
                                <center><img src='imagenes/hab.png' style='width:18px' title='Habilitar'></center>
                            </a>
                        </td>";
                }
                echo "</tr>";
                $con += 1;
                $aux = $iter;
                $iter = $iter2;
                $iter2 = $aux;
                $filas++;
            }
            if ($_POST['numtop'] == 0) {
                echo "
                    <table class='inicio'>
                        <tr>
                            <td class='saludo1' style='text-align:center;width:100%'><img src='imagenes\alert.png' style='width:25px'>No hay coincidencias en la b&uacute;squeda<img src='imagenes\alert.png' style='width:25px'></td>
                        </tr>
                    </table>";
            }

            echo "
                    </table>
                    <table class='inicio'>
                        <tr>
                            <td style='text-align:center;'>
                                <a href='#'>$imagensback</a>&nbsp;
                                <a href='#'>$imagenback</a>&nbsp;&nbsp;";
            if ($nuncilumnas <= 9) {
                $numfin = $nuncilumnas;
            } else {
                $numfin = 9;
            }
            for ($xx = 1; $xx <= $numfin; $xx++) {
                if ($numcontrol <= 9) {
                    $numx = $xx;
                } else {
                    $numx = $xx + ($numcontrol - 9);
                }
                if ($numcontrol == $numx) {
                    echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#24D915'> $numx </a>";
                } else {
                    echo "<a href='#' onClick='saltocol(\"$numx\")'; style='color:#000000'> $numx </a>";
                }
            }
            echo "			&nbsp;&nbsp;<a href='#'>$imagenforward</a>
                                &nbsp;<a href='#'>$imagensforward</a>
                            </td>
                        </tr>
                    </table>";
            ?>
        </div>
        <input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />
    </form>
</body>

</html>