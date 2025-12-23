<?php 
    headerAdmin($data); 
    getModal("modalSectores");
    getModal("modalProgramas");
    getModal("modalProductos");
    getModal("modalIndicadores");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control w-50">
            <label class="form-label" for="">Consecutivo:</label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="text"  style="text-align:center;" v-model="intConsecutivo" @change="nextItem()">
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
        </div>
        <div class="form-control w-25">
            <label class="form-label">Estado:</label>
            <span :class="[intEstado == 'S' ? 'badge-success' : 'badge-danger']"class="badge">{{ intEstado == 'S' ? 'Activo' : 'Inactivo'}}</span>
        </div>
        <div class="form-control">
            <label class="form-label m-0" for="labelSelectName2">Plan de desarrollo territorial <span class="text-danger fw-bolder">*</span>:</label>
            <select id="labelSelectName2" v-model="intPlanDesarrollo" @change="getLineasEstrategicas()">
                <option value="" selected>Seleccione</option>
                <option v-for="(data,index) in arrPlanes" :key="index" :value="data.id">{{data.nombre + " - "+data.periodo}}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.plan" :key="index">{{data}}</li></ul>
        </div>
    </div>
    <div class="w-50 d-flex">
        <multiselect tag="lineas"  title="Lineas estratégicas"  :errors = "errores.lineas" required='true' format="-" search="true" :values="['id']"  :showup="['nombre']" 
            :options="arrLineas"  v-model="selectLineas">
            <template v-slot="{options}">
                <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'lineas'+index" :data="data">
                    {{data.nombre}}
                </multiselect-option>
            </template>
        </multiselect>
        <div class="form-control">
            <label class="form-label">Estado <span class="text-danger fw-bolder">*</span>:</label>
            <select v-model="intEstado">
                <option value="S">Activo</option>
                <option value="N">Inactivo</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado" :key="index">{{data}}</li></ul>
        </div>
    </div>
</div>
<div class="d-flex">
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Sector <span class="text-danger fw-bolder">*</span>:</label>
            <input type="input" class="bg-warning cursor-pointer" readonly :value="objSector.codigo" @dblclick="isModalSectores=true;getSearch(1,'sectores');">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Programa <span class="text-danger fw-bolder">*</span>:</label>
            <input type="input" class="bg-warning cursor-pointer" readonly :value="objPrograma.codigo" @dblclick="isModalProgramas=true;getSearch(1,'programas');">
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Producto <span class="text-danger fw-bolder">*</span>:</label>
            <input type="input" class="bg-warning cursor-pointer" readonly :value="objProducto.codigo" @dblclick="isModalProductos=true;getSearch(1,'productos');">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Indicador producto <span class="text-danger fw-bolder">*</span>:</label>
            <div class="d-flex">
                <input type="input" class="bg-warning cursor-pointer" readonly :value="objIndicador.codigo" @dblclick="isModalIndicadores=true;getSearch(1,'indicadores');">
                <app-button color="primary" @click="addItem()">Agregar</app-button>
            </div>
        </div>
    </div>
