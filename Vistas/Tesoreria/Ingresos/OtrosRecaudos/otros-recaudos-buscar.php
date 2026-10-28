<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="">Consecutivo</label>
        <input type="search" placeholder="Buscar por código de usuario" v-model="searchConsecutivo" @keyup.enter="getDatosBuscar()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Tercero</label>
        <input type="search" placeholder="Buscar por consecutivo de documento" v-model="searchTercero" @keyup.enter="getDatosBuscar()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Fecha inicial</label>
        <input type="date" class="text-center" v-model="searchFechaIni">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Fecha final</label>
        <input type="date" class="text-center" v-model="searchFechaFin">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Estado de documento</label>
        <select v-model="searchEstado">
            <option value="">Seleccione</option>
            <option value="S">Pendiente de pago</option>
            <option value="P">Pago</option>
            <option value="N">Anulado</option>
            <option value="R">Reversado</option>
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

    <div class="form-control justify-between text-center w-15">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="getDatosBuscar()">Buscar</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Consecutivo</th>
                <th>Fecha de recaudo</th>
                <th>Tercero</th>
                <th>Concepto</th>
                <th>Valor total</th>
                <th>Estado</th>
                <th>Recibo de caja</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoRecaudos" :key="index" @dblclick="redireccionVer(item.id_recaudo
            )">
                <td>{{ item.id_recaudo }}</td>
                <td>{{ formatFecha(item.fecha) }}</td>
                <td class="text-left">{{ item.tercero }} - {{ item.nombre_tercero }}</td>
                <td class="text-left">{{ item.concepto }}</td>
                <td class="text-right">{{ formatNumber(item.valortotal) }}</td>
                <td>
                    <span :class="item.estado == 'P' ? 'badge-success' : (item.estado == 'S' ? 'badge-warning' : 'badge-danger')" class="badge">
                        {{ item.estado == 'S' ? 'Pendiente de pago' : (item.estado == 'P') ? 'Pago realizado' : (item.estado == 'R' ? 'Reversado' : 'Anulado') }}
                    </span>
                </td>
                <td>{{item.id_recibos}}</td>
                <td>
                    <div v-if="item.estado == 'S' && item.fecha > fechaBloqueo" class="d-flex justify-center">
                        <app-button btn="anular" @click="anularRecaudo(item.id_recaudo, index)"></app-button>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="listadoRecaudos.length > 0" class="list-pagination-container">
    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="paginaActual > 1" @click="getDatosBuscar(paginaActual = 1)"><< </li>
        <li v-show="paginaActual > 1" @click="getDatosBuscar(--paginaActual)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDatosBuscar(pagina)" :key="index">{{pagina}}</li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDatosBuscar(++paginaActual)">></li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDatosBuscar(paginaActual = intTotalPaginas)" >>></li>
    </ul>
</div>
<?php footerAdmin($data);?>