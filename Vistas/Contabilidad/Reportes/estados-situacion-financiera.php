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
    <div class="d-flex">
        <table class="table fw-normal">
            <tbody>
                <tr class="text-center bg-blue-light fw-bold">
                    <td class="text-left">Código</td>
                    <td class="text-left">Activos</td>
                    <td class="text-center">{{vigenciaActual}}</td>
                    <td class="text-center">{{vigenciaAnterior}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Corriente</td>
                    <td class="text-right fw-bold">{{totales.actual.activo_corriente_actual_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.activo_corriente_actual_formato}}</td>
                </tr>
                <tr v-for="(data,index) in combinado.activo_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">No Corriente</td>
                    <td class="text-right fw-bold">{{totales.actual.activo_no_corriente_actual_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.activo_no_corriente_actual_formato}}</td>
                </tr>
                <tr v-for="(data,index) in combinado.activo_no_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Total activo</td>
                    <td class="text-right fw-bold">{{totales.actual.total_activo_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.total_activo_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Cuentas de orden deudoras</td>
                    <td class="text-right fw-bold">{{totales.actual.total_deudoras_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.total_deudoras_formato}}</td>
                </tr>
                <tr v-for="(data,index) in combinado.deudoras" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
            </tbody>
        </table>
        <table class="table fw-normal">
            <tbody>
                <tr class="text-center bg-blue-light fw-bold">
                    <td class="text-left">Código</td>
                    <td class="text-left">Pasivos</td>
                    <td class="text-center">{{vigenciaActual}}</td>
                    <td class="text-center">{{vigenciaAnterior}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Corriente</td>
                    <td class="text-right fw-bold">{{totales.actual.pasivo_corriente_actual_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.pasivo_corriente_actual_formato}}</td>
                </tr>
                <tr v-for="(data,index) in combinado.pasivo_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td ></td>
                    <td class="fw-bold">No Corriente</td>
                    <td class="text-right">{{totales.actual.pasivo_no_corriente_actual_formato}}</td>
                    <td class="text-right">{{totales.anterior.pasivo_no_corriente_actual_formato}}</td>
                </tr>
                <tr  v-for="(data,index) in combinado.pasivo_no_corriente" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Total pasivo</td>
                    <td class="text-right fw-bold">{{totales.actual.pasivo_no_corriente_actual_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.pasivo_no_corriente_actual_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Patrimonio</td>
                    <td class="text-right fw-bold">{{totales.actual.patrimonio_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.patrimonio_formato}}</td>
                </tr>
                <tr v-for="(data,index) in combinado.patrimonio" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Total pasivo y patrimonio</td>
                    <td class="text-right fw-bold">{{totales.actual.pasivo_patrimonio_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.pasivo_patrimonio_formato}}</td>
                </tr>
                <tr class="bg-gray">
                    <td></td>
                    <td class="fw-bold">Cuentas de orden acreedoras</td>
                    <td class="text-right fw-bold">{{totales.actual.total_acreedoras_formato}}</td>
                    <td class="text-right fw-bold">{{totales.anterior.total_acreedoras_formato}}</td>
                </tr>
                <tr v-for="(data,index) in combinado.acreedoras" :key="index" class="bg-white">
                    <td>{{data.cuenta}}</td>
                    <td>{{data.nombre}}</td>
                    <td class="text-right">{{data.saldo_final_formato}}</td>
                    <td class="text-right">{{data.saldo_anterior_formato}}</td>
                </tr>
            </tbody>
        </table>
    </div>
</div>
<?php footerAdmin($data); ?>