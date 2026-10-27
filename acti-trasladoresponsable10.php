<?php //IDEAL10 17/12/19 DD

/**
 * Vista Control de activos para el traslado de responsable del activo físico
 * Se define fecha actual
 * Se realiza busqueda del consecutivo del traslado
 */
require 'comun.inc';
require 'funciones.inc';
session_start();
header("Cache-control: private");
date_default_timezone_set("America/Bogota");

@$_POST['fecha'] = date("d/m/Y");
@$_POST['num_comp'] = selconsecutivo('actitraslados_resp', 'id');
?>
<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>:: IDEAL 10 - Control de activos</title>

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
    <link rel="stylesheet" href="bootstrap/datatables/dataTables.bootstrap4.min.css">
    <link rel="stylesheet" href="css/sweetalert.css">

    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>

    <script type="text/javascript" src="bootstrap/js/bootstrap.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <script type="text/javascript" src="bootstrap/datatables/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="bootstrap/datatables/dataTables.bootstrap4.min.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <script type="text/javascript" src="ajax/funcionesControlActivos.js"></script>
    <?php titlepag(); ?>
</head>

<body>
    <div class="container-fluid">
        <table>
            <tr>
                <script>
                    barra_imagenes("acti");
                </script>
                <?php cuadro_titulos(); ?>
            </tr>
            <tr><?php menu_desplegable("acti"); ?></tr>
        </table>
            <div class="bg-white group-btn p-1">
                <button type="button" onclick="location.href='acti-trasladoresponsable10.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="guardarTrasladoResponsable()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                <button type="button" onClick="mypop=window.open('acti-principal.php','','');mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nueva ventana</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M320-120v-80h80v-80H160q-33 0-56.5-23.5T80-360v-400q0-33 23.5-56.5T160-840h640q33 0 56.5 23.5T880-760v400q0 33-23.5 56.5T800-280H560v80h80v80H320ZM160-360h640v-400H160v400Zm0 0v-400 400Z"></path>
                    </svg>
                </button>
                <button type="button" onclick="location.href='acti-gestiondelosactivos.php'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                    <span>Atr&aacute;s</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                    </svg>
                </button>
            </div>
        <section class="section-header-gb mb-1">
            <div class="card">
                <div class="row my-1 mx-1 titulo-gb">
                    <div class="col-md-10 col-sm-10 col-10 pt-1">
                        <span class="pl-1 text-white">.: Agregar Traslado de Responsable </span>
                    </div>
                    <div class="col-md-2 col-sm-2 col-2 text-right p-0">
                        <a href="acti-principal.php">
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
                            <label class="etiqueta-gb py-1">Comprobante</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-0">
                            <input class="form-control" type="text" id="num_comp"
                                value="<?php echo @$_POST['num_comp'] ?>"
                                onKeyPress="javascript:return solonumeros(event)" disabled>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Fecha:</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-0">
                            <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>"
                                class="form-control imput--fecha" aria-describedby="basic-addon1"
                                onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                                id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"
                                placeholder="DD/MM/YYYY">
                            <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img
                                    src="imagenes/calendario04.png" style="width:20px;" /></a>
                        </div>
                    </div>
                    <div class="form-inline mb-1">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Número activo</label>
                        </div>
                        <div class="col-md-3-col-sm-3 col-3 px-1">
                            <div class="input-group">
                                <input class="form-control" type="text" id="num_act" name="num_act"
                                    value="<?php echo @$_POST['num_act'] ?>" onblur="buscarDatosActivo(this)">
                                <div class=" input-group-append">
                                    <button class="btn btn-primary" onClick="despliegamodal2('visible','1');">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Descripción</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="desc_act" name="desc_act"
                                value="<?php echo @$_POST['desc_act'] ?>" disabled>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Centro costo</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="ccosto_act" name="ccosto_act"
                                value="<?php echo @$_POST['ccosto_act'] ?>" disabled>
                        </div>
                    </div>
                    <div class="form-inline mb-1">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Origen</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="resp_act"
                                value="<?php echo @$_POST['resp_act'] ?>" disabled>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Nombre</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="nom_resp_act" disabled>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Estado actual</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="estado_act">
                        </div>
                    </div>

                    <div class="form-inline mb-1">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Destino</label>
                        </div>
                        <div class="col-md-3-col-sm-3 col-3 px-1">
                            <div class="input-group">
                                <input class="form-control" type="text" id="tercero" name="tercero"
                                    value="<?php echo @$_POST['tercero'] ?>" disabled>
                                <div class="input-group-append">
                                    <button class="btn btn-primary" onClick="despliegamodal2('visible','2');">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Nombre</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="ntercero" name="ntercero" disabled>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Motivo</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="motivo_act">
                        </div>
                    </div>
                </form>
            </div>
            <input type="hidden" name="codfun" id="codfun" value="<?php echo $_POST['codfun'] ?>" />
            <form id="formPDF" method="POST" action="pdfactitraslado.php" target="_BLANK" hidden>
                <input type="hidden" name="codusu" id="codusu" value="<?php echo $_SESSION['cedulausu'] ?>" />
                <input type="hidden" name="idtras" id="idtras" />
            </form>
        </section>
        <section class="section-header-gb" id="section_history">
            <div class="card">
                <div class="row my-1 mx-1 titulo-gb">
                    <div class="col-md-12 col-sm-12 col-12 d-inline-flex text-white font-weight-bolder">
                        <span class="pl-1">.: Historial del activo</span>
                    </div>
                </div>
                <div class="card-body">
                    <div>
                        <table class="table table-sm table-hover" id="dataTable" cellspacing="0">
                            <thead>
                                <tr>
                                    <th scope="col">#</th>
                                    <th scope="col">Activo</th>
                                    <th scope="col">Fecha</th>
                                    <th scope="col">Elaborador</th>
                                    <th scope="col">Origen</th>
                                    <th scope="col">Destino</th>
                                    <th scope="col">Estado</th>
                                    <th scope="col">Motivo</th>
                                    <th scope="col">Operaciones</th>
                                </tr>
                            </thead>
                        </table>
                    </div>
                </div>
            </div>
        </section>
    </div>
    <div id="bgventanamodal2">
        <div id="ventanamodal2">
            <IFRAME src="" name="buster" marginWidth=0 marginHeight=0 frameBorder=0 id="ventana2" frameSpacing=0
                style="left:500px; width:880px; height:480px; top:200;"></IFRAME>
        </div>
    </div>
