<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Código de usuario</label>
            <input type="search" v-model="txtSearchCodUsuario" placeholder="Buscar por código de usuario" @keyup.enter="getDataBuscar()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Tercero</label>
            <input type="search" v-model="txtSearchTercero" placeholder="Buscar por nombre o documento de tercero" @keyup.enter="getDataBuscar()">
        </div>

        <div class="form-control">
            <label class="form-label m-0" for="">Dirección</label>
            <input type="search" v-model="txtSearchDireccion" placeholder="Buscar por dirección" @keyup.enter="getDataBuscar()">
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Estrato</label>
            <select v-model="selectEstrato">
                <option value="">Seleccione</option>
                <option v-for="item in arrEstratos" :value="item.id">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control w-50">
            <label class="form-label m-0" for="">Estado usuario</label>
            <select v-model="selectEstado">
                <option value="">Seleccione</option>
                <option value="S">Activo</option>
                <option value="N">Inactivo</option>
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
                    <th>Fecha creación</th>
                    <th>Código usuario</th>
                    <th>Código catastral</th>
                    <th>Documento tercero</th>
                    <th>Nombre tercero</th>
                    <th>Dirección</th>
                    <th>Estrato</th>
                    <th>Ruta</th>
                    <th>Secuencia ruta</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr class="text-center" v-for="(item,index) in arrDataSearch" :key="index" @dblclick="redireccionVer(item.id)">
                    <td>{{ item.id }}</td>
                    <td>{{ item.fecha_creacion }}</td>
                    <td>{{ item.cod_usuario }}</td>
                    <td class="text-left">{{ item.cod_catastral }}</td>
                    <td>{{ item.documento_tercero }}</td>
                    <td class="text-left">{{ item.nombre_tercero }}</td>
                    <td class="text-left">{{ item.direccion }}</td>
                    <td>{{ item.nombre_estrato }}</td>
                    <td>{{ item.nombre_ruta }}</td>
                    <td>{{ item.secuencia_ruta }}</td>
                    <td>
                        <span :class="item.estado == 'S' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'S' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td>
                        <div v-if="item.estado == 'S'" class="d-flex justify-center">
                            <boton btn="anular" @click="desactivar(item.id, index)"></boton>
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