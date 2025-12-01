<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control w-50">
            <label class="form-label m-0" for="">Número cuenta</label>
            <input type="search" v-model="txtSearchCuenta">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Nombre cuenta</label>
            <input type="search" v-model="txtSearchDescripción">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Naturaleza</label>
            <select v-model="selectSearchNaturaleza">
                <option value="">Todas</option>
                <option v-for="item in arrNaturalezas" :value="item.naturaleza">{{ item.naturaleza }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado</label>
            <select v-model="selectSearchEstado">
                <option value="">Todos</option>
                <option v-for="item in arrEstados" :value="item.estado">{{ item.nombre }}</option>
            </select>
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
                <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
            </div>
        </div>
    </div>    

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Número cuenta</th>
                    <th>Descripción</th>
                    <th>Tipo de cuenta</th>
                    <th>Naturaleza</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-show="arrData.length == 0">
                    <td colspan="7">
                        <div style="text-align: center; font-size:large" class="h4 text-center">
                            No hay cuentas contables creadas
                        </div>
                    </td>
                </tr>
                <tr v-for="(item,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/contabilidad/recursos/catalogo-cuentas/ver/'+item.cuenta">
                    <td class="text-left">{{ item.cuenta }}</td>
                    <td>{{ item.nombre }}</td>
                    <td class="text-center">{{ item.tipo }}</td>
                    <td class="text-center">{{ item.naturaleza }}</td>
                    <td class="text-center">
                        <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'S' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td class="justify-center">
                        <div class="d-flex justify-center">
                            <div v-if="item.estado == 'S' && (item.tipo == 'Auxiliar' || item.tipo == 'AUXILIAR')">
                                <button class="me-3 btn btn-danger btn-sm" @click="changeStatus(item, '0', index)">
                                    <svg xmlns="http://www.w3.org/2000/svg" height="24px" viewBox="0 -960 960 960" width="24px" fill="#5f6368"><path d="M480-80q-83 0-156-31.5T197-197q-54-54-85.5-127T80-480q0-83 31.5-156T197-763q54-54 127-85.5T480-880q83 0 156 31.5T763-763q54 54 85.5 127T880-480q0 83-31.5 156T763-197q-54 54-127 85.5T480-80Zm0-80q54 0 104-17.5t92-50.5L228-676q-33 42-50.5 92T160-480q0 134 93 227t227 93Zm252-124q33-42 50.5-92T800-480q0-134-93-227t-227-93q-54 0-104 17.5T284-732l448 448Z"/></svg>
                                </button>
                            </div>

                            <div v-if="(item.tipo == 'Auxiliar' || item.tipo == 'AUXILIAR')">
                                <button class="me-3 btn btn-danger btn-sm" @click="changeStatus(item, '1', index)">
                                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 -960 960 960"><path d="M280-120q-33 0-56.5-23.5T200-200v-520h-40v-80h200v-40h240v40h200v80h-40v520q0 33-23.5 56.5T680-120H280Zm400-600H280v520h400v-520ZM360-280h80v-360h-80v360Zm160 0h80v-360h-80v360ZM280-720v520-520Z"/></svg>
                                </button>
                            </div>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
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
<?php footerAdmin($data);?>