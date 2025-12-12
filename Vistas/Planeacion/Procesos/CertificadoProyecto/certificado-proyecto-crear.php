<?php  headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de certificado <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Solicitud de proyecto <span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" class="bg-warning cursor-pointer text-center" readonly :value="objSolicitud.id" @dblclick="isModalSolicitudes=true;getSearch(1,'solicitudes_proyecto');">
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de solicitud:</label>
        <input  type="text" :value="objSolicitud.fecha_solicitud" disabled>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de vencimiento:</label>
        <input  type="text" :value="objSolicitud.fecha_vencimiento" disabled>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Total:</label>
        <input  type="text" class="text-right" :value="formatMoney(objSolicitud.total)" disabled>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto:</label>
    <textarea rows="2" :value="objSolicitud.objeto" disabled></textarea>
</div>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-25" disabled :value="objSolicitud.sector"> 
            <input type="text" disabled :value="objSolicitud.nombre_sector"> 
        </div>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-25" disabled :value="objSolicitud.programa"> 
            <input type="text" disabled :value="objSolicitud.nombre_programa"> 
        </div>
    </div>
</div>

<!-- DETALLES  -->
<div>
    <h2 class="titulos m-0">Detalle</h2>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.detalle" :key="index">{{data}}</li></ul>
    <div class="overflow-auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Cod. producto</th>
                    <th>Producto</th>
                    <th>Cod. indicador</th>
                    <th>Indicador</th>
                    <th>Unidad de medida</th>
                    <th>Cantidad</th>
                    <th>Cod. fuente</th>
                    <th>Fuente</th>
                    <th>Valor</th>
                    <th>Saldo</th>
                </tr>
            </thead>
            <tbody>
                <tr class="dropdown-item exclude" v-for="(data,k) in objSolicitud.detalle" :key="k">
                    <td class="text-center">{{formatCodigo(data.codigo_producto,[2,2,3])}}</td>
                    <td>{{data.nombre_producto}}</td>
                    <td>
                        <div class="form-control">
                            <input type="text" class="bg-warning cursor-pointer text-center" readonly :value="formatCodigo(data.indicador.codigo,[2,2,3,2])" @dblclick="getDetalle('indicadores',data);">
                        </div>
                    </td>
                    <td>{{data.indicador.nombre}}</td>
                    <td class="text-center">{{data.indicador.unidad}}</td>
                    <td>
                        <div class="form-control">
                            <input  type="text" class="text-center" v-model="data.indicador.cantidad">
                        </div>
                    </td>
                    <td>
                        <div class="form-control">
                            <input type="text" class="bg-warning cursor-pointer text-center" readonly :value="data.indicador.codigo_fuente" @dblclick="getDetalle('fuentes',data);">
                        </div>
                    </td>
                    <td>{{data.indicador.nombre_fuente}}</td>
                    <td class="text-right">{{formatMoney(data.valor)}}</td>
                    <td></td>
                </tr>
                <tr class="text-right fw-bold bg-blue-light">
                    <td colspan="12">Total:</td>
                    <td>{{formatMoney(totalValor)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<!-- RELACIÓN DE PROYECTOS -->
<div class="mt-2">
    <h2 class="titulos m-0">Relación de proyectos</h2>
    <div class="overflow-auto">
        <table class="table fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Indicador de producto</th>
                    <th>BPIN</th>
                    <th>Saldo de proyecto</th>
                    <th>Saldo de producto</th>
                </tr>
            </thead>
            <tbody>
                <tr class="dropdown-item exclude" v-for="(data,index) in arrProyectos" :key="index">
                    <td class="text-center">{{formatCodigo(data.codigo,[2,2,3,2])}}</td>
                    <td class="text-center">{{data.bpin}}</td>
                    <td></td>
                    <td class="text-center"></td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<div v-show="isModalSolicitudes" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar solicitudes de proyecto</h5>
                <button type="button" @click="isModalSolicitudes=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o codigo" v-model="strBuscar" @keyup="getSearch(1,'solicitudes_proyecto')" >
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getSearch(1,'solicitudes_proyecto')">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Fecha de solicitud</th>
                                <th>Fecha de vencimiento</th>
                                <th>Solicita</th>
                                <th>Objeto</th>
                                <th>Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" :key="index" @dblclick="selectItem(data,'solicitudes_proyecto')">
                                <td class="text-center">{{data.id}}</td>
                                <td class="text-center">{{data.fecha_solicitud}}</td>
                                <td class="text-center">{{data.fecha_vencimiento}}</td>
                                <td>{{data.solicita}}</td>
                                <td>{{data.objeto}}</td>
                                <td class="text-right">{{formatMoney(data.total)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","solicitudes_proyecto")?>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalIndicadores" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar indicadores</h5>
                <button type="button" @click="isModalIndicadores=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Unidad de medida</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrIndicadores" :key="index" @dblclick="selectItem(data,'indicadores')">
                                <td class="text-center">{{formatCodigo(data.codigo,[2,2,3,2],'.')}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-center">{{data.unidad}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalFuentes" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar fuentes</h5>
                <button type="button" @click="isModalFuentes=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrFuentes" :key="index" @dblclick="selectItem(data,'fuentes')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>