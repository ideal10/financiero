<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <multiselect tag="tipo"  title="Tipo comprobante" all="false" search="true" format="-" :values="['codigo']"  :showup="['nombre']" @change="getConsecutivo()" 
                :options="arrTipoComprobantes"  v-model="selectTipoComprobante">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options"  :key="data.codigo || index"  :checked="data.is_checked" :tag="'tipo'+(data.codigo !== undefined ? data.codigo : index)" :data="data">
                        {{data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Consecutivo</label>
            <input type="text" v-model="intConsecutivo" class="text-center" disabled>
        </div>


        <div class="form-control w-50">
            <label class="form-label m-0" for="">Fecha <span class="text-danger fw-bolder">*</span></label>
            <input type="date" v-model="txtFecha" class="text-center">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Diferencia</label>
            <h4 class="text-center mb-0 mt-0">{{ $formatNumber(floatDiferencia) }}</h4>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Concepto <span class="text-danger fw-bolder">*</span></label>
            <textarea v-model="txtConcepto" style="resize: none;" placeholder="Descripción del comprobante contable"></textarea>
        </div>
    </div>

    <h2 class="titulos m-0">Cargue con plantilla</h2>

    <div class="d-flex w-50">
        <div class="form-control justify-between w-50">
            <label class="form-label" for=""></label>
            <button type="button" class="btn btn-primary btn-sm" @click="descargarFormato()">Descargar plantilla</button>
        </div>

        <div class="form-control justify-between">
            <label class="form-label" for=""></label>
            <input type="file" id="inputFileElementId" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet, application/vnd.ms-excel" @change="capturarFormato($event)">
        </div>

        <div class="form-control justify-between w-50">
            <label class="form-label" for=""></label>
            <button type="button" class="btn btn-primary btn-sm m-0" @click="cargueFormato()">Cargar plantilla</button>    
        </div>
    </div>

    <h2 class="titulos m-0">Detalle comprobante contable</h2>

    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Cuenta contable <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtNumeroCuenta" class="colordobleclik" @dblclick="despliegaModal('Cuentas')" @change="searchNombre('Cuenta', txtNumeroCuenta)">
        </div>

        <div class="form-control justify-between">
            <label class="form-label m-0" for=""></label>
            <input type="text" v-model="txtNombreCuenta" disabled>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Tercero <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDocumentoTercero" class="colordobleclik" @dblclick="despliegaModal('Terceros')" @change="searchNombre('Tercero', txtDocumentoTercero)">
        </div>

        <div class="form-control justify-between">
            <label class="form-label m-0" for=""></label>
            <input type="text" v-model="txtNombreTercero" disabled>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Centro costo <span class="text-danger fw-bolder">*</span></label>
            <select v-model="selectCentroCosto">
                <option value="">Seleccione</option>
                <option v-for="item in arrCentroCostos" :value="item.id_cc">{{ item.nombre }}</option>
            </select>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Detalle <span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtDetalle" placeholder="Descripción del registro">
        </div>        

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Valor debito <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" v-model="floatValorDebitoFormat" class="text-right" @input="formatInputNumber('floatValorDebitoFormat', 'floatValorDebito')">
            </div>
        </div>        

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Valor credito <span class="text-danger fw-bolder">*</span></label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" v-model="floatValorCreditoFormat" class="text-right" @input="formatInputNumber('floatValorCreditoFormat', 'floatValorCredito')">
            </div>
        </div>        

        <div class="form-control justify-between w-15">
            <label class="form-label" for=""></label>
            <button type="button" class="btn btn-primary btn-sm m-0" @click="addItem()">Agregar</button>
        </div>
    </div>

    <div class="overflow-y">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Cuenta</th>
                    <th>Tercero</th>
                    <th>Centro costo</th>
                    <th>Detalle</th>
                    <th>Valor debito</th>
                    <th>Valor credito</th>
                    <th>Opción</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrItems" :key="index">
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="colordobleclik" :value="item.cuenta" @dblclick="despliegaModal('Cuentas', index)" readonly>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="colordobleclik" :value="item.tercero" @dblclick="despliegaModal('Terceros', index)" readonly>
                            </div>
                        </div>
                    </td>
                    <td class="text-center">
                        <div class="d-flex">
                            <div class="form-control">
                                <select v-model="item.centro_costo">
                                    <option value="">Seleccione</option>
                                    <option v-for="item in arrCentroCostos" :value="item.id_cc">{{ item.nombre }}</option>
                                </select>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" v-model="item.detalle">
                            </div>
                        </div>
                    </td>
                    <td style="width: 130px;">
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.valor_debito_format" @input="formatInputNumberArray(index, 'valor_debito_format', 'valor_debito')" @change="cambioValores(index)" :readonly="item.valor_credito != 0">
                            </div>
                        </div>
                    </td>

                    <td style="width: 130px;">
                        <div class="d-flex">
                            <div class="form-control">
                                <input type="text" class="text-right" v-model="item.valor_credito_format" @input="formatInputNumberArray(index, 'valor_credito_format', 'valor_credito')" @change="cambioValores(index)" :readonly="item.valor_debito != 0">
                            </div>
                        </div>
                    </td>

                    <td class="text-center" style="width: 80px;">
                        <div>
                            <button class="me-3 btn btn-danger btn-sm" @click="eliminarItem(index)">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="fw-bold">
                    <td class="text-right" colspan="4">Total:</td>
                    <td class="text-right">{{$formatNumber(floatValorTotalDebito)}}</td>
                    <td class="text-right">{{$formatNumber(floatValorTotalCredito)}}</td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div v-show="isModalCuentas" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Catalogo de cuentas contables</h5>
                <button type="button" @click="isModalCuentas=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar número o nombre de cuenta" v-model="txtSearchCuenta" @input="onSearchCuenta">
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
                        <button type="button" @click="getCuentasContables()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Número de cuenta</th>
                                <th>Nombre de cuenta</th>
                                <th>Naturaleza</th>
                                <th>Tipo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrCuentas" :key="index" @dblclick="selectItem('Cuenta', item)">
                                <td>{{ item.cuenta }}</td>
                                <td>{{ item.nombre }}</td>
                                <td class="text-center">{{ item.naturaleza }}</td>
                                <td class="text-center">{{ item.tipo }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div v-if="arrCuentas.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getCuentasContables(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getCuentasContables(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getCuentasContables(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getCuentasContables(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getCuentasContables(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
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
                        <input type="search" placeholder="Buscar por documento o nombre" v-model="txtSearchTercero" @input="onSearchTercero">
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
                        <button type="button" @click="getTerceros()" class="btn btn-primary">Buscar</button>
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
                            <tr v-for="(item,index) in arrTerceros" :key="index" @dblclick="selectItem('Tercero', item)">
                                <td class="text-center">{{item.cedulanit}}</td>
                                <td>{{item.nombre}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrTerceros.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getTerceros(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getTerceros(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getTerceros(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getTerceros(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getTerceros(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data);?>