<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
require 'comun.inc';
require 'funciones.inc';
require_once('/Controllers/PermisoMovimientoControllers.php');
require_once('/controllers/TipoMovimientoControllerTesoController.php');
require_once('/controllers/OtrosEgresosController.php');
require_once('/controllers/CentroCostoController.php');
require_once('/controllers/TesoRetencionesController.php');
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="Utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>IDEAL 10 - Tesoreria</title>
    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="css/funciones.js"></script>
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <?php titlepag(); ?>
</head>
<script>
    function despliegamodal2(_valor, scr = '') {
        var formaPago = document.form2.formaDePago.value;
        if (formaPago == '-1') {
            despliegamodalm('visible', '2', 'Falta Seleccionar la Forma de Pago.');
        } else {
            if (scr == '') {
                scr = formaPago;
            }
            if (scr == "1") {
                var url = "tesoreria/cuentas-bancarias/ventana?tipo=D&enviar=1&campos[banco]=account&campos[nbanco]=account_name&campos[cuentaBancaria]=number&campos[ter]=holder";
            }
            if (scr == "2") {
                var url = "tesoreria/cuentas-bancarias/ventana?tipo=C&enviar=1&campos[banco]=account&campos[nbanco]=account_name&campos[cuentaBancaria]=number&campos[ter]=holder";
            }
            if (scr == "3") {
                var url = "tercerosgral-ventana01.php?objeto=tercero&nobjeto=ntercero&nfoco=cc";
            }
            document.getElementById("bgventanamodal2").style.visibility = _valor;
            if (_valor == "hidden") {
                document.getElementById('ventana2').src = "";
            } else {
                document.getElementById('ventana2').src = url;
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
                <button type="button" onclick="location.href='teso-notasbancarias2.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="guardar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Guardar</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="visualizar()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
            <?php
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

            //se instancia la clase otros egresos para generar consecutivo
            $otrosEgresos = new OtrosEgresosController();
            @$_POST['numeroEgreso'] = $otrosEgresos->numeroPago;

            //se instancia la clase que consulta el centro de costo
            $centroDeCosto = new CentroCostoController();
            $centroDeCosto->generarCentroCosto();
            $centroCosto = $centroDeCosto->cc;

            //Se instancia la clase que cosulta las retenciones
            $retenciones = new TesoRetencionesController();
            //el parametro que se envia es 1 que valida la columna de terceros
            $valorbusqueda = 1;
            $nombrecampo = 'terceros';
            $retenciones->generarAllTesoRetenciones($valorbusqueda, $nombrecampo);
            $retencion = $retenciones->alltesoretenciones;

            //

            ?>
            <section class="movimiento">
                <div class="barra--titulo">
                    <h4 class="barra--titulo__h4">Otros egresos</h4>
                </div>
                <div class="form-group row">
                    <div class="col-2 subtitulos--label__movimiento">
                        <label for="" class="col-form-label label1--movimiento">Tipo de movimiento:</label>
                    </div>

                    <div class="col-3 container--crear__datos">
                        <select name="tipoMovimiento" id="tipoMovimiento" class="form-control" onChange="document.form2.submit();">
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
                            <label for="" class="col-form-label label1">Número Egreso:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" name="numeroEgreso" id="numeroEgreso" class="form-control input__num" aria-describedby="basic-addon1" value="<?php echo @$_POST['numeroEgreso']; ?>" readonly>
                        </div>
                        <div class="col-1 subtitulos--label subtitulos--label__fecha">
                            <label for="" class="col-form-label label1">Fecha:</label>
                        </div>
                        <div class="col-2 container--crear__datos container row">
                            <div class="col-9">
                                <input type="text" name="fecha" class="form-control imput--fecha" aria-describedby="basic-addon1" onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)" id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY" placeholder="DD/MM/YYYY">
                            </div>
                            <div class="col-2 container--crear__datos--a">
                                <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img src="imagenes/calendario04.png" style="width:20px;" /></a>
                            </div>
                        </div>
                        <div class="col-2 offset-1 subtitulos--label mover--derecha">
                            <label for="" class="col-form-label label1">Forma de pago:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <select name="formaDePago" id="formaDePago" class="form-control" onChange="formaDePagoSelect();">
                                <option value="-1">Seleccione...</option>
                                <option value="1" <?php if (@$_POST['formaDePago'] == '1') echo "SELECTED" ?>>Transferencia</option>
                                <option value="2" <?php if (@$_POST['formaDePago'] == '2') echo "SELECTED" ?>>Cheque</option>
                            </select>
                        </div>
                    </div>




                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Cuenta:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <div class="row">
                                <div class="col-10">
                                    <input type="text" class="form-control" name="cuentaBancaria" id="cuentaBancaria" value="<?php echo @$_POST['cuentaBancaria']; ?>" aria-describedby="basic-addon1">
                                </div>
                                <div class="col-2 container--crear__datos--a">
                                    <a onClick="despliegamodal2('visible');" tittle="Cuenta Bancaria"><img src='imagenes/find02.png' style='width:20px;' /></a>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <input type="text" name="nbanco" id="nbanco" class="form-control" value="<?php echo @$_POST['nbanco']; ?>" readonly>
                            <input type='hidden' name='banco' id='banco' value='<?php echo @$_POST['banco']; ?>' />
                            <input type='hidden' id='ter' name='ter' value='<?php echo @$_POST['ter']; ?>' />
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1" id="formaDePagoLabel"><?php echo @$_POST['formaDePagoLabel']; ?></label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" class="form-control" placeholder="0">
                        </div>
                    </div>




                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Tercero:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <div class="row">
                                <div class="col-10">
                                    <input type="text" class="form-control" aria-describedby="basic-addon1" name="tercero" id="tercero" value="<?php echo @$_POST['tercero']; ?>">
                                </div>
                                <div class="col-2 container--crear__datos--a">
                                    <a onClick="despliegamodal2('visible','3');" tittle="Tercero"><img src='imagenes/find02.png' style='width:20px;' /></a>
                                </div>
                            </div>
                        </div>
                        <div class="col-4">
                            <input type="text" class="form-control" name="ntercero" id="ntercero" value="<?php echo @$_POST['ntercero']; ?>" readonly>
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Centro de costo:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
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
                        <div class="col-6 container--crear__datos">
                            <input type="text" class="form-control" placeholder="Descripción del egreso">
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Valor a pagar:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" class="form-control input-valor" placeholder="0" readonly>
                        </div>
                    </div>

                    <div class="container row">
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Retenciones e ingresos:</label>
                        </div>
                        <div class="col-4 container--crear__datos">
                            <select name="RetencionIngreso" id="RetencionIngreso" class="form-control">
                                <option value="-1">Seleccione...</option>
                                <?php
                                for ($y = 0; $y < count(is_array($retencion ?? null) ? $retencion : []); $y++) {
                                    if ('R-' . $retencion[$y]['codigo'] == @$_POST['RetencionIngreso']) {
                                        echo "<option value='R-" . $retencion[$y]['codigo'] . "' SELECTED>" . $retencion[$y]['codigo'] . " - " . $retencion[$y]['nombre'] . "</option>";
                                    } else {
                                        echo "<option value='R-" . $retencion[$y]['codigo'] . "'>" . $retencion[$y]['codigo'] . " - " . $retencion[$y]['nombre'] . "</option>";
                                    }
                                }
                                ?>
                            </select>
                        </div>
                        <div class="col-2 subtitulos--label">
                            <label for="" class="col-form-label label1">Agregar valor:</label>
                        </div>
                        <div class="col-2 container--crear__datos">
                            <input type="text" class="form-control input-valor" placeholder="0">
                        </div>
                        <div class="col-2">
                            <em class="botonflecha" onClick="#">Agregar</em>
                        </div>
                    </div>
                </div>
            </section>
            <div id="bgventanamodal2">
                <div id="ventanamodal2">
                    <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0 style="left:500px; width:884px; height:480px; top:200;">
                    </IFRAME>
                </div>
            </div>
        </form>
    </div>
    <script src="/static/js/bootstrap.js"></script>
    </div>
    </div>
</body>

</html>