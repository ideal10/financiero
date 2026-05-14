<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control w-50">
        <label class="form-label m-0" for="">Código de usuario</label>
        <input type="search" v-model="formBuscar.codigoUsuario" placeholder="Buscar por código de usuario" @keyup.enter="getDataAcuerdos()">
    </div>

    <div class="form-control">
        <label class="form-label m-0" for="">Tercero</label>
        <input type="search" v-model="formBuscar.tercero" placeholder="Buscar por nombre o documento de tercero" @keyup.enter="getDataAcuerdos()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Número de factura</label>
        <input type="search" v-model="formBuscar.numeroFactura" placeholder="Buscar por número de factura" @keyup.enter="getDataAcuerdos()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Consecutivo de acuerdo</label>
        <input type="search" v-model="formBuscar.consecutivo" placeholder="Buscar por consecutivo" @keyup.enter="getDataAcuerdos()">
    </div>

    <div class="form-control w-50">
        <label class="form-label m-0" for="">Estado de acuerdo</label>
        <select v-model="formBuscar.estado" @change="getDataAcuerdos()">
            <option value="">Seleccione</option>
            <option value="S">Activo</option>
            <option value="F">Finalizado</option>
            <option value="N">Anulado</option>
        </select>
    </div>

    <div class="form-control w-25">
        <label class="form-label m-0" for="">Por página:</label>
        <select class="text-center" v-model="selectPorPagina" @change="getDataAcuerdos()">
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
        <button type="button" class="btn btn-primary" @click="getDataAcuerdos()">Buscar</button>
    </div>
</div>

<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Consecutivo</th>
                <th>Fecha de acuerdo</th>
                <th>Número de factura</th>
                <th>Codigo de usuario</th>
                <th>Tercero</th>
                <th>Valor abono</th>
                <th>Número de cuotas</th>
                <th>Cuotas liquidadas</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr class="text-center" v-for="(item,index) in listadoAcuerdos" :key="index" @dblclick="redireccionVer(item.id)">
                <td>{{ item.id }}</td>
                <td>{{ formatFecha(item.fecha) }}</td>
                <td>{{ item.numero_factura }}</td>
                <td>{{ item.cod_usuario }}</td>
                <td class="text-left">{{ item.cedulanit }} - {{ item.nombre }}</td>
                <td>{{ formatNumber(item.valor_abono) }}</td>
                <td>{{ item.cuotas_inicial }}</td>
                <td>{{ item.cuotas_pagadas }}</td>
                <td>
                    <span :class="(item.estado == 'S' ? 'badge-success' : (item.estado == 'F' ? 'badge-primary' : 'badge-danger'))" class="badge">
                        {{ (item.estado == 'S' ? 'Activo' : (item.estado == 'F' ? 'Finalizado' : 'Anulado')) }}
                    </span>
                </td>
                <td>
                    <div v-if="item.estado == 'S' && item.cuotas_pagadas == 0" class="d-flex justify-center">
                        <boton btn="anular" @click="anularAcuerdo(item.id, item.numero_factura, index)"></boton>
                    </div>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<div v-if="listadoAcuerdos.length > 0" class="list-pagination-container">
    <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
    <ul class="list-pagination">
        <li v-show="paginaActual > 1" @click="getDataAcuerdos(paginaActual = 1)"><< </li>
        <li v-show="paginaActual > 1" @click="getDataAcuerdos(--paginaActual)"><</li>
        <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataAcuerdos(pagina)" :key="index">{{pagina}}</li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDataAcuerdos(++paginaActual)">></li>
        <li v-show="paginaActual < intTotalPaginas" @click="getDataAcuerdos(paginaActual = intTotalPaginas)" >>></li>
    </ul>
</div>
<?php footerAdmin($data); ?>