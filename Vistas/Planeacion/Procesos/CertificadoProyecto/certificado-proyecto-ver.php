<?php  headerAdmin($data); ?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label" for="">Consecutivo:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Estado:</label>
            <span :class="[strEstado == 'CE' ? 'badge-success' : 'badge-danger']"class="badge">{{ strEstado == 'CE' ? 'Activo' : 'Anulado'}}</span>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Fecha de certificado <span class="text-danger fw-bolder">*</span>:</label>
            <input  type="date" v-model="strFecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objSolicitud.errores">
                <li class="text-danger" v-for="(data,index) in objSolicitud.errores.fecha" :key="index">{{data}}</li>
            </ul>
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Solicitud de proyecto:</label>
            <input type="text" class="text-center" disabled :value="objSolicitud.id">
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
            <label class="form-label mb-0" for="">Total certificado:</label>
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
            <input class="w-25"  disabled type="text" :value="objSolicitud.proyecto.bpin">
            <input type="input" disabled :value="objSolicitud.proyecto.objeto">
        </div>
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
                    <input class="w-25"  disabled type="text" :value="objSolicitud.proyecto.dependencia">
                    <input type="input" disabled :value="objSolicitud.proyecto.nombre_dependencia">
                </div>
            </div>
        </div>
        <div class="w-50 d-flex">
            <div class="form-control">
                <label class="form-label">Total programado:</label>
                <input class="text-right" disabled :value="formatMoney(objSolicitud.proyecto.total_programado ? objSolicitud.proyecto.total_programado : 0)">
            </div>
        </div>
    </div>
    <div class="dropdown-container" v-for="(data,k) in objSolicitud.detalle" :key="k">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <div class="d-flex gap-4">
                <span class="fw-bold">{{"Producto: "+formatCodigo(data.codigo_producto,[2,2,3])+" - "+data.nombre_producto}}</span>
                <span class="fw-bold">{{"Valor certificado: "+formatMoney(data.valor)}}</span>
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
                <li class="dropdown-item exclude" v-for="(indicador,ind) in data.indicadores_seleccionados" :key="ind">
                    <button type="button" onclick="showDropdown(this)" class=" bg-blue-water dropdown-item d-flex align-items-center justify-between w-100">
                        <span class="fw-bold">{{"Indicador: "+formatCodigo(indicador.codigo,[2,2,3,2])+" - "+indicador.nombre+" | Unidad de medida: "+indicador.unidad}}</span>
                        <div class="d-flex gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                <path d="M480-360 280-560h400L480-360Z"/>
                            </svg>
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
                            </li>
                            <li class="dropdown-item exclude" v-for="(meta,met) in indicador.metas_seleccionadas" :key="met">
                                <button type="button" onclick="showDropdown(this)" class=" bg-gray dropdown-item d-flex align-items-center justify-between w-100">
                                    <span class="fw-bold text-left">{{"Meta: "+meta.codigo+" - "+meta.nombre}}</span>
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
                                                    <label class="form-label">Cantidad certificada:</label>
                                                    <input type="text" class="text-center" disabled :value="meta.cantidad"> 
                                                </div>
                                            </div>
                                        </li>
                                        <li class="dropdown-item exclude">
                                            <table class="table fw-normal exclude" v-if="meta.fuentes_seleccionadas">
                                                <thead>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" colspan="6">Fuentes</th>
                                                    </tr>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" >Código</th>
                                                        <th class="bg-blue-water" >Nombre</th>
                                                        <th class="bg-blue-water" >Valor programado</th>
                                                        <th class="bg-blue-water" >Valor a certificar</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr class="dropdown-item exclude" v-for="(fuente,k) in meta.fuentes_seleccionadas" :key="k">
                                                        <td class="text-center">{{fuente.codigo}}</td>
                                                        <td>{{fuente.nombre}}</td>
                                                        <td class="text-right">{{formatMoney(fuente.valor_programado)}}</td>
                                                        <td class="w-25">
                                                            <div class="form-control">
                                                                <div class="d-flex align-items-center">
                                                                    <input type="text" :value="fuente.valor" disabled @keyup="changeValor(meta)" placeholder="Digite valor" class="text-right">
                                                                </div>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                </tbody>
                                                <tfoot>
                                                    <tr>
                                                        <td colspan="3" class="text-right fw-bold">Total:</td>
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
<?php footerAdmin($data); ?>