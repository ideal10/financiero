<?php
header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
session_start();
$linkbd = conectar_v7();
$linkbd->set_charset("utf8");
cargarcodigopag($_GET['codpag'] ?? '', $_SESSION["nivel"] ?? '');
date_default_timezone_set("America/Bogota");
if (!checkPermisoLegacy("r", "inve-menuinventario.php")) {
	header("location: index2");
	die();
}
?>
<!DOCTYPE>
<html lang=es>

<head>
    <meta charset="utf-8" />
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1" />
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Activos fijos</title>
    <link href="favicon.ico" rel="shortcut icon" />
    <link href="css/css2z.css?<?php echo filemtime('css/css2z.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css3.css?<?php echo filemtime('css/css3.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/css4.css?<?php echo filemtime('css/css4.css'); ?>" rel="stylesheet" type="text/css" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s'); ?>" rel="stylesheet" type="text/css" />
    <link rel="stylesheet" href="node_modules/sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js?<?php echo filemtime('css/programas.css'); ?>"></script>
    <script src="node_modules/sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s'); ?>"></script>
    <script src="css/programas.js?<?php filemtime('css/programas.js'); ?>"></script>
    <script src="css/calendario.js?<?php filemtime('css/calendario.js'); ?>"></script>

    <script>
        function pdf() {
            document.form2.action = "inve-salidaActivosFijosPDF.php";
            document.form2.target = "_BLANK";
            document.form2.submit();
            document.form2.action = "";
            document.form2.target = "";
        }
    </script>

    <style>
        input[type=number]::-webkit-inner-spin-button,
        input[type=number]::-webkit-outer-spin-button {
            -webkit-appearance: none;
            margin: 0;
        }

        input[type=number] {
            text-align: right;
            box-sizing: border-box;
            font: 120% sans-serif;
            /* width: 100% !important; */
        }

        [v-cloak] {
            display: none;
        }

        .centrarSelect {

            height: 30px !important;
            text-align-last: center !important;
        }

        .aumentarTamaño {

            font-size: 15px;
        }

        .tamano01 {
            text-align: center !important;
        }

        SELECT {
            font-size: 11px;
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-weight: bold;
            outline: none;
            border-radius: 3px;
            border: 1px solid rgba(0, 0, 0, 0.2);
            color: 222;
            /* background-color:#B2BFD9; */
        }

        option {
            font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, "Noto Sans", sans-serif, "Apple Color Emoji", "Segoe UI Emoji", "Segoe UI Symbol", "Noto Color Emoji";
            font-size: 10px;
            color: 333;
            /* background-color:#eee; */
            color: #222;
        }
    </style>
</head>

