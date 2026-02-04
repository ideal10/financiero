<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Consecutivo de anticipo</label>
            <input type="search" v-model="intSearchId" placeholder="Buscar por código de recaudo" @keyup.enter="getDataBuscar()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Código de usuario</label>
            <input type="search" v-model="txtSearchCodUsuario" placeholder="Buscar por código de usuario" @keyup.enter="getDataBuscar()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Tercero</label>
            <input type="search" v-model="txtSearchTercero" placeholder="Buscar por nombre o documento de tercero" @keyup.enter="getDataBuscar()">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Estado pago</label>
            <select v-model="selectEstado">
                <option value="">Seleccione</option>
                <option value="S">Activo</option>
                <option value="N">Anulado</option>
                <option value="F">Finalizado</option>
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
                <button type="button" class="btn btn-primary" @click="getDataBuscar()">Buscar</button>
            </div>
        </div>  
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Consecutivo</th>
                    <th>Fecha anticipo</th>
                    <th>Código de usuario</th>
                    <th>Tercero</th>
                    <th>Medio de pago</th>
                    <th>Meses abonado</th>
                    <th>Total abonado</th>
                    <th>Abono facturado</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr class="text-center" v-for="(item,index) in arrDataSearch" :key="index" @dblclick="redireccionVer(item.id)">
                    <td>{{ item.id }}</td>
                    <td>{{ formatFecha(item.fecha) }}</td>
                    <td>{{ item.cod_usuario }}</td>
                    <td class="text-left">{{ item.cedulanit }} - {{ item.nombre }}</td>
                    <td>{{ item.medio_pago }}</td>
                    <td>{{ item.meses_abonados }}</td>
                    <td>{{ $formatNumber(item.total_abono) }}</td>
                    <td>{{ $formatNumber(item.anticipo_facturado) }}</td>
                    <td>
                        <span :class="(item.estado == 'S') ? 'badge-success' : (item.estado == 'F') ? 'badge-primary' : 'badge-danger'" class="badge">
                            {{ (item.estado == 'S') ? 'Activo' : (item.estado == 'F') ? 'Finalizado' : 'Anulado' }}
                        </span>
                    </td>
                    <td>
                        <div v-if="item.estado == 'S' && item.anticipo_facturado == 0" class="d-flex justify-center">
                            <boton btn="anular" @click="anular(item.id, index)"></boton>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="arrDataSearch.length > 0" class="list-pagination-container">
        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="paginaActual > 1" @click="getDataBuscar(paginaActual = 1)"><< </li>
            <li v-show="paginaActual > 1" @click="getDataBuscar(--paginaActual)"><</li>
            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataBuscar(pagina)" :key="index">{{pagina}}</li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataBuscar(++paginaActual)">></li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataBuscar(paginaActual = intTotalPaginas)" >>></li>
        </ul>
    </div>
</div>

<?php footerAdmin($data);?>