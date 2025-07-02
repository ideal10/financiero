<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="text" v-model="txtSearch" placeholder="Busca por consecutivo de documento, código de usuario o factura reversada">
        </div>

        <div class="form-control justify-between text-center w-15">
            <label class="form-label m-0" for=""></label>
                <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
            </div>
        </div>
    </div>    

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th class="w-15">Cónsecutivo documento</th>
                    <th>Código de usuario</th>
                    <th>Fecha</th>
                    <th>Factura reversada</th>
                    <th>Factura nueva</th>
                    <th>Motivo</th>
                </tr>
            </thead>
            <tbody>
                <tr v-show="arrData.length == 0">
                    <td colspan="6">
                        <div style="text-align: center; font-size:large" class="h4 text-center">
                            No hay documentos de reversion creados
                        </div>
                    </td>
                </tr>
                <tr v-for="(data,index) in arrData" :key="index">
                    <td class="text-center">{{ data.id }}</td>
                    <td class="text-center">{{ data.cod_usuario }}</td>
                    <td class="text-center">{{ formatFecha(data.fecha) }}</td>
                    <td class="text-center">{{ data.factura_ant }}</td>
                    <td class="text-center">{{ data.factura_nue }}</td>
                    <td>{{ data.motivo }}</td>

                </tr>
            </tbody>
        </table>
        <div v-if="arrData.length > 0" class="list-pagination-container">
            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
            <ul class="list-pagination">
                <li v-show="paginaActual > 1" @click="getSearch(paginaActual = 1)"><< </li>
                <li v-show="paginaActual > 1" @click="getSearch(--paginaActual)"><</li>
                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getSearch(pagina)" :key="index">{{pagina}}</li>
                <li v-show="paginaActual < intTotalPaginas" @click="getSearch(++paginaActual)">></li>
                <li v-show="paginaActual < intTotalPaginas" @click="getSearch(paginaActual = intTotalPaginas)" >>></li>
            </ul>
        </div>
    </div>
</div>
<?php footerAdmin($data);?>