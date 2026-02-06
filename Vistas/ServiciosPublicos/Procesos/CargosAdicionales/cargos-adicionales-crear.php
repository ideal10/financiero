<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="formUsuario.fecha">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Código de usuario<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="text-center colordobleclik" v-model="formUsuario.codigoUsuario" @dblclick="getDataUsuarios()" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_usuario" :key="index">{{data}}</li></ul>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.usuario_id" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre de usuario</label>
            <input type="text" v-model="formUsuario.nombreUsuario" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre_usuario" :key="index">{{data}}</li></ul>
        </div>  

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor total</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(formUsuario.valorTotal)" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor_total" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <h2 class="titulos m-0">Detalle de cargos adicionales</h2>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Otro cobro<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="colordobleclik" v-model="formOtroCobro.otroCobroNombre" @dblclick="getDataOtrosCobros()" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.otro_cobro" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Valor otro cobro<span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="formOtroCobro.otroCobroValorFormat" @input="formatInputNumber('formOtroCobro.otroCobroValorFormat', 'formOtroCobro.otroCobroValor')">
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor_otro_cobro" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Servicio</label>
            <input type="text" class="text-center" v-model="formOtroCobro.servicioNombre" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.servicio" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Tipo de cobro<span class="text-danger fw-bolder">*</span></label>
            <select v-model="formOtroCobro.tipoCobro">
                <option value="">Seleccione</option>
                <option value="I">Inmediato</option>
                <option value="U">Unico</option>
                <option value="F">Financiado</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tipo_cobro" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Número cuotas<span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="formOtroCobro.numeroCuotas" :disabled="formOtroCobro.tipoCobro != 'F'" @change="calculaValorCuota()">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.numero_cuotas" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Valor cuota</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="formOtroCobro.valorCuotaFormat" :disabled="formOtroCobro.tipoCobro != 'F'" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor_cuota" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control text-center w-50">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary mt-3" @click="agregarOtroCobroADetalle()">Agregar otro cobro</button>
            </div>
        </div> 
    </div>

    <h2 class="titulos m-0">Listado de cargos adicionales</h2>
    <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.listado_cargos_adicionales" :key="index">{{data}}</li></ul>

    <div class="overflow-auto">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Item</th>
                    <th>Otro cobro</th>
                    <th>Valor</th>
                    <th>Servicio</th>
                    <th>Tipo</th>
                    <th>Número cuotas</th>
                    <th>Valor por cuota</th>
                    <th></th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in listadoCargosAdicionales" :key="index" class="text-center">
                    <td>{{ index + 1 }}</td>
                    <td class="text-center">{{ item.otro_cobro_nombre }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor) }}</td>
                    <td>{{ item.servicio_nombre }}</td>
                    <td>{{ (item.tipo_cobro == "I") ? "Inmediato" : (item.tipo_cobro == "U") ? "Unico" : "Financiado" }}</td>
                    <td>{{ item.numero_cuotas }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor_cuota) }}</td>
                    <td>
                        <div class="d-flex align-items-center" style="justify-content: center;">
                            <app-button btn="eliminar" @click="eliminaOtroCobro(index)"></app-button>
                        </div>
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="bg-secondary fw-bold text-right">
                    <td colspan="2">Total</td>
                    <td>{{$formatNumber(formUsuario.valorTotal)}}</td>
                    <td colspan="5"></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div v-show="modalUsuarios" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar usuarios</h5>
                <button type="button" @click="modalUsuarios=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por código de usuario, nombre o documento" v-model="searchUsuario" @keyup.enter="getDataUsuarios()" >
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getDataUsuarios()">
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
                        <button type="button" @click="getDataUsuarios()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código de usuario</th>
                                <th>Código catastral</th>
                                <th>Documento</th>
                                <th>Nombre</th>
                                <th>Dirección</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrUsuarios" :key="index" @dblclick="selectItem('usuario', item)">
                                <td class="text-center">{{ item.cod_usuario }}</td>
                                <td>{{ item.cod_catastral }}</td>
                                <td class="text-center">{{ item.documento }}</td>
                                <td>{{ item.nombre_usuario }}</td>
                                <td>{{ item.direccion }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-if="arrUsuarios.length > 0" class="list-pagination-container">
                <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                <ul class="list-pagination">
                    <li v-show="paginaActual > 1" @click="getDataUsuarios(paginaActual = 1)"><< </li>
                    <li v-show="paginaActual > 1" @click="getDataUsuarios(--paginaActual)"><</li>
                    <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataUsuarios(pagina)" :key="index">{{pagina}}</li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getDataUsuarios(++paginaActual)">></li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getDataUsuarios(paginaActual = intTotalPaginas)" >>></li>
                </ul>
            </div>
        </div>
    </div>
</div>

<div v-show="modalOtrosCobros" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Otros cobros</h5>
                <button type="button" @click="modalOtrosCobros=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <label class="form-label m-0" for="">Buscar:</label>
                        <input type="search" placeholder="Buscar por nombre de otro cobro" v-model="searchOtrosCobros" @keyup.enter="getDataOtrosCobros()">
                    </div>

                    <div class="form-control w-50">
                        <label class="form-label m-0" for="">Servicio:</label>
                        <select v-model="servicioId">
                            <option value="">Seleccione</option>
                            <option v-for="item in servicios" :value="item.id">{{ item.nombre }}</option>
                        </select>
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getDataUsuarios()">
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
                        <button type="button" @click="getDataOtrosCobros()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Valor</th>
                                <th>Servicio</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrOtrosCobros" :key="index" @dblclick="selectItem('otroCobro', item)" class="text-center">
                                <td>{{ item.id }}</td>
                                <td class="text-left">{{ item.nombre }}</td>
                                <td class="text-right">{{ $formatNumber(item.valor_cobro) }}</td>
                                <td>{{ item.nombre_servicio }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrOtrosCobros.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getDataOtrosCobros(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getDataOtrosCobros(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataOtrosCobros(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataOtrosCobros(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataOtrosCobros(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>