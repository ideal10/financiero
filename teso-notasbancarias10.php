<?php //IDEAL10 19/01/20 DD
/**
 * Vista notas bancarias Tesoreria
 * Se define fecha actual
 * Se realiza busqueda del consecutivo de la nota bancaria
 */
require 'comun.inc';
require 'funciones.inc';
sesion();
header("Cache-control: private");
header("Content-Type: text/html;charset=utf8");
date_default_timezone_set("America/Bogota");

@$_POST['fecha'] = date("d/m/Y");
@$_POST['num_comp'] = selconsecutivo('tesonotasbancarias_cab','id_notaban');
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>:: IDEAL10 - Tesoreria </title>

    <link href="css/css2.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
    <link rel="stylesheet" href="bootstrap/datatables/dataTables.min.css">
    <link rel="stylesheet" href="css/sweetalert.css">

    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script type="text/javascript" src="ajax/funcionesTesoreria.js"></script>

    <script type="text/javascript" src="bootstrap/js/bootstrap.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <script type="text/javascript" src="bootstrap/datatables/jquery.dataTables.min.js"></script>
    <script type="text/javascript" src="bootstrap/datatables/dataTables.bootstrap4.min.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <?php titlepag();?>
</head>

<body>
    <div class="container-fluid">
        <table>
            <tr>
                <script>
                barra_imagenes("teso");
                </script>
                <?php cuadro_titulos();?>
            </tr>
            <tr><?php menu_desplegable("teso");?></tr>
            <tr>
                <td colspan="3" class="cinta">
                    <a href="teso-notasbancarias.php" class="mgbt">
                        <img src="imagenes/add.png" title="Nuevo" />
                    </a>
                    <a href="#" onClick="guardarNotaBancaria()" class="mgbt">
                        <img src="imagenes/guarda.png" title="Guardar" />
                    </a>
                    <a class="mgbt">
                        <img src="imagenes/busca.png" title="Buscar" />
                    </a>
                    <a onClick="mypop=window.open('plan-agenda.php','','');mypop.focus()" class="mgbt"><img
                            src="imagenes/agenda1.png" title="Agenda" />
                    </a>
                    <a href="#" class="mgbt" onClick="mypop=window.open('teso-principal.php','','');mypop.focus();"><img
                            src="imagenes/nv.png" title="Nueva Ventana">
                    </a>
                    <a href="teso-buscarnotasbancarias.php" class="mgbt">
                        <img src="imagenes/iratras.png" title="Atras" />
                    </a>
                </td>
            </tr>
        </table>
        <section class="section-header-gb mb-1">
            <div class="card">
                <div class="row my-1 mx-1 titulo-gb">
                    <div class="col-md-10 col-sm-10 col-10 pt-1">
                        <span class="pl-1 text-white">.: Nota Bancaria </span>
                    </div>
                    <div class="col-md-2 col-sm-2 col-2 text-right p-0">
                        <a href="teso-principal.php">
                            <button type="button" class="btn btn-sm btn-outline-light font-weight-bolder">
                                <i class="fas fa-times-circle"></i>
                                <span class="ml-1">Cerrar</span>
                            </button>
                        </a>
                    </div>
                </div>
                <div class="form mb-1">
                    <div class="form-inline mb-2">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">CCosto</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <select class="form-control w-100" id="ccosto" name="ccosto_act"></select>
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Concepto nota</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="concepto">
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1"># Comprob.</label>
                        </div>
                        <div class="col-md-2 col-sm-2 col-2 px-1">
                            <input class="form-control w-100" type="text" id="id_comp" name="id_comp"
                                value="<?php echo @$_POST['num_comp']?>" disabled>
                        </div>
                    </div>
                    <div class="form-inline mb-2">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Cuenta Bancaria</label>
                        </div>
                        <div class="col-md-3-col-sm-3 col-3 px-1">
                            <div class="input-group">
                                <input class="form-control" type="text" id="cuenta_banca" name="cuenta_banca"
                                    value="<?php echo @$_POST['num_act']?>" readonly>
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
                            <input class="form-control w-100" type="text" id="ncuenta_banca" name="ncuenta_banca"
                                value="<?php echo @$_POST['desc_act']?>" disabled>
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
                    <div class="form-inline mb-2">
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Doc banco</label>
                        </div>
                        <div class="col-md-3 col-sm-3 col-3 px-1">
                            <input class="form-control w-100" type="text" id="num_banco">
                        </div>
                        <div class="col-md-1 col-sm-1 col-1 px-1">
                            <label class="etiqueta-gb py-1">Gasto bancario</label>
                        </div>
                        <div class="col-md-6 col-sm-6 col-6 px-1">
                            <select class="form-control w-100" id="gastobanca" name="gastobanca"></select>
                        </div>
                    </div>
                </div>
            </div>
            <div class="card" id="nav-rp">
                <nav class="nav nav-fill m-1">
                    <div class="nav nav-tabs" id="nav-tab" role="tablist">
                        <a class="nav-item nav-link btn-primary text-white active" id="nav-add-tab" data-toggle="tab"
                            href="#nav-add" role="tab" aria-controls="nav-add" aria-selected="true">Agregar</a>
                        <a class="nav-item nav-link btn-primary text-white" id="nav-view-tab" data-toggle="tab"
                            href="#nav-view" role="tab" aria-controls="nav-view" aria-selected="false">Visualizar</a>
                    </div>
                </nav>
                <div class="tab-content" id="nav-tabContent">
                    <div class="tab-pane fade show active" id="nav-add" role="tabpanel" aria-labelledby="nav-add-tab">
                        <form name="form2" onsubmit="return false;">
                            <div class="form-inline mb-1">
                                <div class="col-md-1 col-sm-1 col-1 px-1">
                                    <label class="etiqueta-gb py-1">Número Rp</label>
                                </div>
                                <div class="col-md-2 col-sm-2 col-2 px-1">
                                    <div class="input-group">
                                        <input class="form-control" type="text" id="rp" name="rp" readonly>
                                        <div class=" input-group-append">
                                            <button class="btn btn-primary" onClick="despliegamodal2('visible','2');">
                                                <i class="fas fa-search"></i>
                                            </button>
                                        </div>
                                    </div>
                                </div>
                                <div class="col-md-1 col-sm-1 col-1 px-1">
                                    <label class="etiqueta-gb py-1">Descripción</label>
                                </div>
                                <div class="col-md-3 col-sm-3 col-3 px-1">
                                    <input class="form-control w-100" type="text" id="valorrp" name="valorrp"
                                        value="<?php echo @$_POST['desc_act']?>" disabled>
                                </div>
                                <div class="col-md-1 col-sm-1 col-1 px-1">
                                    <label class="etiqueta-gb py-1">Valor:</label>
                                </div>
                                <div class="col-md-2 col-sm-2 col-2 px-0">
                                    <input class="form-control" type="text" id="valor_nota"
                                        onKeyPress="javascript:return solonumeros(event)">
                                </div>
                                <div class="col-md-2 col-xs-2 col-2">
                                    <button class="btn btn-primary w-100" onClick="filtrarAcuerdos(cargarDatosTabla)">
                                        <i class="fas fa-plus-circle"></i>
                                        Agregar
                                    </button>
                                </div>
                            </div>
                        </form>
                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-sm table-hover" id="dataTable" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th scope="col">#</th>
                                            <th scope="col">Activo</th>
                                            <th scope="col">Fecha</th>
                                            <th scope="col">Estado</th>
                                            <th scope="col">Motivo</th>
                                        </tr>
                                    </thead>
                                    <tbody class="font-weight-normal">
                                    </tbody>
                                    <tfoot>
                                        <tr>
                                            <th colspan="4" style="text-align:right">Total:</th>
                                            <th></th>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        </div>
                    </div>
                    <div class="tab-pane fade" id="nav-view" role="tabpanel" aria-labelledby="nav-view-tab">
                        ...</div>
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
</body>

