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
        <input type="number" v-model="searchCodigo">
    </div>
    <div class="form-control">
        <label class="form-label">Liquidación:</label>
        <input type="number" v-model="searchLiquidacion">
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
                <th>Liquidación</th>
                <th>Solicitud</th>
                <th>CDP</th>
                <th>RP</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrSearchCopy" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/aprobar/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.nomina}}</td>
                <td class="text-center">{{data.solicitud}}</td>
                <td class="text-center">{{data.cdp}}</td>
                <td class="text-center">{{data.rp}}</td>
                <td>{{data.descripcion}}</td>
                <td class="text-center">
                    <span :class="[data.estado == 'S' && data.comprobante == 0  ? 'badge-success' : data.comprobante != 0 ? 'badge-primary' : 'badge-danger']"class="badge">
                    {{ data.estado == 'S' && data.comprobante == 0 ? 'Activo' :data.comprobante!= 0 ? 'Pagado' :  data.estado == 'R' ? 'Reversado' : 'Anulado'}}
                </span>
                </td>
                <td>
                    <?php if(checkPermiso("d","gestion-humana/procesos/nomina/menu")){?>
                    <div class="d-flex justify-center" v-if="data.estado == 'S' && data.comprobante == 0">
                        <button class="btn btn-sm btn-danger" @click="changeStatus(data)">Anular</button>
                    </div>
                    <?php }?>
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>
