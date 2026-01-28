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
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
    </div>
</div>
<h2 class="titulos m-0">Resultados:  {{txtResultados}}</h2>
<div class="table-responsive overflow-auto" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Fecha</th>
                <th>Preliquidacion</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrSearchCopy" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/retenciones/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.novedad_id}}</td>
                <td class="text-right">{{formatMoney(data.total)}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S' && data.id_nom == 0  ? 'badge-success' : data.estado=='P' ? 'badge-primary' : data.id_nom > 0 && data.estado == 'S' ? 'badge-warning' : 'badge-danger']"class="badge">{{ data.estado == 'S' && data.id_nom==0 ? 'Activo' : data.estado=='P' ? 'Pagado' : data.id_nom > 0 && data.estado == 'S' ? 'Liquidado' : 'Inactivo' }}</span>
                </td>
                <td>
                    <?php if(checkPermiso("u","gestion-humana/procesos/nomina/menu")){?>
                    <div class="d-flex justify-center" v-if="data.id_nom == 0">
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
<?php footerAdmin($data); ?>