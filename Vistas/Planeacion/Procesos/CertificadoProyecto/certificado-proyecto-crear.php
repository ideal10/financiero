<?php  headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de certificado <span class="text-danger fw-bolder">*</span>:</label>
            <input  type="date" v-model="strFecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objSolicitud.errores">
                <li class="text-danger" v-for="(data,index) in objSolicitud.errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Solicitud de proyecto <span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" class="bg-warning cursor-pointer text-center" readonly :value="objSolicitud.id" @dblclick="isModalSolicitudes=true;getSearch(1,'solicitudes_proyecto');">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objSolicitud.errores">
                <li class="text-danger" v-for="(data,index) in objSolicitud.errores.solicitud" :key="index">{{data}}</li>
            </ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de solicitud:</label>
            <input  type="text" :value="objSolicitud.fecha_solicitud" disabled>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de vencimiento:</label>
            <input  type="text" :value="objSolicitud.fecha_vencimiento" disabled>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Total a certificar:</label>
            <input  type="text" class="text-right" :value="formatMoney(objSolicitud.total)" disabled>
        </div>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" v-model="objSolicitud.objeto"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objSolicitud.errores">
        <li class="text-danger" v-for="(data,index) in objSolicitud.errores.objeto" :key="index">{{data}}</li>
    </ul>
</div>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Sector:</label>
            <div class="d-flex">
                <input type="text" class="w-25" disabled :value="objSolicitud.sector"> 
                <input type="text" disabled :value="objSolicitud.nombre_sector"> 
            </div>
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Programa:</label>
            <div class="d-flex">
                <input type="text" class="w-25" disabled :value="objSolicitud.programa"> 
                <input type="text" disabled :value="objSolicitud.nombre_programa"> 
            </div>
        </div>
    </div>
</div>

