<?php headerAdmin($data); ?>

<div class="d-flex align-items-center" style="margin: 4px 0;">
    <estado-formulario modo="creacion" :cambios="hayCambios" style="margin-left: auto;"></estado-formulario>
</div>
<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha reversion<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="cabecera.fecha_reversion">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control w-30">
        <label class="form-label m-0" for="">Documento liquidación ICA<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="text-center colordobleclik" v-model="cabecera.consecutivo_liquidacion" @dblclick="getLiquidaciones()" readonly>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.documento_tercero" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha de liquidación</label>
        <input type="date" class="text-center" v-model="cabecera.fecha_liquidacion" readonly>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.fecha" :key="index">{{data}}</li>
        </ul>
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Tercero / Razón social</label>
        <input type="text" :value="(cabecera.documento_tercero || '') + ' - ' + (cabecera.nombre_tercero || '')" readonly>
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.nombre_tercero" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Concepto reversión<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="cabecera.concepto_reversion">
        <ul class="m-0 p-0 fs-22 list-style-none fw-bold">
            <li class="text-danger" v-for="(data,index) in errores.concepto" :key="index">{{data}}</li>
        </ul>
    </div>
</div>

<h2 class="titulos m-0">Detalle de liquidacion otros tributos</h2>

<div class="overflow-auto">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Industria y Comercio</th>
                <th>Avisos y Tableros</th>
                <th>Bomberil</th>
                <th>Retenciones</th>
                <th>Sanciones</th>
                <th>Intereses</th>
                <th>Anticipo Vigencia Actual</th>
                <th>Anticipo Vigencia Anterior</th>
                <th>Valor Total</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item,index) in listadoConceptosAgregados" :key="index" class="text-center">
                <td>{{ item.id_industria }}</td>
                <td>{{ formatNumber(item.industria) }}</td>
                <td>{{ formatNumber(item.avisos) }}</td>
                <td>{{ formatNumber(item.bomberil) }}</td>
                <td>{{ formatNumber(item.retenciones) }}</td>
                <td>{{ formatNumber(item.sanciones) }}</td>
                <td>{{ formatNumber(item.intereses + item.formulario_id37) }}</td>
                <td>{{ formatNumber(item.antivigact) }}</td>
                <td>{{ formatNumber(item.antivigant) }}</td>
                <td>{{ formatNumber(item.formulario_id38) }}</td><!-- total -->
            </tr>
        </tbody>
    </table>
</div>


<div v-show="modalLiquidaciones" class="modal">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar liquidaciones ICA pendientes de pago</h5>
                <button type="button" @click="modalLiquidaciones=false;" class="btn btn-close">
                    <div></div>
                    <div></div>
                </button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control justify-between">
                        <div></div>
                        <input type="search" placeholder="Buscar por consecutivo" v-model="searchLiquidaciones" @keyup.enter="getLiquidaciones()">
                    </div>
                    <div class="form-control w-25">
                        <label class="form-label" for="">Por página:</label>
                        <select v-model="selectPorPagina" @change="getLiquidaciones()">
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
                        <button type="button" class="btn btn-primary" @click="getLiquidaciones()">Buscar</button>
                    </div>
                </div>
            </div>
            <div class="overflow-auto max-vh-50 overflow-x-hidden ">
                <table class="table table-hover fw-normal">
                    <thead>
                        <tr class="text-center">
                            <th class="w-25">Código</th>
                            <th class="w-25">Fecha</th>
                            <th>Descripción</th>
                            <th class="w-25">Valor</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr v-for="(item,index) in listadoLiquidacionesPendientes" :key="index" @dblclick="selectItem('ingreso', item)">
                            <td class="text-center">{{item.id_industria}}</td>
                            <td class="text-center">{{formatFecha(item.fecha)}}</td>
                            <td>{{item.concepto}}</td>
                            <td class="text-center">{{formatNumber(item.valortotal)}}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
        <div v-if="listadoLiquidacionesPendientes.length > 0" class="list-pagination-container">
            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
            <ul class="list-pagination">
                <li v-show="paginaActual > 1" @click="getLiquidaciones(paginaActual = 1)"> << </li>
                <li v-show="paginaActual > 1" @click="getLiquidaciones(--paginaActual)"> < </li>
                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getLiquidaciones(pagina)" :key="index">{{pagina}}</li>
                <li v-show="paginaActual < intTotalPaginas" @click="getLiquidaciones(++paginaActual)">></li>
                <li v-show="paginaActual < intTotalPaginas" @click="getLiquidaciones(paginaActual = intTotalPaginas)">>></li>
            </ul>
        </div>
    </div>
</div>

<?php footerAdmin($data); ?>