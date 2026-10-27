<?php //IDEAL10 06/12/19 DD
use PhpOffice\PhpSpreadsheet\IOFactory;


/**
 * Vista Presupuesto para importación de cuentas
 * Se importa librerias con funciones estandares
 */
require 'comun.inc';
require 'funciones.inc';
session_start();
header("Cache-control: private");
date_default_timezone_set("America/Bogota");

/**
 * Condicional para cargue de información del EXCEL a la variable $_POST
 */
if (@$_POST['import'] == 1) {
    $_POST['cuenta'] = [];
    $_POST['nombre'] = [];
    $_POST['tipo'] = [];
    $_POST['clasificacion'] = [];
    $_POST['regalias'] = [];
    $_POST['causacion'] = [];
    $_POST['fuente'] = [];
    $_POST['posicion'] = [];

    if (is_uploaded_file(@$_FILES['archivotexto']['tmp_name'])) {
        $archivo = @$_FILES['archivotexto']['name'];
        $archivoF = "$archivo";
        if (move_uploaded_file($_FILES['archivotexto']['tmp_name'], $archivoF))
            $subio = 1;
    }

    $inputFileType = IOFactory::identify(@$archivo);
    $objReader = IOFactory::createReader($inputFileType);
    $objPHPExcel = $objReader->load($archivo);
    $sheet = $objPHPExcel->getSheet(0);
    $highestRow = $sheet->getHighestRow();
    $highestColumn = $sheet->getHighestColumn();

    $cod = 1;
    for ($row = 3; $row <= $highestRow; $row++) {
        $val1 = $sheet->getCell("A" . $row)->getValue();
        $val2 = mb_convert_encoding($sheet->getCell("B" . $row)->getValue(), 'ISO-8859-1');
        $val3 = $sheet->getCell("C" . $row)->getValue();
        $val4 = $sheet->getCell("D" . $row)->getValue();
        $val5 = $sheet->getCell("E" . $row)->getValue();
        $val6 = $sheet->getCell("F" . $row)->getValue();
        $val7 = $sheet->getCell("G" . $row)->getValue();

        $_POST['cuenta'][] = $val1;
        $_POST['nombre'][] = $val2;
        $_POST['tipo'][] = $val3;
        $_POST['clasificacion'][] = $val4;
        $_POST['regalias'][] = $val5;
        $_POST['causacion'][] = $val6;
        $_POST['fuente'][] = $val7;
        $_POST['posicion'][] = $cod;
        $cod += 1;
    }
}
?>

<!DOCTYPE html5>
<html lang="es">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <title>:: IDEAL10 - Presupuesto</title>

    <link href="css/css2.css?<?php echo filemtime('css/css2.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="bootstrap/css/bootstrap.css">
    <link rel="stylesheet" href="bootstrap/css/estilos.css">
    <link rel="stylesheet" href="bootstrap/fontawesome.5.11.2/css/all.css">
    <link rel="stylesheet" href="css/sweetalert.css">

    <script type="text/javascript" src="JQuery/jquery-2.1.4.min.js?<?php echo filemtime('JQuery/jquery-2.1.4.min.js'); ?>"></script>
    <script type="text/javascript" src="css/programas.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script type="text/javascript" src="css/calendario.js?<?php echo filemtime('css/calendario.js'); ?>"></script>
    <script type="text/javascript" src="css/funciones.js"></script>
    <script type="text/javascript" src="ajax/funcionesPresupuesto.js"></script>

    <script type="text/javascript" src="bootstrap/js/bootstrap.js"></script>
    <script type="text/javascript" src="bootstrap/js/bootstrap.bundle.min.js"></script>
    <script type="text/javascript" src="bootstrap/fontawesome.5.11.2/js/all.js"></script>
    <script type="text/javascript" src="css/sweetalert.js"></script>
    <?php titlepag(); ?>
</head>

