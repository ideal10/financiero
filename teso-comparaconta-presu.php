<?php //V 1000 12/12/16 
?>
<?php
require "comun.inc";
require "funciones.inc";
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

?>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta http-equiv="X-UA-Compatible" content="IE=edge">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>:: IDEAL 10 - Tesorer&iacute;a</title>


    <script src="css/programas.js"></script>
    <script src="css/calendario.js"></script>
    <link href="css/css2.css" rel="stylesheet" type="text/css" />
    <link href="css/css3.css" rel="stylesheet" type="text/css" />
    <?php titlepag(); ?>
</head>

<body>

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
            <button type="button" onclick="location.href='teso-comparaconta-presu.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="window.open('teso-liquidapredialexcel.php?tercero=<?php echo $_POST['tercero'] ?>&fecha1=<?php echo $_POST['fecha'] ?>&fecha2=<?php echo $_POST['fecha2'] ?>&conanulados=<?php echo $_POST['conanul'] ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar CSV</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M230-360h120v-60H250v-120h100v-60H230q-17 0-28.5 11.5T190-560v160q0 17 11.5 28.5T230-360Zm156 0h120q17 0 28.5-11.5T546-400v-60q0-17-11.5-31.5T506-506h-60v-34h100v-60H426q-17 0-28.5 11.5T386-560v60q0 17 11.5 30.5T426-456h60v36H386v60Zm264 0h60l70-240h-60l-40 138-40-138h-60l70 240ZM160-160q-33 0-56.5-23.5T80-240v-480q0-33 23.5-56.5T160-800h640q33 0 56.5 23.5T880-720v480q0 33-23.5 56.5T800-160H160Zm0-80h640v-480H160v480Zm0 0v-480 480Z"></path>
                </svg>
            </button>
            <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='teso-informestesoreria.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atrás</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>
    <tr>
        <td colspan="3" class="tablaprin">
            <form name="form2" method="post" action="teso-comparaconta-presu.php">
                <?php
                if ($_POST['conanul'] == 'S') {
                    $chkant = ' checked ';
                }
                ?>
                <table class="inicio" align="center">
                    <tr>
                        <td class="titulos" colspan="7">:. Buscar recibos de caja</td>
                        <td width="70" class="cerrar"><a href="teso-principal.php">Cerrar</a></td>
                    </tr>
                    <tr>
                        <td class="saludo1">Fecha Inicial:</td>
                        <td>
                            <input type="hidden" value="<?php echo ${$vigusu} ?>" name="vigencias"><input id="fc_1198971545" title="DD/MM/YYYY" name="fecha" type="text" value="<?php echo $_POST['fecha'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)"><a href="#" onClick="displayCalendarFor('fc_1198971545');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
                        </td>
                        <td class="saludo1">Fecha Final: </td>
                        <td>
                            <input id="fc_1198971546" title="DD/MM/YYYY" name="fecha2" type="text" value="<?php echo $_POST['fecha2'] ?>" maxlength="10" size="10" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" onKeyDown="mascara(this,'/',patron,true)">
                            <a href="#" onClick="displayCalendarFor('fc_1198971546');"><img src="imagenes/calendario04.png" style="width:20px" align="absmiddle" border="0"></a>
                        </td>
                        <td>
                            <input type="button" name="generar" value="Generar" onClick="document.form2.submit()">
                            <input name="oculto" type="hidden" value="1"><input name="var1" type="hidden" value=<?php echo $_POST['var1']; ?>>
                        </td>
        </td>
    </tr>
    </table>
    </form>
    <div class="subpantallap">
        <?php
        $oculto = $_POST['oculto'];
        if ($_POST['oculto']) {
            $crit1 = " ";
            $crit2 = " ";
            $fechaf = $_POST['fecha'];
            $fechaf2 = $_POST['fecha2'];

            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha'], $fecha);
            $fechaf = $fecha[3] . "-" . $fecha[2] . "-" . $fecha[1];

            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha2);
            $fechaf2 = $fecha2[3] . "-" . $fecha2[2] . "-" . $fecha2[1];

            $sqlr = "SELECT SUM(det.valcredito), cab.numerotipo, cab.fecha, cab.estado FROM comprobante_cab AS cab, comprobante_det AS det WHERE cab.tipo_comp = det.tipo_comp AND cab.numerotipo = det.numerotipo AND cab.fecha BETWEEN '$fechaf' AND '$fechaf2' AND cab.tipo_comp = '5' AND det.cuenta LIKE '240719%' GROUP BY det.numerotipo";
            //echo $sqlr;
            //$sqlr = "SELECT SUM(ppto.valor), teso.id_recibos, teso.fecha, teso.estado FROM pptorecibocajappto AS ppto, tesoreciboscaja AS teso WHERE teso.id_recibos = ppto.idrecibo AND teso.fecha BETWEEN '$fechaf' AND '$fechaf2' AND ppto.cuenta LIKE '1.1.01.01.014%' GROUP BY ppto.idrecibo";
            //echo $sqlr;
            $resp = mysqli_query($linkbd, $sqlr);
            $ntr = ($resp ? mysqli_num_rows($resp) : 0);
            $con = 1;
            $namearch = "archivos/" . $_SESSION['usuario'] . "-reporteingresos.csv";
            $Descriptor1 = fopen($namearch, "w+");
            fputs($Descriptor1, "No RECIBO DE CAJA;FECHA;ESTADO;VALOR TESORERIA;VALOR CONTABILIDAD;DIFERENCIA\r\n");
            echo "<table class='inicio' align='center' >
                            <tr>
                                <td colspan='17' class='titulos'>.: Resultados Busqueda:</td>
                            </tr>
                            <tr>
                                <td colspan='4'>Recibos de Liquidacion Encontrados: $ntr</td>
                            </tr>
                            <tr>
                                <td class='titulos2'>No recibo caja</td>
                                <td class='titulos2'>fecha</td>
                                <td class='titulos2'>Estado</td>
                                <td class='titulos2'>Valor contabilidad</td>
                                <td class='titulos2'>Valor tesoreria</td>
                                <td class='titulos2'>Diferencia</td>
                            </tr>";
            //echo "nr:".$nr;
            $iter = 'saludo1';
            $iter2 = 'saludo2';
            while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
                $sqlrCont = "SELECT SUM(valor) FROM pptorecibocajappto WHERE idrecibo = '$row[1]' AND cuenta LIKE '1.1.01.01.014%'";
                $resCont = mysqli_query($linkbd, $sqlrCont);
                $rowCont = ($resCont ? mysqli_fetch_row($resCont) : null);

                $diff = $row[0] - $rowCont[0];

                echo "<tr>
                                    <td class='$iter'>" . $row[1] . "</td>
                                    <td class='$iter'>" . $row[2] . "</td>
                                    <td class='$iter'>" . $row[3] . "</td>
                                    <td class='$iter'>$ " . number_format($row[0], 2) . "</td>
                                    <td class='$iter'>$ " . number_format($rowCont[0], 2) . "</td>
                                    <td class='$iter'>$ " . number_format($diff, 2) . "</td>
    	                        </tr>";
                $con += 1;
                $aux = $iter;
                $iter = $iter2;
                $iter2 = $aux;
                fputs($Descriptor1, $row[1] . ";" . $row[2] . ";" . $row[3] . ";" . $row[0] . ";" . $rowCont[0] . ";" . $diff . "\r\n");
            }
            echo "</table>";
        }
        ?>
    </div>
    </td>
    </tr>
    </table>
</body>

</html>