<?php headerAdmin($data);?>
<div>
    <div class="d-flex">
        <div class="form-control">
            <label class="form-label m-0" for="">Buscar</label>
            <input type="search" v-model="filtroBusqueda" placeholder="Buscar por código o nombre" @keyup.enter="getDataSearch()">
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Servicio:</label>
            <select  v-model="filtroServicio">
                <option value="">Seleccione</option>
                <option v-for="item in arrServicios" :value="item.id">{{ item.nombre }}</option>
            </select>
        </div>

        <div class="form-control w-25">
            <label class="form-label m-0" for="">Estado:</label>
            <select v-model="filtroEstado">
                <option value="">Seleccione</option>
                <option value="A">Activo</option>
                <option value="I">Inactivo</option>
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
                <button type="button" class="btn btn-primary" @click="getDataBuscar()">Buscar</button>
            </div>
        </div>  
    </div>

    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre o descripción</th>
                    <th>Valor</th>
                    <th>Servicio</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(item,index) in arrData" :key="index" @dblclick="redireccionVer(item.id)">
                    <td class="text-center">{{ item.id }}</td>
                    <td>{{ item.nombre }}</td>
                    <td class="text-right">{{ $formatNumber(item.valor_cobro) }}</td>
                    <td class="text-center">{{ item.nombre_servicio }}</td>
                    <td class="text-center">
                        <span :class="item.estado == 'A' ? 'badge-success' : 'badge-danger'" class="badge">
                            {{ item.estado == 'A' ? 'Activo' : 'Inactivo' }}
                        </span>
                    </td>
                    <td>
                        <div class="d-flex align-items-center justify-center gap-2">
                            <boton btn="editar" @click="view(data.id)"></boton>

                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" v-model="item.check_estado" @change="cambiaEstado(item.id, item.estado, index)">
                                <span></span>
                            </label>
                        </div> 
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="arrData.length > 0" class="list-pagination-container">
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