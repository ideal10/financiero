<?php headerAdmin($data); ?>
<input type="hidden" ref="modificacion" value = "<?= $data['modificacion'] ?>">
<input type="hidden" ref="tipoModificacion" value = "<?= $data['tipo_modificacion'] ?>">
<input type="hidden" ref="acto" value = "<?= $data['acto'] ?>">

<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Tipo de modificación:</label>
        <select v-model="selectModificacion" @change="getActos(1)">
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
    <tbody v-if="arrDetalle.length > 0">
        <tr v-for="(data,index) in arrDetalle" v-if="arrDetalle.length > 0" @dblclick="view()">
            <td>{{data.rubro}}</td>
            <td>{{data.nombre_rubro}}</td>
            <td class="text-right">{{data.ingreso.valor_formato}}</td>
            <td class="text-right">{{data.gasto.valor_formato}}</td>
        </tr>
        <tr v-if="intTipoModificacion == 1" class="text-right fw-bold">
            <td class="text-nowrap" colspan="2">Totales</td>
            <td class="text-nowrap">{{$formatNumber(totales.ingresos)}}</td>
            <td class="text-nowrap">{{$formatNumber(totales.gastos)}}</td>
        </tr>
    </tbody>
    <tbody v-else>
        <tr>
            <td colspan="4" class="fw-bold text-center">No hay datos</td>
        </tr>
    </tbody>
</table>
<table v-if="intTipoModificacion == 1" class="table fw-normal" v-if="fuentes.length > 0">
    <thead>
        <tr><th colspan="4" class="text-center">Control de fuentes</th></tr>
        <tr>
            <th>Fuente</th>
            <th>{{selectModificacion==3 ? 'Crédito' : 'Ingresos'}}</th>
            <th>{{selectModificacion==3 ? 'Contracrédito' : 'Gastos'}}</th>
        </tr>
    </thead>
    <tbody>
        <tr v-for="(data,index) in fuentes" :key="index" :class="data.diferencia != 0 ? 'text-danger fw-bold' : ''">
            <td>{{data.codigo+"-"+data.nombre}}</td>
            <td class="text-right">{{$formatNumber(data.ingreso)}}</td>
            <td class="text-right">{{$formatNumber(data.gasto)}}</td>
        </tr>
    </tbody>
</table>
<?php footerAdmin($data); ?>
