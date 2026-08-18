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
    <div class="form-control">
        <label class="form-label">Buscar banco:</label>
        <input type="search" v-model="strBuscar">
    </div>
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>
</div>

<table class="table fw-normal">
    <tbody>
        <template v-for="(data,index) in arrDetalle" :key="index">
            <tr class="fw-bold bg-blue-light">
                <td colspan="3">{{data.cuenta+"-"+data.nombre}}</td>
            </tr>
            <tr v-for="(det,j) in data.detalle" :key="j">
                <td >{{det.rubro}}</td>
                <td>{{det.nombre_rubro}}</td>
                <td class="text-right">{{$formatNumber(det.valor)}}</td>
            </tr>
            <tr class="text-right fw-bold">
                <td colspan="2">Total</td>
                <td class="text-right">{{$formatNumber(data.total)}}</td>
            </tr>
        </template>
    </tbody>
</table>
<?php footerAdmin($data)?>