<!-- DETALLES  -->
<div v-if="objSolicitud.id">
    <div class="form-control">
        <label class="form-label">Bpin <span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input class="w-25 bg-warning cursor-pointer"   @dblclick="isModalProyectos=true"  readonly type="text" :value="objSolicitud.proyecto.bpin">
            <input type="input" disabled :value="objSolicitud.proyecto.objeto">
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objSolicitud.errores">
            <li class="text-danger" v-for="(data,index) in objSolicitud.errores.bpin" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="d-flex mb-3">
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Sección:</label>
                <div class="d-flex">
                    <input class="w-25"  disabled type="text" :value="objSolicitud.proyecto.seccion">
                    <input type="input" disabled :value="objSolicitud.proyecto.nombre_seccion">
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Dependencia:</label>
                <div class="d-flex">
                    <input class="w-25" disabled type="text" :value="objSolicitud.proyecto.dependencia">
                    <input type="input" disabled :value="objSolicitud.proyecto.nombre_dependencia">
                </div>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Total programado:</label>
                <input class="text-right" disabled :value="formatMoney(objSolicitud.proyecto.total_programado ? objSolicitud.proyecto.total_programado : 0)">
            </div>
            <div class="form-control">
                <label class="form-label">Saldo:</label>
                <input class="text-right" disabled :value="formatMoney(objSolicitud.proyecto.saldo ? objSolicitud.proyecto.saldo : 0)">
            </div>
        </div>
    </div>
    <div class="dropdown-container" v-for="(data,k) in objSolicitud.detalle" :key="k">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <div class="d-flex gap-4">
                <span class="fw-bold">{{"Producto: "+formatCodigo(data.codigo_producto,[2,2,3])+" - "+data.nombre_producto}}</span>
                <span class="fw-bold">{{"Valor a certificar: "+formatMoney(data.valor)}}</span>
                <span class="fw-bold">{{"Valor actual: "+formatMoney(data.valor_total)}}</span>
            </div>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                <path d="M480-360 280-560h400L480-360Z"/>
            </svg>
        </button>
        <div class="dropdown-content-submenu w-100 no-hide">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude">
                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="data.errores">
                        <li class="text-danger" v-for="(data,index) in data.errores.valor_total" :key="index">{{data}}</li>
                    </ul>
                    <table class="table fw-normal exclude">
                        <thead>
                            <tr>
                                <th class="bg-blue-light">Actividades solicitadas</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(actividad,act) in data.actividades" :key="act">
                                <td >{{actividad.descripcion}}</td>
                            </tr>
                        </tbody>
                    </table>
                </li>
                <li class="dropdown-item exclude">
                    <div class="exclude d-flex">
                        <div class="form-control">
                            <label class="form-label">Indicadores:</label>
                            <div class="d-flex">
                                <input class="w-25 bg-warning cursor-pointer" 
                                @dblclick="getDetalle('indicadores',data);" 
                                readonly type="text"  
                                :value="formatCodigo(data.indicador.codigo,[2,2,3,2])">
                                <input type="input" disabled :value="data.indicador.nombre">
                                <app-button color="primary" @click="addItem('indicadores',data)">Agregar</app-button>
                            </div>
                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="data.errores">
                                <li class="text-danger" v-for="(data,index) in data.errores.indicadores" :key="index">{{data}}</li>
                            </ul>
                        </div>
                    </div>
                </li>
                <li class="dropdown-item exclude" v-for="(indicador,ind) in data.indicadores_seleccionados" :key="ind">
                    <button type="button" onclick="showDropdown(this)" class=" bg-blue-water dropdown-item d-flex align-items-center justify-between w-100">
                        <span class="fw-bold">{{"Indicador: "+formatCodigo(indicador.codigo,[2,2,3,2])+" - "+indicador.nombre+" | Unidad de medida: "+indicador.unidad}}</span>
                        <div class="d-flex gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                <path d="M480-360 280-560h400L480-360Z"/>
                            </svg>
                            <app-button btn="eliminar" @click="delItem('indicadores',{data:data,indicador:indicador})"></app-button>
                        </div>
                    </button>
                    <div class="dropdown-content-submenu w-100 no-hide">
                        <ul class="border-none p-0 no-column">
                            <li class="dropdown-item exclude">
                                <table class="table fw-normal exclude">
                                    <tbody>
                                        <tr>
                                            <td colspan="6" class="bg-white"></td>
                                        </tr>
                                        <tr v-if="indicador.actividades.length > 0">
                                            <td colspan="6" class="bg-blue-light fw-bold">Actividades programadas</td>
                                        </tr>
                                        <tr v-for="(actividad,act) in indicador.actividades" :key="act">
                                            <td colspan="6" class="bg-gray">{{actividad.descripcion}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                                <div class="form-control exclude">
                                    <label class="form-label">Metas:</label>
                                    <div class="d-flex">
                                        <input class="w-25 bg-warning cursor-pointer" 
                                        @dblclick="getDetalle('metas',data);" 
                                        readonly type="text"  
                                        :value="indicador.meta.codigo">
                                        <input type="input" disabled :value="indicador.meta.nombre">
                                        <app-button color="primary" @click="addItem('metas',indicador)">Agregar</app-button>
                                    </div>
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="data.errores">
                                        <li class="text-danger" v-for="(data,index) in data.errores.metas" :key="index">{{data}}</li>
                                    </ul>
                                </div>
                            </li>
                            <li class="dropdown-item exclude" v-for="(meta,met) in indicador.metas_seleccionadas" :key="met">
                                <button type="button" onclick="showDropdown(this)" class=" bg-gray dropdown-item d-flex align-items-center justify-between w-100">
                                    <span class="fw-bold text-left">{{"Meta: "+meta.codigo+" - "+meta.nombre}}</span>
                                    <div class="d-flex gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                            <path d="M480-360 280-560h400L480-360Z"/>
                                        </svg>
                                        <app-button btn="eliminar" @click="delItem('metas',{indicador:indicador,meta:meta})"></app-button>
                                    </div>
                                </button>
                                <div class="dropdown-content-submenu w-100 no-hide">
                                    <ul class="border-none p-0 no-column">
                                        <li class="dropdown-item exclude">
                                            <div class="d-flex exclude">
                                                <div class="form-control">
                                                    <label class="form-label">Cantidad programada:</label>
                                                    <input type="text" class="text-center" disabled :value="meta.cantidad_programada"> 
                                                </div>
                                                <div class="form-control">
                                                    <label class="form-label">Cantidad a certificar:</label>
                                                    <input type="text" class="text-center" v-model="meta.cantidad"> 
                                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="meta.errores">
                                                        <li class="text-danger" v-for="(data,index) in meta.errores.cantidad" :key="index">{{data}}</li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </li>
                                        <li class="dropdown-item exclude">
                                            <div class="exclude d-flex">
                                                <div class="form-control">
                                                    <label class="form-label">Fuente:</label>
                                                    <div class="d-flex">
                                                        <input class="w-25 bg-warning cursor-pointer" 
                                                        @dblclick="getDetalle('fuentes',meta);" 
                                                        readonly type="text"  
                                                        :value="meta.fuente.codigo">
                                                        <input type="input" disabled :value="meta.fuente.nombre">
                                                    </div>
                                                </div>
                                                <div class="form-control">
                                                    <label class="form-label">Valor programado:</label>
                                                    <input type="text" disabled :value="formatMoney(meta.fuente.valor_programado ? meta.fuente.valor_programado : 0)" class="text-right">
                                                </div>
                                                <div class="form-control">
                                                    <label class="form-label">Saldo:</label>
                                                    <input type="text" disabled :value="formatMoney(meta.fuente.ptto ? meta.fuente.ptto.saldo : 0)" class="text-right">
                                                </div>
                                                <div class="form-control">
                                                    <label class="form-label">Valor:</label>
                                                    <div class="d-flex">
                                                        <input type="number" v-model="meta.fuente.valor" class="text-right">
                                                        <app-button color="primary" @click="addItem('fuente',meta)">Agregar</app-button>
                                                    </div>
                                                </div>
                                            </div>
                                            <table class="table fw-normal exclude" v-if="meta.fuentes_seleccionadas">
                                                <thead>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" colspan="6">Fuentes</th>
                                                    </tr>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" >Código</th>
                                                        <th class="bg-blue-water" >Nombre</th>
                                                        <th class="bg-blue-water" >Valor programado</th>
                                                        <th class="bg-blue-water">Saldo presupuestal</th>
                                                        <th class="bg-blue-water" >Valor a certificar</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr class="dropdown-item exclude" v-for="(fuente,k) in meta.fuentes_seleccionadas" :key="k">
                                                        <td class="text-center">{{fuente.codigo}}</td>
                                                        <td>{{fuente.nombre}}</td>
                                                        <td class="text-right">{{formatMoney(fuente.valor_programado)}}</td>
                                                        <td class="text-right">{{formatMoney(fuente.ptto.saldo)}}</td>
                                                        <td class="w-25">
                                                            <div class="form-control">
                                                                <div class="d-flex align-items-center">
                                                                    <input type="text" v-model="fuente.valor" @keyup="changeValor(meta)" placeholder="Digite valor" class="text-right">
                                                                    <app-button btn="eliminar" @click="delItem('fuente',{meta:meta,fuente:fuente})"></app-button>
                                                                </div>
                                                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="fuente.errores">
                                                                    <li class="text-danger" v-for="(data,index) in fuente.errores.valor" :key="index">{{data}}</li>
                                                                </ul>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td colspan="4" class="text-right fw-bold">Total:</td>
                                                        <td class="text-right fw-bold">{{formatMoney(meta.total_fuentes ? meta.total_fuentes : 0)}}</td>
                                                    </tr>
                                                </tfoot>
                                            </table>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>
        </div>
    </div>
</div>

<div v-show="isModalProyectos" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar proyectos relacionados</h5>
                <button type="button" @click="isModalProyectos=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>BPIN</th>
                                <th>Sección</th>
                                <th>Dependencia</th>
                                <th>Nombre</th>
                                <th>Total programado</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrProyectos" :key="index" @dblclick="selectItem(data,'proyectos')">
                                <td>{{data.bpin}}</td>
                                <td>{{data.seccion+"-"+data.nombre_seccion}}</td>
                                <td>{{data.dependencia+"-"+data.nombre_dependencia}}</td>
                                <td>{{data.objeto}}</td>
                                <td class="text-right">{{formatMoney(data.total_programado)}}</td>
                                <td class="text-right">{{formatMoney(data.saldo)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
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
                    <div class="form-control">
                         <label class="form-label" for="">Código:</label>
                         <input type="text" v-model="strCodigo"  v-model="strBuscar" @keyup="getSearch(1,'solicitudes_proyecto')" >
                    </div>
                    <div class="form-control">
                        <label class="form-label" for="">Buscar:</label>
                        <input type="search" v-model="strBuscar" placeholder="Buscar por responsable u objeto" @keyup="getSearch(1,'solicitudes_proyecto')" >
                    </div>
                    <div class="form-control">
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

<div v-show="isModalMetas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar metas</h5>
                <button type="button" @click="isModalMetas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Observaciones</th>
                                <th>Cantidad programada</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrMetas" :key="index" @dblclick="selectItem(data,'metas')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td>{{data.observaciones}}</td>
                                <td class="text-center">{{data.cantidad_programada}}</td>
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
                                <th>Valor programado</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrFuentes" :key="index" @dblclick="selectItem(data,'fuentes')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-right">{{formatMoney(data.valor)}}</td>
                                <td class="text-right">{{formatMoney(data.ptto ? data.ptto.saldo : 0)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>