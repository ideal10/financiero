<?php headerAdmin($data); ?>
<div class="d-flex align-items-center" style="margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios" style="margin-left: auto;"></estado-formulario>
</div>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="cabecera.fecha">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Documento tercero<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="text-center colordobleclik" v-model="cabecera.documento_tercero" @dblclick="getDatosTerceros()" readonly>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.documento_tercero" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Nombre tercero<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="cabecera.nombre_tercero" readonly>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.nombre_tercero" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Concepto<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="cabecera.concepto">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<h2 class="titulos m-0">Detalle de otros recaudos</h2>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Código de ingreso<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="colordobleclik text-center" v-model="detalle.codigo" @dblclick="getDatosConceptosIngresos()" readonly>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Descripción de ingreso<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="detalle.descripcion">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Cantidad<span class="text-danger fw-bolder">*</span></label>
        <input type="number" class="text-center" v-model="detalle.cantidad" :disabled="detalle.valorOriginal == 0 || detalle.valorOriginal == ''">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Valor<span class="text-danger fw-bolder">*</span></label>
        <div class="form-number number-primary">
            <span></span>
            <input type="text" class="text-right" v-model="detalle.valorFormateado" @input="formatInputNumber('detalle.valorFormateado', 'detalle.valor')" :disabled="detalle.valorOriginal > 0 || detalle.valorOriginal == ''">
        </div>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold"><li class="text-danger" v-for="(data,index) in errores.valor" :key="index">{{data}}</li></ul>
    </div>

    <div class="form-control text-center">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary mt-3" @click="agregarDetalle()">Agregar</button>
    </div>
</div>

<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Descripción</th>
                <th>Valor</th>
                <th>Eliminar</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in listadoConceptosAgregados" :key="index" class="text-center">
                <td>{{ item.codigo }}</td>
                <td class="text-left">{{ item.descripcion }}</td>
                <td class="text-right">${{ item.valor_formateado }}</td>
                <td>
                    <div class="d-flex align-items-center" style="justify-content: center;">
                        <app-button btn="eliminar" @click="eliminarDetalle(index)"></app-button>
                    </div>
                </td>
            </tr>
        </tbody>
        <tfoot>
            <tr class="bg-secondary fw-bold text-right">
                <td colspan="2">Total</td>
                <td class="text-right">{{ calcularTotalConceptos() }}</td>
                <td></td>
            </tr>
        </tfoot>
    </table>
</div>

<div v-show="isModalTerceros" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar terceros</h5>
                <button type="button" @click="isModalTerceros=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por nombre o documento" v-model="searchTerceros" @keyup.enter="getDatosTerceros()">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getDatosTerceros()">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                    <div class="form-control justify-between text-center w-15">
                        <label class="form-label m-0" for=""></label>
                        <button type="button" class="btn btn-primary" @click="getDatosTerceros()">Buscar</button>
                    </div>
                </div>
            </div>
            <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr>
                            <th class="w-25">CC/NIT</th>
                            <th>Nombre</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item,index) in listTerceros" :key="index" @dblclick="selectItem('tercero', item)">
                            <td>{{item.cedulanit}}</td>
                            <td>{{item.nombre}}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div v-if="listTerceros.length > 0" class="list-pagination-container">
            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
            <ul class="list-pagination">
                <li v-show="paginaActual > 1" @click="getDatosTerceros(paginaActual = 1)"> << </li>
                <li v-show="paginaActual > 1" @click="getDatosTerceros(--paginaActual)"> < </li>
                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDatosTerceros(pagina)" :key="index">{{pagina}}</li>
                <li v-show="paginaActual < intTotalPaginas" @click="getDatosTerceros(++paginaActual)">></li>
                <li v-show="paginaActual < intTotalPaginas" @click="getDatosTerceros(paginaActual = intTotalPaginas)">>></li>
            </ul>
        </div>
    </div>
</div>

<div v-show="isModalConceptosIngresos" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar conceptos de ingresos</h5>
                <button type="button" @click="isModalConceptosIngresos=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por codigo o nombre" v-model="searchConceptosIngresos" @keyup.enter="getDatosConceptosIngresos()">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getDatosConceptosIngresos()">
                            <option value="25">25</option>
                            <option value="50">50</option>
                            <option value="100">100</option>
                            <option value="250">250</option>
                            <option value="500">500</option>
                            <option value="1000">1000</option>
                            <option value="">Todo</option>
                        </select>
                    </div>
                    <div class="form-control justify-between text-center w-15">
                        <label class="form-label m-0" for=""></label>
                        <button type="button" class="btn btn-primary" @click="getDatosConceptosIngresos()">Buscar</button>
                    </div>
                </div>
            </div>
            <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr>
                            <th class="w-25">Código</th>
                            <th>Descripción</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item,index) in listConceptosIngresos" :key="index" @dblclick="selectItem('ingreso', item)">
                            <td class="text-center">{{item.codigo}}</td>
                            <td>{{item.nombre}}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div v-if="listConceptosIngresos.length > 0" class="list-pagination-container">
            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
            <ul class="list-pagination">
                <li v-show="paginaActual > 1" @click="getDatosConceptosIngresos(paginaActual = 1)"> << </li>
                <li v-show="paginaActual > 1" @click="getDatosConceptosIngresos(--paginaActual)"> < </li>
                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDatosConceptosIngresos(pagina)" :key="index">{{pagina}}</li>
                <li v-show="paginaActual < intTotalPaginas" @click="getDatosConceptosIngresos(++paginaActual)">></li>
                <li v-show="paginaActual < intTotalPaginas" @click="getDatosConceptosIngresos(paginaActual = intTotalPaginas)">>></li>
            </ul>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>