<?php headerAdmin($data);?>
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

<div class="d-flex" style="justify-content: flex-end; margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios"></estado-formulario>
</div>
<div v-show="!isCabeceraOculta">
    <div class="d-flex">
        <div class="w-35">
            <multiselect tag="tipo" title="Tipo comprobante" required="true" all="false" search="true" format="-" :values="['codigo']" :showup="['nombre']" @change="getConsecutivo()"
                :options="arrTipoComprobantes" v-model="selectTipoComprobante">
                <template v-slot="{options}">
                    <multiselect-option v-for="(data,index) in options" :key="data.codigo || index" :checked="data.is_checked" :tag="'tipo'+(data.codigo !== undefined ? data.codigo : index)" :data="data">
                        {{data.nombre}}
                    </multiselect-option>
                </template>
            </multiselect>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Número:</label>
            <input type="text" class="text-center" :value="intConsecutivo" title="El número se asigna al guardar" readonly>
        </div>
        <div class="form-control w-15">
            <label class="form-label">Fecha<span class="text-danger fw-bolder">*</span>:</label>
            <input type="date" class="text-center" v-model="txtFecha">
        </div>
        <div class="form-control w-35">
            <label class="form-label">Cargue con plantilla (.xlsx):</label>
            <div class="d-flex">
                <input type="file" id="inputFileElementId" class="me-1" accept="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet" @change="capturarFormato($event)">
                <button type="button" class="btn btn-primary me-1 text-nowrap" title="Cargar las líneas de la plantilla diligenciada" @click="cargueFormato()">Cargar</button>
                <button type="button" class="btn btn-secondary text-nowrap" title="Descargar la plantilla en blanco" @click="descargarFormato()">Plantilla</button>
            </div>
        </div>
    </div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label">Concepto<span class="text-danger fw-bolder">*</span>:</label>
            <input type="text" v-model="txtConcepto" placeholder="Descripción del comprobante contable">
        </div>
    </div>
</div>
<div class="filters-edge" :class="{ 'filters-edge-folded': isCabeceraOculta }">
    <button type="button" class="filters-handle" @click="isCabeceraOculta = !isCabeceraOculta" :title="isCabeceraOculta ? 'Mostrar la cabecera y la plantilla' : 'Recoger la cabecera y la plantilla'" :aria-label="isCabeceraOculta ? 'Mostrar la cabecera y la plantilla' : 'Recoger la cabecera y la plantilla'" :aria-expanded="String(!isCabeceraOculta)">
        <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960" aria-hidden="true"><path d="M480-528 296-344l-56-56 240-240 240 240-56 56-184-184Z"/></svg>
    </button>
</div>
<h2 class="titulos m-0">Agregar línea</h2>
<div class="d-flex">
    <div class="form-control w-35">
        <label class="form-label">Cuenta contable<span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar la cuenta" v-model="txtNumeroCuenta" @dblclick="despliegaModal('Cuentas')" @change="searchNombre('Cuenta', txtNumeroCuenta)" autocomplete="off">
            <input type="text" :value="txtNombreCuenta" :title="txtNombreCuenta" readonly>
        </div>
    </div>
    <div class="form-control w-35">
        <label class="form-label">Tercero<span class="text-danger fw-bolder">*</span>:</label>
        <div class="d-flex">
            <input type="text" class="w-35 me-1 colordobleclik" title="Doble clic para buscar el tercero" v-model="txtDocumentoTercero" @dblclick="despliegaModal('Terceros')" @change="searchNombre('Tercero', txtDocumentoTercero)" autocomplete="off">
            <input type="text" :value="txtNombreTercero" :title="txtNombreTercero" readonly>
        </div>
    </div>
    <div class="form-control w-30">
        <label class="form-label">Centro de costo<span class="text-danger fw-bolder">*</span>:</label>
        <select v-model="selectCentroCosto">
            <option value="">Seleccione ...</option>
            <option v-for="item in arrCentroCostos" :key="item.id_cc" :value="item.id_cc">{{ item.id_cc }} - {{ item.nombre }}</option>
        </select>
    </div>
