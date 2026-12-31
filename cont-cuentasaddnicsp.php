<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");

require 'comun.inc';
require 'funciones.inc';

$linkbd = conectar_v7();
$linkbd->set_charset("utf8");

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE>
<html lang="es">

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>IDEAL 10 - Contabilidad</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="node_modules/jquery.alphanum/jquery.alphanum.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script>
        function buscacta(e) {
            if (document.form2.cuenta.value != "") {
                document.form2.bc.value = '1';
                document.form2.submit();
            }
        }

        function guardar() {
            var validacion01 = document.getElementById('cuenta').value;
            var validacion02 = document.getElementById('descripcion').value;
            if ((validacion01.trim() != '') && (validacion02.trim() != '')) {
                despliegamodalm('visible', '4', 'Esta Seguro de Guardar', '1');
            } else {
                despliegamodalm('visible', '2', 'Falta informacion para Crear la Cuenta');
            }
        }

        function despliegamodalm(_valor, _tip, mensa, pregunta) {
            document.getElementById("bgventanamodalm").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventanam').src = "";
                if (document.getElementById('valfocus').value == "2") {
                    document.getElementById('valfocus').value = '1';
                    document.getElementById('cuenta').focus();
                    document.getElementById('cuenta').select();
                }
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
            document.location.href = "cont-cuentasaddnicsp.php";
        }

        function respuestaconsulta(pregunta) {
            switch (pregunta) {
                case "1":
                    document.form2.oculto.value = 2;
                    document.form2.otipo.value = document.form2.tipo.value;
                    document.form2.occ.value = document.form2.cc.value;
                    document.form2.otercero.value = document.form2.tercero.value;
                    document.form2.action = "cont-cuentasaddnicsp.php";
                    document.form2.submit();
                    break;
            }
        }
    </script>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'cont']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'cont']); ?>

    <span id="todastablas2"></span>
    <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
    	<div class="d-flex"><button type="button" onclick="location.href='cont-cuentasaddnicsp.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nuevo</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
            </svg>
        </button><button type="button" onclick="guardar();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Guardar</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z">
                </path>
            </svg>
        </button><button type="button" onclick="location.href='cont-cuentasnicsp.php'"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Buscar</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z">
                </path>
            </svg>
        </button><button type="button" onclick="mypop=window.open('plan-agenda.php','','');mypop.focus()"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Agenda</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z">
                </path>
            </svg>
        </button><button type="button" onclick="window.open('cont-principal');"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span>Nueva ventana</span>
            <svg class="fill-black group-hover:fill-white w-5 h-5" xmlns="http://www.w3.org/2000/svg"
                viewBox="0 -960 960 960">
                <path
                    d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z">
                </path>
            </svg>
        </button><button type="button"
            onclick="mypop=window.open('/financiero/cont-cuentasaddnicsp.php','','');mypop.focus();"
            class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
            <span class="group-hover:text-white">Duplicar pantalla</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M640-160v-360H160v360h480Zm80-200v-80h80v-360H320v200h-80v-200q0-33 23.5-56.5T320-880h480q33 0 56.5 23.5T880-800v360q0 33-23.5 56.5T800-360h-80ZM160-80q-33 0-56.5-23.5T80-160v-360q0-33 23.5-56.5T160-600h480q33 0 56.5 23.5T720-520v360q0 33-23.5 56.5T640-80H160Zm400-603ZM400-340Z">
                </path>
            </svg>
        </button><button type="button" onclick="window.location.href='cont-cuentasnicsp.php'"
            class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
            <span>Atrás</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                <path
                    d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z">
                </path>
            </svg>
        </button></div>
    	<?php getTemplateLegacy('legacyMenuSearch'); ?>
    </div>
    <div id="bgventanamodalm" class="bgventanamodalm">
        <div id="ventanamodalm" class="ventanamodalm">
            <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                style=" width:700px; height:130px; top:200; overflow:hidden;">
            </IFRAME>
        </div>
    </div>
    <form name="form2" method="post" action="cont-cuentasaddnicsp.php">
        <table class="inicio" align="center">
            <tr>
                <td class="titulos" colspan="9">.: Agregar Cuentas</td>
                <td class="cerrar" style="width:7%;"><a onClick="location.href='cont-principal.php'">&nbsp;Cerrar</a>
                </td>
            </tr>
            <tr>
                <td class="saludo1" style="width:10%;">.: Cuenta:</td>
                <td style="width:10%;"><input type="text" name="cuenta" id="cuenta"
                        value="<?php echo $_POST['cuenta'] ?>" style="width:98%;"
                        onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                        onBlur="buscacta(event)" /><input type="hidden" value="0" name="bc" /></td>
                <td class="saludo1" style="width:13%;">.: Descripci&oacuten:</td>
                <td colspan="6"><input type="text" name="descripcion" id="descripcion"
                        value="<?php echo $_POST['descripcion'] ?>" style="width:70%;"
                        onKeyUp="return tabular(event,this)" /></td>
            </tr>
            <tr>
                <td class="saludo1">.: Naturaleza:</td>
                <td>
                    <select name="naturaleza" id="natualeza" style="width:98%;">
                        <option value="CREDITO" <?php if ($_POST['naturaleza'] == "CREDITO") {
                                                    echo "selected";
                                                } ?>>CREDITO
                        </option>
                        <option value="DEBITO" <?php if ($_POST['naturaleza'] == "DEBITO") {
                                                    echo "selected";
                                                } ?>>DEBITO
                        </option>
                    </select>
                </td>
                <td class="saludo1">.: Centro de Costo:</td>
                <td style="width:6%;">
                    <select name="cc" id="cc" style="width:95%;">
                        <option value="S" <?php if ($_POST['cc'] == "S") {
                                                echo "selected";
                                            } ?>>SI</option>
                        <option value="N" <?php if ($_POST['cc'] == "N") {
                                                echo "selected";
                                            } ?>>NO</option>
                    </select>
                </td>
                <td class="saludo1" style="width:8%;">.: Tercero:</td>
                <td style="width:6%;">
                    <select name="tercero" id="tercero" style="width:95%;">
                        <option value="S" <?php if ($_POST['tercero'] == "S") {
                                                echo "selected";
                                            } ?>>SI</option>
                        <option value="N" <?php if ($_POST['tercero'] == "N") {
                                                echo "selected";
                                            } ?>>NO</option>
                    </select>
                </td>
                <td class="saludo1" style="width:8%;">.: Tipo:</td>
                <td>
                    <select name="tipo" id="tipo" disabled style="width:30%;">
                        <option value="Mayor" <?php if ($_POST['tipo'] == "Mayor") {
                                                    echo "selected";
                                                } ?>>Mayor</option>
                        <option value="Auxiliar" <?php if ($_POST['tipo'] == "Auxiliar") {
                                                        echo "selected";
                                                    } ?>>Auxiliar
                        </option>
                    </select>
                    <input type="hidden" name="oculto" id="oculto" value="1" />
                    <input type="hidden" name="otipo" value="" />
                    <input type="hidden" name="otercero" value="" />
                    <input type="hidden" name="occ" value="" />
                    <input type="hidden" name="valfocus" id="valfocus" value="1" />
                </td>
            </tr>
        </table>
        <?php
        $oculto = $_POST['oculto'];
        $otipo = $_POST['otipo'];
        $occ = $_POST['occ'];
        $otercero = $_POST['otercero'];
        if ($_POST['oculto'] == 2) {
            $sqlr = "INSERT INTO cuentasnicsp (cuenta,nombre,naturaleza,centrocosto,tercero,tipo,estado) VALUES ('$_POST[cuenta]','$_POST[descripcion]', '$_POST[naturaleza]','$occ','$otercero','$otipo','S')";
            if (!mysqli_query($linkbd, $sqlr)) {
                echo "<script>despliegamodalm('visible','1','No se pudo ejecutar la petici�n');</script>";
            } else {
                echo "<script>despliegamodalm('visible','1','Se ha almacenado con Exito');</script>";
            }
        }
        if ($_POST['bc'] == '1') {
            $nresul = existecuentanicsp($_POST['cuenta']);
            if ($nresul != '') {
                echo "
			  	<script>
					res='$nresul';
					texaler='Esta cuenta ya existe su descripcion es '+res
					despliegamodalm('visible','2',texaler);
					document.getElementById('valfocus').value='2';
				</script>";
            } else {
                $cant = strlen($_POST['cuenta']);
                $sql = "SELECT digitos,posiciones FROM nivelesctasing WHERE estado='S' AND  posiciones=$cant";
                $res = mysqli_query($linkbd, $sql);
                $numreg = $res instanceof \mysqli_result ? mysqli_num_rows($res) : null;
                if ($numreg == 0) {
                    echo "
								<script>
									despliegamodalm('visible','2','No se puede crear cuenta... Cuenta erronea ...! ');
									document.getElementById('valfocus').value='2';
								</script>";
                } else {
                    if ($cant > 1) {
                        $sqlr = "select *from nivelesctasing where posiciones=$cant";
                        $res = mysqli_query($linkbd, $sqlr);
                        $con = $res instanceof \mysqli_result ? mysqli_fetch_row($res) : null;
                        $ncuen = substr($_POST['cuenta'], '0', $cant - $con[1]);
                        $digito = substr($_POST['cuenta'], 0, 1);
                        $resultado = existecuentanicsp($ncuen);
                        $sqlrr = "select max(posiciones) from nivelesctasing";
                        $resr = mysqli_query($linkbd, $sqlrr);
                        $r = $resr instanceof \mysqli_result ? mysqli_fetch_row($resr) : null;
                        $maxposiciones = $r[0];
                        if ($resultado != '') {
                            if ($cant < $maxposiciones) {
                                if ($digito == 2 || $digito == 3 || $digito == 4) {
                                    echo "<script>document.form2.natualeza.value='CREDITO'; </script>";
                                } else {
                                    echo "<script>document.form2.natualeza.value='DEBITO'; </script>";
                                }

                                echo "<script>document.form2.tipo.value='Mayor';document.form2.tercero.value='N';document.form2.tercero.disabled='disabled'; document.form2.descripcion.focus();document.form2.cc.value='N';document.form2.cc.disabled='disabled';</script>";
                            } else if ($cant == $maxposiciones) {
                                if ($digito == 2 || $digito == 3 || $digito == 4) {
                                    echo "<script>document.form2.natualeza.value='CREDITO'; </script>";
                                } else {
                                    echo "<script>document.form2.natualeza.value='DEBITO'; </script>";
                                }
                                echo "
										<script>
											document.form2.tercero.value='S';
											document.form2.tipo.value='Auxiliar';
											document.form2.tercero.disabled='disabled';
											document.form2.cc.disabled='disabled';
											document.form2.descripcion.focus();
										</script>";
                            }
                        } else {
                            echo "
									<script>
										despliegamodalm('visible','2','No existe cuenta mayor para crear esta cuenta');
										document.getElementById('valfocus').value='2';
									</script>";
                        }
                    } else {
                        if ($digito == 2 || $digito == 3 || $digito == 4) {
                            echo "<script>document.form2.natualeza.value='CREDITO'; </script>";
                        } else {
                            echo "<script>document.form2.natualeza.value='DEBITO'; </script>";
                        }
                        echo "<script>document.form2.tipo.value='Mayor';document.form2.tercero.value='N';document.form2.tercero.disabled='disabled';document.form2.descripcion.focus();document.form2.cc.value='N';document.form2.cc.disabled='disabled';</script>";
                    }
                }
            }
        }
        ?>
        <script type="text/javascript">
            $('#descripcion').alphanum({
                allow: '.'
            });
        </script>
        <script type="text/javascript">
            $('#cuenta').numeric({
                allowThouSep: false,
                allowDecSep: false
            });
        </script>

    </form>
    </div>
    </div>
</body>

</html>