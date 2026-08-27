<?php 
    headerAdmin($data);
?>

<div class="d-flex">
    <div class="form-control">
        <label class="form-label">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control">
        <label class="form-label">Rubro:</label>
        <input type="text" v-model="strRubro">
    </div>
    <div class="form-control">
        <label class="form-label">Fuente:</label>
        <input type="text" v-model="strFuente">
    </div>
    <div class="form-control justify-between">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>
</div>

<table class="table fw-normal">
    <tbody>
        <template v-for="(data,index) in arrDetalle" :key="index" v-if="arrDetalle.length > 0">
            <tr class="fw-bold bg-blue-light">
                <td>Rubro</td>
                <td colspan="9">{{data.codigo}}</td>
            </tr>
            <tr class="fw-bold bg-blue-light">
                <td>Descripcion</td>
                <td colspan="9">{{data.nombre}}</td>
            </tr>
            <tr class="fw-bold bg-blue-light">
                <td>Tipo</td>
                <td>Banco</td>
                <td>Cuenta contable</td>
                <td>Tercero</td>
                <td class="text-center">Orden</td>
                <td class="text-center">Fecha de orden</td>
                <td class="text-center">Egreso</td>
                <td class="text-center">Fecha de egreso</td>
                <td class="text-right">Valor</td>
            </tr>
            <tr v-for="(det,j) in data.detalle" :key="j">
                <td>{{det.tipo}}</td>
                <td>{{det.banco_cuenta+"-"+det.banco_nombre}}</td>
                <td>{{det.cuenta_contable+"-"+det.cuenta_contable_nombre}}</td>
                <td>{{det.tercero_documento+"-"+det.tercero_nombre}}</td>
                <td class="text-center">{{det.id_orden}}</td>
                <td class="text-center">{{det.fecha_orden}}</td>
                <td class="text-center">{{det.id_egreso}}</td>
                <td class="text-center">{{det.fecha}}</td>
                <td class="text-right">{{$viewFormatNumber(det.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="8">Total</td>
                <td class="text-right">{{$viewFormatNumber(data.total)}}</td>
            </tr>
        </template>
        <tr v-else class="fw-bold text-center"><td colspan="9">No hay datos</td></tr>
    </tbody>
</table>
<?php footerAdmin($data)?>