<script type="text/javascript">
var dataTable = null;
var arrayParametrosTeso = ['TESOPARAMETROS'];
/**@abstract
 * Función de carga automatica
 * Carga de parametros
 */
$(document).ready(function() {
    buscarParametrosTesoreria(arrayParametrosTeso, validarParametros);
    buscarParametrosNotas(llenarNotasParametros);

    $("form[name='form2']").submit(function(e) {
        e.preventDefault();
        return false;
    });
});

/**@abstract
 * Función para validar notabancaria con rp
 */
var validarParametros = function(datos) {
    arrayParametrosTeso = datos['TESOPARAMETROS'];
    //evaluar notasbancariasrp
}


/**@abstract
 * Función para llenar parametros de notas bancarias
 */
var llenarNotasParametros = function(datos) {
    if (Object.entries(datos).length !== 0) {
        for (const parametro in datos) {
            for (const detalle of datos[parametro]) {
                let $option = $('<option />', {
                    text: detalle['id_cc'] ? detalle['nombre'] : detalle['tipo'] + ' -- ' + detalle[
                        'nombre'],
                    value: detalle['id_cc'] || detalle['codigo'],
                });
                $('#' + parametro).append($option);
            }
            $('#' + parametro).prepend($('<option />', {
                text: 'Seleccione',
                value: 0,
                selected: true
            }));
        }
    }
}

var cargarDatosTabla = function(argument) {
    dataTable = $('#dataTable').DataTable({
        paging: false,
        scrollY: '155px',
        scrollCollapse: true,
        bFilter: false,
        order: [
            [1, "asc"]
        ],
        language: {
            "emptyTable": "No hay datos disponibles en la tabla.",
            "info": "Del _START_ al _END_ de _TOTAL_ ",
            "infoEmpty": "Mostrando 0 registros de un total de 0.",
            "infoFiltered": "(filtrados de un total de _MAX_ registros)",
            "infoPostFix": "(Rps)",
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
                data: 'estado'
            },
            {
                targets: 4,
                data: 'motivo'
            },
        ],
        footerCallback: function(row, data, start, end, display) {
            var api = this.api(),
                data;
            $('#dataTable tbody').on('click', 'tr', function() {
                $(this).toggleClass('selected');

                // Remove the formatting to get integer data for summation
                var intVal = function(i) {
                    return typeof i === 'string' ?
                        i.replace(/[\$,]/g, '') * 1 :
                        typeof i === 'number' ?
                        i : 0;
                };

                // Total items selected
                total = 0;
                arraySelectd = api.rows('.selected').data();
                for (let i = 0; i < arraySelectd.length; i++)
                    total += intVal(arraySelectd[i]['motivo']);

                $(api.column(4).footer()).html(
                    '( $' + total + ' )'
                );
            });
        }
    });
}


/**@abstract
 * Despliega ventana emergente de parametros notas bancarias heredada
 */
var despliegamodal2 = function(_valor, _num) {
    document.getElementById("bgventanamodal2").style.visibility = _valor;
    if (_valor == "hidden") {
        document.getElementById('ventana2').src = "";
    } else {
        switch (_num) {
            case '1':
                document.getElementById('ventana2').src =
                    "cuentasbancarias-ventana03.php?tipoc=D&objeto=cuenta_banca&nobjeto=ncuenta_banca";
                break;
            case '2':
                fecha = new Date();
                document.getElementById('ventana2').src =
                    "registro-ventana04.php?rp=num_rp&valorrp=des_rp&vigencia=2019" //+ fecha.getYear();
                break;
        }
    }
}
</script>

</html>
