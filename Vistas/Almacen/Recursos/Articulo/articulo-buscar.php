<?php headerAdmin($data); ?>
    <div>
        <div class="d-flex">
            <div class="form-control w-25">
                <label class="form-label " for="">Código articulo</label>
                <input type="number" v-model="intSearchCodigo">
            </div>

            <div class="form-control">
                <label class="form-label" for="">Nombre articulo</label>
                <input type="text" v-model="txtSearchNombre">
            </div>

            <div class="form-control w-50">
                <label class="form-label" for="">Grupo</label>
                <select v-model="selectSearchGrupo">
                    <option value="">Seleccione</option>
                    <option v-for="grupo in arrGrupo" :value="grupo.codigo">{{ grupo.nombre }}</option>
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
                    <button type="button" class="btn btn-primary" @click="getArticulos()">Buscar</button>
                </div>
            </div>
        </div>
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código articulo</th>
                    <th>Nombre</th>
                    <th>Grupo</th>
                    <th>Unidad</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-show="arrData.length == 0">
                    <td colspan="5">
                        <div style="text-align: center; font-size:large" class="h4 text-center">
                            No hay articulos creados
                        </div>
                    </td>
                </tr>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/almacen/recursos/articulo/ver/'+data.id">
                    <td class="text-center">{{ data.cod_art }}</td>
                    <td>{{ data.nombre }}</td>
                    <td>{{ data.nombre_grupo }}</td>
                    <td class="text-center">{{ data.nombre_unidad }}</td>
                    <td>
                        <div class="d-flex justify-center">
                            <button type="button" @click="delate(data)" class="btn btn-sm btn-danger btn-danger-hover d-flex justify-between align-items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                            </button>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
        <div v-if="arrData.length > 0" class="list-pagination-container">
            <p>Página {{ paginaActual }} de {{ intTotalPaginas }}</p>
            <ul class="list-pagination">
                <li v-show="paginaActual > 1" @click="getArticulos(paginaActual = 1)"><< </li>
                <li v-show="paginaActual > 1" @click="getArticulos(--paginaActual)"><</li>
                <li v-for="(pagina,index) in arrBotones" :class="paginaActual == pagina ? 'active' : ''" @click="getArticulos(pagina)" :key="index">{{pagina}}</li>
                <li v-show="paginaActual < intTotalPaginas" @click="getArticulos(++paginaActual)">></li>
                <li v-show="paginaActual < intTotalPaginas" @click="getArticulos(paginaActual = intTotalPaginas)" >>></li>
            </ul>
        </div>
    </div>
<?php footerAdmin($data); ?>