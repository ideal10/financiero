<div v-show="isModalPlaca" class="modal">
    <div class="modal-dialog modal-xl">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Registro automotores</h5>
                <button type="button" @click="isModalPlaca=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex">
                    <div class="form-control w-25">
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
                        <div class="d-flex">
                            <input type="search" placeholder="Buscar por placa" v-model="strBuscar">
                            <button type="button" @click="getSearch(1,'placas')" class="btn btn-primary w-25">Buscar</button>
                        </div>
                    </div>
                </div>
                <div class="table-responsive overflow-auto" style="height:50vh">
                    <table class="table table-hover fw-normal">
                        <thead>
                            <tr class="text-center">
                                <th>Id</th>
                                <th>Placa</th>
                                <th>Fecha matrícula</th>
                                <th>CC/NIT</th>
                                <th>Nombre</th>
                                <th>Departamento</th>
                                <th>Municipio</th>
                                <th>Clase</th>
                                <th>Marca</th>
                                <th>Línea</th>
                                <th>Modelo</th>
                                <th>Tipo combustible</th>
                                <th>Cilindraje</th>
                                <th>Capacidad de carga</th>
                                <th>Pasajeros</th>
                                <th>Potencia/Hp</th>
                                <th>Tipo público</th>
                                <th>Carrocería</th>
                                <th>Antiguo</th>
                                <th>Blindaje</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData" @dblclick="selectItem(data,'placas')">
                                <td>{{data.id}}</td>
                                <td>{{data.placa}}</td>
                                <td>{{data.fecha_format}}</td>
                                <td>{{data.propietario}}</td>
                                <td>{{data.nombre_tercero}}</td>
                                <td>{{data.departamento}}</td>
                                <td>{{data.municipio}}</td>
                                <td>{{data.clase}}</td>
                                <td>{{data.marca}}</td>
                                <td>{{data.linea}}</td>
                                <td>{{data.modelo}}</td>
                                <td>{{data.combustible}}</td>
                                <td>{{data.cilindraje}}</td>
                                <td>{{data.carga}}</td>
                                <td>{{data.pasajeros}}</td>
                                <td>{{data.potencia}}</td>
                                <td>{{data.publico}}</td>
                                <td>{{data.carroceria}}</td>
                                <td>{{data.antiguo == "S" ? "Si" : "No"}}</td>
                                <td>{{data.blindaje == "S" ? "Si" : "No"}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
                <div v-if="arrData.length > 0" class="list-pagination-container">
                    <p>Página {{ intPagina }} de {{ intTotalPaginas }}</p>
                    <ul class="list-pagination">
                        <li v-show="intPagina > 1" @click="getSearch(intPagina = 1,'placas')"><< </li>
                        <li v-show="intPagina > 1" @click="getSearch(--intPagina,'placas')"><</li>
                        <li v-for="(pagina,index) in arrBotones" :class="intPagina == pagina ? 'active' : ''" @click="getSearch(pagina,'placas')" :key="index">{{pagina}}</li>
                        <li v-show="intPagina < intTotalPaginas" @click="getSearch(++intPagina,'placas')">></li>
                        <li v-show="intPagina < intTotalPaginas" @click="getSearch(intPagina = intTotalPaginas,'placas')" >>></li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</div>
