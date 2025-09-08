<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Código <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                <input type="number" class="text-center" v-model="intCodigo" disabled>
                <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre servicio <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNombreServicio">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre_servicio" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Centro costo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectCentroCosto">
                <option value="">Seleccione</option>
                <option v-for="item in arrCentroCostos" :value="item.id_cc">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.centro_costo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Unidad medida <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectUnidadMedida">
                <option value="">Seleccione</option>
                <option value="KWH">KWH</option>
                <option value="M3">M3</option>
                <option value="GASTOS DE OPERACION">GASTOS DE OPERACION</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.unidad_medida" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-50">
            <label class="form-label m-0" for="labelCheckMedidor">Uso de medidor</label>
                <div class="d-flex align-items-center" style="justify-content: center;">
                <label for="labelCheckMedidor" class="form-switch">
                    <input type="checkbox" id="labelCheckMedidor" v-model="checkUsoMedidor">
                    <span></span>
                </label>
            </div>
        </div> 
    </div>

    <h2 class="titulos m-0">Parametros contables</h2>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Cargo fijo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectCargoFijo">
                <option value="">Seleccione</option>
                <option v-for="item in arrCargoFijo" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cargo_fijo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Consumo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectConsumo">
                <option value="">Seleccione</option>
                <option v-for="item in arrConsumo" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.consumo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Subsidio cargo fijo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectSubCargoFijo">
                <option value="">Seleccione</option>
                <option v-for="item in arrSubCargoFijo" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sub_cargo_fijo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Subsidio consumo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectSubConsumo">
                <option value="">Seleccione</option>
                <option v-for="item in arrSubConsumo" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.sub_consumo" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Contribución <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectContribucion">
                <option value="">Seleccione</option>
                <option v-for="item in arrContribucion" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.contribucion" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Interes moratorio <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectInteresMoratorio">
                <option value="">Seleccione</option>
                <option v-for="item in arrInteresMoratorio" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.interes_moratorio" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Acuerdo de pago <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectAcuerdoPago">
                <option value="">Seleccione</option>
                <option v-for="item in arrAcuerdoPago" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.acuerdo_pago" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Anticipo</label>
            <select v-model="selectAnticipo">
                <option value="">Seleccione</option>
                <option v-for="item in arrAnticipos" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.anticipo" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <h2 class="titulos m-0">Parametros presupuestales</h2>

    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Dependencia <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectDependencia">
                <option value="">Seleccione</option>
                <option v-for="item in arrDependencias" :value="item.codigo">{{ item.nombre }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.dependencia" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Cuenta presupuestal <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-25" v-model="txtCodigoCuenta" @dblclick="isModalCuentas = true" readonly>
                <input type="text" v-model="txtNombreCuenta" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.cuenta_presupuestal" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Fuente <span class="text-danger fw-bolder">*</span></label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-25" v-model="txtCodigoFuente" @dblclick="getDataFuentes()" readonly>
                <input type="text" v-model="txtNombreFuente" disabled>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_fuente" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex">
        <div class="form-control" v-show="intClasificador == '3'">
            <label class="form-label m-0" for="">CPC </label>
            <div class="d-flex">
                <input type="text" class="colordobleclik w-25" v-model="txtCodigoCpc" @dblclick="getDataCpc()" readonly>
                <input type="text" v-model="txtNombreCpc" disabled>
            </div>
        </div> 
    </div>
</div>

<div v-show="isModalCuentas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar cuentas presupuestales</h5>
                <button type="button" @click="isModalCuentas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por código o nombre de la cuenta presupuestal" v-model="txtSearchCuenta" @keyup="searchModal('cuenta')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>CC/NIT</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCuentas" :key="index" @dblclick="selectItem('cuenta', item)">
                                <td class="text-center">{{item.codigo}}</td>
                                <td>{{item.nombre}}</td>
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
                <h5 class="modal-title">Buscar fuentes presupuestales</h5>
                <button type="button" @click="isModalFuentes=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por código o nombre de fuente" v-model="txtSearchFuente" @keyup.enter="getDataFuentes()">
                    </div>
                    <div class="form-control w-15">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>

                    <div class="form-control justify-between w-25">
                        <div></div>
                        <button type="button" @click="getDataFuentes()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código fuente</th>
                                <th>Nombre fuente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrFuentes" :key="index" @dblclick="selectItem('fuente', item)">
                                <td class="text-center">{{item.codigo_fuente}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrFuentes.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getDataFuentes(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getDataFuentes(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataFuentes(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataFuentes(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataFuentes(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalCpc" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar CPC servicios</h5>
                <button type="button" @click="isModalCpc=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por código o nombre de CPC" v-model="txtSearchCpc" @keyup.enter="getDataCpc()">
                    </div>
                    <div class="form-control w-15">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>

                    <div class="form-control justify-between w-25">
                        <div></div>
                        <button type="button" @click="getDataCpc()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código fuente</th>
                                <th>Nombre fuente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCpc" :key="index" @dblclick="selectItem('cpc', item)">
                                <td class="text-center">{{item.codigo_cpc}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrCpc.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getDataCpc(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getDataCpc(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataCpc(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataCpc(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataCpc(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>