<!--V 1000 14/12/16 -->
<?php
require "comun.inc";
require "funciones.inc";
session_start();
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
    <title>:: Contabilidad</title>
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/css3.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="jquery-1.11.0.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="css/calendario.js"></script>
    <script>
        function verUltimaPos(idcta, filas, filtro) {
            var scrtop = $('#divdet').scrollTop();
            var altura = $('#divdet').height();
            var numpag = $('#nummul').val();
            var limreg = $('#numres').val();
            if ((numpag <= 0) || (numpag == ""))
                numpag = 0;
            if ((limreg == 0) || (limreg == ""))
                limreg = 10;
            numpag++;
            location.href = "serv-conceAcuerdoPagoEditar.php?is=" + idcta + "&scrtop=" + scrtop + "&totreg=" + filas + "&altura=" + altura + "&numpag=" + numpag + "&limreg=" + limreg + "&filtro=" + filtro;
        }
    </script>

    <?php titlepag(); ?>

    <?php
    $scrtop = $_GET['scrtop'];

    if ($scrtop == "") $scrtop = 0;

    echo "
            <script>
                window.onload=function()
                {
                    $('#divdet').scrollTop(" . $scrtop . ")
                }
            </script>";

    $gidcta = $_GET['idcta'];

    if (isset($_GET['filtro']))
        $_POST['nombre'] = $_GET['filtro'];
    ?>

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
            <button type="button" onclick="location.href='serv-conceAcuerdoPago.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onclick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Guardar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='serv-conceAcuerdoPagoBuscar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('cont-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='serv-concecontables.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atr&aacute;s</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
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

    <form name="form2" method="post" action="serv-buscaconceservicios.php">

        <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
        <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
        <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
        <input type="hidden" name="numtop" id="numtop" value="<?php echo $_POST['numtop']; ?>" />

        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="2">:. Buscar Concepto Contable de Acuerdo Pago</td>

                <td style="width:7%" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
            </tr>

            <tr>
                <td style="width:3.5cm" class="saludo1">:. Codigo o Nombre:</td>

                <td style="width:80%">
                    <input name="nombre" type="text" style="width:50%" value="<?php echo $_POST['nombre']; ?>">

                    <input name="oculto" id="oculto" type="hidden" value="1">
                </td>
            </tr>
        </table>

        <div class="subpantalla" style="height:68.5%; width:99.6%;">
            <?php
            $oculto = $_POST['oculto'];
            $linkbd = conectar_v7();
            $crit1 = "";
            $cond2 = "";

            if ($_POST['nombre'] != "") {
                $crit1 = "AND concat_ws(' ', codigo, nombre) LIKE '%$_POST[nombre]%'";
            }

            if ($_POST['numres'] != "-1") {
                $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
            }

            //sacar el consecutivo 
            $sqlr = "SELECT * FROM conceptoscontables WHERE conceptoscontables.modulo='10' AND conceptoscontables.tipo='AP' $crit1 ORDER BY conceptoscontables.codigo";
            $resp = mysqli_query($linkbd, $sqlr);
            $ntr = mysqli_num_rows($resp);

            $_POST['numtop'] = $ntr;
            $nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

            $sqlr = "SELECT * FROM conceptoscontables WHERE conceptoscontables.modulo='10' AND conceptoscontables.tipo='AP' $crit1 ORDER BY conceptoscontables.codigo $cond2 ";
            $resp = mysqli_query($linkbd, $sqlr);

            $co = 'saludo1a';
            $co2 = 'saludo2';

            $numcontrol = $_POST['nummul'] + 1;
            $i = ($_POST['nummul'] * $_POST['numres']) + 1;

            if (($nuncilumnas == $numcontrol) || ($_POST['numres'] == "-1")) {
                $imagenforward = "<img src='imagenes/forward02.png' style='width:17px'>";
                $imagensforward = "<img src='imagenes/skip_forward02.png' style='width:16px' >";
            } else {
                $imagenforward = "<img src='imagenes/forward01.png' style='width:17px' title='Siguiente' onClick='numsiguiente()'>";
                $imagensforward = "<img src='imagenes/skip_forward01.png' style='width:16px' title='Fin' onClick='saltocol(\"$nuncilumnas\")'>";
            }

            if (($_POST['numpos'] == 0) || ($_POST['numres'] == "-1")) {
                $imagenback = "<img src='imagenes/back02.png' style='width:17px'>";
                $imagensback = "<img src='imagenes/skip_back02.png' style='width:16px'>";
            } else {
                $imagenback = "<img src='imagenes/back01.png' style='width:17px' title='Anterior' onClick='numanterior();'>";
                $imagensback = "<img src='imagenes/skip_back01.png' style='width:16px' title='Inicio' onClick='saltocol(\"1\")'>";
            }

            echo "
                    <table class='inicio' align='center'>
                        <tr>
                            <td colspan='4' class='titulos'>.: Resultados Busqueda:</td>

                            <td class='submenu'>
                                <select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
                                    <option value='10'";
            if ($_POST['renumres'] == '10') {
                echo "selected";
            }
            echo ">10</option>
                                    <option value='20'";
            if ($_POST['renumres'] == '20') {
                echo "selected";
            }
            echo ">20</option>
                                    <option value='30'";
            if ($_POST['renumres'] == '30') {
                echo "selected";
            }
            echo ">30</option>
                                    <option value='50'";
            if ($_POST['renumres'] == '50') {
                echo "selected";
            }
            echo ">50</option>
                                    <option value='100'";
            if ($_POST['renumres'] == '100') {
                echo "selected";
            }
            echo ">100</option>
                                    <option value='-1'";
            if ($_POST['renumres'] == '-1') {
                echo "selected";
            }
            echo ">Todos</option>
                                </select>
                            </td>
                        </tr>

                        <tr>
                            <td colspan='3'>Sanciones Encontrados: $ntr</td>
                        </tr>

                        <tr>
                            <td width='150' class='titulos2'>Fecha</td>

                            <td width='150' class='titulos2'>Codigo</td>

                            <td class='titulos2'>Nombre</td>

                            <td class='titulos2' width='5%'><center>Anular</td>

                            <td class='titulos2' width='5%'><center>Editar</td>
                        </tr>";

            $con   = 1;
            $iter  = 'saludo1a';
            $iter2 = 'saludo2';
            $filas = 1;

            while ($row = mysqli_fetch_row($resp)) {
                $sq = "SELECT fechainicial FROM conceptoscontables_det WHERE codigo='$row[0]' AND modulo='$row[2]' AND tipo='$row[3]'";
                $rs = mysqli_query($linkbd, $sq);
                $rw = mysqli_fetch_row($rs);

                if ($gidcta != "") {
                    if ($gidcta == $row[0]) {
                        $estilo = 'background-color: yellow;';
                    } else {
                        $estilo = "";
                    }
                } else {
                    $estilo = "";
                }

                $idcta   = "'" . $row[0] . "'";
                $numfil  = "'" . $filas . "'";
                $filtro  = "'" . $_POST['nombre'] . "'";
                $estilo2 = "";

                echo "
                        <tr class='$iter' onMouseOver=\"anterior=this.style.backgroundColor;this.style.backgroundColor='#40b3ff';\"onMouseOut=\"this.style.backgroundColor=anterior\" onDblClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='text-transform:uppercase; $estilo2 $estilo' >
                            <td>$rw[0]</td>
                            <td>$row[0]</td>
                            <td>$row[1]</td>
                            <td></td>";

                echo "<td style='text-align:center;'>
                                <a onClick=\"verUltimaPos($idcta, $numfil, $filtro)\" style='cursor:pointer;'>
                                    <img src='imagenes/b_edit.png' style='width:18px' title='Editar'>
                                </a>
                            </td>
                        </tr>";

                $con  += 1;
                $aux   = $iter;
                $iter  = $iter2;
                $iter2 = $aux;
                $filas++;
            }

            echo "</table>";

            echo "<table class='inicio'>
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

            echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
                                    &nbsp;<a href='#'>$imagensforward</a>
                            </td>
                        </tr>
                    </table>";
            ?>
        </div>
    </form>
</body>

</html>