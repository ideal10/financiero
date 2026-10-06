<?php headerAdmin($data); ?>

<input type="hidden" value="2" ref="pageType">

<div class="d-flex">
    <div class="form-control">
        <label class="form-label m-0" for="">Buscar<span class="text-danger fw-bolder">*</span></label>
        <input type="text" v-model="txtSearch" @keyup.enter="getDataSearch()" placeholder="Buscar por consecutivo o observaciones">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Rp<span class="text-danger fw-bolder">*</span></label>
        <input type="text" class="text-center" v-model="searchRp" @keyup.enter="getDataSearch()" placeholder="Buscar número de RP">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha inicial<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="txtFechaIni">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Fecha final<span class="text-danger fw-bolder">*</span></label>
        <input type="date" class="text-center" v-model="txtFechaFin">
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Estado<span class="text-danger fw-bolder">*</span></label>
        <select v-model="searchEstado" @change="getDataSearch()">
            <option value="">Seleccione</option>
            <option value="S">Activo</option>
            <option value="N">Anulado</option>
        </select>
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
        <button type="button" @click="getDataSearch()" class="btn btn-primary">Buscar</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Consecutivo</th>
                <th>Fecha</th>
                <th>Rp</th>
                <th>Vigencia Rp</th>
                <th>Objeto Rp</th>
                <th>Observaciones</th>
                <th>Valor</th>
                <th>Estado</th>
                <th>Opción</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(item, index) in arrDataSearch" :key="index" class="text-center" @dblclick="redireccionVer(item.id)">
                <td>{{item.consecutivo}}</td>
                <td>{{formatFecha(item.fecha)}}</td>
                <td>{{item.rp}}</td>
                <td>{{item.vig_rp}}</td>
                <td class="text-left">{{item.objeto}}</td>
                <td class="text-left">{{item.observaciones}}</td>
                <td class="text-right">{{formatNumber(item.valor_total)}}</td>
                <td class="text-center">
                    <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ (item.estado == 'S') ? "Activo" : ((item.estado == 'N') ? "Anulado" : "Reversado") }}
                    </span>
                </td>

                <td class="justify-center">
                    <div class="d-flex justify-center gap-2">
                        <app-button btn="pdf" @click="pdf(item.id)"></app-button>
                        <app-button btn="editar" @click="redireccionVer(item.id)"></app-button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>

<div v-if="arrDataSearch.length > 0" class="list-pagination-container">
    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="paginaActual > 1" @click="getDataSearch(paginaActual = 1)">
            << </li>
        <li v-show="paginaActual > 1" @click="getDataSearch(--paginaActual)">
            < </li>
        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataSearch(pagina)" :key="index">{{pagina}}</li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDataSearch(++paginaActual)">></li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDataSearch(paginaActual = intTotalPaginas)">>></li>
    </ul>
</div>

<?php footerAdmin($data); ?>
