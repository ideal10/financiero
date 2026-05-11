<?php 
    headerAdmin($data); 
?>  

<div class="w-100">
    <div class="d-flex">
            <div class="form-control">
                <label class="form-label " for="">Fecha inicial:</label>
                <input type="date" v-model="strFechaInicial" >
            </div>
            <div class="form-control">
                <label class="form-label" for="">Fecha final:</label>
                <input type="date" v-model="strFechaFinal">
            </div>
            <div class="form-control">
                <label class="form-label">Modulo:</label>
                <select v-model="modulo">
                    <option value="">Todo</option>
                    <option v-for="item in arrModulos" :value="item.id_modulo" >{{item.nombre}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Usuario:</label>
                <select v-model="usuario">
                    <option value="">Todo</option>
                    <option v-for="item in arrUsuarios" :value="item.id_usu" >{{item.nom_usu}}</option>
                </select>
            </div>
            
            <div class="form-control">
                <label class="form-label">Rol:</label>
                <select v-model="rol">
                    <option value="">Todo</option>
                    <option v-for="item in arrRoles" :value="item.id_rol" >{{item.nom_rol}}</option>
                </select>
            </div>
            <div class="form-control">
                <label class="form-label">Accion:</label>
                <select v-model="accion">
                    <option value="">Todo</option>
                     <option v-for="item in arrAcciones" :value="item" >{{item}}</option>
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
                <button type="button" @click="getSearch(1)" class="btn btn-primary">Buscar</button>
            </div>
    </div>
</div>
    <div class="table-responsive" style="height:55vh">
        <table class="table table-hover fw-normal">
            <thead>
                <tr class="text-center">
                    <th>Id</th>
                    <th>Módulo</th>
                    <th>Opción</th>
                    <th>Función</th>
                    <th>Usuario</th>
                    <th>Rol</th>
                    <th>Acción</th>
                    <th>Consecutivo</th>
                    <th>Fecha</th>
                    <th>Ip</th>
                </tr>
            </thead>
            <tbody>
                <tr v-for="(data,index) in arrData" :key="index">
                    <td class="text-center">{{data.id}}</td>
                    <td class="text-left">{{data.nombre}}</td>
                    <td class="text-center">{{data.nom_opcion}}</td>
                    <td class="text-center">{{data.nombre_funcion}}</td>
                    <td class="text-center">{{data.nom_usu}}</td>
                    <td class="text-center">{{data.nom_rol}}</td>
                    <td class="text-center">{{data.accion}}</td>
                    <td class="text-center">{{data.consecutivo}}</td>
                    <td class="text-center">{{data.fecha}}</td>
                    <td class="text-center">{{data.ip}}</td>
                </tr>
            </tbody>
        </table>
    </div>

    <?php getComponent("paginacion",'buscar');?>
<?php footerAdmin($data); ?>