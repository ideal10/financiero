<?php 
    headerAdmin($data);
    getModal("modalTerceros");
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
                <td>Rubro</td>
                <td colspan="7">{{data.codigo}}</td>
            </tr>
            <tr class="fw-bold bg-blue-light">
                <td>Descripcion</td>
                <td colspan="7">{{data.nombre}}</td>
            </tr>
            <tr class="fw-bold bg-blue-light">
                <td>Tipo</td>
                <td>Banco</td>
                <td>Cuenta contable</td>
                <td>Tercero</td>
                <td class="text-center">Orden</td>
                <td class="text-center">Egreso</td>
                <td class="text-center">Fecha</td>
                <td class="text-right">Valor</td>
            </tr>
            <tr v-for="(det,j) in data.detalle" :key="j">
                <td>{{det.tipo}}</td>
                <td>{{det.banco_cuenta+"-"+det.banco_nombre}}</td>
                <td>{{det.cuenta_contable+"-"+det.cuenta_contable_nombre}}</td>
                <td>{{det.tercero_documento+"-"+det.tercero_nombre}}</td>
                <td class="text-center">{{det.id_orden}}</td>
                <td class="text-center">{{det.id_egreso}}</td>
                <td class="text-center">{{det.fecha}}</td>
                <td class="text-right">{{$viewFormatNumber(det.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="7">Total</td>
                <td class="text-right">{{$viewFormatNumber(data.total)}}</td>
            </tr>
        </template>
    </tbody>
</table>
<?php footerAdmin($data)?>