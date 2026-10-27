<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>:: IDEAL 10 - Tesorer&iacute;a</title>

    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/css3.css" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="node_modules/autonumeric/autonumeric.js"></script>
    <script>
        function buscarbotonfiltro() {
            if ((document.form2.fecha.value != "" && document.form2.fecha2.value == "") || (document.form2.fecha.value == "" && document.form2.fecha2.value != "")) {
                alert("Falta digitar fecha");
            } else {
                document.getElementById('numpos').value = 0;
                document.getElementById('nummul').value = 0;
                document.form2.submit();
            }

        }

        function eliminar(idr) {
            if (confirm("Esta Seguro de Eliminar el Recaudo Transferencia " + idr)) {
                document.form2.oculto.value = 2;
                document.form2.var1.value = idr;
                document.form2.submit();
            }
        }

        function verUltimaPos(idcta) {
            location.href = "teso-editarecaudotransferencialiquidar.php?idrecaudo=" + idcta;
        }

        function crearexcel() {
            document.form2.action = "teso-liquidarrecaudotransferenciaexcel.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>
    <?php titlepag(); ?>
    <?php
    if (isset($_GET['fini']) && isset($_GET['ffin'])) {
        if (!empty($_GET['fini']) && !empty($_GET['ffin'])) {
            $_POST['fecha'] = $_GET['fini'];
            $_POST['fecha2'] = $_GET['ffin'];
        }
    }
    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha"], $fech1);
    preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST["fecha2"], $fech2);
    $f1 = $fech1[3] . "-" . $fech1[2] . "-" . $fech1[1];
    $f2 = $fech2[3] . "-" . $fech2[2] . "-" . $fech2[1];

    $scrtop = $_GET['scrtop'];
    if ($scrtop == "") {
        $scrtop = 0;
    }
    echo "<script>window.onload=function(){ $('#divdet').scrollTop(" . $scrtop . ")}</script>";
    $gidcta = $_GET['idcta'];
    if (isset($_GET['filtro'])) {
        $_POST['nombre'] = $_GET['filtro'];
    }
    ?>
</head>

