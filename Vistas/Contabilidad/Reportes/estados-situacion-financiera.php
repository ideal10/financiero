<?php headerAdmin($data);?>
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
        <label class="form-label" for="">Centro de costo:</label>
        <select v-model="intCentroCosto">
            <option value="">Todos</option>
            <option v-for="(data,index) in arrCentros" :value="data.id_cc" :key="index">{{data.id_cc+"-"+data.nombre}}</option>
        </select>
    </div>
    <div class="form-control justify-between">
        <div></div>
        <button type="button" @click="generar()" class="btn btn-primary">Generar</button>
    </div>
</div>

<div class="table-responsive overflow-auto" style="height:70vh" v-if="arrData.data">
    <div class="d-flex">
        <table class="table fw-normal">
            <tbody>
                <tr class="text-center bg-blue-light fw-bold">
                    <td class="text-left">Código</td>
                    <td class="text-left">Activos</td>
                    <td class="text-center">{{arrData.vigencia_actual}}</td>
                    <td class="text-center">{{arrData.vigencia_anterior}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Corriente</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.activo_corriente_actual)}}</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.activo_corriente_anterior)}}</td>
                </tr>
                <tr v-for="(data,index) in arrData.data.activo_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_anterior)}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_final)}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">No Corriente</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.activo_no_corriente_actual)}}</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.activo_no_corriente_anterior)}}</td>
                </tr>
                <tr v-for="(data,index) in arrData.data.activo_no_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_anterior)}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_final)}}</td>
                </tr>
            </tbody>
        </table>
        <table class="table fw-normal">
            <tbody>
                <tr class="text-center bg-blue-light fw-bold">
                    <td class="text-left">Código</td>
                    <td class="text-left">Pasivos</td>
                    <td class="text-center">{{arrData.vigencia_actual}}</td>
                    <td class="text-center">{{arrData.vigencia_anterior}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Corriente</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.pasivo_corriente_actual)}}</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.pasivo_corriente_anterior)}}</td>
                </tr>
                <tr v-for="(data,index) in arrData.data.pasivo_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_anterior)}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_final)}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">No Corriente</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.pasivo_no_corriente_actual)}}</td>
                    <td class="text-right fw-bold">{{$formatNumber(arrData.data.totales.pasivo_no_corriente_anterior)}}</td>
                </tr>
                <tr v-for="(data,index) in arrData.data.pasivo_no_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_anterior)}}</td>
                    <td class="text-right">{{$formatNumber(data.saldo_final)}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>