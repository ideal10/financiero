<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label " for="">Fecha inicial:</label>
                <input type="date" class="text-center" v-model="txtFechaIni" >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" class="text-center" v-model="txtFechaFin">
            </div>
            <div class="form-control">
                <label class="form-label" for="">Código:</label>
                <input type="number" class="text-center" v-model="intCodigo">
            </div>
            <div class="form-control">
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
            <div class="form-control justify-between w-50">
                <div></div>
                <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Codigo cierre</th>
                    <th>Fecha</th>
                    <th>Día de cierre</th>
                    <th>Observaciones</th>
                    <th>Total recaudado</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/ServCierreDiario/ver/'+data.id">
                    <td class="text-center w-15">{{ data.id }}</td>
                    <td class="text-center w-15">{{ formatFecha(data.fecha) }}</td>
                    <td class="text-center w-15">{{ formatFecha(data.fecha_cierre) }}</td>
                    <td>{{ data.observaciones }}</td>
                    <td class="text-center w-15">{{ viewFormatNumber(data.total_recaudos) }}</td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="arrData.length > 0" class="list-pagination-container">
        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}  - Resultados: {{intTotalResultados}}</p>
        <ul class="list-pagination">
            <li v-show="paginaActual > 1" @click="getSearch(paginaActual = 1,'buscar')"><< </li>
            <li v-show="paginaActual > 1" @click="getSearch(--paginaActual,'buscar')"><</li>
            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getSearch(pagina,'buscar')" :key="index">{{pagina}}</li>
            <li v-show="paginaActual < intTotalPaginas" @click="getSearch(++paginaActual,'buscar')">></li>
            <li v-show="paginaActual < intTotalPaginas" @click="getSearch(paginaActual = intTotalPaginas,'buscar')" >>></li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
