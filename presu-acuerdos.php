<?php
require_once __DIR__.'/vendor/autoload.php';
App\Http\LoginRequired::check();
//IDEAL10 10/12/19 DD
header("Cache-control: private");
header("Content-Type: text/html;charset=utf8");
date_default_timezone_set("America/Bogota");
require 'comun.inc';
require 'funciones.inc';
sesion();
ini_set('display_errors', 1);

$_POST['fecha'] = date("d/m/Y");
$_POST['vigencia'] = vigencia_usuarios($_SESSION['cedulausu']);
$_POST['valor_adicion'] = 0;
$_POST['valor_reduccion'] = 0;
$_POST['valor_traslado'] = 0;
$_POST['valor_inicial'] = 0;
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>IDEAL 10 - Presupuesto</title>

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/style.css?<?php echo filemtime('css/style.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
    <link rel="stylesheet" href="css/sweetalert.css">

    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="ajax/funcionesPresupuesto.js"></script>

    <script type="text/javascript" src="bootstrap/js/bootstrap.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <?php titlepag(); ?>
</head>

<body>
    <div class="d-flex" style="height:100vh">
    <?php getTemplateLegacy('legacySidebar', ['modulo' => 'presu']); ?>
    <div class="w-100 content-display">
    <?php getTemplateLegacy('legacyHeader', ['modulo' => 'presu']); ?>
    <div class="container-fluid">
            <div class="justify-between bg-white group-btn border-top gap-1 me-2 ms-2 mt-2 p-2 border-radius shadow" id="newNavStyle">
            	<div class="d-flex">
                <button type="button" onclick="location.href='presu-acuerdos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="guardarAcuerdos()" id="btn_guardar" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Guardar</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M840-680v480q0 33-23.5 56.5T760-120H200q-33 0-56.5-23.5T120-200v-560q0-33 23.5-56.5T200-840h480l160 160Zm-80 34L646-760H200v560h560v-446ZM480-240q50 0 85-35t35-85q0-50-35-85t-85-35q-50 0-85 35t-35 85q0 50 35 85t85 35ZM240-560h360v-160H240v160Zm-40-86v446-560 114Z"></path>
                    </svg>
                </button>
                <button type="button" onclick="location.href='presu-buscaracuerdos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                <button type="button" onClick="mypop=window.open('presu-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nueva ventana</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                    </svg>
                </button>
                <button type="button" id="btn_atras" onclick="location.href='presu-buscaracuerdos.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Atrás</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                    </svg>
                </button>
            </div>
            	<?php getTemplateLegacy('legacyMenuSearch'); ?>
            </div>
        <div id="bgventanamodalm" class="bgventanamodalm">
            <div id="ventanamodalm" class="ventanamodalm">
                <IFRAME src="" name="ventanam" marginWidth=0 marginHeight=0 frameBorder=0 id="ventanam" frameSpacing=0
                    style=" width:680px; height:110px; top:200; ">
                </IFRAME>
            </div>
        </div>
        <section class="section-header-gb">
            <div class="card">
                <div class="row my-1 mx-1 titulo-gb">
                    <div class="col-md-10 col-sm-10 col-10 pt-1">
                        <span class="pl-1 text-white">.: Agregar Acto Administrativo</span>
                    </div>
                    <div class="col-md-2 col-sm-2 col-2 text-right p-0">
                        <a href="presu-principal.php">
                            <button type="button" class="btn btn-sm btn-outline-light font-weight-bolder">
                                <i class="fas fa-times-circle"></i>
                                <span class="ml-1">Cerrar</span>
                            </button>
                        </a>
                    </div>
                </div>
                <form class="mb-1" onsubmit="return false;">
                    <div class="form-inline mb-2">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Fecha:</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-2 px-0">
                            <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>"
                                class="form-control imput--fecha" aria-describedby="basic-addon1"
                                onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                                id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"
                                placeholder="DD/MM/YYYY">
                            <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img
                                    src="imagenes/calendario04.png" style="width:20px;" /></a>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Tipo acto:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-1">
                            <select class="form-control w-100" id="tipo_acto_adm">
                                <option value="0" <?php if (@$_POST['tipo_acto_adm'] == "0") {
                                                        echo "selected";
                                                    } ?>>
                                    Seleccione</option>
                                <option value="1" <?php if (@$_POST['tipo_acto_adm'] == "1") {
                                                        echo "selected";
                                                    } ?>>Por
                                    acuerdo</option>
                                <option value="2" <?php if (@$_POST['tipo_acto_adm'] == "2") {
                                                        echo "selected";
                                                    } ?>>Por
                                    resolución</option>
                                <option value="3" <?php if (@$_POST['tipo_acto_adm'] == "3") {
                                                        echo "selected";
                                                    } ?>>Por
                                    decreto</option>
                            </select>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Número:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <input class="form-control w-100" type="text" id="numero"
                                value="<?php echo @$_POST['numero'] ?>">
                        </div>
                    </div>
                    <div class="form-inline mb-1">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Acto Adtvo:</label>
                        </div>
                        <div class="col-md-6 col-sm-6 col-6 px-0">
                            <input class="form-control w-100" type="text" id="acuerdo"
                                value="<?php echo @$_POST['acuerdo'] ?>">
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Tipo acuerdo:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <select class="form-control w-100" id="tipo_acuerdo">
                                <option value="I" <?php if (@$_POST['tipo_acuerdo'] == "I") {
                                                        echo "selected";
                                                    } ?>>Inicial
                                </option>
                                <option value="M" <?php if (@$_POST['tipo_acuerdo'] == "M") {
                                                        echo "selected";
                                                    } ?>>
                                    Modificación</option>
                            </select>
                        </div>
                    </div>
                    <div class="form-inline mb-1" id="form_ini">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Vlr inicial:</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-0">
                            <input class="form-control" type="text" id="valor_inicial"
                                value="<?php echo $_POST['valor_inicial'] ?>"
                                onKeyPress="javascript:return solonumeros(event)">
                        </div>
                        <div class="col-md-2 col-xs-2 col-2">
                            <button class="btn btn-primary w-100" id="btn_guardar" onClick="guardarAcuerdos()">
                                <i class="fas fa-save"></i>
                                Guardar
                            </button>
                        </div>
                    </div>
                    <div class="form-inline mb-1" id="form_mod" hidden>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Vlr adición:</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-0">
                            <input class="form-control" type="text" id="valor_adicion"
                                value="<?php echo $_POST['valor_adicion'] ?>"
                                onKeyPress="javascript:return solonumeros(event)">
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Vlr reducción:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <input class="form-control" type="text" id="valor_reduccion"
                                value="<?php echo $_POST['valor_reduccion'] ?>"
                                onKeyPress="javascript:return solonumeros(event)">
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Vlr traslados:</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-0">
                            <input class="form-control" type="text" id="valor_traslado"
                                value="<?php echo $_POST['valor_traslado'] ?>"
                                onKeyPress="javascript:return solonumeros(event)">
                        </div>
                        <div class="col-md-2 col-xs-2 col-2">
                            <button class="btn btn-primary w-100" id="btn_guardar" onClick="guardarAcuerdos()">
                                <i class="fas fa-save"></i>
                                Guardar
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </section>
    </div>
    </div>
    </div>
</body>
<script type="text/javaScript">
    $(function() {
	var parameters = getParameters();
    if (parameters['type'] == 'edit' || parameters['type'] == 'view') {
        buscarAcuerdos({
			consecutivo: -1,
            id_acuerdo: parameters['id'],
            tipo_acto: parameters['type_act'],
            fecha: parameters['date'],
        }, llenarFormulario);
    }

	$('#numero').blur(validaAcuerdo);
	$('#fc_1198971545').blur(validaAcuerdo);
	$('#tipo_acto_adm').change(validaAcuerdo);
    $('#tipo_acuerdo').change(function() {
        changeTipoAcuerdo(this);
    });
});

var getParameters = function() {
    var $_GET = {};
    var args = location.search.substr(1).split(/&/);
    for (var i = 0; i < args.length; ++i) {
        var tmp = args[i].split(/=/);
        if (tmp[0] != "")
            $_GET[decodeURIComponent(tmp[0])] = decodeURIComponent(tmp.slice(1).join("").replace("+", " "));
    }
    return $_GET;
}

var validaAcuerdo = function(element){
	buscarAcuerdos({
            consecutivo: $('#numero').val(),
            tipo_acto: $('#tipo_acto_adm').val(),
            fecha: $("#fc_1198971545").val().split('/')[2]
        }, function(datos){
			if(datos.length == 1)
			$('#numero').val('');
		});
}

var changeTipoAcuerdo = function(element) {
    if ($(element).val() == 'I') {
        $('#form_ini').attr('hidden', false);
        $('#form_mod').attr('hidden', true);
    } else if ($(element).val() == 'M') {
        $('#form_ini').attr('hidden', true);
        $('#form_mod').attr('hidden', false);
    }
}

var llenarFormulario = function(datos) {
    var acto_adm = datos[0];
	var fecha = acto_adm['fecha'].split('-');

	$("#numero").attr('disabled',true);
	$("[id='btn_atras']").attr('hidden',false);

	$("#fc_1198971545").val(fecha[2] + "/" + fecha[1] + "/" + fecha[0]);
	$("#tipo_acto_adm").val(acto_adm['tipo_acto_adm']);
	$("#numero").val(acto_adm['consecutivo']);
	$("#acuerdo").val(acto_adm['numero_acuerdo']);

	if(type_get == 'view'){
		$("[id='btn_guardar']").attr('hidden',true);
		$("#fc_1198971545").attr('disabled',true);
		$("#tipo_acto_adm").attr('disabled',true);
		$("#acuerdo").attr('disabled',true);
		$("#tipo_acuerdo").attr('disabled',true);
		$("#valor_inicial").attr('disabled',true);
		$("#valor_adicion").attr('disabled',true);
		$("#valor_reduccion").attr('disabled',true);
		$("#valor_traslado").attr('disabled',true);
	} else if(type_get == 'edit')
		$("#tipo_acto_adm").attr('disabled', $("#tipo_acto_adm").val() != '0'? true: false);

    switch (acto_adm['tipo']) {
        case 'I':
            $("#tipo_acuerdo").val(acto_adm['tipo']);
            $("#valor_inicial").val(acto_adm['valorinicial']);
            break;
        case 'M':
            $("#tipo_acuerdo").val(acto_adm['tipo']);
            $("#valor_adicion").val(acto_adm['valoradicion']);
            $("#valor_reduccion").val(acto_adm['valorreduccion']);
            $("#valor_traslado").val(acto_adm['valortraslado']);
            break;
    }
    changeTipoAcuerdo($("#tipo_acuerdo"));
}
<?php $type = @$_GET['type'];
$id = @$_GET['id']; ?>
var type_get = '<?php echo $type; ?>';
var id_get = '<?php echo $id; ?>';
</script>

</html>