<?php headerAdmin($data); ?>
<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Tipo de modificación:</label>
        <select v-model="selectModificacion" @change="getActos()">
            <option value="">Seleccione</option>
            <option value="1">Adición</option>
            <option value="2">Reducción</option>
            <option value="3">Traslado</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Acto administrativo:</label>
        <select v-model="selectActo" @change="getDetalle()">
            <option value="">Seleccione</option>
            <option v-for="(data,index) in arrActos" :value="data.id">{{data.consecutivo+"-"+data.descripcion}}</option>
        </select>
    </div>
    <div class="form-control">
        <label class="form-label">Fecha:</label>
        <input type="text" :value="objActo.fecha_formato" disabled>
    </div>
</div>

<table class="table table-hover fw-normal">
    <thead>
        <tr>
            <th>Rubro</th>
            <th>Descripción</th>
            <th>{{selectModificacion==3 ? 'Crédito' : 'Ingreso'}}</th>
            <th>{{selectModificacion==3 ? 'Contracrédito' : 'Gasto'}}</th>
        </tr>
    </thead>
    <tbody>
        <tr v-for="(data,index) in arrDetalle" @dblclick="view()">
            <td>{{data.rubro}}</td>
            <td>{{data.nombre_rubro}}</td>
            <td class="text-right">{{data.ingreso.valor_formato}}</td>
            <td class="text-right">{{data.gasto.valor_formato}}</td>
        </tr>
        <tr class="text-right fw-bold">
            <td class="text-nowrap" colspan="2">Totales</td>
            <td class="text-nowrap">{{$formatNumber(totales.ingresos)}}</td>
            <td class="text-nowrap">{{$formatNumber(totales.gastos)}}</td>
        </tr>
    </tbody>
</table>
<?php footerAdmin($data); ?>
