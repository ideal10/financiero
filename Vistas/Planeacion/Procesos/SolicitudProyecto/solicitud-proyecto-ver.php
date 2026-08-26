<?php 
    headerAdmin($data); 
    getModal("modalBancoProyectos");
    getModal("modalIndicadores");
    getModal("Planeacion/modalMetas");
    getModal("Planeacion/modalFuentes");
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
        <label class="form-label mb-0" for="">Estado:</label>
        <span :class="[strEstado == 'S'  ? 'badge-warning' : strEstado == 'A' ? 'badge-success' : 'badge-danger']" class="badge">
            {{ strEstado == 'S' ? 'Pendiente' : strEstado == 'A' ? 'Aprobado' : 'Anulado' }}
        </span>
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
        <label class="form-label mb-0">Solicitante <span class="text-danger fw-bolder">*</span>:</label>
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

<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item active" @click="showTab(1)">Vigencia actual</div>
    <div class="nav-item" @click="showTab(2)">Vigencias futuras</div>
</div>
<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content active">
        <div class="form-control" v-if="strEstado == 'S'">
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
                        <app-button btn="eliminar" v-if="strEstado == 'S'" @click="intBpin =data.id;delItem('banco_proyectos',data)"></app-button>
                    </div>
                </button>
                <div class="dropdown-content-submenu w-100 no-hide">
                    <ul class="border-none p-0 no-column">
                        <li class="dropdown-item exclude" v-if="strEstado == 'S'">
                            <div class="form-control exclude">
                                <label class="form-label">Indicador:</label>
                                <div class="d-flex">
                                    <input type="text" class="bg-warning cursor-pointer w-25" v-model="data.indicador.codigo" @dblclick="isModalIndicadores=true;intBpin=data.id;getSearch(1,'indicadores');">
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
                                    <app-button btn="eliminar" v-if="strEstado == 'S'" @click="intBpin =data.id;strIndicador = indicador.codigo;delItem('indicadores',indicador)"></app-button>
                                </div>
                            </button>
                            <div class="dropdown-content-submenu w-100 no-hide">
                                <ul class="border-none p-0 no-column">
                                    <li class="dropdown-item exclude" v-if="strEstado == 'S'">
                                        <div class="form-control exclude">
                                            <label class="form-label">Meta:</label>
                                            <div class="d-flex">
                                                <input type="text" class="bg-warning cursor-pointer w-25" v-model="indicador.meta.codigo" 
                                                @dblclick="isModalMetas = true;strIndicador=indicador.codigo;getSearch(1,'metas')">
                                                <input type="text" :value="indicador.meta.nombre" disabled>
                                                <app-button color="primary" v-if="strEstado == 'S'" @click="addItem('metas',indicador.meta)">Agregar</app-button>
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
                                                <app-button btn="eliminar" v-if="strEstado == 'S'" @click="intBpin =data.id;strIndicador = indicador.codigo;strMeta=meta.codigo;delItem('metas',meta)"></app-button>
                                            </div>
                                        </button>
                                        <div class="dropdown-content-submenu w-100 no-hide">
                                            <ul class="border-none p-0 no-column">
                                                <li class="dropdown-item exclude">
                                                    <div class="exclude d-flex" v-if="strEstado == 'S'">
                                                        <div class="form-control">
                                                            <label class="form-label">Fuente:</label>
                                                            <div class="d-flex">
                                                                <input class="w-25 bg-warning cursor-pointer" 
                                                                @dblclick="isModalFuentes=true;strMeta=meta.codigo;getSearch(1,'fuentes')" 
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
                                                                <th class="bg-blue-water" colspan="4">Fuentes</th>
                                                            </tr>
                                                            <tr class="text-center">
                                                                <th class="bg-blue-water" >Código</th>
                                                                <th class="bg-blue-water" >Nombre</th>
                                                                <th class="bg-blue-water" >Medio pago</th>
                                                                <th class="bg-blue-water" >Valor</th>
                                                            </tr>
                                                        </thead>
                                                        <tbody>
                                                            <tr class="dropdown-item exclude" v-for="(fuente,k) in meta.fuentes_seleccionadas" :key="k">
                                                                <td class="text-center">{{fuente.codigo}}</td>
                                                                <td>{{fuente.nombre}}</td>
                                                                <td class="text-center">{{fuente.medio_pago}}</td>
                                                                <td class="w-25">
                                                                    <div class="form-control">
                                                                        <div class="d-flex align-items-center">
                                                                            <input type="text" v-model="fuente.valor_formato" :disabled ="strEstado == 'S' ? false : true" @input="formatInputNumber(fuente,'valor_formato','valor')" placeholder="Digite valor" class="text-right">
                                                                            <app-button btn="eliminar" v-if="strEstado == 'S'" 
                                                                            @click="intBpin =data.id;strIndicador = indicador.codigo;strMeta=meta.codigo;delItem('fuentes',fuente)"></app-button>
                                                                        </div>
                                                                        <ul class="m-0 p-0 fs-22 list-style-none fw-bold exclude" v-if="fuente.errores">
                                                                            <li class="text-danger" v-for="(data,index) in fuente.errores.valor" :key="index">{{data}}</li>
                                                                        </ul>
                                                                    </div>
                                                                </td>
                                                            </tr>
                                                            <tr>
                                                                <td colspan="3" class="text-right fw-bold">Total:</td>
                                                                <td class="text-right fw-bold">{{$formatNumber(meta.total_fuentes ? meta.total_fuentes : 0)}}</td>
                                                            </tr>
                                                        </tbody>
                                                    </table>
                                                </li>
                                            </ul>
                                        </div>
                                    </li>
                                    <li class="dropdown-item exclude">
                                        <div class="form-control exclude" v-if="strEstado == 'S'">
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
                                                                <input type="text" class="text-right" :disabled ="strEstado == 'S' ? false : true" v-model="actividad.descripcion">
                                                                <app-button v-if="strEstado == 'S'" btn="eliminar" @click="intBpin =data.id;strIndicador = indicador.codigo;delItem('actividades',actividad)"></app-button>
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
    </div>
    <div class="nav-content">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label m-0" for="">Nùmero del acuerdo</label>
                <input type="text" v-model="objVigenciaFutura.numero">
            </div>
            <div class="form-control">
                <label class="form-label m-0" for="">Objeto</label>
                <input type="text" v-model="objVigenciaFutura.objeto">
            </div>
        </div>
        <h5 class="titulos m-0">Detalle</h5>
        <div v-if="strEstado == 'S'">
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label m-0" for="">Vigencia</label>
                    <input type="number" v-model="objVigenciaFutura.vigencia">
                </div>
                <div class="form-control">
                    <label class="form-label m-0" for="">Sector</label>
                    <input type="text" v-model="objVigenciaFutura.sector">
                </div>
                <div class="form-control">
                    <label class="form-label m-0" for="">Fuente</label>
                    <input type="text" v-model="objVigenciaFutura.fuente">
                </div>
            </div>
            <div class="d-flex">
                <div class="form-control">
                    <label class="form-label m-0" for="">Proyecto</label>
                    <input type="text" v-model="objVigenciaFutura.proyecto">
                </div>
                <div class="form-control">
                    <label class="form-label m-0" for="">Valor</label>
                    <div class="d-flex">
                        <input class="text-right" type="text" v-model="objVigenciaFutura.valor_formato" @input="formatInputNumber(objVigenciaFutura,'valor_formato','valor')">
                        <app-button color="primary" @click="addItem('vigencias')">Agregar</app-button>
                    </div>
                </div>
            </div>
        </div>
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Vigencia</th>
                    <th>Sector</th>
                    <th>Fuente</th>
                    <th>Proyecto</th>
                    <th>Valor</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr tr v-for="(det,index) in objVigenciaFutura.detalle" :key="index" class="text-center">
                    <td>{{det.vigencia}}</td>
                    <td>{{det.sector}}</td>
                    <td>{{det.fuente}}</td>
                    <td>{{det.proyecto}}</td>
                    <td class="text-right">{{det.valor_formato}}</td>
                    <td class="d-flex justify-center">
                        <app-button btn="eliminar"  @click="delItem('vigencias',index)" v-if="strEstado == 'S'"></app-button>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
</div>

<?php footerAdmin($data); ?>