<body>
    <div class="container-fluid">
        <table>
            <tr>
                <script>
                    barra_imagenes("presu");
                </script><?php cuadro_titulos(); ?>
            </tr>
            <tr><?php menu_desplegable("presu"); ?></tr>
        </table>
            <div class="bg-white group-btn p-1">
                <button type="button" onclick="location.href='presu-importacuentas.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                    <span>Nuevo</span>
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                        <path d="M440-440H200v-80h240v-240h80v240h240v80H520v240h-80v-240Z"></path>
                    </svg>
                </button>
                <button type="button" onClick="guardarImportaCuentas()" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <span class="pl-1 text-white">.: Importar Plan de Cuentas
                            Presupuestales</span>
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
                <form class="form-inline mb-1" method="post" name="form2" enctype="multipart/form-data">
                    <div class="col-md-1 col-sm-1 col-1 px-1">
                        <label class="etiqueta-gb py-1">Entidad:</label>
                    </div>
                    <div class="col-md-1 col-sm-1 col-1 px-1">
                        <select class="form-control" name="entidades" id="entidades">
                            <option value="1" <?php if (@$_POST['entidades'] == "1") {
                                                    echo "selected";
                                                } ?>>Interna</option>
                            <option value="2" <?php if (@$_POST['entidades'] == "2") {
                                                    echo "selected";
                                                } ?>>Externa</option>
                        </select>
                    </div>
                    <div class="col-md-1 col-sm-1 col-1 mx-0 px-1">
                        <label class="etiqueta-gb py-1">
                            Archivo
                        </label>
                    </div>
                    <div class="col-md-3 col-sm-3 col-3 px-1">
                        <input class="pb-4" type="file" name="archivotexto" id="archivotexto" style="width:100%;"
                            accept=".csv, application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel">
                    </div>
                    <div class="col-md-1 col sm-1 col-1 px-1">
                        <label class="etiqueta-gb py-1">Fecha:</label>
                    </div>
                    <div class="col-md-3 col-sm-3 col-3 px-0 ">
                        <input type="text" name="fecha" value="<?php echo @$_POST['fecha']; ?>"
                            class="form-control imput--fecha" aria-describedby="basic-addon1"
                            onKeyPress="javascript:return solonumeros(event)" onKeyUp="return tabular(event,this)"
                            id="fc_1198971545" onKeyDown="mascara(this,'/',patron,true)" title="DD/MM/YYYY"
                            placeholder="DD/MM/YYYY">
                        <a href="#" onClick="displayCalendarFor('fc_1198971545');" title="Calendario"><img
                                src="imagenes/calendario04.png" style="width:20px;" /></a>
                    </div>
                    <div class="col-md-2 col sm-2 col-2 px-0 d-inline-flex">
                        <button type="button" class="btn btn-primary m-1" name="generar" id="btnCargar"
                            onClick="cargar()" disabled>
                            <i class="fas fa-upload"></i>
                            Cargar
                        </button>
                        <button type="button" class="btn btn-primary m-1" onClick="protocoloimport()"
                            data-toggle="tooltip" data-placement="bottom" title="Descarga Formato de Importacion">
                            <i class="fas fa-download"></i>
                            Formato
                        </button>
                        <input type="hidden" name="import" id="import" value="<?php echo $_POST['import'] ?>">
                    </div>
                </form>
            </div>
        </section>
        <section class="section-body-gb">
            <div class="subpantalla" style="height:60%; width:99.6%; overflow-x:hidden;">
                <table class="table table-sm table-primary table-hover table-responsive">
                    <thead>
                        <tr>
                            <td scope="col" style='width: 5%'>Posicion</td>
                            <td scope="col" style='width: 10%'>Cuenta</td>
                            <td scope="col" style='width: 30%'>Nombre</td>
                            <td scope="col" style='width: 10%'>Tipo</td>
                            <td scope="col" style='width: 10%'>Clasificacion</td>
                            <td scope="col" style='width: 5%'>Regalias</td>
                            <td scope="col" style='width: 5%'>Causacion Contable</td>
                            <td scope="col" style='width: 10%'>Fuente</td>
                        </tr>
                    </thead>
                    <tbody>
                        <?php
                        /**
                         * Condicional para cargar de la información en inputs y en la tabla de visualización
                         */
                        if (@$_POST['import'] == 1) {
                            echo "
								<script>
									document.form2.import.value=2;
								</script>";
                        }
                        $iter = "saludo1";
                        $iter2 = "saludo2";
                        for ($x = 0; $x < count(@$_POST['cuenta']); $x++) {
                            echo "
									<input type='hidden' name='cuenta[]' value='" . $_POST['cuenta'][$x] . "'>
									<input type='hidden' name='nombre[]' value='" . $_POST['nombre'][$x] . "'>
									<input type='hidden' name='tipo[]' value='" . $_POST['tipo'][$x] . "'>
									<input type='hidden' name='clasificacion[]' value='" . $_POST['clasificacion'][$x] . "'>
									<input type='hidden' name='regalias[]' value='" . $_POST['regalias'][$x] . "'>
									<input type='hidden' name='causacion[]' value='" . $_POST['causacion'][$x] . "'>
									<input type='hidden' name='fuente[]' value='" . $_POST['fuente'][$x] . "'>
									<input type='hidden' name='posicion[]' value='" . @$_POST['posicion'][$x] . "'>
								";
                            echo "<tr class='$iter'>
										<td>" . $_POST['posicion'][$x] . "</td>
										<td>" . $_POST['cuenta'][$x] . "</td>
										<td>" . $_POST['nombre'][$x] . "</td>
										<td>" . $_POST['tipo'][$x] . "</td>
										<td>" . $_POST['clasificacion'][$x] . "</td>
										<td>" . $_POST['regalias'][$x] . "</td>
										<td>" . $_POST['causacion'][$x] . "</td>
										<td>" . $_POST['fuente'][$x] . "</td>
									</tr>
								";
                            $aux = $iter;
                            $iter = $iter2;
                            $iter2 = $aux;
                        }
                        echo "</table>";
                        ?>
                    </tbody>
                </table>
            </div>
        </section>
    </div>
</body>

<script>
    /**@abstract
     * Funciones de carga automatica
     * Declaración del tooltip
     * Evento de escucha al cambio asignado [id = #archivotexto]
     */
    $(function() {
        $('[data-toggle="tooltip"]').tooltip();
        $('#archivotexto').change(function(e) {
            validateFile = $('#archivotexto').val() ? $('#btnCargar').attr('disabled', false) : $(
                '#btnCargar').attr('disabled', true);
        });
    });

    /**@abstract
     * Despliega ventana emergente heredada
     */
    function despliegamodalm(_valor, _tip, mensa, pregunta) {
        document.getElementById("bgventanamodalm").style.visibility = _valor;

        if (_valor == "hidden") {
            document.getElementById('ventanam').src = "";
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
                    document.getElementById('ventanam').src = "ventana-consulta1.php?titulos=" + mensa +
                        "&idresp=" +
                        pregunta;
                    break;
            }
        }
    }

    /**@abstract
     * Función para descargar formato de importación de cuentas
     */
    function protocoloimport() {
        document.form2.action = "presu-cuentas-import10.php";
        document.form2.target = "_BLANK";
        document.form2.submit();
        document.form2.action = "";
        document.form2.target = "";
    }

    /**@abstract
     * Función para carga de formato de importación de cuentas
     */
    function cargar() {
        document.form2.import.value = 1;
        document.form2.submit();
    }
</script>

</html>