</div>
<div class="mt-3">
    <div class="dropdown-container" v-for="(data,i) in arrIndicadores" :key="i">
        <button type="button" onclick="showDropdown(this)" class=" bg-blue-light dropdown-item d-flex align-items-center justify-between w-100">
            <span class="fw-bold">{{data.tipo+": "+formatCodigo(data.codigo,[2,2,3,2])+" - "+data.nombre}}</span>
            <div class="d-flex gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                    <path d="M480-360 280-560h400L480-360Z"/>
                </svg>
                <app-button btn="eliminar" @click="delItem('',data)"></app-button>
            </div>
        </button>
        <div class="dropdown-content-submenu w-100 no-hide">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude">
                    <div class="exclude d-flex">
                        <div class="form-control">
                            <label class="form-label">Código de meta:</label>
                            <input type="text" v-model="data.meta.codigo">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Nombre de meta:</label>
                            <input type="text" v-model="data.meta.nombre">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Unidad de medida:</label>
                            <input type="text" :value="data.meta.unidad" disabled>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Tendencia de meta:</label>
                            <select v-model="data.meta.tendencia">
                                <option value="">Seleccione</option>
                                <option value="no acumulada">No acumulada</option>
                                <option value="acumulada">Acumulada</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Tipo de meta:</label>
                            <select v-model="data.meta.tipo_linea">
                                <option value="">Seleccione</option>
                                <option value="incremento">Incremento</option>
                                <option value="reduccion">Reducción</option>
                                <option value="mantenimiento">Mantenimiento</option>
                            </select>
                        </div>
                        <div class="form-control">
                            <label class="form-label">Linea base:</label>
                            <input type="text" v-model="data.meta.linea_base">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Cantidad - cuatrenio:</label>
                            <div class="d-flex">
                                <input type="number" v-model="data.meta.cantidad" class="text-center">
                                <app-button color="primary" @click="addItem('meta',data)">Agregar</app-button>
                            </div>
                        </div>
                    </div>
                </li>
                <li class="dropdown-item exclude" v-for="(meta,index) in data.metas" :key="index">
                    <table class="table fw-normal exclude">
                        <thead>
                            <tr>
                                <td>Código de meta</td>
                                <td>
                                    <div class="form-control">
                                        <input type="text" v-model="meta.codigo">
                                    </div>
                                </td>
                                <td>Nombre de meta</td>
                                <td>
                                    <div class="form-control">
                                        <input type="text" v-model="meta.nombre">
                                    </div>
                                </td>
                                <td>Unidad de medida</td>
                                <td>
                                    <div class="form-control">
                                        <input type="text" :value="meta.unidad" disabled>
                                    </div>
                                </td>
                                <td>Tendencia de meta</td>
                                <td>
                                    <div class="form-control">
                                        <select v-model="meta.tendencia">
                                            <option value="">Seleccione</option>
                                            <option value="no acumulada">No acumulada</option>
                                            <option value="acumulada">Acumulada</option>
                                        </select>
                                    </div>
                                </td>
                            </tr>
                            <tr>
                                <td>Tipo de meta</td>
                                <td>
                                    <div class="form-control">
                                        <select v-model="meta.tipo_linea">
                                            <option value="">Seleccione</option>
                                            <option value="incremento">Incremento</option>
                                            <option value="reduccion">Reducción</option>
                                            <option value="mantenimiento">Mantenimiento</option>
                                        </select>
                                    </div>
                                </td>
                                <td>Linea base</td>
                                <td>
                                    <div class="form-control">
                                        <input type="text" v-model="meta.linea_base">
                                    </div>
                                </td>
                                <td>Cantidad - cuatrenio</td>
                                <td colspan="3">
                                    <div class="form-control">
                                        <div class="d-flex">
                                            <input type="text" v-model="meta.cantidad">
                                            <app-button btn="eliminar" @click="delItem('meta',meta)"></app-button>
                                        </div>
                                    </div>
                                </td>
                            </tr>
                            <tr class="text-center">
                                <th colspan="2">Periodo</th>
                                <th colspan="2">Cantidad</th>
                                <th colspan="4">Observaciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr class="dropdown-item exclude" v-for="(cuatrenio,k) in meta.cuatrenio" :key="k">
                                <td colspan="2" class="text-center">{{cuatrenio.periodo}}</td>
                                <td colspan="2" class="text-center w-25">
                                    <div class="form-control">
                                        <input type="text" v-model="cuatrenio.cantidad" placeholder="Digite cantidad" class="text-center">
                                    </div>
                                </td>
                                <td colspan="4" class="text-center">
                                    <div class="form-control">
                                        <input type="text" v-model="cuatrenio.observaciones" placeholder="Observaciones">
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </li>
            </ul>
        </div>
    </div>
</div>
<?php footerAdmin($data); ?>