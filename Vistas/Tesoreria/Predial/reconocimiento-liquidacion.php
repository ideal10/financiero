<?php 
    headerAdmin($data);
?>

<div class="d-flex w-50">
    <div class="form-control">
        <label class="form-label " for="">Fecha inicial:</label>
        <input type="date" v-model="strFechaInicial" >
    </div>
    <div class="form-control">
        <label class="form-label" for="">Fecha final:</label>
        <input type="date" v-model="strFechaFinal">
    </div>
    <div class="form-control justify-between w-25">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="generar()">Generar</button>
    </div>
    <div class="form-control justify-between w-25" v-if="arrData.length == 0">
        <label class="form-label"></label>
        <button type="button" class="btn btn-primary" @click="restaurar()">Restaurar</button>
    </div>
</div>
<div class="table-responsive" style="height:55vh">
    <table class="table table-hover fw-normal">
        <thead>
            <tr class="text-center">
                <th>ID</th>
                <th>Fecha</th>
                <th>Codigo catastral</th>
                <th>Documento</th>
                <th>Nombre</th>
                <th>Tasa x mil</th>
                <th>Predial</th>
                <th>Ambiental</th>
            </tr>
        </thead>
        <tbody>
            <tr v-for="(data,index) in arrData" :key="index" v-if="arrData.length > 0">
                <td class="text-center">{{data.id}}</td>
                <td class="text-center">{{data.fecha_formato}}</td>
                <td class="text-center">{{data.codigo}}</td>
                <td>{{data.tercero}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-center">{{data.tasa}}</td>
                <td class="text-right">{{$formatNumber(data.predial)}}</td>
                <td class="text-right">{{$formatNumber(data.ambiente)}}</td>
            </tr>
            <tr v-else><td colspan="8" class="text-center fw-bold">No hay liquidaciones por reconocer</td></tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data)?>