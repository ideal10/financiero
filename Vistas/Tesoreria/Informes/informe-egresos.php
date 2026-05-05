<?php 
    headerAdmin($data);
    getModal("modalTerceros");
?>

<div class="d-flex">
    <div class="form-control w-25">
        <label class="form-label">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Fecha final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control w-25">
        <label class="form-label">Número de egreso:</label>
        <input type="number" v-model="strEgreso">
    </div>
    <div class="form-control">
        <label class="form-label">Tercero:</label>
        <div class="d-flex">
            <input type="text" class=" bg-warning cursor-pointer w-25" v-model="objTercero.cedulanit" @dblclick="isModalTercero=true;getSearch(1,'terceros')">
            <input type="text" v-model="objTercero.nombre" disabled>
        </div>
    </div>
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>
</div>

<table class="table fw-normal">
    <tbody>
        <template v-for="(data,index) in arrDetalle" :key="index">
            <tr class="text-center fw-bold bg-blue-light">
                <td>Egreso</td>
                <td>Fecha Egreso</td>
                <td>Obligación</td>
                <td>Fecha obligación</td>
                <td>Cuenta</td>
                <td>Tercero</td>
                <td>Objeto</td>
                <td>Compromiso</td>
                <td>Fecha Rp</td>
                <td>Contrato</td>
                <td>Valor Rp</td>
            </tr>
            <tr>
                <td class="text-center">{{data.id_egreso}}</td>
                <td class="text-center">{{data.fecha}}</td>
                <td class="text-center">{{data.id_orden}}</td>
                <td class="text-center">{{data.fecha_obligacion}}</td>
                <td>{{data.cuenta_contable+"-"+data.nombre_cuenta_contable}}</td>
                <td>{{data.tercero+"-"+data.nombre_tercero}}</td>
                <td>{{data.concepto}}</td>
                <td class="text-center">{{data.rp}}</td>
                <td class="text-center">{{data.fecha_rp}}</td>
                <td class="text-center">{{data.contrato_rp}}</td>
                <td class="text-right">{{$formatNumber(data.valor_rp)}}</td>
            </tr>
            <tr><td colspan="11" class="bg-blue-water fw-bold">Detalle</td></tr>
            <tr v-for="(det,j) in data.detalle" :key="j">
                <td colspan="5">{{det.codigo}}</td>
                <td colspan="5">{{det.nombre}}</td>
                <td class="text-right">{{$formatNumber(det.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="10">Total bruto</td>
                <td>{{$formatNumber(data.valor_bruto)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="10">Total retención</td>
                <td>{{$formatNumber(data.valor_retencion)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="10">Total neto</td>
                <td>{{$formatNumber(data.valor_neto)}}</td>
            </tr>
        </template>
    </tbody>
</table>
<?php footerAdmin($data)?>