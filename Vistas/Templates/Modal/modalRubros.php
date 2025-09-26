<div v-show="isModalRubro" class="modal">
    <div class="modal-dialog modal-xl" >
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">Buscar proyectos</h5>
                <button type="button" @click="isModalRubro=false;" class="btn btn-close"><div></div><div></div></button>
            </div>
            <div class="modal-body">
                <div class="d-flex flex-column">
                    <div class="form-control m-0 mb-3">
                        <input type="search" v-model="strBuscar" @keyup="getSearch(1,'rubros');" placeholder="Busca por nombre o código de proyecto">
                    </div>
                </div>
                <div class="d-flex">
                    <div class="form-control" >
                        <label class="form-label m-0" for="">Sector:</label>
                        <select @change="getSearch(1,'rubros');" v-model="selectSector">
                            <option value=""  selected>Seleccione</option>
                            <option v-for="(data,index) in arrData.sectores" :key="index" :value="data.codigo">
                                {{data.codigo+"-"+data.nombre}}
                            </option>
                        </select>
                    </div>
                    <div class="form-control" >
                        <label class="form-label m-0" for="">Programa:</label>
                        <select @change="getSearch(1,'rubros');"  v-model="selectPrograma">
                            <option value=""  selected>Seleccione</option>
                            <option v-for="(data,index) in arrData.programas" :key="index" :value="data.codigo">
                                {{data.codigo+"-"+data.nombre}}
                            </option>
                        </select>
                    </div>
                    <div class="form-control" >
                        <label class="form-label m-0" for="">Producto:</label>
                        <select @change="getSearch(1,'rubros');"  v-model="selectProducto">
                            <option value="" selected>Seleccione</option>
                            <option v-for="(data,index) in arrData.productos" :key="index" :value="data.codigo">
                                {{data.codigo+"-"+data.nombre}}
                            </option>
                        </select>
                    </div>
                </div>
                <div class="overflow-auto max-vh-50 overflow-x-hidden " >
                    <table class="table table-hover fw-normal p-2">
                        <thead>
                            <tr>
                                <th>Sector</th>
                                <th>Nombre sector</th>
                                <th>Programa</th>
                                <th>Nombre programa</th>
                                <th>Producto</th>
                                <th>Nombre producto</th>
                                <th>Indicador producto</th>
                                <th>Proyecto</th>
                                <th>Nombre</th>
                                <th>Fuente</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr v-for="(data,index) in arrData.proyectos" :key="index" @dblclick="selectItem(data,'proyecto')">
                                <td>{{data.sector}}</td>
                                <td>{{data.nombre_sector}}</td>
                                <td>{{data.programa}}</td>
                                <td>{{data.nombre_programa}}</td>
                                <td>{{data.producto}}</td>
                                <td>{{data.nombre_producto}}</td>
                                <td>{{data.indicador}}</td>
                                <td>{{data.codigo}}</td>
                                <td>{{data.nombre}}</td>
                                <td>{{data.fuente}} - {{data.nombre_fuente}}</td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary"  @click="isModalRubro=false;">Cerrar</button>
            </div>
        </div>
    </div>
</div>