<body>

    <span id="todastablas2"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("teso");
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("teso"); ?></tr>
    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" onclick="location.href='teso-recaudotransferencialiquidar.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="crearexcel()" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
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
    <tr>
        <form name="form2" method="post" action="teso-buscarecaudotransferencialiquidar.php">
            <input type="hidden" name="numres" id="numres" value="<?php echo $_POST['numres']; ?>" />
            <input type="hidden" name="numpos" id="numpos" value="<?php echo $_POST['numpos']; ?>" />
            <input type="hidden" name="nummul" id="nummul" value="<?php echo $_POST['nummul']; ?>" />
            <table class="inicio" align="center">
                <tr>
                    <td class="titulos" colspan="16">.: Buscar Liquidacion Recaudos Transferencia</td>
                    <td class="cerrar" width="7%"><a href="teso-principal.php">&nbsp;Cerrar</a></td>
                </tr>
                <tr>
                    <td class="tamano01" style="width:4cm;">C&oacute;digo liquidaci&oacute;n:</td>
                    <td colspan="4"><input type="search" name="numero" id="numero" value="<?php echo $_POST['numero']; ?>" style="width:100%;" /></td>
                    <td class="tamano01" style="width:4cm;">Nombre liquidaci&oacute;n:</td>
                    <td colspan="4"><input type="search" name="nombre" id="nombre" value="<?php echo $_POST['nombre']; ?>" style="width:100%;" /></td>
                    <td class="tamano01">Fecha inicial: </td>
                    <td style="width:10%;"><input type="search" name="fecha" id="fc_1198971545" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fecha']; ?>" onKeyUp="return tabular(event,this)" onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%">&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971545');" class="icobut" title="Calendario"></td>
                    <td class="tamano01">Fecha final: </td>
                    <td style="width:10%;"><input type="search" name="fecha2" id="fc_1198971546" title="DD/MM/YYYY" placeholder="DD/MM/YYYY" value="<?php echo $_POST['fecha2']; ?>" onKeyUp="return tabular(event,this) " onchange="" onKeyDown="mascara(this,'/',patron,true)" maxlength="10" style="width:75%" />&nbsp;<img src="imagenes/calendario04.png" onClick="displayCalendarFor('fc_1198971546');" class="icobut" title="Calendario"></td>
                    <td style="padding-bottom:1px"><em class="botonflecha" onClick="buscarbotonfiltro();">Buscar</em></td>
                </tr>
            </table>

            <input type="hidden" name="oculto" id="oculto" value="<?php echo $_POST['oculto'] ?>">
            <input type="hidden" name="var1" id="var1" value="<?php echo $_POST['var1'] ?>" />
            <input type="hidden" name="fecham1" id="fecham1" value="<?php echo $_POST['fecham1']; ?>" />
            <input type="hidden" name="fecham2" id="fecham2" value="<?php echo $_POST['fecham2']; ?>" />

            <div class="subpantallap" style="overflow-x:hidden" id="divdet">
                <?php
                $_POST['fecham1'] = $f1;
                $_POST['fecham2'] = $f2;

                $oculto = $_POST['oculto'];
                if ($_POST['oculto'] == 2) {
                    $sqlr = "select * from tesorecaudotransferencialiquidar where id_recaudo=$_POST[var1]  ";
                    $resp = mysqli_query($linkbd, $sqlr);
                    $row = ($resp ? mysqli_fetch_row($resp) : null);
                    //********Comprobante contable en 000000000000
                    $sqlr = "update comprobante_cab set total_debito=0,total_credito=0,estado='0' where numerotipo=$row[0] AND tipo_comp=28";
                    // echo $sqlr;
                    mysqli_query($linkbd, $sqlr);
                    $sqlr = "update comprobante_det set valdebito=0,valcredito=0 where id_comp='28 $row[0]'";
                    mysqli_query($linkbd, $sqlr);

                    /* $sqlr="update pptocomprobante_cab set estado='0' where numerotipo=$row[0] AND tipo_comp=19";
                            mysql_query($sqlr,$linkbd);
                            */
                    //******** RECIBO DE CAJA ANULAR 'N'
                    $sqlr = "update tesorecaudotransferencialiquidar set estado='N' where id_recaudo=$row[0]";
                    mysqli_query($linkbd, $sqlr);
                }
                ?>

                <?php
                $oculto = $_POST['oculto']; {

                    $crit1 = "";
                    $crit2 = "";

                    $sqlr = "SELECT * FROM tesorecaudotransferencialiquidar WHERE estado<>'' $crit1 $crit2 ORDER BY id_recaudo DESC";

                    if ($_POST['numero'] != "") {
                        $crit1 = "AND id_recaudo LIKE '$_POST[numero]'";
                    }

                    if ($_POST['nombre'] != "") {
                        $crit2 = "AND concepto LIKE '$_POST[nombre]'";
                    }

                    $sqlr = "SELECT * FROM tesorecaudotransferencialiquidar WHERE estado<>'' $crit1 $crit2 ORDER BY id_recaudo DESC";
                    if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
                        if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
                            $sqlr = "SELECT * FROM tesorecaudotransferencialiquidar WHERE estado<>'' $crit1 $crit2 AND fecha BETWEEN '$f1' AND '$f2' ORDER BY id_recaudo DESC";
                        }
                    }

                    $resp = mysqli_query($linkbd, $sqlr);
                    $ntr = ($resp ? mysqli_num_rows($resp) : 0);
                    $_POST['numtop'] = $ntr;
                    $nuncilumnas = ceil($_POST['numtop'] / $_POST['numres']);

                    $cond2 = "";
                    if ($_POST['numres'] != "-1") {
                        $cond2 = "LIMIT $_POST[numpos], $_POST[numres]";
                    }
                    $sqlr = "SELECT * FROM tesorecaudotransferencialiquidar WHERE estado<>'' $crit1 $crit2 ORDER BY id_recaudo DESC $cond2";
                    if (isset($_POST['fecha']) && isset($_POST['fecha2'])) {
                        if (!empty($_POST['fecha']) && !empty($_POST['fecha2'])) {
                            $sqlr = "SELECT * FROM tesorecaudotransferencialiquidar WHERE estado<>'' AND fecha BETWEEN '$f1' AND '$f2' $crit1 $crit2 ORDER BY id_recaudo DESC $cond2";
                        }
                    }

                    $resp = mysqli_query($linkbd, $sqlr);
                    $numcontrol = $_POST['nummul'] + 1;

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

                    $con = 1;

                    echo "
                            <table class='inicio' align='center' >
                                <tr>
                                    <td colspan='8' class='titulos'>.: Resultados Busqueda:</td>
                                    <td class='submenu'>
                                        <select name='renumres' id='renumres' onChange='cambionum();' style='width:100%'>
											<option value='10'";
                    if ($_POST['numres'] == '10') {
                        echo 'selected';
                    }
                    echo ">10</option>
											<option value='20'";
                    if ($_POST['numres'] == '20') {
                        echo 'selected';
                    }
                    echo ">20</option>
											<option value='30'";
                    if ($_POST['numres'] == '30') {
                        echo 'selected';
                    }
                    echo ">30</option>
											<option value='50'";
                    if ($_POST['numres'] == '50') {
                        echo 'selected';
                    }
                    echo ">50</option>
											<option value='100'";
                    if ($_POST['numres'] == '100') {
                        echo 'selected';
                    }
                    echo ">100</option>
											<option value='-1'";
                    if ($_POST['numres'] == '-1') {
                        echo 'selected';
                    }
                    echo ">Todos</option>
										</select>
                                    </td>
                                </tr>
                                <tr>
                                    <td colspan='2' id='RecEnc'>Recaudos encontrados: $ntr2</td>
                                </tr>
                                <tr>
                                    <td width='150' class='titulos2' style='width:7%;text-align:center'>Codigo</td>
                                    <td class='titulos2'>Nombre</td>
                                    <td class='titulos2' style='width:8%;text-align:center'>Fecha</td>
                                    <td class='titulos2' style='width:20%;text-align:center'>Contribuyente</td>
                                    <td class='titulos2' style='width:9%;text-align:center'>Valor</td>
                                    <td class='titulos2'>Medio de pago</td>
                                    <td class='titulos2'>Estado</td>
                                    <td class='titulos2' width='5%'>
                                        <center>Anular
                                    </td>
                                    <td class='titulos2' width='5%'>
                                        <center>Ver
                                    </td>
                                </tr>";
                    //echo "nr:".$nr;
                    $iter = 'zebra1';
                    $iter2 = 'zebra2';
                    $id = $_GET['id'];

                    if ($_POST['fecha'] == '' && $_POST['fecha2'] == '' && $_POST['numero'] == '' && $_POST['nombre'] == '') {
                        echo "
								<table class='inicio'>
									<tr>
										<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>Utilice el filtro de busqueda</td>
									</tr>
								</table>";
                        $nuncilumnas = 0;
                    } elseif (($resp ? mysqli_num_rows($resp) : 0) == 0 || ($resp ? mysqli_num_rows($resp) : 0) == '0') {
                        echo "
								<table class='inicio'>
									<tr>
										<td class='saludo1' style='text-align:center;width:100%;font-size:25px'>No hay resultados de su busqueda.</td>
									</tr>
								</table>";
                    } else {

                        while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
                            $ntr2 = $ntr;

                            echo "<script>document.getElementById('RecEnc').innerHTML = 'Recaudos encontrados: $ntr2'</script>";

                            $estilo = '';

                            if ($id == $row[0]) {
                                $estilo = 'background-color:#FF9';
                            }
                            $nter = buscatercero($row[7]);

                            if ($row[10] == 'S')
                                $estado = 'ACTIVO';
                            if ($row[10] == 'N')
                                $estado = 'ANULADO';

                            echo "

                                    <input type='hidden' name='codigoE[]' value='" . $row[0] . "'>
                                    <input type='hidden' name='nombreE[]' value='" . $row[6] . "'>
                                    <input type='hidden' name='fechaE[]' value='" . $row[2] . "'>
                                    <input type='hidden' name='nomContribuyenteE[]' value='" . $nter . "'>
                                    <input type='hidden' name='valorE[]' value='" . number_format($row[9], 2) . "'>
                                    ";

                            if ($row[10] == 'S') {
                                echo "
                                        <input type='hidden' name='estadoE[]' value='ACTIVO'>";
                            }
                            if ($row[10] == 'N') {
                                echo "
                                        <input type='hidden' name='estadoE[]' value='INACTIVO'>";
                            }
                            if ($row[10] == 'R') {
                                echo "
                                        <input type='hidden' name='estadoE[]' value='INACTIVO'>";
                            }

                            $medio_de_pago = '';

                            if ($row[11] == 2) {
                                $medio_de_pago = 'SSF';
                            } else {
                                $medio_de_pago = 'CSF';
                            }

                            echo "<tr class='$iter' onDblClick=\"verUltimaPos($row[0])\" style='$estilo'>
                                        <td >$row[0]</td>
                                        <td >$row[6]</td>
                                        <td >$row[2]</td>
                                        <td >$nter</td>
                                        <td >" . number_format($row[9], 2) . "</td>
                                        <td >" . $medio_de_pago . "</td>";
                            if ($row[10] == 'S') {
                                echo "<td ><center><img src='imagenes/sema_verdeON.jpg' style='width:18px;'></center></td>";
                            }
                            if ($row[10] == 'N') {
                                echo "<td ><center><img src='imagenes/sema_rojoON.jpg' style='width:18px;'></center></td>";
                            }
                            if ($row[10] == 'S') {
                                $sqlr2 = "select count(*) from tesorecaudotransferencia where idcomp=$row[0] and estado='S'";
                                $resp2 = mysqli_query($linkbd, $sqlr2);
                                $row2 = ($resp2 ? mysqli_fetch_row($resp2) : null);
                                //echo $sqlr2;
                                if ($row2[0] >= 1)
                                    echo "<td ></td>";
                                else
                                    echo "<td ><a href='#'  onClick=eliminar($row[0])><center><img src='imagenes/anular.png'></center></a></td>";
                            }
                            if ($row[10] == 'N')
                                echo "<td ></td>";
                            echo "<td><a href='teso-editarecaudotransferencialiquidar.php?idrecaudo=$row[0]'><center><img src='imagenes/buscarep.png'></center></a></td></tr>";
                            $con += 1;
                            $aux = $iter;
                            $iter = $iter2;
                            $iter2 = $aux;
                        }
                    }

                    echo "</table>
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
                    echo "&nbsp;&nbsp;<a href='#'>$imagenforward</a>
                                            &nbsp;<a href='#'>$imagensforward</a>
                                    </td>
                                </tr>
                            </table>";
                }
                ?>
        </form>
        </div>
    </tr>
    </table>
</body>

</html>