</body>
<script>
    /**@abstract
     * Función de carga automatica
     * Carga de parametros de control
     */
    $(document).ready(function() {
        buscarParametrosControlActivos(llenarParametros);
    });

    /**@abstract
     * Función para llenar parametros del almacenista
     */
    var datos_almacenista = null;
    var llenarParametros = function(datos) {
        if (datos['id'])
            datos_almacenista = datos;
    }

    /**@abstract
     * Despliega ventana emergente heredada
     * Se despliega ventana de activos
     * Se despliega ventana de funcionarios
     */
    var despliegamodal2 = function(_valor, _num) {
        document.getElementById("bgventanamodal2").style.visibility = _valor;
        if (_valor == "hidden") {
            document.getElementById('ventana2').src = "";
        } else {
            switch (_num) {
                case '1':
                    document.getElementById('ventana2').src =
                        "cargaactivos-ventana01.php?iPlaca=num_act&iNombre=desc_act&iCCosto=ccosto_act";
                    break;
                case '2':
                    document.getElementById('ventana2').src =
                        "cargafuncionarios-ventana04.php?objeto=tercero&vcodfun=codfun&ntobjeto=ntercero";
                    break;
            }
        }
    }

    /**@abstract
     * Función para buscar datos del activo
     * Se realiza busqueda del tercero asignado
     * Se realiza busqueda del historial del activo físico
     */
    var buscarDatosActivo = function(element) {
        buscarTerceroActivo({
            id: element.value
        }, asignarTerceroActivo);
        buscarHistorialActivo({
            id: element.value
        }, cargarDatosTabla);
    }

    /**@abstract
     * Función para asignar responsable
     * Se evaluar, si existe registro del responsable se asigna
     * En caso contrario se asigna el almacenista por defecto
     */
    var asignarTerceroActivo = function(...args) {
        var argument = JSON.parse(args[0]);
        if (argument) {
            $("#resp_act").val(argument['codter']);
            $("#nom_resp_act").val(argument['nomter']);
            $("#codfun").val(argument['codfun']);
        } else if (datos_almacenista) {
            $("#resp_act").val(datos_almacenista['cc_almacenista']);
            $("#nom_resp_act").val(datos_almacenista['nom_almacenista']);
        }
    }

    /**@abstract
     * Función para cargar información el tabla de historial
     */
    var dataTable = null;
    var cargarDatosTabla = function(...args) {
        var argument = JSON.parse(args);
        if (argument.length == 0 && dataTable) {
            dataTable.destroy();
            $('#dataTable > tbody').empty();
        } else if (argument.length) {
            dataTable = $('#dataTable').DataTable({
                data: argument,
                paging: false,
                scrollY: '155px',
                scrollCollapse: true,
                bFilter: false,
                order: [
                    [2, "asc"]
                ],
                language: {
                    "emptyTable": "No hay datos disponibles en la tabla.",
                    "info": "Del _START_ al _END_ de _TOTAL_ ",
                    "infoEmpty": "Mostrando 0 registros de un total de 0.",
                    "infoFiltered": "(filtrados de un total de _MAX_ registros)",
                    "infoPostFix": "(traslados)",
                    "lengthMenu": "Mostrar _MENU_ registros",
                    "loadingRecords": "Cargando...",
                    "processing": "Procesando...",
                    "search": "Buscar:",
                    "searchPlaceholder": "Dato para buscar",
                    "zeroRecords": "No se han encontrado coincidencias.",
                    "paginate": {
                        "first": "Primera",
                        "last": "Última",
                        "next": "Siguiente",
                        "previous": "Anterior"
                    },
                    "aria": {
                        "sortAscending": "Ordenación ascendente",
                        "sortDescending": "Ordenación descendente"
                    }
                },
                columnDefs: [{
                        targets: 0,
                        data: 'id',
                        render: function(data, type, row, meta) {
                            return meta.row + 1;
                        }
                    },
                    {
                        targets: 1,
                        data: 'activo'
                    },
                    {
                        targets: 2,
                        data: 'fecha'
                    },
                    {
                        targets: 3,
                        data: 'elaborado'
                    },
                    {
                        targets: 4,
                        data: 'origen'
                    },
                    {
                        targets: 5,
                        data: 'destino'
                    },
                    {
                        targets: 6,
                        data: 'estado'
                    },
                    {
                        targets: 7,
                        data: 'motivo'
                    },
                    {
                        targets: 8,
                        data: 'id',
                        orderable: false,
                        render: function(data, type, row, meta) {
                            return `<button type="button" class="btn btn-primary" id="print_` + data + `" onClick="generarPDF(this)">
									<i class="fas fa-print"></i>
    							</button>`
                        }
                    }
                ]
            });
            $("#section_history").attr('hidden', false);
        }
    }

    /**@abstract
     * Función para generar soporte del traslado en formato Pdf
     */
    var generarPDF = function(element) {
        $("#idtras").val(element.id.split('_')[1]);
        $("#formPDF").submit();
    }
</script>

</html>