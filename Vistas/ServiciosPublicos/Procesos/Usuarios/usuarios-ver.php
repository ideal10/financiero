<?php headerAdmin($data);?>
<div ref="rTabs" class="nav-tabs p-1">
    <div class="nav-item" :class="selectTab == 1 ? 'active' : ''" @click="selectTab=1">Información Usuario</div>
    <div class="nav-item" :class="selectTab == 2 ? 'active' : ''" @click="selectTab=2">Asignación servicios</div>
</div>

<div ref="rTabsContent" class="nav-tabs-content">
    <div class="nav-content" :class="selectTab == 1 ? 'active' : ''">
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label m-0" for="">Código de usuario <span class="text-danger fw-bolder">*</span></label>
                <div class="d-flex">
                    <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
                    <input type="text" v-model="txtCodigoUsuario" class="text-center" disabled>
                    <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
                </div> 
            </div> 

            <div class="form-control">
                <label class="form-label m-0" for="">Tipo información predial <span class="text-danger fw-bolder">*</span></label>
                <select v-model="selectTipoPredial">
                    <option value="">Seleccione</option>
                    <option value="1">Numero predial nacional (30 digitos)</option>
                    <option value="2">Información predial de cada catastro (21 a 56 digitos)</option>
                    <option value="3">Predio sin homologar (vacio)</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tipo_predial" :key="index">{{data}}</li></ul>
            </div>

            <div class="form-control">
                <label class="form-label m-0" for="">Código catastral <span class="text-danger fw-bolder">*</span></label>
                <input type="text" v-model="txtCodigoCatastral" :disabled="selectTipoPredial == 3">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_catastral" :key="index">{{data}}</li></ul>
            </div>

            <div class="form-control">
                <label class="form-label m-0" for="">Fecha creación <span class="text-danger fw-bolder">*</span></label>
                <input type="date" v-model="txtFecha" class="text-center">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_creacion" :key="index">{{data}}</li></ul>
            </div> 

            <div class="form-control">
                <label class="form-label m-0" for="">Estado servicio <span class="text-danger fw-bolder">*</span></label>
                <select v-model="selectEstadoServicio">
                    <option value="">Seleccione</option>
                    <option value="activo">Activo</option>
                    <option value="sin instalar">Sin instalar</option>
                    <option value="suspendido">Suspendido</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado_servicio" :key="index">{{data}}</li></ul>
            </div>
        </div>

        <div class="d-flex">
            <div class="form-control">
                <label class="form-label m-0" for="">Estrato</label>
                <select v-model="selectEstrato" class="text-center">
                    <option value="">Seleccione</option>
                    <option v-for="item in arrEstratos" :value="item.id">{{ item.nombre }}</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estrato" :key="index">{{data}}</li></ul>
            </div>

            <div class="form-control">
                <label class="form-label m-0" for="">Barrio <span class="text-danger fw-bolder">*</span></label>
                <input type="text" class="colordobleclik" v-model="txtNombreBarrio" @dblclick="isModalBarrios = true" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.barrio" :key="index">{{data}}</li></ul>
            </div> 

            <div class="form-control">
                <label class="form-label m-0" for="">Ruta <span class="text-danger fw-bolder">*</span></label>
                <input type="text" class="colordobleclik" v-model="txtNombreRuta" @dblclick="isModalRutas = true" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.ruta" :key="index">{{data}}</li></ul>
            </div> 

            <div class="form-control">
                <label class="form-label m-0" for="">Secuencia ruta <span class="text-danger fw-bolder">*</span></label>
                <input type="text" v-model="intSecuenciaRuta" class="text-center">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.secuencia_ruta" :key="index">{{data}}</li></ul>
            </div>

            <div class="form-control">
                <label class="form-label m-0" for="">Hogar comunitario <span class="text-danger fw-bolder">*</span></label>
                <select v-model="selectHogarComunitario">
                    <option value="">Seleccione</option>
                    <option value="1">Si</option>
                    <option value="0">No</option>
                </select>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.hogar_comunitario" :key="index">{{data}}</li></ul>
            </div>
        </div>

        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label m-0" for="">Tercero <span class="text-danger fw-bolder">*</span></label>
                <input type="text" class="colordobleclik" v-model="txtDocumentoTercero" @dblclick="getDataTerceros()" readonly>
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tercero" :key="index">{{data}}</li></ul>
            </div> 
            
            <div class="form-control">
                <label class="form-label m-0" for="">Nombre</label>
                <input type="text" v-model="txtNombreTercero" readonly>
            </div>

            <div class="form-control">
                <label class="form-label m-0" for="">Dirección tercero</label>
                <input type="text" v-model="txtDireccionTercero" readonly>
            </div>

            <div class="form-control w-50">
                <label class="form-label m-0" for="">Celular tercero</label>
                <input type="text" v-model="txtCelularTercero" readonly>
            </div>
        </div>

        <div class="d-flex">
            <div class="form-control">
                <label class="form-label m-0" for="">Dirección <span class="text-danger fw-bolder">*</span></label>
                <input type="text" v-model="txtDireccion">
                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.direccion" :key="index">{{data}}</li></ul>
            </div>
        </div>
    </div>

    <div class="nav-content" :class="selectTab == 2 ? 'active' : ''">
        <div class="table-responsive" style="height:55vh">
            <table class="table table-hover fw-normal">
                <thead>
                    <tr class="text-center">
                        <th>Código</th>
                        <th>Nombre servicio</th>
                        <th>Clase de uso</th>
                        <th>Concepto cargo fijo</th>
                        <th>Concepto consumo</th>
                        <th>Número medidor</th>
                        <th>Estado medidor</th>
                    </tr>
                </thead>
                <tbody>
                    <tr v-for="(item,index) in arrServiciosAsignados" :key="index" class="text-center">
                        <td>{{ item.id }}</td>
                        <td>{{ item.nombre }}</td>
                        <td>
                            <div class="form-control">
                                <select v-model="item.clase_uso">
                                    <option value="">Seleccione</option>
                                    <option v-for="item in arrClases" :value="item.id">{{ item.nombre }}</option>
                                </select>
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.clase_uso" :key="index">{{data}}</li></ul>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center" style="justify-content: center;">
                                <label :for="'labdelCheckCargoFijo'+index" class="form-switch">
                                    <input type="checkbox" :id="'labdelCheckCargoFijo'+index" v-model="item.check_cargo_fijo">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                        <td>
                            <div class="d-flex align-items-center" style="justify-content: center;">
                                <label :for="'labdelCheckConsumo'+index" class="form-switch">
                                    <input type="checkbox" :id="'labdelCheckConsumo'+index" v-model="item.check_consumo">
                                    <span></span>
                                </label>
                            </div>
                        </td>
                        <td>
                            <div class="form-control">
                                <input type="number" class="text-center" v-model="item.numero_medidor">
                            </div>
                        </td>
                        <td>
                            <div class="form-control">
                                <select v-model="item.estado_medidor">
                                    <option value="">Seleccione</option>
                                    <option value="1">Medidor en buen estado</option>
                                    <option value="2">Medidor dañado</option>
                                    <option value="3">Sin medidor</option>
                                </select>
                                <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.estado_medidor" :key="index">{{data}}</li></ul>
                            </div>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div v-show="isModalBarrios" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar barrios</h5>
                <button type="button" @click="isModalBarrios=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre del barrio" v-model="txtSearchBarrio" @keyup="searchModal('barrio')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="w-25">Código</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrBarrios" :key="index" @dblclick="selectItem('barrio', item)" class="text-center">
                                <td class="text-center">{{item.id}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalRutas" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar rutas</h5>
                <button type="button" @click="isModalRutas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre de la ruta" v-model="txtSearchRuta" @keyup="searchModal('ruta')">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th class="w-25">Código</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrRutas" :key="index" @dblclick="selectItem('ruta', item)" class="text-center">
                                <td class="text-center">{{item.id}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalTercero" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar terceros</h5>
                <button type="button" @click="isModalTercero=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o documento" v-model="txtSearchTercero" @keyup="getDataTerceros()" >
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getDataTerceros()">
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
                                <th class="w-25">CC/NIT</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrTerceros" :key="index" @dblclick="selectItem('tercero', item)">
                                <td>{{item.cedulanit}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-if="arrTerceros.length > 0" class="list-pagination-container">
                <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                <ul class="list-pagination">
                    <li v-show="paginaActual > 1" @click="getDataTerceros(paginaActual = 1)"><< </li>
                    <li v-show="paginaActual > 1" @click="getDataTerceros(--paginaActual)"><</li>
                    <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataTerceros(pagina)" :key="index">{{pagina}}</li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getDataTerceros(++paginaActual)">></li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getDataTerceros(paginaActual = intTotalPaginas)" >>></li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>