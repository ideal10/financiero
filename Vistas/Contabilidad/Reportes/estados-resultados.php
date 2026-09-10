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

<div class="table-responsive overflow-auto" style="height:70vh" v-if="totales.actual">
    <table class="table fw-normal">
        <tbody>
            <tr class="text-center bg-blue-light fw-bold">
                <td class="text-left">Código</td>
                <td class="text-left">Denominación</td>
                <td class="text-center">{{vigenciaActual}}</td>
                    <td class="text-center">{{vigenciaAnterior}}</td>
            </tr>
            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Ingresos operacionales</td>
                <td class="text-right fw-bold">{{totales.actual.ingresos_operacionales_actual_formato}}</td>
                <td class="text-right fw-bold">{{totales.anterior.ingresos_operacionales_actual_formato}}</td>
            </tr>
            <tr v-for="(data,index) in combinado.ingresos_operacionales" :key="index" class="bg-white">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{data.saldo_final_formato}}</td>
                <td class="text-right">{{data.saldo_anterior_formato}}</td>
            </tr>
            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Costos de venta</td>
                <td class="text-right fw-bold">{{totales.actual.costos_venta_actual_formato}}</td>
                <td class="text-right fw-bold">{{totales.anterior.costos_venta_actual_formato}}</td>
            </tr>
            <tr v-for="(data,index) in combinado.costos_venta" :key="index" class="bg-white">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{data.saldo_final_formato}}</td>
                <td class="text-right">{{data.saldo_anterior_formato}}</td>
            </tr>
            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Gastos operacionales</td>
                <td class="text-right fw-bold">{{totales.actual.gastos_operacionales_actual_formato}}</td>
                <td class="text-right fw-bold">{{totales.anterior.gastos_operacionales_actual_formato}}</td>
            </tr>
            <tr v-for="(data,index) in combinado.gastos_operacionales" :key="index" class="bg-white">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{data.saldo_final_formato}}</td>
                <td class="text-right">{{data.saldo_anterior_formato}}</td>
            </tr>
            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Excedentes (Deficit) operacional</td>
                <td class="text-right fw-bold">{{totales.actual.deficit_operacional_actual_formato}}</td>
                <td class="text-right fw-bold">{{totales.anterior.deficit_operacional_actual_formato}}</td>
            </tr>
            
            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Ingresos no operacionales</td>
                <td class="text-right fw-bold">{{totales.actual.ingresos_no_operacionales_actual_formato}}</td>
                <td class="text-right fw-bold">{{totales.anterior.ingresos_no_operacionales_actual_formato}}</td>
            </tr>
            <tr v-for="(data,index) in combinado.ingresos_no_operacionales" :key="index" class="bg-white">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{data.saldo_final_formato}}</td>
                <td class="text-right">{{data.saldo_anterior_formato}}</td>
            </tr>

            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Gastos no operacionales</td>
                <td class="text-right fw-bold">{{$formatNumber(totales.actual.gastos_no_operacionales_actual)}}</td>
                <td class="text-right fw-bold">{{$formatNumber(totales.anterior.gastos_no_operacionales_actual)}}</td>
            </tr>
            <tr v-for="(data,index) in combinado.gastos_no_operacionales" :key="index" class="bg-white">
                <td>{{data.cuenta}}</td>
                <td>{{data.nombre}}</td>
                <td class="text-right">{{data.saldo_final_formato}}</td>
                <td class="text-right">{{data.saldo_anterior_formato}}</td>
            </tr>

            <tr class="bg-gray">
                <td></td>
                <td class="fw-bold">Excedentes (Deficit) del ejercicio</td>
                <td class="text-right fw-bold">{{totales.actual.deficit_ejercicio_actual_formato}}</td>
                <td class="text-right fw-bold">{{totales.anterior.deficit_ejercicio_actual_formato}}</td>
            </tr>
        </tbody>
    </table>
</div>
<?php footerAdmin($data); ?>