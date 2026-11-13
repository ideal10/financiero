<?php headerAdmin($data); ?>

<input type="hidden" value="3" ref="pageType">

<div>
    <div class="d-flex">
        <div class="form-control w-25">
            <label class="form-label m-0" for="">Código</label>
            <input type="search" v-model="filtroCodigo" @keyup.enter="getDataBuscar()" placeholder="Buscar código">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">RP</label>
            <input type="search" v-model="filtroRp" @keyup.enter="getDataBuscar()" placeholder="Buscar RP">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Objeto</label>
            <input type="search" v-model="filtroObjeto" @keyup.enter="getDataBuscar()" placeholder="Buscar objeto">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Tercero</label>
            <input type="search" v-model="filtroTercero" @keyup.enter="getDataBuscar()" placeholder="Documento o nombre">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha inicial</label>
            <input type="date" v-model="filtroFechaInicial" @change="getDataBuscar()">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Fecha final</label>
            <input type="date" v-model="filtroFechaFinal" @change="getDataBuscar()">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado:</label>
            <select v-model="filtroEstado" @change="getDataBuscar()">
                <option value="">Seleccione</option>
                <option value="S">Activo</option>
                <option value="N">Anulado</option>
            </select>
        </div>

        <div class="form-control w-15">
            <label class="form-label m-0" for="">Por página:</label>
            <select class="text-center" v-model="selectPorPagina" @change="getDataBuscar()">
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

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código radicado</th>
                    <th>Fecha</th>
                    <th>RP</th>
                    <th>Vigencia RP</th>
                    <th>Número contrato</th>
                    <th>Tercero</th>
                    <th>Objeto</th>
                    <th>Valor</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-show="arrDataBuscar.length === 0">
                    <td colspan="10">
                        <div style="text-align: center; font-size:large" class="h4 text-center">
                            No se encontraron radicados
                        </div>
                    </td>
                </tr>
                <tr v-for="(item, index) in arrDataBuscar" :key="index" @dblclick="editarRadicado(item.id)">
                    <td class="text-center">{{ item.id }}</td>
                    <td class="text-center">{{ formatFecha(item.fecha) }}</td>
                    <td class="text-center">{{ item.rp }}</td>
                    <td class="text-center">{{ item.vigencia }}</td>
                    <td class="text-center">{{ item.contrato }}</td>
                    <td>{{ item.tercero }} - {{ item.nombre_tercero }}</td>
                    <td>{{ item.objeto }}</td>
                    <td class="text-right">{{ formatNumber(item.valor) }}</td>
                    <td class="text-center">
                        <span :class="item.estado === 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado === 'S' ? 'Activo' : 'Anulado' }}
                        </span>
                    </td>
                    <td class="text-center">
                        <div class="d-flex justify-center gap-2">
                            <app-button btn="editar" @click.stop="editarRadicado(item.id)" title="Editar"></app-button>
                            <app-button v-if="item.estado === 'S'" btn="anular" @click.stop="anularRadicado(item)" title="Anular"></app-button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>

    <div v-if="arrDataBuscar.length > 0" class="list-pagination-container">
        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="paginaActual > 1" @click="getDataBuscar(paginaActual = 1)"><< </li>
            <li v-show="paginaActual > 1" @click="getDataBuscar(--paginaActual)"><</li>
            <li v-for="(pagina, index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataBuscar(pagina)" :key="index">{{ pagina }}</li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataBuscar(++paginaActual)">></li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataBuscar(paginaActual = intTotalPaginas)">>></li>
        </ul>
    </div>
</div>

<?php footerAdmin($data); ?>
