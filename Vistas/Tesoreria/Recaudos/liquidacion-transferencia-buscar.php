<?php 
    headerAdmin($data);
?>
<input type="hidden" value = "<?=$data['tipo_liquidacion']?>" ref="tipoLiquidacion">
<input type="hidden" value = "<?=$data['contabilidad']?>" ref="contabilidad">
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
        <label class="form-label" for="">Código:</label>
        <input type="text" v-model="strCodigo">
    </div>
    <div class="form-control">
        <label class="form-label" for="">CC/NIT:</label>
        <input type="text" v-model="strDocumento">
    </div>
    <div class="form-control">
        <label class="form-label">Buscar:</label>
        <input type="search" v-model="strBuscar">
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
        <div></div>
        <button type="button" @click="getSearch()" class="btn btn-primary">Buscar</button>
    </div>
</div>
<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>Código</th>
                <th>Concepto</th>
                <th>CC/NIT</th>
                <th>Nombre</th>
                <th>Fecha</th>
                <th>Medio de pago</th>
                <th>Total</th>
                <th>Estado</th>
                <th>Opciones</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" v-if="arrData.length > 0" @dblclick="view(data.id_recaudo,'liquidacion_transferencia')">
                <td class="text-center">{{data.id_recaudo}}</td>
                <td>{{data.concepto}}</td>
                <td>{{data.tercero}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.medio_pago}}</td>
                <td class="text-right">{{data.total_format}}</td>
                <td class="text-center">
                    <span class="badge" :class="[data.estado == 'S' && data.recaudo_transferencia == 0 ? 'badge-success' :  data.recaudo_transferencia > 0 ? 'badge-primary': 'badge-danger']">
                        {{data.estado == 'S' && data.recaudo_transferencia == 0 ? 'Activo' : data.recaudo_transferencia > 0 ? 'Pagado' :'Anulado'}}
                    </span>
                </td>
                <td>
                   <div class="d-flex justify-center gap-2">
                        <?php if($data['contabilidad']){ ?>
                           <app-button btn="reflejar" @click="reflejar(data.id_recaudo)" v-if="data.estado != 'N'"></app-button>
                        <?php } ?> 
                        <app-button btn="pdf" @click="pdf(data.id_recaudo)"></app-button>
                        <app-button btn="editar" @click="view(data.id_recaudo,'liquidacion_transferencia')"></app-button>
                   </div> 
                </td>
            </tr>
        </tbody>
    </table>
</div>
<?php getComponent("paginacion")?>
<?php footerAdmin($data)?>