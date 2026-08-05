<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha de recaudo<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="txtFechaRecaudo">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.fecha_recaudo" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Código de usuario<span class="text-danger fw-bolder">*</span></label>
            <input type="text" class="colordobleclik" v-model="txtCodigoUsuario" @dblclick="getUsuarios()" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.codigo_usuario" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre tercero</label>
            <input type="text" v-model="txtNombreTercero" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.nombre_tercero" :key="index">{{data}}</li></ul>
        </div> 

        <div class="form-control">
            <label class="form-label m-0" for="">Dirección</label>
            <input type="text" v-model="txtDireccion" readonly>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.direccion" :key="index">{{data}}</li></ul>
        </div> 
    </div>

    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Tarifa mensual <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(floatTarifaMensual)" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.tarifa_mensual" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Meses abonar <span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="text-center" v-model="intMesesAbonar">
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.meses_abonar" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Valor total abonar <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" :value="$formatNumber(totalAbonar)" readonly>
            </div>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.total_abono" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <div class="d-flex w-50">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Medio de pago <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectMedioPago">
                <option value="">Seleccione</option>
                <option value="caja">Caja</option>
                <option value="banco">Banco</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.medio_pago" :key="index">{{data}}</li></ul>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Banco <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectBanco" :disabled="selectMedioPago != 'banco'">
                <option value="">Seleccione</option>
                <option v-for="item in arrBancos" :value="item.cuenta_contable">{{ item.nombre_banco }} - {{ item.cuenta_bancaria }} - {{ item.tipo_cuenta }}</option>
            </select>
            <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.banco" :key="index">{{data}}</li></ul>
        </div>
    </div>

    <div class="d-flex w-50">
        <div class="form-control">
            <label class="form-label m-0" for="">Motivo <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="motivo">
        </div>
    </div>
</div>

<div v-show="isModalUsuario" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar usuarios</h5>
                <button type="button" @click="isModalUsuario=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <label class="form-label m-0" for="">Usuario</label>
                        <input type="search" placeholder="Buscar por código de usuario" v-model="searchUsuario">
                    </div>

                    <div class="form-control justify-between">
                        <label class="form-label m-0" for="">Tercero</label>
                        <input type="search" placeholder="Buscar por nombre o documento" v-model="searchTercero">
                    </div>

                    <div class="form-control justify-between">
                        <label class="form-label m-0" for="">Dirección</label>
                        <input type="search" placeholder="Buscar por dirección" v-model="searchDireccion">
                    </div>

                    <div class="form-control w-50">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina"  @change="getUsuarios()">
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
                        <button type="button" @click="getUsuarios()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr>
                                <th>Código usuario</th>
                                <th>Nombre</th>
                                <th>Documento</th>
                                <th>Dirección</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrUsuarios" :key="index" @dblclick="selectItem('usuario', item)">
                                <td>{{ item.cod_usuario }}</td>
                                <td>{{ item.nombre }}</td>
                                <td>{{ item.cedulanit }}</td>
                                <td>{{ item.direccion }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div v-if="arrUsuarios.length > 0" class="list-pagination-container">
                <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                <ul class="list-pagination">
                    <li v-show="paginaActual > 1" @click="getUsuarios(paginaActual = 1)"><< </li>
                    <li v-show="paginaActual > 1" @click="getUsuarios(--paginaActual)"><</li>
                    <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getUsuarios(pagina)" :key="index">{{pagina}}</li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getUsuarios(++paginaActual)">></li>
                    <li v-show="paginaActual < intTotalPaginas" @click="getUsuarios(paginaActual = intTotalPaginas)" >>></li>
                </ul>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>