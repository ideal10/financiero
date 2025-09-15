<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="search" v-model="txtSearch" placeholder="Buscar por código o descripción del tipo de novedad" @keyup.enter="getDataSearch()">
        </div>

        <div class="form-control w-15">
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
                <button type="button" class="btn btn-primary" @click="getDataSearch()">Buscar</button>
            </div>
        </div>  
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Descripción</th>
                    <th>Estado de medidor</th>
                    <th>Afecta facturación</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrDataTipoNovedades" :key="index" @dblclick="redireccionVer(item.id)">
                    <td class="text-center">{{ item.codigo }}</td>
                    <td>{{ item.descripcion }}</td>
                    <td class="text-center">{{ ((item.estado_medidor == 1) ? "Medidor en buen estado" : (item.estado_medidor == 2) ? 'Medidor dañado' : 'Sin medidor') }}</td>
                    <td class="text-center">{{ item.afecta_facturacion == 'S' ? 'Afecta la factura' : 'No afecta la factura' }}</td>
                    <td class="text-center">
                        <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'S' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center" style="justify-content: center;">
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" v-model="item.check_estado" @change="cambiaEstado(item.codigo, item.estado, index)">
                                <span></span>
                            </label>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="arrDataTipoNovedades.length > 0" class="list-pagination-container">
        <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
        <ul class="list-pagination">
            <li v-show="paginaActual > 1" @click="getDataSearch(paginaActual = 1)"><< </li>
            <li v-show="paginaActual > 1" @click="getDataSearch(--paginaActual)"><</li>
            <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getDataSearch(pagina)" :key="index">{{pagina}}</li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataSearch(++paginaActual)">></li>
            <li v-show="paginaActual < intTotalPaginas" @click="getDataSearch(paginaActual = intTotalPaginas)" >>></li>
        </ul>
    </div>
</div>

<?php footerAdmin($data);?>