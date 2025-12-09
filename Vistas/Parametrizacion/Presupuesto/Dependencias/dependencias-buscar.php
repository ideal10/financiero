<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="text" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label">Sección:</label>
        <input type="text" v-model="strSeccion">
    </div>
    <div class="form-control">
        <label class="form-label">Vigencia:</label>
        <input type="text" v-model="intVigencia">
    </div>
    <div class="form-control">
        <label class="form-label">Nombre:</label>
        <input type="text" v-model="strBuscar">
    </div>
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
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
    </div>
</div>

<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>ID</th>
                <th>Código</th>
                <th>Dependencia</th>
                <th>Sección</th>
                <th>Vigencia</th>
                <th class="text-center">Estado</th>
                <th class="text-center">Opciones</th>
            </tr>
        </thead>
        <tbody>
            <?php if(checkPermiso("r")){?> 
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.id)"> 
            <?php }else{?>
            <tr v-for="(data,index) in arrData" :key="index"> 
            <?php }?>
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.codigo}}</td>
                <td>{{data.nombre}}</td>
                <td>{{data.codigo_seccion+"-"+data.seccion}}</td>
                <td class="text-center">{{data.vigencia}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S' ? 'badge-success' : 'badge-danger']" class="badge">
                        {{ data.estado == 'S' ? 'Activo' : 'Inactivo'}}
                    </span>
                </td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <?php if(checkPermiso("r")){?> <app-button btn="editar" @click="view(data.id)"></app-button> <?php }?>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
