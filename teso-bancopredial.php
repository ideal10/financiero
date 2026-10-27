<?php
/**
 * RETIRED - predial retirement (gen-1 -> AMS). Dead code, kept for reference only.
 * Reason: old bank liquidation table editor, not linked.
 * Superseded by AMS Predial > Facturas (teso-ams-facturapredials.php).
 * Do not extend, reuse or link to this file.
 */
require "comun.inc";
require "funciones.inc";
$linkbd = conectar_v7();
if (session_status() === PHP_SESSION_NONE) { session_start(); }
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
//**niveles menu: Administracion (0) - Consultas (1) - Herramientas (2) - Reportes (3)
?>
<html xmlns="http://www.w3.org/1999/xhtml">

<head>
    <meta http-equiv="Content-Type" content="text/html" />
    <meta http-equiv="X-UA-Compatible" content="IE=9" />
    <title>:: IDEAL 10 - Tesoreria</title>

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

        function buscactap(e) {
            if (document.form2.cuentap.value != "") {
                document.form2.bcp.value = '1';
                document.form2.submit();
            }
        }

        function validar() {
            document.form2.submit();
        }

        function guardar() {
            //   alert("Balance Descuadrado");
            //valor=document.form2.codigo.value;
            if (document.form2.cb.value != '' && document.form2.nbanco.value != '') {
                if (confirm("Esta Seguro de Guardar")) {
                    document.form2.oculto.value = 2;
                    document.form2.action = "teso-bancopredial.php";
                    document.form2.submit();
                }
            } else {
                alert("Comprobante descuadrado o faltan informacion");
            }
        }

        function despliegamodal2(_valor, _nomve) {
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                //document.getElementById('ventana2').src="cuentas-ventana01.php";
                switch (_nomve) {
                    case 1:
                        document.getElementById('ventana2').src = "cuentasbancarias-ventana02.php?tipoc=D&obj01=banco&obj02=nbanco&obj03=&obj04=cb&obj05=ter";
                        break;
                    case 2:
                        document.getElementById('ventana2').src = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&tnfoco=detallegreso";
                        break;
                }
            }
        }
    </script>
    <script src="css/programas.js"></script>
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
            </script><?php cuadro_titulos(); ?>
        </tr>
        <tr><?php menu_desplegable("teso"); ?></tr>
    </table>
        <div class="bg-white group-btn p-1">
            <button type="button" onclick="location.href='teso-bancopredial.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nuevo</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                </svg>
            </button>
            <button type="button" onClick="guardar();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                <span>Nueva ventana</span>
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                    <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                </svg>
            </button>
        </div>
    <?php
    $vigencia = date('Y');
    if (!$_POST['oculto']) {
        $sqlr = "SELECT cuenta, nombre FROM bancopredial";
        $res = mysqli_query($linkbd, $sqlr);
        $row = ($res ? mysqli_fetch_row($res) : null);
        $_POST['cb'] = $row[0];
        $_POST['nbanco'] = $row[1];
    }
    ?>
    <form name="form2" method="post" action="">
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="9">Crear Banco predial </td>
                <td style="width:10%;" class="cerrar"><a href="teso-principal.php"> Cerrar</a></td>
            </tr>
            <tr>
                <td style="width:10%;" class="saludo1">Cuenta: </td>
                <td style="width:15%;">
                    <input type="text" name="cb" id="cb" value="<?php echo $_POST['cb']; ?>" style="width:80%;" readonly />&nbsp;
                    <a onClick="despliegamodal2('visible',1);" style='cursor:pointer;' title='Listado Cuentas Bancarias'>
                        <img src='imagenes/find02.png' style='width:20px;' />
                    </a>
                </td>
                <td style="width:70%;">
                    <input type='text' id='nbanco' name='nbanco' style='width:80%;' value="<?php echo $_POST['nbanco']; ?>" readonly>
                </td>
                <input type='hidden' name='banco' id='banco' value="<?php echo $_POST['banco']; ?>" />
                <input type='hidden' id='ter' name='ter' value="<?php echo $_POST['ter']; ?>" />
                <input type='hidden' id='oculto' name='oculto' value="1" /></td>

            </tr>
        </table>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:900px; height:500px; top:200;">
                </IFRAME>
            </div>
        </div>
    </form>
    <?php
    $oculto = $_POST['oculto'];
    if ($_POST['oculto'] == '2') {

        if ($_POST['cb'] != "" && $_POST['nbanco'] != "") {
            $sqlrD = "DELETE FROM bancopredial";
            mysqli_query($linkbd, $sqlrD);
            $sqlr = "INSERT INTO bancopredial (cuenta,nombre)VALUES ('$_POST[cb]','" . mb_convert_encoding($_POST['nbanco'], 'ISO-8859-1') . "')";
            if (!mysqli_query($linkbd, $sqlr)) {
                echo "<table><tr><td class='saludo1'><center><font color=blue>Manejador de Errores de la Clase BD<br><font size=1></font></font><br><p align=center>No se pudo ejecutar la petici�n: <br><font color=red><b>$sqlr</b></font></p>";
                //	 $e =mysql_error($respquery);
                echo "Ocurri� el siguiente problema:<br>";
                //echo htmlentities($e['message']);
                echo "<pre>";
                ///echo htmlentities($e['sqltext']);
                // printf("\n%".($e['offset']+1)."s", "^");
                echo "</pre></center></td></tr></table>";
            } else {
                echo "<table><tr><td class='saludo1'><center><h2>Se ha almacenado con Exito</h2></center></td></tr></table>";
            }
        } else {
            echo "<table><tr><td class='saludo1'><center><H2>Falta informacion para Crear el banco predial</H2></center></td></tr></table>";
        }
    }
    ?>
</body>

</html>