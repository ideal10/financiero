<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar por consecutivo</label>
            <input type="search" v-model="searchCertificado">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Buscar por código PAA</label>
            <input type="search" v-model="searchPaa">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Buscar por estado</label>
            <select v-model="searchEstado">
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
                <button type="button" class="btn btn-primary" @click="getDataBuscar()">Buscar</button>
            </div>
        </div>  
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Id</th>
                    <th>Vigencia</th>
                    <th>Código certificado</th>
                    <th>Fecha</th>
                    <th>Código PAA</th>
                    <th>Objeto</th>
                    <th>Valor solicitado</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr class="text-center" v-for="(item,index) in certificadosList" :key="index" @dblclick="redireccionVer(item.id)">
                    <td>{{ item.id }}</td>
                    <td>{{ item.vigencia }}</td>
                    <td>{{ item.codigo }}</td>
                    <td>{{ formatFecha(item.fecha) }}</td>
                    <td>{{ item.codigo_paa }}</td>
                    <td class="text-left">{{ item.descripcion }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor_solicitado) }}</td>
                    <td>
                        <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'S' ? 'Activo' : 'Anulado' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" @click="redireccionVer(item.id)"></app-button>
                            <app-button v-if="item.estado == 'S'" btn="anular" @click="anularCertificado(item.id, index)"></app-button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="certificadosList.length > 0" class="list-pagination-container">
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