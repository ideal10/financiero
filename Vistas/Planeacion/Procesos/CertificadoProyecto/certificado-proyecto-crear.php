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
            <input  type="date" :value="objSolicitud.fecha_solicitud" disabled>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de vencimiento:</label>
            <input  type="date" :value="objSolicitud.fecha_vencimiento" disabled>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Total a certificar:</label>
            <input  type="text" class="text-right" :value="$formatNumber(objSolicitud.total)" disabled>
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

<!-- DETALLES  -->
<div class="mt-3" v-if="objSolicitud.id">
    <div class="dropdown-container" v-for="(data,i) in objSolicitud.detalle" :key="i">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <span class="fw-bold text-left">{{data.bpin+"-"+data.objeto}}</span>
            <div class="d-flex gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                    <path d="M480-360 280-560h400L480-360Z"/>
                </svg>
            </div>
        </button>
        <div class="dropdown-content-submenu w-100 no-hide">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude" v-for="(indicador,ind) in data.indicadores_seleccionados" :key="ind">
                    <button type="button" onclick="showDropdown(this)" class=" bg-blue-water dropdown-item d-flex align-items-center justify-between w-100">
                        <span class="fw-bold">{{"Indicador: "+$formatCode(indicador.codigo,[2,2,3,2])+" - "+indicador.nombre+" | Unidad de medida: "+indicador.unidad}}</span>
                        <div class="d-flex gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                <path d="M480-360 280-560h400L480-360Z"/>
                            </svg>
                        </div>
                    </button>
                    <div class="dropdown-content-submenu w-100 no-hide">
                        <ul class="border-none p-0 no-column">
                            <li class="dropdown-item exclude" v-for="(meta,met) in indicador.metas_seleccionadas" :key="met">
                                <button type="button" onclick="showDropdown(this)" class=" bg-gray dropdown-item d-flex align-items-center justify-between w-100">
                                    <span class="fw-bold">{{"Meta: "+meta.codigo+" - "+meta.nombre}}</span>
                                    <div class="d-flex gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                            <path d="M480-360 280-560h400L480-360Z"/>
                                        </svg>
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
                                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="meta.errores">
                                                        <li class="text-danger" v-for="(err,index) in meta.errores.cantidad" :key="index">{{err}}</li>
                                                    </ul>
                                                </div>
                                            </div>
                                        </li>
                                        <li class="dropdown-item exclude">
                                            <table class="table fw-normal exclude" v-if="meta.fuentes_seleccionadas">
                                                <thead>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" colspan="5">Fuentes</th>
                                                    </tr>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" >Código</th>
                                                        <th class="bg-blue-water" >Nombre</th>
                                                        <th class="bg-blue-water" >Medio pago</th>
                                                        <th class="bg-blue-water" >Saldo</th>
                                                        <th class="bg-blue-water" >Valor solicitado</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr class="dropdown-item exclude" v-for="(fuente,k) in meta.fuentes_seleccionadas" :key="k">
                                                        <td class="text-center">{{fuente.codigo}}</td>
                                                        <td>{{fuente.nombre}}</td>
                                                        <td class="text-center">{{fuente.medio_pago}}</td>
                                                        <td class="w-25 text-right"> {{$formatNumber(fuente.saldo)}}</td>
                                                        <td class="w-25 text-right"> {{$formatNumber(fuente.valor)}}
                                                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="fuente.errores">
                                                                <li class="text-danger" v-for="(err,index) in fuente.errores.valor" :key="index">{{err}}</li>
                                                            </ul>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="4" class="text-right fw-bold">Total:</td>
                                                        <td class="text-right fw-bold">{{$formatNumber(meta.total_fuentes)}}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                            <li class="dropdown-item exclude">
                                <table class="table fw-normal exclude">
                                    <thead>
                                        <tr class="text-center">
                                            <th class="bg-blue-water">Actividades</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="exclude" v-for="(actividad,k) in indicador.actividades" :key="k">
                                            <td>{{actividad.descripcion}}</td>
                                        </tr>
                                    </tbody>
                                </table>
                            </li>
                        </ul>
                    </div>
                </li>
            </ul>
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
                                <td class="text-right">{{$formatNumber(data.total)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <?php getComponent("paginacion","solicitudes_proyecto")?>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>