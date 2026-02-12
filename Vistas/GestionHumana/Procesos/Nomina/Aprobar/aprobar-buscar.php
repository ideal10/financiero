<?php headerAdmin($data);?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha Inicial:</label>
        <input type="date" v-model="strFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha Final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Código:</label>
        <input type="number" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label">Liquidación:</label>
        <input type="number" v-model="strLiquidacion">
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
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="getSearch()">Buscar</button>
    </div>
</div>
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
                <th>Tercero</th>
                <th>Descripción</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" @dblclick="window.location.href='<?=URL?>/gestion-humana/procesos/nomina/aprobar/ver/'+data.id">
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.nomina}}</td>
                <td class="text-center">{{data.solicitud}}</td>
                <td class="text-center">{{data.cdp}}</td>
                <td class="text-center">{{data.rp}}</td>
                <td>{{data.codigo+"-"+data.nombre}}</td>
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
<?php getComponent("paginacion")?>
<?php footerAdmin($data); ?>
