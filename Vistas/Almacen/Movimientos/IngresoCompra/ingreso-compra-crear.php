<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-15">
            <label class="form-label m-0" for="">Fecha ingreso<span class="text-danger fw-bolder">*</span></label>
            <input type="date" class="text-center" v-model="fechaIngreso">
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Vigencia RP<span class="text-danger fw-bolder">*</span></label>
            <select v-model="intSelectVigenciaRp">
                <option value="">Seleccione</option>
                <option v-for="vig in vigencias" :value="vig.codigo">{{ vig.name }}</option>
            </select>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">RP<span class="text-danger fw-bolder">*</span></label>
            <input type="number" class="colordobleclik" v-model="intRp" @dblclick="showModal('rp')" readonly>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="text" v-model="txtObjetoRp" disabled>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Contratista</label>
            <input type="text" v-model="txtNomTercero" disabled>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Area</label>
            <input type="text" v-model="txtNombreArea" disabled>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Valor RP</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="viewFormatNumber(intValorRp)" disabled>
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Saldo RP</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="viewFormatNumber(intSaldoRp)" disabled>
            </div>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Observaciones<span class="text-danger fw-bolder">*</span></label>
            <input type="text" v-model="txtObservaciones" placeholder="Ingresa observaciones y número de contrato">
        </div>
    </div>

    <h2 class="titulos m-0">Articulos a ingresar</h2>

    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Cod articulo</label>
            <input type="text" class="colordobleclik" v-model="intCodArticulo" @dblclick="showModal('articulo')" @change="selectItem('', 'cod_articulo')">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre articulo</label>
            <input type="text" v-model="txtNomArticulo" disabled>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Unidad</label>
            <input type="text" v-model="txtUnidadArticulo" disabled>
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Marca</label>
            <input type="text" v-model="txtMarca">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Modelo</label>
            <input type="text" v-model="txtModelo">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Serie</label>
            <input type="text" v-model="txtSerie">
        </div>
    </div>

    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Bodega</label>
            <select v-model="selectArrBodega">
                <option value="">Seleccione</option>
                <option v-for="item in arrBodegas" :value="item">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Valor unitario</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="intFormatValorUnitario" @input="formatInputNumber('intFormatValorUnitario', 'intValorUnitario')" @change="calcularSubTotal()">
            </div>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Cantidad</label>
            <input type="number" class="text-center" v-model="intCantidad" @change="calcularSubTotal()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Valor subtotal</label>
            <div class="form-number number-primary">
                <span></span>
                <input type="text" class="text-right" v-model="viewFormatNumber(intValorSubTotal)" disabled>
            </div>
        </div>

        <div class="form-control justify-between text-center w-25">
            <label class="form-label m-0" for=""></label>
            <button type="button" class="btn btn-primary" @click="agregarArticulo()">Agregar</button>
        </div>
    </div>

    <div class="table-responsive overflow-auto" style="height:31vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Marca</th>
                    <th>Modelo</th>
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
                    <td class="text-center">{{ item.cod_articulo }}</td>
                    <td>{{ item.nom_articulo }}</td>
                    <td>{{ item.marca }}</td>
                    <td>{{ item.modelo }}</td>
                    <td>{{ item.serie }}</td>
                    <td class="text-center">{{ item.nom_bodega }}</td>
                    <td class="text-right">{{ viewFormatNumber(item.valor_unitario) }}</td>
                    <td class="text-center">{{ item.cantidad }}</td>
                    <td class="text-right">{{ viewFormatNumber(item.valor_sub_total) }}</td>
                    <td>
                        <div class="d-flex justify-center">
                            <button type="button" @click="eliminarDetalle(index)" class="btn btn-danger">x</button>
                        </div>
                    </td>
                </tr>
            </tbody>
            <tfoot>
                <tr class="bg-secondary fw-bold text-right">
                    <td colspan="8">Total</td>
                    <td>{{viewFormatNumber(floatTotalDet)}}</td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>

<div v-show="isModalRpRadicados" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar RP radicados</h5>
                <button type="button" @click="isModalRpRadicados=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between w-25">
                        <div></div>
                        <input type="search" placeholder="Buscar Rp" v-model="intSearchRp">
                    </div>

                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por tercero" v-model="txtTercero">
                    </div>

                    <div class="form-control w-25">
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
                        <button type="button" @click="getRegistroPresupuestales()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                               <th>Rp</th>
                               <th>Fecha</th>
                               <th>Tercero</th>
                               <th>Valor</th>
                               <th class="w-50">Detalle</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrRps" :key="index" @click="selectItem(item,'rp')">
                                <td class="text-center">{{item.consvigencia}}</td>
                                <td>{{formatFecha(item.fecha)}}</td>
                                <td>{{item.tercero}} - {{item.nombre_tercero}}</td>
                                <td class="text-right">{{viewFormatNumber(item.valor)}}</td>
                                <td>{{item.detalle}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div v-if="arrRps.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getRegistroPresupuestales(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getRegistroPresupuestales(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getRegistroPresupuestales(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getRegistroPresupuestales(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getRegistroPresupuestales(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>

<div v-show="isModalArticulos" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar articulos</h5>
                <button type="button" @click="isModalArticulos=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar código o nombre de articulo" v-model="txtSearchArticulo">
                    </div>
                    <div class="form-control w-25">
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
                        <button type="button" @click="getArticulos()" class="btn btn-primary">Buscar</button>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden" >
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Código articulo</th>
                                <th>Nombre articulo</th>
                                <th>Unidad medida</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(item,index) in arrArticulos" :key="index" @dblclick="selectItem(item, 'articulo')">
                                <td class="text-center">{{ item.cod_art }}</td>
                                <td class="w-75">{{ item.nombre }}</td>
                                <td class="text-center">{{ item.nombre_unidad }}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                
                <div v-if="arrArticulos.length > 0" class="list-pagination-container">
                    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="paginaActual > 1" @click="getArticulos(paginaActual = 1)"><< </li>
                        <li v-show="paginaActual > 1" @click="getArticulos(--paginaActual)"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getArticulos(pagina)" :key="index">{{pagina}}</li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getArticulos(++paginaActual)">></li>
                        <li v-show="paginaActual < intTotalPaginas" @click="getArticulos(paginaActual = intTotalPaginas)" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>