<?php

header("Cache-control: no-cache, no-store, must-revalidate");
header("Content-Type: text/html;charset=utf8");
require 'comun.inc';
require 'funciones.inc';
if(!checkPermisoLegacy("r","acti-creaDepreciacionInicial.php")){
    header("location: index2");
    die();
}
$linkbd = conectar_v7();
$linkbd -> set_charset("utf8");
cargarcodigopag($_GET['codpag'],$_SESSION["nivel"]);
date_default_timezone_set("America/Bogota");
?>
<!DOCTYPE >
<html lang=es>
<head>
<meta charset="utf-8"/>
    <meta http-equiv="X-UA-Compatible" content="IE=Edge,chrome=1"/>
    <meta name="viewport" content="user-scalable=no">
    <title>:: IDEAL 10 - Activos fijos</title>
    <link href="favicon.ico" rel="shortcut icon"/>
    <link href="css/css2z.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
    <link href="css/css3.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
    <link href="css/css4.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" />
    <link href="css/tabs.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
    <link href="css/style.css?<?php echo date('d_m_Y_h_i_s');?>" rel="stylesheet" type="text/css"/>
    <link rel="stylesheet" href="sweetalert2/dist/sweetalert2.min.css">
    <script type="text/javascript" src="css/programas.js"></script>
    <script src="sweetalert2/dist/sweetalert2.min.js"></script>
    <script src="vue/vue.min.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script src="css/programas.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
    <script src="css/calendario.js?<?php echo date('d_m_Y_h_i_s');?>"></script>
</head>
<body>
    <header>
        <table>
            <tr><script>barra_imagenes("acti");</script><?php cuadro_titulos();?></tr>
        </table>
    </header>

    <section id="myapp" v-cloak>
        <input type="hidden" value = "1" ref="pageType">
        <div class="loading-container" v-show="isLoading" >
            <p class="text-loading"data-loading="IDEAL 10">IDEAL 10</p>
        </div>
        <nav>
            <table>
                <tr><?php menu_desplegable("acti");?></tr>
            </table>
            <?php
                $data['botones'] = [
                    "nuevo" => ["mostrar"=>checkPermisoLegacy("w"),"evento"=>"onclick","funcion"=>"window.location.reload()"],
                    "guardar" => ["mostrar"=>checkPermisoLegacy("w","acti-creaDepreciacionInicial.php"),"evento"=>"onclick","funcion"=>"save()"],
                    "buscar" => ["mostrar"=>true,"evento"=>"@click","funcion"=>"location.href='acti-buscarDepreciacionInicial'"],
                    "ventana" => ["mostrar"=>true],
                    "atras" => ["mostrar"=>true,"url"=>"acti-gestiondelosactivos"],
                ];
                getTemplateLegacy('navButtons',$data);
            ?>
        </nav>
        <article>
            <div class="bg-white">
                <div>
                    <h2 class="titulos m-0">Crear depreciación inicial</h2>
                    <p class="m-0 ms-2">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios</p>

                    <div class="d-flex">
                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Consecutivo documento: </label>
                            <input type="text" class="text-center" v-model="consecutivo" readonly>
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Fecha creación <span class="text-danger fw-bolder">*</span>:</label>
                            <input type="date" class="text-center" v-model="fecha">
                        </div>

                        <div class="form-control w-50">
                            <label class="form-label m-0" for="">Cuenta debito: <span class="text-danger fw-bolder">*</span>:</label>
                            <div class="d-flex">
                                <input type="text" v-model="cuenta" @dblclick="modalCuentas=true" @change="searchData('cod_cuenta')" class="colordobleclik w-25">
                                <input type="text" v-model="cuentaName" disabled readonly>
                            </div>
                        </div>

                        <div class="form-control w-15">
                            <label class="form-label m-0" for="">Depreciar hasta<span class="text-danger fw-bolder">*</span>:</label>
                            <input type="month" v-model="mes">
                        </div>

                        <div class="form-control justify-between w-15">
                            <label for=""></label>
                            <button type="button" class="btn btn-primary" @click="searchActivos()">Buscar activos</button>
                        </div>
                    </div>
                </div>

                <h2 class="titulos m-0">Listado de activos</h2>
                <div class="table-responsive">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>No</th>
                                <th>Placa</th>
                                <th>Nombre</th>
                                <th>Fecha ingreso</th>
                                <th>Valor activo</th>
                                <th>Meses de depreciación</th>
                                <th>Valor depreciacion mensual</th>
                                <th>Meses a depreciar hasta la fecha</th>
                                <th>Valor a depreciar hasta la fecha</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(activo,index) in activos" :key="index">
                                <td class="text-center">{{index+1}}</td>
                                <td class="text-center">{{activo.placa}}</td>
                                <td>{{activo.nombre}}</td>
                                <td class="text-center">{{formatFecha(activo.fechaIngreso)}}</td>
                                <td class="text-right">{{formatNumero(activo.valorActivo)}}</td>
                                <td class="text-center">{{activo.meses}}</td>
                                <td class="text-right">{{formatNumero(activo.valorDepreciarMensual)}}</td>
                                <td class="text-center">{{activo.mesesADepreciar}}</td>
                                <td class="text-right">{{formatNumero(activo.valorADepreciar)}}</td>
                                <td class="text-right">{{formatNumero(activo.saldo)}}</td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr class="bg-secondary fw-bold text-right">
                                <td colspan="8">Total a depreciar:</td>
                                <td>{{formatNumero(floatTotalADepreciar)}}</td>
                            </tr>
                        </tfoot>
                    </table>
                </div>

                <div v-show="modalCuentas" class="modal">
                    <div class="modal-dialog modal-lg" >
                        <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title">Listado de cuenta nicsp</h5>
                                <button type="button" @click="modalCuentas=false;" class="btn btn-close"><div></div><div></div></button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex flex-column">
                                    <div class="form-control m-0 mb-3">
                                        <input type="search" v-model="txtSearchCuenta" @keyup="searchData('modal')" placeholder="Busca por cuenta o nombre">
                                    </div>
                                    <div class="form-control m-0 p-2">
                                        <label class="form-label" for="labelInputName">Resultados: <span class="fw-bold">{{numResultadosCuentas}}</span></label>
                                    </div>
                                </div>
                                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                                    <table class="table table-hover fw-normal">
                                        <thead>
                                            <tr>
                                                <th>Id</th>
                                                <th>Cuenta</th>
                                                <th>Nombre</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <tr v-for="(cuenta,index) in cuentas_copy" :key="index" @click="selecCuenta(cuenta)">
                                                <td>{{index+1}}</td>
                                                <td>{{cuenta.cuenta}}</td>
                                                <td>{{cuenta.nombre}}</td>
                                            </tr>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

            </div>
        </article>
    </section>

    <script src="node_modules/read-excel-file/bundle/read-excel-file.min.js"></script>
    <script src="node_modules/xlsx/dist/xlsx.full.min.js"></script>
    <script src="Librerias/vue/vue.min.js"></script>
    <script src="Librerias/vue/axios.min.js"></script>
    <script type="module" src="activos_fijos/depreciacion_inicial/js/acti-creaDepreciacionInicial.js"></script>

</body>
</html>
