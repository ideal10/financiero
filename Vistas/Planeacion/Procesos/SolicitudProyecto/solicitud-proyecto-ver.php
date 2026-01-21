<?php 
    headerAdmin($data); 
    getModal("modalSectores");
    getModal("modalProgramas");
    getModal("modalProductos");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de solicitud <span class="text-danger fw-bolder">*</span>:</label>
        <input  type="date" v-model="strFecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objError.errores">
            <li class="text-danger" v-for="(data,index) in objError.errores.fecha_solicitud" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Fecha de vencimiento:</label>
        <input  type="date" :value="fechaVencimiento" disabled>
    </div>
    <div class="form-control">
        <label class="form-label">Solicitante <span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="intSolicita">
            <option value="" selected>Seleccione</option>
            <option v-for="(data,index) in arrAreas" :value="data.codigo">{{data.codigo+" - "+data.nombre}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objError.errores">
            <li class="text-danger" v-for="(data,index) in objError.errores.solicitante" :key="index">{{data}}</li>
        </ul>
    </div>
    <div class="form-control">
        <label class="form-label mb-0" for="">Total:</label>
        <input  type="text" class="text-right" :value="totalValor" disabled>
    </div>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Objeto <span class="text-danger fw-bolder">*</span>:</label>
    <textarea rows="2" v-model="strObjeto"></textarea>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objError.errores">
        <li class="text-danger" v-for="(data,index) in objError.errores.objeto" :key="index">{{data}}</li>
    </ul>
</div>
<div class="form-control">
    <label class="form-label mb-0" for="">Código bpin <span class="text-danger fw-bolder">*</span>:</label>
    <div class="d-flex">
        <input type="text" class="bg-warning cursor-pointer w-25" :value="objProyecto.bpin" readonly @dblclick="isModalBancoProyectos=true;getSearch(1,'banco_proyectos');">
        <input type="text" :value="objProyecto.objeto" disabled>
        <app-button color="primary" @click="addItem('banco_proyectos')">Agregar</app-button>
    </div>
</div>
<ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="objError.errores">
    <li class="text-danger" v-for="(data,index) in objError.errores.detalle" :key="index">{{data}}</li>
</ul>
<div class="mt-3">
    <div class="dropdown-container" v-for="(data,i) in arrDetalle" :key="i">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <span class="fw-bold text-left">{{data.bpin+"-"+data.objeto}}</span>
            <div class="d-flex gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                    <path d="M480-360 280-560h400L480-360Z"/>
                </svg>
                <app-button btn="eliminar" @click="delItem('banco_proyectos',data)"></app-button>
            </div>
        </button>
        <div class="dropdown-content-submenu w-100 no-hide">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude">
                    <div class="form-control exclude">
                        <label class="form-label">Indicador:</label>
                        <div class="d-flex">
                            <input type="text" class="bg-warning cursor-pointer w-25" v-model="data.indicador.codigo" @dblclick="getDetalle(data.id);isModalIndicadores = true">
                            <input type="text" :value="data.indicador.nombre" disabled>
                            <app-button color="primary" @click="addItem('indicador',data.indicador)">Agregar</app-button>
                        </div>
                        <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="data.errores">
                            <li class="text-danger" v-for="(data,index) in data.errores.indicador" :key="index">{{data}}</li>
                        </ul>
                    </div>
                </li>
                <li class="dropdown-item exclude" v-for="(indicador,ind) in data.indicadores_seleccionados" :key="ind">
                    <button type="button" onclick="showDropdown(this)" class=" bg-blue-water dropdown-item d-flex align-items-center justify-between w-100">
                        <span class="fw-bold">{{"Indicador: "+$formatCode(indicador.codigo,[2,2,3,2])+" - "+indicador.nombre+" | Unidad de medida: "+indicador.unidad}}</span>
                        <div class="d-flex gap-2">
                            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                <path d="M480-360 280-560h400L480-360Z"/>
                            </svg>
                            <app-button btn="eliminar" @click="delItem('indicadores',indicador)"></app-button>
                        </div>
                    </button>
                    <div class="dropdown-content-submenu w-100 no-hide">
                        <ul class="border-none p-0 no-column">
                            <li class="dropdown-item exclude">
                                <div class="form-control exclude">
                                    <label class="form-label">Meta:</label>
                                    <div class="d-flex">
                                        <input type="text" class="bg-warning cursor-pointer w-25" v-model="indicador.meta.codigo" @dblclick="getDetalle(indicador,'metas');isModalMetas = true">
                                        <input type="text" :value="indicador.meta.nombre" disabled>
                                        <app-button color="primary" @click="addItem('metas',indicador.meta)">Agregar</app-button>
                                    </div>
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="indicador.errores">
                                        <li class="text-danger" v-for="(data,index) in indicador.errores.meta" :key="index">{{data}}</li>
                                    </ul>
                                </div>
                            </li>
                            <li class="dropdown-item exclude" v-for="(meta,met) in indicador.metas_seleccionadas" :key="met">
                                <button type="button" onclick="showDropdown(this)" class=" bg-gray dropdown-item d-flex align-items-center justify-between w-100">
                                    <span class="fw-bold">{{"Meta: "+meta.codigo+" - "+meta.nombre}}</span>
                                    <div class="d-flex gap-2">
                                        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                                            <path d="M480-360 280-560h400L480-360Z"/>
                                        </svg>
                                        <app-button btn="eliminar" @click="delItem('metas',meta)"></app-button>
                                    </div>
                                </button>
                                <div class="dropdown-content-submenu w-100 no-hide">
                                    <ul class="border-none p-0 no-column">
                                        <li class="dropdown-item exclude">
                                            <div class="exclude d-flex">
                                                <div class="form-control">
                                                    <label class="form-label">Fuente:</label>
                                                    <div class="d-flex">
                                                        <input class="w-25 bg-warning cursor-pointer" 
                                                        @dblclick="getDetalle(meta,'fuentes');isModalFuentes=true;" 
                                                        readonly type="text"  
                                                        :value="meta.fuente.codigo">
                                                        <input type="input" disabled :value="meta.fuente.nombre">
                                                    </div>
                                                </div>
                                                <div class="form-control">
                                                    <label class="form-label">Valor:</label>
                                                    <div class="d-flex">
                                                        <input type="text" v-model="meta.fuente.valor_formato" @input="formatInputNumber(meta.fuente,'valor_formato','valor')" class="text-right">
                                                        <app-button color="primary" @click="addItem('fuentes',meta.fuente)">Agregar</app-button>
                                                    </div>
                                                </div>
                                            </div>
                                            <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="meta.errores">
                                                <li class="text-danger" v-for="(data,index) in meta.errores.fuente" :key="index">{{data}}</li>
                                            </ul>
                                            <table class="table fw-normal exclude" v-if="meta.fuentes_seleccionadas">
                                                <thead>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" colspan="3">Fuentes</th>
                                                    </tr>
                                                    <tr class="text-center">
                                                        <th class="bg-blue-water" >Código</th>
                                                        <th class="bg-blue-water" >Nombre</th>
                                                        <th class="bg-blue-water" >Valor</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    <tr class="dropdown-item exclude" v-for="(fuente,k) in meta.fuentes_seleccionadas" :key="k">
                                                        <td class="text-center">{{fuente.codigo}}</td>
                                                        <td>{{fuente.nombre}}</td>
                                                        <td class="w-25">
                                                            <div class="form-control">
                                                                <div class="d-flex align-items-center">
                                                                    <input type="text" v-model="fuente.valor_formato" @input="formatInputNumber(fuente,'valor_formato','valor')" placeholder="Digite valor" class="text-right">
                                                                    <app-button btn="eliminar" @click="delItem('fuentes',fuente)"></app-button>
                                                                </div>
                                                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="fuente.errores">
                                                                    <li class="text-danger" v-for="(data,index) in fuente.errores.valor" :key="index">{{data}}</li>
                                                                </ul>
                                                            </div>
                                                        </td>
                                                    </tr>
                                                    <tr>
                                                        <td colspan="2" class="text-right fw-bold">Total:</td>
                                                        <td class="text-right fw-bold">{{$formatNumber(meta.total_fuentes ? meta.total_fuentes : 0)}}</td>
                                                    </tr>
                                                </tbody>
                                            </table>
                                        </li>
                                    </ul>
                                </div>
                            </li>
                            <li class="dropdown-item exclude">
                                <div class="form-control exclude">
                                    <label class="form-label">Actividad:</label>
                                    <div class="d-flex">
                                        <input type="text" v-model="indicador.actividad" class="text-right">
                                        <app-button color="primary" @click="addItem('actividades',indicador)" >Agregar</app-button>
                                    </div>
                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="indicador.errores">
                                        <li class="text-danger" v-for="(data,index) in indicador.errores.actividades" :key="index">{{data}}</li>
                                    </ul>
                                </div>
                                <table class="table fw-normal exclude">
                                    <thead>
                                        <tr class="text-center">
                                            <th class="bg-blue-water">Actividades</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <tr class="exclude" v-for="(actividad,k) in indicador.actividades" :key="k">
                                            <td>
                                                <div class="form-control">
                                                    <div class="d-flex align-items-center">
                                                        <input type="text" class="text-right" v-model="actividad.descripcion">
                                                        <app-button btn="eliminar" @click="delItem('actividades',actividad)"></app-button>
                                                    </div>
                                                    <ul class="m-0 p-0 fs-22 list-style-none fw-bold" v-if="actividad.errores">
                                                        <li class="text-danger text-right" v-for="(data,index) in actividad.errores.actividad" :key="index">{{data}}</li>
                                                    </ul>
                                                </div>
                                            </td>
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
                                <td class="text-center">{{$formatCode(data.codigo,[2,2,3,2],'.')}}</td>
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
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrMetas" :key="index" @dblclick="selectItem(data,'metas')">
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
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrFuentes" :key="index" @dblclick="selectItem(data,'fuentes')">
                                <td class="text-center">{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td class="text-right">{{$formatNumber(data.valor)}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>