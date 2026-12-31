<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require 'comun.inc';
require 'funciones.inc';
if (session_status() === PHP_SESSION_NONE) { session_start(); }
require_once './Controllers/PermisoMovimientoControllers.php';
require_once './controllers/TipoMovimientoControllerTesoController.php';
require_once './controllers/CentroCostoController.php';
require_once './controllers/Mod_Tesoreria/NotasBancariasController.php';
require_once './controllers/Mod_Tesoreria/GastoBancarioController.php';


$mensaje = '';
//Validar si tiene permisos para modificar este documento
$user = @$_SESSION['cedulausu'];
$permisoUsuario = new PermisoMovimientoControllers(@$user);
//Funcion que consulta a la tabla de permisos con el ususario y nos trae estado "T"
$permisoUsuario->getPermisos();
$tienePermiso = $permisoUsuario->permisos;

//En caso de no tener permiso llama la funcion que llena la variable mensaje
if ($tienePermiso['estado'] == '') {
    $permisoUsuario->setMensaje();
    $mensaje = $permisoUsuario->mensaje;
} else {
    //se instancia la clase tipo de movimientos
    $tipoMovimientos = new TipoMovimientoControllerTesoController();
    //la funcion inicializar recibe dos parametros uno es codigo y el otro es el modulo
    $tipoMovimientos->obtenerTipoMovimiento('01', 3);
    $movimientos = $tipoMovimientos->tipoMov;
}

//se instancia la clase que consulta el centro de costo
$centroDeCosto = new CentroCostoController();
$centroDeCosto->generarCentroCosto();
$centroCosto = $centroDeCosto->cc;

//se instancia la clase Notas Bancarias para generar consecutivo
$notaBancaria = new NotasBancariasController();
@$_POST['numeroNota'] = $notaBancaria->getNotaBancaria();

//se instancia la clase que consulta los gastos bancarios
$gastoBancario = new GastoBancarioController();
$gastoBancos = $gastoBancario->getGastoBancario();
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="Utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>IDEAL 10 - Tesoreria</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script src="ajax/funcionesTesoreria.js"></script>
    <script type="text/javascript" src="css/funciones.js"></script>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <script type="text/javascript" src="css/sweetalert.min.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <link href="css/sweetalert.css" rel="stylesheet" type="text/css" />
</head>
<script>
    function despliegamodal2(_valor, _num) {
        document.getElementById("bgventanamodal2").style.visibility = _valor;
        if (_valor == "hidden") {
            document.getElementById('ventana2').src = "";
        } else {
            switch (_num) {
                case '1':
                    document.getElementById('ventana2').src =
                        "tesoreria/cuentas-bancarias/ventana?campos[cuentaBancaria]=number&campos[nbanco]=holder_name&campos[ccuenta_banca]=account&campos[tccuenta_banca]=holder";
                    break;
                case '2':
                    fecha = new Date();
                    document.getElementById('ventana2').src =
                        "registro-ventana04.php?objeto=rp&nobjeto=des_rp&vigencia=2019" //+ fecha.getYear();
                    break;
                case '3':
                    document.getElementById('ventana2').src =
                        "notasbancarias-ventana.php?iNota=nota_banca&iFecha=fecha";
                    break;
            }
        }
    }

    function funcionmensaje() {
        document.location.href = "teso-editanotasbancarias.php?idr=" + document.getElementById('idcomp').value;
    }

    function respuestaconsulta(pregunta) {
        switch (pregunta) {
            case "1":
                document.form2.oculto.value = 2;
                document.form2.submit();
                break;
        }
    }
