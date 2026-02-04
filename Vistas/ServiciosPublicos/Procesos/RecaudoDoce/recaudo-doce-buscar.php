<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="">Código de usuario</label>
        <input type="search" v-model="formBuscar.codigoUsuario" placeholder="Buscar por código de usuario" @keyup.enter="getDataRecaudosFactura()">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Tercero</label>
        <input type="search" v-model="formBuscar.tercero" placeholder="Buscar por nombre o documento de tercero" @keyup.enter="getDataRecaudosFactura()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Número de factura</label>
        <input type="search" v-model="formBuscar.numeroFactura" placeholder="Buscar por número de factura" @keyup.enter="getDataRecaudosFactura()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Consecutivo de recaudo</label>
        <input type="search" v-model="formBuscar.consecutivoRecaudo" placeholder="Buscar por consecutivo de recuado" @keyup.enter="getDataRecaudosFactura()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Estado de recaudo</label>
        <select v-model="formBuscar.estadoFactura">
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

    <div class="form-control justify-between text-center w-15">
        <label class="form-label m-0" for=""></label>
        <button type="button" class="btn btn-primary" @click="getDataRecaudosFactura()">Buscar</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Consecutivo</th>
                <th>Fecha de recaudo</th>
                <th>Número de factura</th>
                <th>Codigo de usuario</th>
                <th>Tercero</th>
                <th>Valor total pago</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoRecaudos" :key="index" @dblclick="redireccionVer(item.consecutivo)">
                <td>{{ item.consecutivo }}</td>
                <td>{{ formatFecha(item.fecha) }}</td>
                <td>{{ item.numero_factura }}</td>
                <td>{{ item.cod_usuario }}</td>
                <td class="text-left">{{ item.cedulanit }} - {{ item.nombre }}</td>
                <td>{{ formatNumber(item.valor_pago) }}</td>
                <td>
                    <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                        {{ item.estado == 'S' ? 'Activo' : 'Anulado' }}
                    </span>
                </td>
                <td>
                    <div v-if="item.estado == 'S'" class="d-flex justify-center">
                        <boton btn="anular" @click="anularRecaudo(item.consecutivo, item.numero_factura, index)"></boton>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="listadoRecaudos.length > 0" class="list-pagination-container">
    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="paginaActual > 1" @click="getDataRecaudosFactura(paginaActual = 1)"><< </li>
        <li v-show="paginaActual > 1" @click="getDataRecaudosFactura(--paginaActual)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataRecaudosFactura(pagina)" :key="index">{{pagina}}</li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDataRecaudosFactura(++paginaActual)">></li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDataRecaudosFactura(paginaActual = intTotalPaginas)" >>></li>
    </ul>
</div>
<?php footerAdmin($data); ?>