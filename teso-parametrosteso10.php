<?php
/**
 * RETIRED: an older copy of teso-parametrosteso.php, which is not in the
 * menu. Parametrización > Parámetros Tesorería now lives at
 * parametrizacion/tesoreria/parametros
 * (app/Http/Controllers/Parametrizacion/Tesoreria/ParametrosTesoreriaController.php,
 * Modules\Tesoreria\Parametros). This page deleted and inserted the whole
 * tesoparametros row, which would now overwrite the primary cash box's
 * account, so it only forwards old links and bookmarks there; the code below
 * is kept only as a record.
 */
header('Location: parametrizacion/tesoreria/parametros');
exit;
?>
<?php //IDEAL10 13/01/2020 DD

/**
 * Vista Tesoreria para defición de parametros estandar
 */
require 'comun.inc';
require 'funciones.inc';
sesion();
header("Cache-control: private");
header("Content-Type: text/html;charset=utf8");
date_default_timezone_set("America/Bogota");
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>IDEAL 10 - Tesoreria</title>

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
    <link rel="stylesheet" href="css/sweetalert.css">

    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script type="text/javascript" src="ajax/funcionesTesoreria.js"></script>

    <script type="text/javascript" src="bootstrap/js/bootstrap.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <script type="text/javascript" src="bootstrap/numeral/numeral.min.js"></script>
    <script type="text/javascript" src="bootstrap/numeral/locales.min.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'teso']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'teso']); ?>
    <div class="container-fluid">
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" onclick="location.href='teso-parametrosteso.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="guardarParametrosTesoreria(arrayIdTeso, arrayParametrosTeso)" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Guardar</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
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
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        <section class="section-header-gb">
            <div class="card">
                <nav class="nav nav-fill m-1">
                    <div class="nav nav-tabs" id="nav-tab" role="tablist">
                        <a class="nav-item nav-link btn-primary text-white active" id="nav-teso-tab" data-toggle="tab"
                            href="#nav-teso" role="tab" aria-controls="nav-teso" aria-selected="true">Tesoreria</a>
                        <a class="nav-item nav-link btn-primary text-white" id="nav-pre-tab" data-toggle="tab"
                            href="#nav-pre" role="tab" aria-controls="nav-pre" aria-selected="false">Predial</a>
                        <a class="nav-item nav-link btn-primary text-white" id="nav-ica-tab" data-toggle="tab"
                            href="#nav-ica" role="tab" aria-controls="nav-ica" aria-selected="false">Industria y
                            Comercio</a>
                    </div>
                </nav>
                <div class="tab-content" id="nav-tabContent">
                    <div class="tab-pane fade show active" id="nav-teso" role="tabpanel" aria-labelledby="nav-teso-tab">
                        <div class="card">
                            <div class="row my-1 mx-1 titulo-gb">
                                <div class="col-md-10 col-sm-10 col-10 pt-1">
                                    <span class="pl-1 text-white">.: Parametrización Tesoreria</span>
                                </div>
                            </div>
                            <div class="form m-1">
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Tesorero</label>
                                    </div>
                                    <div class="col-md-3 col-sm-3 col-3 px-1">
                                        <div class="input-group">
                                            <input class="form-control" type="text" id="cc_terorero" name="cc_terorero">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary"
                                                    onClick="despliegamodal2('visible','1');">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 -col-sm-3 col-3 px-1">
                                        <input class="form-control w-100" type="text" id="nombreteso" name="nombreteso"
                                            disabled>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Contabiliza Retenciones</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="conta_pago" name="conta_pago">
                                            <option value="">Seleccione ...</option>
                                            <option value="1">Cuentas por pagar</option>
                                            <option value="2">Egresos</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cuenta Traslado Bancarios</label>
                                    </div>
                                    <div class="col-md-3 col-sm-3 col-3 px-1">
                                        <div class="input-group">
                                            <input class="form-control" type="text" id="cuentatraslado"
                                                name="cuentatraslado">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary"
                                                    onClick="despliegamodal2('visible','2');">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 -col-sm-3 col-3 px-1">
                                        <input class="form-control w-100" type="text" id="ncuentatraslado"
                                            name="ncuentatraslado" disabled>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Tarifa Minima Industria</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <input class="form-control w-100" type="text" id="tmindustria"
                                            name="tmindustria">
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cuenta a Miles</label>
                                    </div>
                                    <div class="col-md-3 col-sm-3 col-3 px-1">
                                        <div class="input-group">
                                            <input class="form-control" type="text" id="cuentamil" name="cuentamil">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary"
                                                    onClick="despliegamodal2('visible','3');">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 -col-sm-3 col-3 px-1">
                                        <input class="form-control w-100" type="text" id="ncuentamil" name="ncuentamil"
                                            disabled>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Nota Bancaria con Rp</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="notabancariarp" name="notabancariarp">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cuenta Caja</label>
                                    </div>
                                    <div class="col-md-3 col-sm-3 col-3 px-1">
                                        <div class="input-group">
                                            <input class="form-control" type="text" id="cuentacaja" name="cuentacaja">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary"
                                                    onClick="despliegamodal2('visible','4');">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 -col-sm-3 col-3 px-1">
                                        <input class="form-control w-100" type="text" id="ncuentacaja"
                                            name="ncuentacaja" disabled>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Imprimir Beneficiario</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="impbeneficiario" name="impbeneficiario">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Imprimir (S)</option>
                                            <option value="N">No Imprimir (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cuenta Caja Menor</label>
                                    </div>
                                    <div class="col-md-3 col-sm-3 col-3 px-1">
                                        <div class="input-group">
                                            <input class="form-control" type="text" id="cuentacajamenor"
                                                name="cuentacajamenor">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary"
                                                    onClick="despliegamodal2('visible','5');">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 -col-sm-3 col-3 px-1">
                                        <input class="form-control w-100" type="text" id="ncuentacajamenor"
                                            name="ncuentacajamenor" disabled>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Imprimir Tesorero</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="imptesorero" name="imptesorero">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Imprimir (S)</option>
                                            <option value="N">No Imprimir (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cuenta Puente</label>
                                    </div>
                                    <div class="col-md-3 col-sm-3 col-3 px-1">
                                        <div class="input-group">
                                            <input class="form-control" type="text" id="cuentapuente"
                                                name="cuentapuente">
                                            <div class="input-group-append">
                                                <button class="btn btn-primary"
                                                    onClick="despliegamodal2('visible','6');">
                                                    <i class="fas fa-search"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="col-md-3 -col-sm-3 col-3 px-1">
                                        <input class="form-control w-100" type="text" id="ncuentapuente"
                                            name="ncuentapuente" disabled>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Imprimir Alcalde</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="impalcalde" name="impalcalde">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Imprimir (S)</option>
                                            <option value="N">No Imprimir (N)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="nav-pre" role="tabpanel" aria-labelledby="nav-pre-tab">
                        <div class="card">
                            <div class="row my-1 mx-1 titulo-gb">
                                <div class="col-md-10 col-sm-10 col-10 pt-1">
                                    <span class="pl-1 text-white">.: Parametrización Predial</span>
                                </div>
                            </div>
                            <div class="form m-1">
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Ingreso Recibo de Caja</label>
                                    </div>
                                    <div class="col-md-6 col-sm-6 col-6 px-1">
                                        <select class="form-control w-100" id="ingresos" name="ingresos"></select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Aplicar Cobro Recibo Caja Fijo</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="cobrorecibo" name="cobrorecibo">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Aplicar Norma Predial</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="aplicapredial" name="aplicapredial">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Interes Predial</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="interespredial" name="interespredial">
                                            <option value="">Seleccione ...</option>
                                            <option value="inicioanio">Inicio año</option>
                                            <option value="finalincentivo">Final de descuento incentivo</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Descuento en Vigencias Ant.</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="descuento_deuda" name="descuento_deuda">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Base Sobretasa Bomberil</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="basepredial" name="basepredial">
                                            <option value="">Seleccione ...</option>
                                            <option value="1">Base Avaluo Predio</option>
                                            <option value="2">Base Predial</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Base Sobretasa Ambiental</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="basepredialamb" name="basepredialamb">
                                            <option value="">Seleccione ...</option>
                                            <option value="1">Base Avaluo Predio</option>
                                            <option value="2">Base Predial</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cobrar Impuesto Bomberil</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="bomberil" name="bomberil">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Aplicar Desc Intereses</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="aplicadescint" name="aplicadescint">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Vigencia Max Desc Intereses</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <input class="form-control w-100" type="text" id="vigmaxdescint"
                                            name="vigmaxdescint">
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">% Desc Intereses</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <input class="form-control w-100" type="text" id="porcdescint"
                                            name="porcdescint">
                                    </div>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Años Prescripción Predial</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <input class="form-control w-100" type="text" id="age_prespred"
                                            name="age_prespred">
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Valor Recibo de Caja</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <input class="form-control w-100" type="text" id="recibovalor"
                                            name="recibovalor">
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Ingreso Alumbrado</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="ingresos_alumbrado"
                                            name="ingresos_alumbrado">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="form-inline">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Cobro Alumbrado Publico</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="cobro_alumbrado" name="cobro_alumbrado">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplicar (S)</option>
                                            <option value="N">No Aplicar (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Valor Cobro Alumbrado Publico</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <input class="form-control w-100" type="text" id="valor_alumbrado"
                                            name="valor_alumbrado">
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label>Valor por mil sobre el avaluo</label>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade " id="nav-ica" role="tabpanel" aria-labelledby="nav-ica-tab">
                        <div class="card">
                            <div class="row my-1 mx-1 titulo-gb">
                                <div class="col-md-10 col-sm-10 col-10 pt-1">
                                    <span class="pl-1 text-white">.: Parametrización Industria y Comercio</span>
                                </div>
                            </div>
                            <div class="card m-2">
                                <div class="card-header py-0 my-1 mx-1 titulo-gb">
                                    <span class="pl-1 text-white">Descuentos</span>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Industria y Comercio</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="desindustria" name="desindustria">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplica Descuento (S)</option>
                                            <option value="N">Sin Descuento (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Avisos y Tablero</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="desavisos" name="desavisos">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplica Descuento (S)</option>
                                            <option value="N">Sin Descuento (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Bomberil</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="desbomberil" name="desbomberil">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplica Descuento (S)</option>
                                            <option value="N">Sin Descuento (N)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                            <div class="card m-2">
                                <div class="card-header py-0 my-1 mx-1 titulo-gb">
                                    <span class="pl-1 text-white">Intereses Mora</span>
                                </div>
                                <div class="form-inline mb-2">
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Industria y Comercio</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="intindustria" name="intindustria">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplica Interes (S)</option>
                                            <option value="N">Sin Interes (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Avisos y Tablero</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="intavisos" name="intavisos">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplica Interes (S)</option>
                                            <option value="N">Sin Interes (N)</option>
                                        </select>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <label class="etiqueta-gb py-1">Bomberil</label>
                                    </div>
                                    <div class="col-md-2 col-sm-2 col-2 px-1">
                                        <select class="form-control w-100" id="intbomberil" name="intbomberil">
                                            <option value="">Seleccione ...</option>
                                            <option value="S">Aplica Interes (S)</option>
                                            <option value="N">Sin Interes (N)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
    </div>
    </section>
    </div>
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                style="left:500px; width:880px; height:480px; top:200;"></IFRAME>
        </div>
    </div>
    </div>
    </div>
</body>
<script type="text/javascript">
    var arrayIdTeso = [
        'cc_terorero',
        'age_prespred',
        'nombreteso',
        'cuentatraslado',
        'tmindustria',
        'bomberil',
        'impbeneficiario',
        'interespredial',
        'cuentacaja',
        'conta_pago',
        'imptesorero',
        'impalcalde',
        'cuotas',
        'desindustria',
        'desavisos',
        'desbomberil',
        'intindustria',
        'intavisos',
        'intbomberil',
        'cuentapuente',
        'cuentacajamenor',
        'notabancariarp'
    ];
    var arrayParametrosTeso = ['TESOINGRESOS', 'BASE_PREDIAL', 'BASE_PREDIALAMB', 'NORMA_PREDIAL', 'COBRO_RECIBOS',
        'CUENTA_MILES', 'DESC_INTERESES', 'CUENTA_TRASLADO', 'DESCUENTO_CON_DEUDA', 'COBRO_ALUMBRADO', 'TESOPARAMETROS'
    ];
    var cuentas = ['cuentatraslado', 'cuentamil', 'cuentacaja', 'cuentacajamenor', 'cuentapuente'];
    /**@abstract
     * Función de carga automatica
     * Carga de parametros de tesoreria
     */
    $(document).ready(function() {
        numeral.locale('es');
        buscarParametrosTesoreria(arrayParametrosTeso, llenarParametros);
        $('#tmindustria').on('keyup', function(element) {
            this.value = numeral(this.value).format('$0,0');
        });
    });

    /**@abstract
     * Función para llenar parametros tesoreria
     */
    var llenarParametros = function(datos) {
        if (Object.entries(datos).length !== 0) {
            for (const parametro in datos) {
                if (datos[parametro])
                    switch (parametro) {
                        case 'TESOPARAMETROS':
                            for (let i = 0; i < arrayIdTeso.length; i++)
                                $('#' + arrayIdTeso[i]).val(datos[parametro][arrayIdTeso[i]]);
                            break;
                        case 'TESOINGRESOS':
                            var ingresos = datos[parametro];
                            for (let i = 0; i < ingresos.length; i++) {
                                let $option = $('<option />', {
                                    text: ingresos[i]['codigo'].zfill(2) + ' - ' + ingresos[i]['nombre'],
                                    value: ingresos[i]['codigo'].zfill(2)
                                });
                                $('#ingresos').append($option);
                            }
                            $('#ingresos').prepend($('<option />', {
                                text: 'Seleccione',
                                value: 0,
                                selected: true
                            }));
                        case 'BASE_PREDIAL':
                            $('#basepredial').val(datos[parametro]['valor_inicial']);
                            break
                        case 'BASE_PREDIALAMB':
                            $('#basepredialamb').val(datos[parametro]['valor_inicial']);
                            break;
                        case 'COBRO_RECIBOS':
                            $('#ingresos').val(datos[parametro]['valor_inicial']);
                            $('#recibovalor').val(datos[parametro]['valor_final']);
                            $('#cobrorecibo').val(datos[parametro]['tipo']);
                            break;
                        case 'CUENTA_MILES':
                            $('#cuentamil').val(datos[parametro]['valor_inicial']);
                            break;
                        case 'DESC_INTERESES':
                            $('#vigmaxdescint').val(datos[parametro]['valor_inicial']);
                            $('#porcdescint').val(datos[parametro]['valor_final']);
                            $('#aplicadescint').val(datos[parametro]['tipo']);
                            break;
                        case 'NORMA_PREDIAL':
                            $('#aplicapredial').val(datos[parametro]['valor_inicial']);
                            break;
                        case 'DESCUENTO_CON_DEUDA':
                            $('#descuento_deuda').val(datos[parametro]['valor_inicial']);
                            break;
                        case 'COBRO_ALUMBRADO':
                            $('#ingresos_alumbrado').val(datos[parametro]['valor_inicial']);
                            $('#valor_alumbrado').val(datos[parametro]['valor_final']);
                            $('#cobro_alumbrado').val(datos[parametro]['tipo']);
                            break;
                    }
            }
            var cuentas_parametros = [];
            for (const cuenta of cuentas)
                cuentas_parametros[cuenta] = $('#' + cuenta).val();
            buscarCuentasTesoreria(cuentas_parametros, llenarCuentasParametros);
        }
    }

    /**@abstract
     * Función para llenar cuentas parametros tesoreria
     */
    var llenarCuentasParametros = function(datos) {
        if (Object.entries(datos).length !== 0) {
            for (const cuenta of cuentas)
                if (datos[cuenta])
                    $('#n' + cuenta).val(datos[cuenta]['nombre']);
        }
    }

    /**@abstract
     * Despliega ventana emergente de parametros teso heredada
     */
    var despliegamodal2 = function(_valor, _num) {
        document.getElementById("bgventanamodal2").style.visibility = _valor;
        if (_valor == "hidden") {
            document.getElementById('ventana2').src = "";
        } else {
            switch (_num) {
                case '1':
                    document.getElementById('ventana2').src =
                        "tercerosgral-ventana01.php?objeto=cc_terorero&nobjeto=nombreteso";
                    break;
                case '2':
                    document.getElementById('ventana2').src =
                        "cuentasgral-ventana02.php?objeto=cuentatraslado&nobjeto=ncuentatraslado";
                    break;
                case '3':
                    document.getElementById('ventana2').src =
                        "cuentasgral-ventana02.php?objeto=cuentamil&nobjeto=ncuentamil";
                    break;
                case '4':
                    document.getElementById('ventana2').src =
                        "cuentasgral-ventana02.php?objeto=cuentacaja&nobjeto=ncuentacaja";
                    break;
                case '5':
                    document.getElementById('ventana2').src =
                        "cuentasgral-ventana02.php?objeto=cuentacajamenor&nobjeto=ncuentacajamenor";
                    break;
                case '6':
                    document.getElementById('ventana2').src =
                        "cuentasgral-ventana02.php?objeto=cuentapuente&nobjeto=ncuentapuente";
                    break;
            }
        }
    }
</script>

</html>