</script>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
    <div class="container-fluid">
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" onclick="location.href='teso-notasbancarias.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="guardarGastoBancario()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Guardar</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                    </svg>
                </button>
                <button type="button" onclick="location.href='teso-buscanotasbancarias.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Buscar</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="mypop=window.open('teso-principal.php','','');mypop.focus()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Agenda</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M560-564v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-600q-38 0-73 9.5T560-564Zm0 220v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-380q-38 0-73 9t-67 27Zm0-110v-68q33-14 67.5-21t72.5-7q26 0 51 4t49 10v64q-24-9-48.5-13.5T700-490q-38 0-73 9.5T560-454ZM260-320q47 0 91.5 10.5T440-278v-394q-41-24-87-36t-93-12q-36 0-71.5 7T120-692v396q35-12 69.5-18t70.5-6Zm260 42q44-21 88.5-31.5T700-320q36 0 70.5 6t69.5 18v-396q-33-14-68.5-21t-71.5-7q-47 0-93 12t-87 36v394Zm-40 118q-48-38-104-59t-116-21q-42 0-82.5 11T100-198q-21 11-40.5-1T40-234v-482q0-11 5.5-21T62-752q46-24 96-36t102-12q58 0 113.5 15T480-740q51-30 106.5-45T700-800q52 0 102 12t96 36q11 5 16.5 15t5.5 21v482q0 23-19.5 35t-40.5 1q-37-20-77.5-31T700-240q-60 0-116 21t-104 59ZM280-494Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="<?php echo paginasnuevas("teso"); ?>" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nueva ventana</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0 style=" width:680px; height:110px; top:200; ">
                </IFRAME>
            </div>
        </div>
        <form method="post" name="form2" id="form2">
            <section class="movimiento">
                <div class="barra--titulo">
                    <h4 class="barra--titulo__h4">Notas Bancarias</h4>
                </div>
                <div class="form-group row">
                    <div class="col-2 subtitulos--label__movimiento">
                        <label for="" class="col-form-label label1--movimiento">Tipo de movimiento:</label>
                    </div>

                    <div class="col-3 container--crear__datos">
                        <select name="tipoMovimiento" id="tipoMovimiento" class="form-control select" onChange="document.form2.submit();">
                            <?php
                            for ($x = 0; $x < count(is_array($movimientos ?? null) ? $movimientos : []); $x++) {
                                $codigoMov = $movimientos[$x]['id'] . $movimientos[$x]['codigo'];
                                if ($codigoMov == @$_POST['tipoMovimiento']) {
                                    echo "<option value='" . $codigoMov . "' SELECTED>" . $movimientos[$x]['id'] . "" . $movimientos[$x]['codigo'] . " - " . $movimientos[$x]['descripcion'] . "</option>";
                                } else {
                                    echo "<option value='" . $codigoMov . "'>" . $movimientos[$x]['id'] . "" . $movimientos[$x]['codigo'] . " - " . $movimientos[$x]['descripcion'] . "</option>";
                                }
                            }
                            ?>
                        </select>
                        <div>
                        </div>
            </section>
            <section class="container--crear">
                <div class="form-group">
                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Num. Comprobante:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" name="numeroNota" id="numeroNota" class="form-control input__num" aria-describedby="basic-addon1" value="<?php echo @$_POST['numeroNota']; ?>" readonly>
                        </div>
                        <div class="col-1 subtitulos--label subtitulos--label__fecha">
                            <label for="" class="col-form-label label1">Fecha:</label>
                        </div>
                        <div class="col-2 container--crear__datos container row">
                            <div class="col-9">
                                <input type="text" name="fecha" value="<?php echo $_POST['fecha'] ?>" onKeyUp="return tabular(event,this)" id="fc_1198971545" title="DD/MM/YYYY" onDblClick="displayCalendarFor('fc_1198971545');" class="colordobleclik form-control imput--fecha" autocomplete="off" onChange="" readonly>


                            </div>
                            <div class="col-2 container--crear__datos--a">
                                <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                            </div>
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label23">Centro de costo:</label>
                        </div>
                        <div class="col-2 container--crear__datos label23">
                            <select name="cc" id="cc" class="form-control">
                                <option value="-1">Seleccione...</option>
                                <?php
                                for ($xx = 0; $xx < count(is_array($centroCosto ?? null) ? $centroCosto : []); $xx++) {
                                    if ($centroCosto[$xx]['id_cc'] == @$_POST['cc']) {
                                        echo "<option value='" . $centroCosto[$xx]['id_cc'] . "' SELECTED>" . $centroCosto[$xx]['id_cc'] . " - " . $centroCosto[$xx]['nombre'] . "</option>";
                                    } else {
                                        echo "<option value='" . $centroCosto[$xx]['id_cc'] . "'>" . $centroCosto[$xx]['id_cc'] . " - " . $centroCosto[$xx]['nombre'] . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                    </div>
                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Concepto:</label>
                        </div>
                        <div class="col-5 container--crear__datos">
                            <input type="text" name="concepto" id="concepto" class="form-control" placeholder="Objeto de la nota bancaria">
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Doc. Banco:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" name="docBanco" id="docBanco" class="form-control input-valor">
                        </div>
                    </div>
                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Cuenta:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <div class="row">
                                <div class="col-10">
                                    <input type="text" class="form-control" name="cuentaBancaria" id="cuentaBancaria" value="<?php echo @$_POST['cuentaBancaria']; ?>" aria-describedby="basic-addon1" readonly>
                                </div>
                                <div class="col-2 container--crear__datos--a" id="buscaCuenta">
                                    <a onClick="despliegamodal2('visible','1');" tittle="Cuenta Bancaria"><img src='imagenes/find02.png' style='width:20px;' /></a>
                                </div>
                            </div>
                        </div>
                        <div class="col-7 labelLarge">
                            <input type="text" name="nbanco" id="nbanco" class="form-control" value="<?php echo @$_POST['nbanco']; ?>" readonly>
                        </div>
                    </div>
                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Gasto Bancario:</label>
                        </div>
                        <div class="col-4 container--crear__datos">
                            <select name="gastoBancario" id="gastoBancario" class="form-control">
                                <option value="-1">Seleccione...</option>
                                <?php
                                for ($xx = 0; $xx < count(is_array($gastoBancos ?? null) ? $gastoBancos : []); $xx++) {
                                    echo "<option value='" . $gastoBancos[$xx]['tipo'] . "-" . $gastoBancos[$xx]['codigo'] . "'>" . $gastoBancos[$xx]['tipo'] . " - " . $gastoBancos[$xx]['codigo'] . " - " . $gastoBancos[$xx]['nombre'] . "</option>";
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Valor nota:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" id='valor' name='valor' class="form-control input-valor" placeholder="0">
                        </div>
                        <div class="col-2">
                            <button type="button" class="btn btn-primary" name="agregar" id="agregar" onClick="agregarDetalleGastoBancario()">
                                <i class="fas fa-arrow-circle-down"></i>
                                Agregar
                            </button>
                        </div>
                    </div>
                    <div>
                        <input type="hidden" id="nickusu" value="<?php echo $_SESSION['nickusu'] ?>">
                        <input type="hidden" id="ccuenta_banca" name="ccuenta_banca">
                        <input type="hidden" id="tccuenta_banca" name="tccuenta_banca">
                    </div>
                </div>
            </section>
            <div class="bg-white contenedor-tabla rounded overflow-auto" id="divGastosBancarios">
                <table class="table table-striped table-hover" id="tablaGastosBancarios">
                    <thead class="bg-info">
                        <tr>
                            <th scope="col">Item</th>
                            <th scope="col">Centro Costo</th>
                            <th scope="col">Doc Banco</th>
                            <th scope="col">Banco</th>
                            <th scope="col">Gasto Banco</th>
                            <th scope="col">Valor</th>
                            <th scope="col">Eliminar</th>
                        </tr>
                    </thead>
                    <tbody id="tablaGastosBancariosBody">

                    </tbody>
                </table>
            </div>
        </form>
        <div id="bgventanamodal2">
            <div id="ventanamodal2">
                <IFRAME name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                    style="left:500px; width:880px; height:480px; top:200;"></IFRAME>
            </div>
        </div>
    </div>
    </div>
</body>

</html>