</div>
<div class="d-flex">
    <div class="form-control w-45">
        <label class="form-label">Detalle<span class="text-danger fw-bolder">*</span>:</label>
        <input type="text" v-model="txtDetalle" placeholder="Descripción de la línea" @keyup.enter="addItem()">
    </div>
    <div class="form-control w-15">
        <label class="form-label">Débito:</label>
        <input type="text" class="text-right" v-model="floatValorDebitoFormat" inputmode="decimal" @input="formatInputNumber('floatValorDebitoFormat', 'floatValorDebito')" @keyup.enter="addItem()">
    </div>
    <div class="form-control w-15">
        <label class="form-label">Crédito:</label>
        <input type="text" class="text-right" v-model="floatValorCreditoFormat" inputmode="decimal" @input="formatInputNumber('floatValorCreditoFormat', 'floatValorCredito')" @keyup.enter="addItem()">
    </div>
    <div class="form-control justify-end w-25">
        <button type="button" class="btn btn-primary w-100" @click="addItem()">Agregar línea</button>
    </div>
</div>

<h2 class="titulos m-0 mt-2">Detalle<span v-if="arrItems.length">: {{ arrItems.length }} {{ arrItems.length == 1 ? 'línea' : 'líneas' }}</span></h2>
<?php /* The table is the page's last block, so the layout stretches it to the height left in the window and it scrolls inside, the titles and totals staying in view. */ ?>
<div class="table-responsive">
    <table class="table fw-normal">
        <thead>
            <tr class="text-center">
                <th>Cuenta</th>
                <th>Tercero</th>
                <th>Centro de costo</th>
                <th>Detalle</th>
                <th class="text-nowrap" style="width: 1%;">Débito</th>
                <th class="text-nowrap" style="width: 1%;">Crédito</th>
                <th style="width: 1%;"></th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in arrItems" :key="index">
                <td>
                    <div class="form-control p-0">
                        <input type="text" class="colordobleclik" title="Doble clic para cambiar la cuenta" :value="item.cuenta" @dblclick="despliegaModal('Cuentas', index)" readonly>
                    </div>
                </td>
                <td>
                    <div class="form-control p-0">
                        <input type="text" class="colordobleclik" title="Doble clic para cambiar el tercero" :value="item.tercero" @dblclick="despliegaModal('Terceros', index)" readonly>
                    </div>
                </td>
                <td>
                    <div class="form-control p-0">
                        <select v-model="item.centro_costo">
                            <option value="">Seleccione ...</option>
                            <option v-for="centro in arrCentroCostos" :key="centro.id_cc" :value="centro.id_cc">{{ centro.id_cc }} - {{ centro.nombre }}</option>
                        </select>
                    </div>
                </td>
                <td>
                    <div class="form-control p-0">
                        <input type="text" v-model="item.detalle">
                    </div>
                </td>
                <td style="min-width: 130px;">
                    <div class="form-control p-0">
                        <input type="text" class="text-right" inputmode="decimal" v-model="item.valor_debito_format" @input="formatInputNumberArray(index, 'valor_debito_format', 'valor_debito')" :readonly="item.valor_credito != 0">
                    </div>
                </td>
                <td style="min-width: 130px;">
                    <div class="form-control p-0">
                        <input type="text" class="text-right" inputmode="decimal" v-model="item.valor_credito_format" @input="formatInputNumberArray(index, 'valor_credito_format', 'valor_credito')" :readonly="item.valor_debito != 0">
                    </div>
                </td>
                <td class="text-center">
                    <button type="button" class="btn btn-sm btn-danger" title="Eliminar la línea" @click="eliminarItem(index)">Eliminar</button>
                </td>
            </tr>
            <tr v-if="!arrItems.length">
                <td colspan="7" class="text-center">Agregue las líneas del comprobante o cárguelas con la plantilla.</td>
            </tr>
        </tbody>
        <tfoot class="position-sticky" style="bottom: 0; z-index: 2;">
            <tr class="fw-bold bg-gray">
                <td colspan="4" class="text-right" style="padding: 0.2rem;">Total:</td>
                <td class="text-right text-nowrap" style="padding: 0.2rem;">${{ $formatNumber(floatValorTotalDebito) }}</td>
                <td class="text-right text-nowrap" style="padding: 0.2rem;">${{ $formatNumber(floatValorTotalCredito) }}</td>
                <td></td>
            </tr>
            <tr class="fw-bold bg-gray">
                <td colspan="4" class="text-right" style="padding: 0.2rem;">Diferencia:</td>
                <td colspan="2" class="text-right text-nowrap" style="padding: 0.2rem;" :class="Math.abs(floatDiferencia) < 0.005 ? 'text-success' : 'text-danger'">${{ $formatNumber(floatDiferencia) }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>

<?php footerAdmin($data);?>
