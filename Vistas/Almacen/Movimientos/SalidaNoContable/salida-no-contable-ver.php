<?php headerAdmin($data); ?>

<input type="hidden" value="2" ref="pageType">

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Consecutivo:</label>
        <div class="d-flex">
            <button type="button" class="btn btn-primary" @click="nextItem('prev')"><</button>
            <input type="text" style="text-align:center;" :value="arrViewCab.consecutivo" @change="nextItem()" readonly>
            <button type="button" class="btn btn-primary" @click="nextItem('next')">></button>
        </div>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="txtfecha" :disabled="arrViewCab.estado == 'N'">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Observaciones<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="txtObservaciones" :disabled="arrViewCab.estado == 'N'">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Tercero destinatario</label>
        <input type="text" class="colordobleclik" v-model="txtTerceroDestinatario" @dblclick="arrViewCab.estado != 'N' ? isModalTerceros=true : null" :disabled="arrViewCab.estado == 'N'" readonly>
    </div>

    <div class="form-control w-15">
        <label class="form-label m-0" for="">Estado:</label>
        <div class="text-center">
            <span :class="arrViewCab.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                {{ arrViewCab.estado == 'S' ? "Activo" : "Anulado" }}
            </span>
        </div>
    </div>
</div>

<h2 class="titulos m-0">Detalle articulos</h2>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Bodega<span class="text-danger fw-bolder">*</span></label>
        <select v-model="selectBodega" :disabled="arrViewCab.estado == 'N'">
            <option value="">Selecione</option>
            <option v-for="bod in bodegas" :value="bod">{{ bod.nombre }}</option>
        </select>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Cod articulo<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="colordobleclik" v-model="intCodArticulo" @dblclick="arrViewCab.estado != 'N' ? getDataArticulos() : null" :disabled="arrViewCab.estado == 'N'" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre articulo</label>
        <input type="text" v-model="txtNameArticulo" disabled>
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Referencia</label>
        <input type="text" v-model="txtReferencia" :disabled="arrViewCab.estado == 'N'">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Unidad</label>
        <input type="text" class="text-center" v-model="txtUnidad" disabled>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Cantidad en bodega</label>
        <input type="text" class="text-center" v-model="intCantidadBodega" disabled>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Cantidad salida</label>
        <input type="number" class="text-center" v-model="intCantidadSalida" @change="calcularValorTotal()" :disabled="arrViewCab.estado == 'N'">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Valor unitario</label>
        <input type="text" class="text-right" :value="viewFormatNumber(floatValorUnitario)" disabled>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Valor total</label>
        <input type="text" class="text-right" :value="viewFormatNumber(floatValorTotal)" disabled>
    </div>

    <div class="form-control justify-between text-center w-50">
        <label class="form-label m-0" for=""></label>
        <button type="button" @click="addDet()" class="btn btn-primary" :disabled="arrViewCab.estado == 'N'">Agregar articulo</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Nombre</th>
                <th>Referencia</th>
                <th>Unidad</th>
                <th>Bodega</th>
                <th>Valor unitario</th>
                <th>Cantidad salida</th>
                <th>Cantidad disponible</th>
                <th>Valor subtotal</th>
                <th>Opción</th>
            </tr>
        </thead>
        <tbody>
            <tr v-show="arrItems.length == 0">
                <td colspan="10">
                    <div style="text-align: center; font-size:large" class="h4 text-center">
                        No hay artículos agregados
                    </div>
                </td>
            </tr>
            <tr v-for="(item, index) in arrItems" class="text-center">
                <td>{{ item.codigo }}</td>
                <td class="text-left">{{ item.nombre }}</td>
                <td class="text-left">{{ item.modelo }}</td>
                <td>{{ item.unidad }}</td>
                <td>{{ item.nombreBodega }}</td>
                <td>{{ viewFormatNumber(item.valorUnitario) }}</td>
                <td>
                    <div class="form-control">
                        <input
                            type="number"
                            class="text-center"
                            v-model.number="item.cantidad"
                            min="1"
                            :max="item.totalStock"
                            :disabled="arrViewCab.estado == 'N'"
                            @change="updateItem(index)">
                    </div>
                </td>
                <td>{{ item.cantidadDisponible }}</td>
                <td>{{ viewFormatNumber(item.valorSubTotal) }}</td>
                <td>
                    <div class="d-flex justify-center">
                        <button type="button" @click="delItem(index)" class="btn btn-danger" :disabled="arrViewCab.estado == 'N'">x</button>
                    </div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-secondary fw-bold text-right">
                <td colspan="8">Total</td>
                <td>{{ viewFormatNumber(floatTotalItems) }}</td>
            </tr>
        </tfoot>
    </table>
</div>

<!-- Modales -->
<div v-show="modalArticulos" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Inventario disponible de {{ selectBodega.nombre }}</h5>
                <button type="button" @click="modalArticulos=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" v-model="txtSearchArticulo" @keyup="arrFilter('Articulo')" placeholder="Busca por codigo o nombre de articulo">
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Codigo articulo</th>
                                <th>Nombre articulo</th>
                                <th>Unidad</th>
                                <th>Unidades disponibles</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrArticulos.length == 0">
                                <td colspan="4">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        Inventario no encontrados
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(data,index) in arrArticulos" :key="index" @click="fillDataFromModal('Articulo', data)">
                                <td class="text-center">{{ data.cod_articulo }}</td>
                                <td>{{ data.nombre_articulo }}</td>
                                <td class="text-center">{{ data.unidad }}</td>
                                <td class="text-center">{{ data.cantidad_saldo }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalTerceros" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Terceros</h5>
                <button type="button" @click="isModalTerceros=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">

                <div class="d-flex">
                    <div class="form-control justify-between">
                        <label class="form-label m-0" for=""></label>
                        <input type="search" v-model="txtSearchTercero" placeholder="Busca por documento o nombre">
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
                        <button type="button" @click="getDataTerceros()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>

                <div class="overflow-auto max-vh-50 overflow-x-hidden">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Documento</th>
                                <th>Nombre</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-show="arrTerceros.length == 0">
                                <td colspan="2">
                                    <div style="text-align: center; font-size:large" class="h4 text-center">
                                        No hay terceros creados
                                    </div>
                                </td>
                            </tr>

                            <tr v-for="(item,index) in arrTerceros" :key="index" @dblclick="fillDataFromModal('Tercero', item)">
                                <td class="text-center">{{ item.cedulanit }}</td>
                                <td>{{ item.nombre }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrTerceros.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getDataTerceros(paginaActual = 1)">
                            << </li>
                        <li v-show="paginaActual > 1" @click="getDataTerceros(--paginaActual)">
                            << /li>
                        <li v-for="(pagina,index) in arrBotones" :class="getDataTerceros == pagina ? 'active' : ''" @click="getDataTerceros(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataTerceros(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getDataTerceros(paginaActual = intTotalPaginas)">>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>
