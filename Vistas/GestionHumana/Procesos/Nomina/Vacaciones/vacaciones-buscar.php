<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha Inicial:</label>
        <input type="date" v-model="searchFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha Final:</label>
        <input type="date" v-model="searchFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="text" v-model="searchCodigo">
    </div>
    <div class="form-control">
        <label class="form-label">CC/NIT:</label>
        <input type="text" v-model="searchTercero">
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
        <button type="button" class="btn btn-primary" @click="getSearch(1,'buscar')">Buscar</button>
    </div>
</div>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>CC/NIT</th>
                <th>Empleado</th>
                <th>Fecha</th>
                <th>Fecha inicial</th>
                <th>Fecha final</th>
                <th>Modalidad</th>
                <th>Meses</th>
                <th>Dias</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="view(data.num_vaca)">
                <td class="text-center">{{data.num_vaca}}</td>
                <td>{{data.tercero}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.fecha_inicial}}</td>
                <td class="text-center">{{data.fecha_final}}</td>
                <td>{{data.nombre_modalidad}}<template v-if="data.periodos == 2">, dos años</template><template v-if="data.periodos == 0">, resto de unas interrumpidas</template></td>
                <td>{{data.meses}}</td>
                <td class="text-center">{{data.dias}}</td>
                <td class="text-right">{{$formatNumber(data.valor_total)}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S'  ? 'badge-success' : 'badge-danger']"class="badge">{{ data.estado == 'S' ? 'Activo' : 'Inactivo' }}</span>
                </td>
                <td >
                    <?php if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){?>
                    <div class="d-flex justify-center">
                        <div class="d-flex align-items-center" >
                            <label :for="'labelCheckName'+index" class="form-switch">
                                <input type="checkbox" :id="'labelCheckName'+index" :checked="data.is_status" @change="changeStatus(data)">
                                <span></span>
                            </label>
                        </div>
                    </div>
                    <?php }?>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
