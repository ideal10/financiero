<?php 
    headerAdmin($data); 
    getModal("modalSectores");
    getModal("modalProgramas");
    getModal("modalProductos");
    getModal("modalIndicadores");
?>
<p class="ms-1">Todos los campos con (<span class="text-danger fw-bolder">*</span>) son obligatorios.</p>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="labelSelectName2">Plan de desarrollo territorial <span class="text-danger fw-bolder">*</span>:</label>
        <select id="labelSelectName2" v-model="intPlanDesarrollo" @change="getLineasEstrategicas()">
            <option value="" selected>Seleccione</option>
            <option v-for="(data,index) in arrPlanes" :key="index" :value="data.id">{{data.nombre + " - "+data.periodo}}</option>
        </select>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.seccion" :key="index">{{data}}</li></ul>
    </div>
    <multiselect tag="lineas"  title="Lineas estratégicas"  format="-" search="true" :values="['id']"  :showup="['nombre']" 
        :options="arrLineas"  v-model="selectLineas">
        <template v-slot="{options}">
            <multiselect-option v-for="(data,index) in options"  :key="index"  :checked="data.is_checked" :tag="'lineas'+index" :data="data">
                {{data.nombre}}
            </multiselect-option>
        </template>
    </multiselect>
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
        <div class="form-control">
            <label class="form-label mb-0" for="">Subprograma <span class="text-danger fw-bolder">*</span>:</label>
            <input type="input" class="cursor-pointer" disabled :value="objPrograma.codigo_subprograma">
        </div>
    </div>
    <div class="w-50 d-flex">
        <div class="form-control">
            <label class="form-label mb-0" for="">Producto <span class="text-danger fw-bolder">*</span>:</label>
            <input type="input" class="bg-warning cursor-pointer" readonly :value="objProducto.codigo" @dblclick="isModalProductos=true;getSearch(1,'productos');">
        </div>
        <div class="form-control">
            <label class="form-label mb-0" for="">Indicador producto:</label>
            <div class="d-flex">
                <input type="input" class="bg-warning cursor-pointer" readonly :value="objIndicador.codigo" @dblclick="isModalIndicadores=true;getSearch(1,'indicadores');">
                <app-button color="primary" @click="addItem()">Agregar</app-button>
            </div>
        </div>
    </div>
</div>
<h2 class="titulos mt-2 mb-2">Indicadores y metas</h2>
<div class="table-responsive overflow-auto" style="height:45vh">
    <div class="dropdown-container" v-for="(data,i) in arrIndicadores" :key="i">
        <button type="button" onclick="showDropdown(this)" class="dropdown-item hover-primary d-flex align-items-center justify-between w-100">
            <span>{{data.nombre}}</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                <path d="M480-360 280-560h400L480-360Z"/>
            </svg>
        </button>
        <div class="dropdown-content-submenu d-none w-100">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude">
                    <div class="exclude d-flex">
                        <div class="form-control">
                            <label class="form-label">Código de la meta:</label>
                            <input type="text">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Descripción:</label>
                            <input type="text">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Valor:</label>
                            <div class="d-flex">
                                <input type="number">
                                <app-button color="primary" @click="addItem('meta',data)">Agregar</app-button>
                            </div>
                        </div>
                    </div>
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Valor</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(meta,j) in data.metas" :key="j">
                                <td class="text-center">{{meta.codigo}}</td>
                                <td class="text-center">{{meta.descripcion}}</td>
                                <td class="text-center">{{meta.valor}}</td>
                                <td>
                                    <div class="d-flex justify-center">
                                        <app-button btn="eliminar" @click="delItem(data)"></app-button>
                                    </div>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </li>
            </ul>
        </div>
    </div>
    <div class="dropdown-container">
        <button type="button" onclick="showDropdown(this)" class="dropdown-item hover-primary d-flex align-items-center justify-between w-100">
            <span>Indicador 2</span>
            <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" width="20px" fill="#5f6368">
                <path d="M480-360 280-560h400L480-360Z"/>
            </svg>
        </button>
        <div class="dropdown-content-submenu d-none w-100">
            <ul class="border-none p-0 no-column">
                <li class="dropdown-item exclude">
                    <div class="exclude d-flex">
                        <div class="form-control">
                            <label class="form-label">Código de la meta:</label>
                            <input type="text">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Descripción:</label>
                            <input type="text">
                        </div>
                        <div class="form-control">
                            <label class="form-label">Valor programado:</label>
                            <div class="d-flex">
                                <input type="text">
                                <app-button color="primary">Agregar</app-button>
                            </div>
                        </div>
                    </div>
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Descripción</th>
                                <th>Meta</th>
                                <th>Opciones</th>
                            </tr>
                        </thead>
                        <tbody>
                            
                        </tbody>
                    </table>
                </li>
            </ul>
        </div>
    </div>
</div>


<?php footerAdmin($data); ?>