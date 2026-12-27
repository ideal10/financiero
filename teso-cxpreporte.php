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
    <title>IDEAL 10 - Tesoreria</title>


    <script src="css/programas.js"></script>
    <script src="css/calendario.js"></script>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>

    <span id="todastablas2"></span>
        <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
        	<div class="d-flex">
            <button type="button" onclick="location.href='teso-cxpreporte.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="document.form2.submit();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="window.open('teso-saldoscxpexcel.php?tercero=<?php echo $_POST['tercero'] ?>&fecha1=<?php echo $_POST['fecha'] ?>&fecha2=<?php echo $_POST['fecha2'] ?>&conanulados=<?php echo $_POST['conanul'] ?>','_blank')" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Exportar Excel</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 384 512">
                    <path d="M48 448V64c0-8.8 7.2-16 16-16H224v80c0 17.7 14.3 32 32 32h80V448c0 8.8-7.2 16-16 16H64c-8.8 0-16-7.2-16-16zM64 0C28.7 0 0 28.7 0 64V448c0 35.3 28.7 64 64 64H320c35.3 0 64-28.7 64-64V154.5c0-17-6.7-33.3-18.7-45.3L274.7 18.7C262.7 6.7 246.5 0 229.5 0H64zm90.9 233.3c-8.1-10.5-23.2-12.3-33.7-4.2s-12.3 23.2-4.2 33.7L161.6 320l-44.5 57.3c-8.1 10.5-6.3 25.5 4.2 33.7s25.5 6.3 33.7-4.2L192 359.1l37.1 47.6c8.1 10.5 23.2 12.3 33.7 4.2s12.3-23.2 4.2-33.7L222.4 320l44.5-57.3c8.1-10.5 6.3-25.5-4.2-33.7s-25.5-6.3-33.7 4.2L192 280.9l-37.1-47.6z"></path>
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
        	<?php getTemplateLegacy('legacyMenuSearch'); ?>
        </div>
    <tr>
        <td colspan="3" class="tablaprin">
            <form name="form2" method="post" action="teso-cxpreporte.php">
                <?php
                if ($_POST['conanul'] == 'S') {
                    $chkant = ' checked ';
                }
                ?>
                <table class="inicio" align="center">
                    <tr>
                        <td class="titulos" colspan="7">:. Buscar saldos cxp</td>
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

            $_POST['vigencia'] = $fecha[3];

            preg_match("/([0-9]{2})\/([0-9]{2})\/([0-9]{4})/", $_POST['fecha2'], $fecha2);
            $fechaf2 = $fecha2[3] . "-" . $fecha2[2] . "-" . $fecha2[1];



            // Sin fecha final no hay corte: el saldo cuenta todos los egresos.
            $corte = preg_match('/^\d{4}-\d{2}-\d{2}$/', $fechaf2) === 1 ? $fechaf2 : '';
            $sqlr = "SELECT tesoordenpago.*, " . \Modules\Tesoreria\Egreso\PagosSql::saldo('tesoordenpago', $corte) . " AS saldo_por_pagar FROM tesoordenpago WHERE estado!='R' AND estado != 'N' AND (NOT EXISTS (SELECT 1 FROM tesoegresos WHERE tesoegresos.id_orden = tesoordenpago.id_orden and tesoegresos.estado='S' AND tesoegresos.fecha BETWEEN '$fechaf' AND '$fechaf2') OR (" . \Modules\Tesoreria\Egreso\PagosSql::pagadaPorPartes('tesoordenpago') . " AND " . \Modules\Tesoreria\Egreso\PagosSql::saldo('tesoordenpago', $corte) . " > 0)) AND tipo_mov='201' AND tesoordenpago.fecha BETWEEN '$fechaf' AND '$fechaf2'  ";

            $resp = mysqli_query($linkbd, $sqlr);
            $ntr = ($resp ? mysqli_num_rows($resp) : 0);
            $con = 1;
            $namearch = "archivos/" . $_SESSION['usuario'] . "-reporteingresos.csv"; // @storage-path
            $Descriptor1 = fopen('php://temp', 'w+');
            fputs($Descriptor1, "No RP;FECHA;Detalle;VALOR\r\n");
            echo "<table class='inicio' align='center' >
                            <tr>
                                <td colspan='17' class='titulos'>.: Resultados Busqueda:</td>
                            </tr>
                            <tr>
                                <td colspan='4'>Recibos de Liquidacion Encontrados: $ntr</td>
                            </tr>
                            <tr>
                                <td class='titulos2' style='width:5%'>N&deg; Orden Pago</td>
                                <td class='titulos2' style='width:5%'>Vigencia</td>
                                <td class='titulos2'>Tercero</td>
                                <td class='titulos2'>Descripci&oacute;n</td>
                                <td class='titulos2'  style='width:8%'>Valor Pagar</td>
                            </tr>";
            //echo "nr:".$nr;
            $iter = 'saludo1';
            $iter2 = 'saludo2';
            while ($row = ($resp ? mysqli_fetch_row($resp) : null)) {
                $nomter = buscatercero($row[6]);

                echo "<tr>
                                <td class='$iter'>" . $row[0] . "</td>
                                <td class='$iter'>" . $row[3] . "</td>
                                <td class='$iter'>" . $nomter . "</td>
                                <td class='$iter'>" . $row[7] . "</td>
                                <td class='$iter'>$ " . number_format((float) array_last($row), 2) . "</td>
                                </tr>";
                $con += 1;
                $aux = $iter;
                $iter = $iter2;
                $iter2 = $aux;
            }
            App\Storage::uploads()->writeStream($namearch, $Descriptor1);
            fclose($Descriptor1);
            echo "</table>";
        }
        ?>
    </div>
    </td>
    </tr>
    </table>
    </div>
    </div>
</body>

</html>