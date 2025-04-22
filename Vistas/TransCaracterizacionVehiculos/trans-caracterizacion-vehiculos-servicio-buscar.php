<?php headerAdmin($data); ?>
    <input type="hidden" value = "<?=$data['tipo_opcion']?>" ref="option">
    <div>
        <div class="d-flex">
            <div class="form-control">
                <label class="form-label" for="">Buscar:</label>
                <div class="d-flex">
                    <input type="search" v-model="strBuscar" placeholder="buscar" >
                    <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
                </div>
            </div>
            <div class="form-control">
                <label class="form-label">Estados:</label>
                <select v-model="selectEstado">
                    <option value="">Todo</option>
                    <option v-for="(data,index) in arrEstados" :value="data.estado.caracter" :class="data.estado.texto_color">{{data.estado.nombre}}</option>
                </select>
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
            <div class="form-control justify-between">
                <div></div>
                <button type="button" @click="getSearch(1,'buscar')" class="btn btn-primary">Buscar</button>
            </div>
        </div>
    </div>
    <div class="table-responsive overflow-auto" style="height:50vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Código</th>
                    <th>Nombre</th>
                    <th>Estado</th>
                    <th>Opciones</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='trans-caracterizacion-servicio-editar?id='+data.id">
                    <td class="text-center">{{data.id}}</td>
                    <td>{{data.nombre}}</td>
                    <td>
                        <div class="text-center">
                            <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']"class="badge">{{ data.estado=="S" ? "Activo" : "Inactivo"}}</span>
                        </div>
                    </td>
                    <td>
                        <div class="d-flex align-items-center justify-center ">
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                <span></span>
                            </label>
                        </div>
                    </td>
                </tr>
            </tbody>
        </table>
    </div>
    <div v-if="arrData.length > 0" class="list-pagination-container">
        <p>Página {{ intPagina }} de {{ intTotalPaginas }}  - Resultados: {{intTotalResultados}}</p>
        <ul class="list-pagination">
            <li v-show="intPagina > 1" @click="getSearch(intPagina = 1,'buscar')"><< </li>
            <li v-show="intPagina > 1" @click="getSearch(--intPagina,'buscar')"><</li>
            <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina,'buscar')" :key="index">{{pagina}}</li>
            <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina,'buscar')">></li>
            <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas,'buscar')" >>></li>
        </ul>
    </div>
<?php footerAdmin($data); ?>
