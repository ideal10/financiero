<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require "comun.inc";
require "funciones.inc";
require "conversor.php";
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "inve-menuinventario.php")) {
	header("location: index2");
	die();
}
//error_reporting(E_ALL);
?>
<!DOCTYPE>
<html xmlns="http://www.w3.org/1999/xhtml" xml:lang="es">

<head>
    <meta http-equiv="Content-type" content="text/html; charset=iso-8859-1" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>:: IDEAL 10 - Almacen</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/cssSP.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">

    <script>
        function pdf() {
            document.form2.action = "inve-pdfSalidaDirecta.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>

    <?php titlepag(); ?>
</head>

<body>

    <span id="todastablas2"></span>
    <table>
        <tr>
            <script>
                barra_imagenes("inve");
            </script><?php cuadro_titulos(); ?>
        </tr>

        <tr><?php menu_desplegable("inve"); ?></tr>

    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" onclick="location.href='inve-salidaDirecta.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onclick="location.href='inve-buscar-salidasDirectas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Buscar</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="mypop=window.open('inve-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
            <button type="button" onclick="pdf()" class="btn btn-danger btn-danger-hover d-flex justify-between align-items-center">
                <span>Exportar PDF</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 512 512">
                    <path d="M64 464l48 0 0 48-48 0c-35.3 0-64-28.7-64-64L0 64C0 28.7 28.7 0 64 0L229.5 0c17 0 33.3 6.7 45.3 18.7l90.5 90.5c12 12 18.7 28.3 18.7 45.3L384 304l-48 0 0-144-80 0c-17.7 0-32-14.3-32-32l0-80L64 48c-8.8 0-16 7.2-16 16l0 384c0 8.8 7.2 16 16 16zM176 352l32 0c30.9 0 56 25.1 56 56s-25.1 56-56 56l-16 0 0 32c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-48 0-80c0-8.8 7.2-16 16-16zm32 80c13.3 0 24-10.7 24-24s-10.7-24-24-24l-16 0 0 48 16 0zm96-80l32 0c26.5 0 48 21.5 48 48l0 64c0 26.5-21.5 48-48 48l-32 0c-8.8 0-16-7.2-16-16l0-128c0-8.8 7.2-16 16-16zm32 128c8.8 0 16-7.2 16-16l0-64c0-8.8-7.2-16-16-16l-16 0 0 96 16 0zm80-112c0-8.8 7.2-16 16-16l48 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 32 32 0c8.8 0 16 7.2 16 16s-7.2 16-16 16l-32 0 0 48c0 8.8-7.2 16-16 16s-16-7.2-16-16l0-64 0-64z"></path>
                </svg>
            </button>
            <button type="button" onclick="location.href='inve-buscar-salidasDirectas.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                <span>Atr&aacute;s</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                </svg>
            </button>
        </div>

    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:700px; height:130px; top:200; overflow:hidden;"></IFRAME>
        </div>
    </div>

    <form name="form2" method="post" action="">
        <?php
        $vigusu = vigencia_usuarios($_SESSION['cedulausu']);

        if (@$_POST['oculto'] == "") {
            $consecutivo = $_GET['consec'];
            $tipomov = $_GET['mov'];

            $sqlInventario = "SELECT consec, fecha, nombre, usuario, vigenciadoc, tipomov, tiporeg FROM almginventario WHERE consec = $consecutivo AND tipomov = '$tipomov' AND tiporeg = '06' AND estado = 'S' ";
            $rowInventario = mysqli_fetch_row(mysqli_query($linkbd, $sqlInventario));

            $sqlUsuarios = "SELECT usu_usu FROM usuarios WHERE cc_usu = '$rowInventario[3]'";
            $rowUsuarios = mysqli_fetch_row(mysqli_query($linkbd, $sqlUsuarios));

            $_POST['tipoMov'] = $rowInventario[5] . $rowInventario[6];
            $_POST['consec'] = $rowInventario[0];
            $_POST['fecha'] = date('d-m-Y', strtotime($rowInventario[1]));
            $_POST['vigencia'] = $rowInventario[4];
            $_POST['realiza'] = $rowUsuarios[0];
            $_POST['descripcion'] = $rowInventario[2];


            $sqlInventarioDet = "SELECT codart, unspsc, cantidad_salida, unidad, bodega, cc, codcuentacre, valorunit, valortotal, LEFT(codart, 4), RIGHT(codart, 5), cantidad_entrada FROM almginventario_det WHERE codigo = $consecutivo AND tipomov = '$tipomov' AND tiporeg = '06'";
            $resInventarioDet = mysqli_query($linkbd, $sqlInventarioDet);
        }
        ?>
        <div>
            <table class="inicio ancho">
                <tr>
                    <td class="titulos" colspan="8">.: Datos de salida Directa</td>
                    <td class="cerrar" style="width:7%" onClick="location.href='inve-principal.php'">Cerrar</td>
                </tr>

                <tr>
                    <td class="tamano01">Tipo Movimiento: </td>
                    <td>
                        <input type="text" name="tipoMov" id="tipoMov" value="<?php echo $_POST['tipoMov'] ?>" style="text-align: center;" readonly>
                    </td>

                    <td class="tamano01">Consecutivo: </td>
                    <td>
                        <input type="text" name="consec" id="consec" value="<?php echo $_POST['consec'] ?>" style="text-align: center;" readonly>
                    </td>

                    <td class="tamano01">Fecha: </td>
                    <td>
                        <input type="text" name="fecha" id="fecha" value="<?php echo $_POST['fecha'] ?>" style="text-align: center;" readonly>
                    </td>

                    <td class="tamano01">Vigencia: </td>
                    <td>
                        <input type="text" name="vigencia" id="vigencia" value="<?php echo $_POST['vigencia'] ?>" style="text-align: center;" readonly>
                    </td>
                </tr>

                <tr>
                    <td class="tamano01">Realiza: </td>
                    <td>
                        <input type="text" name="realiza" id="realiza" value="<?php echo $_POST['realiza'] ?>" style="text-align: center;" readonly>
                    </td>

                    <td class="tamano01">Descripción: </td>
                    <td colspan="5">
                        <input type="text" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" style="width: 100%;" readonly>
                    </td>
                </tr>
            </table>

            <div class="subpantalla" style="height:50%; width:99.5%; float:left; overflow-x:hidden;">
                <table class="inicio grande">
                    <tr>
                        <td class="titulos" colspan="20">Detalles salida directa: </td>
                    </tr>

                    <tr class="titulos2" style='height:30px;'>
                        <td>Cod articulo </td>
                        <td>Nombre Articulo </td>
                        <td>Cantidad entrada </td>
                        <td>Cantidad salida </td>
                        <td>Unidad medida </td>
                        <td>Bodega </td>
                        <td>CC articulo </td>
                        <td>Cod cuenta </td>
                        <td>Nombre cuenta </td>
                        <td>CC salida </td>
                        <td>Valor unitario </td>
                        <td>Valor total </td>
                    </tr>

                    <?php
                    $iter = 'saludo1a';
                    $iter2 = 'saludo2';
                    $total = 0;

                    while ($rowInventarioDet = mysqli_fetch_row($resInventarioDet)) {

                        $sqlArticulos = "SELECT nombre FROM almarticulos WHERE codigo = $rowInventarioDet[10] AND grupoinven = $rowInventarioDet[9]";
                        $rowArticulos = mysqli_fetch_row(mysqli_query($linkbd, $sqlArticulos));

                        $sqlBodegas = "SELECT nombre FROM almbodegas WHERE id_cc = $rowInventarioDet[4]";
                        $rowBodegas = mysqli_fetch_row(mysqli_query($linkbd, $sqlBodegas));

                        $sqlCuentaCre = "SELECT nombre FROM cuentasnicsp WHERE cuenta = $rowInventarioDet[6]";
                        $rowCuentaCre = mysqli_fetch_row(mysqli_query($linkbd, $sqlCuentaCre));

                        $total += round($rowInventarioDet[8], 2);

                        echo "
							    <input type='hidden' name='codunsd[]' value='$rowInventarioDet[1]'>
                                <input type='hidden' name='codinard[]' value='$rowInventarioDet[0]'>
                                <input type='hidden' name='nomartd[]' value='$rowArticulos[0]'>
                                <input type='hidden' name='cantidadd[]' value='$rowInventarioDet[2]'>
                                <input type='hidden' name='cantidade[]' value='$rowInventarioDet[11]'>
                                <input type='hidden' name='unidadd[]' value='$rowInventarioDet[3]'>
                                <input type='hidden' name='valunit[]' value='$rowInventarioDet[7]'>
                                <input type='hidden' name='valtotal[]' value='$rowInventarioDet[8]'>
                            ";
                    ?>
                        <tr class='<?php echo $iter ?>' style='text-transform:uppercase;'>
                            <td> <?php echo $rowInventarioDet[0] ?> </td>
                            <td> <?php echo $rowArticulos[0] ?> </td>
                            <td> <?php echo $rowInventarioDet[11] ?> </td>
                            <td> <?php echo $rowInventarioDet[2] ?> </td>
                            <td> <?php echo $rowInventarioDet[3] ?> </td>
                            <td> <?php echo $rowBodegas[0] ?> </td>
                            <td> <?php echo $rowInventarioDet[5] ?> </td>
                            <td> <?php echo $rowInventarioDet[6] ?> </td>
                            <td> <?php echo $rowCuentaCre[0] ?> </td>
                            <td> <?php echo $rowInventarioDet[5] ?> </td>
                            <td> <?php echo "$" . number_format($rowInventarioDet[7], 2) ?> </td>
                            <td> <?php echo "$" . number_format($rowInventarioDet[8], 2) ?> </td>
                        </tr>
                    <?php
                        echo "
                            <input type='hidden' name='totalart' value='$total'>
                        ";
                    }
                    ?>
                </table>
            </div>
        </div>

        <input type="hidden" name="oculto" id="oculto" value="1" />
        <input type="hidden" name="bc" id="bc" value="1" />
        <input type="hidden" name="estado" id="estado" value="<?php echo $_POST['estado'] ?>" />
        <input type="hidden" name="letras" id="letras" value="<?php echo $_POST['letras'] ?>" />
        <input type="hidden" name="cuentaBanco" id="cuentaBanco" value="<?php echo $_POST['cuentaBanco'] ?>" />
        <input type="hidden" name="descripcion" id="descripcion" value="<?php echo $_POST['descripcion'] ?>" />

        <?php
        if (@$_POST['oculto'] == "2") {
        }
        ?>
    </form>
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;"></IFRAME>
        </div>
    </div>
</body>

</html>