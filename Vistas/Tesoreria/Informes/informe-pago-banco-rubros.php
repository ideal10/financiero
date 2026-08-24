<?php 
    headerAdmin($data);
?>

<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial">
    </div>
    <div class="form-control">
        <label class="form-label">Fecha final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control justify-between">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>
</div>

<table class="table fw-normal">
    <tbody>
        <template v-for="(data,index) in arrDetalle" :key="index">
            <tr class="fw-bold bg-blue-light">
                <td colspan="5">{{data.codigo+"-"+data.nombre}}</td>
            </tr>
            <tr>
                <td>Banco</td>
                <td>Cuenta contable</td>
                <td>Orden</td>
                <td>Egreso</td>
                <td>Valor</td>
            </tr>
            <tr v-for="(det,j) in data.detalle" :key="j">
                <td>{{det.cuenta_banco+"-"+det.tercero_nombre}}</td>
                <td>{{det.cuenta_contable+"-"+det.cuenta_contable_nombre}}</td>
                <td class="text-center">{{det.id_orden}}</td>
                <td class="text-center">{{det.id_egreso}}</td>
                <td class="text-right">{{$formatNumber(det.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="4">Total</td>
                <td class="text-right">{{$formatNumber(data.total)}}</td>
            </tr>
        </template>
    </tbody>
</table>
<?php footerAdmin($data)?>