<body>
    <header>
        <table>
            <tr>
                <script>
                    barra_imagenes("inve");
                </script><?php cuadro_titulos(); ?>
            </tr>
        </table>
    </header>

    <form name="form2" method="post" action="">
        <section id="myapp" v-cloak>
            <nav>
                <table>
                    <tr><?php menu_desplegable("inve"); ?></tr>
                </table>
                    <div class="bg-white group-btn p-1">
                        <button type="button" v-on:click="location.href='inve-salidaActivosFijos.php'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <button type="button" v-on:click="location.href='inve-buscarSalidaActivosFijos'" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
                            <span>Buscar</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M784-120 532-372q-30 24-69 38t-83 14q-109 0-184.5-75.5T120-580q0-109 75.5-184.5T380-840q109 0 184.5 75.5T640-580q0 44-14 83t-38 69l252 252-56 56ZM380-400q75 0 127.5-52.5T560-580q0-75-52.5-127.5T380-760q-75 0-127.5 52.5T200-580q0 75 52.5 127.5T380-400Z"></path>
                            </svg>
                        </button>
                        <button type="button" onClick="mypop=window.open('inve-principal','',''); mypop.focus();" class="btn btn-white btn-primary-hover d-flex justify-between align-items-center">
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
                        <button type="button" onclick="location.href='inve-menuSalidas'" class="btn btn-success btn-success-hover d-flex justify-between align-items-center">
                            <span>Atrás</span>
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960">
                                <path d="M760-200v-160q0-50-35-85t-85-35H273l144 144-57 56-240-240 240-240 57 56-144 144h367q83 0 141.5 58.5T840-360v160h-80Z"></path>
                            </svg>
                        </button>
                    </div>
            </nav>

            <article>
                <table class="inicio ancho">
                    <tr>
                        <td class="titulos" colspan="12">.: Gestión de activo</td>
                    </tr>

                    <tr>
                        <td class="textonew01" style="width:3.5cm;">.: Consecutivo:</td>
                        <td style="width: 11%;">
                            <input type="text" v-model="consecutivo" name="consecutivo" style="text-align: center;" readonly>
                        </td>

                        <td class="textonew01" style="width:2.5cm;">.: Fecha:</td>
                        <td style="width: 11%;">
                            <input type="text" v-model="fecha" name="fecha" style="text-align: center;" readonly>
                        </td>

                        <td class="textonew01" style="width:3.5cm;">Descripción:</td>
                        <td>
                            <input type="text" v-model="descripcion" name="descripcion" style="width:100%" readonly>
                        </td>

                        <td class="textonew01" style="width:3.5cm;">Total:</td>
                        <td>
                            <input type="text" v-model="formatonumero(totalValores)" name="totalValores" style="text-align: center;" readonly>
                        </td>

                        <td>
                            <input type="text" v-model="estado" style="text-align: center;" readonly>
                        </td>
                    </tr>
                </table>

                <div class="subpantalla" style='height:40vh; width:100%; overflow-x:hidden; resize: vertical;'>
                    <table>
                        <thead>
                            <tr>
                                <th width="6%" class="titulosnew00">Bodega</th>
                                <th width="6%" class="titulosnew00">Centro costos</th>
                                <th width="10%" class="titulosnew00">Articulo</th>
                                <th width="25%" class="titulosnew00">Nombre articulo</th>
                                <th width="10%" class="titulosnew00">Unidad medida</th>
                                <th width="10%" class="titulosnew00">Cantidad</th>
                                <th width="10%" class="titulosnew00">Valor unitario</th>
                                <th width="10%" class="titulosnew00">Valor total</th>
                            </tr>
                        </thead>

                        <tbody>
                            <tr v-for="(articulo,index) in listaArticulos" v-bind:class="(index % 2 ? 'saludo1a' : 'saludo2')" style="font: 100% sans-serif;">
                                <td style="text-align:center; width:6%;">{{ articulo[0] }}</td>
                                <td style="text-align:center; width:6%;">{{ articulo[1] }}</td>
                                <td style="text-align:center; width:10%;">{{ articulo[2] }}</td>
                                <td style="text-align:center; width:25%;">{{ articulo[3] }}</td>
                                <td style="text-align:center; width:10%;">{{ articulo[4] }}</td>
                                <td style="text-align:center; width:10%;">{{ articulo[5] }}</td>
                                <td style="text-align:center; width:10%;">{{ formatonumero(articulo[6]) }}</td>
                                <td style="text-align:center; width:10%;">{{ formatonumero(articulo[7]) }}</td>


                                <input type='hidden' name='codArticulo[]' v-model="articulo[2]">
                                <input type='hidden' name='nomArticulo[]' v-model="articulo[3]">
                                <input type='hidden' name='canSalida[]' v-model="articulo[5]">
                                <input type='hidden' name='unidadMedida[]' v-model="articulo[4]">
                                <input type='hidden' name='valorUnidad[]' v-model="articulo[6]">
                                <input type='hidden' name='valorTotal[]' v-model="articulo[7]">
                            </tr>
                            <tr>
                                <td class="titulosnew00" style="text-align:right;" colspan="7">Total: </td>
                                <td style="text-align:center;">{{ formatonumero(totalValores) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div id="cargando" v-if="loading" class="loading">
                    <span>Cargando...</span>
                </div>

            </article>
        </section>
    </form>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="node_modules/vue/dist/vue.min.js"></script>
    <script src="node_modules/axios/dist/axios.min.js"></script>
    <script type="module" src="almacen/salidaTraslado/visualizar/inve-visualizarSalidaActivosFijos.js"></script>

</body>

</html>