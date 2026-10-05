<?php headerAdmin($data); ?>

<input type="hidden" value="1" ref="pageType">

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="fecha">
    </div>

    <div class="form-control w-15">
        <label class="form-label m-0" for="">Vigencia<span class="text-danger fw-bolder">*</span></label>
        <select v-model="selectVigencia" @change="getDataCreate()">
            <option disabled selected>Seleccione</option>
            <option v-for="(vig, index) in arrVigencias" :key="index" :value="vig">{{ vig }}</option>
        </select>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Observaciones<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="txtObservaciones">
    </div>
</div>

<h2 class="titulos m-0">Información registro presupuestal</h2>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Registro presupuestal<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="colordobleclik text-center" v-model="intRp" @dblclick="modalRps=true;" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Objeto<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="textObjetoRp" disabled>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Valor RP</label>
        <input type="text" class="text-right" :value="formatNumber(floatValorRp)" disabled>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Saldo</label>
        <input type="text" class="text-right" :value="formatNumber(floatSaldoRp)" disabled>
    </div>

    <div class="form-control justify-between text-center w-15">
        <label class="form-label m-0" for=""></label>
        <button type="button" @click="viewContrato()" class="btn btn-primary">Ver contrato</button>
    </div>
</div>

<h2 class="titulos m-0">Detalle articulos</h2>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Cod articulo<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="colordobleclik" v-model="intCodArticulo" @dblclick="getDataArticulos()" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre articulo</label>
        <input type="text" v-model="txtNombreArticulo" disabled>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Unidad</label>
        <input type="text" v-model="txtUnidad" disabled>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Marca</label>
        <input type="text" v-model="txtMarca">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Referencia</label>
        <input type="text" v-model="txtModelo">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Serie</label>
        <input type="text" v-model="txtSerie">
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Bodega<span class="text-danger fw-bolder">*</span></label>
        <select v-model="selectBodega">
            <option value="">Selecione</option>
            <option v-for="bodega in arrBodegas" :value="bodega">{{ bodega.nombre }}</option>
        </select>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Valor unitario<span class="text-danger fw-bolder">*</span></label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="txtValorUnitarioFormat" @input="formatInputNumber('txtValorUnitarioFormat', 'txtValorUnitario')" @change="calcularSubTotal()">
        </div>
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Cantidad<span class="text-danger fw-bolder">*</span></label>
        <input type="number" class="text-center" v-model="intCantidad" min="0" @change="calcularSubTotal()">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Valor subtotal<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="text-right" :value="formatNumber(floatValorSubTotal)" readonly>
    </div>

    <div class="form-control justify-between text-center w-50">
        <label class="form-label m-0" for=""></label>
        <button type="button" @click="addDetalle()" class="btn btn-primary">Agregar articulo</button>
    </div>
</div>

<div class="table-responsive overflow-auto" style="height:33vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Unidad</th>
                <th>Marca</th>
                <th>Referencia</th>
                <th>Serie</th>
                <th>Bodega</th>
                <th>Valor unitario</th>
                <th>Cantidad</th>
                <th>Valor subtotal</th>
                <th>Opción</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item, index) in arrDetalle" :key="index">
                <td class="text-center">{{ item.codigo }}</td>
                <td>{{ item.nombre }}</td>
                <td class="text-center">{{ item.unidad }}</td>
                <td>
                    <div class="form-control">
                        <input type="text" v-model="item.marca">
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <input type="text" v-model="item.modelo">
                    </div>
                </td>
                <td>
                    <div class="form-control">
                        <input type="text" v-model="item.serie">
                    </div>
                </td>
                <td class="text-center">{{ item.nombreBodega }}</td>
                <td class="text-right">
                    <div class="form-control">
                        <input type="text"
                            class="text-right"
                            v-model="item.valorUnitarioFormat"
                            @input="formatInputNumberItem(item, 'valorUnitarioFormat', 'valorUnitario'); updateItemFromDetail(item)">
                    </div>
                </td>
                <td class="text-center">
                    <div class="form-control">
                        <input type="number"
                            class="text-center"
                            v-model.number="item.cantidad"
                            min="0"
                            @input="updateItemFromDetail(item)">
                    </div>
                </td>
                <td class="text-right">{{ formatNumber(item.valorSubTotal) }}</td>
                <td>
                    <div class="d-flex justify-center">
                        <button type="button" @click="delItem(index)" class="btn btn-danger">x</button>
                    </div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-secondary fw-bold text-right">
                <td colspan="9">Total</td>
                <td>{{formatNumber(floatTotalDet)}}</td>
            </tr>
        </tfoot>
    </table>
</div>

<!-- MODALES -->

<div v-show="modalRps" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Listado de registros presupuestales</h5>
                <button type="button" @click="modalRps=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" v-model="txtSearchRp" @keyup="arrFilter('Rp')" placeholder="Busca por RP o Objeto">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>RP</th>
                                <th>Objeto</th>
                                <th>Valor</th>
                                <th>Saldo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrRps.length == 0">
                                <td colspan="4">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        Registros presupuestales no encontrados
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(data,index) in arrRps" :key="index" @click="fillDataFromModal('Rp', data)">
                                <td class="text-center">{{ data.idrp }}</td>
                                <td>{{ data.objeto }}</td>
                                <td class="text-right">{{ formatNumber(data.valor) }}</td>
                                <td class="text-right">{{ formatNumber(data.saldo) }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="modalArticulos" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Articulos</h5>
                <button type="button" @click="modalArticulos=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <label class="form-label m-0" for=""></label>
                        <input type="search" v-model="txtSearchArticulo" placeholder="Busca por código o nombre" @keyup.enter="getDataArticulos()">
                    </div>

                    <div class="form-control w-25">
                        <label class="form-label m-0" for="">Por página:</label>
                        <select class="text-center" v-model="selectPorPagina">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>

                    <div class="form-control justify-between text-center w-25">
                        <label class="form-label m-0" for=""></label>
                        <button type="button" @click="getDataArticulos()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código</th>
                                <th>Nombre</th>
                                <th>Unidad</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrArticulos.length == 0">
                                <td colspan="3">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        Articulo no encontrados
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(data,index) in arrArticulos" :key="index" @click="fillDataFromModal('Articulo', data)">
                                <td class="text-center w-15">{{ data.cod_articulo }}</td>
                                <td>{{ data.nombre }}</td>
                                <td class="text-center w-15">{{ data.unidad }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <div v-if="arrArticulos.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getDataArticulos(paginaActual = 1)">
                            << </li>
                        <li v-show="paginaActual > 1" @click="getDataArticulos(--paginaActual)">
                            << /li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataArticulos(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataArticulos(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataArticulos(paginaActual = intTotalPaginas)">>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
